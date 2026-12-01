import { Ionicons } from "@expo/vector-icons";
import { useRouter } from "expo-router";
import { useIsFocused } from "expo-router/react-navigation";
import type { ReactNode } from "react";
import React, { useCallback, useEffect, useRef, useState } from "react";
import type { StyleProp, ViewStyle } from "react-native";
import {
  Animated,
  Image,
  Modal,
  Pressable,
  RefreshControl,
  ScrollView,
  StyleSheet,
  Text,
  View,
} from "react-native";

import AppScreen, { ABSOLUTE_FILL, LOGO_SOURCE } from "@/components/AppScreen";
import { API_BASE_URL } from "@/lib/api";
import { useI18n, type TranslationKey } from "@/lib/i18n";
import { translateAutoText } from "@/lib/i18n/auto-text";
import { cacheBustedUri, subscribeProfileImage } from "@/lib/profile-image";
import { useSpokenQueueAnnouncements } from "@/lib/queue-announcement";
import { queueRemarkLabel } from "@/lib/queue-remarks";
import { subscribeRealtime } from "@/lib/realtime";
import {
  fetchNotificationUnreadCount,
  fetchPatientNotifications,
  formatNotificationTimestamp,
  markAllPatientNotificationsAsRead,
  notificationScreenRoute,
  type PatientNotification as DashboardNotification,
} from "../../../lib/notifications";

// ─── Design Tokens (unchanged palette) ───────────────────────────────────────
const T = {
  green500: "#06b6d4",
  green600: "#16A34A",
  green700: "#15803D",
  green400: "#22d3ee",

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
  green100: "rgba(34,197,94,0.12)",

  red100: "rgba(239,68,68,0.12)",
  red700: "#b91c1c",
  amber100: "rgba(245,158,11,0.12)",
  amber700: "#b45309",
};

// Small named tints built only from the existing palette above, reused
// across stat cards / action tiles / the status card so different kinds of
// content read as visually distinct without introducing new colors.
type Tint = { bg: string; color: string };
const TINTS: Record<"cyan" | "green" | "amber" | "slate" | "red", Tint> = {
  cyan: { bg: "rgba(6,182,212,0.1)", color: T.green500 },
  green: { bg: T.green100, color: T.green700 },
  amber: { bg: T.amber100, color: T.amber700 },
  slate: { bg: T.slate100, color: T.slate600 },
  red: { bg: T.red100, color: T.red700 },
};

/** The translator handed to module-scope label helpers, so they can stay pure. */
type Translate = (
  key: TranslationKey,
  params?: Record<string, string | number>,
) => string;

function formatDashboardDate(value: any, unavailable: string): string {
  const date = new Date(value);
  if (Number.isNaN(date.getTime())) return unavailable;
  return date.toLocaleDateString([], {
    month: "short",
    day: "numeric",
    year: "numeric",
  });
}

function formatDashboardTime(value: any, unavailable: string): string {
  const date = new Date(value);
  if (Number.isNaN(date.getTime())) return unavailable;
  return date
    .toLocaleTimeString([], {
      hour: "numeric",
      minute: "2-digit",
    })
    .replace(":00 ", "")
    .replace(" ", "");
}

function formatCurrency(value: number): string {
  if (Number.isNaN(value)) return "P 0.00";
  return `P ${value.toFixed(2)}`;
}

function toNumber(value: any): number {
  const parsed = typeof value === "number" ? value : parseFloat(value);
  return Number.isFinite(parsed) ? parsed : 0;
}

/** The payable fee once the discount recorded on the bill is taken off. */
function netAmountOf(amount: number, discountAmount: number): number {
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
  const raw = typeof value === "string" ? value.trim().toLowerCase() : "";
  return raw === "" || raw === "none" ? "" : raw;
}

/**
 * The discount in words for a pending bill, e.g.
 * "PWD Discount 20% · P 100.00 discounted". Blank when nothing was waived.
 *
 * The rate is read back from the recorded amounts so the card prints the rate
 * the cashier actually applied rather than one guessed from the type.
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

function formatDoctorInitials(rawName: string): {
  initials: string;
  fullName: string;
} {
  const name = String(rawName ?? "")
    .replace(/^Dr\.\s*/i, "")
    .trim();
  if (!name) return { initials: "Dr.", fullName: "Doctor" };

  const parts = name.split(/\s+/).filter(Boolean);
  if (parts.length === 0) return { initials: "Dr.", fullName: "Doctor" };

  const last = parts[parts.length - 1];
  const initials = parts
    .slice(0, -1)
    .map((p) => p.charAt(0).toUpperCase() + ".")
    .join(" ");

  const initialsStr = initials ? `${initials} ${last}` : last;
  return { initials: initialsStr, fullName: name };
}

// Builds "Firstname Middlename Lastname" from a raw user object shaped like
// { firstname, middlename, lastname } - same shape returned by GET /user
// and stored in globalThis.currentUser (see profile.tsx). Returns "" when
// nothing usable is found so the caller can fall back to "Patient".
function formatPatientFullName(raw: any): string {
  if (!raw) return "";
  const parts = [raw.firstname, raw.middlename, raw.lastname]
    .map((part) => (typeof part === "string" ? part.trim() : ""))
    .filter(Boolean);
  return parts.join(" ");
}

/** Initials for the header avatar's placeholder, e.g. "Juan Dela Cruz" → "JD". */
function patientInitials(raw: any): string {
  const first = typeof raw?.firstname === "string" ? raw.firstname.trim() : "";
  const last = typeof raw?.lastname === "string" ? raw.lastname.trim() : "";
  const initials = `${first.charAt(0)}${last.charAt(0)}`.toUpperCase();
  return initials || "P";
}

/** Time-of-day icon shown next to the greeting text. */
function getGreetingIcon(hour: number): IconName {
  if (hour < 6) return "moon-outline";
  if (hour < 12) return "partly-sunny-outline";
  if (hour < 18) return "sunny-outline";
  return "moon-outline";
}

type StatusCardState =
  | {
      type: "queue";
      /** Which line this is, so the eyebrow can name it. */
      line: "consultation" | "laboratory";
      queueCode: string;
      doctorName: string;
      position: number | null;
      status: string;
      estimatedWaitMinutes: number | null;
      /** Why the patient was skipped, held, or unqueued, "" otherwise. */
      remarks: string;
    }
  // Both lines running at once: the consultation desk and the laboratory. Shown
  // side by side so neither hides the other.
  | {
      type: "queues";
      consultation: QueueLineSummary;
      laboratory: QueueLineSummary;
    }
  | { type: "appointment"; date: string; time: string; doctorName: string }
  | {
      type: "payment";
      /** Net fee - already less the waived discount. */
      totalFee: string;
      doctorInfo: string;
      /** "PWD Discount 20% · P 100.00 discounted", blank when nothing was waived. */
      discountText: string;
      /** Raw transaction payment status, e.g. "pending". */
      paymentStatus: string;
    }
  | { type: "empty" };

type QueueLineSummary = {
  queueCode: string;
  position: number | null;
  status: string;
  /** Why the patient was skipped, held, or unqueued, "" otherwise. */
  remarks: string;
};

type DashboardAppointment = {
  id: string;
  date: string;
  time: string;
  doctor: string;
  type: string;
  status: string;
  statusRaw: string;
  /**
   * The bill's gross: the transaction's own amount once reception has recorded
   * one, otherwise the sum of the appointment's services.
   */
  billedTotal: number;
  /** Discount recorded on the linked transaction, 0 when nothing was waived. */
  discountAmount: number;
  /** "pwd" / "senior" / "local_resident" / "" when no discount was recorded. */
  discountType: string;
  /** Raw transaction payment status ("pending", "paid"), "" when unbilled. */
  paymentStatus: string;
  sortAt: number;
  // Whose appointment this is. A guardian's own list mixes in their dependents',
  // and the two must not be presented as one.
  patientId: string;
  patientName: string;
  patientPhoto: string;
};

type DashboardQueueStatus = {
  queueId: string;
  status: string;
  queueCode: string;
  position: number | null;
  estimatedWaitMinutes: number | null;
  doctor: string;
  /** Why the patient was skipped, held, or unqueued, "" otherwise. */
  remarks: string;
};

/** One line of a dependent's queue - what they are waiting on right now. */
type DependentQueueLine = {
  queueCode: string;
  /** Raw status key ("waiting", "on_hold"), so queueStatusMeta can colour it. */
  status: string;
  position: number | null;
  doctor: string;
  estimatedWaitMinutes: number | null;
  /** Why the dependent was skipped, held, or unqueued, "" otherwise. */
  remarks: string;
};

/**
 * One thing a dependent has going on today - a queue entry or an upcoming
 * appointment. Held apart from the logged-in patient's own status so a guardian
 * never has a child's queue presented as their own.
 */
type DependentActivity = {
  id: string;
  patientId: string;
  name: string;
  photoUrl: string;
  kind: "queue" | "appointment" | "payment";
  /** A dependent can be in line for both at once, so each gets its own half. */
  consultation: DependentQueueLine | null;
  laboratory: DependentQueueLine | null;
  // Appointment-only, blank on a queue row.
  date: string;
  time: string;
  doctor: string;
  // Payment-only, blank on a queue or appointment row.
  /** Net amount owed, with any waived discount already taken off. */
  amount?: number;
  /** See formatDiscountLine(); blank when nothing was waived. */
  discountText?: string;
  paymentStatus?: string;
};

/** Include unqueued entries so patients and dependents can see their status. */
const ACTIVE_QUEUE_STATUSES = [
  "waiting",
  "serving",
  "skipped",
  "on_hold",
  "un_queued",
];

/** How many notifications the header dropdown previews - and clears - at once. */
const NOTIFICATION_PREVIEW_COUNT = 10;

function formatQueueStatus(value: unknown, t: Translate): string {
  const raw = typeof value === "string" ? value.trim().toLowerCase() : "";

  if (raw === "waiting") return t("dashboard.queueStatus.waiting");
  if (raw === "serving") return t("dashboard.queueStatus.nowServing");
  if (raw === "skipped") return t("dashboard.queueStatus.skipped");
  if (raw === "on_hold") return t("dashboard.queueStatus.onHold");
  if (raw === "un_queued") return t("dashboard.queueStatus.unqueued");
  if (raw === "awaiting_payment")
    return t("dashboard.queueStatus.awaitingPayment");
  if (raw === "done") return t("dashboard.queueStatus.done");
  if (raw === "cancelled") return t("dashboard.queueStatus.cancelled");
  if (raw === "no_show") return t("dashboard.queueStatus.noShow");
  return raw ? raw.replace(/_/g, " ") : t("dashboard.queueStatus.inLine");
}

/** A transaction's own payment status, in words. */
const PAYMENT_STATUS_LABEL_KEYS: Record<string, TranslationKey> = {
  paid: "transactions.status.paid",
  pending: "transactions.status.pending",
  failed: "transactions.status.failed",
};

function paymentStatusLabel(value: unknown, t: Translate): string {
  const raw = typeof value === "string" ? value.trim().toLowerCase() : "";
  // An unbilled visit has no transaction yet, which still means "not paid".
  return t(PAYMENT_STATUS_LABEL_KEYS[raw] ?? "transactions.status.pending");
}

