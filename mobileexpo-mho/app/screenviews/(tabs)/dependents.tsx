import { Ionicons } from "@expo/vector-icons";
import { useRouter } from "expo-router";
import { useIsFocused } from "expo-router/react-navigation";
import {
  useEffect,
  useMemo,
  useRef,
  useState,
  useCallback,
  type ComponentProps,
} from "react";
import {
  ActivityIndicator,
  Image,
  Pressable,
  StyleSheet,
  Text,
  View,
} from "react-native";

import AppScreen, { LOGO_SOURCE } from "@/components/AppScreen";
import { API_BASE_URL, APP_BASE_URL } from "@/lib/api";
import { DocumentModal } from "@/components/document-modal";
import { RecordCard, recordCardStyles } from "@/components/record-card";
import {
  consultationSummaryDoc,
  prescriptionReceiptDoc,
  type PrintDoc,
} from "@/lib/print-docs";
import { useI18n, type TranslationKey } from "@/lib/i18n";
import { queueRemarkLabel } from "@/lib/queue-remarks";
import { subscribeRealtime } from "@/lib/realtime";

// A dependent's record lists page the same way the Records tab does: ten at a
// time, with a "Load 10 more" button at the foot of the list.
const RECORD_PAGE_SIZE = 10;

const T = {
  green500: "#06b6d4",
  green600: "#16A34A",
  green700: "#15803D",
  amber100: "rgba(245,158,11,0.12)",
  amber700: "#b45309",
  slate50: "#f8fafc",
  slate100: "#f1f5f9",
  slate200: "#e2e8f0",
  slate300: "#cbd5e1",
  slate400: "#94a3b8",
  slate500: "#64748b",
  slate600: "#475569",
  slate700: "#334155",
  slate800: "#1e293b",
  slate900: "#0f172a",
  white: "#ffffff",
  red100: "rgba(239,68,68,0.12)",
  red700: "#b91c1c",
  green100: "rgba(34,197,94,0.12)",
};

/** The translator's signature, threaded into the module-scope helpers. */
type Translate = (
  key: TranslationKey,
  params?: Record<string, string | number>,
) => string;

type RecordsTabKey = "visits" | "prescriptions" | "vitals";

type CurrentUser = {
  user_id: number;
};

type DependentUser = {
  user_id: number;
  firstname: string | null;
  middlename: string | null;
  lastname: string | null;
  birthdate: string | null;
  sex: string | null;
  email: string | null;
  contact_number: string | null;
  relationship: string | null;
  is_dependent: boolean;
  account_activated: boolean;
};

type DependentAppointmentSummary = {
  id: string;
  patientId: number;
  doctor: string;
  dateTime: string;
  sortAt: number;
  reason: string;
  status: string;
  statusRaw: string;
  type: string;
  serviceNames: string[];
  totalFee: number;
  queueNumber: string | null;
};

type DependentBillingSummary = {
  id: string;
  patientId: number;
  appointmentId: string;
  /** Net amount owed - the waived discount is already off it. */
  amount: number;
  /**
   * "PWD Discount 20% · P 100.00 discounted", so the card can say what came
   * off the bill. Blank when nothing was waived.
   */
  discountText: string;
  paymentStatus: string;
  dateTime: string;
  doctor: string;
  serviceNames: string[];
};

/** One service on a queue entry - shown as "name ... fee" on the card. */
type DependentServiceItem = {
  name: string;
  fee: number;
};

type DependentQueueSummary = {
  queueId: string;
  patientId: number;
  /** "REG-00123" - the code patients hear called out. */
  queueCode: string;
  queueType: "consultation" | "laboratory";
  status: "waiting" | "serving" | "done" | "cancelled" | "skipped" | "on_hold";
  /**
   * The status exactly as the API sent it. `status` collapses anything
   * unrecognised to "waiting", so deciding whether a queue is still live has
   * to key off this instead - otherwise a "no_show" or "awaiting_payment"
   * row would pass as a patient who is still in line.
   */
  statusRaw: string;
  doctorId: string;
  doctor: string;
  position: number | null;
  estimatedWaitMinutes: number | null;
  /** Why the dependent was skipped or put on hold, "" otherwise. */
  remarks: string;
  serviceNames: string[];
  /** What this line is for, with each service's own fee. */
  services: DependentServiceItem[];
  totalFee: number;
  servingQueueNumber: string | null;
  nextQueueNumber: string | null;
};

type DependentOverview = {
  upcomingAppointment: DependentAppointmentSummary | null;
  pendingBilling: DependentBillingSummary | null;
  activeQueue: DependentQueueSummary | null;
  /** Consultation and laboratory are two independent lines. */
  activeLabQueue: DependentQueueSummary | null;
};

type VisitHistoryItem = {
  id: string;
  date: string;
  /** The dependent this visit belongs to, printed on the summary sheet. */
  patientName: string;
  doctor: string;
  /** "Dr. J. Dela Cruz" - what the card's subtitle prints. */
  doctorInitials: string;
  /**
   * Raw appointment status. Only a closed-out ("completed") visit may be
   * printed, so the cards hide their print actions until it gets there.
   */
  appointmentStatus: string;
  reason: string;
  diagnosis: string;
  treatment: string;
  paymentStatus: string;
  appointmentType: string;
  prescriptionMedicines: PrescriptionMedicineItem[];
};

type PrescriptionMedicineItem = {
  id: string;
  name: string;
  dosage: string;
  frequency: string;
  duration: string;
  instructions: string;
};

type PrescriptionHistoryItem = {
  id: string;
  date: string;
  patientName: string;
  doctor: string;
  doctorInitials: string;
  /** Designation + licence line printed under the doctor's name. */
  doctorInfo: string;
  /** Signature image on the printed slip (auth-protected). */
  doctorSignatureUrl: string | null;
  /** Raw appointment status - see VisitHistoryItem.appointmentStatus. */
  appointmentStatus: string;
  reason: string;
  /** Printed as the "Treatment Notes" line on the receipt. */
  treatment: string;
  medicines: PrescriptionMedicineItem[];
};

type VitalHistoryItem = {
  id: string;
  recordedAt: string;
  appointmentDate: string;
  doctor: string;
  heightCm: string;
  weightKg: string;
  bloodPressure: string;
  temperature: string;
  pulseRate: string;
  bmi: string;
  bmiCategory: string;
};

/** Where "Load 10 more" has got to for one tab. */
type RecordsPageState = { page: number; hasMore: boolean };

type DependentRecordsState = {
  loading: boolean;
  loadingMore: boolean;
  error: string;
  activeTab: RecordsTabKey;
  expandedKey: string | null;
  visits: VisitHistoryItem[];
  prescriptions: PrescriptionHistoryItem[];
  vitals: VitalHistoryItem[];
  pages: Record<RecordsTabKey, RecordsPageState>;
};

function createRecordsState(): DependentRecordsState {
  return {
    loading: false,
    loadingMore: false,
    error: "",
    activeTab: "visits",
    expandedKey: null,
    visits: [],
    prescriptions: [],
    vitals: [],
    pages: {
      visits: { page: 1, hasMore: false },
      prescriptions: { page: 1, hasMore: false },
      vitals: { page: 1, hasMore: false },
    },
  };
}

function createDependentOverview(): DependentOverview {
  return {
    upcomingAppointment: null,
    pendingBilling: null,
    activeQueue: null,
    activeLabQueue: null,
  };
}

function normalizeText(value: any): string {
  return typeof value === "string" ? value.trim() : "";
}

function parseNumericId(value: any): number {
  const parsed = Number(value);
  return Number.isFinite(parsed) && parsed > 0 ? parsed : 0;
}

function formatDateOnly(value: any, t: Translate): string {
  if (!value) return t("dependents.fallback.notProvided");
  const date = new Date(value);
  if (Number.isNaN(date.getTime())) return t("dependents.fallback.notProvided");
  return date.toLocaleDateString();
}

function formatDateTime(value: any, t: Translate): string {
  if (!value) return t("dependents.fallback.dateUnavailable");
  const date = new Date(value);
  if (Number.isNaN(date.getTime()))
    return t("dependents.fallback.dateUnavailable");
  return `${date.toLocaleDateString()} · ${date.toLocaleTimeString([], { hour: "2-digit", minute: "2-digit" })}`;
}

function formatCurrency(value: number): string {
  if (!Number.isFinite(value)) return "P 0.00";
  return `P ${value.toFixed(2)}`;
}

function toNumber(value: any): number {
  const parsed = typeof value === "number" ? value : parseFloat(value);
  return Number.isFinite(parsed) ? parsed : 0;
}

/** The payable fee once the discount recorded on the bill is taken off. */
function netAmountOf(amount: any, discountAmount: any): number {
  return Math.max(0, toNumber(amount) - toNumber(discountAmount));
}

/** Rates mirror $discountRates in TransactionController. */
const DISCOUNT_RATES: Record<string, number> = {
  pwd: 0.2,
  senior: 0.2,
  local_resident: 1,
};

const DISCOUNT_TYPE_LABEL_KEYS: Record<string, TranslationKey> = {
  senior: "transactions.discountType.senior",
  pwd: "transactions.discountType.pwd",
  local_resident: "transactions.discountType.localResident",
};

/** "pwd" / "senior" / "local_resident", or "" when nothing was recorded. */
function discountTypeOf(value: any): string {
  const raw = normalizeText(value).toLowerCase();
  return raw === "" || raw === "none" ? "" : raw;
}

/**
 * The waiver in words, e.g. "PWD Discount 20% · P 100.00 discounted". Blank
 * when nothing came off the bill. Mirrors the helper on the dashboard, and
 * reads the rate back from the recorded amounts.
 */
function formatDiscountLine(
  rawType: any,
  amount: number,
  discountAmount: number,
  t: Translate,
): string {
  if (!(discountAmount > 0)) return "";

  const type = discountTypeOf(rawType);
  const labelKey = DISCOUNT_TYPE_LABEL_KEYS[type];
  const percent =
    amount > 0
      ? Math.round((discountAmount / amount) * 100)
      : Math.round((DISCOUNT_RATES[type] ?? 0) * 100);

  return t("common.discountLine", {
    type: labelKey ? t(labelKey) : type.replace(/_/g, " "),
    percent,
    amount: formatCurrency(discountAmount),
  });
}

function formatDoctorName(raw: any, t: Translate): string {
  const first = raw?.firstname ? String(raw.firstname) : "";
  const last = raw?.lastname ? String(raw.lastname) : "";
  const full = `Dr. ${[first, last].filter(Boolean).join(" ")}`.trim();
  return full === "Dr." ? t("dependents.fallback.doctor") : full;
}

/** "Dr. J. Dela Cruz" - the short form the record cards print. */
function formatDoctorInitials(raw: any, t: Translate): string {
  if (!raw) return t("dependents.fallback.doctor");
  const first = raw?.firstname ? String(raw.firstname) : "";
  const middle = raw?.middlename ? String(raw.middlename) : "";
  const last = raw?.lastname ? String(raw.lastname) : "";
  const firstInit = first ? first.charAt(0).toUpperCase() + "." : "";
  const middleInit = middle ? middle.charAt(0).toUpperCase() + "." : "";
  const parts = [firstInit, middleInit, last].filter(Boolean);
  return parts.length > 0
    ? `Dr. ${parts.join(" ")}`
    : t("dependents.fallback.doctor");
}

function formatPatientName(raw: any, t: Translate): string {
  if (!raw) return t("dependents.fallback.patient");
  const first = raw?.firstname ? String(raw.firstname) : "";
  const middle = raw?.middlename ? String(raw.middlename) : "";
  const last = raw?.lastname ? String(raw.lastname) : "";
  const parts = [first, middle, last].filter(Boolean);
  return parts.length > 0 ? parts.join(" ") : t("dependents.fallback.patient");
}

/** One API page's worth of metadata, so "Load more" knows where it is. */
function pageMeta(payload: any, fallbackPage: number): RecordsPageState {
  const current =
    typeof payload?.current_page === "number"
      ? payload.current_page
      : fallbackPage;
  const last =
    typeof payload?.last_page === "number" ? payload.last_page : current;
  return { page: current, hasMore: current < last };
}

/** Appends a page, dropping rows the pages before it already showed. */
function appendUnique<T extends { id: string }>(
  existing: T[],
  incoming: T[],
): T[] {
  const seen = new Set(existing.map((item) => item.id));
  return [...existing, ...incoming.filter((item) => !seen.has(item.id))];
}

/** Up to two letters from a full name, for the dependent's avatar. */
function nameInitials(name: string): string {
  const parts = name.split(/\s+/).filter(Boolean);
  if (parts.length === 0) return "D";
  if (parts.length === 1) return parts[0].charAt(0).toUpperCase();
  return (parts[0].charAt(0) + parts[parts.length - 1].charAt(0)).toUpperCase();
}

/** The code patients hear called out - "REG-00123" - not the raw number. */
function queueCodeOf(row: any): string {
  const code = normalizeText(row?.queue_code);
  if (code) return code;

  const number = row?.queue_number != null ? String(row.queue_number) : "";
  if (!number) return "-";
  return number.replace(/\D/g, "").padStart(3, "0") || number;
}

