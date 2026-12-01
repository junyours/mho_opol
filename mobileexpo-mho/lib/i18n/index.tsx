import * as SecureStore from "expo-secure-store";
import * as Localization from "expo-localization";
import { Platform } from "react-native";
import React, {
  createContext,
  useCallback,
  useContext,
  useEffect,
  useMemo,
  useState,
} from "react";

import { setSpeechLanguage } from "../queue-speech";
import {
  DEFAULT_LANGUAGE,
  translations,
  type Language,
  type TranslationKey,
} from "./translations";

export { DEFAULT_LANGUAGE, LANGUAGE_OPTIONS } from "./translations";
export type { Language, TranslationKey } from "./translations";

/**
 * The chosen language lives on the device, not the account - it is a
 * presentation preference, so it survives sign-out and applies before anyone
 * logs in (the auth landing needs it too). Mirrors the storage split used by
 * the auth session: localStorage on web, SecureStore on native.
 */
const LANGUAGE_KEY = "opoldocs_language";

function canUseWebStorage(): boolean {
  return (
    Platform.OS === "web" &&
    typeof window !== "undefined" &&
    typeof window.localStorage !== "undefined"
  );
}

/** Reads the saved language, or null when nobody has chosen one yet. */
export async function readStoredLanguageChoice(): Promise<Language | null> {
  try {
    const raw = canUseWebStorage()
      ? window.localStorage.getItem(LANGUAGE_KEY)
      : await SecureStore.getItemAsync(LANGUAGE_KEY);

    return raw === "en" || raw === "bisaya" ? raw : null;
  } catch {
    return null;
  }
}

/** Remembers a choice on this device. Also used when an account overrides it. */
export async function persistLanguage(language: Language): Promise<void> {
  await writeStoredLanguage(language);
}

/**
 * Maps a system locale tag onto one of the app's two languages.
 *
 * Cebuano and Filipino share the same orthography, so a Bisaya reader is
 * better served by the Bisaya UI than by an English one.
 */
export function languageFromTag(
  tag: string | null | undefined,
): Language | null {
  const value =
    typeof tag === "string" ? tag.trim().toLowerCase().replace(/_/g, "-") : "";
  if (!value) return null;

  const base = value.split("-")[0];
  if (base === "ceb" || base === "bis") return "bisaya";
  if (base === "fil" || base === "tl") return "bisaya";
  if (base === "en") return "en";

  return null;
}

/** The phone's own language - only consulted while nobody has chosen yet. */
export function detectSystemLanguage(): Language | null {
  try {
    if (canUseWebStorage()) {
      const tags =
        typeof navigator !== "undefined"
          ? (navigator.languages ?? [navigator.language])
          : [];

      for (const tag of tags) {
        const mapped = languageFromTag(tag);
        if (mapped) return mapped;
      }

      return null;
    }

    for (const locale of Localization.getLocales()) {
      const mapped = languageFromTag(locale.languageTag || locale.languageCode);
      if (mapped) return mapped;
    }
  } catch {
    // A missing locale plugin must never block the first paint.
  }

  return null;
}

/**
 * The language the app should open with, in priority order:
 * the account's saved pref → this device's stored choice → the system
 * language → Bisaya.
 */
export function resolveInitialLanguage(
  accountUser?: any,
  stored?: Language | null,
): Language {
  return (
    languageFromAccount(accountUser) ??
    stored ??
    detectSystemLanguage() ??
    DEFAULT_LANGUAGE
  );
}

/** The account's saved language, or null when it has never been chosen. */
export function languageFromAccount(user: any): Language | null {
  const raw =
    typeof user?.language_pref === "string"
      ? user.language_pref.trim().toLowerCase()
      : "";

  return raw === "en" || raw === "bisaya" ? (raw as Language) : null;
}

async function writeStoredLanguage(language: Language): Promise<void> {
  try {
    if (canUseWebStorage()) {
      window.localStorage.setItem(LANGUAGE_KEY, language);
      return;
    }

    await SecureStore.setItemAsync(LANGUAGE_KEY, language);
  } catch {
    // A failed write only costs the choice on the next launch.
  }
}

type Params = Record<string, string | number>;

function interpolate(template: string, params?: Params): string {
  if (!params) return template;

  return template.replace(/\{(\w+)\}/g, (match, name: string) =>
    params[name] != null ? String(params[name]) : match,
  );
}

type I18nValue = {
  language: Language;
  setLanguage: (language: Language) => void;
  t: (key: TranslationKey, params?: Params) => string;
};

const I18nContext = createContext<I18nValue | null>(null);

export function LanguageProvider({
  initialLanguage = DEFAULT_LANGUAGE,
  children,
}: {
  initialLanguage?: Language;
  children: React.ReactNode;
}) {
  const [language, setLanguageState] = useState<Language>(initialLanguage);

  const setLanguage = useCallback((next: Language) => {
    setLanguageState(next);
    void writeStoredLanguage(next);
  }, []);

  // Keep the two things that live outside React in step with the choice: the
  // document language (web) and the voice used for queue announcements.
  useEffect(() => {
    setSpeechLanguage(language);

    if (Platform.OS === "web" && typeof document !== "undefined") {
      document.documentElement.lang = language === "bisaya" ? "ceb" : "en";
    }
  }, [language]);

  const t = useCallback(
    (key: TranslationKey, params?: Params) =>
      interpolate(translations[key][language], params),
    [language],
  );

  const value = useMemo(
    () => ({ language, setLanguage, t }),
    [language, setLanguage, t],
  );

  return <I18nContext.Provider value={value}>{children}</I18nContext.Provider>;
}

export function useI18n(): I18nValue {
  const context = useContext(I18nContext);

  if (!context) {
    throw new Error("useI18n must be used within a LanguageProvider.");
  }

  return context;
}