// The photo behind the main status card - the same placeholder the queue
// screen uses, so the two cards read as one component.
const HERO_IMAGE_URI = "https://picsum.photos/seed/mho-opol-doctor/600/500";

/** Status → label + colours for the hero card's status pill. */
type QueueStatusMeta = {
  label: string;
  fg: string;
  bg: string;
  border: string;
};

function queueStatusMeta(value: unknown, t: Translate): QueueStatusMeta {
  const key = typeof value === "string" ? value.trim().toLowerCase() : "";
  const base = QUEUE_STATUS_META[key];

  if (base) {
    return {
      label: t(base.labelKey),
      fg: base.fg,
      bg: base.bg,
      border: base.border,
    };
  }

  return {
    label: formatQueueStatus(value, t),
    fg: T.slate600,
    bg: T.slate100,
    border: T.slate200,
  };
}

// Mirrors QUEUE_STATUS_META in queue.tsx, so a status reads the same colour on
// the dashboard as it does on the queue board - on hold is violet there, not
// the amber it used to be here.
const QUEUE_STATUS_META: Record<
  string,
  { labelKey: TranslationKey; fg: string; bg: string; border: string }
> = {
  waiting: {
    labelKey: "dashboard.queueStatus.waiting",
    fg: T.green700,
    bg: "rgba(34,197,94,0.12)",
    border: "rgba(34,197,94,0.30)",
  },
  serving: {
    labelKey: "dashboard.queueStatus.nowServing",
    fg: "#0369a1",
    bg: "rgba(6,182,212,0.12)",
    border: "rgba(6,182,212,0.30)",
  },
  skipped: {
    labelKey: "dashboard.queueStatus.skipped",
    fg: T.amber700,
    bg: T.amber100,
    border: "rgba(245,158,11,0.30)",
  },
  on_hold: {
    labelKey: "dashboard.queueStatus.onHold",
    fg: "#6d28d9",
    bg: "rgba(139,92,246,0.12)",
    border: "rgba(139,92,246,0.30)",
  },
  un_queued: {
    labelKey: "dashboard.queueStatus.unqueued",
    fg: T.slate600,
    bg: T.slate100,
    border: T.slate300,
  },
};

// The hero card speaks to the patient directly, so it says the place in line
// while the patient is waiting and only the status once they are not: a skipped
// or held entry keeps a rank for ordering, but that number no longer means
// "you're next" - it becomes real again once they are called or put back in
// line. One pill, so the same fact is never printed twice.
function QueueStatusPill({
  status,
  position,
  remarks = "",
  compact = false,
}: {
  status: string;
  position: number | null;
  remarks?: string;
  compact?: boolean;
}) {
  const { t, language } = useI18n();
  const meta = queueStatusMeta(status, t);
  const raw = String(status ?? "")
    .trim()
    .toLowerCase();
  const waiting = raw === "" || raw === "waiting";
  const inLine = waiting && position != null;
  const label = inLine
    ? t("dashboard.yourPosition", { position })
    : raw === "skipped" || raw === "on_hold"
      ? t("dashboard.statusLine", { status: meta.label })
      : meta.label;

  if (inLine) {
    return (
      <View
        style={
          compact ? styles.heroPositionBadgeCompact : styles.heroPositionBadge
        }
      >
        <Text
          style={
            compact
              ? styles.heroPositionBadgeTextCompact
              : styles.heroPositionBadgeText
          }
        >
          {label}
        </Text>
      </View>
    );
  }

  const pill = (
    <View
      style={[
        compact ? styles.heroStatusPillCompact : styles.heroStatusPill,
        { backgroundColor: meta.bg, borderColor: meta.border },
      ]}
    >
      <View
        style={[
          compact ? styles.heroStatusDotCompact : styles.heroStatusDot,
          { backgroundColor: meta.fg },
        ]}
      />
      <Text
        style={[
          compact
            ? styles.heroStatusPillTextCompact
            : styles.heroStatusPillText,
          { color: meta.fg },
        ]}
      >
        {label}
      </Text>
    </View>
  );

  // A skipped, held, or unqueued patient is told why, right under the status.
  const reason =
    raw === "skipped" || raw === "on_hold" || raw === "un_queued"
      ? queueRemarkLabel(remarks, language)
      : "";
  if (!reason) return pill;

  return (
    <View
      style={compact ? styles.statusWithReasonCompact : styles.statusWithReason}
    >
      {pill}
      <Text
        style={compact ? styles.statusReasonCompact : styles.statusReason}
        numberOfLines={2}
      >
        {t("dashboard.queue.reason", { reason })}
      </Text>
    </View>
  );
}

/** The code patients hear called out - "REG-00123" - rather than the raw number. */
function queueCodeOf(row: any): string {
  const code = row?.queue_code != null ? String(row.queue_code).trim() : "";
  if (code) return code;

  const number = row?.queue_number != null ? String(row.queue_number) : "";
  if (!number) return "---";
  return number.replace(/\D/g, "").padStart(3, "0") || number;
}

/** A dependent's avatar, or "" so the caller can fall back to an icon. */
function patientPhotoOf(row: any): string {
  const url =
    row?.appointment?.patient?.prof_path_url ?? row?.patient?.prof_path_url;
  return typeof url === "string" ? url.trim() : "";
}

/** The patient a queue row or appointment belongs to. */
function patientIdOf(row: any): string {
  const id = row?.appointment?.patient_id ?? row?.patient_id;

  if (id != null) {
    return String(id);
  }

  const nested = row?.appointment?.patient?.user_id ?? row?.patient?.user_id;

  return nested != null ? String(nested) : "";
}

/** "Juan Dela Cruz", or a stable fallback when the name is not on the payload. */
function patientNameOf(row: any): string {
  const patient = row?.appointment?.patient ?? row?.patient;

  if (!patient) {
    return "Dependent";
  }

  const parts = [patient.firstname, patient.middlename, patient.lastname]
    .map((part: unknown) => (typeof part === "string" ? part.trim() : ""))
    .filter(Boolean);

  return parts.length > 0 ? parts.join(" ") : "Dependent";
}

/** Doctor's display name off a `queues` row - used by both loadQueue and refresh. */
function mapQueueRow(row: any): DashboardQueueStatus {
  const f = row?.appointment?.doctor?.firstname
    ? String(row.appointment.doctor.firstname)
    : "";
  const l = row?.appointment?.doctor?.lastname
    ? String(row.appointment.doctor.lastname)
    : "";
  const n = `Dr. ${[f, l].filter(Boolean).join(" ")}`.trim();

  return {
    queueId: String(row?.queue_id ?? ""),
    status: String(row?.status ?? ""),
    queueCode: queueCodeOf(row),
    position: typeof row?.position === "number" ? row.position : null,
    estimatedWaitMinutes:
      typeof row?.estimated_wait_minutes === "number"
        ? row.estimated_wait_minutes
        : null,
    doctor: n === "Dr." ? "Doctor" : n,
    remarks: String(row?.remarks ?? "").trim(),
  };
}

const isLaboratoryRow = (row: any) =>
  String(row?.queue_type ?? "")
    .trim()
    .toLowerCase() === "laboratory";

type PendingBillingCard = {
  value: string;
  sub: string;
  /** See formatDiscountLine(); blank when nothing was waived. */
  discountText: string;
  /** Raw transaction payment status, e.g. "pending" - "" when unbilled. */
  paymentStatus: string;
};

type AnimatedCardProps = {
  children: ReactNode;
  delay?: number;
  style?: StyleProp<ViewStyle>;
};

type IconName = React.ComponentProps<typeof Ionicons>["name"];

