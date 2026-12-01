import * as SecureStore from "expo-secure-store";
import * as Speech from "expo-speech";
import { Platform } from "react-native";

import { playQueueClips, stopQueueClips } from "./queue-clips";
import type { Language } from "./i18n/translations";

/**
 * Spoken queue announcements for the patient app.
 *
 * The dashboard already receives every queue change over Reverb and already
 * gets an FCM push when the app is closed, so this module owns only the
 * speaking half: which voice to use, whether the patient wants to hear
 * anything, and the "say it once" bookkeeping.
 *
 * Speech needs the app to be running. A closed app cannot synthesise anything
 * on either platform - that is what the push is for - so nothing here tries to
 * wake up in the background.
 */

/** Where the on/off choice is kept - device-level, like the language choice. */
const VOICE_ALERTS_KEY = "opoldocs_voice_alerts";

/**
 * Language tags tried in order, per app language.
 *
 * Cebuano ("ceb") is not installed on most phones and never on iOS, so the
 * Bisaya list falls back to Filipino and then English: reading the local line
 * in a neighbouring voice beats staying silent. English lines never use a
 * Filipino voice - that is what makes them sound wrong.
 */
const VOICE_CHAINS: Record<Language, string[]> = {
  bisaya: ["ceb", "fil", "tl", "en-PH", "en"],
  en: ["en-PH", "en"],
};

/** Which language the announcements are read in. Kept in step by the provider. */
let activeLanguage: Language = "bisaya";

// On by default - hearing the queue move is the whole point of the feature.
let voiceAlertsEnabled = true;

// undefined until the device's voice list has been read once.
let cachedVoice: Speech.Voice | null | undefined;

/** The app language changed: the next announcement must re-pick its voice. */
export function setSpeechLanguage(language: Language): void {
  if (language === activeLanguage) return;

  activeLanguage = language;
  cachedVoice = undefined;
}

const listeners = new Set<(enabled: boolean) => void>();

function canUseWebStorage(): boolean {
  return (
    Platform.OS === "web" &&
    typeof window !== "undefined" &&
    typeof window.localStorage !== "undefined"
  );
}

/** Normalises "ceb_PH" / "ceb-PH" to a comparable lower-case tag. */
function normaliseTag(value: unknown): string {
  return typeof value === "string"
    ? value.trim().toLowerCase().replace(/_/g, "-")
    : "";
}

/**
 * Reads the saved on/off choice. Called once at app start, next to the
 * language and session hydration.
 */
export async function hydrateVoiceAlerts(): Promise<void> {
  try {
    const raw = canUseWebStorage()
      ? window.localStorage.getItem(VOICE_ALERTS_KEY)
      : await SecureStore.getItemAsync(VOICE_ALERTS_KEY);

    if (raw === "off") voiceAlertsEnabled = false;
    if (raw === "on") voiceAlertsEnabled = true;
  } catch {
    // A failed read only costs the choice on this launch.
  }
}

export function isVoiceAlertsEnabled(): boolean {
  return voiceAlertsEnabled;
}

export function setVoiceAlertsEnabled(next: boolean): void {
  voiceAlertsEnabled = next;
  void writeStoredVoiceAlerts(next);
  listeners.forEach((listener) => listener(next));
}

/** Lets the settings screen mirror the choice while it is on screen. */
export function subscribeVoiceAlerts(
  listener: (enabled: boolean) => void,
): () => void {
  listeners.add(listener);
  return () => {
    listeners.delete(listener);
  };
}

async function writeStoredVoiceAlerts(enabled: boolean): Promise<void> {
  try {
    const value = enabled ? "on" : "off";

    if (canUseWebStorage()) {
      window.localStorage.setItem(VOICE_ALERTS_KEY, value);
      return;
    }

    await SecureStore.setItemAsync(VOICE_ALERTS_KEY, value);
  } catch {
    // A failed write only costs the choice on the next launch.
  }
}

/**
 * Voice names that say which engine reads the line.
 *
 * Taking the first tag match used to land on Android's male engine on some
 * phones, so the announcements switched to a male voice while the rest of the
 * app spoke in the female one the patient had picked. When a language has more
 * than one voice installed, the female one wins.
 */
