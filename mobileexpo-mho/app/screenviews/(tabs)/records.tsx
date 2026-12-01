import React, {
  useCallback,
  useEffect,
  useMemo,
  useRef,
  useState,
} from "react";
import type { ReactNode } from "react";
import {
  ActivityIndicator,
  Animated,
  Image,
  Pressable,
  StyleProp,
  StyleSheet,
  Text,
  View,
  ViewStyle,
} from "react-native";

import AppScreen, { LOGO_SOURCE } from "@/components/AppScreen";
import { Ionicons } from "@expo/vector-icons";
import { useFocusEffect, useRouter } from "expo-router";
import { API_BASE_URL } from "@/lib/api";
import { useI18n, type TranslationKey } from "@/lib/i18n";
import {
  DateRangeFilter,
  EMPTY_DATE_RANGE,
  inDateRange,
  isDateRangeActive,
  type DateRange,
} from "@/components/date-range-filter";
import { DocumentModal } from "@/components/document-modal";
import EmptyState from "@/components/empty-state";
import { RecordCard, recordCardStyles } from "@/components/record-card";
import type { RecordBadgeTone } from "@/components/record-card";
import {
  consultationSummaryDoc,
  prescriptionReceiptDoc,
  type PrintDoc,
} from "@/lib/print-docs";

// --- Diagnostic-record tab content (X-Ray / Ultrasound / Laboratory) ---
import XrayTab from "./xray";
import UltrasoundTab from "./ultrasound";
import LaboratoryTab from "./laboratory";

const T = {
  green500: "#06b6d4",
  green600: "#16A34A",
  green700: "#15803D",
  green100: "#dcfce7",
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
  red700: "#b91c1c",
};

// --- Top-level tabs: Visit History / Prescription / Lab Result ---
// (no popup - everything renders inline in the same card)
type TopTabKey = "visits" | "prescriptions" | "labresult";

const TOP_TABS: { key: TopTabKey; labelKey: TranslationKey }[] = [
  { key: "visits", labelKey: "records.tab.visits" },
  { key: "prescriptions", labelKey: "records.tab.prescriptions" },
  { key: "labresult", labelKey: "records.tab.labResult" },
];

// --- Nested sub-tabs shown ONLY inside the "Lab Result" tab ---
type LabSubTabKey = "xray" | "ultrasound" | "laboratory";

const LAB_SUB_TABS: { key: LabSubTabKey; labelKey: TranslationKey }[] = [
  { key: "xray", labelKey: "records.labTab.xray" },
  { key: "ultrasound", labelKey: "records.labTab.ultrasound" },
  { key: "laboratory", labelKey: "records.labTab.laboratory" },
];

/** The translator's signature, threaded into the module-scope mappers. */
type Translate = (key: TranslationKey) => string;

// Each list (and each lab sub-tab) opens on its ten newest records; "Load more"
// pulls the next ten.
const RECORD_PAGE_SIZE = 10;

type AnimatedCardProps = {
  children: ReactNode;
  delay?: number;
  style?: StyleProp<ViewStyle>;
};

type VisitHistoryItem = {
  id: string;
  dateKey: string;
  date: string;
  /** Owner of the visit, so a dependent's record can be badged as such. */
  patientId: number;
  patientName: string;
  doctor: string;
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
  dateKey: string;
  date: string;
  /** Owner of the prescription, so a dependent's record can be badged. */
  patientId: number;
  doctor: string;
  doctorInitials: string;
  /** Designation + licence line printed under the doctor's name. */
  doctorInfo: string;
  /** Signature image on the printed slip (auth-protected). */
  doctorSignatureUrl: string | null;
  /** Raw appointment status - see VisitHistoryItem.appointmentStatus. */
  appointmentStatus: string;
  patientName: string;
  summary: string;
  reason: string;
  prescriptionNotes: string;
  diagnosis: string;
  treatment: string;
  medicines: PrescriptionMedicineItem[];
};

function AnimatedCard({ children, delay = 0, style }: AnimatedCardProps) {
  const anim = useRef(new Animated.Value(0)).current;

  useEffect(() => {
    Animated.timing(anim, {
      toValue: 1,
      duration: 480,
      delay,
      useNativeDriver: true,
    }).start();
  }, [anim, delay]);

  return (
    <Animated.View
      style={[
        {
          opacity: anim,
          transform: [
            {
              translateY: anim.interpolate({
                inputRange: [0, 1],
                outputRange: [18, 0],
              }),
            },
          ],
        },
        style,
      ]}
    >
      {children}
    </Animated.View>
  );
}

function formatDateTime(value: any, t: Translate): string {
  if (!value) return t("records.dateUnavailable");
  const date = new Date(value);
  if (Number.isNaN(date.getTime())) return t("records.dateUnavailable");
  return `${date.toLocaleDateString()} · ${date.toLocaleTimeString([], { hour: "2-digit", minute: "2-digit" })}`;
}

function toDateKey(value: any): string {
  if (!value) return "";
  const date = new Date(value);
  if (Number.isNaN(date.getTime())) return "";
  const year = date.getFullYear();
  const month = String(date.getMonth() + 1).padStart(2, "0");
  const day = String(date.getDate()).padStart(2, "0");
  return `${year}-${month}-${day}`;
}

