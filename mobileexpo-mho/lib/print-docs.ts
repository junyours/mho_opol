/**
 * Printable documents for the patient app.
 *
 * The web dashboards render these as Blade print views. On mobile the same
 * four documents (consultation summary, prescription, laboratory result,
 * payment receipt) are rebuilt here as standalone HTML that mirrors those
 * print views layout-for-layout, because the Blade pages load Tailwind from
 * a linked stylesheet and their own data through a browser session - neither
 * of which exists on a phone.
 *
 * One HTML string is produced per document and used twice: rendered in the
 * preview WebView, and handed to expo-print for the print sheet / PDF. That
 * keeps the preview and the exported PDF identical.
 */
import * as Print from "expo-print";
import * as Sharing from "expo-sharing";
import { File, Paths } from "expo-file-system";
import { Platform } from "react-native";

import { APP_BASE_URL } from "./api";

export type PrintDoc = {
  /** Sheet heading, e.g. "Consultation Summary". */
  title: string;
  /** Base name handed to the share sheet, e.g. "prescription". */
  fileName: string;
  /** Complete standalone HTML document. */
  html: string;
};

// --- Small helpers ---------------------------------------------------------

function esc(value: unknown): string {
  return String(value ?? "")
    .replace(/&/g, "&amp;")
    .replace(/</g, "&lt;")
    .replace(/>/g, "&gt;")
    .replace(/"/g, "&quot;")
    .replace(/'/g, "&#039;");
}

function text(value: unknown, fallback = "-"): string {
  const raw = String(value ?? "").trim();
  return raw === "" ? fallback : raw;
}

/** The public MHO logo, served as a plain asset (no auth). */
const LOGO_URL = `${APP_BASE_URL}/images/MHOLogoV2.png`;

/**
 * An image that has to be fetched before the document is shown or printed.
 * Signatures live behind auth:sanctum; the logo is public but is inlined too
 * so the print engine never has to reach the network mid-render.
 * `resolveAuthImages` swaps the marker for an inline data URI.
 */
function inlineImg(url: string, className: string, alt: string): string {
  return `<img class="${className}" alt="${esc(alt)}" src="" data-auth-src="${url}">`;
}

// --- Shared stylesheet -----------------------------------------------------
// Reproduces the computed values of the Tailwind utilities used by the print
// views. The backend overrides a few slate tiers, so `line` keeps an oklch()
// value with a hex fallback for older print engines.

const BASE_CSS = `
  *, *::before, *::after {
    box-sizing: border-box;
    -webkit-print-color-adjust: exact;
    print-color-adjust: exact;
  }
  @page { margin: 10mm 12mm; }
  body {
    margin: 0;
    background: #f1f5f9;
    color: #0f172a;
    font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto,
      "Helvetica Neue", Arial, sans-serif;
    font-size: 14px;
    line-height: 1.5;
  }
  .page { max-width: 1150px; margin: 0 auto; padding: 16px; }
  .page-sm { max-width: 384px; margin: 0 auto; padding: 16px; }
  .shell {
    background: #fff;
    border: 1px solid #c3ccd7;
    border-radius: 24px;
    overflow: hidden;
  }
  @media print {
    body { background: #fff; }
    .page, .page-sm { padding: 0; max-width: none; }
    .shell { border: 0; border-radius: 0; }
    .page-break { page-break-before: always; }
  }

  /* Letterhead */
  .letterhead {
    border-bottom: 4px double #0f172a;
    padding: 24px 32px 16px;
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 16px;
  }
  .lh-left { display: flex; align-items: flex-start; gap: 16px; min-width: 0; }
  .logo { width: 52px; height: 52px; object-fit: contain; flex-shrink: 0; margin-top: 2px; }
  .org {
    font-size: 12.5px;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.35em;
    color: #64748b;
  }
  .doc-title {
    margin: 4px 0 0;
    font-size: 24px;
    font-weight: 700;
    letter-spacing: 0.025em;
    color: #0f172a;
    line-height: 1.2;
  }
  .doc-meta { font-size: 12.5px; color: #64748b; margin-top: 4px; }
  .lh-right { text-align: right; flex-shrink: 0; padding-top: 4px; }
  .mini-label {
    font-size: 11px;
    text-transform: uppercase;
    letter-spacing: 0.1em;
    color: #8794a6;
  }
  .mini-value { font-size: 13.6px; font-weight: 500; color: #475569; margin-top: 4px; }

  /* Patient / doctor strips */
  .strip { display: grid; border-bottom: 1px solid #d5dbe3; padding: 0 24px; }
  .strip-2 { grid-template-columns: repeat(2, minmax(0, 1fr)); }
  .strip-3 { grid-template-columns: repeat(3, minmax(0, 1fr)); }
  .cell { padding: 12px 16px; }
  .cell:first-child { padding-left: 0; }
  .cell:last-child { padding-right: 0; }
  .cell + .cell { border-left: 1px solid #d5dbe3; }
  .strip-info {
    display: grid;
    grid-template-columns: repeat(5, minmax(0, 1fr));
    gap: 16px;
    padding: 16px 24px;
    border-bottom: 1px solid #d5dbe3;
  }
  .cell-label {
    font-size: 10.9px;
    text-transform: uppercase;
    letter-spacing: 0.1em;
    color: #8794a6;
  }
  .cell-value { font-size: 14px; font-weight: 600; color: #0f172a; margin-top: 4px; }
  .cell-value-sm { font-size: 12.5px; color: #475569; margin-top: 4px; }

  /* Split (diagnosis | treatment) */
  .split {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    border-bottom: 1px solid #d5dbe3;
  }
  .split > div { padding: 20px 32px; }
  .split > div + div { border-left: 1px solid #d5dbe3; }
  .sec {
    font-size: 11.2px;
    text-transform: uppercase;
    letter-spacing: 0.1em;
    color: #8794a6;
  }
  .pre {
    font-size: 13.6px;
    color: #334155;
    white-space: pre-line;
    line-height: 1.625;
    margin-top: 8px;
  }
  .pad { padding: 24px 32px; }

  /* Ruled prescription pad + tables */
  .ruled {
    background-image: repeating-linear-gradient(
      to bottom,
      transparent,
      transparent 34px,
      #d5dbe3 34px,
      #d5dbe3 35px
    );
  }
  .tbl { width: 100%; border-collapse: collapse; text-align: left; font-size: 13.1px; color: #334155; }
  .tbl th {
    font-size: 10.9px;
    text-transform: uppercase;
    letter-spacing: 0.1em;
    color: #8794a6;
    font-weight: 600;
    padding: 0 16px 8px 0;
  }
  .tbl td { padding: 8px 16px 8px 0; border-bottom: 1px solid #d5dbe3; vertical-align: top; }
  .tbl tr:last-child td { border-bottom: 0; }
  .tbl th:last-child, .tbl td:last-child { padding-right: 0; }
  .tbl .strong { font-weight: 600; color: #0f172a; }
  .tbl .empty { color: #64748b; padding: 12px 0; }

  /* Rx mark + writing area */
  .rx-area { display: flex; gap: 24px; padding: 24px 32px; }
  .rx-mark {
    font-family: Georgia, "Times New Roman", serif;
    font-style: italic;
    line-height: 1;
    font-size: 48px;
    color: #0f172a;
    flex-shrink: 0;
    padding-top: 4px;
  }
  .rx-items { flex: 1; min-width: 0; }
  .rx-chunk + .rx-chunk { margin-top: 24px; }

  /* Prescription signature footer */
  .sig-row {
    border-top: 1px solid #d5dbe3;
    padding: 20px 32px;
    display: flex;
    align-items: flex-end;
    justify-content: space-between;
    gap: 24px;
  }
  .sig-note { font-size: 11.5px; color: #8794a6; }
  .sig { text-align: right; flex-shrink: 0; }
  .sig-box {
    height: 64px;
    width: 224px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 12.5px;
    color: #8794a6;
    border-bottom: 1px solid #a7b1c0;
    overflow: hidden;
  }
  .sig-box img { max-height: 64px; max-width: 100%; object-fit: contain; }
  .sig-name { margin-top: 8px; font-size: 13.6px; font-weight: 600; color: #0f172a; }
  .sig-cap {
    font-size: 10.9px;
    text-transform: uppercase;
    letter-spacing: 0.1em;
    color: #8794a6;
    margin-top: 2px;
  }

  /* Laboratory header */
  .lab-head {
    padding: 16px 24px;
    text-align: center;
    border-bottom: 1px solid #d5dbe3;
    background: linear-gradient(to right, rgba(236, 253, 245, 0.5), #fff, rgba(236, 253, 245, 0.5));
  }
  .gov { font-size: 10.9px; color: #64748b; line-height: 1; }
  .gov + .gov { margin-top: 2px; }
  .lab-title-row {
    position: relative;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    margin-top: 6px;
  }
  .lab-logo {
    position: absolute;
    left: 0;
    top: 50%;
    transform: translateY(-50%);
    width: 44px;
    height: 44px;
    object-fit: contain;
  }
  .lab-title {
    margin: 0;
    padding-left: 56px;
    font-size: 16px;
    font-weight: 700;
    letter-spacing: 0.025em;
    color: #0f172a;
    line-height: 1;
  }
  .lab-loc { font-size: 11.2px; color: #64748b; line-height: 1; margin-top: 2px; }
  .badge {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    margin-top: 6px;
    padding: 4px 12px;
    border-radius: 999px;
    background: #fff;
    border: 1px solid #d1fae5;
    color: #15803d;
    font-size: 11.2px;
    font-weight: 600;
  }
  .badge svg { width: 14px; height: 14px; }

  /* Laboratory body */
  .res-body { padding: 24px; }
  .res-body > * + * { margin-top: 24px; }
  .res-title { text-align: center; font-size: 14px; font-weight: 600; color: #1e293b; margin: 0; }
  .cols-2 { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px; }
  .cols-2-title {
    font-size: 11.2px;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.025em;
    color: #64748b;
    text-align: center;
    margin: 0 0 8px;
  }
  .boxed { border: 1px solid #c3ccd7; border-radius: 12px; overflow: hidden; }
  .boxed table { width: 100%; border-collapse: collapse; font-size: 12.5px; }
  .boxed td { padding: 10px 14px; border-bottom: 1px solid #d5dbe3; }
  .boxed tr:last-child td { border-bottom: 0; }
  .boxed td.k { font-weight: 500; color: #334155; width: 50%; }
  .boxed td.k3 { font-weight: 500; color: #334155; width: 33.3%; }
  .print-input {
    display: block;
    width: 100%;
    border: 1px solid #c3ccd7;
    border-radius: 8px;
    padding: 6px 11px;
    font-size: 12.5px;
    color: #334155;
    min-height: 30px;
  }
  .cbc th {
    text-align: left;
    padding: 12px 16px;
    font-weight: 600;
    color: #334155;
    background: #eceff4;
    border-bottom: 1px solid #c3ccd7;
  }
  .cbc th:first-child { width: 33.3%; }
  .cbc td { padding: 12px 16px; }
  .cbc td.k { font-weight: 500; color: #1e293b; }
  .cbc td.normal { color: #475569; }
  .cbc td.normal-sm { color: #475569; font-size: 11.5px; line-height: 1.35; }
  .cbc tr.group td {
    background: #f1f5f9;
    border-top: 2px solid #c3ccd7;
    padding: 10px 16px;
    font-weight: 600;
    color: #334155;
    text-transform: uppercase;
    font-size: 12px;
    letter-spacing: 0.025em;
  }
  .attach { text-align: center; }
  .attach img {
    max-height: 320px;
    width: auto;
    max-width: 100%;
    object-fit: contain;
    border: 1px solid #c3ccd7;
    border-radius: 8px;
  }
  .lab-sigs {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 24px;
    padding-top: 16px;
    border-top: 1px solid #d5dbe3;
  }
  .lab-sig { text-align: center; }
  .lab-sig-img {
    height: 56px;
    display: flex;
    align-items: flex-end;
    justify-content: center;
    margin-bottom: -6px;
  }
  .lab-sig-img img { max-height: 64px; max-width: 200px; width: auto; object-fit: contain; }
  .lab-sig-name { font-size: 12.5px; color: #334155; }
  .lab-sig-names {
    font-size: 10.9px;
    font-weight: 600;
    color: #334155;
    text-transform: uppercase;
    letter-spacing: 0.025em;
    line-height: 1.35;
  }
  .lab-sig-role { margin-top: 4px; font-size: 16px; font-weight: 700; color: #0f172a; }
  .lab-sig-role-sm { font-size: 14.4px; font-weight: 700; color: #0f172a; text-transform: uppercase; letter-spacing: 0.025em; margin-top: 4px; }
  .lab-sig-lic { font-size: 10.4px; color: #8794a6; margin-top: 2px; }
  .lab-sig-lic-sm { font-size: 10.4px; color: #64748b; margin-top: 4px; }

  /* Payment receipt */
  .receipt {
    background: #fff;
    border: 1px solid #c3ccd7;
    border-top-left-radius: 16px;
    border-top-right-radius: 16px;
    padding: 24px 24px 20px;
  }
  .receipt-head { display: flex; flex-direction: column; align-items: center; text-align: center; }
  .logo-sm { width: 42px; height: 42px; object-fit: contain; margin-bottom: 8px; }
  .rc-org { font-size: 10.9px; text-transform: uppercase; letter-spacing: 0.3em; color: #8794a6; }
  .rc-org-sub { font-size: 10.9px; color: #8794a6; }
  .rc-state { margin-top: 12px; font-size: 16px; font-weight: 700; letter-spacing: 0.025em; }
  .rc-final { color: #047857; }
  .rc-review { color: #b45309; }
  .rc-ref {
    margin-top: 4px;
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 11.5px;
    color: #8794a6;
  }
  .dashed { border-top: 1px dashed #a7b1c0; margin: 16px 0; }
  .dashed-tight { border-top: 1px dashed #a7b1c0; margin-top: 16px; padding-top: 12px; }
  .dashed-strong { border-top: 2px dashed #a7b1c0; margin-top: 16px; padding-top: 12px; }
  .figures { font-variant-numeric: tabular-nums; font-feature-settings: "tnum" 1; }
  .rc-line { display: flex; justify-content: space-between; gap: 12px; font-size: 13.6px; }
  .rc-line + .rc-line { margin-top: 4px; }
  .rc-k { color: #64748b; }
  .rc-v { color: #334155; text-align: right; }
  .rc-v-strong { font-weight: 600; color: #0f172a; text-align: right; }
  .rc-net-row { display: flex; justify-content: space-between; align-items: baseline; }
  .rc-net-k { font-size: 14px; font-weight: 700; color: #0f172a; }
  .rc-net-v { font-size: 16px; font-weight: 700; color: #0f172a; }
  .rc-paid { font-size: 18px; font-weight: 700; }
  .cap { text-transform: capitalize; }
  .rc-thanks { margin-top: 16px; padding-top: 12px; border-top: 1px dashed #a7b1c0; text-align: center; }
  .rc-thanks-final { font-size: 11.5px; color: #8794a6; }
  .rc-thanks-review { font-size: 11.5px; color: #b45309; }
  .torn {
    height: 14px;
    background-image:
      linear-gradient(-45deg, transparent 8px, #fff 8px),
      linear-gradient(45deg, transparent 8px, #fff 8px);
    background-size: 16px 32px;
    background-position: left bottom;
    background-repeat: repeat-x;
  }
`;

function wrap(body: string): string {
  return `<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<style>${BASE_CSS}</style>
</head>
<body>
${body}
</body>
</html>`;
}

const LOGO = inlineImg(LOGO_URL, "logo", "Opol MHO logo");

/** The ℞ glyph used by the prescription writing area. */
const RX_MARK = "&#8478;";

// --- Shared input shapes ---------------------------------------------------

export type MedicineLine = {
  name: string;
  dosage: string;
  frequency: string;
  duration: string;
  instructions: string;
};

function medicineRows(medicines: MedicineLine[]): string {
  if (!medicines.length) {
    return `<tr><td colspan="5" class="empty">No prescription items recorded.</td></tr>`;
  }
  return medicines
    .map(
      (m) =>
        `<tr>
          <td class="strong">${esc(text(m.name))}</td>
          <td>${esc(text(m.dosage))}</td>
          <td>${esc(text(m.frequency))}</td>
          <td>${esc(text(m.duration))}</td>
          <td>${esc(text(m.instructions))}</td>
        </tr>`,
    )
    .join("");
}

const MEDICINE_HEAD = `<thead><tr>
  <th>Medicine</th><th>Dosage</th><th>Frequency</th><th>Duration</th><th>Instructions</th>
</tr></thead>`;

// --- 1. Consultation summary ----------------------------------------------

export type ConsultationSummaryInput = {
  patientName: string;
  doctor: string;
  visitDate: string;
  diagnosis: string;
  treatment: string;
  medicines: MedicineLine[];
};

export function consultationSummaryDoc(
  input: ConsultationSummaryInput,
): PrintDoc {
  const body = `
  <div class="page">
    <div class="shell">
      <div class="letterhead">
        <div class="lh-left">
          ${LOGO}
          <div>
            <div class="org">Opol Primary Healthcare</div>
            <h1 class="doc-title">CONSULTATION SUMMARY</h1>
            <div class="doc-meta">Visit: ${esc(text(input.visitDate))}</div>
          </div>
        </div>
      </div>

      <div class="strip strip-2">
        <div class="cell">
          <div class="cell-label">Patient</div>
          <div class="cell-value">${esc(text(input.patientName))}</div>
        </div>
        <div class="cell">
          <div class="cell-label">Doctor</div>
          <div class="cell-value">${esc(text(input.doctor))}</div>
        </div>
      </div>

      <div class="split">
        <div>
          <div class="sec">Diagnosis</div>
          <div class="pre">${esc(text(input.diagnosis, "No diagnosis recorded."))}</div>
        </div>
        <div>
          <div class="sec">Treatment Notes</div>
          <div class="pre">${esc(text(input.treatment, "No treatment notes recorded."))}</div>
        </div>
      </div>

      <div class="pad">
        <div class="sec" style="margin-bottom:12px">Prescription Items</div>
        <div class="ruled">
          <table class="tbl">${MEDICINE_HEAD}<tbody>${medicineRows(input.medicines)}</tbody></table>
        </div>
      </div>
    </div>
  </div>`;

  return {
    title: "Consultation Summary",
    fileName: "consultation-summary",
    html: wrap(body),
  };
}

// --- 2. Prescription -------------------------------------------------------

export type PrescriptionReceiptInput = {
  patientName: string;
  doctor: string;
  doctorInfo: string;
  prescribedAt: string;
  treatment: string;
  medicines: MedicineLine[];
  /** Doctor's signature image URL (auth-protected). */
  signatureUrl?: string | null;
};

export function prescriptionReceiptDoc(
  input: PrescriptionReceiptInput,
): PrintDoc {
  // The web pad writes six medicines per ruled page; a longer list starts a
  // fresh page so the ruling never runs off the sheet.
  const CHUNK = 6;
  const chunks: MedicineLine[][] = [];
  if (input.medicines.length === 0) {
    chunks.push([]);
  } else {
    for (let i = 0; i < input.medicines.length; i += CHUNK) {
      chunks.push(input.medicines.slice(i, i + CHUNK));
    }
  }

  const items = chunks
    .map(
      (chunk, index) =>
        `<div class="rx-chunk${index > 0 ? " page-break" : ""} ruled">
          <table class="tbl">${MEDICINE_HEAD}<tbody>${medicineRows(chunk)}</tbody></table>
        </div>`,
    )
    .join("");

  const signature = input.signatureUrl
    ? inlineImg(input.signatureUrl, "", "Signature")
    : "No signature";

  const body = `
  <div class="page">
    <div class="shell">
      <div class="letterhead">
        <div class="lh-left">
          ${LOGO}
          <div>
            <div class="org">Opol Primary Healthcare</div>
            <h1 class="doc-title">PRESCRIPTION</h1>
          </div>
        </div>
        <div class="lh-right">
          <div class="mini-label">Reference</div>
          <div class="mini-value">Prescribed: ${esc(text(input.prescribedAt))}</div>
        </div>
      </div>

      <div class="strip strip-3">
        <div class="cell">
          <div class="cell-label">Patient</div>
          <div class="cell-value">${esc(text(input.patientName))}</div>
        </div>
        <div class="cell">
          <div class="cell-label">Doctor</div>
          <div class="cell-value">${esc(text(input.doctor))}</div>
        </div>
        <div class="cell">
          <div class="cell-label">Doctor Info</div>
          <div class="cell-value-sm">${esc(text(input.doctorInfo))}</div>
        </div>
      </div>

      <div class="rx-area">
        <div class="rx-mark">${RX_MARK}</div>
        <div class="rx-items">${items}</div>
      </div>

      <div class="pad" style="border-top:1px solid #d5dbe3;padding-top:20px;padding-bottom:20px">
        <div class="cell-label">Treatment Notes</div>
        <div class="pre" style="margin-top:8px">${esc(text(input.treatment))}</div>
      </div>

      <div class="sig-row">
        <div class="sig-note">This prescription is valid only when signed by the attending Doctor.</div>
        <div class="sig">
          <div class="sig-box">${signature}</div>
          <div class="sig-name">${esc(text(input.doctor))}</div>
          <div class="sig-cap">Doctor Signature</div>
        </div>
      </div>
    </div>
  </div>`;

  return {
    title: "Prescription",
    fileName: "prescription",
    html: wrap(body),
  };
}

// --- 3. Laboratory result --------------------------------------------------

export type LabItem = { testName: string; result: string };

export type LabResultInput = {
  patientName: string;
  patientAge?: number | null;
  patientSex?: string | null;
  date: string;
  address?: string | null;
  serviceName: string;
  /** X-ray / ultrasound free text, shown when there are no structured fields. */
  bodyPart?: string | null;
  examType?: string | null;
  findings?: string | null;
  notes?: string | null;
  items?: LabItem[];
  performedByName?: string | null;
  performedBySignatureUrl?: string | null;
  images?: string[];
};

/** Case/punctuation-insensitive key so `WBC Count` matches `wbc_count`. */
function normalizeKey(value: string): string {
  return String(value)
    .toLowerCase()
    .replace(/[^a-z0-9]/g, "");
}

function valueLookup(items: LabItem[]): (key: string) => string {
  const map: Record<string, string> = {};
  items.forEach((item) => {
    map[normalizeKey(item.testName)] = item.result;
  });
  return (key: string) => {
    const found = map[normalizeKey(key)];
    return found === undefined || found === "" ? "-" : found;
  };
}

function boxedTable(rows: string, keyClass = "k"): string {
  return `<div class="boxed"><table><tbody>${rows
    .split("|")
    .map(
      (row) =>
        `<tr><td class="${keyClass}">${row.split("~")[0]}</td><td><div class="print-input">${
          row.split("~")[1]
        }</div></td></tr>`,
    )
    .join("")}</tbody></table></div>`;
}

/** A labelled row list rendered through the boxed-table helper. */
function keyedRows(
  labels: string[],
  val: (key: string) => string,
  keyClass = "k",
): string {
  return labels
    .map((label) => `${esc(label.toUpperCase())}~${esc(val(label))}`)
    .join("|");
}

export function labResultDoc(input: LabResultInput): PrintDoc {
  const val = valueLookup(input.items ?? []);
  const exam = (input.serviceName || "").toLowerCase();

  const ageSex = [
    input.patientAge ? `${input.patientAge} yrs` : "",
    input.patientSex
      ? input.patientSex.charAt(0).toUpperCase() + input.patientSex.slice(1)
      : "",
  ]
    .filter(Boolean)
    .join(" / ");

  const sections: string[] = [];

  if (exam.includes("fecal") || exam.includes("stool")) {
    sections.push(`<div><h3 class="res-title">FECALYSIS RESULT</h3></div>`);
    sections.push(`<div class="cols-2">
      <div>
        <p class="cols-2-title">Macroscopic Examination</p>
        ${boxedTable(keyedRows(["Color", "Consistency"], val))}
      </div>
      <div>
        <p class="cols-2-title">Microscopic Examination</p>
        ${boxedTable(
          keyedRows(
            [
              "Pus Cells",
              "Red Blood Cells",
              "Bacteria",
              "Fat Globules",
              "Amoeba",
              "Ova Egg",
              "Result",
            ],
            val,
          ),
        )}
      </div>
    </div>`);
  }

  if (exam.includes("urinal") || exam.includes("urine")) {
    sections.push(`<div><h3 class="res-title">URINALYSIS RESULT</h3></div>`);
    sections.push(
      boxedTable(
        keyedRows(
          [
            "Color",
            "Sp. Gravity",
            "Reaction",
            "Sugar",
            "Protein",
            "Transparency",
          ],
          val,
          "k3",
        ),
      ),
    );
    sections.push(`<div><p class="cols-2-title">Microscopic</p>
      ${boxedTable(
        keyedRows(
          [
            "Pus Cells",
            "RBC",
            "Epithelium",
            "Bacteria",
            "Crystal",
            "Mucous Threads",
            "Others",
          ],
          val,
          "k3",
        ),
      )}
    </div>`);
  }

  if (exam.includes("cbc") || exam.includes("blood count")) {
    const cbcRow = (
      label: string,
      key: string,
      normal: string,
      small = false,
    ) =>
      `<tr>
        <td class="k">${esc(label)}</td>
        <td><div class="print-input">${esc(val(key))}</div></td>
        <td class="${small ? "normal-sm" : "normal"}">${normal}</td>
      </tr>`;

    sections.push(`<div><h3 class="res-title">COMPLETE BLOOD COUNT</h3></div>`);
    sections.push(`<div class="boxed">
      <table class="cbc">
        <thead><tr><th></th><th>RESULT</th><th>NORMAL</th></tr></thead>
        <tbody>
          ${cbcRow("White Blood Cell (WBC)", "WBC Count", "5,000 &ndash; 10,000 cells/mm&sup3;")}
          ${cbcRow("Red Blood Cell (RBC)", "RBC Count", "F: 4.0&ndash;5.5 x 10/L<br>M: 4.5&ndash;5.9 x 10/L", true)}
          ${cbcRow("Hemoglobin", "Hemoglobin", "F: 11.7 &ndash; 14.5 g/dL<br>M: 13.7 &ndash; 16.7 g/dL", true)}
          ${cbcRow("Hematocrit", "Hematocrit", "F: 36.1 &ndash; 44.3 vol%<br>M: 40.5 &ndash; 49.7 vol%", true)}
          ${cbcRow("Platelet Count", "Platelet Count", "150&ndash;450x10/L")}
          <tr class="group"><td colspan="3">RED BLOOD CELL INDICES</td></tr>
          ${cbcRow("Mean Cell Volume (MCV)", "MCV", "82&ndash;90 fL")}
          ${cbcRow("Mean Cell Hemoglobin (MCH)", "MCH", "27&ndash;31 pg")}
          ${cbcRow("Mean Cell Hemoglobin Concentration (MCHC)", "MCHC", "32&ndash;36 g/dL")}
          ${cbcRow("RDW-C", "RDW-C", "11&ndash;16 %")}
          <tr class="group"><td colspan="3">DIFFERENTIAL COUNT</td></tr>
          ${cbcRow("Neutrophils", "Neutrophils", "50.0&ndash;62.0%")}
          ${cbcRow("Lymphocytes", "Lymphocytes", "20.0&ndash;40.0%")}
          ${cbcRow("Monocytes", "Monocytes", "4.0&ndash;10.0%")}
          ${cbcRow("Eosinophils", "Eosinophils", "0.0&ndash;5.0%")}
          ${cbcRow("Basophils", "Basophils", "0.0&ndash;1.0%")}
        </tbody>
      </table>
    </div>`);
  }

  const hasStructured = (input.items ?? []).length > 0;
  const isNamedPanel =
    exam.includes("fecal") ||
    exam.includes("stool") ||
    exam.includes("urinal") ||
    exam.includes("urine") ||
    exam.includes("cbc") ||
    exam.includes("blood count");

  if (!isNamedPanel) {
    sections.push(`<div><h3 class="res-title">LABORATORY RESULT</h3></div>`);

    if (hasStructured) {
      sections.push(
        boxedTable(
          (input.items ?? [])
            .map(
              (item) => `${esc(text(item.testName))}~${esc(text(item.result))}`,
            )
            .join("|"),
          "k3",
        ),
      );
    } else {
      // Imaging studies carry no field map - the narrative findings are the
      // result, so they stand in for the table body.
      const fallback: string[] = [];
      if (input.bodyPart || input.examType) {
        fallback.push(
          `Examination~${esc(text(input.bodyPart || input.examType))}`,
        );
      }
      if (input.findings)
        fallback.push(`Findings~${esc(text(input.findings))}`);
      if (input.notes) fallback.push(`Notes~${esc(text(input.notes))}`);
      sections.push(
        fallback.length
          ? boxedTable(fallback.join("|"))
          : `<div class="boxed"><table><tbody><tr><td class="empty" colspan="2">No result recorded.</td></tr></tbody></table></div>`,
      );
    }
  }

  if (input.images && input.images.length > 0) {
    sections.push(`<div>
      <p class="sec" style="margin-bottom:8px">Attachments</p>
      ${input.images.map((image) => `<div class="attach"><img src="${image}" alt="Attachment"></div>`).join("")}
    </div>`);
  }

  const performerSignature = input.performedBySignatureUrl
    ? inlineImg(input.performedBySignatureUrl, "", "Signature")
    : "";

  sections.push(`<div class="lab-sigs">
    <div class="lab-sig">
      <div class="lab-sig-img">${performerSignature}</div>
      <p class="lab-sig-names">GLEZEAL J. MACALISANG, RMT / GLENN D. ARACENA, RMT / AIRA COLEEN MURING, RMT</p>
      <p class="lab-sig-role">Medical Technologist</p>
      <p class="lab-sig-lic">LIC.NO. 0108927 / LIC.NO. 0045183 / LIC.NO. 0090878</p>
    </div>
    <div class="lab-sig">
      <div class="lab-sig-img">${performerSignature}</div>
      <p class="lab-sig-name">RAMON M. NERY, M.D</p>
      <p class="lab-sig-role-sm">Pathologist</p>
      <p class="lab-sig-lic-sm">LIC.NO.52588</p>
    </div>
  </div>`);

  const body = `
  <div class="page">
    <div class="shell">
      <div class="lab-head">
        <p class="gov">Republic of the Philippines</p>
        <p class="gov">Province of Misamis Oriental</p>
        <p class="gov">City/Municipality of Opol</p>
        <div class="lab-title-row">
          ${inlineImg(LOGO_URL, "lab-logo", "Logo")}
          <h2 class="lab-title">OPOL MUNICIPAL HEALTH CENTER</h2>
        </div>
        <p class="lab-loc">Opol, Misamis Oriental</p>
        <div class="badge">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10 2v7.31"/><path d="M14 9.3V2"/><path d="M8.5 2h7"/><path d="M14 9.3a6.5 6.5 0 1 1-4 0"/><path d="M5.52 16h12.96"/></svg>
          LABORATORY RESULT FORM
        </div>
      </div>

      <div class="strip-info">
        <div>
          <p class="cell-label" style="margin-bottom:4px">Patient</p>
          <p class="cell-value">${esc(text(input.patientName))}</p>
        </div>
        <div>
          <p class="cell-label" style="margin-bottom:4px">Age / Sex</p>
          <p class="cell-value">${esc(text(ageSex))}</p>
        </div>
        <div>
          <p class="cell-label" style="margin-bottom:4px">Date</p>
          <p class="cell-value">${esc(text(input.date))}</p>
        </div>
        <div>
          <p class="cell-label" style="margin-bottom:4px">Address</p>
          <p class="cell-value">${esc(text(input.address))}</p>
        </div>
        <div>
          <p class="cell-label" style="margin-bottom:4px">Service</p>
          <p class="cell-value">${esc(text(input.serviceName, "Laboratory"))}</p>
        </div>
      </div>

      <div class="res-body">
        ${sections.join("")}
      </div>
    </div>
  </div>`;

  return {
    title: "Laboratory Result",
    fileName: "laboratory-result",
    html: wrap(body),
  };
}

// --- 4. Payment receipt ----------------------------------------------------

export type PaymentReceiptInput = {
  referenceNumber: string;
  date: string;
  patientName: string;
  doctor: string;
  services: { name: string; price: number }[];
  gross: number;
  discountType: string;
  discountAmount: number;
  net: number;
  paymentMode: string;
  paid: number;
  change: number;
  /** A pending bill prints dashes where the figures would be. */
  pending: boolean;
};

export function paymentReceiptDoc(input: PaymentReceiptInput): PrintDoc {
  // The web receipt prints figures as "PHP 1,234.00".
  const money = (value: number) =>
    `PHP ${value.toLocaleString("en-US", {
      minimumFractionDigits: 2,
      maximumFractionDigits: 2,
    })}`;
  const figure = (value: number) => (input.pending ? "-" : money(value));

  const servicesHtml = input.services.length
    ? input.services
        .map(
          (service) =>
            `<div class="rc-line figures"><span class="rc-k" style="color:#334155">${esc(
              text(service.name),
            )}</span><span class="rc-v-strong">${esc(money(service.price))}</span></div>`,
        )
        .join("")
    : `<div class="rc-line" style="color:#8794a6"><span>-</span><span>-</span></div>`;

  const stateClass = input.pending ? "rc-review" : "rc-final";
  const stateLabel = input.pending ? "PAYMENT REVIEW" : "OFFICIAL RECEIPT";

  const body = `
  <div class="page-sm">
    <div class="receipt">
      <div class="receipt-head">
        ${inlineImg(LOGO_URL, "logo-sm", "Opol MHO logo")}
        <div class="rc-org">Opol Primary Healthcare</div>
        <div class="rc-org-sub">Municipal Health Office</div>
        <div class="rc-state ${stateClass}">${stateLabel}</div>
        <div class="rc-ref">
          <span>Ref #${esc(text(input.referenceNumber))}</span>
          <span>&middot; ${esc(text(input.date))}</span>
        </div>
      </div>

      <div class="dashed"></div>

      <div class="figures">
        <div class="rc-line">
          <span class="rc-k">Patient</span>
          <span class="rc-v-strong">${esc(text(input.patientName))}</span>
        </div>
        <div class="rc-line">
          <span class="rc-k">Doctor</span>
          <span class="rc-v-strong">${esc(text(input.doctor))}</span>
        </div>
      </div>

      <div class="dashed-tight">
        <div class="sec" style="margin-bottom:8px">Services</div>
        <div class="figures">${servicesHtml}</div>
      </div>

      <div class="dashed-tight figures">
        <div class="rc-line"><span class="rc-k">Gross Amount</span><span class="rc-v">${esc(figure(input.gross))}</span></div>
        <div class="rc-line"><span class="rc-k">Discount Type</span><span class="rc-v">${esc(input.pending ? "-" : text(input.discountType))}</span></div>
        <div class="rc-line"><span class="rc-k">Discount Amount</span><span class="rc-v">${esc(figure(input.discountAmount))}</span></div>
      </div>

      <div class="dashed-tight figures">
        <div class="rc-net-row">
          <span class="rc-net-k">Net Amount</span>
          <span class="rc-net-v">${esc(figure(input.net))}</span>
        </div>
      </div>

      <div class="figures" style="margin-top:12px">
        <div class="rc-line"><span class="rc-k">Payment Mode</span><span class="rc-v cap">${esc(input.pending ? "-" : text(input.paymentMode))}</span></div>
        <div class="rc-line"><span class="rc-k">Transaction Date</span><span class="rc-v">${esc(text(input.date))}</span></div>
      </div>

      <div class="dashed-strong figures">
        <div class="rc-net-row">
          <span class="rc-k">Paid</span>
          <span class="rc-paid ${stateClass}">${esc(figure(input.paid))}</span>
        </div>
        <div class="rc-line" style="margin-top:4px;align-items:baseline">
          <span class="rc-k">Change</span>
          <span class="rc-v-strong">${esc(figure(input.change))}</span>
        </div>
      </div>

      <div class="rc-thanks">
        ${
          input.pending
            ? `<div class="rc-thanks-review">Please verify before confirming.</div>`
            : `<div class="rc-thanks-final">Thank you for your payment!</div>`
        }
      </div>
    </div>
    <div class="torn" aria-hidden="true"></div>
  </div>`;

  return {
    title: input.pending ? "Payment Review" : "Official Receipt",
    fileName: input.pending ? "payment-review" : "official-receipt",
    html: wrap(body),
  };
}

// --- Auth-protected images -------------------------------------------------

function readToken(): string | undefined {
  const token = (globalThis as any)?.apiToken;
  return typeof token === "string" && token !== "" ? token : undefined;
}

/** Downloads an image with the bearer token and returns it as a data URI. */
async function fetchAsDataUri(url: string): Promise<string | null> {
  try {
    const token = readToken();
    const response = await fetch(url, {
      headers: token ? { Authorization: `Bearer ${token}` } : {},
    });
    if (!response.ok) return null;

    const buffer = await response.arrayBuffer();
    const bytes = new Uint8Array(buffer);
    let binary = "";
    for (let i = 0; i < bytes.length; i += 1) {
      binary += String.fromCharCode(bytes[i]);
    }

    const mime = response.headers.get("content-type") || "image/png";
    return `data:${mime};base64,${btoa(binary)}`;
  } catch {
    return null;
  }
}

/**
 * Replaces every auth-protected `<img>` marker with an inline data URI so the
 * signature renders in the preview and in the exported PDF, neither of which
 * can send an Authorization header. Safe to call more than once.
 */
export async function resolveAuthImages(html: string): Promise<string> {
  const marker = /src="" data-auth-src="([^"]+)"/g;
  const urls = Array.from(html.matchAll(marker), (match) => match[1]);
  if (urls.length === 0) return html;

  const unique = Array.from(new Set(urls));
  const resolved = new Map<string, string | null>();
  await Promise.all(
    unique.map(async (url) => {
      resolved.set(url, await fetchAsDataUri(url));
    }),
  );

  let output = html;
  unique.forEach((url) => {
    const dataUri = resolved.get(url) ?? null;
    const source = `src="" data-auth-src="${url}"`;
    const replacement = dataUri ? `src="${dataUri}"` : `src=""`;
    output = output.split(source).join(replacement);
  });

  return output;
}