// ─── Animated Card ────────────────────────────────────────────────────────────
function AnimatedCard({ children, delay = 0, style }: AnimatedCardProps) {
  const anim = useRef(new Animated.Value(0)).current;
  useEffect(() => {
    Animated.timing(anim, {
      toValue: 1,
      duration: 480,
      delay,
      useNativeDriver: true,
    }).start();
  }, []);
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

// ─── Status Card (replaces info row) ─────────────────────────────────────────
type StatusCardProps = {
  state: StatusCardState;
  delay?: number;
  onPress?: () => void;
  /** The laboratory half of a two-line status card. */
  onPressAlt?: () => void;
};

/** One line of a two-line hero card - consultation or laboratory. */
function QueueHalf({
  label,
  summary,
  onPress,
}: {
  label: string;
  summary: QueueLineSummary;
  onPress?: () => void;
}) {
  return (
    <Pressable
      onPress={onPress}
      disabled={!onPress}
      style={({ pressed }) => [
        styles.heroHalf,
        pressed && onPress && { opacity: 0.85 },
      ]}
    >
      <Text style={styles.heroHalfLabel}>{label}</Text>
      <Text style={styles.heroHalfCode} numberOfLines={1}>
        {summary.queueCode || "-"}
      </Text>
      <QueueStatusPill
        status={summary.status}
        position={summary.position}
        remarks={summary.remarks}
        compact
      />
    </Pressable>
  );
}

/** One labelled fact on the hero card - the appointment's time, its doctor. */
function HeroFact({ icon, text }: { icon: IconName; text: string }) {
  return (
    <View style={styles.heroFact}>
      <Ionicons name={icon} size={13} color={T.green700} />
      <Text style={styles.heroFactText} numberOfLines={1}>
        {text}
      </Text>
    </View>
  );
}

function StatusCard({
  state,
  delay = 0,
  onPress,
  onPressAlt,
}: StatusCardProps) {
  const { t } = useI18n();
  // The personal card speaks to the patient, so each state names itself the
  // way queue.tsx's hero card does - "Your consultation queue".
  const eyebrow =
    state.type === "queues"
      ? t("dashboard.status.eyebrow.queues")
      : state.type === "queue"
        ? state.line === "consultation"
          ? t("dashboard.status.eyebrow.consultationQueue")
          : t("dashboard.status.eyebrow.laboratoryQueue")
        : state.type === "appointment"
          ? t("dashboard.status.eyebrow.appointment")
          : state.type === "payment"
            ? t("dashboard.pendingPayment")
            : t("dashboard.status.eyebrow.empty");

  // The two-line card prints a queue code in each half instead of one headline.
  const headline =
    state.type === "queue"
      ? state.queueCode || "-"
      : state.type === "appointment"
        ? state.date
        : state.type === "payment"
          ? state.totalFee
          : state.type === "empty"
            ? t("dashboard.nothingScheduled")
            : "";

  const doctorFormatted =
    state.type === "queue" || state.type === "appointment"
      ? (() => {
          const { initials, fullName } = formatDoctorInitials(state.doctorName);
          return `${initials} (${fullName})`;
        })()
      : "";

  const footerText =
    state.type === "queues"
      ? t("dashboard.status.footer.queues")
      : state.type === "queue"
        ? state.estimatedWaitMinutes != null
          ? t("dashboard.status.footer.estimatedWait", {
              minutes: state.estimatedWaitMinutes,
              doctor: doctorFormatted,
            })
          : t("dashboard.status.footer.doctor", { doctor: doctorFormatted })
        : state.type === "appointment"
          ? t("dashboard.status.footer.appointment")
          : state.type === "payment"
            ? t("dashboard.status.footer.payment")
            : t("dashboard.status.footer.empty");

  const heroBody = (
    <View style={styles.heroCard}>
      <Image
        source={{ uri: HERO_IMAGE_URI }}
        style={styles.heroImage}
        resizeMode="cover"
      />
      <View style={styles.heroOverlay} />
      <View style={styles.heroContent}>
        <View style={styles.heroEyebrowRow}>
          <View style={styles.heroEyebrowDot} />
          <Text style={styles.heroEyebrowText} numberOfLines={1}>
            {eyebrow}
          </Text>
        </View>

        {state.type === "queues" ? (
          <View style={styles.heroSplitRow}>
            <QueueHalf
              label={t("dashboard.queue.consultation")}
              summary={state.consultation}
              onPress={onPress}
            />
            <QueueHalf
              label={t("dashboard.queue.laboratory")}
              summary={state.laboratory}
              onPress={onPressAlt}
            />
          </View>
        ) : (
          <>
            {headline ? (
              <Text
                style={[
                  styles.heroNumber,
                  state.type !== "queue" && styles.heroNumberSmall,
                ]}
                numberOfLines={1}
                adjustsFontSizeToFit
                minimumFontScale={0.6}
              >
                {headline}
              </Text>
            ) : null}

            {state.type === "queue" ? (
              <View style={styles.heroPillRow}>
                <QueueStatusPill
                  status={state.status}
                  position={state.position}
                  remarks={state.remarks}
                />
              </View>
            ) : null}

            {state.type === "appointment" ? (
              <View style={styles.heroFactRow}>
                <HeroFact icon="time-outline" text={state.time} />
                <HeroFact icon="medkit-outline" text={doctorFormatted} />
              </View>
            ) : null}

            {state.type === "payment" ? (
              <>
                {/* The discount reads as two deliberate lines - the rate,
                    then the peso value - so a long label like "Local Resident
                    Subsidy" never gets truncated mid-phrase. */}
                {state.discountText ? (
                  <View style={styles.heroDiscountBlock}>
                    {state.discountText.split(" · ").map((line) => (
                      <Text key={line} style={styles.heroDiscount}>
                        {line}
                      </Text>
                    ))}
                  </View>
                ) : null}
                {/* This card only exists for an unpaid bill, so the visit is
                    always "awaiting payment" - naming that again beside the
                    payment pill just repeats the same state twice. The payment
                    pill alone says it. */}
                <View style={styles.heroPillRow}>
                  <View
                    style={[
                      styles.heroPaymentPill,
                      { backgroundColor: T.amber100, borderColor: T.amber700 },
                    ]}
                  >
                    <Text
                      style={[
                        styles.heroPaymentPillText,
                        { color: T.amber700 },
                      ]}
                    >
                      {t("dashboard.statusCard.paymentPill", {
                        status: paymentStatusLabel(state.paymentStatus, t),
                      })}
                    </Text>
                  </View>
                </View>
                <Text style={styles.heroMeta} numberOfLines={2}>
                  {state.doctorInfo}
                </Text>
              </>
            ) : null}
          </>
        )}

        <View style={styles.heroDivider} />
        <Text style={styles.heroFooter}>{footerText}</Text>
      </View>
    </View>
  );

  return (
    <AnimatedCard delay={delay} style={styles.heroCardWrap}>
      {state.type === "queues" ? (
        heroBody
      ) : (
        <Pressable
          onPress={onPress}
          disabled={!onPress}
          style={({ pressed }) =>
            pressed && onPress ? { opacity: 0.92 } : null
          }
        >
          {heroBody}
        </Pressable>
      )}
    </AnimatedCard>
  );
}

// ─── Info Stat Card ───────────────────────────────────────────────────────────
type InfoCardProps = {
  icon: IconName;
  label: string;
  value: string;
  sub?: string;
  delay?: number;
  onPress?: () => void;
  tint?: Tint;
};

function InfoCard({
  icon,
  label,
  value,
  sub,
  delay = 0,
  onPress,
  tint = TINTS.cyan,
}: InfoCardProps) {
  return (
    <AnimatedCard delay={delay} style={styles.infoCard}>
      <Pressable
        style={({ pressed }) => [
          styles.infoCardInner,
          pressed && { opacity: 0.85 },
        ]}
        onPress={onPress}
        disabled={!onPress}
      >
        <View style={styles.infoCardTop}>
          <View style={[styles.infoIconCircle, { backgroundColor: tint.bg }]}>
            <Ionicons name={icon} size={18} color={tint.color} />
          </View>
          <Text style={styles.infoLabel}>{label}</Text>
        </View>
        <View style={styles.infoCardBottom}>
          <Text style={[styles.infoValue, { color: tint.color }]}>{value}</Text>
          <Text style={styles.infoSub}>{sub || "-"}</Text>
        </View>
      </Pressable>
    </AnimatedCard>
  );
}

// ─── Quick Action Tile ────────────────────────────────────────────────────────
type ActionTileProps = {
  icon: IconName;
  title: string;
  subtitle: string;
  delay?: number;
  onPress?: () => void;
  tint?: Tint;
};

function ActionTile({
  icon,
  title,
  subtitle,
  delay = 0,
  onPress,
  tint = TINTS.cyan,
}: ActionTileProps) {
  return (
    <AnimatedCard delay={delay} style={styles.actionTile}>
      <Pressable
        style={({ pressed }) => [
          styles.actionTileInner,
          pressed && { opacity: 0.85 },
        ]}
        onPress={onPress}
      >
        <View style={styles.actionTileTop}>
          <View style={[styles.actionIconCircle, { backgroundColor: tint.bg }]}>
            <Ionicons name={icon} size={26} color={tint.color} />
          </View>
          <View style={[styles.actionArrow, { backgroundColor: tint.color }]}>
            <Ionicons name="arrow-forward" size={14} color={T.white} />
          </View>
        </View>
        <Text style={styles.actionTitle}>{title}</Text>
        <Text style={styles.actionSubtitle}>{subtitle}</Text>
      </Pressable>
    </AnimatedCard>
  );
}

// ─── Dependent Activity Card ──────────────────────────────────────────────────
/** One half of a dependent's two-line card - consultation or laboratory. */
function DependentLineHalf({
  label,
  line,
}: {
  label: string;
  line: DependentQueueLine;
}) {
  return (
    <View style={styles.dependentHalf}>
      <Text style={styles.dependentHalfLabel}>{label}</Text>
      <Text style={styles.dependentHalfCode} numberOfLines={1}>
        {line.queueCode || "-"}
      </Text>
      <QueueStatusPill
        status={line.status}
        position={line.position}
        remarks={line.remarks}
      />
    </View>
  );
}

/**
 * What a dependent has going on, laid out like the queue screen's "now serving"
 * card: avatar and name up top, the queue code and doctor underneath. A
 * dependent waiting on both lines splits the card - consultation left,
 * laboratory right - so neither wait hides the other.
 */
function DependentActivityCard({
  item,
  delay = 0,
  onPress,
}: {
  item: DependentActivity;
  delay?: number;
  onPress?: () => void;
}) {
  const { t } = useI18n();
  const lines = [
    item.consultation
      ? {
          key: "consultation",
          label: t("dashboard.queue.consultation"),
          line: item.consultation,
        }
      : null,
    item.laboratory
      ? {
          key: "laboratory",
          label: t("dashboard.queue.laboratory"),
          line: item.laboratory,
        }
      : null,
  ].filter(
    (
      entry,
    ): entry is { key: string; label: string; line: DependentQueueLine } =>
      entry !== null,
  );

  const isQueue = item.kind === "queue";
  const isPayment = item.kind === "payment";
  const single = lines.length === 1 ? lines[0].line : null;

  return (
    <AnimatedCard delay={delay} style={styles.dependentCardWrap}>
      <Pressable
        onPress={onPress}
        disabled={!onPress}
        style={({ pressed }) => [
          styles.dependentCard,
          pressed && onPress && { opacity: 0.9 },
        ]}
      >
        <View style={styles.dependentHeader}>
          <View style={styles.dependentAvatar}>
            {item.photoUrl ? (
              <Image
                source={{ uri: item.photoUrl }}
                style={styles.dependentAvatarImage}
                resizeMode="cover"
              />
            ) : (
              <Ionicons name="person" size={18} color={T.green700} />
            )}
          </View>
          <View style={styles.dependentHeaderText}>
            {/* The label and Family chip ride the name's own row, so the card
                carries its own heading with no wrapper card and no extra row. */}
            <View style={styles.dependentNameRow}>
              <Text style={styles.dependentName} numberOfLines={1}>
                {item.name}
              </Text>
              {/* The label and Family chip are pinned to the card's right edge,
                  detached from the name. */}
              <View style={styles.dependentTags}>
                <Text style={styles.dependentTopLabel}>
                  {t("dashboard.dependent.label")}
                </Text>
                <View
                  style={[
                    styles.sectionBadge,
                    { backgroundColor: TINTS.amber.bg },
                  ]}
                >
                  <Text
                    style={[
                      styles.sectionBadgeText,
                      { color: TINTS.amber.color },
                    ]}
                  >
                    {t("dashboard.dependent.family")}
                  </Text>
                </View>
              </View>
            </View>
            <Text style={styles.dependentKind}>
              {isQueue
                ? t("dashboard.dependent.inQueue")
                : isPayment
                  ? t("dashboard.pendingPayment")
                  : t("dashboard.dependent.upcomingAppointment")}
            </Text>
          </View>
        </View>

        {isQueue ? (
          lines.length > 1 ? (
            <View style={styles.dependentSplitRow}>
              {lines.map((entry) => (
                <DependentLineHalf
                  key={entry.key}
                  label={entry.label}
                  line={entry.line}
                />
              ))}
            </View>
          ) : (
            <>
              <View style={styles.dependentBottomRow}>
                <Text style={styles.dependentCode} numberOfLines={1}>
                  {single?.queueCode || "-"}
                </Text>
                <Text style={styles.dependentDoctor} numberOfLines={1}>
                  {single?.doctor || ""}
                </Text>
              </View>
              {single ? (
                <View style={styles.dependentPillRow}>
                  <QueueStatusPill
                    status={single.status}
                    position={single.position}
                    remarks={single.remarks}
                  />
                </View>
              ) : null}
            </>
          )
        ) : isPayment ? (
          <>
            <View style={styles.dependentBottomRow}>
              <Text style={styles.dependentCode} numberOfLines={1}>
                {formatCurrency(item.amount ?? 0)}
              </Text>
              <Text style={styles.dependentDoctor} numberOfLines={1}>
                {`${item.doctor} · ${item.date}`}
              </Text>
            </View>
            {item.discountText ? (
              <Text style={styles.dependentDiscount}>{item.discountText}</Text>
            ) : null}
          </>
        ) : (
          <View style={styles.dependentBottomRow}>
            <Text style={styles.dependentCode} numberOfLines={1}>
              {item.date}
            </Text>
            <Text style={styles.dependentDoctor} numberOfLines={1}>
              {item.doctor}
            </Text>
          </View>
        )}
      </Pressable>
    </AnimatedCard>
  );
}

// ─── Notification Row ─────────────────────────────────────────────────────────
function iconForType(type: string): IconName {
  const normalized = type.trim().toLowerCase();
  if (normalized === "appointment") return "calendar-clear-outline";
  if (normalized === "payment") return "card-outline";
  return "shield-checkmark-outline";
}

function iconTint(type: string): string {
  const normalized = type.trim().toLowerCase();
  if (normalized === "appointment") return T.green700;
  if (normalized === "payment") return T.green700;
  return T.amber700;
}

function NotifRow({
  type,
  title,
  body,
  meta,
  isRead = true,
  onPress,
}: {
  type: string;
  title: string;
  body: string;
  meta?: string;
  isRead?: boolean;
  /** Undefined when the row has no destination to open. */
  onPress?: () => void;
}) {
  const tint = iconTint(type);
  return (
    <Pressable
      onPress={onPress}
      disabled={!onPress}
      style={({ pressed }) => [
        styles.notifRow,
        pressed && onPress && { opacity: 0.85 },
      ]}
    >
      <View style={[styles.notifIconWrap, { backgroundColor: `${tint}14` }]}>
        <Ionicons name={iconForType(type)} size={16} color={tint} />
      </View>
      <View style={styles.notifBody}>
        <View style={styles.notifTitleRow}>
          <Text style={styles.notifTitle}>{title}</Text>
          {!isRead ? <View style={styles.notifUnreadDot} /> : null}
        </View>
        <Text style={styles.notifText}>{body}</Text>
        {meta ? <Text style={styles.notifMeta}>{meta}</Text> : null}
      </View>
    </Pressable>
  );
}

// ─── Main Screen ──────────────────────────────────────────────────────────────
export default function PatientDashboardScreen() {
  const router = useRouter();
  const isFocused = useIsFocused();
  const { t, language } = useI18n();
  const [upcomingAppointments, setUpcomingAppointments] = useState<
    DashboardAppointment[]
  >([]);
  const [notifications, setNotifications] = useState<DashboardNotification[]>(
    [],
  );
  const [queueStatus, setQueueStatus] = useState<DashboardQueueStatus | null>(
    null,
  );
  // The laboratory line is separate from the consultation desk, and a patient
  // can be waiting on both at once.
  const [labQueueStatus, setLabQueueStatus] =
    useState<DashboardQueueStatus | null>(null);
  // Dependents' queues and appointments, kept out of the cards that describe
  // the logged-in patient. Two different loaders fill these, so they are merged
  // for display rather than overwriting one another.
  const [dependentQueueActivity, setDependentQueueActivity] = useState<
    DependentActivity[]
  >([]);
  const [dependentAppointmentActivity, setDependentAppointmentActivity] =
    useState<DependentActivity[]>([]);
  // Dependents' unpaid bills, so a guardian sees a child's pending payment the
  // same way the patient sees their own.
  const [dependentPaymentActivity, setDependentPaymentActivity] = useState<
    DependentActivity[]
  >([]);
  const [pendingBilling, setPendingBilling] = useState<PendingBillingCard>({
    value: "_ _",
    sub: t("dashboard.billing.allPaid"),
    discountText: "",
    paymentStatus: "",
  });
  const [error, setError] = useState("");
  // Full name of the logged-in patient, shown in the header greeting.
  // Seeded from globalThis.currentUser (set by profile.tsx via
  // persistCurrentUser, and restored on app start from storage) so it shows
  // instantly if already cached. loadPatientName() below then refreshes it
  // from GET /user - the same endpoint profile.tsx uses - in case the
  // cached copy is stale or wasn't set yet. Falls back to "Patient" in the
  // header only if neither source has a name.
  const [patientName, setPatientName] = useState<string>(() =>
    formatPatientFullName((globalThis as any)?.currentUser),
  );
  // Avatar shown at the left of the header greeting, tappable to open the
  // profile tab. Seeded from the cached user so it appears instantly, then
  // refreshed from GET /user and kept in sync via the profile-image event
  // the profile screen emits after an upload.
  const [patientPhoto, setPatientPhoto] = useState<string>(() =>
    cacheBustedUri((globalThis as any)?.currentUser?.prof_path_url),
  );
  const [notificationsOpen, setNotificationsOpen] = useState(false);
  const [unreadCount, setUnreadCount] = useState(0);
  // Unread messages awaiting the patient, shown on the header's chat button and
  // cleared once they open the chat screen.
  const [unreadMessageCount, setUnreadMessageCount] = useState(0);
  const [refreshing, setRefreshing] = useState(false);
  const loadingQueueRef = useRef(false);
  /** Set when a realtime refresh lands mid-fetch; it re-runs afterwards. */
  const queueReloadPendingRef = useRef(false);
  // Tracks whether this screen is the one currently focused, so a fetch that
  // resolves after the patient has navigated away doesn't overwrite state
  // with stale data. Read fresh at call time (not captured in a closure), so
  // the load functions below can be defined once and reused for both the
  // focus effect and pull-to-refresh.
  const activeRef = useRef(true);

  function openNotificationsModal() {
    setNotificationsOpen(true);
  }

  /**
   * Clears every unread notification on the account - the explicit "Mark all as
   * read" the dropdown and the notifications screen both offer. Opening the
   * dropdown no longer sweeps on its own, so nothing is marked read behind the
   * patient's back.
   */
  async function markAllNotificationsRead() {
    const token = (globalThis as any)?.apiToken as string | undefined;
    if (!token) return;

    try {
      await markAllPatientNotificationsAsRead(token);
    } catch {
      return;
    }

    setNotifications((current) =>
      current.map((item) => ({ ...item, isRead: true })),
    );
    setUnreadCount(0);
  }

  const loadQueue = useCallback(async (token: string) => {
    // A queue change that arrives while a fetch is still running used to be
    // dropped, which left the dependent cards on their previous positions
    // until the screen was reopened. Queue events come in bursts (a "call
    // next" moves several rows), so remember that one was skipped and re-read
    // once the in-flight fetch finishes.
    if (loadingQueueRef.current) {
      queueReloadPendingRef.current = true;
      return;
    }

    loadingQueueRef.current = true;
    try {
      // Everything the account can see - the patient's own queues plus their
      // dependents', consultation and laboratory alike. The server scopes this
      // to accessiblePatientIds() but has no "me only" view, so the split
      // happens here.
      const queuesRes = await fetch(`${API_BASE_URL}/queues?per_page=100`, {
        headers: {
          Accept: "application/json",
          Authorization: `Bearer ${token}`,
        },
      });
      const queuesData = await queuesRes.json().catch(() => ({}));
      if (!queuesRes.ok) {
        if (activeRef.current) {
          setQueueStatus(null);
          setLabQueueStatus(null);
          setDependentQueueActivity([]);
        }
        return;
      }

      const queueRaw = Array.isArray(queuesData?.data) ? queuesData.data : [];
      const ownId = String((globalThis as any)?.currentUser?.user_id ?? "");

      // Include unqueued rows too: they remain visible to the patient and their
      // dependents, even though they are no longer in the public queue.
      const live = queueRaw.filter((q: any) =>
        ACTIVE_QUEUE_STATUSES.includes(
          String(q?.status ?? "")
            .trim()
            .toLowerCase(),
        ),
      );

      const mine = live.filter((q: any) => patientIdOf(q) === ownId);
      const theirs = live.filter((q: any) => patientIdOf(q) !== ownId);

      const ownConsultation =
        mine.find((q: any) => !isLaboratoryRow(q)) ?? null;
      const ownLaboratory = mine.find((q: any) => isLaboratoryRow(q)) ?? null;

      // Grouped by dependent rather than one row per queue: a child can be in
      // line for the consultation desk and the laboratory at once, and the two
      // need to share one card (consultation left, laboratory right).
      const theirsByPatient = new Map<string, any[]>();
      theirs.forEach((q: any) => {
        const patientId = patientIdOf(q) || patientNameOf(q);
        const bucket = theirsByPatient.get(patientId);
        if (bucket) {
          bucket.push(q);
        } else {
          theirsByPatient.set(patientId, [q]);
        }
      });

      const toLine = (q: any): DependentQueueLine => ({
        queueCode: queueCodeOf(q),
        // Raw ("on_hold", not "On hold"): queueStatusMeta keys off the raw
        // value, and a formatted label would fall through to the grey pill.
        status: String(q?.status ?? "")
          .toLowerCase()
          .trim(),
        position: typeof q?.position === "number" ? q.position : null,
        doctor: mapQueueRow(q).doctor,
        estimatedWaitMinutes:
          typeof q?.estimated_wait_minutes === "number"
            ? q.estimated_wait_minutes
            : null,
        remarks: String(q?.remarks ?? "").trim(),
      });

      const dependentRows: DependentActivity[] = Array.from(
        theirsByPatient.entries(),
      ).map(([patientId, rows]) => {
        const consultationRow = rows.find((q: any) => !isLaboratoryRow(q));
        const laboratoryRow = rows.find((q: any) => isLaboratoryRow(q));

        return {
          id: `queue-${patientId}`,
          patientId,
          name: patientNameOf(rows[0]),
          photoUrl: patientPhotoOf(rows[0]),
          kind: "queue" as const,
          consultation: consultationRow ? toLine(consultationRow) : null,
          laboratory: laboratoryRow ? toLine(laboratoryRow) : null,
          date: "",
          time: "",
          doctor: "",
        };
      });

      if (activeRef.current) {
        setQueueStatus(ownConsultation ? mapQueueRow(ownConsultation) : null);
        setLabQueueStatus(ownLaboratory ? mapQueueRow(ownLaboratory) : null);
        setDependentQueueActivity(dependentRows);
      }
    } catch {
      if (activeRef.current) {
        setQueueStatus(null);
        setLabQueueStatus(null);
        setDependentQueueActivity([]);
      }
    } finally {
      loadingQueueRef.current = false;
      if (queueReloadPendingRef.current) {
        queueReloadPendingRef.current = false;
        void loadQueue(token);
      }
    }
  }, []);

  // Fetches the logged-in patient's own profile (firstname / middlename /
  // lastname) so the header can greet them by name. Kept separate from
  // loadDashboard's Promise.all + shared error handling on purpose: if this
  // single call fails, the rest of the dashboard should still load fine and
  // just keep showing "Patient" in the header.
  const loadPatientName = useCallback(async (token: string) => {
    try {
      const response = await fetch(`${API_BASE_URL}/user`, {
        headers: {
          Accept: "application/json",
          Authorization: `Bearer ${token}`,
        },
      });
      const data = await response.json().catch(() => ({}));
      if (!response.ok) return;

      const fullName = formatPatientFullName(data);
      if (activeRef.current && fullName) {
        setPatientName(fullName);
      }
      if (activeRef.current) {
        setPatientPhoto(cacheBustedUri(data?.prof_path_url));
      }
    } catch {
      // Silently keep whatever name (or fallback) is already showing.
    }
  }, []);

  const loadDashboard = useCallback(
    async (token: string) => {
      try {
        const [appointmentsRes, notificationsList, unreadCountData] =
          await Promise.all([
            fetch(`${API_BASE_URL}/appointments?per_page=100&order=latest`, {
              headers: {
                Accept: "application/json",
                Authorization: `Bearer ${token}`,
              },
            }),
            fetchPatientNotifications(token, 10),
            fetchNotificationUnreadCount(token),
          ]);
        const appointmentsData = await appointmentsRes.json().catch(() => ({}));
        if (!appointmentsRes.ok) {
          const msg = appointmentsData?.message;
          if (activeRef.current) {
            setError(
              typeof msg === "string" && msg.length > 0
                ? msg
                : t("dashboard.err.loadFailed"),
            );
          }
          return;
        }

        const apptsRaw = Array.isArray(appointmentsData?.data)
          ? appointmentsData.data
          : [];
        const apptsMapped: DashboardAppointment[] = apptsRaw
          .filter((a: any) => a?.appointment_datetime)
          .map((a: any) => {
            const dt = new Date(a.appointment_datetime);
            const f = a?.doctor?.firstname ? String(a.doctor.firstname) : "";
            const l = a?.doctor?.lastname ? String(a.doctor.lastname) : "";
            const n = `Dr. ${[f, l].filter(Boolean).join(" ")}`.trim();
            const statusRaw =
              typeof a?.status === "string" ? a.status.toLowerCase() : "";
            const serviceTotal = Array.isArray(a?.services)
              ? a.services.reduce((sum: number, service: any) => {
                  const price =
                    typeof service?.price === "number"
                      ? service.price
                      : service?.price != null
                        ? Number(service.price)
                        : 0;
                  return sum + (Number.isNaN(price) ? 0 : price);
                }, 0)
              : 0;
            // The bill lives on the transaction the appointment carries. Read
            // from there rather than from the transactions feed, which is
            // capped and can miss an older unpaid bill entirely.
            const transaction = a?.transaction ?? null;
            return {
              id: String(a.appointment_id),
              date: formatDashboardDate(
                a.appointment_datetime,
                t("dashboard.dateUnavailable"),
              ),
              time: formatDashboardTime(
                a.appointment_datetime,
                t("dashboard.timeUnavailable"),
              ),
              doctor: n === "Dr." ? "Doctor" : n,
              type:
                a?.appointment_type === "scheduled" ? "Scheduled" : "Walk-in",
              status: typeof a?.status === "string" ? a.status : "",
              statusRaw,
              // Reception can override the billed amount, so the transaction's
              // own figure wins - but only once the cashier has filled it in.
              // The consultation opens the record at 0, which means "not
              // billed yet", and the services are the fee until then.
              billedTotal: toNumber(transaction?.amount) || serviceTotal,
              discountAmount: toNumber(transaction?.discount_amount),
              discountType:
                typeof transaction?.discount_type === "string"
                  ? transaction.discount_type
                  : "",
              paymentStatus:
                typeof transaction?.payment_status === "string"
                  ? transaction.payment_status.toLowerCase()
                  : "",
              sortAt: Number.isNaN(dt.getTime()) ? 0 : dt.getTime(),
              patientId: patientIdOf(a),
              patientName: patientNameOf(a),
              patientPhoto: patientPhotoOf(a),
            };
          });

        const ownPatientId = String(
          (globalThis as any)?.currentUser?.user_id ?? "",
        );
        const nowTime = Date.now();
        // Only a confirmed booking counts as upcoming. A pending one is still a
        // request the clinic has not accepted, so announcing it here would
        // present it as a real booking - the appointments screen is where those
        // are listed instead.
        const isUpcoming = (appointment: DashboardAppointment) =>
          appointment.sortAt >= nowTime &&
          appointment.statusRaw === "confirmed";

        // Only the signed-in patient's own appointment drives the main card.
        // The endpoint also returns their dependents', and one of those would
        // otherwise be announced as if it were the patient's own.
        const upcomingMapped = [...apptsMapped]
          .filter(
            (appointment) =>
              appointment.patientId === ownPatientId && isUpcoming(appointment),
          )
          .sort((a, b) => a.sortAt - b.sortAt);

        const dependentAppointments: DependentActivity[] = [...apptsMapped]
          .filter(
            (appointment) =>
              appointment.patientId !== ownPatientId && isUpcoming(appointment),
          )
          .sort((a, b) => a.sortAt - b.sortAt)
          .map((appointment) => ({
            id: `appointment-${appointment.id}`,
            patientId: appointment.patientId,
            name: appointment.patientName,
            photoUrl: appointment.patientPhoto,
            kind: "appointment" as const,
            consultation: null,
            laboratory: null,
            date: appointment.date,
            time: appointment.time,
            doctor: appointment.doctor,
          }));

        // The bill rides on the transaction the appointment carries, so an
        // unpaid visit is recognised whether or not reception has opened its
        // record yet.
        const unpaidBills = apptsMapped.filter(
          (appointment) =>
            appointment.statusRaw === "awaiting_payment" &&
            appointment.paymentStatus !== "paid",
        );

        const pendingBillingAppointment =
          unpaidBills.find(
            (appointment) => appointment.patientId === ownPatientId,
          ) ?? null;

        const pendingBillingCard: PendingBillingCard = pendingBillingAppointment
          ? {
              // The headline is what is actually owed, so the waived discount
              // is already off it and the line underneath says what came off.
              value: formatCurrency(
                netAmountOf(
                  pendingBillingAppointment.billedTotal,
                  pendingBillingAppointment.discountAmount,
                ),
              ),
              sub: `${pendingBillingAppointment.doctor} · ${pendingBillingAppointment.date} · ${pendingBillingAppointment.time}`,
              discountText: formatDiscountLine(
                pendingBillingAppointment.discountType,
                pendingBillingAppointment.billedTotal,
                pendingBillingAppointment.discountAmount,
                t,
              ),
              paymentStatus: pendingBillingAppointment.paymentStatus,
            }
          : {
              value: "_ _",
              sub: t("dashboard.billing.allPaid"),
              discountText: "",
              paymentStatus: "",
            };

        // A dependent sitting at the cashier is the guardian's business too, so
        // each unpaid bill becomes its own mini pending-payment card.
        const dependentPayments: DependentActivity[] = unpaidBills
          .filter((appointment) => appointment.patientId !== ownPatientId)
          .sort((a, b) => b.sortAt - a.sortAt)
          .map((appointment) => ({
            id: `payment-${appointment.id}`,
            patientId: appointment.patientId,
            name: appointment.patientName,
            photoUrl: appointment.patientPhoto,
            kind: "payment" as const,
            consultation: null,
            laboratory: null,
            date: appointment.date,
            time: appointment.time,
            doctor: appointment.doctor,
            amount: netAmountOf(
              appointment.billedTotal,
              appointment.discountAmount,
            ),
            discountText: formatDiscountLine(
              appointment.discountType,
              appointment.billedTotal,
              appointment.discountAmount,
              t,
            ),
            paymentStatus: appointment.paymentStatus,
          }));

        if (activeRef.current) {
          setUpcomingAppointments(upcomingMapped);
          setNotifications(notificationsList);
          setPendingBilling(pendingBillingCard);
          setUnreadCount(unreadCountData.notifications);
          setUnreadMessageCount(unreadCountData.messages);
          setDependentAppointmentActivity(dependentAppointments);
          setDependentPaymentActivity(dependentPayments);
          setError("");
        }
      } catch {
        if (activeRef.current) {
          // A failed fetch surfaces the platform's own wording here -
          // "Network request failed", java.net.UnknownHostException and the
          // like - which means nothing to a patient. Every server-supplied
          // message is already handled above, so the badge keeps the
          // plain-language line the rest of the app uses.
          setError(t("common.networkError"));
        }
      }
    },
    [t],
  );

  useEffect(() => {
    if (!isFocused) return;

    activeRef.current = true;

    const token = (globalThis as any)?.apiToken as string | undefined;
    if (!token) {
      setError(t("common.loginAgain"));
      return () => {
        activeRef.current = false;
      };
    }

    loadDashboard(token);
    loadPatientName(token);
    loadQueue(token);

    // Reverb does the real work now; this poll is only a safety net for a
    // dropped socket, so it can afford to be slow.
    const intervalId = setInterval(() => {
      loadQueue(token);
    }, 60000);

    const userId = (globalThis as any)?.currentUser?.user_id;
    const unsubscribers = [
      // Queue position / status changes - drives the "In Queue" state.
      // `queue.display` is public, so every queue change arrives without a
      // channel subscription of our own.
      subscribeRealtime("queue.display", "queue.updated", () => {
        void loadQueue(token);
      }),
      // Appointment status changes (confirmed, awaiting_payment, cancelled).
      subscribeRealtime(
        "private-appointments.all",
        "appointment.updated",
        () => {
          void loadDashboard(token);
          void loadQueue(token);
        },
      ),
      // A payment landing (or any other notification) rewrites the
      // appointment and its transaction, so the whole dashboard is re-read
      // rather than guessed at from the payload.
      ...(userId
        ? [
            subscribeRealtime(
              `private-notifications.${userId}`,
              "notification.new",
              () => {
                void loadDashboard(token);
                void loadQueue(token);
              },
            ),
          ]
        : []),
    ];

    return () => {
      activeRef.current = false;
      clearInterval(intervalId);
      unsubscribers.forEach((unsubscribe) => unsubscribe());
    };
  }, [isFocused, loadDashboard, loadPatientName, loadQueue]);

  // The profile screen broadcasts the new avatar right after an upload, so the
  // header reflects it without waiting for the next GET /user.
  useEffect(() => {
    return subscribeProfileImage((uri) => setPatientPhoto(uri ?? ""));
  }, []);

  // ── Spoken queue announcements ──
  // The card above already tracks the patient's own queues, so this only reads
  // them out - once per change, and only while this screen is the one on show.
  // Both lines are spoken, one after the other. Speech needs the app running;
  // the FCM push covers the app-closed case.
  useSpokenQueueAnnouncements(queueStatus, labQueueStatus, isFocused);

  const handleRefresh = useCallback(async () => {
    const token = (globalThis as any)?.apiToken as string | undefined;
    if (!token) {
      setError(t("common.loginAgain"));
      return;
    }
    setRefreshing(true);
    await Promise.all([
      loadDashboard(token),
      loadPatientName(token),
      loadQueue(token),
    ]);
    setRefreshing(false);
  }, [loadDashboard, loadPatientName, loadQueue]);

  const nextAppt = upcomingAppointments[0];
  const notificationPreview = notifications.slice(
    0,
    NOTIFICATION_PREVIEW_COUNT,
  );

  // Everything a dependent has going on today, their queues first.
  const dependentActivity = React.useMemo<DependentActivity[]>(
    () => [
      ...dependentQueueActivity,
      ...dependentAppointmentActivity,
      ...dependentPaymentActivity,
    ],
    [
      dependentQueueActivity,
      dependentAppointmentActivity,
      dependentPaymentActivity,
    ],
  );

  const cardState = React.useMemo((): StatusCardState => {
    // Priority 1: a live queue. When both lines are running, each gets a half
    // of the card so the laboratory wait cannot hide the consultation one.
    if (queueStatus && labQueueStatus) {
      return {
        type: "queues",
        consultation: {
          queueCode: queueStatus.queueCode,
          position: queueStatus.position,
          status: queueStatus.status,
          remarks: queueStatus.remarks,
        },
        laboratory: {
          queueCode: labQueueStatus.queueCode,
          position: labQueueStatus.position,
          status: labQueueStatus.status,
          remarks: labQueueStatus.remarks,
        },
      };
    }

    // Only one line running - consultation if they are on it, otherwise the
    // laboratory, so a patient waiting on the lab alone still sees their code.
    const activeQueue = queueStatus ?? labQueueStatus;
    if (activeQueue) {
      return {
        type: "queue",
        line: queueStatus ? "consultation" : "laboratory",
        queueCode: activeQueue.queueCode,
        doctorName: activeQueue.doctor,
        position: activeQueue.position,
        status: activeQueue.status,
        estimatedWaitMinutes: activeQueue.estimatedWaitMinutes,
        remarks: activeQueue.remarks,
      };
    }

    // Priority 2: Future confirmed scheduled appointment
    if (nextAppt && nextAppt.statusRaw === "confirmed") {
      return {
        type: "appointment",
        date: nextAppt.date,
        time: nextAppt.time,
        doctorName: nextAppt.doctor,
      };
    }

    // Priority 3: Awaiting_payment with pending payment
    if (pendingBilling.value !== "_ _") {
      return {
        type: "payment",
        totalFee: pendingBilling.value,
        doctorInfo: pendingBilling.sub,
        discountText: pendingBilling.discountText,
        paymentStatus: pendingBilling.paymentStatus,
      };
    }

    return { type: "empty" };
  }, [queueStatus, labQueueStatus, nextAppt, pendingBilling]);

  const cardAction = React.useMemo(() => {
    if (cardState.type === "queue" || cardState.type === "queues") {
      return () => router.push("/screenviews/(tabs)/queue" as any);
    }
    if (cardState.type === "appointment") {
      return () => router.push("/screenviews/(tabs)/appointments" as any);
    }
    if (cardState.type === "payment") {
      return () => router.push("/screenviews/(tabs)/records" as any);
    }
    // Nothing going on - invite the patient to book instead of a dead end.
    return () => router.push("/screenviews/booking" as any);
  }, [cardState, router]);

  // The laboratory half opens the same screen on its Laboratory tab.
  const cardActionAlt = React.useMemo(() => {
    if (cardState.type !== "queues") {
      return undefined;
    }

    return () =>
      router.push({
        pathname: "/screenviews/(tabs)/queue",
        params: { tab: "laboratory" },
      } as any);
  }, [cardState, router]);

  const currentHour = new Date().getHours();
  const getGreeting = () => {
    if (currentHour < 12) return t("dashboard.greeting.morning");
    if (currentHour < 18) return t("dashboard.greeting.afternoon");
    return t("dashboard.greeting.evening");
  };

  const hasPendingBalance = pendingBilling.value !== "_ _";

  // ── Custom header (greeting + chat + notifications) ──
  // Lives inside AppScreen's header slot. AppScreen owns the safe area and the
  // green background, so this only draws its contents.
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
      {/* --- avatar + name are one tappable block that opens the profile tab --- */}
      <Pressable
        style={({ pressed }) => [
          styles.headerProfileBtn,
          pressed && { opacity: 0.85 },
        ]}
        onPress={() => router.push("/screenviews/(tabs)/profile" as any)}
      >
        <View style={styles.headerAvatar}>
          {patientPhoto ? (
            <Image
              source={{ uri: patientPhoto }}
              style={styles.headerAvatarImage}
            />
          ) : (
            <Text style={styles.headerAvatarText}>
              {patientInitials((globalThis as any)?.currentUser)}
            </Text>
          )}
        </View>
        <View style={styles.headerNameCol}>
          <View style={styles.headerGreetingRow}>
            <Ionicons
              name={getGreetingIcon(currentHour)}
              size={14}
              color="rgba(255,255,255,0.85)"
            />
            <Text style={styles.headerGreetingLine}>{getGreeting()},</Text>
          </View>
          {/* --- forced onto a single line: long full names shrink to fit --- */}
          <Text
            style={styles.headerPatientName}
            numberOfLines={1}
            adjustsFontSizeToFit
            minimumFontScale={0.6}
          >
            {patientName || t("dashboard.patient")}
          </Text>
          <Text style={styles.headerWelcomeText}>{t("dashboard.welcome")}</Text>
        </View>
      </Pressable>
      <View style={styles.notifBtnWrap}>
        {/* The chat entry point, beside the notifications button for one-tap reach. */}
        <Pressable
          style={({ pressed }) => [
            styles.notifBtn,
            pressed && { opacity: 0.8 },
          ]}
          onPress={() => router.push("/screenviews/chat" as any)}
        >
          <Ionicons
            name="chatbubble-ellipses-outline"
            size={19}
            color={T.white}
          />
          {unreadMessageCount > 0 && (
            <View style={styles.notifBadge}>
              <Text style={styles.notifBadgeText}>
                {unreadMessageCount > 99 ? "99+" : unreadMessageCount}
              </Text>
            </View>
          )}
        </Pressable>
        <Pressable style={styles.notifBtn} onPress={openNotificationsModal}>
          <Ionicons name="notifications-outline" size={19} color={T.white} />
          {unreadCount > 0 && (
            <View style={styles.notifBadge}>
              <Text style={styles.notifBadgeText}>
                {unreadCount > 99 ? "99+" : unreadCount}
              </Text>
            </View>
          )}
        </Pressable>
      </View>
    </View>
  );

  return (
    <AppScreen
      header={headerContent}
      contentStyle={styles.screenContent}
      refreshControl={
        <RefreshControl
          refreshing={refreshing}
          onRefresh={handleRefresh}
          tintColor={T.green700}
          colors={[T.green700]}
        />
      }
    >
      {error ? (
        <View style={[styles.messageBadge, styles.messageBadgeError]}>
          <Ionicons name="alert-circle" size={14} color={T.red700} />
          <Text style={[styles.messageBadgeText, { color: T.red700 }]}>
            {error}
          </Text>
        </View>
      ) : null}

      {/* ── Status Card ── */}
      <StatusCard
        state={cardState}
        delay={30}
        onPress={cardAction}
        onPressAlt={cardActionAlt}
      />

      {/* ── Dependents ── */}
      {dependentActivity.length > 0 ? (
        <View style={styles.dependentSection}>
          {dependentActivity.slice(0, 3).map((item, idx) => (
            <DependentActivityCard
              key={item.id}
              item={item}
              delay={50 + idx * 15}
              onPress={() =>
                router.push("/screenviews/(tabs)/dependents" as any)
              }
            />
          ))}

          {dependentActivity.length > 1 ? (
            <Pressable
              onPress={() =>
                router.push("/screenviews/(tabs)/dependents" as any)
              }
              style={({ pressed }) => [
                styles.dependentSeeAll,
                pressed && { opacity: 0.7 },
              ]}
            >
              <Text style={styles.seeAllText}>
                {t("dashboard.seeAllDependents")}
              </Text>
              <Ionicons name="chevron-forward" size={15} color={T.green700} />
            </Pressable>
          ) : null}
        </View>
      ) : null}

      {/* ── Quick Stats ── */}
      <View style={styles.infoRow}>
        <InfoCard
          icon="calendar-outline"
          label={t("dashboard.stat.upcoming")}
          value={nextAppt ? nextAppt.date : t("dashboard.none")}
          sub={
            nextAppt
              ? `${nextAppt.time} · ${nextAppt.doctor}`
              : t("dashboard.nothingScheduled")
          }
          delay={65}
          tint={TINTS.green}
          onPress={() => router.push("/screenviews/appointments" as any)}
        />
        <InfoCard
          icon="wallet-outline"
          label={t("dashboard.stat.balance")}
          value={hasPendingBalance ? pendingBilling.value : "P 0.00"}
          sub={
            hasPendingBalance
              ? t("dashboard.stat.due")
              : t("dashboard.stat.settled")
          }
          delay={80}
          tint={hasPendingBalance ? TINTS.red : TINTS.green}
          onPress={() => router.push("/screenviews/transactions" as any)}
        />
      </View>

      {/* ── Quick Actions ── */}
      <AnimatedCard delay={120} style={styles.actionSection}>
        <Text style={styles.actionSectionTitle}>
          {t("dashboard.actions.title")}
        </Text>
        <View style={styles.actionGrid}>
          <ActionTile
            icon="calendar-outline"
            title={t("dashboard.actions.bookAppointment")}
            subtitle={t("dashboard.actions.bookAppointmentSub")}
            delay={140}
            tint={TINTS.green}
            onPress={() => router.push("/screenviews/booking" as any)}
          />
          <ActionTile
            icon="calendar-number-outline"
            title={t("dashboard.actions.appointments")}
            subtitle={t("dashboard.actions.appointmentsSub")}
            delay={160}
            tint={TINTS.green}
            onPress={() => router.push("/screenviews/appointments" as any)}
          />
          <ActionTile
            icon="receipt-outline"
            title={t("dashboard.actions.transactions")}
            subtitle={t("dashboard.actions.transactionsSub")}
            delay={180}
            tint={TINTS.green}
            onPress={() => router.push("/screenviews/transactions" as any)}
          />
          <ActionTile
            icon="folder-open-outline"
            title={t("dashboard.actions.records")}
            subtitle={t("dashboard.actions.recordsSub")}
            delay={200}
            tint={TINTS.green}
            onPress={() => router.push("/screenviews/records" as any)}
          />
        </View>
      </AnimatedCard>

      <Modal
        visible={notificationsOpen}
        transparent
        animationType="fade"
        onRequestClose={() => setNotificationsOpen(false)}
      >
        <Pressable
          style={styles.notifDropdownBackdrop}
          onPress={() => setNotificationsOpen(false)}
        />
        <View style={styles.notifDropdownWrap}>
          <View style={styles.notifDropdownCard}>
            <View style={styles.notifDropdownHeader}>
              <View>
                <Text style={styles.notifDropdownTitle}>
                  {t("dashboard.notifications")}
                </Text>
                <Text style={styles.notifDropdownSubtitle}>
                  {t("dashboard.notifications.latest", {
                    count: NOTIFICATION_PREVIEW_COUNT,
                  })}
                </Text>
              </View>
              <Pressable
                onPress={() => setNotificationsOpen(false)}
                style={({ pressed }) => [
                  styles.notifDropdownClose,
                  pressed && { opacity: 0.75 },
                ]}
              >
                <Ionicons name="close" size={16} color={T.slate600} />
              </Pressable>
            </View>

            <ScrollView
              style={styles.notifDropdownScroll}
              contentContainerStyle={styles.notifDropdownContent}
              showsVerticalScrollIndicator={false}
            >
              {notificationPreview.length > 0 ? (
                notificationPreview.map((item) => {
                  const target = notificationScreenRoute(item);
                  return (
                    <NotifRow
                      key={item.id}
                      type={item.type}
                      title={translateAutoText(item.title, language)}
                      body={translateAutoText(item.body, language)}
                      meta={formatNotificationTimestamp(item.createdAt)}
                      isRead={item.isRead}
                      onPress={
                        target
                          ? () => {
                              setNotificationsOpen(false);
                              router.push(target as any);
                            }
                          : undefined
                      }
                    />
                  );
                })
              ) : (
                <View style={styles.notifEmptyState}>
                  <Ionicons
                    name="notifications-off-outline"
                    size={22}
                    color={T.slate400}
                  />
                  <Text style={styles.notifEmptyTitle}>
                    {t("dashboard.notifications.empty")}
                  </Text>
                  <Text style={styles.notifEmptyText}>
                    {t("dashboard.notifications.emptyHint")}
                  </Text>
                </View>
              )}
            </ScrollView>

            <View style={styles.notifDropdownFooter}>
              <Pressable
                style={({ pressed }) => [
                  styles.notifSeeMoreBtn,
                  pressed && { opacity: 0.9 },
                ]}
                onPress={() => {
                  setNotificationsOpen(false);
                  router.push("/screenviews/notifications" as any);
                }}
              >
                <Text style={styles.notifSeeMoreText}>
                  {t("dashboard.seeMore")}
                </Text>
                <Ionicons name="arrow-forward" size={14} color={T.green700} />
              </Pressable>

              {/* Explicit sweep: nothing is marked read just by opening the
                  dropdown, so the badges only clear when the patient asks. */}
              {unreadCount > 0 ? (
                <Pressable
                  style={({ pressed }) => [
                    styles.notifMarkAllBtn,
                    pressed && { opacity: 0.7 },
                  ]}
                  onPress={markAllNotificationsRead}
                >
                  <Ionicons
                    name="checkmark-done-outline"
                    size={14}
                    color={T.green700}
                  />
                  <Text style={styles.notifMarkAllText}>
                    {t("dashboard.notifications.markAll")}
                  </Text>
                </Pressable>
              ) : null}
            </View>
          </View>
        </View>
      </Modal>
    </AppScreen>
  );
}

