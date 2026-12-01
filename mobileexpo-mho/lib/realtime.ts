import * as PusherBundle from "pusher-js";

import { API_BASE_URL } from "./api";

/**
 * The Pusher constructor, pulled out defensively.
 *
 * pusher-js ships a different runtime shape per platform: its React Native
 * bundle is built with webpack `library: { name: 'Pusher', type: 'commonjs2' }`,
 * which emits `module.exports.Pusher = Pusher`, while the web and node bundles
 * assign the class to `module.exports` itself. Metro resolves the
 * `react-native` bundle here, so a plain `import Pusher from "pusher-js"`
 * binds the module object instead of the class and `new Pusher(...)` dies with
 * "Pusher is not a constructor" - even though the .d.ts declares a default
 * export. Read the property off the namespace and fall back to `default`.
 */
const Pusher = ((PusherBundle as any).Pusher ??
  (PusherBundle as any).default) as typeof PusherBundle.default;

type PusherClient = InstanceType<typeof PusherBundle.default>;

/**
 * Reverb (Laravel websocket) client for the mobile app.
 *
 * Mirrors what the web app does in `resources/js/echo.js`: private channels are
 * authorised by POSTing the socket id to `/api/broadcasting/auth` with the
 * Sanctum bearer token, and events are bound with the name Laravel sends (the
 * `broadcastAs()` value, e.g. `notification.new`).
 *
 * Everything else is derived from API_BASE_URL, so pointing the app at a
 * different host (deployed domain or a LAN ip) moves the socket with it.
 */

type EventHandler = (payload: any) => void;

let client: PusherClient | null = null;
let clientToken: string | null = null;
let clientKey: string | null = null;

/** How many live subscriptions each channel has, so the last one can leave. */
const channelRefs = new Map<string, number>();

function hostFromApiUrl(): string {
  const match = /^[a-z]+:\/\/([^/:]+)/i.exec(API_BASE_URL);

  return match ? match[1] : "localhost";
}

function socketConfig() {
  const secure = /^https:/i.test(API_BASE_URL);
  const envPort = Number(process.env.EXPO_PUBLIC_REVERB_PORT);

  return {
    key: process.env.EXPO_PUBLIC_REVERB_APP_KEY ?? "",
    host: process.env.EXPO_PUBLIC_REVERB_HOST ?? hostFromApiUrl(),
    // Reverb listens on 8080 locally and is reverse-proxied on 443 in
    // production, where the socket is encrypted.
    port:
      Number.isFinite(envPort) && envPort > 0 ? envPort : secure ? 443 : 8080,
    tls: secure,
  };
}

/**
 * The app key of the deployment we are actually talking to.
 *
 * EXPO_PUBLIC_REVERB_APP_KEY is inlined at build time, so it can only ever be
 * correct for the one server the bundle was built against: pointing the app at
 * a different environment (the deployed API vs a local one) fails the handshake
 * with `4001 Application does not exist`. The web dashboard never has this
 * problem because the server hands it the key at render time - so ask for it
 * over HTTP instead. Fetched once and cached; the env value stays as the
 * fallback for an offline first start, and a failed request is retried on the
 * next subscription rather than latching forever.
 */
let serverKey: string | null = null;
let serverKeyRequest: Promise<string | null> | null = null;

function fetchServerKey(): Promise<string | null> {
  if (serverKey) {
    return Promise.resolve(serverKey);
  }

  if (serverKeyRequest) {
    return serverKeyRequest;
  }

  serverKeyRequest = fetch(`${API_BASE_URL}/realtime/config`, {
    headers: { Accept: "application/json" },
  })
    .then((response) => (response.ok ? response.json() : null))
    .then((data) => {
      const key = typeof data?.key === "string" ? data.key.trim() : "";

      if (key) {
        serverKey = key;
      }

      return serverKey;
    })
    .catch(() => null)
    .finally(() => {
      serverKeyRequest = null;
    });

  return serverKeyRequest;
}

