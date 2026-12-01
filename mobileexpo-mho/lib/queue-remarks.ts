import type { Language } from "./i18n/translations";

/**
 * The staff's skip/hold reasons, as the queue row stores them.
 *
 * They are written in Cebuano because the same text is printed on the public
 * monitor, where the patient reads it. The patient app follows the reader's
 * own language instead: a known reason is translated, and anything typed under
 * "Others (specify)" is shown exactly as the staff wrote it.
 */
const KNOWN_REMARKS: Record<string, { en: string; bisaya: string }> = {
  "wala sa pag tawag": {
    en: "Not present when called",
    bisaya: "Wala sa pag tawag",
  },
  "not present at the moment": {
    en: "Not present when called",
    bisaya: "Wala sa pag tawag",
  },
  "wala ni tunga": { en: "No show", bisaya: "Wala ni tunga" },
  "no show": { en: "No show", bisaya: "Wala ni tunga" },
  "gahulat sa lab result": {
    en: "Waiting for the lab result",
    bisaya: "Gahulat sa Lab result",
  },
  "awaiting lab result": {
    en: "Waiting for the lab result",
    bisaya: "Gahulat sa Lab result",
  },
  "gahulat sa documento": {
    en: "Waiting for a document",
    bisaya: "Gahulat sa documento",
  },
  "awaiting document": {
    en: "Waiting for a document",
    bisaya: "Gahulat sa documento",
  },
  "awaiting documents": {
    en: "Waiting for a document",
    bisaya: "Gahulat sa documento",
  },
  "wala sa queue": {
    en: "Not in queue",
    bisaya: "Wala sa queue",
  },
};

/** The reason in the patient's language, or the staff's own words. */
export function queueRemarkLabel(remark: unknown, language: Language): string {
  const text = typeof remark === "string" ? remark.trim() : "";
  if (!text) return "";

  const known = KNOWN_REMARKS[text.toLowerCase()];
  if (known) return known[language === "en" ? "en" : "bisaya"];

  return text;
}