function formatDoctorName(raw: any, t: Translate): string {
  const first = raw?.firstname ? String(raw.firstname) : "";
  const last = raw?.lastname ? String(raw.lastname) : "";
  const full = `Dr. ${[first, last].filter(Boolean).join(" ")}`.trim();
  return full === "Dr." ? t("records.doctorFallback") : full;
}

function formatDoctorInitials(raw: any, t: Translate): string {
  if (!raw) return t("records.doctorFallback");
  const first = raw?.firstname ? String(raw.firstname) : "";
  const middle = raw?.middlename ? String(raw.middlename) : "";
  const last = raw?.lastname ? String(raw.lastname) : "";
  const firstInit = first ? first.charAt(0).toUpperCase() + "." : "";
  const middleInit = middle ? middle.charAt(0).toUpperCase() + "." : "";
  const parts = [firstInit, middleInit, last].filter(Boolean);
  return parts.length > 0
    ? `Dr. ${parts.join(" ")}`
    : t("records.doctorFallback");
}

function formatPatientName(raw: any, t: Translate): string {
  if (!raw) return t("records.patientFallback");
  const first = raw?.firstname ? String(raw.firstname) : "";
  const middle = raw?.middlename ? String(raw.middlename) : "";
  const last = raw?.lastname ? String(raw.lastname) : "";
  const parts = [first, middle, last].filter(Boolean);
  return parts.length > 0 ? parts.join(" ") : t("records.patientFallback");
}

function formatAppointmentType(value: any, t: Translate): string {
  const raw = typeof value === "string" ? value.trim().toLowerCase() : "";
  if (raw === "walk_in" || raw === "walk-in" || raw === "walk in")
    return t("records.type.walkIn");
  if (raw === "scheduled") return t("records.type.scheduled");
  return t("records.type.visit");
}

/**
 * Appointment status → badge label + tone, mirroring the appointments tab so a
 * visit reads the same colour wherever it appears. Returns null for a blank
 * status, which leaves the card unbadged.
 */
function visitStatusBadge(
  statusRaw: string,
): { labelKey: TranslationKey; tone: RecordBadgeTone } | null {
  switch (statusRaw) {
    case "confirmed":
      return { labelKey: "appointments.status.confirmed", tone: "info" };
    case "pending":
      return { labelKey: "appointments.status.pending", tone: "warning" };
    case "awaiting_payment":
      return {
        labelKey: "appointments.status.awaitingPayment",
        tone: "warning",
      };
    case "in_progress":
      return { labelKey: "appointments.status.inProgress", tone: "info" };
    case "completed":
      return { labelKey: "appointments.status.completed", tone: "success" };
    case "cancelled":
      return { labelKey: "appointments.status.cancelled", tone: "danger" };
    case "no_show":
      return { labelKey: "appointments.status.noShow", tone: "danger" };
    default:
      return statusRaw
        ? { labelKey: "appointments.status.unknown", tone: "muted" }
        : null;
  }
}

function normalizeText(value: any): string {
  return typeof value === "string" ? value.trim() : "";
}

// One API page's worth of metadata, so "Load more" knows where it is.
function pageMeta(payload: any, fallbackPage: number) {
  const current =
    typeof payload?.current_page === "number"
      ? payload.current_page
      : fallbackPage;
  const last =
    typeof payload?.last_page === "number" ? payload.last_page : current;
  return { current, hasMore: current < last };
}

/** Visit rows (transaction records) → the Visit History cards. */
function mapVisitRows(rows: any[], t: Translate): VisitHistoryItem[] {
  return rows
    .map((row: any) => {
      const doctorRaw =
        row?.appointment?.doctor || row?.prescriptions?.[0]?.doctor || null;
      const doctor = doctorRaw
        ? formatDoctorName(doctorRaw, t)
        : t("records.doctorFallback");
      const doctorInitials = doctorRaw
        ? formatDoctorInitials(doctorRaw, t)
        : t("records.doctorFallback");
      const patientRaw = row?.appointment?.patient || null;
      const patientName = patientRaw
        ? formatPatientName(patientRaw, t)
        : t("records.patientFallback");
      const prescriptionMedicines: PrescriptionMedicineItem[] = (
        Array.isArray(row?.prescriptions) ? row.prescriptions : []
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
            ) || t("records.medicineFallback"),
          dosage: normalizeText(item?.dosage),
          frequency: normalizeText(item?.frequency),
          duration: normalizeText(item?.duration),
          instructions: normalizeText(item?.instructions),
        }));

      return {
        id: String(row?.transaction_id ?? ""),
        dateKey: toDateKey(
          row?.visit_datetime ??
            row?.transaction_datetime ??
            row?.appointment?.appointment_datetime,
        ),
        date: formatDateTime(
          row?.visit_datetime ??
            row?.transaction_datetime ??
            row?.appointment?.appointment_datetime,
          t,
        ),
        patientId: Number(
          row?.appointment?.patient_id ?? patientRaw?.user_id ?? 0,
        ),
        patientName,
        doctor,
        doctorInitials,
        appointmentStatus: normalizeText(
          row?.appointment?.status,
        ).toLowerCase(),
        reason:
          normalizeText(row?.appointment?.reason_for_visit) ||
          t("records.clinicVisit"),
        diagnosis: normalizeText(row?.diagnosis) || t("records.noDiagnosis"),
        treatment:
          normalizeText(row?.treatment_notes) || t("records.noTreatment"),
        paymentStatus:
          normalizeText(row?.payment_status) || t("records.paymentUnknown"),
        appointmentType: formatAppointmentType(
          row?.appointment?.appointment_type,
          t,
        ),
        prescriptionMedicines,
      };
    })
    .filter((item: VisitHistoryItem) => item.id.length > 0);
}

