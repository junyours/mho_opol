import { API_BASE_URL } from "./api";

/**
 * Detects a session that died server-side and works out why.
 *
 * Mirrors `resources/views/dashviews/main.blade.php`: logging in deletes every
 * other token for the account, and replacing the password kills them the same
 * way, but the two deserve different wording instead of accusing the user's own
 * reset of being an intruder. `POST /api/auth/session-status` is the public
 * endpoint that tells them apart.
 */

export type SessionExpiredReason =
  | "taken_over"
  | "password_changed"
  | "credentials_resent"
  | "account_deactivated"
  | "unknown";

export type SessionExpiredState = {
  reason: SessionExpiredReason;
  message: string;
};

/** The exact wording the admin dashboard uses for the same three cases. */
const MESSAGES: Record<SessionExpiredReason, string> = {
  taken_over:
    "Your account has been logged in by another person, please log in again.",
  password_changed:
    "Your password was updated, so this session expired. Please log in again.",
  credentials_resent:
    "Your credentials were reset, so this session expired. Please log in again.",
  account_deactivated:
    "Your account has been deactivated by the clinic. Please contact the clinic if you believe this is a mistake.",
  unknown: "Please log in to continue accessing this page.",
};

let currentState: SessionExpiredState | null = null;
const listeners = new Set<(state: SessionExpiredState | null) => void>();

/** Cached so a burst of 401s asks the server once, like the web dashboard. */
let reasonRequest: Promise<SessionExpiredReason> | null = null;

function emit(): void {
  listeners.forEach((listener) => listener(currentState));
}

/**
 * Ask the server whether the tokens were replaced by a new sign-in or by a
 * password change. The route is public, so it never 401s and never recurses
 * back into the guard.
 */
function fetchReason(): Promise<SessionExpiredReason> {
  if (reasonRequest) {
    return reasonRequest;
  }

  const user = (globalThis as any)?.currentUser;
  const userId = user?.user_id ?? null;
  const uuid = typeof user?.uuid === "string" ? user.uuid : "";

  // Without the id and uuid the endpoint can only answer "taken_over", which
  // would be a guess. Say nothing rather than something wrong.
  if (!userId || !uuid) {
    return Promise.resolve<SessionExpiredReason>("unknown");
  }

  reasonRequest = fetch(`${API_BASE_URL}/auth/session-status`, {
    method: "POST",
    headers: { Accept: "application/json", "Content-Type": "application/json" },
    body: JSON.stringify({ user_id: userId, uuid }),
  })
    .then((response) => (response.ok ? response.json() : null))
    .then((data): SessionExpiredReason => {
      const reason = data?.reason;
      return (
        (reason === "password_changed"
          ? "password_changed"
          : reason === "credentials_resent"
            ? "credentials_resent"
            : reason === "account_deactivated"
              ? "account_deactivated"
              : null) ?? "taken_over"
      );
    })
    .catch(() => "unknown" as const)
    .finally(() => {
      reasonRequest = null;
    });

  return reasonRequest;
}

/**
 * Called when an authenticated request comes back 401. Shows the takeover
 * wording up front, then corrects it if the trail says the password was
 * replaced - a slow or failed lookup must never leave the user staring at
 * nothing.
 */
export function notifySessionExpired(): void {
  if (currentState) {
    return;
  }

  currentState = { reason: "taken_over", message: MESSAGES.taken_over };
  emit();

  void fetchReason().then((reason) => {
    if (!currentState || reason === "taken_over") {
      return;
    }

    currentState = { reason, message: MESSAGES[reason] };
    emit();
  });
}

export function getSessionExpiredState(): SessionExpiredState | null {
  return currentState;
}

/** Subscribe to the modal's state. Returns the unsubscribe function. */
export function subscribeSessionExpired(
  listener: (state: SessionExpiredState | null) => void,
): () => void {
  listeners.add(listener);

  return () => {
    listeners.delete(listener);
  };
}

/** Called once the user has been sent back to the sign-in screen. */
export function clearSessionExpired(): void {
  currentState = null;
  emit();
}

// Endpoints that legitimately answer 401 without meaning "your session died" -
// a wrong password on the sign-in form, most importantly, and the sign-out
// call itself, whose 401 just means the token was already gone. Matched on the
// end of the URL so query strings cannot slip past.
const AUTH_BOOTSTRAP = /\/(login|register|logout|password\/forgot|password\/reset|auth\/session-status)$/;

function urlOf(input: any): string {
  if (typeof input === "string") {
    return input;
  }

  return typeof input?.url === "string" ? input.url : "";
}

let installed = false;

/**
 * Watch every outgoing request for a 401.
 *
 * Screens issue their own `fetch` calls, so there is no single choke point to
 * intercept - wrapping the global is the only way to catch a dead session
 * wherever it is noticed first, instead of each screen inventing its own
 * wording. A 401 only counts when a token is actually held: before sign-in the
 * app is expected to be rejected.
 */
export function installSessionGuard(): void {
  if (installed) {
    return;
  }

  installed = true;

  const nativeFetch = globalThis.fetch.bind(globalThis);

  globalThis.fetch = async (input: any, init?: any) => {
    const response = await nativeFetch(input, init);

    if (
      response.status === 401 &&
      (globalThis as any)?.apiToken &&
      !AUTH_BOOTSTRAP.test(urlOf(input))
    ) {
      notifySessionExpired();
    }

    return response;
  };
}