async function authorizeChannel(socketId: string, channelName: string) {
  const token = (globalThis as any)?.apiToken as string | undefined;

  const response = await fetch(`${API_BASE_URL}/broadcasting/auth`, {
    method: "POST",
    headers: {
      Accept: "application/json",
      "Content-Type": "application/json",
      ...(token ? { Authorization: `Bearer ${token}` } : {}),
    },
    body: JSON.stringify({ socket_id: socketId, channel_name: channelName }),
  });

  if (!response.ok) {
    throw new Error(`Channel authorization failed (${response.status}).`);
  }

  return response.json();
}

async function ensureClient(): Promise<PusherClient | null> {
  const token = (globalThis as any)?.apiToken as string | undefined;

  // Nothing to subscribe with before sign-in.
  if (!token) {
    return null;
  }

  const config = socketConfig();
  const key = (await fetchServerKey()) ?? config.key;

  if (!key) {
    if (__DEV__) {
      console.warn(
        "[realtime] No Reverb app key (neither GET /realtime/config nor EXPO_PUBLIC_REVERB_APP_KEY), real-time updates are off.",
      );
    }

    return null;
  }

  // Reuse the socket while the same account stays signed in; a new token (or a
  // rotated app key) means a fresh connection.
  if (client && clientKey === key && clientToken === token) {
    return client;
  }

  disconnectRealtime();

  client = new Pusher(key, {
    // Required by pusher-js; Reverb ignores it.
    cluster: "mt1",
    wsHost: config.host,
    wsPort: config.port,
    wssPort: config.port,
    forceTLS: config.tls,
    enabledTransports: ["ws", "wss"],
    disableStats: true,
    channelAuthorization: {
      customHandler: (params, callback) => {
        void authorizeChannel(params.socketId, params.channelName).then(
          (authData) => callback(null, authData),
          (error) => callback(error as Error, null),
        );
      },
    },
  });

  clientKey = key;
  clientToken = token;

  if (__DEV__) {
    client.connection.bind("connected", () =>
      console.log("[realtime] connected"),
    );
    client.connection.bind("disconnected", () =>
      console.log("[realtime] disconnected"),
    );
    client.connection.bind("error", (error: unknown) =>
      console.warn("[realtime] error", error),
    );
  }

  return client;
}

/**
 * Listen to one event on one channel.
 *
 * `channelName` is the raw Laravel channel, e.g. `private-notifications.5`,
 * `private-queue.12` or the public `queue.display`.
 *
 * The bind happens once the app key has been resolved, so the socket is not
 * built from a build-time key that belongs to a different server.
 *
 * @returns an unsubscribe function to call from the effect's cleanup.
 */
export function subscribeRealtime(
  channelName: string,
  eventName: string,
  handler: EventHandler,
): () => void {
  let boundClient: PusherClient | null = null;
  let boundChannel: ReturnType<PusherClient["subscribe"]> | null = null;
  let cancelled = false;

  void ensureClient().then((active) => {
    // The effect that asked for this may already have been cleaned up while
    // the key request was in flight.
    if (cancelled || !active) {
      return;
    }

    boundClient = active;
    boundChannel = active.subscribe(channelName);
    boundChannel.bind(eventName, handler);
    channelRefs.set(channelName, (channelRefs.get(channelName) ?? 0) + 1);
  });

  return () => {
    cancelled = true;

    if (!boundClient || !boundChannel) {
      return;
    }

    try {
      boundChannel.unbind(eventName, handler);
    } catch {
      // The socket may already be gone; nothing to clean up.
    }

    const remaining = (channelRefs.get(channelName) ?? 1) - 1;

    if (remaining > 0) {
      channelRefs.set(channelName, remaining);
      return;
    }

    channelRefs.delete(channelName);

    try {
      boundClient.unsubscribe(channelName);
    } catch {
      // Same as above.
    }
  };
}

/** Drop the socket on sign-out so the next account starts clean. */
export function disconnectRealtime(): void {
  try {
    client?.disconnect();
  } catch {
    // Already closed.
  }

  client = null;
  clientToken = null;
  clientKey = null;
  channelRefs.clear();
}