const FEMALE_VOICE_HINTS = [
  "female",
  "woman",
  "samantha",
  "karen",
  "moira",
  "tessa",
  "fiona",
  "serena",
  "zira",
  "susan",
  "victoria",
  "ava",
  "allison",
  "emma",
  "amelie",
  "aria",
  "jenny",
  "michelle",
];

const MALE_VOICE_HINTS = [
  "male",
  "daniel",
  "alex",
  "fred",
  "david",
  "mark",
  "james",
  "george",
  "rishi",
  "oliver",
  "arthur",
  "eric",
];

/** 2 = sounds female, 1 = unknown, 0 = sounds male. */
function voiceRank(voice: Speech.Voice): number {
  const name = `${voice.name ?? ""} ${voice.identifier ?? ""}`.toLowerCase();

  // "female" contains "male", so the female check has to come first.
  if (FEMALE_VOICE_HINTS.some((hint) => name.includes(hint))) return 2;
  if (MALE_VOICE_HINTS.some((hint) => name.includes(hint))) return 0;
  return 1;
}

/**
 * The best installed voice for the local lines, or null to let the platform
 * choose. Looked up once per run - the list only changes when the user installs
 * a voice, which needs a restart to take effect anyway.
 */
async function pickVoice(): Promise<Speech.Voice | null> {
  if (cachedVoice !== undefined) return cachedVoice;

  try {
    const voices = await Speech.getAvailableVoicesAsync();

    // An empty list almost always means the speech engine has not warmed up
    // yet rather than a device with no voices at all, so nothing is cached -
    // the next announcement looks again and can still land on the local voice.
    if (voices.length === 0) return null;

    // The first language in the chain that has any voice wins, and within it
    // the most female-sounding one is used.
    cachedVoice = null;
    for (const tag of VOICE_CHAINS[activeLanguage]) {
      const matches = voices.filter((candidate) =>
        normaliseTag(candidate?.language).startsWith(tag),
      );
      if (matches.length === 0) continue;

      cachedVoice = matches.reduce((best, candidate) =>
        voiceRank(candidate) > voiceRank(best) ? candidate : best,
      );
      break;
    }

    console.log(
      "[speech] voice:",
      cachedVoice
        ? `${cachedVoice.language} (${cachedVoice.name || cachedVoice.identifier})`
        : "device default",
    );
  } catch (error) {
    console.warn("[speech] voice lookup failed:", error);
    cachedVoice = null;
  }

  return cachedVoice;
}

/**
 * Whether the phone has any voice that can read Bisaya properly. Used to nudge
 * the patient towards installing the Filipino voice pack; nothing in the app
 * can install it for them.
 */
export async function hasFilipinoVoice(): Promise<boolean> {
  try {
    const voices = await Speech.getAvailableVoicesAsync();

    return voices.some((candidate) =>
      /^(ceb|bis|fil|tl)(-|$)/.test(normaliseTag(candidate?.language)),
    );
  } catch {
    return false;
  }
}

/**
 * Says one line out loud, when announcements are switched on.
 *
 * Only ever called while the app is running: the speech engine lives on the
 * device and needs this process alive, so the app-closed case stays with push.
 */
export async function speakQueueLine(text: string): Promise<void> {
  if (!voiceAlertsEnabled) return;

  const line = typeof text === "string" ? text.trim() : "";
  if (line === "") return;

  try {
    const voice = await pickVoice();

    // A touch under normal speed: these lines carry a number the patient has
    // to catch the first time. When no matching voice was found the first tag
    // of the chain is still sent as a language hint, so Android routes the
    // line to its Filipino engine instead of the system default.
    const options: Speech.SpeechOptions = voice
      ? {
          voice: voice.identifier,
          language: voice.language,
          rate: 0.95,
          pitch: 1.0,
        }
      : {
          language: VOICE_CHAINS[activeLanguage][0],
          rate: 0.95,
          pitch: 1.0,
        };

    // Resolves when the line has actually been read, so the next announcement
    // can queue behind it instead of talking over it. The guard covers a device
    // that never fires a callback.
    await new Promise<void>((resolve) => {
      let settled = false;
      const done = () => {
        if (settled) return;
        settled = true;
        clearTimeout(guard);
        resolve();
      };

      const guard = setTimeout(done, Math.max(6000, line.length * 120));

      try {
        Speech.speak(line, {
          ...options,
          onDone: done,
          onStopped: done,
          onError: done,
        });
      } catch {
        done();
      }
    });
  } catch (error) {
    // An announcement is a courtesy - it must never break the screen.
    console.warn("[speech] speak failed:", error);
  }
}