/** Visit rows (transaction records) → the dependent's mini visit cards. */
function mapDependentVisits(rows: any[], t: Translate): VisitHistoryItem[] {
  return rows
    .map((row: any) => {
      const doctorRaw =
        row?.appointment?.doctor || row?.prescriptions?.[0]?.doctor || null;
      const patientRaw = row?.appointment?.patient || null;

      return {
        id: String(row?.transaction_id ?? ""),
        date: formatDateTime(
          row?.visit_datetime ??
            row?.transaction_datetime ??
            row?.appointment?.appointment_datetime,
          t,
        ),
        patientName: patientRaw
          ? formatPatientName(patientRaw, t)
          : t("dependents.fallback.patient"),
        doctor: doctorRaw
          ? formatDoctorName(doctorRaw, t)
          : t("dependents.fallback.doctor"),
        doctorInitials: doctorRaw
          ? formatDoctorInitials(doctorRaw, t)
          : t("dependents.fallback.doctor"),
        appointmentStatus: normalizeText(
          row?.appointment?.status,
        ).toLowerCase(),
        reason:
          normalizeText(row?.appointment?.reason_for_visit) ||
          t("dependents.fallback.clinicVisit"),
        diagnosis:
          normalizeText(row?.diagnosis) || t("dependents.fallback.noDiagnosis"),
        treatment:
          normalizeText(row?.treatment_notes) ||
          t("dependents.fallback.noTreatment"),
        paymentStatus:
          normalizeText(row?.payment_status) ||
          t("dependents.fallback.unknown"),
        appointmentType: formatAppointmentType(
          row?.appointment?.appointment_type,
          t,
        ),
        prescriptionMedicines: (Array.isArray(row?.prescriptions)
          ? row.prescriptions
          : []
        )
          .flatMap((prescription: any) =>
            Array.isArray(prescription?.items) ? prescription.items : [],
          )
          .map((item: any, idx: number) => ({
            id: String(
              item?.item_id ??
                `${row?.transaction_id ?? "v"}-${item?.medicine_id ?? idx}`,
            ),
            name:
              normalizeText(
                item?.medicine_name ||
                  item?.medicine?.generic_name ||
                  item?.medicine?.brand_name,
              ) || t("dependents.fallback.medicine"),
            dosage: normalizeText(item?.dosage),
            frequency: normalizeText(item?.frequency),
            duration: normalizeText(item?.duration),
            instructions: normalizeText(item?.instructions),
          })),
      };
    })
    .filter((item: VisitHistoryItem) => item.id.length > 0);
}

/** Prescription rows → the dependent's mini prescription cards. */
function mapDependentPrescriptions(
  rows: any[],
  t: Translate,
): PrescriptionHistoryItem[] {
  return rows
    .map((row: any) => {
      const doctorRaw = row?.doctor || null;
      const patientRaw = row?.transaction?.appointment?.patient || null;

      return {
        id: String(row?.prescription_id ?? ""),
        date: formatDateTime(
          row?.prescribed_datetime ??
            row?.transaction?.visit_datetime ??
            row?.transaction?.transaction_datetime,
          t,
        ),
        patientName: patientRaw
          ? formatPatientName(patientRaw, t)
          : t("dependents.fallback.patient"),
        doctor: doctorRaw
          ? formatDoctorName(doctorRaw, t)
          : t("dependents.fallback.doctor"),
        doctorInitials: doctorRaw
          ? formatDoctorInitials(doctorRaw, t)
          : t("dependents.fallback.doctor"),
        // The printed slip repeats the doctor's designation and licence beside
        // the signature, exactly like the web prescription view.
        doctorInfo: [
          normalizeText(doctorRaw?.designation),
          normalizeText(doctorRaw?.prc_license)
            ? `Lic: ${normalizeText(doctorRaw?.prc_license)}`
            : "",
        ]
          .filter(Boolean)
          .join(" • "),
        doctorSignatureUrl:
          typeof doctorRaw?.signature_url === "string" &&
          doctorRaw.signature_url.trim() !== ""
            ? doctorRaw.signature_url
            : null,
        appointmentStatus: normalizeText(
          row?.transaction?.appointment?.status,
        ).toLowerCase(),
        reason:
          normalizeText(row?.transaction?.appointment?.reason_for_visit) ||
          t("dependents.fallback.clinicVisit"),
        treatment:
          normalizeText(row?.transaction?.treatment_notes) ||
          t("dependents.fallback.noTreatment"),
        medicines: (Array.isArray(row?.items) ? row.items : []).map(
          (item: any, idx: number) => ({
            id: String(
              item?.item_id ??
                `${row?.prescription_id ?? "rx"}-${item?.medicine_id ?? idx}`,
            ),
            name:
              normalizeText(
                item?.medicine_name ||
                  item?.medicine?.generic_name ||
                  item?.medicine?.brand_name,
              ) || t("dependents.fallback.medicine"),
            dosage: normalizeText(item?.dosage),
            frequency: normalizeText(item?.frequency),
            duration: normalizeText(item?.duration),
            instructions: normalizeText(item?.instructions),
          }),
        ),
      };
    })
    .filter((item: PrescriptionHistoryItem) => item.id.length > 0);
}

/** Vitals rows → the dependent's mini vitals cards. */
function mapDependentVitals(rows: any[], t: Translate): VitalHistoryItem[] {
  return rows
    .map((row: any) => {
      const bmi = computeBmi(row?.height_cm, row?.weight_kg, t);
      const doctorFull = `Dr. ${[
        row?.doctor_firstname ? String(row.doctor_firstname) : "",
        row?.doctor_lastname ? String(row.doctor_lastname) : "",
      ]
        .filter(Boolean)
        .join(" ")}`.trim();

      return {
        id: String(row?.vital_id ?? ""),
        recordedAt: formatDateTime(row?.recorded_at, t),
        appointmentDate: row?.appointment_datetime
          ? formatDateTime(row.appointment_datetime, t)
          : t("dependents.fallback.noLinkedAppointment"),
        doctor:
          doctorFull === "Dr." ? t("dependents.fallback.doctor") : doctorFull,
        heightCm: formatNumberLabel(row?.height_cm, " cm", t),
        weightKg: formatNumberLabel(row?.weight_kg, " kg", t),
        bloodPressure:
          normalizeText(row?.blood_pressure) ||
          t("dependents.fallback.notRecorded"),
        temperature: formatNumberLabel(row?.temperature, " C", t),
        pulseRate:
          row?.pulse_rate != null && row?.pulse_rate !== ""
            ? `${row.pulse_rate} bpm`
            : t("dependents.fallback.notRecorded"),
        bmi: bmi.bmi,
        bmiCategory: bmi.category,
      };
    })
    .filter((item: VitalHistoryItem) => item.id.length > 0);
}

function formatAppointmentType(value: any, t: Translate): string {
  const raw = typeof value === "string" ? value.trim().toLowerCase() : "";
  if (raw === "walk_in" || raw === "walk-in" || raw === "walk in")
    return t("dependents.type.walkIn");
  if (raw === "scheduled") return t("dependents.type.scheduled");
  return t("dependents.type.visit");
}

function formatAppointmentStatus(value: any, t: Translate): string {
  const raw = normalizeText(value).toLowerCase();
  if (raw === "confirmed") return t("dependents.apptStatus.confirmed");
  if (raw === "pending") return t("dependents.apptStatus.pending");
  if (raw === "awaiting_payment")
    return t("dependents.apptStatus.awaitingPayment");
  if (raw === "completed") return t("dependents.apptStatus.completed");
  if (raw === "cancelled") return t("dependents.apptStatus.cancelled");
  if (raw === "no_show") return t("dependents.apptStatus.noShow");
  return raw
    ? `${raw.charAt(0).toUpperCase()}${raw.slice(1).replace(/_/g, " ")}`
    : t("dependents.apptStatus.unknown");
}

function formatPaymentStatus(value: any, t: Translate): string {
  const raw = normalizeText(value).toLowerCase();
  if (raw === "paid") return t("dependents.paymentStatus.paid");
  if (raw === "pending") return t("dependents.paymentStatus.pending");
  if (raw === "failed") return t("dependents.paymentStatus.failed");
  return raw
    ? `${raw.charAt(0).toUpperCase()}${raw.slice(1).replace(/_/g, " ")}`
    : t("dependents.paymentStatus.pending");
}

/**
 * Queue statuses that mean the patient is still in line. Mirrors
 * Queue::ACTIVE_STATUSES on the server; everything else (awaiting_payment,
 * done, cancelled, no_show) is a finished visit.
 */
const ACTIVE_QUEUE_STATUSES = ["waiting", "serving", "skipped", "on_hold"];

function formatQueueStatus(
  value: any,
): "waiting" | "serving" | "done" | "cancelled" | "skipped" | "on_hold" {
  const raw = normalizeText(value).toLowerCase();
  if (raw === "serving") return "serving";
  if (raw === "done") return "done";
  if (raw === "cancelled") return "cancelled";
  if (raw === "skipped") return "skipped";
  if (raw === "on_hold") return "on_hold";
  return "waiting";
}

function formatQueueStatusLabel(value: any, t: Translate): string {
  const status = formatQueueStatus(value);
  if (status === "serving") return t("dependents.queueStatus.serving");
  if (status === "done") return t("dependents.queueStatus.done");
  if (status === "cancelled") return t("dependents.queueStatus.cancelled");
  if (status === "skipped") return t("dependents.queueStatus.skipped");
  if (status === "on_hold") return t("dependents.queueStatus.onHold");
  return t("dependents.queueStatus.waiting");
}

function extractServiceNames(services: any): string[] {
  if (!Array.isArray(services)) return [];
  return services
    .map((service: any) =>
      normalizeText(service?.service_name || service?.name),
    )
    .filter(Boolean);
}

/**
 * The services that belong to one line, each with its own fee: the laboratory
 * card lists the lab tests only, the consultation card runs on without them.
 * A visit whose services carry no category falls back to the whole list, so
 * nothing is ever silently dropped from the card.
 */
function servicesForLine(
  services: any,
  queueType: DependentQueueSummary["queueType"],
): DependentServiceItem[] {
  if (!Array.isArray(services)) return [];

  const rows = services
    .map((service: any) => ({
      name: normalizeText(service?.service_name || service?.name),
      fee: toNumber(service?.price),
      laboratory:
        normalizeText(service?.service_category).toLowerCase() === "laboratory",
    }))
    .filter((item) => item.name.length > 0);

  const wanted = rows.filter(
    (item) => item.laboratory === (queueType === "laboratory"),
  );
  const list = wanted.length > 0 ? wanted : rows;

  return list.map((item) => ({ name: item.name, fee: item.fee }));
}

function calculateServiceTotal(services: any): number {
  if (!Array.isArray(services)) return 0;
  return services.reduce((sum: number, service: any) => {
    const price =
      typeof service?.price === "number"
        ? service.price
        : service?.price != null
          ? Number(service.price)
          : 0;
    return sum + (Number.isNaN(price) ? 0 : price);
  }, 0);
}

function formatNumberLabel(value: any, suffix = "", t: Translate): string {
  if (value == null || value === "")
    return t("dependents.fallback.notRecorded");
  const numeric = Number(value);
  if (Number.isNaN(numeric)) return t("dependents.fallback.notRecorded");
  return `${numeric.toFixed(1)}${suffix}`;
}

function computeBmi(
  heightCmRaw: any,
  weightKgRaw: any,
  t: Translate,
): { bmi: string; category: string } {
  const heightCm = Number(heightCmRaw);
  const weightKg = Number(weightKgRaw);
  if (
    Number.isNaN(heightCm) ||
    Number.isNaN(weightKg) ||
    heightCm <= 0 ||
    weightKg <= 0
  ) {
    return {
      bmi: t("dependents.fallback.notRecorded"),
      category: t("dependents.bmi.unavailable"),
    };
  }

  const heightM = heightCm / 100;
  const bmi = weightKg / (heightM * heightM);
  let category = t("dependents.bmi.obese");
  if (bmi < 18.5) category = t("dependents.bmi.underweight");
  else if (bmi < 25) category = t("dependents.bmi.normal");
  else if (bmi < 30) category = t("dependents.bmi.overweight");

  return { bmi: bmi.toFixed(1), category };
}

function formatRelationship(value: string | null, t: Translate): string {
  const raw = normalizeText(value).toLowerCase();
  if (raw === "mother") return t("dependents.relationship.mother");
  if (raw === "father") return t("dependents.relationship.father");
  if (raw === "guardian") return t("dependents.relationship.guardian");
  return t("dependents.relationship.dependent");
}

function calculateAge(value: string | null, t: Translate): string {
  if (!value) return t("dependents.fallback.ageUnavailable");
  const birthdate = new Date(value);
  if (Number.isNaN(birthdate.getTime()))
    return t("dependents.fallback.ageUnavailable");

  const today = new Date();
  let age = today.getFullYear() - birthdate.getFullYear();
  const monthDiff = today.getMonth() - birthdate.getMonth();
  if (
    monthDiff < 0 ||
    (monthDiff === 0 && today.getDate() < birthdate.getDate())
  ) {
    age -= 1;
  }

  if (age < 0) return t("dependents.fallback.ageUnavailable");
  return t("dependents.age", { age });
}

function formatDependentName(item: DependentUser, t: Translate): string {
  const fullName = [item.firstname, item.middlename, item.lastname]
    .map((part) => normalizeText(part))
    .filter(Boolean)
    .join(" ");

  return fullName || t("dependents.fallback.dependentId", { id: item.user_id });
}

/** Badge colours for a queue status, matching the patient dashboard. */
function queueStatusTone(status: DependentQueueSummary["status"]): {
  bg: string;
  fg: string;
} {
  if (status === "serving") {
    return { bg: "rgba(6,182,212,0.12)", fg: "#0369a1" };
  }
  if (status === "skipped") return { bg: T.amber100, fg: T.amber700 };
  if (status === "on_hold") {
    return { bg: "rgba(139,92,246,0.12)", fg: "#6d28d9" };
  }
  if (status === "done") return { bg: T.slate100, fg: T.slate600 };
  if (status === "cancelled") return { bg: T.red100, fg: T.red700 };
  return { bg: T.green100, fg: T.green700 };
}

/**
 * One pill for a dependent's line: their place while they wait, and only the
 * status once they are not waiting. A skipped or held row keeps a rank for
 * ordering, but that number is not a place they can count down, so it is
 * hidden until they are called or put back in line.
 */
