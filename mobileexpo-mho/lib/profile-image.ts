// Lightweight pub/sub so the tab bar (layout.tsx) can react when the
// profile screen uploads a new picture, without needing a full context
// provider rewrite. Import this from both files.

import { API_BASE_URL } from "@/lib/api";

type ProfileImageListener = (uri: string | null) => void;

let listeners: ProfileImageListener[] = [];
let currentUri: string | null = null;

/**
 * If the backend returns a relative path (e.g. "/storage/profile/123.jpg")
 * instead of a full URL, a plain <Image>/<img> can't resolve it - it tries
 * to load it against the app's own domain instead of the API's domain,
 * fails silently, and you just see a blank circle. This resolves it
 * against the API's origin so it actually loads.
 */
function resolveAbsoluteUrl(value: string): string {
  if (/^(https?:|blob:|data:)/i.test(value)) return value;
  try {
    const origin = new URL(API_BASE_URL).origin;
    return `${origin}${value.startsWith("/") ? "" : "/"}${value}`;
  } catch {
    return value;
  }
}

export function cacheBustedUri(value: string | null | undefined): string {
  const raw = typeof value === "string" ? value.trim() : "";
  if (!raw) return "";
  if (/^(blob:|data:)/i.test(raw)) return raw;
  const absolute = resolveAbsoluteUrl(raw);
  return `${absolute}${absolute.includes("?") ? "&" : "?"}v=${Date.now()}`;
}

/** Read the last known profile image uri synchronously (e.g. for initial state). */
export function getProfileImage(): string | null {
  return currentUri;
}

/** Call this whenever the profile picture changes (after upload, after loading it from the API, on logout with null). */
export function emitProfileImage(uri: string | null) {
  currentUri = uri || null;
  listeners.forEach((listener) => listener(currentUri));
}

/** Subscribe to profile image changes. Returns an unsubscribe function. */
export function subscribeProfileImage(
  listener: ProfileImageListener,
): () => void {
  listeners.push(listener);
  return () => {
    listeners = listeners.filter((item) => item !== listener);
  };
}