/** Prescription rows → the Prescription cards. */
function mapPrescriptionRows(
  rows: any[],
  t: Translate,
): PrescriptionHistoryItem[] {
  return rows
    .map((row: any) => {
      const doctorRaw = row?.doctor || null;
      const doctor = doctorRaw
        ? formatDoctorName(doctorRaw, t)
        : t("records.doctorFallback");
      const doctorInitials = doctorRaw
        ? formatDoctorInitials(doctorRaw, t)
        : t("records.doctorFallback");
      const patientRaw = row?.transaction?.appointment?.patient || null;
      const patientName = patientRaw
        ? formatPatientName(patientRaw, t)
        : t("records.patientFallback");
      // The printed slip repeats the doctor's designation and licence beside
      // the signature, exactly like the web prescription view.
      const doctorInfo = [
        normalizeText(doctorRaw?.designation),
        normalizeText(doctorRaw?.prc_license)
          ? `Lic: ${normalizeText(doctorRaw?.prc_license)}`
          : "",
      ]
        .filter(Boolean)
        .join(" • ");
      const medicines: PrescriptionMedicineItem[] = (
        Array.isArray(row?.items) ? row.items : []
      ).map((item: any) => ({
        id: String(
          item?.item_id ??
            `${row?.prescription_id ?? "rx"}-${item?.medicine_id ?? Math.random()}`,
        ),
        name:
          normalizeText(
            item?.medicine_name ||
              item?.medicine?.generic_name ||
              item?.medicine?.brand_name,
          ) || t("records.medicineFallback"),
        dosage: normalizeText(item?.dosage),
        frequency: normalizeText(item?.frequency),
        duration: normalizeText(item?.duration),
        instructions: normalizeText(item?.instructions),
      }));

      return {
        id: String(row?.prescription_id ?? ""),
        dateKey: toDateKey(
          row?.prescribed_datetime ??
            row?.transaction?.visit_datetime ??
            row?.transaction?.transaction_datetime,
        ),
        date: formatDateTime(
          row?.prescribed_datetime ??
            row?.transaction?.visit_datetime ??
            row?.transaction?.transaction_datetime,
          t,
        ),
        doctor,
        doctorInitials,
        doctorInfo,
        doctorSignatureUrl:
          typeof doctorRaw?.signature_url === "string" &&
          doctorRaw.signature_url.trim() !== ""
            ? doctorRaw.signature_url
            : null,
        patientId: Number(
          row?.transaction?.appointment?.patient_id ?? patientRaw?.user_id ?? 0,
        ),
        patientName,
        appointmentStatus: normalizeText(
          row?.transaction?.appointment?.status,
        ).toLowerCase(),
        summary: medicines[0]?.name ?? t("records.tab.prescriptions"),
        reason:
          normalizeText(row?.transaction?.appointment?.reason_for_visit) ||
          t("records.clinicVisit"),
        prescriptionNotes:
          normalizeText(row?.notes) || t("records.noPrescriptionNotes"),
        diagnosis:
          normalizeText(row?.transaction?.diagnosis) ||
          t("records.noDiagnosis"),
        treatment:
          normalizeText(row?.transaction?.treatment_notes) ||
          t("records.noTreatment"),
        medicines,
      };
    })
    .filter((item: PrescriptionHistoryItem) => item.id.length > 0);
}

// Wrapper component to catch errors from diagnostic child tabs.
// Declared at module scope on purpose: a component defined inside the screen
// would be a brand-new type on every render, which makes React unmount and
// re-fetch the lab sub-tabs each time any state on this screen changes.
function DiagnosticTabWrapper({
  children,
  onError,
}: {
  children: ReactNode;
  onError: (message: string) => void;
}) {
  const { t } = useI18n();

  try {
    return <>{children}</>;
  } catch {
    onError(t("records.err.diagnostic"));
    return (
      <View style={styles.errorContainer}>
        <Text style={styles.errorText}>
          {t("records.err.diagnosticInline")}
        </Text>
      </View>
    );
  }
}