/**
 * Reads a queue announcement out loud: the recorded clips when every piece of
 * the sentence exists, otherwise the device voice reading the same text.
 *
 * Only the parts that were recorded are clipped to 1-50, so anything further
 * back (and any line the clips do not cover) falls through to `text`.
 */
export async function speakQueueAnnouncement(
  clips: string[],
  text: string,
  key = "",
): Promise<void> {
  if (!voiceAlertsEnabled) return;

  if (clips.length > 0) {
    // A voice fallback from an earlier line must not talk over the clips.
    void Speech.stop().catch(() => undefined);

    const played = await playQueueClips(clips, activeLanguage, key).catch(
      () => false,
    );
    if (played) return;
  }

  await speakQueueLine(text);
}

/** Same choice for the short sample played by the settings switch. */
export async function speakVoiceSample(text: string): Promise<void> {
  if (!voiceAlertsEnabled) return;

  void Speech.stop().catch(() => undefined);

  const played = await playQueueClips(
    ["sample"],
    activeLanguage,
    "voice-sample",
  ).catch(() => false);
  if (!played) await speakQueueLine(text);
}

/** Cuts off anything still being spoken, e.g. when the choice is switched off. */
export function stopQueueSpeech(): void {
  stopQueueClips();
  void Speech.stop().catch(() => undefined);
}

/**
 * How Bisaya says a place in line.
 *
 * The everyday form is ordinal - "ikaw naa sa ika-upat sa linya" - and from
 * eleven upwards Cebuano uses the Spanish-derived numbers (onse, dose, trese,
 * katorse, kinse ... bayente uno, trayenta dos) rather than the native
 * cardinals. Only the first place drops the "ika-" prefix ("una sa linya").
 */
const BISAYA_ORDINALS_BELOW_TWENTY: Record<number, string> = {
  1: "una",
  2: "ika-duha",
  3: "ika-tulo",
  4: "ika-upat",
  5: "ika-lima",
  6: "ika-unom",
  7: "ika-pito",
  8: "ika-walo",
  9: "ika-siyam",
  10: "ika-sampo",
  11: "ika-onse",
  12: "ika-dose",
  13: "ika-trese",
  14: "ika-katorse",
  15: "ika-kinse",
  16: "ika-disisais",
  17: "ika-disisiete",
  18: "ika-disiotsio",
  19: "ika-disinuwebe",
};

const BISAYA_TENS: Record<number, string> = {
  20: "bayente",
  30: "trayenta",
  40: "kwarenta",
  50: "singkwenta",
  60: "sisenta",
  70: "sitenta",
  80: "otsenta",
  90: "nobenta",
};

const BISAYA_UNITS = [
  "",
  "uno",
  "dos",
  "tres",
  "kwatro",
  "singko",
  "sais",
  "siyete",
  "otso",
  "nuwebe",
];

export function bisayaOrdinal(position: number): string {
  const n = Math.trunc(position);

  if (!Number.isFinite(n) || n < 1) return "";
  if (n < 20) return BISAYA_ORDINALS_BELOW_TWENTY[n] ?? "";
  if (n === 100) return "ika-siyento";
  // Past a hundred is not a real clinic line; the plain number still reads
  // clearly and this never happens in practice.
  if (n > 100) return `ika-${n}`;

  const tens = Math.floor(n / 10) * 10;
  const unit = n % 10;
  const tensWord = BISAYA_TENS[tens] ?? "";

  return unit === 0
    ? `ika-${tensWord}`
    : `ika-${tensWord} ${BISAYA_UNITS[unit]}`;
}
