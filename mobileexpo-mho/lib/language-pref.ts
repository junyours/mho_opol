import { API_BASE_URL } from "@/lib/api";
import type { Language } from "@/lib/i18n";

/**
 * Stores the language on the account, so the same patient opens in the same
 * tongue on another phone (or after signing out and back in).
 *
 * Fire-and-forget: the UI has already switched, and a failed write only costs
 * the preference on the server - the device keeps it either way.
 */
export async function saveAccountLanguage(language: Language): Promise<void> {
  const token = String((globalThis as any)?.apiToken ?? "").trim();
  const user = (globalThis as any)?.currentUser;
  const userId = user?.user_id;

  if (!token || !userId) return;

  try {
    const response = await fetch(`${API_BASE_URL}/users/${userId}`, {
      method: "PATCH",
      headers: {
        Accept: "application/json",
        "Content-Type": "application/json",
        Authorization: `Bearer ${token}`,
      },
      body: JSON.stringify({ language_pref: language }),
    });

    // Keep the in-memory account in step, so a later persistCurrentUser()
    // does not write the old value back over it.
    if (response.ok && user) {
      user.language_pref = language;
    }
  } catch {
    // Offline or blocked: the next explicit choice tries again.
  }
}