export default function PatientRecordsScreen() {
  const router = useRouter();
  const { t } = useI18n();

  const [visits, setVisits] = useState<VisitHistoryItem[]>([]);
  const [prescriptions, setPrescriptions] = useState<PrescriptionHistoryItem[]>(
    [],
  );
  const [expandedKey, setExpandedKey] = useState<string | null>(null);
  // Empty by default, so every tab opens showing all of its records.
  const [dateRange, setDateRange] = useState<DateRange>(EMPTY_DATE_RANGE);
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState("");
  const currentUserId = Number((globalThis as any)?.currentUser?.user_id ?? 0);

  // Top-level tab: Visit History / Prescription / Lab Result.
  const [activeTopTab, setActiveTopTab] = useState<TopTabKey>("visits");

  // Sub-tab used only while activeTopTab === "labresult".
  const [activeLabTab, setActiveLabTab] = useState<LabSubTabKey>("xray");

  const [childError, setChildError] = useState<string | null>(null);
  // The printable document currently open in the preview sheet, if any.
  const [doc, setDoc] = useState<PrintDoc | null>(null);
  const [loadingMore, setLoadingMore] = useState(false);
  const [visitsPage, setVisitsPage] = useState(1);
  const [visitsHasMore, setVisitsHasMore] = useState(false);
  const [prescriptionsPage, setPrescriptionsPage] = useState(1);
  const [prescriptionsHasMore, setPrescriptionsHasMore] = useState(false);

  // Page one of both lists. Each tab keeps its own paging state so "Load more"
  // only walks the list that is on screen.
  const loadRecords = useCallback(async () => {
    setLoading(true);
    setError("");

    try {
      const token = (globalThis as any)?.apiToken as string | undefined;
      if (!token) {
        setError(t("common.loginAgain"));
        return;
      }

      const [visitsRes, prescriptionsRes] = await Promise.all([
        fetch(`${API_BASE_URL}/visits?per_page=${RECORD_PAGE_SIZE}&page=1`, {
          headers: {
            Accept: "application/json",
            Authorization: `Bearer ${token}`,
          },
        }),
        fetch(
          `${API_BASE_URL}/prescriptions?per_page=${RECORD_PAGE_SIZE}&page=1`,
          {
            headers: {
              Accept: "application/json",
              Authorization: `Bearer ${token}`,
            },
          },
        ),
      ]);

      const [visitsData, prescriptionsData] = await Promise.all([
        visitsRes.json().catch(() => ({})),
        prescriptionsRes.json().catch(() => ({})),
      ]);

      if (!visitsRes.ok || !prescriptionsRes.ok) {
        const anyMessage = visitsData?.message || prescriptionsData?.message;
        setError(
          typeof anyMessage === "string" && anyMessage.length > 0
            ? anyMessage
            : t("records.err.loadHistory"),
        );
        return;
      }

      const visitRows = Array.isArray(visitsData?.data) ? visitsData.data : [];
      const prescriptionRows = Array.isArray(prescriptionsData?.data)
        ? prescriptionsData.data
        : [];

      setVisits(mapVisitRows(visitRows, t));
      setPrescriptions(mapPrescriptionRows(prescriptionRows, t));

      const visitsMeta = pageMeta(visitsData, 1);
      setVisitsPage(visitsMeta.current);
      setVisitsHasMore(visitsMeta.hasMore);

      const prescriptionsMeta = pageMeta(prescriptionsData, 1);
      setPrescriptionsPage(prescriptionsMeta.current);
      setPrescriptionsHasMore(prescriptionsMeta.hasMore);

      setExpandedKey(null);
      setError("");
    } catch {
      setError(t("common.networkError"));
    } finally {
      setLoading(false);
    }
  }, [t]);

  // Re-read on every focus, so a visit or a prescription added elsewhere shows
  // up without a manual reload.
  useFocusEffect(
    useCallback(() => {
      void loadRecords();
    }, [loadRecords]),
  );

  const filteredVisits = useMemo(
    () => visits.filter((item) => inDateRange(item.dateKey, dateRange)),
    [dateRange, visits],
  );
  const filteredPrescriptions = useMemo(
    () => prescriptions.filter((item) => inDateRange(item.dateKey, dateRange)),
    [dateRange, prescriptions],
  );

  const isRecordsTab =
    activeTopTab === "visits" || activeTopTab === "prescriptions";
  const effectiveRecordsTab: "visits" | "prescriptions" =
    activeTopTab === "prescriptions" ? "prescriptions" : "visits";

  const activeItemsCount = useMemo(() => {
    if (effectiveRecordsTab === "visits") return filteredVisits.length;
    return filteredPrescriptions.length;
  }, [
    effectiveRecordsTab,
    filteredPrescriptions.length,
    filteredVisits.length,
  ]);

  const countKey: TranslationKey =
    effectiveRecordsTab === "visits"
      ? activeItemsCount === 1
        ? "records.count.visitOne"
        : "records.count.visitMany"
      : activeItemsCount === 1
        ? "records.count.prescriptionOne"
        : "records.count.prescriptionMany";

  function toggleDetails(key: string) {
    setExpandedKey((current) => (current === key ? null : key));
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

  function handleTopTabPress(tab: TopTabKey) {
    setChildError(null);
    setExpandedKey(null);
    setDateRange(EMPTY_DATE_RANGE);
    setActiveTopTab(tab);
  }

  function handleLabTabPress(tab: LabSubTabKey) {
    setChildError(null);
    setDateRange(EMPTY_DATE_RANGE);
    setActiveLabTab(tab);
  }

  // Pulls the next page of whichever records tab is on screen - the other list
  // keeps what it already has.
  async function loadMoreRecords() {
    if (loadingMore) return;

    const isVisits = effectiveRecordsTab === "visits";
    if (!(isVisits ? visitsHasMore : prescriptionsHasMore)) return;

    const token = (globalThis as any)?.apiToken as string | undefined;
    if (!token) {
      setError(t("common.loginAgain"));
      return;
    }

    const nextPage = (isVisits ? visitsPage : prescriptionsPage) + 1;
    setLoadingMore(true);
    try {
      const response = await fetch(
        `${
          isVisits
            ? `${API_BASE_URL}/visits?per_page=${RECORD_PAGE_SIZE}`
            : `${API_BASE_URL}/prescriptions?per_page=${RECORD_PAGE_SIZE}`
        }&page=${nextPage}`,
        {
          headers: {
            Accept: "application/json",
            Authorization: `Bearer ${token}`,
          },
        },
      );

      const data = await response.json().catch(() => ({}));
      if (!response.ok) {
        setError(
          typeof data?.message === "string" && data.message.length > 0
            ? data.message
            : t("records.err.loadMore"),
        );
        return;
      }

      const rows = Array.isArray(data?.data) ? data.data : [];
      const meta = pageMeta(data, nextPage);

      if (isVisits) {
        const mapped = mapVisitRows(rows, t);
        setVisits((current) => {
          const seen = new Set(current.map((item) => item.id));
          return [...current, ...mapped.filter((item) => !seen.has(item.id))];
        });
        setVisitsPage(meta.current);
        setVisitsHasMore(meta.hasMore);
      } else {
        const mapped = mapPrescriptionRows(rows, t);
        setPrescriptions((current) => {
          const seen = new Set(current.map((item) => item.id));
          return [...current, ...mapped.filter((item) => !seen.has(item.id))];
        });
        setPrescriptionsPage(meta.current);
        setPrescriptionsHasMore(meta.hasMore);
      }
      setError("");
    } catch {
      setError(t("common.networkError"));
    } finally {
      setLoadingMore(false);
    }
  }

  function renderVisits() {
    if (filteredVisits.length === 0) {
      return (
        <EmptyState
          icon="calendar-outline"
          title={t("records.empty.visitTitle")}
          text={
            isDateRangeActive(dateRange)
              ? t("records.empty.visitHistoryRange")
              : t("records.empty.visitHistory")
          }
        />
      );
    }

    return filteredVisits.map((item) => {
      const expanded = expandedKey === `visit-${item.id}`;
      const statusBadge = visitStatusBadge(item.appointmentStatus);
      const showDependentBadge =
        currentUserId > 0 &&
        item.patientId > 0 &&
        item.patientId !== currentUserId;
      return (
        <RecordCard
          key={item.id}
          badges={[
            ...(statusBadge
              ? [{ label: t(statusBadge.labelKey), tone: statusBadge.tone }]
              : []),
            ...(showDependentBadge
              ? [{ label: t("records.badge.dependent") }]
              : []),
          ]}
          title={item.patientName}
          subtitle={`${item.doctorInitials} · ${item.date}`}
          metaLines={[
            `${item.appointmentType} · ${t("records.label.payment")} ${item.paymentStatus}`,
          ]}
          expanded={expanded}
          onToggle={() => toggleDetails(`visit-${item.id}`)}
          actions={
            // A visit that has not been closed out yet is not printable.
            item.appointmentStatus === "completed"
              ? [
                  {
                    label: t("records.action.summary"),
                    icon: "document-text-outline",
                    onPress: () => openVisitSummary(item),
                  },
                ]
              : []
          }
        >
          <View style={recordCardStyles.grid}>
            <View style={recordCardStyles.gridCol}>
              <Text style={recordCardStyles.label}>
                {t("records.label.diagnosis")}
              </Text>
              <Text style={recordCardStyles.value}>{item.diagnosis}</Text>
            </View>
            <View style={recordCardStyles.gridCol}>
              <Text style={recordCardStyles.label}>
                {t("records.label.treatmentNotes")}
              </Text>
              <Text style={recordCardStyles.value}>{item.treatment}</Text>
            </View>
          </View>
          <Text style={recordCardStyles.label}>
            {t("records.label.prescriptionItems")}
          </Text>
          {item.prescriptionMedicines.length > 0 ? (
            item.prescriptionMedicines.map((medicine) => (
              <View key={medicine.id} style={styles.medicineRow}>
                <Text style={styles.medicineName}>{medicine.name}</Text>
                <Text style={styles.medicineMeta}>
                  {[
                    t("records.label.dosage") + ": " + medicine.dosage,
                    t("records.label.freqShort") + ": " + medicine.frequency,
                    t("records.label.duration") + ": " + medicine.duration,
                  ]
                    .filter(
                      (part) => !part.endsWith(": ") && !part.endsWith(": -"),
                    )
                    .join(" · ") || t("records.empty.noDosage")}
                </Text>
                {medicine.instructions ? (
                  <Text style={styles.medicineInstructions}>
                    {medicine.instructions}
                  </Text>
                ) : null}
              </View>
            ))
          ) : (
            <Text style={recordCardStyles.value}>
              {t("records.empty.noPrescriptionItems")}
            </Text>
          )}
        </RecordCard>
      );
    });
  }

  function renderPrescriptions() {
    if (filteredPrescriptions.length === 0) {
      return (
        <EmptyState
          icon="medkit-outline"
          title={t("records.empty.prescriptionTitle")}
          text={
            isDateRangeActive(dateRange)
              ? t("records.empty.prescriptionHistoryRange")
              : t("records.empty.prescriptionHistory")
          }
        />
      );
    }

    return filteredPrescriptions.map((item) => {
      const expanded = expandedKey === `prescription-${item.id}`;
      return (
        <RecordCard
          key={item.id}
          badges={
            currentUserId > 0 &&
            item.patientId > 0 &&
            item.patientId !== currentUserId
              ? [{ label: t("records.badge.dependent") }]
              : []
          }
          title={item.doctorInitials}
          subtitle={`${item.patientName} · ${item.date}`}
          metaLines={[item.reason]}
          expanded={expanded}
          onToggle={() => toggleDetails(`prescription-${item.id}`)}
          actions={
            // A prescription from a still-open visit cannot be printed.
            item.appointmentStatus === "completed"
              ? [
                  {
                    label: t("records.action.printReceipt"),
                    icon: "print-outline",
                    onPress: () => openPrescriptionReceipt(item),
                  },
                ]
              : []
          }
        >
          <Text style={recordCardStyles.label}>
            {t("records.label.medicines")}
          </Text>
          {item.medicines.length > 0 ? (
            <View style={styles.rxTableHeader}>
              <Text style={[styles.rxTableHeaderText, { flex: 2.5 }]}>
                {t("records.label.medicine")}
              </Text>
              <Text style={[styles.rxTableHeaderText, { flex: 1.5 }]}>
                {t("records.label.dosage")}
              </Text>
              <Text style={[styles.rxTableHeaderText, { flex: 1.5 }]}>
                {t("records.label.frequency")}
              </Text>
              <Text style={[styles.rxTableHeaderText, { flex: 1 }]}>
                {t("records.label.duration")}
              </Text>
              <Text style={[styles.rxTableHeaderText, { flex: 2 }]}>
                {t("records.label.instructions")}
              </Text>
            </View>
          ) : null}
          {item.medicines.length > 0 ? (
            item.medicines.map((medicine) => (
              <View key={medicine.id} style={styles.rxTableRow}>
                <Text
                  style={[styles.medicineName, { flex: 2.5 }]}
                  numberOfLines={2}
                >
                  {medicine.name}
                </Text>
                <Text style={[styles.medicineMeta, { flex: 1.5 }]}>
                  {medicine.dosage || "-"}
                </Text>
                <Text style={[styles.medicineMeta, { flex: 1.5 }]}>
                  {medicine.frequency || "-"}
                </Text>
                <Text style={[styles.medicineMeta, { flex: 1 }]}>
                  {medicine.duration || "-"}
                </Text>
                <Text
                  style={[styles.medicineInstructions, { flex: 2 }]}
                  numberOfLines={2}
                >
                  {medicine.instructions || "-"}
                </Text>
              </View>
            ))
          ) : (
            <Text style={recordCardStyles.value}>
              {t("records.empty.noMedicines")}
            </Text>
          )}
        </RecordCard>
      );
    });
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

      {/* Patient Portal eyebrow (dot + label) + Records title + subtitle */}
      <View style={{ flex: 1 }}>
        <View style={styles.eyebrowRow}>
          <View style={styles.eyebrowDot} />
          <Text style={styles.eyebrowText}>{t("records.eyebrow")}</Text>
        </View>
        <Text style={styles.headerTitle}>{t("records.title")}</Text>
        <Text style={styles.headerGreeting}>{t("records.subtitle")}</Text>
      </View>

      <Pressable
        onPress={() => router.back()}
        style={({ pressed }) => [
          styles.backButton,
          pressed && { opacity: 0.85 },
        ]}
      >
        <Ionicons name="arrow-back" size={15} color={T.white} />
        <Text style={styles.backButtonText}>{t("common.back")}</Text>
      </Pressable>
    </View>
  );

  return (
    // AppScreen owns the safe area, the green header and the scrolling sheet.
    // The records card is designed edge to edge, so it opts out of the
    // shell's horizontal gutter.
    <AppScreen header={headerContent} contentStyle={styles.scrollContent}>
      {error ? (
        <View style={[styles.messageBadge, styles.messageBadgeError]}>
          <Ionicons name="alert-circle" size={14} color={T.red700} />
          <Text style={[styles.messageBadgeText, { color: T.red700 }]}>
            {error}
          </Text>
        </View>
      ) : null}
      {childError ? (
        <View style={[styles.messageBadge, styles.messageBadgeError]}>
          <Ionicons name="alert-circle" size={14} color={T.red700} />
          <Text style={[styles.messageBadgeText, { color: T.red700 }]}>
            {childError}
          </Text>
        </View>
      ) : null}

      {/* --- Visit History / Prescription / Lab Result. No popup -
               Lab Result holds nested X-Ray / Ultrasound / Laboratory tabs. --- */}
      <AnimatedCard delay={40} style={styles.sectionCard}>
        <View style={styles.topTabRow}>
          {TOP_TABS.map((tab) => (
            <Pressable
              key={tab.key}
              onPress={() => handleTopTabPress(tab.key)}
              style={({ pressed }) => [
                styles.topTabItem,
                pressed && { opacity: 0.85 },
              ]}
            >
              <Text
                style={[
                  styles.topTabText,
                  activeTopTab === tab.key && styles.topTabTextActive,
                ]}
              >
                {t(tab.labelKey)}
              </Text>
              {activeTopTab === tab.key ? (
                <View style={styles.topTabUnderline} />
              ) : null}
            </Pressable>
          ))}
        </View>

        <View style={styles.sectionBody}>
          {/* Shared by the record lists and the Lab Result sub-tabs. */}
          <DateRangeFilter range={dateRange} onChange={setDateRange} />

          {isRecordsTab ? (
            <>
              <View style={styles.sectionHeaderPlain}>
                <Text style={styles.sectionSubtitle}>
                  {loading
                    ? t("records.loadingHistory")
                    : t(countKey, { count: activeItemsCount })}
                </Text>
                {loading ? (
                  <ActivityIndicator size="small" color={T.green700} />
                ) : null}
              </View>

              {effectiveRecordsTab === "visits"
                ? renderVisits()
                : renderPrescriptions()}

              {/* Only the tab on screen pages; the other list is left as
                      it is until the patient switches to it. */}
              {(
                effectiveRecordsTab === "visits"
                  ? visitsHasMore
                  : prescriptionsHasMore
              ) ? (
                <Pressable
                  onPress={loadMoreRecords}
                  disabled={loadingMore}
                  style={({ pressed }) => [
                    styles.loadMoreButton,
                    pressed && { opacity: 0.85 },
                  ]}
                >
                  {loadingMore ? (
                    <ActivityIndicator size="small" color={T.green700} />
                  ) : (
                    <>
                      <Ionicons
                        name="chevron-down"
                        size={14}
                        color={T.green700}
                      />
                      <Text style={styles.loadMoreText}>
                        {t("records.loadMore", {
                          count: RECORD_PAGE_SIZE,
                        })}
                      </Text>
                    </>
                  )}
                </Pressable>
              ) : null}
            </>
          ) : (
            <>
              {/* Nested sub-tabs: only visible inside Lab Result */}
              <View style={styles.labSubTabRow}>
                {LAB_SUB_TABS.map((tab) => {
                  const active = activeLabTab === tab.key;
                  return (
                    <Pressable
                      key={tab.key}
                      onPress={() => handleLabTabPress(tab.key)}
                      style={({ pressed }) => [
                        styles.labSubTabItem,
                        active && styles.labSubTabItemActive,
                        pressed && { opacity: 0.85 },
                      ]}
                    >
                      <Text
                        style={[
                          styles.labSubTabText,
                          active && styles.labSubTabTextActive,
                        ]}
                      >
                        {t(tab.labelKey)}
                      </Text>
                    </Pressable>
                  );
                })}
              </View>

              <DiagnosticTabWrapper onError={setChildError}>
                {activeLabTab === "xray" ? (
                  <XrayTab dateRange={dateRange} />
                ) : null}
                {activeLabTab === "ultrasound" ? (
                  <UltrasoundTab dateRange={dateRange} />
                ) : null}
                {activeLabTab === "laboratory" ? (
                  <LaboratoryTab dateRange={dateRange} />
                ) : null}
              </DiagnosticTabWrapper>
            </>
          )}
        </View>
      </AnimatedCard>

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
  // The records card tucks under the header and runs edge to edge, so the
  // shell's default gutter is dropped here.
  scrollContent: {
    paddingHorizontal: 0,
    paddingTop: 0,
    paddingBottom: 84,
  },
  headerWatermark: {
    position: "absolute",
    top: -110,
    right: -110,
    width: 260,
    height: 260,
    opacity: 0.14,
  },
  headerWatermarkImage: { width: "100%", height: "100%" },
  headerRow: {
    flexDirection: "row",
    alignItems: "flex-start",
    justifyContent: "space-between",
    gap: 12,
    zIndex: 1,
  },
  // --- Patient Portal eyebrow (dot + label) ---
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
    backgroundColor: "rgba(255,255,255,0.7)",
  },
  eyebrowText: {
    fontSize: 9,
    fontWeight: "700",
    letterSpacing: 0.9,
    textTransform: "uppercase",
    color: "rgba(255,255,255,0.8)",
  },
  headerTitle: {
    fontSize: 28,
    fontWeight: "800",
    fontFamily: "serif",
    color: T.white,
    letterSpacing: 0.2,
    lineHeight: 32,
  },
  headerGreeting: {
    fontSize: 11,
    color: "rgba(255,255,255,0.75)",
    marginTop: 1,
    marginBottom: -1,
    fontWeight: "400",
  },
  backButton: {
    flexDirection: "row",
    alignItems: "center",
    gap: 4,
    paddingHorizontal: 11,
    paddingVertical: 7,
    borderRadius: 999,
    backgroundColor: "rgba(255,255,255,0.12)",
    borderWidth: 1,
    borderColor: "rgba(255,255,255,0.5)",
    marginTop: 4,
    flexShrink: 0,
  },
  backButtonText: {
    fontSize: 12,
    fontWeight: "700",
    color: T.white,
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
    // The tab-header card below carries marginTop: -24 to tuck under the green
    // header, which used to pull it up over this badge and clip its bottom.
    // Keep enough room that the card lands clear of the message.
    marginBottom: 28,
  },
  messageBadgeError: {
    backgroundColor: "rgba(239,68,68,0.10)",
    borderColor: "rgba(185,28,28,0.28)",
  },
  messageBadgeText: {
    flex: 1,
    fontSize: 12,
    fontWeight: "600",
    lineHeight: 17,
  },
  sectionCard: {
    backgroundColor: T.white,
    borderTopLeftRadius: 24,
    borderTopRightRadius: 24,
    borderBottomLeftRadius: 0,
    borderBottomRightRadius: 0,
    borderWidth: 0,
    marginHorizontal: 0,
    marginTop: -24,
    overflow: "hidden",
  },
  sectionHeaderPlain: {
    flexDirection: "row",
    alignItems: "center",
    justifyContent: "space-between",
    gap: 12,
    marginBottom: 10,
  },
  sectionSubtitle: {
    fontSize: 11,
    color: T.slate500,
  },
  // --- Fixed: was T.white on white (invisible against filterToolbar card);
  // now a light gray panel so the white cards inside it stand out ---
  sectionBody: {
    padding: 14,
    backgroundColor: T.slate100,
  },
  emptyText: {
    fontSize: 12,
    color: T.slate500,
    lineHeight: 18,
  },
  loadMoreButton: {
    alignSelf: "center",
    flexDirection: "row",
    alignItems: "center",
    justifyContent: "center",
    gap: 6,
    marginTop: 2,
    marginBottom: 4,
    borderRadius: 999,
    borderWidth: 1,
    borderColor: T.slate200,
    backgroundColor: T.slate50,
    paddingHorizontal: 18,
    paddingVertical: 10,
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
  rxTableHeader: {
    flexDirection: "row",
    gap: 4,
    paddingVertical: 6,
    paddingHorizontal: 8,
    backgroundColor: T.green100,
    borderRadius: 8,
    marginTop: 8,
    marginBottom: 4,
  },
  rxTableHeaderText: {
    fontSize: 9,
    fontWeight: "700",
    color: T.green700,
    textTransform: "uppercase",
    letterSpacing: 0.2,
  },
  rxTableRow: {
    flexDirection: "row",
    gap: 4,
    paddingVertical: 8,
    paddingHorizontal: 8,
    borderBottomWidth: 1,
    borderBottomColor: T.slate100,
    alignItems: "flex-start",
  },
  // --- Top-level tab row: Visit History / Prescription / Lab Result ---
  topTabRow: {
    flexDirection: "row",
    alignItems: "stretch",
    width: "100%",
    backgroundColor: T.white,
    borderTopLeftRadius: 24,
    borderTopRightRadius: 24,
    overflow: "hidden",
    paddingHorizontal: 0,
    paddingTop: 0,
    marginTop: 25,
    position: "relative",
    zIndex: 1,
  },
  topTabItem: {
    flex: 1,
    alignItems: "center",
    justifyContent: "center",
    paddingTop: 10,
    paddingBottom: 10,
    backgroundColor: "transparent",
  },
  topTabText: {
    fontSize: 13,
    fontWeight: "600",
    color: T.slate500,
    paddingHorizontal: 4,
  },
  topTabTextActive: {
    color: T.green700,
    fontWeight: "700",
  },
  topTabUnderline: {
    marginTop: 4,
    height: 2.5,
    width: "50%",
    backgroundColor: T.green700,
    borderRadius: 25,
    alignSelf: "center",
  },
  // --- Nested sub-tabs, only shown inside "Lab Result" ---
  labSubTabRow: {
    flexDirection: "row",
    backgroundColor: T.white,
    borderWidth: 1,
    borderColor: T.slate200,
    borderRadius: 12,
    padding: 4,
    marginBottom: 14,
    gap: 4,
  },
  labSubTabItem: {
    flex: 1,
    paddingVertical: 9,
    borderRadius: 9,
    alignItems: "center",
    justifyContent: "center",
  },
  labSubTabItemActive: {
    backgroundColor: T.green100,
    shadowColor: "#000",
    shadowOffset: { width: 0, height: 1 },
    shadowOpacity: 0.08,
    shadowRadius: 3,
    elevation: 1,
  },
  labSubTabText: {
    fontSize: 11,
    fontWeight: "600",
    color: T.slate500,
  },
  labSubTabTextActive: {
    color: T.green700,
    fontWeight: "700",
  },
  errorContainer: {
    padding: 20,
    alignItems: "center",
    justifyContent: "center",
  },
  errorText: {
    fontSize: 14,
    color: T.slate600,
    textAlign: "center",
  },
});