// --- Platform print / share ------------------------------------------------

/** True when this device can render a print sheet / PDF at all. */
export function canPrintDocuments(): boolean {
  return Platform.OS === "ios" || Platform.OS === "android";
}

/** Opens the native print sheet, which also offers "Save as PDF". */
export async function printDoc(doc: PrintDoc): Promise<void> {
  await Print.printAsync({ html: await resolveAuthImages(doc.html) });
}

/**
 * Renders the PDF and returns a URI the share sheet is allowed to read.
 *
 * expo-print writes to `context.cacheDir`, which is outside the per-project
 * sandbox Expo Go grants an app - the sharing module then refuses to read it
 * ("Not allowed to read file under given URL"). Asking for the PDF as base64
 * and writing it into the app's own document directory yields a path that is
 * readable both in Expo Go and in a standalone build.
 */
async function prepareShareableFile(
  fileName: string,
  html: string,
): Promise<string> {
  const needsSandboxedCopy = Platform.OS === "android";

  const result = await Print.printToFileAsync(
    needsSandboxedCopy ? { html, base64: true } : { html },
  );

  if (!needsSandboxedCopy || !result.base64) {
    return result.uri;
  }

  const file = new File(Paths.document, `${fileName}.pdf`);
  file.create({ overwrite: true });
  file.write(result.base64, { encoding: "base64" });
  return file.uri;
}

/** Renders the document to a PDF file and hands it to the share sheet. */
export async function shareDocAsPdf(doc: PrintDoc): Promise<void> {
  if (!(await Sharing.isAvailableAsync())) {
    throw new Error("Sharing is not available on this device.");
  }

  const uri = await prepareShareableFile(
    doc.fileName,
    await resolveAuthImages(doc.html),
  );

  await Sharing.shareAsync(uri, {
    mimeType: "application/pdf",
    UTI: "com.adobe.pdf",
    dialogTitle: `${doc.fileName}.pdf`,
  });
}