function DependentQueuePill({ queue }: { queue: DependentQueueSummary }) {
  const { t, language } = useI18n();
  const tone = queueStatusTone(queue.status);
  const raw = queue.statusRaw || queue.status;
  const waiting = raw === "" || raw === "waiting";

  if (waiting && queue.position != null) {
    return (
      <View style={styles.activityPositionBadge}>
        <Text style={styles.activityPositionText}>
          {t("dashboard.yourPosition", { position: queue.position })}
        </Text>
      </View>
    );
  }

  const label =
    raw === "skipped" || raw === "on_hold"
      ? t("dashboard.statusLine", {
          status: formatQueueStatusLabel(queue.status, t),
        })
      : formatQueueStatusLabel(queue.status, t);

  const pill = (
    <View style={[styles.activityPill, { backgroundColor: tone.bg }]}>
      <Text style={[styles.activityPillText, { color: tone.fg }]}>{label}</Text>
    </View>
  );

  // A skipped or held dependent is told why, right under the status.
  const reason =
    raw === "skipped" || raw === "on_hold"
      ? queueRemarkLabel(queue.remarks, language)
      : "";
  if (!reason) return pill;

  return (
    <View style={styles.activityPillWithReason}>
      {pill}
      <Text style={styles.activityReason} numberOfLines={2}>
        {t("dashboard.queue.reason", { reason })}
      </Text>
    </View>
  );
}

/**
 * The services behind a queue entry, one per line so a long name never wraps
 * into the fee. Only the first is shown until the patient asks for the rest.
 */
function QueueServiceList({ services }: { services: DependentServiceItem[] }) {
  const { t } = useI18n();
  const [expanded, setExpanded] = useState(false);

  if (services.length === 0) return null;

  const shown = expanded ? services : services.slice(0, 1);

  return (
    <View style={styles.queueServices}>
      <Text style={styles.queueServicesTitle}>{t("queue.services.title")}</Text>
      {shown.map((service, index) => (
        <View key={`${service.name}-${index}`} style={styles.queueServiceRow}>
          <Text style={styles.queueServiceName} numberOfLines={1}>
            {service.name}
          </Text>
          <Text style={styles.queueServiceFee}>
            {formatCurrency(service.fee)}
          </Text>
        </View>
      ))}
      {services.length > 1 ? (
        <Pressable
          onPress={() => setExpanded((current) => !current)}
          style={({ pressed }) => [
            styles.queueServicesToggle,
            pressed && { opacity: 0.85 },
          ]}
        >
          <Text style={styles.queueServicesToggleText}>
            {expanded
              ? t("dependents.button.showLess")
              : t("dependents.button.showMore")}
          </Text>
          <Ionicons
            name={expanded ? "chevron-up" : "chevron-down"}
            size={12}
            color={T.green700}
          />
        </Pressable>
      ) : null}
    </View>
  );
}

/** One line of the two-line activity card (consultation / laboratory). */
function DependentQueueHalf({
  label,
  queue,
}: {
  label: string;
  queue: DependentQueueSummary;
}) {
  return (
    <View style={styles.activityHalf}>
      <Text style={styles.activityHalfLabel}>{label}</Text>
      <Text style={styles.activityHalfCode} numberOfLines={1}>
        {queue.queueCode || "-"}
      </Text>
      <DependentQueuePill queue={queue} />
      <QueueServiceList services={queue.services} />
    </View>
  );
}

type DependentStatusCardProps = {
  /** The dependent this card speaks for; only their initials are shown. */
  name: string;
  queue: DependentQueueSummary | null;
  labQueue: DependentQueueSummary | null;
  appointment: DependentAppointmentSummary | null;
  pendingBilling: DependentBillingSummary | null;
};

/**
 * The dependent's "what is happening right now" card, laid out like the
 * dashboard's dependent cards: the patient's initials in a ring on the left,
 * the queue code as the headline, and the doctor beside it. A live queue beats
 * everything, then a confirmed appointment, then an unpaid bill, and only then
 * the empty state.
 */
function DependentStatusCard({
  name,
  queue,
  labQueue,
  appointment,
  pendingBilling,
}: DependentStatusCardProps) {
  const { t } = useI18n();
  // Same head on every state, so the card never changes shape as the
  // dependent's situation moves from a queue to a bill and back.
  const head = (eyebrow: string, kind: string) => (
    <View style={styles.activityHead}>
      <View style={styles.activityAvatar}>
        <Text style={styles.activityAvatarText}>{nameInitials(name)}</Text>
      </View>
      <View style={styles.activityHeadText}>
        <Text style={styles.activityEyebrow}>{eyebrow}</Text>
        <Text style={styles.activityKind} numberOfLines={1}>
          {kind}
        </Text>
      </View>
      <View style={styles.activityFamilyChip}>
        <Text style={styles.activityFamilyChipText}>
          {t("dependents.familyChip")}
        </Text>
      </View>
    </View>
  );

  if (queue && labQueue) {
    return (
      <View style={styles.activityCard}>
        {head(
          t("dependents.activity.current"),
          t("dependents.activity.inQueueToday"),
        )}
        <Text style={styles.activityMeta}>
          {t("dependents.activity.splitLines")}
        </Text>
        <View style={styles.activitySplitRow}>
          <DependentQueueHalf
            label={t("dependents.queue.consultation")}
            queue={queue}
          />
          <DependentQueueHalf
            label={t("dependents.queue.laboratory")}
            queue={labQueue}
          />
        </View>
      </View>
    );
  }

  const active = queue ?? labQueue;
  if (active) {
    return (
      <View style={styles.activityCard}>
        {head(
          queue
            ? t("dependents.activity.consultationQueue")
            : t("dependents.activity.laboratoryQueue"),
          t("dependents.activity.inQueueToday"),
        )}
        <View style={styles.activityCodeRow}>
          <Text style={styles.activityCode} numberOfLines={1}>
            {active.queueCode || "-"}
          </Text>
          <Text style={styles.activityDoctor} numberOfLines={1}>
            {active.doctor}
          </Text>
        </View>
        <View style={styles.activityChipRow}>
          <DependentQueuePill queue={active} />
          {active.estimatedWaitMinutes != null ? (
            <Text style={styles.activityWait}>
              {t("dependents.activity.estWait", {
                minutes: active.estimatedWaitMinutes,
              })}
            </Text>
          ) : null}
        </View>
        <QueueServiceList services={active.services} />
      </View>
    );
  }

  if (appointment) {
    // dateTime is "<date> · <time>"; the date is the headline, the rest reads
    // underneath it so the card keeps the same code-then-doctor shape.
    const [apptDate, apptTime] = appointment.dateTime.split(" · ");
    return (
      <View style={styles.activityCard}>
        {head(
          t("dependents.tile.upcoming"),
          t("dependents.activity.notYetInQueue"),
        )}
        <View style={styles.activityCodeRow}>
          <Text style={styles.activityCode} numberOfLines={2}>
            {apptDate}
          </Text>
          <Text style={styles.activityDoctor} numberOfLines={1}>
            {appointment.doctor}
          </Text>
        </View>
        <Text style={styles.activityMeta}>
          {[
            apptTime,
            appointment.type,
            appointment.status,
            ...appointment.serviceNames,
          ]
            .filter(Boolean)
            .join(" · ")}
        </Text>
      </View>
    );
  }

  if (pendingBilling) {
    return (
      <View style={styles.activityCard}>
        {head(
          t("dependents.tile.pendingPayment"),
          t("dependents.activity.proceedBilling"),
        )}
        <View style={styles.activityCodeRow}>
          <Text style={styles.activityCode} numberOfLines={1}>
            {formatCurrency(pendingBilling.amount)}
          </Text>
          <Text style={styles.activityDoctor} numberOfLines={1}>
            {pendingBilling.doctor}
          </Text>
        </View>
        {pendingBilling.discountText ? (
          <Text style={styles.activityDiscount}>
            {pendingBilling.discountText}
          </Text>
        ) : null}
        <Text style={styles.activityMeta}>
          {[
            formatPaymentStatus(pendingBilling.paymentStatus, t),
            pendingBilling.dateTime,
            ...pendingBilling.serviceNames,
          ]
            .filter(Boolean)
            .join(" · ")}
        </Text>
      </View>
    );
  }

  return (
    <View style={styles.activityCard}>
      {head(
        t("dependents.activity.current"),
        t("dependents.tile.nothingScheduled"),
      )}
      <Text style={styles.activityMeta}>{t("dependents.empty.activity")}</Text>
    </View>
  );
}

/**
 * A permanent mini tile on a dependent's profile - the guardian's version of
 * the dashboard's "Upcoming" / "Balance" tiles. Both tiles always render, with
 * an empty state, so "nothing booked" can never be mistaken for a card that
 * failed to load (which is what the priority-ordered status card above does).
 */
function DependentMiniTile({
  icon,
  label,
  value,
  muted = false,
  meta,
  chipLabel,
  tone = "green",
  footer,
  discountText,
}: {
  icon: ComponentProps<typeof Ionicons>["name"];
  label: string;
  value: string;
  /** Greys the headline out when there is nothing to report. */
  muted?: boolean;
  meta: string;
  chipLabel: string;
  tone?: "green" | "amber" | "slate";
  footer?: string;
  /** The waiver taken off this bill, when one was applied. */
  discountText?: string;
}) {
  const accent =
    tone === "amber" ? T.amber700 : tone === "slate" ? T.slate500 : T.green700;
  const chipBg =
    tone === "amber" ? T.amber100 : tone === "slate" ? T.slate100 : T.green100;

  return (
    <View style={styles.miniTile}>
      <View style={styles.miniTileHead}>
        <Ionicons name={icon} size={13} color={accent} />
        <Text style={styles.miniTileLabel} numberOfLines={2}>
          {label}
        </Text>
      </View>
      <Text
        style={[
          styles.miniTileValue,
          muted && styles.miniTileValueMuted,
          !muted && tone === "amber" && { color: T.amber700 },
        ]}
        numberOfLines={2}
      >
        {value}
      </Text>
      <Text style={styles.miniTileMeta} numberOfLines={2}>
        {meta}
      </Text>
      {discountText ? (
        <Text style={styles.miniTileDiscount} numberOfLines={2}>
          {discountText}
        </Text>
      ) : null}
      <View style={[styles.miniTileChip, { backgroundColor: chipBg }]}>
        <Text style={[styles.miniTileChipText, { color: accent }]}>
          {chipLabel}
        </Text>
      </View>
      {footer ? (
        <Text style={styles.miniTileFooter} numberOfLines={2}>
          {footer}
        </Text>
      ) : null}
    </View>
  );
}