// ─── Styles ───────────────────────────────────────────────────────────────────
const styles = StyleSheet.create({
  // The RefreshControl lives on this screen's own RefreshControl prop, but
  // AppScreen owns the ScrollView. To keep pull-to-refresh, AppScreen's
  // ScrollView forwards the RefreshControl via its contentStyle children —
  // see the note in the body. The padding below is what AppScreen applies on
  // top of its own defaults.
  screenContent: {
    paddingBottom: 28,
  },

  // ── Header (rendered inside AppScreen's header slot) ──
  headerRow: {
    flexDirection: "row",
    alignItems: "flex-start",
    justifyContent: "space-between",
    position: "relative",
    zIndex: 1,
  },
  // Zoomed background seal on the right of the header. Negative top/right push
  // the image outside the header, and AppScreen's header clips it, so only the
  // bottom-left of the seal stays visible. Raise `top` towards 0 to reveal more
  // of the seal, or lower `opacity` to fade it further.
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
  // --- constrains/shrinks the name column so it shares the row with the
  // notif button instead of assuming full width ---
  headerNameCol: {
    flex: 1,
    marginRight: 14,
  },
  // Tappable avatar + name block on the left of the header.
  headerProfileBtn: {
    flex: 1,
    flexDirection: "row",
    alignItems: "center",
    gap: 12,
  },
  headerAvatar: {
    width: 52,
    height: 52,
    borderRadius: 26,
    backgroundColor: "rgba(255,255,255,0.18)",
    borderWidth: 1.5,
    borderColor: "rgba(255,255,255,0.4)",
    alignItems: "center",
    justifyContent: "center",
    overflow: "hidden",
  },
  headerAvatarImage: {
    width: "100%",
    height: "100%",
    borderRadius: 26,
  },
  headerAvatarText: {
    fontSize: 18,
    fontWeight: "800",
    color: T.white,
  },
  headerGreetingRow: {
    flexDirection: "row",
    alignItems: "center",
    gap: 5,
  },
  headerGreetingLine: {
    fontSize: 13,
    fontWeight: "500",
    color: "rgba(255,255,255,0.75)",
    lineHeight: 18,
  },
  headerPatientName: {
    fontSize: 25,
    fontWeight: "800",
    fontFamily: "serif",
    color: T.white,
    letterSpacing: 0.2,
    lineHeight: 30,
    marginTop: 3,
  },
  headerWelcomeText: {
    fontSize: 12,
    fontWeight: "400",
    color: "rgba(255,255,255,0.7)",
    marginTop: 6,
    lineHeight: 16,
  },
  notifBtnWrap: {
    flexDirection: "row",
    alignItems: "center",
    gap: 8,
    marginTop: 4,
  },
  notifBtn: {
    width: 42,
    height: 42,
    borderRadius: 21,
    // Slightly stronger glass fill so the icon buttons read clearly against
    // the green header without turning into solid white chips.
    backgroundColor: "rgba(255,255,255,0.22)",
    borderWidth: 1,
    borderColor: "rgba(255,255,255,0.38)",
    alignItems: "center",
    justifyContent: "center",
  },
  notifBadge: {
    position: "absolute",
    top: -2,
    right: -2,
    backgroundColor: "#ef4444",
    borderRadius: 8,
    minWidth: 16,
    height: 16,
    alignItems: "center",
    justifyContent: "center",
    paddingHorizontal: 3,
  },
  notifBadgeText: {
    fontSize: 9,
    fontWeight: "800",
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
    marginBottom: 10,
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

  // ── Hero status card ──
  heroCardWrap: {
    marginBottom: 16,
    marginTop: 6,
  },
  heroCard: {
    borderRadius: 20,
    overflow: "hidden",
    backgroundColor: T.white,
    shadowColor: T.slate900,
    shadowOffset: { width: 0, height: 4 },
    shadowOpacity: 0.08,
    shadowRadius: 12,
    elevation: 3,
    minHeight: 210,
    justifyContent: "center",
  },
  heroImage: {
    ...ABSOLUTE_FILL,
  },
  heroOverlay: {
    ...ABSOLUTE_FILL,
    backgroundColor: T.white,
    opacity: 0.86,
  },
  heroContent: {
    padding: 18,
  },
  heroEyebrowRow: {
    flexDirection: "row",
    alignItems: "center",
    gap: 6,
    marginBottom: 10,
  },
  heroEyebrowDot: {
    width: 6,
    height: 6,
    borderRadius: 3,
    backgroundColor: T.green700,
  },
  heroEyebrowText: {
    fontSize: 10,
    fontWeight: "800",
    letterSpacing: 1,
    textTransform: "uppercase",
    color: T.green700,
    flexShrink: 1,
  },
  heroNumber: {
    fontSize: 40,
    fontWeight: "800",
    fontFamily: "serif",
    color: T.green700,
    letterSpacing: 0.5,
    marginBottom: 8,
  },
  heroNumberSmall: {
    fontSize: 26,
    lineHeight: 32,
  },
  heroPillRow: {
    flexDirection: "row",
    alignItems: "center",
    flexWrap: "wrap",
    gap: 6,
    marginBottom: 12,
  },
  heroPositionBadge: {
    alignSelf: "flex-start",
    borderRadius: 999,
    paddingHorizontal: 10,
    paddingVertical: 5,
    backgroundColor: T.green700,
  },
  heroPositionBadgeText: {
    fontSize: 13,
    fontWeight: "800",
    color: T.white,
  },
  heroStatusPill: {
    alignSelf: "flex-start",
    flexDirection: "row",
    alignItems: "center",
    gap: 5,
    borderRadius: 999,
    borderWidth: 1,
    paddingHorizontal: 9,
    paddingVertical: 4,
  },
  heroStatusDot: {
    width: 6,
    height: 6,
    borderRadius: 3,
  },
  heroStatusPillText: {
    fontSize: 13,
    fontWeight: "800",
    letterSpacing: 0.3,
  },
  // Status pill + the reason under it, for skipped / on-hold entries.
  statusWithReason: {
    alignSelf: "flex-start",
    alignItems: "flex-start",
    gap: 3,
    maxWidth: "100%",
  },
  statusWithReasonCompact: {
    alignItems: "flex-start",
    gap: 2,
    maxWidth: "100%",
  },
  statusReason: {
    fontSize: 13,
    lineHeight: 17,
    fontWeight: "600",
    color: T.slate600,
  },
  statusReasonCompact: {
    fontSize: 12,
    lineHeight: 15,
    fontWeight: "600",
    color: T.slate600,
  },
  heroDiscountBlock: {
    marginBottom: 10,
  },
  heroDiscount: {
    fontSize: 14,
    lineHeight: 20,
    fontWeight: "700",
    color: T.amber700,
  },
  heroPaymentPill: {
    alignSelf: "flex-start",
    flexDirection: "row",
    alignItems: "center",
    gap: 5,
    borderRadius: 999,
    borderWidth: 1,
    paddingHorizontal: 10,
    paddingVertical: 5,
  },
  heroPaymentPillText: {
    fontSize: 12,
    fontWeight: "700",
    letterSpacing: 0.1,
  },
  heroFactRow: {
    flexDirection: "row",
    alignItems: "center",
    flexWrap: "wrap",
    gap: 14,
    marginBottom: 12,
  },
  heroFact: {
    flexDirection: "row",
    alignItems: "center",
    gap: 5,
    flexShrink: 1,
  },
  heroFactText: {
    fontSize: 13,
    fontWeight: "700",
    color: T.slate800,
  },
  heroMeta: {
    fontSize: 12,
    lineHeight: 17,
    color: T.slate600,
    marginBottom: 12,
  },
  heroDivider: {
    height: 1,
    backgroundColor: "rgba(15,23,42,0.08)",
    marginBottom: 12,
  },
  heroFooter: {
    fontSize: 12,
    lineHeight: 17,
    color: T.slate600,
  },
  heroSplitRow: {
    flexDirection: "row",
    gap: 12,
    marginBottom: 12,
  },
  heroHalf: {
    flex: 1,
    borderRadius: 16,
    borderWidth: 1,
    borderColor: T.slate200,
    backgroundColor: "rgba(255,255,255,0.75)",
    paddingVertical: 12,
    paddingHorizontal: 12,
    gap: 6,
  },
  heroHalfLabel: {
    fontSize: 10,
    fontWeight: "700",
    letterSpacing: 0.6,
    textTransform: "uppercase",
    color: T.slate500,
  },
  heroHalfCode: {
    fontSize: 18,
    fontWeight: "800",
    fontFamily: "serif",
    color: T.green700,
  },
  heroPositionBadgeCompact: {
    alignSelf: "flex-start",
    borderRadius: 999,
    paddingHorizontal: 8,
    paddingVertical: 3,
    backgroundColor: T.green700,
  },
  heroPositionBadgeTextCompact: {
    fontSize: 12,
    fontWeight: "800",
    color: T.white,
  },
  heroStatusPillCompact: {
    alignSelf: "flex-start",
    flexDirection: "row",
    alignItems: "center",
    gap: 4,
    borderRadius: 999,
    borderWidth: 1,
    paddingHorizontal: 7,
    paddingVertical: 3,
  },
  heroStatusDotCompact: {
    width: 5,
    height: 5,
    borderRadius: 2.5,
  },
  heroStatusPillTextCompact: {
    fontSize: 12,
    fontWeight: "800",
    letterSpacing: 0.2,
  },

  // ── Info / Stat Cards ──
  infoRow: {
    flexDirection: "row",
    gap: 10,
    marginBottom: 18,
    alignItems: "stretch",
  },
  infoCard: {
    flex: 1,
  },
  infoCardInner: {
    flex: 1,
    backgroundColor: T.white,
    borderRadius: 18,
    padding: 14,
    borderWidth: 1,
    borderColor: T.slate200,
    shadowColor: T.slate900,
    shadowOffset: { width: 0, height: 2 },
    shadowOpacity: 0.06,
    shadowRadius: 8,
    elevation: 2,
    alignItems: "flex-start",
    justifyContent: "space-between",
    minHeight: 118,
  },
  infoCardTop: {
    width: "100%",
  },
  infoCardBottom: {
    width: "100%",
  },
  infoIconCircle: {
    width: 34,
    height: 34,
    borderRadius: 11,
    alignItems: "center",
    justifyContent: "center",
    marginBottom: 10,
  },
  infoLabel: {
    fontSize: 9,
    fontWeight: "700",
    color: T.slate400,
    letterSpacing: 0.4,
    marginBottom: 5,
    lineHeight: 12,
  },
  infoValue: {
    fontSize: 18,
    fontWeight: "800",
    fontFamily: "serif",
    lineHeight: 22,
    marginBottom: 2,
  },
  infoSub: {
    fontSize: 9,
    color: T.slate500,
    lineHeight: 13,
  },

  // ── Action Grid ──
  actionSection: {
    marginBottom: 20,
  },
  actionSectionTitle: {
    fontSize: 15,
    fontWeight: "700",
    color: T.slate800,
    marginBottom: 14,
    letterSpacing: 0.1,
  },
  actionGrid: {
    flexDirection: "row",
    flexWrap: "wrap",
    gap: 12,
  },
  actionTile: {
    width: "47.5%",
  },
  actionTileInner: {
    backgroundColor: T.white,
    borderRadius: 20,
    padding: 16,
    borderWidth: 1,
    borderColor: T.slate200,
    shadowColor: T.slate900,
    shadowOffset: { width: 0, height: 2 },
    shadowOpacity: 0.05,
    shadowRadius: 8,
    elevation: 2,
    minHeight: 150,
  },
  actionTileTop: {
    flexDirection: "row",
    alignItems: "flex-start",
    justifyContent: "space-between",
    marginBottom: 12,
  },
  actionIconCircle: {
    width: 46,
    height: 46,
    borderRadius: 15,
    alignItems: "center",
    justifyContent: "center",
  },
  actionArrow: {
    width: 27,
    height: 27,
    borderRadius: 14,
    alignItems: "center",
    justifyContent: "center",
  },
  actionTitle: {
    fontSize: 14,
    fontWeight: "700",
    color: T.slate800,
    marginBottom: 5,
    lineHeight: 18,
  },
  actionSubtitle: {
    fontSize: 10,
    color: T.slate500,
    lineHeight: 15,
  },

  // ── Section Card ──
  sectionBadge: {
    borderRadius: 6,
    paddingHorizontal: 8,
    paddingVertical: 3,
  },
  sectionBadgeText: {
    fontSize: 9,
    fontWeight: "800",
    letterSpacing: 0.5,
    textTransform: "uppercase",
  },
  dependentSection: {
    marginBottom: 8,
  },
  dependentSeeAll: {
    flexDirection: "row",
    alignItems: "center",
    justifyContent: "flex-end",
    gap: 4,
    paddingVertical: 6,
    paddingHorizontal: 14,
  },
  seeAllText: {
    fontSize: 12,
    fontWeight: "700",
    color: T.green700,
  },

  // ── Dependent activity card ──
  dependentCardWrap: {
    marginTop: 12,
    marginBottom: 6,
  },
  dependentCard: {
    borderRadius: 16,
    borderWidth: 1,
    borderColor: T.slate200,
    backgroundColor: T.white,
    padding: 14,
  },
  dependentNameRow: {
    flexDirection: "row",
    alignItems: "center",
    justifyContent: "space-between",
    gap: 6,
  },
  dependentTags: {
    flexDirection: "row",
    alignItems: "center",
    gap: 6,
    flexShrink: 0,
  },
  dependentTopLabel: {
    fontSize: 9,
    fontWeight: "800",
    letterSpacing: 0.8,
    textTransform: "uppercase",
    color: T.slate400,
  },
  dependentHeader: {
    flexDirection: "row",
    alignItems: "center",
    gap: 10,
    marginBottom: 10,
  },
  dependentAvatar: {
    width: 42,
    height: 42,
    borderRadius: 21,
    backgroundColor: T.green100,
    alignItems: "center",
    justifyContent: "center",
    overflow: "hidden",
    flexShrink: 0,
  },
  dependentAvatarImage: {
    width: "100%",
    height: "100%",
  },
  dependentHeaderText: {
    flex: 1,
  },
  dependentName: {
    fontSize: 15,
    fontWeight: "800",
    color: T.slate800,
    flexShrink: 1,
  },
  dependentKind: {
    fontSize: 10,
    fontWeight: "600",
    color: T.slate500,
    marginTop: 2,
  },
  dependentBottomRow: {
    flexDirection: "row",
    alignItems: "center",
    justifyContent: "space-between",
    gap: 8,
    borderTopWidth: 1,
    borderTopColor: T.slate100,
    paddingTop: 10,
  },
  dependentCode: {
    fontSize: 18,
    fontWeight: "800",
    fontFamily: "serif",
    color: T.green700,
    letterSpacing: 0.4,
    flexShrink: 1,
  },
  dependentDoctor: {
    fontSize: 12,
    fontWeight: "600",
    color: T.green500,
    textAlign: "right",
    flexShrink: 1,
  },
  dependentDiscount: {
    marginTop: 6,
    fontSize: 13,
    lineHeight: 18,
    fontWeight: "700",
    color: T.amber700,
  },
  dependentPillRow: {
    marginTop: 8,
  },
  dependentSplitRow: {
    flexDirection: "row",
    gap: 10,
    borderTopWidth: 1,
    borderTopColor: T.slate100,
    paddingTop: 10,
  },
  dependentHalf: {
    flex: 1,
    borderRadius: 14,
    borderWidth: 1,
    borderColor: T.slate200,
    backgroundColor: T.slate50,
    padding: 12,
    gap: 4,
  },
  dependentHalfLabel: {
    fontSize: 9,
    fontWeight: "700",
    letterSpacing: 0.6,
    textTransform: "uppercase",
    color: T.slate500,
  },
  dependentHalfCode: {
    fontSize: 16,
    fontWeight: "800",
    fontFamily: "serif",
    color: T.green700,
    marginBottom: 2,
  },

  // ── Notification Row ──
  notifRow: {
    flexDirection: "row",
    alignItems: "flex-start",
    paddingHorizontal: 18,
    paddingVertical: 14,
    borderBottomWidth: StyleSheet.hairlineWidth,
    borderBottomColor: T.slate100,
    gap: 12,
  },
  notifIconWrap: {
    width: 36,
    height: 36,
    borderRadius: 11,
    alignItems: "center",
    justifyContent: "center",
    flexShrink: 0,
    marginTop: 1,
  },
  notifBody: {
    flex: 1,
  },
  notifTitleRow: {
    flexDirection: "row",
    alignItems: "center",
    gap: 6,
  },
  notifTitle: {
    fontSize: 12,
    fontWeight: "700",
    color: T.slate800,
    marginBottom: 3,
  },
  notifUnreadDot: {
    width: 6,
    height: 6,
    borderRadius: 3,
    backgroundColor: "#ef4444",
    marginBottom: 3,
  },
  notifText: {
    fontSize: 10,
    color: T.slate500,
    lineHeight: 15,
  },
  notifMeta: {
    fontSize: 10,
    color: T.slate400,
    marginTop: 7,
  },
  notifDropdownBackdrop: {
    ...ABSOLUTE_FILL,
    backgroundColor: "rgba(15,23,42,0.18)",
  },
  notifDropdownWrap: {
    position: "absolute",
    top: 86,
    left: 14,
    right: 14,
    alignItems: "flex-end",
  },
  notifDropdownCard: {
    width: "100%",
    maxWidth: 360,
    backgroundColor: T.white,
    borderRadius: 22,
    borderWidth: 1,
    borderColor: T.slate200,
    shadowColor: T.slate900,
    shadowOffset: { width: 0, height: 10 },
    shadowOpacity: 0.14,
    shadowRadius: 18,
    elevation: 8,
    overflow: "hidden",
  },
  notifDropdownHeader: {
    paddingHorizontal: 18,
    paddingVertical: 16,
    borderBottomWidth: 1,
    borderBottomColor: T.slate100,
    flexDirection: "row",
    alignItems: "center",
    justifyContent: "space-between",
    gap: 12,
  },
  notifDropdownTitle: {
    fontSize: 14,
    fontWeight: "700",
    color: T.slate800,
  },
  notifDropdownSubtitle: {
    fontSize: 11,
    color: T.slate500,
    marginTop: 3,
  },
  notifDropdownClose: {
    width: 30,
    height: 30,
    borderRadius: 15,
    backgroundColor: T.slate50,
    alignItems: "center",
    justifyContent: "center",
  },
  notifDropdownScroll: {
    maxHeight: 360,
  },
  notifDropdownContent: {
    paddingBottom: 6,
  },
  notifDropdownFooter: {
    paddingHorizontal: 18,
    paddingVertical: 16,
    borderTopWidth: 1,
    borderTopColor: T.slate100,
    gap: 10,
  },
  notifMarkAllBtn: {
    flexDirection: "row",
    alignItems: "center",
    justifyContent: "center",
    gap: 5,
    paddingVertical: 4,
  },
  notifMarkAllText: {
    fontSize: 12,
    fontWeight: "800",
    color: T.green700,
  },
  notifSeeMoreBtn: {
    borderRadius: 14,
    borderWidth: 1,
    borderColor: "rgba(21,128,61,0.20)",
    backgroundColor: "rgba(22,163,74,0.08)",
    paddingHorizontal: 14,
    paddingVertical: 13,
    flexDirection: "row",
    alignItems: "center",
    justifyContent: "center",
    gap: 8,
  },
  notifSeeMoreText: {
    fontSize: 12,
    fontWeight: "700",
    color: T.green700,
  },
  notifEmptyState: {
    alignItems: "center",
    justifyContent: "center",
    paddingHorizontal: 24,
    paddingVertical: 30,
  },
  notifEmptyTitle: {
    fontSize: 13,
    fontWeight: "700",
    color: T.slate700,
    marginTop: 12,
    marginBottom: 5,
  },
  notifEmptyText: {
    fontSize: 11,
    color: T.slate500,
    lineHeight: 16,
    textAlign: "center",
  },
});
