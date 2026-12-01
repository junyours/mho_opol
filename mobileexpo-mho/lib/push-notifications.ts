import * as Device from "expo-device";
import * as Notifications from "expo-notifications";
import { router } from "expo-router";
import { AppState, Platform } from "react-native";

import { API_BASE_URL } from "@/lib/api";

/**
 * Firebase Cloud Messaging (FCM) push for the patient app.
 *
 * The backend already owns the sending half - `PushNotifier` talks to FCM v1
 * with the service account and stores the phone's token on `users.fcm_token`.
 * This module is the phone's half: ask for permission, hand the device's FCM
 * registration token to `POST /api/device-token`, and route a tapped banner.
 *
 * The banner itself is composed by the server and drawn by Android, so its
 * text is not translated - only the in-app notification list and chat are
 * (see `lib/i18n/auto-text.ts`).
 */

/** Must match the `android.notification.channel_id` the backend sends. */
const ANDROID_CHANNEL_ID = "default";

/** Where a tapped push lands - the list that shows every notification. */
const NOTIFICATIONS_ROUTE = "/screenviews/notifications";

// expo-notifications has no web implementation, so every call below is kept on
// the native platforms.
const isNative = Platform.OS === "android" || Platform.OS === "ios";

// Present the banner even while the app is open. Declared at module scope so
// it is installed before the first push can arrive.
if (isNative) {
  Notifications.setNotificationHandler({
    handleNotification: async () => ({
      shouldShowBanner: true,
      shouldShowList: true,
      shouldPlaySound: true,
      shouldSetBadge: false,
    }),
  });
}

/** Only listeners installed once per app run, even if the effect re-runs. */
let handlersInstalled = false;
let coldStartHandled = false;

function currentAuthToken(): string {
  return String((globalThis as any)?.apiToken ?? "").trim();
}

/**
 * Creates the Android channel before any push arrives. Without it Android
 * files the banner under "Miscellaneous" and lowers its priority, losing the
 * heads-up display.
 */
async function ensureAndroidChannel(): Promise<void> {
  if (Platform.OS !== "android") return;

  await Notifications.setNotificationChannelAsync(ANDROID_CHANNEL_ID, {
    name: "Default",
    importance: Notifications.AndroidImportance.HIGH,
    vibrationPattern: [0, 250, 250, 250],
    lightColor: "#16A34A",
  });
}

/**
 * This device's FCM registration token, or null when push cannot run (web,
 * iOS simulator, or the user declined the permission).
 *
 * The native token is used rather than an Expo push token because the backend
 * sends to FCM directly.
 */
export async function getDevicePushToken(): Promise<string | null> {
  // An Android emulator with Play services can receive push, so only the iOS
  // simulator - which cannot - is turned away.
  if (!isNative) return null;
  if (Platform.OS === "ios" && !Device.isDevice) {
    console.log("[push] skipped: not a physical iOS device");
    return null;
  }

  try {
    let status = (await Notifications.getPermissionsAsync()).status;
    if (status !== "granted") {
      status = (await Notifications.requestPermissionsAsync()).status;
    }
    if (status !== "granted") {
      console.log("[push] skipped: notification permission is", status);
      return null;
    }
  } catch (error) {
    console.warn("[push] permission check failed:", error);
    return null;
  }

  // The channel only affects how a banner is displayed, so a failure here must
  // not stop the token from being registered.
  try {
    await ensureAndroidChannel();
    console.log("[push] channel ready");
  } catch (error) {
    console.warn("[push] channel setup failed:", error);
  }

  try {
    const token = await Notifications.getDevicePushTokenAsync();
    const value = typeof token?.data === "string" ? token.data : "";
    console.log(
      "[push] device token:",
      value ? `${value.slice(0, 12)}...` : "(empty)",
    );
    return value || null;
  } catch (error) {
    // A build without Play services, or FCM not configured yet.
    console.warn("[push] getDevicePushTokenAsync failed:", error);
    return null;
  }
}

/** Hands this phone's token to the backend so it can be pushed to. */
export async function syncPushTokenWithBackend(): Promise<void> {
  const authToken = currentAuthToken();
  if (!authToken) {
    // Normal before sign-in - `persistAuthSession` calls straight back in once
    // a session lands. Logged so the function is never silent.
    console.log("[push] skipped: no auth session yet");
    return;
  }

  const deviceToken = await getDevicePushToken();
  if (!deviceToken) return;

  try {
    const response = await fetch(`${API_BASE_URL}/device-token`, {
      method: "POST",
      headers: {
        Accept: "application/json",
        "Content-Type": "application/json",
        Authorization: `Bearer ${authToken}`,
      },
      body: JSON.stringify({ token: deviceToken }),
    });
    console.log(
      "[push] register ->",
      response.status,
      `${API_BASE_URL}/device-token`,
    );
  } catch (error) {
    // Push is a best-effort extra: a failed registration is retried the next
    // time the app opens or the account signs in.
    console.warn("[push] register failed:", error);
  }
}

function openNotificationsFromPush(): void {
  // A tap only means something once there is a session to show the list for.
  if (!currentAuthToken()) return;
  router.push(NOTIFICATIONS_ROUTE as any);
}

/**
 * Prepares push for this run: creates the Android channel, wires the tap
 * handlers, and re-registers the token when a session was restored on launch
 * (the token can rotate after a reinstall).
 *
 * Returns a cleanup that removes the listeners.
 */
export function setupPushNotifications(): () => void {
  if (!isNative) return () => {};

  // Logged unconditionally so a build can always be confirmed to contain (and
  // run) this code, even before anyone signs in.
  console.log("[push] setup (session:", currentAuthToken() ? "yes" : "no", ")");

  void ensureAndroidChannel();

  if (currentAuthToken()) {
    void syncPushTokenWithBackend();
  }

  if (handlersInstalled) return () => {};
  handlersInstalled = true;

  const received = Notifications.addNotificationReceivedListener(() => {
    // The banner is already on screen and the in-app list refreshes itself
    // over the realtime socket, so there is nothing to do here.
  });

  const responded = Notifications.addNotificationResponseReceivedListener(
    () => {
      openNotificationsFromPush();
    },
  );

  // Coming back to the foreground is the second attempt: the first one may have
  // run before the permission was granted, before the account signed in, or
  // while the network was down - and the token can rotate while the app is
  // closed.
  const appState = AppState.addEventListener("change", (next) => {
    if (next === "active") {
      void syncPushTokenWithBackend();
    }
  });

  // A cold start (app launched by tapping a banner) fires no live response
  // event, so the pending one is read once.
  if (!coldStartHandled) {
    coldStartHandled = true;
    Notifications.getLastNotificationResponseAsync()
      .then((response) => {
        if (response) openNotificationsFromPush();
      })
      .catch(() => undefined);
  }

  return () => {
    appState.remove();
    received.remove();
    responded.remove();
    handlersInstalled = false;
  };
}