export default function DependentsScreen() {
  const router = useRouter();
  const isFocused = useIsFocused();
  const { t } = useI18n();
  const [currentUser, setCurrentUser] = useState<CurrentUser | null>(
    (globalThis as any)?.currentUser ?? null,
  );
  const [dependents, setDependents] = useState<DependentUser[]>([]);
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState("");
  const [overviewLoading, setOverviewLoading] = useState(false);
  const [overviewError, setOverviewError] = useState("");
  const [overviewByDependent, setOverviewByDependent] = useState<
    Record<number, DependentOverview>
  >({});
  const [expandedDependentId, setExpandedDependentId] = useState<number | null>(
    null,
  );
  // Only the "what is happening right now" card shows by default; the tiles,
  // details, buttons and record history sit behind a per-card Show more.
  const [showMoreIds, setShowMoreIds] = useState<Record<number, boolean>>({});
  const [recordsByDependent, setRecordsByDependent] = useState<
    Record<number, DependentRecordsState>
  >({});
  // The printable document currently open in the preview sheet, if any.
  const [doc, setDoc] = useState<PrintDoc | null>(null);
  const loadingQueuesRef = useRef(false);

  useEffect(() => {
    if (!isFocused) return;

    let cancelled = false;

    async function loadDependents() {
      setLoading(true);
      setError("");
      setOverviewError("");

      try {
        const token = (globalThis as any)?.apiToken as string | undefined;
        const cachedUser = (globalThis as any)?.currentUser as
          | CurrentUser
          | undefined;
        const currentUserId = Number(cachedUser?.user_id ?? 0);

        if (!token || !currentUserId) {
          if (!cancelled) setError(t("common.loginAgain"));
          return;
        }

        const [userRes, dependentsRes] = await Promise.all([
          fetch(`${API_BASE_URL}/user`, {
            headers: {
              Accept: "application/json",
              Authorization: `Bearer ${token}`,
            },
          }),
          fetch(`${API_BASE_URL}/users/${currentUserId}/dependents`, {
            headers: {
              Accept: "application/json",
              Authorization: `Bearer ${token}`,
            },
          }),
        ]);

        const [userData, dependentsData] = await Promise.all([
          userRes.json().catch(() => ({})),
          dependentsRes.json().catch(() => ({})),
        ]);

        if (!userRes.ok || !dependentsRes.ok) {
          const message = userData?.message || dependentsData?.message;
          if (!cancelled) {
            setError(
              typeof message === "string" && message.length > 0
                ? message
                : t("dependents.err.loadFailed"),
            );
          }
          return;
        }

        const rows = Array.isArray(dependentsData?.data)
          ? dependentsData.data
          : Array.isArray(dependentsData)
            ? dependentsData
            : [];
        const mapped: DependentUser[] = rows
          .map((row: any) => ({
            user_id: Number(row?.user_id),
            firstname: row?.firstname != null ? String(row.firstname) : null,
            middlename: row?.middlename != null ? String(row.middlename) : null,
            lastname: row?.lastname != null ? String(row.lastname) : null,
            birthdate: row?.birthdate != null ? String(row.birthdate) : null,
            sex: row?.sex != null ? String(row.sex) : null,
            email: row?.email != null ? String(row.email) : null,
            contact_number:
              row?.contact_number != null ? String(row.contact_number) : null,
            relationship:
              row?.relationship != null ? String(row.relationship) : null,
            is_dependent: !!row?.is_dependent,
            account_activated: !!row?.account_activated,
          }))
          .filter((item: DependentUser) => item.user_id > 0);

        if (!cancelled) {
          setCurrentUser({
            user_id: Number(userData?.user_id ?? currentUserId),
          });
          setDependents(mapped);
          setOverviewByDependent((current) =>
            mapped.reduce<Record<number, DependentOverview>>((acc, item) => {
              // Keep whatever is already on screen (and drop anyone no longer
              // linked) so a refresh never flashes the empty state before the
              // fresh values land a moment later.
              acc[item.user_id] =
                current[item.user_id] ?? createDependentOverview();
              return acc;
            }, {}),
          );
          setExpandedDependentId((current) =>
            current && mapped.some((item) => item.user_id === current)
              ? current
              : null,
          );
        }

        if (mapped.length === 0) {
          return;
        }

        if (!cancelled) {
          setOverviewLoading(true);
        }

        try {
          const [appointmentsRes, transactionsRes, queuesRes] =
            await Promise.all([
              fetch(`${API_BASE_URL}/appointments?per_page=100&order=oldest`, {
                headers: {
                  Accept: "application/json",
                  Authorization: `Bearer ${token}`,
                },
              }),
              fetch(`${API_BASE_URL}/transactions?per_page=100&order=latest`, {
                headers: {
                  Accept: "application/json",
                  Authorization: `Bearer ${token}`,
                },
              }),
              fetch(`${API_BASE_URL}/queues?per_page=100`, {
                headers: {
                  Accept: "application/json",
                  Authorization: `Bearer ${token}`,
                },
              }),
            ]);

          const [appointmentsData, transactionsData, queuesData] =
            await Promise.all([
              appointmentsRes.json().catch(() => ({})),
              transactionsRes.json().catch(() => ({})),
              queuesRes.json().catch(() => ({})),
            ]);

          if (!appointmentsRes.ok || !transactionsRes.ok || !queuesRes.ok) {
            const message =
              appointmentsData?.message ||
              transactionsData?.message ||
              queuesData?.message;
            if (!cancelled) {
              setOverviewError(
                typeof message === "string" && message.length > 0
                  ? message
                  : t("dependents.err.overviewFailed"),
              );
            }
            return;
          }

          const dependentIds = new Set(mapped.map((item) => item.user_id));
          const appointmentRows = Array.isArray(appointmentsData?.data)
            ? appointmentsData.data
            : [];
          const transactionRows = Array.isArray(transactionsData?.data)
            ? transactionsData.data
            : [];
          const queueRows = Array.isArray(queuesData?.data)
            ? queuesData.data
            : [];

          const appointments = appointmentRows
            .map((row: any): DependentAppointmentSummary | null => {
              const patientId = parseNumericId(
                row?.patient_id ?? row?.patient?.user_id,
              );
              if (!dependentIds.has(patientId)) return null;

              const rawDate = row?.appointment_datetime
                ? new Date(row.appointment_datetime)
                : null;
              const sortAt =
                rawDate && !Number.isNaN(rawDate.getTime())
                  ? rawDate.getTime()
                  : 0;
              return {
                id: String(row?.appointment_id ?? ""),
                patientId,
                doctor: row?.doctor
                  ? formatDoctorName(row.doctor, t)
                  : t("dependents.fallback.doctor"),
                dateTime: formatDateTime(row?.appointment_datetime, t),
                sortAt,
                reason:
                  normalizeText(row?.reason_for_visit) ||
                  t("dependents.reasonNotProvided"),
                status: formatAppointmentStatus(row?.status, t),
                statusRaw: normalizeText(row?.status).toLowerCase(),
                type: formatAppointmentType(row?.appointment_type, t),
                serviceNames: extractServiceNames(row?.services),
                totalFee: calculateServiceTotal(row?.services),
                queueNumber:
                  row?.queue?.queue_number != null
                    ? String(row.queue.queue_number)
                    : null,
              };
            })
            .filter(
              (
                item: DependentAppointmentSummary | null,
              ): item is DependentAppointmentSummary => Boolean(item?.id),
            );

          const transactions = transactionRows
            .map((row: any): DependentBillingSummary | null => {
              const patientId = parseNumericId(
                row?.appointment?.patient_id ??
                  row?.appointment?.patient?.user_id,
              );
              if (!dependentIds.has(patientId)) return null;

              const appointmentServices = Array.isArray(
                row?.appointment?.services,
              )
                ? row.appointment.services
                : [];
              const fallbackAmount = calculateServiceTotal(appointmentServices);
              const rawAmount =
                typeof row?.amount === "number"
                  ? row.amount
                  : row?.amount != null
                    ? Number(row.amount)
                    : fallbackAmount;
              // A payment record the consultation opened is still at 0 until the
              // cashier fills it in, so the services are the fee until then.
              const gross =
                Number.isNaN(rawAmount) || rawAmount <= 0
                  ? fallbackAmount
                  : rawAmount;
              const discountAmount = toNumber(row?.discount_amount);
              return {
                id: String(row?.transaction_id ?? ""),
                patientId,
                appointmentId:
                  row?.appointment_id != null
                    ? String(row.appointment_id)
                    : row?.appointment?.appointment_id != null
                      ? String(row.appointment.appointment_id)
                      : "",
                // What is actually owed: the waiver is already off the gross.
                amount: netAmountOf(gross, discountAmount),
                discountText: formatDiscountLine(
                  row?.discount_type,
                  gross,
                  discountAmount,
                  t,
                ),
                paymentStatus: normalizeText(row?.payment_status).toLowerCase(),
                dateTime: formatDateTime(
                  row?.transaction_datetime ??
                    row?.visit_datetime ??
                    row?.created_at,
                  t,
                ),
                doctor: row?.appointment?.doctor
                  ? formatDoctorName(row.appointment.doctor, t)
                  : t("dependents.fallback.doctor"),
                serviceNames: extractServiceNames(appointmentServices),
              };
            })
            .filter(
              (
                item: DependentBillingSummary | null,
              ): item is DependentBillingSummary => Boolean(item?.id),
            );

          const queues = queueRows
            .map((row: any): DependentQueueSummary | null => {
              const patientId = parseNumericId(
                row?.appointment?.patient_id ??
                  row?.appointment?.patient?.user_id,
              );
              if (!dependentIds.has(patientId)) return null;

              return {
                queueId: String(row?.queue_id ?? ""),
                patientId,
                queueCode: queueCodeOf(row),
                queueType:
                  normalizeText(row?.queue_type).toLowerCase() === "laboratory"
                    ? "laboratory"
                    : "consultation",
                status: formatQueueStatus(row?.status),
                statusRaw: normalizeText(row?.status).toLowerCase(),
                doctorId:
                  row?.appointment?.doctor_id != null
                    ? String(row.appointment.doctor_id)
                    : "",
                doctor: row?.appointment?.doctor
                  ? formatDoctorName(row.appointment.doctor, t)
                  : t("dependents.fallback.doctor"),
                position:
                  typeof row?.position === "number"
                    ? row.position
                    : row?.position != null
                      ? Number(row.position)
                      : null,
                estimatedWaitMinutes:
                  typeof row?.estimated_wait_minutes === "number"
                    ? row.estimated_wait_minutes
                    : row?.estimated_wait_minutes != null
                      ? Number(row.estimated_wait_minutes)
                      : null,
                remarks: normalizeText(row?.remarks),
                serviceNames: extractServiceNames(row?.appointment?.services),
                services: servicesForLine(
                  row?.appointment?.services,
                  normalizeText(row?.queue_type).toLowerCase() === "laboratory"
                    ? "laboratory"
                    : "consultation",
                ),
                totalFee: calculateServiceTotal(row?.appointment?.services),
                servingQueueNumber: null,
                nextQueueNumber: null,
              };
            })
            .filter(
              (
                item: DependentQueueSummary | null,
              ): item is DependentQueueSummary => Boolean(item?.queueId),
            )
            .filter((item: DependentQueueSummary) =>
              // Only a live line belongs on the card. Keyed off the raw
              // status: formatQueueStatus() collapses unknown values to
              // "waiting", which used to let no_show/awaiting_payment rows
              // through as if the patient were still queued.
              ACTIVE_QUEUE_STATUSES.includes(item.statusRaw),
            );

          const doctorIds: string[] = Array.from(
            new Set(
              queues
                .map((item: DependentQueueSummary) => item.doctorId)
                .filter(
                  (doctorId: string): doctorId is string => doctorId.length > 0,
                ),
            ),
          );
          const queueBoardEntries = await Promise.all(
            doctorIds.map(async (doctorId: string) => {
              try {
                const response = await fetch(
                  `${APP_BASE_URL}/queue-display/data?doctor_id=${encodeURIComponent(doctorId)}`,
                  {
                    headers: { Accept: "application/json" },
                  },
                );
                const data = await response.json().catch(() => ({}));
                if (!response.ok) return null;
                const nowServing = Array.isArray(data?.now_serving)
                  ? data.now_serving[0]
                  : null;
                const nextInLine = Array.isArray(data?.next)
                  ? data.next[0]
                  : null;
                return {
                  doctorId,
                  servingQueueNumber:
                    nowServing?.queue_number != null
                      ? String(nowServing.queue_number)
                      : null,
                  nextQueueNumber:
                    nextInLine?.queue_number != null
                      ? String(nextInLine.queue_number)
                      : null,
                };
              } catch {
                return null;
              }
            }),
          );

          const boardByDoctor = new Map<
            string,
            {
              servingQueueNumber: string | null;
              nextQueueNumber: string | null;
            }
          >();
          queueBoardEntries.forEach((entry) => {
            if (!entry) return;
            boardByDoctor.set(entry.doctorId, {
              servingQueueNumber: entry.servingQueueNumber,
              nextQueueNumber: entry.nextQueueNumber,
            });
          });

          const nextOverview: Record<number, DependentOverview> = mapped.reduce(
            (acc, item) => {
              const dependentAppointments = appointments
                .filter(
                  (appointment: DependentAppointmentSummary) =>
                    appointment.patientId === item.user_id,
                )
                .sort(
                  (
                    a: DependentAppointmentSummary,
                    b: DependentAppointmentSummary,
                  ) => a.sortAt - b.sortAt,
                );
              const dependentTransactions = transactions.filter(
                (transaction: DependentBillingSummary) =>
                  transaction.patientId === item.user_id,
              );
              const dependentQueues = queues.filter(
                (queue: DependentQueueSummary) =>
                  queue.patientId === item.user_id,
              );
              const dependentQueue =
                dependentQueues.find(
                  (queue: DependentQueueSummary) =>
                    queue.queueType === "consultation",
                ) ?? null;
              const dependentLabQueue =
                dependentQueues.find(
                  (queue: DependentQueueSummary) =>
                    queue.queueType === "laboratory",
                ) ?? null;
              const queueBoard = dependentQueue?.doctorId
                ? boardByDoctor.get(dependentQueue.doctorId)
                : null;
              const labBoard = dependentLabQueue?.doctorId
                ? boardByDoctor.get(dependentLabQueue.doctorId)
                : null;

              acc[item.user_id] = {
                upcomingAppointment:
                  dependentAppointments.find(
                    (appointment: DependentAppointmentSummary) =>
                      appointment.sortAt >= Date.now() &&
                      (appointment.statusRaw === "pending" ||
                        appointment.statusRaw === "confirmed"),
                  ) ?? null,
                pendingBilling:
                  dependentTransactions.find(
                    (transaction: DependentBillingSummary) =>
                      transaction.paymentStatus !== "paid",
                  ) ?? null,
                activeQueue: dependentQueue
                  ? {
                      ...dependentQueue,
                      servingQueueNumber:
                        queueBoard?.servingQueueNumber ?? null,
                      nextQueueNumber: queueBoard?.nextQueueNumber ?? null,
                    }
                  : null,
                activeLabQueue: dependentLabQueue
                  ? {
                      ...dependentLabQueue,
                      servingQueueNumber: labBoard?.servingQueueNumber ?? null,
                      nextQueueNumber: labBoard?.nextQueueNumber ?? null,
                    }
                  : null,
              };
              return acc;
            },
            {} as Record<number, DependentOverview>,
          );

          if (!cancelled) {
            setOverviewByDependent(nextOverview);
            setOverviewError("");
          }
        } catch {
          if (!cancelled) {
            setOverviewError(t("dependents.err.overviewNetwork"));
          }
        } finally {
          if (!cancelled) {
            setOverviewLoading(false);
          }
        }
      } catch {
        if (!cancelled) setError(t("common.networkError"));
      } finally {
        if (!cancelled) setLoading(false);
      }
    }

    void loadDependents();
    return () => {
      cancelled = true;
    };
  }, [isFocused]);

  /**
   * Queue rows only. A queue moves on the staff screen while this one is open,
   * and re-running the whole loader above would blank the list behind a
   * spinner just to update a position - so this re-reads the queues alone and
   * swaps in the new place in line, status and services.
   */
  const refreshQueues = useCallback(async () => {
    if (loadingQueuesRef.current) return;

    const token = (globalThis as any)?.apiToken as string | undefined;
    if (!token || dependents.length === 0) return;

    loadingQueuesRef.current = true;
    const dependentIds = new Set(
      dependents.map((item) => Number(item.user_id)),
    );

    try {
      const res = await fetch(`${API_BASE_URL}/queues?per_page=100`, {
        headers: {
          Accept: "application/json",
          Authorization: `Bearer ${token}`,
        },
      });
      const data = await res.json().catch(() => ({}));
      if (!res.ok) return;

      const rows = Array.isArray(data?.data) ? data.data : [];
      const live: DependentQueueSummary[] = rows
        .map((row: any): DependentQueueSummary | null => {
          const patientId = parseNumericId(
            row?.appointment?.patient_id ?? row?.appointment?.patient?.user_id,
          );
          if (!dependentIds.has(patientId)) return null;

          const statusRaw = normalizeText(row?.status).toLowerCase();
          if (!ACTIVE_QUEUE_STATUSES.includes(statusRaw)) return null;

          const queueType =
            normalizeText(row?.queue_type).toLowerCase() === "laboratory"
              ? "laboratory"
              : "consultation";

          return {
            queueId: String(row?.queue_id ?? ""),
            patientId,
            queueCode: queueCodeOf(row),
            queueType,
            status: formatQueueStatus(row?.status),
            statusRaw,
            doctorId:
              row?.appointment?.doctor_id != null
                ? String(row.appointment.doctor_id)
                : "",
            doctor: row?.appointment?.doctor
              ? formatDoctorName(row.appointment.doctor, t)
              : t("dependents.fallback.doctor"),
            position: typeof row?.position === "number" ? row.position : null,
            estimatedWaitMinutes:
              typeof row?.estimated_wait_minutes === "number"
                ? row.estimated_wait_minutes
                : null,
            remarks: normalizeText(row?.remarks),
            serviceNames: extractServiceNames(row?.appointment?.services),
            services: servicesForLine(row?.appointment?.services, queueType),
            totalFee: calculateServiceTotal(row?.appointment?.services),
            servingQueueNumber: null,
            nextQueueNumber: null,
          };
        })
        .filter(
          (item: DependentQueueSummary | null): item is DependentQueueSummary =>
            Boolean(item?.queueId),
        );

      setOverviewByDependent((current) => {
        const next = { ...current };
        dependentIds.forEach((patientId) => {
          const existing = next[patientId] ?? createDependentOverview();
          next[patientId] = {
            ...existing,
            activeQueue:
              live.find(
                (item) =>
                  item.patientId === patientId &&
                  item.queueType === "consultation",
              ) ?? null,
            activeLabQueue:
              live.find(
                (item) =>
                  item.patientId === patientId &&
                  item.queueType === "laboratory",
              ) ?? null,
          };
        });
        return next;
      });
    } catch {
      // A dropped refresh leaves the last known positions on screen.
    } finally {
      loadingQueuesRef.current = false;
    }
  }, [dependents, t]);

  // The queue board broadcasts every call/status change on a public channel, so
  // a dependent's place in line stays live instead of waiting for a reload.
  useEffect(() => {
    if (!isFocused || dependents.length === 0) return;

    return subscribeRealtime("queue.display", "queue.updated", () => {
      void refreshQueues();
    });
  }, [isFocused, dependents.length, refreshQueues]);

  const dependentCountLabel = useMemo(() => {
    if (loading) return t("dependents.count.loading");
    if (dependents.length === 0) return t("dependents.count.empty");
    return dependents.length === 1
      ? t("dependents.count.one", { count: dependents.length })
      : t("dependents.count.many", { count: dependents.length });
  }, [dependents.length, loading, t]);

  const overviewCounts = useMemo(() => {
    return dependents.reduce(
      (acc, dependent) => {
        const overview =
          overviewByDependent[dependent.user_id] ?? createDependentOverview();
        if (overview.upcomingAppointment) acc.upcoming += 1;
        if (overview.pendingBilling) acc.billing += 1;
        if (overview.activeQueue) acc.queue += 1;
        return acc;
      },
      { upcoming: 0, billing: 0, queue: 0 },
    );
  }, [dependents, overviewByDependent]);

  function updateRecordsState(
    dependentId: number,
    updater: (current: DependentRecordsState) => DependentRecordsState,
  ) {
    setRecordsByDependent((current) => {
      const existing = current[dependentId] ?? createRecordsState();
      return {
        ...current,
        [dependentId]: updater(existing),
      };
    });
  }

  // Page one of all three lists. Every focus re-runs this, so the panel never
  // opens on a page it was left on days ago.
  async function loadDependentRecords(dependentId: number) {
    updateRecordsState(dependentId, (current) => ({
      ...current,
      loading: true,
      error: "",
    }));

    try {
      const token = (globalThis as any)?.apiToken as string | undefined;
      if (!token || !currentUser?.user_id) {
        updateRecordsState(dependentId, (current) => ({
          ...current,
          loading: false,
          error: t("common.loginAgain"),
        }));
        return;
      }

      const query = `patient_id=${encodeURIComponent(String(dependentId))}&per_page=${RECORD_PAGE_SIZE}&page=1`;
      const [visitsRes, prescriptionsRes, vitalsRes] = await Promise.all([
        fetch(`${API_BASE_URL}/visits?${query}`, {
          headers: {
            Accept: "application/json",
            Authorization: `Bearer ${token}`,
          },
        }),
        fetch(`${API_BASE_URL}/prescriptions?${query}`, {
          headers: {
            Accept: "application/json",
            Authorization: `Bearer ${token}`,
          },
        }),
        fetch(`${API_BASE_URL}/vitals?${query}`, {
          headers: {
            Accept: "application/json",
            Authorization: `Bearer ${token}`,
          },
        }),
      ]);

      const [visitsData, prescriptionsData, vitalsData] = await Promise.all([
        visitsRes.json().catch(() => ({})),
        prescriptionsRes.json().catch(() => ({})),
        vitalsRes.json().catch(() => ({})),
      ]);

      if (!visitsRes.ok || !prescriptionsRes.ok || !vitalsRes.ok) {
        const message =
          visitsData?.message ||
          prescriptionsData?.message ||
          vitalsData?.message;
        updateRecordsState(dependentId, (current) => ({
          ...current,
          loading: false,
          error:
            typeof message === "string" && message.length > 0
              ? message
              : t("dependents.err.loadRecords"),
        }));
        return;
      }

      updateRecordsState(dependentId, (current) => ({
        ...current,
        loading: false,
        error: "",
        visits: mapDependentVisits(
          Array.isArray(visitsData?.data) ? visitsData.data : [],
          t,
        ),
        prescriptions: mapDependentPrescriptions(
          Array.isArray(prescriptionsData?.data) ? prescriptionsData.data : [],
          t,
        ),
        vitals: mapDependentVitals(
          Array.isArray(vitalsData?.data) ? vitalsData.data : [],
          t,
        ),
        pages: {
          visits: pageMeta(visitsData, 1),
          prescriptions: pageMeta(prescriptionsData, 1),
          vitals: pageMeta(vitalsData, 1),
        },
      }));
    } catch {
      updateRecordsState(dependentId, (current) => ({
        ...current,
        loading: false,
        error: t("common.networkError"),
      }));
    }
  }

  // Pulls the next page of whichever tab is on screen - the other lists keep
  // the pages they already have.
  async function loadMoreDependentRecords(dependentId: number) {
    const state = recordsByDependent[dependentId];
    if (!state || state.loadingMore) return;

    const tab = state.activeTab;
    if (!state.pages[tab].hasMore) return;

    const token = (globalThis as any)?.apiToken as string | undefined;
    if (!token) return;

    const nextPage = state.pages[tab].page + 1;
    const query = `patient_id=${encodeURIComponent(String(dependentId))}&per_page=${RECORD_PAGE_SIZE}&page=${nextPage}`;

    updateRecordsState(dependentId, (current) => ({
      ...current,
      loadingMore: true,
    }));

    try {
      const response = await fetch(`${API_BASE_URL}/${tab}?${query}`, {
        headers: {
          Accept: "application/json",
          Authorization: `Bearer ${token}`,
        },
      });
      const data = await response.json().catch(() => ({}));

      if (!response.ok) {
        updateRecordsState(dependentId, (current) => ({
          ...current,
          loadingMore: false,
          error:
            typeof data?.message === "string" && data.message.length > 0
              ? data.message
              : t("dependents.err.loadMore"),
        }));
        return;
      }

      const rows = Array.isArray(data?.data) ? data.data : [];
      updateRecordsState(dependentId, (current) => ({
        ...current,
        loadingMore: false,
        error: "",
        visits:
          tab === "visits"
            ? appendUnique(current.visits, mapDependentVisits(rows, t))
            : current.visits,
        prescriptions:
          tab === "prescriptions"
            ? appendUnique(
                current.prescriptions,
                mapDependentPrescriptions(rows, t),
              )
            : current.prescriptions,
        vitals:
          tab === "vitals"
            ? appendUnique(current.vitals, mapDependentVitals(rows, t))
            : current.vitals,
        pages: { ...current.pages, [tab]: pageMeta(data, nextPage) },
      }));
    } catch {
      updateRecordsState(dependentId, (current) => ({
        ...current,
        loadingMore: false,
        error: t("common.networkError"),
      }));
    }
  }

  // Opening a dependent's records - and coming back to this screen with one
  // still open - always refetches page one, so the panel is never left
  // showing a snapshot from an earlier visit.
  useEffect(() => {
    if (!isFocused || expandedDependentId == null) return;
    void loadDependentRecords(expandedDependentId);
    // loadDependentRecords is redefined every render on purpose; keying off it
    // would refetch on every keystroke elsewhere on the screen.
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [isFocused, expandedDependentId]);

  function handleToggleRecords(dependentId: number) {
    setExpandedDependentId((current) =>
      current === dependentId ? null : dependentId,
    );
  }

  function handleSelectTab(dependentId: number, tab: RecordsTabKey) {
    updateRecordsState(dependentId, (current) => ({
      ...current,
      activeTab: tab,
      expandedKey: null,
    }));
  }

  function handleToggleItem(dependentId: number, recordKey: string) {
    updateRecordsState(dependentId, (current) => ({
      ...current,
      expandedKey: current.expandedKey === recordKey ? null : recordKey,
    }));
  }

  /** The visit's consultation summary, as the web prints it for the doctor. */
  function openVisitSummary(visit: VisitHistoryItem) {
    setDoc(
      consultationSummaryDoc({
        patientName: visit.patientName,
        doctor: visit.doctor,
        visitDate: visit.date,
        diagnosis: visit.diagnosis,
        treatment: visit.treatment,
        medicines: visit.prescriptionMedicines.map((medicine) => ({
          name: medicine.name,
          dosage: medicine.dosage,
          frequency: medicine.frequency,
          duration: medicine.duration,
          instructions: medicine.instructions,
        })),
      }),
    );
  }

  /** The prescription receipt for one prescription entry. */
  function openPrescriptionReceipt(prescription: PrescriptionHistoryItem) {
    setDoc(
      prescriptionReceiptDoc({
        patientName: prescription.patientName,
        doctor: prescription.doctor,
        doctorInfo: prescription.doctorInfo,
        prescribedAt: prescription.date,
        treatment: prescription.treatment,
        signatureUrl: prescription.doctorSignatureUrl,
        medicines: prescription.medicines.map((medicine) => ({
          name: medicine.name,
          dosage: medicine.dosage,
          frequency: medicine.frequency,
          duration: medicine.duration,
          instructions: medicine.instructions,
        })),
      }),
    );
  }

  function renderVisits(dependentId: number, state: DependentRecordsState) {
    if (state.visits.length === 0) {
      return (
        <Text style={styles.emptyRecordsText}>
          {t("dependents.empty.visits")}
        </Text>
      );
    }

    return state.visits.map((item) => {
      const expanded = state.expandedKey === `visit-${item.id}`;
      return (
        <RecordCard
          key={item.id}
          compact
          title={item.patientName}
          subtitle={`${item.doctorInitials} · ${item.date}`}
          metaLines={[
            `${item.appointmentType} · ${t("dependents.label.payment")} ${item.paymentStatus}`,
          ]}
          expanded={expanded}
          onToggle={() => handleToggleItem(dependentId, `visit-${item.id}`)}
          actions={
            // A visit that has not been closed out yet is not printable.
            item.appointmentStatus === "completed"
              ? [
                  {
                    label: t("dependents.action.summary"),
                    icon: "document-text-outline",
                    onPress: () => openVisitSummary(item),
                  },
                ]
              : []
          }
        >
          <View style={recordCardStyles.grid}>
            <View style={recordCardStyles.gridCol}>
              <Text
                style={[recordCardStyles.label, recordCardStyles.labelCompact]}
              >
                {t("dependents.label.reasonForVisit")}
              </Text>
              <Text
                style={[recordCardStyles.value, recordCardStyles.valueCompact]}
              >
                {item.reason}
              </Text>
              <Text
                style={[recordCardStyles.label, recordCardStyles.labelCompact]}
              >
                {t("dependents.label.diagnosis")}
              </Text>
              <Text
                style={[recordCardStyles.value, recordCardStyles.valueCompact]}
              >
                {item.diagnosis}
              </Text>
            </View>
            <View style={recordCardStyles.gridCol}>
              <Text
                style={[recordCardStyles.label, recordCardStyles.labelCompact]}
              >
                {t("dependents.label.treatmentNotes")}
              </Text>
              <Text
                style={[recordCardStyles.value, recordCardStyles.valueCompact]}
              >
                {item.treatment}
              </Text>
            </View>
          </View>
          <Text style={[recordCardStyles.label, recordCardStyles.labelCompact]}>
            {t("dependents.label.prescriptionItems")}
          </Text>
          {item.prescriptionMedicines.length > 0 ? (
            item.prescriptionMedicines.map((medicine) => (
              <View key={medicine.id} style={styles.medicineRow}>
                <Text style={styles.medicineName}>{medicine.name}</Text>
                <Text style={styles.medicineMeta}>
                  {[
                    `${t("dependents.label.dosage")}: ${medicine.dosage}`,
                    `${t("dependents.label.freq")}: ${medicine.frequency}`,
                    `${t("dependents.label.duration")}: ${medicine.duration}`,
                  ]
                    .filter(
                      (part) => !part.endsWith(": ") && !part.endsWith(": -"),
                    )
                    .join(" · ") || t("dependents.empty.noDosage")}
                </Text>
                {medicine.instructions ? (
                  <Text style={styles.medicineInstructions}>
                    {medicine.instructions}
                  </Text>
                ) : null}
              </View>
            ))
          ) : (
            <Text
              style={[recordCardStyles.value, recordCardStyles.valueCompact]}
            >
              {t("dependents.empty.noPrescriptionItems")}
            </Text>
          )}
        </RecordCard>
      );
    });
  }

  function renderPrescriptions(
    dependentId: number,
    state: DependentRecordsState,
  ) {
    if (state.prescriptions.length === 0) {
      return (
        <Text style={styles.emptyRecordsText}>
          {t("dependents.empty.prescriptions")}
        </Text>
      );
    }

    return state.prescriptions.map((item) => {
      const expanded = state.expandedKey === `prescription-${item.id}`;
      return (
        <RecordCard
          key={item.id}
          compact
          title={item.doctorInitials}
          subtitle={`${item.patientName} · ${item.date}`}
          metaLines={[item.reason]}
          expanded={expanded}
          onToggle={() =>
            handleToggleItem(dependentId, `prescription-${item.id}`)
          }
          actions={
            // A prescription from a still-open visit cannot be printed.
            item.appointmentStatus === "completed"
              ? [
                  {
                    label: t("dependents.action.printReceipt"),
                    icon: "print-outline",
                    onPress: () => openPrescriptionReceipt(item),
                  },
                ]
              : []
          }
        >
          <Text style={[recordCardStyles.label, recordCardStyles.labelCompact]}>
            {t("dependents.label.medicines")}
          </Text>
          {item.medicines.length > 0 ? (
            item.medicines.map((medicine) => (
              <View key={medicine.id} style={styles.medicineRow}>
                <Text style={styles.medicineName}>{medicine.name}</Text>
                <Text style={styles.medicineMeta}>
                  {[medicine.dosage, medicine.frequency, medicine.duration]
                    .filter(Boolean)
                    .join(" · ") || t("dependents.empty.noDosage")}
                </Text>
                {medicine.instructions ? (
                  <Text style={styles.medicineInstructions}>
                    {medicine.instructions}
                  </Text>
                ) : null}
              </View>
            ))
          ) : (
            <Text
              style={[recordCardStyles.value, recordCardStyles.valueCompact]}
            >
              {t("dependents.empty.noMedicines")}
            </Text>
          )}
        </RecordCard>
      );
    });
  }

  function renderVitals(dependentId: number, state: DependentRecordsState) {
    if (state.vitals.length === 0) {
      return (
        <Text style={styles.emptyRecordsText}>
          {t("dependents.empty.vitals")}
        </Text>
      );
    }

    return state.vitals.map((item) => {
      const expanded = state.expandedKey === `vital-${item.id}`;
      return (
        <RecordCard
          key={item.id}
          compact
          title={item.recordedAt}
          subtitle={`${item.doctor} · BMI ${item.bmi}`}
          metaLines={[
            `${item.bloodPressure} · ${item.temperature} · ${item.pulseRate}`,
          ]}
          expanded={expanded}
          onToggle={() => handleToggleItem(dependentId, `vital-${item.id}`)}
        >
          <View style={recordCardStyles.grid}>
            <View style={recordCardStyles.gridCol}>
              <Text
                style={[recordCardStyles.label, recordCardStyles.labelCompact]}
              >
                {t("dependents.label.appointmentDate")}
              </Text>
              <Text
                style={[recordCardStyles.value, recordCardStyles.valueCompact]}
              >
                {item.appointmentDate}
              </Text>
              <Text
                style={[recordCardStyles.label, recordCardStyles.labelCompact]}
              >
                {t("dependents.label.heightWeight")}
              </Text>
              <Text
                style={[recordCardStyles.value, recordCardStyles.valueCompact]}
              >
                {`${item.heightCm} · ${item.weightKg}`}
              </Text>
            </View>
            <View style={recordCardStyles.gridCol}>
              <Text
                style={[recordCardStyles.label, recordCardStyles.labelCompact]}
              >
                {t("dependents.label.vitalsSummary")}
              </Text>
              <Text
                style={[recordCardStyles.value, recordCardStyles.valueCompact]}
              >
                {`${item.bloodPressure} · ${item.temperature} · ${item.pulseRate}`}
              </Text>
              <Text
                style={[recordCardStyles.label, recordCardStyles.labelCompact]}
              >
                {t("dependents.label.bmiCategory")}
              </Text>
              <Text
                style={[recordCardStyles.value, recordCardStyles.valueCompact]}
              >
                {item.bmiCategory}
              </Text>
            </View>
          </View>
        </RecordCard>
      );
    });
  }

  function renderActiveRecords(
    dependentId: number,
    state: DependentRecordsState,
  ) {
    if (state.activeTab === "visits") return renderVisits(dependentId, state);
    if (state.activeTab === "prescriptions")
      return renderPrescriptions(dependentId, state);
    return renderVitals(dependentId, state);
  }

  // ── Header (AppScreen shell, same as the dashboard) ──
  const headerContent = (
    <View style={styles.headerRow}>
      {/* Decorative clinic seal: a zoomed, low-opacity crop anchored to the
          right of the header. Only its bottom-left portion shows; the rest is
          clipped by the header because of top/right offsets. */}
      <View pointerEvents="none" style={styles.headerWatermark}>
        <Image
          source={LOGO_SOURCE}
          style={styles.headerWatermarkImage}
          resizeMode="contain"
          accessibilityIgnoresInvertColors
        />
      </View>

      <View style={styles.headerTextCol}>
        <View style={styles.eyebrowRow}>
          <View
            style={[
              styles.eyebrowDot,
              { backgroundColor: "rgba(255,255,255,0.7)" },
            ]}
          />
          <Text
            style={[styles.eyebrowText, { color: "rgba(255,255,255,0.8)" }]}
          >
            {t("dependents.eyebrow")}
          </Text>
        </View>

        <Text style={styles.headerTitle}>{t("dependents.title")}</Text>
        <Text style={styles.subtitle}>{t("dependents.subtitle")}</Text>
      </View>
    </View>
  );

  return (
    // AppScreen owns the safe area, the green header and the scrolling sheet -
    // the same shell the dashboard uses, so the two headers match exactly.
    <AppScreen header={headerContent}>
      <View style={styles.contentSurface}>
        {error ? (
          <View style={[styles.messageBadge, styles.messageBadgeError]}>
            <Ionicons name="alert-circle" size={14} color={T.red700} />
            <Text style={[styles.messageBadgeText, { color: T.red700 }]}>
              {error}
            </Text>
          </View>
        ) : null}
        {overviewError ? (
          <View style={[styles.messageBadge, styles.messageBadgeError]}>
            <Ionicons name="alert-circle" size={14} color={T.red700} />
            <Text style={[styles.messageBadgeText, { color: T.red700 }]}>
              {overviewError}
            </Text>
          </View>
        ) : null}

        <View style={styles.summaryCard}>
          <View style={styles.summaryHeaderRow}>
            <View style={styles.iconWrap}>
              <Ionicons name="people-outline" size={24} color={T.green700} />
            </View>
            <View style={styles.summaryMain}>
              <Text style={styles.cardTitle}>
                {t("dependents.overview.title")}
              </Text>
              <Text style={styles.cardText}>{dependentCountLabel}</Text>
            </View>
          </View>

          {overviewLoading ? (
            <View style={styles.summaryLoadingRow}>
              <ActivityIndicator size="small" color={T.green700} />
              <Text style={styles.loadingText}>
                {t("dependents.count.refreshing")}
              </Text>
            </View>
          ) : null}
        </View>

        {loading ? (
          <View style={styles.loadingBox}>
            <ActivityIndicator size="small" color={T.green700} />
            <Text style={styles.loadingText}>{t("dependents.loading")}</Text>
          </View>
        ) : null}

        {!loading && dependents.length === 0 ? (
          <View style={styles.emptyCard}>
            <View style={styles.emptyIconWrap}>
              <Ionicons
                name="person-add-outline"
                size={24}
                color={T.green700}
              />
            </View>
            <Text style={styles.emptyTitle}>{t("dependents.empty.title")}</Text>
            <Text style={styles.emptyText}>{t("dependents.empty.text")}</Text>
          </View>
        ) : null}

        {!loading
          ? dependents.map((dependent) => {
              const isExpanded = expandedDependentId === dependent.user_id;
              const showMore = !!showMoreIds[dependent.user_id];
              const state =
                recordsByDependent[dependent.user_id] ?? createRecordsState();
              const name = formatDependentName(dependent, t);
              const activeRecordCount =
                state.activeTab === "visits"
                  ? state.visits.length
                  : state.activeTab === "vitals"
                    ? state.vitals.length
                    : state.prescriptions.length;
              const overview =
                overviewByDependent[dependent.user_id] ??
                createDependentOverview();
              const appointment = overview.upcomingAppointment;
              const pendingBilling = overview.pendingBilling;
              const activeQueue = overview.activeQueue;
              return (
                <View key={dependent.user_id} style={styles.dependentCard}>
                  <View style={styles.dependentCardTop}>
                    <View style={styles.dependentMain}>
                      <View style={styles.nameRow}>
                        <Text style={styles.dependentName}>{name}</Text>
                        <View style={styles.relationshipPill}>
                          <Text style={styles.relationshipText}>
                            {t("dependents.linkedAs", {
                              relationship: formatRelationship(
                                dependent.relationship,
                                t,
                              ),
                            })}
                          </Text>
                        </View>
                      </View>
                      <Text
                        style={styles.dependentSubtext}
                      >{`${formatDateOnly(dependent.birthdate, t)} · ${calculateAge(dependent.birthdate, t)}`}</Text>
                    </View>
                    <View
                      style={[
                        styles.statusPill,
                        dependent.account_activated
                          ? styles.statusPillActive
                          : styles.statusPillPending,
                      ]}
                    >
                      <Text
                        style={[
                          styles.statusPillText,
                          dependent.account_activated
                            ? styles.statusPillTextActive
                            : styles.statusPillTextPending,
                        ]}
                      >
                        {dependent.account_activated
                          ? t("dependents.status.active")
                          : t("dependents.status.needsActivation")}
                      </Text>
                    </View>
                  </View>

                  {/* The upcoming appointment and pending bill no longer
                        need presence badges here - the permanent tiles below
                        always answer both. Only a live queue still needs a
                        flag, and only while one exists. */}
                  {activeQueue ? (
                    <View style={styles.badgeRow}>
                      <View
                        style={[styles.alertBadge, styles.alertBadgeSuccess]}
                      >
                        <Ionicons
                          name="people-outline"
                          size={13}
                          color={T.green700}
                        />
                        <Text
                          style={[
                            styles.alertBadgeText,
                            styles.alertBadgeTextSuccess,
                          ]}
                        >
                          {t("dependents.queueBadge", {
                            status: formatQueueStatusLabel(
                              activeQueue.status,
                              t,
                            ),
                          })}
                        </Text>
                      </View>
                    </View>
                  ) : null}

                  <DependentStatusCard
                    name={name}
                    queue={activeQueue}
                    labQueue={overview.activeLabQueue}
                    appointment={appointment}
                    pendingBilling={pendingBilling}
                  />

                  {/* Everything below the live card is secondary, so it stays
                      folded until the guardian asks for it. */}
                  <Pressable
                    onPress={() =>
                      setShowMoreIds((current) => ({
                        ...current,
                        [dependent.user_id]: !current[dependent.user_id],
                      }))
                    }
                    style={({ pressed }) => [
                      styles.detailButton,
                      pressed && { opacity: 0.85 },
                    ]}
                  >
                    <Text style={styles.detailButtonText}>
                      {showMore
                        ? t("dependents.button.showLess")
                        : t("dependents.button.showMore")}
                    </Text>
                    <Ionicons
                      name={showMore ? "chevron-up" : "chevron-down"}
                      size={13}
                      color={T.green700}
                    />
                  </Pressable>

                  {showMore ? (
                    <>
                      {/* Permanent mini tiles: both always render, with an empty
                        state, so a guardian can tell "nothing booked" apart
                        from "nothing loaded". */}
                      <View style={styles.miniTileRow}>
                        <DependentMiniTile
                          icon="calendar-outline"
                          label={t("dependents.tile.upcoming")}
                          value={
                            appointment
                              ? appointment.dateTime
                              : t("dependents.none")
                          }
                          muted={!appointment}
                          meta={
                            appointment
                              ? `${appointment.doctor} · ${appointment.status}`
                              : t("dependents.tile.nothingScheduled")
                          }
                          chipLabel={
                            appointment
                              ? appointment.type
                              : t("dependents.none")
                          }
                          tone={appointment ? "green" : "slate"}
                          footer={
                            appointment && appointment.serviceNames.length > 0
                              ? appointment.serviceNames.join(", ")
                              : undefined
                          }
                        />
                        <DependentMiniTile
                          icon="receipt-outline"
                          label={t("dependents.tile.pendingPayment")}
                          value={formatCurrency(pendingBilling?.amount ?? 0)}
                          muted={!pendingBilling}
                          meta={
                            pendingBilling
                              ? `${pendingBilling.doctor} · ${formatPaymentStatus(pendingBilling.paymentStatus, t)}`
                              : t("dependents.tile.noPendingBill")
                          }
                          chipLabel={
                            pendingBilling
                              ? t("dependents.tile.due")
                              : t("dependents.tile.settled")
                          }
                          tone={pendingBilling ? "amber" : "green"}
                          discountText={pendingBilling?.discountText}
                          footer={
                            pendingBilling &&
                            pendingBilling.serviceNames.length > 0
                              ? pendingBilling.serviceNames.join(", ")
                              : undefined
                          }
                        />
                      </View>

                      <View style={styles.infoGrid}>
                        <View style={styles.infoItem}>
                          <Text style={styles.infoLabel}>
                            {t("dependents.info.sex")}
                          </Text>
                          <Text style={styles.infoValue}>
                            {normalizeText(dependent.sex) ||
                              t("dependents.fallback.notProvided")}
                          </Text>
                        </View>
                        <View style={styles.infoItem}>
                          <Text style={styles.infoLabel}>
                            {t("dependents.info.contact")}
                          </Text>
                          <Text style={styles.infoValue}>
                            {normalizeText(dependent.contact_number) ||
                              t("dependents.fallback.notProvided")}
                          </Text>
                        </View>
                        <View style={styles.infoItemFull}>
                          <Text style={styles.infoLabel}>
                            {t("dependents.info.tracking")}
                          </Text>
                          <Text style={styles.infoValue}>
                            {appointment
                              ? t("dependents.info.appointmentTracking", {
                                  name,
                                })
                              : activeQueue
                                ? t("dependents.info.queueTracking", { name })
                                : t("dependents.info.noTracking", { name })}
                          </Text>
                        </View>
                      </View>

                      <View style={styles.actionRow}>
                        <Pressable
                          onPress={() =>
                            router.push({
                              pathname: "/screenviews/queue",
                              params: {
                                patient_id: String(dependent.user_id),
                                patient_name: name,
                                tab: overview.activeLabQueue
                                  ? "laboratory"
                                  : "consultation",
                              },
                            } as any)
                          }
                          style={({ pressed }) => [
                            styles.primaryButton,
                            styles.actionButton,
                            pressed && { opacity: 0.85 },
                          ]}
                        >
                          <Text style={styles.primaryButtonText}>
                            {t("dependents.button.checkQueue")}
                          </Text>
                        </Pressable>

                        <Pressable
                          onPress={() =>
                            router.push({
                              pathname: "/screenviews/booking",
                              params: {
                                patient_id: String(dependent.user_id),
                                patient_name: name,
                              },
                            } as any)
                          }
                          style={({ pressed }) => [
                            styles.secondaryButton,
                            styles.actionButton,
                            pressed && { opacity: 0.85 },
                          ]}
                        >
                          <Text style={styles.secondaryButtonText}>
                            {t("dependents.button.createAppointment")}
                          </Text>
                        </Pressable>
                      </View>

                      <View style={styles.actionRow}>
                        <Pressable
                          onPress={() =>
                            router.push({
                              pathname: "/screenviews/appointments",
                              params: { filter: "dependents" },
                            } as any)
                          }
                          style={({ pressed }) => [
                            styles.ghostButton,
                            styles.actionButton,
                            pressed && { opacity: 0.85 },
                          ]}
                        >
                          <Text style={styles.ghostButtonText}>
                            {t("dependents.button.trackAppointments")}
                          </Text>
                        </Pressable>

                        <Pressable
                          onPress={() => handleToggleRecords(dependent.user_id)}
                          style={({ pressed }) => [
                            styles.ghostButton,
                            styles.actionButton,
                            pressed && { opacity: 0.85 },
                          ]}
                        >
                          <Text style={styles.ghostButtonText}>
                            {isExpanded
                              ? t("dependents.button.hideRecords")
                              : t("dependents.button.viewRecords")}
                          </Text>
                        </Pressable>
                      </View>

                      {isExpanded ? (
                        <View style={styles.recordsSection}>
                          <View style={styles.tabRow}>
                            <Pressable
                              onPress={() =>
                                handleSelectTab(dependent.user_id, "visits")
                              }
                              style={[
                                styles.tabButton,
                                state.activeTab === "visits" &&
                                  styles.tabButtonActive,
                              ]}
                            >
                              <Text
                                style={[
                                  styles.tabButtonText,
                                  state.activeTab === "visits" &&
                                    styles.tabButtonTextActive,
                                ]}
                              >
                                {t("dependents.tab.visits", {
                                  count: state.visits.length,
                                })}
                              </Text>
                            </Pressable>
                            <Pressable
                              onPress={() =>
                                handleSelectTab(dependent.user_id, "vitals")
                              }
                              style={[
                                styles.tabButton,
                                state.activeTab === "vitals" &&
                                  styles.tabButtonActive,
                              ]}
                            >
                              <Text
                                style={[
                                  styles.tabButtonText,
                                  state.activeTab === "vitals" &&
                                    styles.tabButtonTextActive,
                                ]}
                              >
                                {t("dependents.tab.vitals", {
                                  count: state.vitals.length,
                                })}
                              </Text>
                            </Pressable>
                            <Pressable
                              onPress={() =>
                                handleSelectTab(
                                  dependent.user_id,
                                  "prescriptions",
                                )
                              }
                              style={[
                                styles.tabButton,
                                state.activeTab === "prescriptions" &&
                                  styles.tabButtonActive,
                              ]}
                            >
                              <Text
                                style={[
                                  styles.tabButtonText,
                                  state.activeTab === "prescriptions" &&
                                    styles.tabButtonTextActive,
                                ]}
                              >
                                {t("dependents.tab.prescriptions", {
                                  count: state.prescriptions.length,
                                })}
                              </Text>
                            </Pressable>
                          </View>

                          <View style={styles.recordsCard}>
                            <View style={styles.recordsHeader}>
                              <Text style={styles.recordsTitle}>
                                {state.activeTab === "visits"
                                  ? t("dependents.records.title.visits")
                                  : state.activeTab === "vitals"
                                    ? t("dependents.records.title.vitals")
                                    : t(
                                        "dependents.records.title.prescriptions",
                                      )}
                              </Text>
                              {!state.loading ? (
                                <Text style={styles.recordsSubtitle}>
                                  {activeRecordCount === 1
                                    ? t("dependents.records.countOne", {
                                        count: activeRecordCount,
                                        tab: state.activeTab,
                                      })
                                    : t("dependents.records.countMany", {
                                        count: activeRecordCount,
                                        tab: state.activeTab,
                                      })}
                                </Text>
                              ) : null}
                            </View>
                            <View style={styles.recordsBody}>
                              {state.loading ? (
                                <View style={styles.loadingBox}>
                                  <ActivityIndicator
                                    size="small"
                                    color={T.green700}
                                  />
                                  <Text style={styles.loadingText}>
                                    {t("dependents.loadingRecords")}
                                  </Text>
                                </View>
                              ) : (
                                <>
                                  {state.error ? (
                                    <View
                                      style={[
                                        styles.messageBadge,
                                        styles.messageBadgeError,
                                      ]}
                                    >
                                      <Ionicons
                                        name="alert-circle"
                                        size={14}
                                        color={T.red700}
                                      />
                                      <Text
                                        style={[
                                          styles.messageBadgeText,
                                          { color: T.red700 },
                                        ]}
                                      >
                                        {state.error}
                                      </Text>
                                    </View>
                                  ) : null}

                                  {renderActiveRecords(
                                    dependent.user_id,
                                    state,
                                  )}

                                  {/* Only the tab on screen pages; the other
                                    lists keep the pages they already have. */}
                                  {state.pages[state.activeTab].hasMore ? (
                                    <Pressable
                                      onPress={() =>
                                        void loadMoreDependentRecords(
                                          dependent.user_id,
                                        )
                                      }
                                      disabled={state.loadingMore}
                                      style={({ pressed }) => [
                                        styles.loadMoreButton,
                                        pressed && { opacity: 0.85 },
                                      ]}
                                    >
                                      {state.loadingMore ? (
                                        <ActivityIndicator
                                          size="small"
                                          color={T.green700}
                                        />
                                      ) : (
                                        <>
                                          <Ionicons
                                            name="chevron-down"
                                            size={14}
                                            color={T.green700}
                                          />
                                          <Text style={styles.loadMoreText}>
                                            {t("dependents.loadMore", {
                                              count: RECORD_PAGE_SIZE,
                                            })}
                                          </Text>
                                        </>
                                      )}
                                    </Pressable>
                                  ) : null}
                                </>
                              )}
                            </View>
                          </View>
                        </View>
                      ) : null}
                    </>
                  ) : null}
                </View>
              );
            })
          : null}
      </View>

      {/* Shared by the visit summary and the prescription receipt. */}
      <DocumentModal
        visible={doc !== null}
        doc={doc}
        onClose={() => setDoc(null)}
      />
    </AppScreen>
  );
}

const styles = StyleSheet.create({
  // AppScreen already paints the slate sheet and applies its 16px gutter, so
  // this wrapper only carries the vertical rhythm between cards.
  contentSurface: {
    paddingBottom: 32,
    gap: 14,
  },

  // ── Header (AppScreen shell, same as the dashboard) ──
  headerRow: {
    flexDirection: "row",
    alignItems: "flex-start",
    justifyContent: "space-between",
    position: "relative",
    zIndex: 1,
  },
  // Zoomed background seal on the right of the header. Negative top/right push
  // the image outside the header, and AppScreen's header clips it, so only the
  // bottom-left of the seal stays visible.
  headerWatermark: {
    position: "absolute",
    top: -110,
    right: -110,
    width: 260,
    height: 260,
    opacity: 0.14,
  },
  headerWatermarkImage: {
    width: "100%",
    height: "100%",
  },
  // Eyebrow + title + subtitle, unchanged from this screen's own design.
  headerTextCol: {
    flex: 1,
  },
  eyebrowRow: {
    flexDirection: "row",
    alignItems: "center",
    gap: 5,
    marginBottom: 4,
  },
  eyebrowDot: {
    width: 6,
    height: 6,
    borderRadius: 3,
    backgroundColor: T.green600,
  },
  eyebrowText: {
    fontSize: 9,
    fontWeight: "700",
    letterSpacing: 0.9,
    textTransform: "uppercase",
    color: T.green600,
  },
  headerTitle: {
    fontSize: 30,
    fontWeight: "800",
    fontFamily: "serif",
    color: T.white,
    letterSpacing: 0.2,
    lineHeight: 34,
  },
  subtitle: {
    marginTop: 4,
    fontSize: 12,
    color: "rgba(255,255,255,0.78)",
  },
  summaryCard: {
    backgroundColor: T.white,
    borderRadius: 20,
    borderWidth: 1,
    borderColor: T.slate200,
    padding: 18,
    shadowColor: T.slate900,
    shadowOpacity: 0.05,
    shadowOffset: { width: 0, height: 2 },
    shadowRadius: 8,
    elevation: 2,
  },
  summaryHeaderRow: {
    flexDirection: "row",
    alignItems: "center",
    gap: 12,
  },
  summaryMain: {
    flex: 1,
  },
  iconWrap: {
    width: 48,
    height: 48,
    borderRadius: 16,
    backgroundColor: "rgba(6,182,212,0.1)",
    alignItems: "center",
    justifyContent: "center",
  },
  cardTitle: {
    fontSize: 16,
    fontWeight: "700",
    color: T.slate800,
    marginBottom: 6,
  },
  cardText: { fontSize: 13, lineHeight: 18, color: T.slate500 },
  summaryMetricsRow: {
    flexDirection: "row",
    gap: 10,
    marginTop: 16,
  },
  summaryMetricCard: {
    flex: 1,
    borderRadius: 16,
    borderWidth: 1,
    borderColor: T.slate200,
    backgroundColor: T.slate50,
    paddingVertical: 14,
    paddingHorizontal: 10,
    alignItems: "center",
  },
  summaryMetricValue: {
    fontSize: 22,
    fontWeight: "600",
    color: T.slate900,
    marginBottom: 4,
  },
  summaryMetricLabel: {
    fontSize: 11,
    fontWeight: "700",
    color: T.slate500,
    textTransform: "uppercase",
    textAlign: "center",
  },
  summaryLoadingRow: {
    flexDirection: "row",
    alignItems: "center",
    gap: 10,
    marginTop: 14,
  },
  // Badged error/success messages, tinted with the same palette as their text.
  messageBadge: {
    flexDirection: "row",
    alignItems: "flex-start",
    gap: 8,
    borderRadius: 12,
    borderWidth: 1,
    paddingHorizontal: 12,
    paddingVertical: 10,
    marginBottom: 10,
  },
  messageBadgeError: {
    backgroundColor: "rgba(239,68,68,0.10)",
    borderColor: "rgba(185,28,28,0.28)",
  },
  messageBadgeSuccess: {
    backgroundColor: "rgba(34,197,94,0.10)",
    borderColor: "rgba(21,128,61,0.28)",
  },
  messageBadgeWarning: {
    backgroundColor: "rgba(245,158,11,0.12)",
    borderColor: "rgba(180,83,9,0.28)",
  },
  messageBadgeText: {
    flex: 1,
    fontSize: 12,
    fontWeight: "600",
    lineHeight: 17,
  },
  loadingBox: {
    flexDirection: "row",
    alignItems: "center",
    justifyContent: "center",
    gap: 10,
    paddingVertical: 10,
  },
  loadingText: {
    fontSize: 12,
    color: T.slate600,
  },
  emptyCard: {
    backgroundColor: T.white,
    borderRadius: 20,
    borderWidth: 1,
    borderColor: T.slate200,
    padding: 20,
    alignItems: "center",
  },
  emptyIconWrap: {
    width: 52,
    height: 52,
    borderRadius: 18,
    backgroundColor: "rgba(6,182,212,0.1)",
    alignItems: "center",
    justifyContent: "center",
    marginBottom: 12,
  },
  emptyTitle: {
    fontSize: 17,
    fontWeight: "700",
    color: T.slate800,
    marginBottom: 6,
  },
  emptyText: {
    fontSize: 13,
    lineHeight: 19,
    color: T.slate500,
    textAlign: "center",
  },
  dependentCard: {
    backgroundColor: T.white,
    borderRadius: 20,
    borderWidth: 1,
    borderColor: T.slate200,
    padding: 16,
    shadowColor: T.slate900,
    shadowOpacity: 0.05,
    shadowOffset: { width: 0, height: 2 },
    shadowRadius: 8,
    elevation: 2,
  },
  dependentCardTop: {
    flexDirection: "row",
    alignItems: "flex-start",
    justifyContent: "space-between",
    gap: 10,
    marginBottom: 12,
  },

  dependentMain: {
    flex: 1,
  },
  badgeRow: {
    flexDirection: "row",
    flexWrap: "wrap",
    gap: 8,
    marginBottom: 12,
  },
  alertBadge: {
    flexDirection: "row",
    alignItems: "center",
    gap: 6,
    borderRadius: 999,
    paddingHorizontal: 10,
    paddingVertical: 6,
    borderWidth: 1,
    borderColor: "rgba(6,182,212,0.2)",
    backgroundColor: "rgba(6,182,212,0.08)",
  },
  alertBadgeWarning: {
    borderColor: "rgba(245,158,11,0.18)",
    backgroundColor: T.amber100,
  },
  alertBadgeSuccess: {
    borderColor: "rgba(34,197,94,0.2)",
    backgroundColor: T.green100,
  },
  alertBadgeText: {
    fontSize: 11,
    fontWeight: "700",
    color: T.green700,
  },
  alertBadgeTextWarning: {
    color: T.amber700,
  },
  alertBadgeTextSuccess: {
    color: T.green700,
  },
  nameRow: {
    flexDirection: "row",
    flexWrap: "wrap",
    alignItems: "center",
    gap: 8,
    marginBottom: 6,
  },
  dependentName: {
    fontSize: 18,
    fontWeight: "800",
    color: T.slate900,
    flexShrink: 1,
  },
  relationshipPill: {
    paddingHorizontal: 10,
    paddingVertical: 6,
    borderRadius: 999,
    backgroundColor: "rgba(6,182,212,0.1)",
  },
  relationshipText: {
    fontSize: 11,
    fontWeight: "700",
    color: T.green700,
  },
  dependentSubtext: {
    fontSize: 12,
    color: T.slate500,
    lineHeight: 18,
  },
  statusPill: {
    borderWidth: 1,
    borderRadius: 999,
    paddingHorizontal: 10,
    paddingVertical: 6,
  },
  statusPillActive: {
    backgroundColor: T.green100,
    borderColor: "rgba(34,197,94,0.25)",
  },
  statusPillPending: {
    backgroundColor: T.red100,
    borderColor: "rgba(239,68,68,0.25)",
  },
  statusPillText: {
    fontSize: 11,
    fontWeight: "700",
  },
  statusPillTextActive: {
    color: T.green700,
  },
  statusPillTextPending: {
    color: T.red700,
  },
  /* ── activity card (mirrors the dashboard's dependent cards) ── */
  activityCard: {
    borderRadius: 16,
    borderWidth: 1,
    borderColor: T.slate200,
    backgroundColor: T.white,
    padding: 14,
    marginBottom: 14,
  },
  activityHead: {
    flexDirection: "row",
    alignItems: "center",
    gap: 10,
    marginBottom: 10,
  },
  activityAvatar: {
    width: 38,
    height: 38,
    borderRadius: 19,
    backgroundColor: T.green100,
    alignItems: "center",
    justifyContent: "center",
    flexShrink: 0,
  },
  activityAvatarText: {
    fontSize: 13,
    fontWeight: "800",
    color: T.green700,
  },
  activityHeadText: { flex: 1 },
  activityEyebrow: {
    fontSize: 9,
    fontWeight: "800",
    letterSpacing: 0.8,
    textTransform: "uppercase",
    color: T.slate400,
  },
  activityKind: {
    marginTop: 2,
    fontSize: 12,
    fontWeight: "700",
    color: T.slate700,
  },
  activityFamilyChip: {
    borderRadius: 999,
    paddingHorizontal: 9,
    paddingVertical: 3,
    backgroundColor: T.amber100,
    flexShrink: 0,
  },
  activityFamilyChipText: {
    fontSize: 9,
    fontWeight: "800",
    letterSpacing: 0.3,
    color: T.amber700,
  },
  // Queue code on the left, the doctor against the right edge.
  activityCodeRow: {
    flexDirection: "row",
    alignItems: "center",
    justifyContent: "space-between",
    gap: 8,
    borderTopWidth: 1,
    borderTopColor: T.slate100,
    paddingTop: 10,
  },
  activityCode: {
    fontSize: 18,
    fontWeight: "800",
    fontFamily: "serif",
    color: T.green700,
    letterSpacing: 0.4,
    flexShrink: 1,
  },
  activityDoctor: {
    fontSize: 12,
    fontWeight: "600",
    color: T.green500,
    textAlign: "right",
    flexShrink: 1,
  },
  activityChipRow: {
    flexDirection: "row",
    alignItems: "center",
    flexWrap: "wrap",
    gap: 6,
    marginTop: 8,
  },
  activityPositionBadge: {
    borderRadius: 999,
    paddingHorizontal: 9,
    paddingVertical: 4,
    backgroundColor: T.green100,
    borderWidth: 1,
    borderColor: "rgba(34,197,94,0.30)",
  },
  activityPositionText: {
    fontSize: 10,
    fontWeight: "800",
    color: T.green700,
  },
  activityPill: {
    borderRadius: 999,
    paddingHorizontal: 9,
    paddingVertical: 4,
  },
  activityPillText: {
    fontSize: 10,
    fontWeight: "800",
  },
  // Status pill + the reason under it, for skipped / on-hold entries.
  activityPillWithReason: {
    alignItems: "flex-start",
    gap: 3,
    maxWidth: "100%",
  },
  activityReason: {
    fontSize: 10,
    lineHeight: 14,
    fontWeight: "600",
    color: T.slate600,
  },
  // ── Services behind a queue entry ──
  queueServices: {
    marginTop: 8,
  },
  queueServicesTitle: {
    fontSize: 9,
    fontWeight: "800",
    letterSpacing: 0.5,
    textTransform: "uppercase",
    color: T.slate500,
    marginBottom: 4,
  },
  queueServiceRow: {
    flexDirection: "row",
    alignItems: "center",
    justifyContent: "space-between",
    gap: 8,
    paddingVertical: 2,
  },
  queueServiceName: {
    flex: 1,
    fontSize: 11,
    fontWeight: "600",
    color: T.slate700,
  },
  queueServiceFee: {
    fontSize: 11,
    fontWeight: "700",
    color: T.slate600,
  },
  queueServicesToggle: {
    flexDirection: "row",
    alignItems: "center",
    alignSelf: "flex-start",
    gap: 3,
    marginTop: 4,
  },
  queueServicesToggleText: {
    fontSize: 10,
    fontWeight: "800",
    color: T.green700,
  },
  activityWait: {
    fontSize: 10,
    fontWeight: "600",
    color: T.slate500,
  },
  activityMeta: {
    marginTop: 8,
    fontSize: 11,
    lineHeight: 16,
    color: T.slate500,
  },
  // "PWD Discount 20% · P 100.00 discounted" - a size up from the meta line,
  // so what came off the bill is legible without scanning for it.
  activityDiscount: {
    marginTop: 8,
    fontSize: 13,
    lineHeight: 18,
    fontWeight: "700",
    color: T.amber700,
  },
  activitySplitRow: {
    flexDirection: "row",
    gap: 10,
    marginTop: 12,
  },
  activityHalf: {
    flex: 1,
    borderRadius: 14,
    borderWidth: 1,
    borderColor: T.slate200,
    backgroundColor: T.slate50,
    padding: 12,
    gap: 4,
  },
  activityHalfLabel: {
    fontSize: 9,
    fontWeight: "700",
    letterSpacing: 0.6,
    textTransform: "uppercase",
    color: T.slate500,
  },
  activityHalfCode: {
    fontSize: 16,
    fontWeight: "800",
    fontFamily: "serif",
    color: T.green700,
    marginBottom: 2,
  },

  /* ── permanent mini tiles: upcoming appointment / pending payment ── */
  miniTileRow: {
    flexDirection: "row",
    gap: 10,
    marginBottom: 14,
  },
  miniTile: {
    flex: 1,
    borderRadius: 14,
    borderWidth: 1,
    borderColor: T.slate200,
    backgroundColor: T.white,
    padding: 12,
  },
  miniTileHead: {
    flexDirection: "row",
    alignItems: "center",
    gap: 5,
    marginBottom: 6,
  },
  miniTileLabel: {
    flex: 1,
    fontSize: 10,
    fontWeight: "800",
    color: T.slate500,
    textTransform: "uppercase",
    letterSpacing: 0.3,
  },
  miniTileValue: {
    fontSize: 14,
    fontWeight: "800",
    color: T.slate800,
    lineHeight: 19,
  },
  miniTileValueMuted: {
    color: T.slate400,
  },
  miniTileMeta: {
    marginTop: 3,
    fontSize: 11,
    lineHeight: 15,
    color: T.slate500,
  },
  // The waiver on a dependent's bill, kept legible inside the half-width tile.
  miniTileDiscount: {
    marginTop: 5,
    fontSize: 12,
    lineHeight: 16,
    fontWeight: "700",
    color: T.amber700,
  },
  miniTileChip: {
    alignSelf: "flex-start",
    marginTop: 7,
    borderRadius: 999,
    paddingHorizontal: 9,
    paddingVertical: 3,
  },
  miniTileChipText: {
    fontSize: 9,
    fontWeight: "800",
    letterSpacing: 0.3,
    textTransform: "uppercase",
  },
  miniTileFooter: {
    marginTop: 7,
    fontSize: 10,
    lineHeight: 14,
    color: T.slate400,
  },

  infoGrid: {
    flexDirection: "row",
    flexWrap: "wrap",
    gap: 10,
    marginBottom: 14,
  },
  infoItem: {
    width: "48%",
    borderRadius: 14,
    borderWidth: 1,
    borderColor: T.slate200,
    backgroundColor: T.slate50,
    padding: 12,
  },
  infoItemFull: {
    width: "100%",
    borderRadius: 14,
    borderWidth: 1,
    borderColor: T.slate200,
    backgroundColor: T.slate50,
    padding: 12,
  },
  infoLabel: {
    fontSize: 11,
    fontWeight: "700",
    color: T.slate500,
    textTransform: "uppercase",
    marginBottom: 4,
  },
  infoValue: {
    fontSize: 13,
    color: T.slate800,
    lineHeight: 18,
  },
  primaryButton: {
    borderRadius: 14,
    backgroundColor: T.green700,
    paddingVertical: 12,
    paddingHorizontal: 12,
    alignItems: "center",
    justifyContent: "center",
  },
  primaryButtonText: {
    fontSize: 13,
    fontWeight: "700",
    color: T.white,
  },
  actionRow: {
    flexDirection: "row",
    gap: 10,
    marginBottom: 10,
  },
  // Folds everything under the live status card, the same "Show more"
  // affordance the Records tab uses on its entry cards.
  detailButton: {
    flexDirection: "row",
    alignItems: "center",
    justifyContent: "center",
    gap: 5,
    paddingVertical: 9,
    marginBottom: 12,
    borderRadius: 999,
    backgroundColor: T.slate50,
    borderWidth: 1,
    borderColor: T.slate200,
  },
  detailButtonText: {
    fontSize: 11.5,
    fontWeight: "700",
    color: T.green700,
  },
  actionButton: {
    flex: 1,
  },
  secondaryButton: {
    borderRadius: 14,
    borderWidth: 1,
    borderColor: T.green700,
    backgroundColor: T.white,
    paddingVertical: 12,
    paddingHorizontal: 12,
    alignItems: "center",
    justifyContent: "center",
  },
  secondaryButtonText: {
    fontSize: 13,
    fontWeight: "700",
    color: T.green700,
  },
  ghostButton: {
    borderRadius: 14,
    borderWidth: 1,
    borderColor: T.slate300,
    backgroundColor: T.slate50,
    paddingVertical: 12,
    paddingHorizontal: 12,
    alignItems: "center",
    justifyContent: "center",
  },
  ghostButtonText: {
    fontSize: 13,
    fontWeight: "700",
    color: T.slate700,
  },
  recordsSection: {
    marginTop: 14,
  },
  tabRow: {
    flexDirection: "row",
    flexWrap: "wrap",
    gap: 8,
    marginBottom: 12,
  },
  tabButton: {
    borderRadius: 999,
    borderWidth: 1,
    borderColor: T.slate300,
    backgroundColor: T.white,
    paddingHorizontal: 12,
    paddingVertical: 9,
  },
  tabButtonActive: {
    borderColor: T.green700,
    backgroundColor: T.green700,
  },
  tabButtonText: {
    fontSize: 11,
    fontWeight: "700",
    color: T.slate700,
  },
  tabButtonTextActive: {
    color: T.white,
  },
  recordsCard: {
    borderRadius: 18,
    borderWidth: 1,
    borderColor: T.slate200,
    backgroundColor: T.slate50,
    overflow: "hidden",
  },
  recordsHeader: {
    paddingHorizontal: 14,
    paddingTop: 14,
    paddingBottom: 10,
    borderBottomWidth: 1,
    borderBottomColor: T.slate200,
  },
  recordsTitle: {
    fontSize: 15,
    fontWeight: "700",
    color: T.slate800,
    marginBottom: 2,
  },
  recordsSubtitle: {
    fontSize: 11,
    color: T.slate500,
  },
  recordsBody: {
    padding: 14,
  },
  emptyRecordsText: {
    fontSize: 12,
    lineHeight: 18,
    color: T.slate500,
  },

  loadMoreButton: {
    flexDirection: "row",
    alignItems: "center",
    justifyContent: "center",
    gap: 6,
    marginTop: 10,
    paddingVertical: 10,
    borderRadius: 999,
    borderWidth: 1,
    borderColor: T.slate200,
    backgroundColor: T.slate50,
  },
  loadMoreText: {
    fontSize: 11,
    fontWeight: "700",
    color: T.green700,
  },
  medicineRow: {
    marginTop: 8,
    padding: 10,
    borderRadius: 12,
    backgroundColor: T.slate50,
    borderWidth: 1,
    borderColor: T.slate200,
  },
  medicineName: {
    fontSize: 12,
    fontWeight: "700",
    color: T.slate800,
    marginBottom: 3,
  },
  medicineMeta: {
    fontSize: 11,
    lineHeight: 16,
    color: T.slate600,
  },
  medicineInstructions: {
    fontSize: 11,
    lineHeight: 16,
    color: T.slate500,
    marginTop: 3,
  },
});
