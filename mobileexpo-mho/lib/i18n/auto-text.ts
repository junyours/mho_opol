import type { Language } from "./translations";

/**
 * Cebuano rendering of the server's machine-written notification and chatbot
 * text.
 *
 * The backend bakes its queue/appointment messages into fixed English
 * sentences and stores them verbatim (encrypted) in `notifications.message`
 * and `messages.message_text`. Nothing about that content is key-based, so
 * instead of a migration the wording is mapped here, on the device, at render
 * time. The stored row is never touched - English is the source of truth.
 *
 * Because the source is prose rather than keys, the patterns below must stay
 * in step with the templates in:
 *   - mho-backend/app/Http/Controllers/QueueController.php
 *   - mho-backend/app/Http/Controllers/AppointmentController.php
 *   - mho-backend/app/Http/Controllers/TransactionController.php
 *   - mho-backend/app/Http/Controllers/ReschedulingController.php
 * A sentence the backend rewords simply falls through and shows in English.
 */

type Rule = [RegExp, string];

/**
 * Applied in order, so the longest, most specific sentence is claimed before a
 * shorter one can swallow part of it. Dates and doctor names are left as-is -
 * they are proper nouns/values, not translatable words.
 */
const RULES: Rule[] = [
  // ── Chatbot queue prefix ────────────────────────────────────────────────
  [/^Queue update: /, "Update sa pila: "],

  // ── "The queue has advanced" (patients behind the one who moved) ────────
  [
    /The queue has advanced\s*->\s*you are next in line, please be ready\./g,
    "Milambo na ang pila — ikaw na ang sunod, andama na.",
  ],
  [
    /The queue has advanced\s*->\s*you are now at position (\d+)(?:st|nd|rd|th)?\.\s*Next in line, please be ready\./g,
    "Milambo na ang pila — naas posisyon $1 ka na. Sunod sa pila, andama na.",
  ],
  [
    /The queue has advanced\s*->\s*you are now at position (\d+)(?:st|nd|rd|th)?\.\s*Nearing your turn, get ready\./g,
    "Milambo na ang pila — naas posisyon $1 ka na. Duol na ang imong turn, andama na.",
  ],
  [
    /The queue has advanced\s*->\s*you are now in position (\d+)(?:st|nd|rd|th)\s*->\s*near your turn\./g,
    "Milambo na ang pila — naas posisyon $1 ka na, duol na ang imong turn.",
  ],
  [
    /The queue has advanced\s*->\s*you are now at position (\d+)(?:st|nd|rd|th) in the queue\./g,
    "Milambo na ang pila — naas posisyon $1 ka na sa pila.",
  ],

  // ── "Your queue position has been updated" (re-ordered patients) ────────
  [
    /Your queue position has been updated\./g,
    "Gi-update ang imong posisyon sa pila.",
  ],
  [
    /You are at position (\d+)(?:st|nd|rd|th)?\s*->\s*next in line, please be ready\./g,
    "Naas posisyon $1 ka — sunod sa pila, andama na.",
  ],
  [
    /You are at position (\d+)(?:st|nd|rd|th)?\s*->\s*nearing your turn, get ready\./g,
    "Naas posisyon $1 ka — duol na ang imong turn, andama na.",
  ],
  [
    /You are now at position (\d+)(?:st|nd|rd|th)?\./g,
    "Naas posisyon $1 ka na.",
  ],

  // ── Position appended to the patient's own status change ────────────────
  [
    /You are at position (\d+)\.\s*You are next in line\s*->\s*please be ready\./g,
    "Naas posisyon $1 ka. Ikaw na ang sunod sa pila — andama na.",
  ],
  [
    /You are at position (\d+)\.\s*You are nearing your turn, get ready\./g,
    "Naas posisyon $1 ka. Duol na ang imong turn — andama na.",
  ],
  [
    /You are now in position (\d+)(?:st|nd|rd|th)\s*->\s*near your turn\./g,
    "Naas posisyon $1 ka na — duol na ang imong turn.",
  ],
  [
    /You are at position (\d+)(?:st|nd|rd|th) in the queue\./g,
    "Naas posisyon $1 ka sa pila.",
  ],
  [
    /Your queue position is now (\d+)(?:st|nd|rd|th)\./g,
    "Ang imong posisyon sa pila kay $1 na.",
  ],

  // ── Joining a queue ─────────────────────────────────────────────────────
  [
    /You have been added to the consultation queue\./g,
    "Gidugang ka na sa consultation queue.",
  ],
  [
    /You have been added to the laboratory queue\./g,
    "Gidugang ka na sa laboratory queue.",
  ],
  [/Your queue code is ([^.]+)\./g, "Ang imong queue code kay $1."],

  // ── Queue status ────────────────────────────────────────────────────────
  [/You are now waiting in the queue\./g, "Nagpaabot ka na karon sa pila."],
  [
    /You are now being called\. Please proceed to the consultation area\./g,
    "Gtawag ka na. Palihog adto sa consultation area.",
  ],
  [
    /Your consultation is done and payment is pending\./g,
    "Human na ang imong konsultasyon ug nagpaabot ang bayad.",
  ],
  [
    /Your queue entry is marked as done\. Thank you!/g,
    "Nahuman na ang imong entry sa pila. Salamat!",
  ],
  [
    /Your queue entry was temporarily skipped and will be called again\./g,
    "Temporaryong gilaktawan ang imong entry sa pila ug tawgon ra pag-usab.",
  ],
  [/Your queue entry was cancelled\./g, "Gikanselar ang imong entry sa pila."],
  [
    /Your queue entry has been placed on hold\./g,
    "Gibutang sa hold ang imong entry sa pila.",
  ],
  [
    /You are now next in line\. Please be ready\./g,
    "Ikaw na ang sunod sa pila. Andama na.",
  ],

  // ── Appointment / payment / doctor-change alerts ────────────────────────
  [
    /Your appointment has been approved on /g,
    "Naaprobahan ang imong appointment niadtong ",
  ],
  [
    /Your appointment has been approved\./g,
    "Naaprobahan na ang imong appointment.",
  ],
  [/Your appointment was rejected\./g, "Gisalikway ang imong appointment."],
  [
    /Your appointment has been rescheduled to /g,
    "Gi-reschedule ang imong appointment ngadto sa ",
  ],
  [/ with Dr\. /g, " kauban si Dr. "],
  [
    /Your doctor has been reassigned to /g,
    "Gi-assign pag-usab ang imong doctor ngadto kang ",
  ],
  [
    /Your doctor has been changed to /g,
    "Giilisan ang imong doctor ngadto kang ",
  ],
  [
    /Your queue place carries over - please proceed to their clinic\./g,
    "Padayon ang imong puwesto sa pila — palihog adto sa ilang clinic.",
  ],
  [/Your payment was completed\./g, "Nahuman na ang imong bayad."],

  // ── Fallbacks the app itself supplies when a row is thin ────────────────
  [/^No additional details available\.$/, "Walay dugang nga detalye."],

  // ── Bracket markers the notification parser promotes to a title ─────────
  [/^Queue Position Update$/, "Update sa Posisyon sa Pila"],
  [/^Queue Joined$/, "Gidugang sa Pila"],
  [/^Queue Update$/, "Update sa Pila"],
  [/^Queue Skipped$/, "Gilaktawan sa Pila"],
  [/^Queue On Hold$/, "Naka-hold sa Pila"],
  [/^Position Updated$/, "Gi-update ang Posisyon"],
  [/^Appointment Approved$/, "Naaprobahan ang Appointment"],
  [/^Appointment Rejected$/, "Gisalikway ang Appointment"],
  [/^Appointment Rescheduled$/, "Gi-reschedule ang Appointment"],
  [/^Payment Received$/, "Nadawat ang Bayad"],
  [/^Doctor Changed$/, "Giilisan ang Doctor"],
  [/^Now Serving$/, "Giserbisyohan Karon"],
  [/^Appointment Update$/, "Update sa Appointment"],
  [/^Payment Update$/, "Update sa Bayad"],
  [/^System Update$/, "Update sa Sistema"],
];

/**
 * Renders a stored English notification or chatbot sentence in the chosen
 * language. English is returned untouched - that is already how the text is
 * stored - and anything unrecognised also falls through unchanged.
 */
export function translateAutoText(text: string, language: Language): string {
  const value = typeof text === "string" ? text : "";
  if (!value || language === "en") return value;

  return RULES.reduce(
    (current, [pattern, replacement]) => current.replace(pattern, replacement),
    value,
  );
}
