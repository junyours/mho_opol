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
import {
  DateRangeFilter,
  EMPTY_DATE_RANGE,
  inDateRange,
  isDateRangeActive,
  type DateRange,
} from "@/components/date-range-filter";
import { DocumentModal } from "@/components/document-modal";
import { paymentReceiptDoc, type PrintDoc } from "@/lib/print-docs";
import { useI18n, type TranslationKey } from "@/lib/i18n";

const T = {
  green600: "#16A34A",
  green700: "#15803D",
  green100: "rgba(34,197,94,0.12)",
  amber700: "#b45309",
  amber100: "rgba(245,158,11,0.12)",
  red700: "#b91c1c",
  red100: "rgba(239,68,68,0.12)",
  slate50: "#f8fafc",
  slate100: "#f1f5f9",
  slate200: "#e2e8f0",
  slate500: "#64748b",
  slate600: "#475569",
  slate700: "#334155",
  slate800: "#1e293b",
  white: "#ffffff",
};

// --- Top-level tabs: Pending Payment / Transaction History ---
type TopTabKey = "pending" | "history";

const TOP_TABS: { key: TopTabKey; labelKey: TranslationKey }[] = [
  { key: "pending", labelKey: "transactions.tab.pending" },
  { key: "history", labelKey: "transactions.tab.history" },
];

// The list opens on the ten newest transactions; "Load more" pulls the next
// ten.
const TXN_PAGE_SIZE = 10;

type AnimatedCardProps = {
  children: ReactNode;
  delay?: number;
  style?: StyleProp<ViewStyle>;
};

type TransactionItem = {
  id: string;
  /** The visit this bill belongs to, so one bill is never listed twice. */
  appointmentId: string;
  dateKey: string;
  date: string;
  patientName: string;
  /** True when the appointment belongs to one of the patient's dependents. */
  isDependent: boolean;
  doctor: string;
  services: string;
  /** Service lines with their prices, for the printable receipt. */
  serviceLines: { name: string; price: number }[];
  typeKey: TranslationKey;
  paymentStatus: string;
  amount: number;
  discountAmount: number;
  discountType: string;
  net: number;
  moneyPaid: number;
  moneyChange: number;
  referenceNumber: string;
  paymentMode: string;
  reason: string;
  /** Display form of the appointment status, e.g. "Completed". */
  appointmentStatus: string;
  /**
   * Raw appointment status. Only a closed-out ("completed") visit may be
   * printed, so the receipt action is hidden until it gets there.
   */
  appointmentStatusRaw: string;
};

type StatusMeta = {
  color: string;
  background: string;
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

/** Icon + title + line of context, matching the appointments screen. */
function EmptyState({
  icon,
  title,
  text,
}: {
  icon: React.ComponentProps<typeof Ionicons>["name"];
  title: string;
  text: string;
}) {
  return (
    <View style={styles.emptyState}>
      <View style={styles.emptyIconWrap}>
        <Ionicons name={icon} size={22} color={T.green700} />
      </View>
      <Text style={styles.emptyTitle}>{title}</Text>
      <Text style={styles.emptyText}>{text}</Text>
    </View>
  );
}

function formatDateTime(value: any): string {
  if (!value) return "";
  const date = new Date(value);
  if (Number.isNaN(date.getTime())) return "";
  return `${date.toLocaleDateString()} · ${date.toLocaleTimeString([], { hour: "2-digit", minute: "2-digit" })}`;
}

function formatDateOnly(value: any): string {
  if (!value) return "";
  const date = new Date(value);
  if (Number.isNaN(date.getTime())) return "";
  return date.toLocaleDateString();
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

function formatDateKeyLabel(value: string): string {
  if (!value) return "";
  return formatDateOnly(value);
}

function formatCurrency(value: number): string {
  const safe = Number.isFinite(value) ? value : 0;
  return `₱${safe.toLocaleString("en-PH", {
    minimumFractionDigits: 2,
    maximumFractionDigits: 2,
  })}`;
}

function toNumber(value: any): number {
  const parsed = typeof value === "number" ? value : parseFloat(value);
  return Number.isFinite(parsed) ? parsed : 0;
}

const DISCOUNT_TYPE_LABEL_KEYS: Record<string, TranslationKey> = {
  senior: "transactions.discountType.senior",
  pwd: "transactions.discountType.pwd",
  local_resident: "transactions.discountType.localResident",
};

/** Rates mirror $discountRates in TransactionController. */
const DISCOUNT_RATES: Record<string, number> = {
  pwd: 0.2,
  senior: 0.2,
  local_resident: 1,
};

/** The translator handed to module-scope label helpers, so they can stay pure. */
type Translate = (
  key: TranslationKey,
  params?: Record<string, string | number>,
) => string;

/**
 * The waiver in words for a bill card, e.g.
 * "PWD Discount 20% · P 100.00 discounted". Blank when nothing was waived.
 * The rate is read back from the recorded amounts, so it always prints the
 * rate the cashier actually applied.
 */
function formatDiscountLine(
  rawType: any,
  amount: number,
  discountAmount: number,
  t: Translate,
): string {
  if (!(discountAmount > 0)) return "";

  const type = normalizeText(rawType).toLowerCase();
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

const PAYMENT_MODE_LABEL_KEYS: Record<string, TranslationKey> = {
  cash: "transactions.paymentMode.cash",
  gcash: "transactions.paymentMode.gcash",
  card: "transactions.paymentMode.card",
};

const PAYMENT_STATUS_LABEL_KEYS: Record<string, TranslationKey> = {
  paid: "transactions.status.paid",
  pending: "transactions.status.pending",
  failed: "transactions.status.failed",
};

function formatDoctorName(raw: any): string {
  const first = raw?.firstname ? String(raw.firstname) : "";
  const last = raw?.lastname ? String(raw.lastname) : "";
  const full = `Dr. ${[first, last].filter(Boolean).join(" ")}`.trim();
  return full === "Dr." ? "" : full;
}

function formatPatientName(raw: any): string {
  if (!raw) return "";
  const first = raw?.firstname ? String(raw.firstname) : "";
  const middle = raw?.middlename ? String(raw.middlename) : "";
  const last = raw?.lastname ? String(raw.lastname) : "";
  const parts = [first, middle, last].filter(Boolean);
  return parts.length > 0 ? parts.join(" ") : "";
}

function appointmentTypeKey(value: any): TranslationKey {
  const raw = typeof value === "string" ? value.trim().toLowerCase() : "";
  if (raw === "walk_in" || raw === "walk-in" || raw === "walk in")
    return "transactions.type.walkIn";
  if (raw === "scheduled") return "transactions.type.scheduled";
  return "transactions.type.visit";
}

function discountTypeRaw(value: any): string {
  const raw = normalizeText(value);
  if (raw === "" || raw.toLowerCase() === "none") return "";
  return raw;
}

function formatStatusText(value: any): string {
  const raw = normalizeText(value).replace(/_/g, " ");
  if (!raw) return "-";
  return raw.charAt(0).toUpperCase() + raw.slice(1);
}

function normalizeText(value: any): string {
  return typeof value === "string" ? value.trim() : "";
}

function statusMeta(status: string): StatusMeta {
  switch (status) {
    case "paid":
      return { color: T.green700, background: T.green100 };
    case "pending":
      return { color: T.amber700, background: T.amber100 };
    case "failed":
      return { color: T.red700, background: T.red100 };
    default:
      return { color: T.slate600, background: T.slate100 };
  }
}

function mapTransaction(
  row: any,
  currentUserId: number,
): TransactionItem | null {
  const id = String(row?.transaction_id ?? "");
  if (id.length === 0) return null;

  const appointment = row?.appointment ?? null;
  // The transactions feed is scoped to self + dependents, so the owner has to
  // be told apart to badge a child's bill.
  const patientId = Number(
    appointment?.patient_id ?? appointment?.patient?.user_id ?? 0,
  );
  const amount = toNumber(row?.amount);
  const discountAmount = toNumber(row?.discount_amount);
  // The API does not serialise a net column, so the payable amount is derived
  // client-side (never negative).
  const net = Math.max(0, amount - discountAmount);
  const serviceLines = (
    Array.isArray(appointment?.services) ? appointment.services : []
  )
    .map((service: any) => ({
      name: normalizeText(service?.service_name),
      price: toNumber(service?.price),
    }))
    .filter((service: { name: string }) => service.name.length > 0);
  const serviceNames = serviceLines
    .map((service: { name: string }) => service.name)
    .join(", ");

  const dateRaw =
    row?.transaction_datetime ??
    row?.visit_datetime ??
    row?.created_at ??
    appointment?.appointment_datetime;

  return {
    id,
    appointmentId:
      appointment?.appointment_id != null
        ? String(appointment.appointment_id)
        : String(row?.appointment_id ?? ""),
    dateKey: toDateKey(dateRaw),
    date: formatDateTime(dateRaw),
    patientName: formatPatientName(appointment?.patient),
    isDependent:
      patientId > 0 && currentUserId > 0 && patientId !== currentUserId,
    doctor: appointment?.doctor ? formatDoctorName(appointment.doctor) : "",
    services: serviceNames,
    serviceLines,
    typeKey: appointmentTypeKey(appointment?.appointment_type),
    paymentStatus:
      normalizeText(row?.payment_status).toLowerCase() || "unknown",
    amount,
    discountAmount,
    discountType: discountTypeRaw(row?.discount_type),
    net,
    moneyPaid: toNumber(row?.money_paid),
    moneyChange: toNumber(row?.money_change),
    referenceNumber: normalizeText(row?.reference_number),
    paymentMode: normalizeText(row?.payment_mode),
    reason: normalizeText(appointment?.reason_for_visit),
    appointmentStatus: formatStatusText(appointment?.status),
    appointmentStatusRaw: normalizeText(appointment?.status).toLowerCase(),
  };
}

/**
 * An "awaiting payment" appointment → the bill it stands for.
 *
 * The cashier only writes real money onto the transaction, so a visit sitting
 * at the counter is carried by the appointment: its services give the fee, and
 * the transaction (opened by the consultation) carries whatever the cashier has
 * recorded so far.
 */
function mapAppointmentBill(
  row: any,
  currentUserId: number,
): TransactionItem | null {
  const appointmentId = String(row?.appointment_id ?? "");
  if (appointmentId.length === 0) return null;

  const transaction = row?.transaction ?? null;
  const serviceLines = (Array.isArray(row?.services) ? row.services : [])
    .map((service: any) => ({
      name: normalizeText(service?.service_name),
      price: toNumber(service?.price),
    }))
    .filter((service: { name: string }) => service.name.length > 0);
  const serviceNames = serviceLines
    .map((service: { name: string }) => service.name)
    .join(", ");
  const serviceTotal = serviceLines.reduce(
    (sum: number, service: { price: number }) => sum + service.price,
    0,
  );
  // The consultation opens the transaction with an amount of 0 and the cashier
  // fills it in at the counter, so a 0 there just means "not billed yet" - the
  // appointment's own services are the fee until then.
  const amount = toNumber(transaction?.amount) || serviceTotal;
  const discountAmount = toNumber(transaction?.discount_amount);
  const dateRaw =
    transaction?.transaction_datetime ?? row?.appointment_datetime;
  const patientId = Number(row?.patient_id ?? row?.patient?.user_id ?? 0);

  return {
    id: `bill-${appointmentId}`,
    appointmentId,
    dateKey: toDateKey(dateRaw),
    date: formatDateTime(dateRaw),
    patientName: formatPatientName(row?.patient),
    isDependent:
      patientId > 0 && currentUserId > 0 && patientId !== currentUserId,
    doctor: row?.doctor ? formatDoctorName(row.doctor) : "",
    services: serviceNames,
    serviceLines,
    typeKey: appointmentTypeKey(row?.appointment_type),
    // No payment recorded yet still means "not paid", so the card keeps its
    // pending pill rather than falling through to "Unknown".
    paymentStatus:
      normalizeText(transaction?.payment_status).toLowerCase() || "pending",
    amount,
    discountAmount,
    discountType: discountTypeRaw(transaction?.discount_type),
    net: Math.max(0, amount - discountAmount),
    moneyPaid: toNumber(transaction?.money_paid),
    moneyChange: toNumber(transaction?.money_change),
    referenceNumber: normalizeText(transaction?.reference_number),
    paymentMode: normalizeText(transaction?.payment_mode),
    reason: normalizeText(row?.reason_for_visit),
    appointmentStatus: formatStatusText(row?.status),
    appointmentStatusRaw: normalizeText(row?.status).toLowerCase(),
  };
}

export default function PatientTransactionsScreen() {
  const router = useRouter();
  const { t } = useI18n();
  const currentUserId = Number((globalThis as any)?.currentUser?.user_id ?? 0);

  const statusLabel = (status: string) =>
    t(PAYMENT_STATUS_LABEL_KEYS[status] ?? "transactions.status.unknown");
  const discountTypeLabel = (value: string) => {
    const key = DISCOUNT_TYPE_LABEL_KEYS[value.toLowerCase()];
    return key ? t(key) : value;
  };
  const paymentModeLabel = (value: string) => {
    const key = PAYMENT_MODE_LABEL_KEYS[value.toLowerCase()];
    return key ? t(key) : value || "-";
  };

  const [transactions, setTransactions] = useState<TransactionItem[]>([]);
  // Bills the server still holds as unpaid. Kept apart from the history feed:
  // that feed is capped, so an older pending bill would never reach the page
  // the Pending tab filters from.
  const [pendingBills, setPendingBills] = useState<TransactionItem[]>([]);
  const [expandedKey, setExpandedKey] = useState<string | null>(null);
  const [dateRange, setDateRange] = useState<DateRange>(EMPTY_DATE_RANGE);
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState("");

  // Top-level tab: Pending Payment / Transaction History.
  const [activeTopTab, setActiveTopTab] = useState<TopTabKey>("pending");
  const [page, setPage] = useState(1);
  const [hasMore, setHasMore] = useState(false);
  const [loadingMore, setLoadingMore] = useState(false);
  // The printable receipt currently open in the preview sheet, if any.
  const [doc, setDoc] = useState<PrintDoc | null>(null);

  const loadTransactions = useCallback(
    async (targetPage = 1, append = false) => {
      if (!append) {
        setLoading(true);
        setError("");
      }

      try {
        const token = (globalThis as any)?.apiToken as string | undefined;
        if (!token) {
          setError(t("common.loginAgain"));
          return;
        }

        // A single newest-first fetch feeds both tabs: the pending list is
        // derived client-side by excluding rows that are already "paid".
        const response = await fetch(
          `${API_BASE_URL}/transactions?per_page=${TXN_PAGE_SIZE}&page=${targetPage}&order=latest`,
          {
            headers: {
              Accept: "application/json",
              Authorization: `Bearer ${token}`,
            },
          },
        );

        const data = await response.json().catch(() => ({}));

        if (!response.ok) {
          const message = data?.message;
          setError(
            typeof message === "string" && message.length > 0
              ? message
              : t("transactions.err.unableToLoad"),
          );
          return;
        }

        const rows = Array.isArray(data?.data) ? data.data : [];
        const mapped = rows
          .map((row: any) => mapTransaction(row, currentUserId))
          .filter(
            (item: TransactionItem | null): item is TransactionItem =>
              item !== null,
          );
        const currentPage =
          typeof data?.current_page === "number"
            ? data.current_page
            : targetPage;
        const lastPage =
          typeof data?.last_page === "number" ? data.last_page : currentPage;

        setTransactions((current) => {
          if (!append) return mapped;
          const seen = new Set(current.map((item) => item.id));
          return [
            ...current,
            ...mapped.filter((item: TransactionItem) => !seen.has(item.id)),
          ];
        });
        setPage(currentPage);
        setHasMore(currentPage < lastPage);
        if (!append) setExpandedKey(null);
        setError("");
      } catch {
        setError(t("common.networkError"));
      } finally {
        if (!append) setLoading(false);
      }
    },
    [currentUserId, t],
  );

  /**
   * The bills still to be settled, asked for directly instead of being sifted
   * out of the newest-first history page - which is capped, and so used to
   * leave this tab empty whenever the recent payments were all settled.
   *
   * Both halves of "awaiting payment" are read: the visits the clinic has
   * parked at the counter (awaiting_payment appointments) and the payment
   * records reception has opened but not collected (pending transactions). The
   * appointment carries its transaction, so one bill is only listed once.
   */
  const loadPendingBills = useCallback(async () => {
    try {
      const token = (globalThis as any)?.apiToken as string | undefined;
      if (!token) return;

      const headers = {
        Accept: "application/json",
        Authorization: `Bearer ${token}`,
      };

      const [appointmentsRes, transactionsRes] = await Promise.all([
        fetch(
          `${API_BASE_URL}/appointments?per_page=100&order=latest&status=awaiting_payment`,
          { headers },
        ),
        fetch(
          `${API_BASE_URL}/transactions?per_page=100&order=latest&payment_status=pending`,
          { headers },
        ),
      ]);
      const [appointmentsData, transactionsData] = await Promise.all([
        appointmentsRes.json().catch(() => ({})),
        transactionsRes.json().catch(() => ({})),
      ]);

      const appointmentBills: TransactionItem[] = (
        Array.isArray(appointmentsData?.data) ? appointmentsData.data : []
      )
        .map((row: any) => mapAppointmentBill(row, currentUserId))
        .filter(
          (item: TransactionItem | null): item is TransactionItem =>
            item !== null,
        );

      const billedIds = new Set(
        appointmentBills.map((item: TransactionItem) => item.appointmentId),
      );
      // Unpaid records whose visit is not already on the list - a payment
      // opened for a visit the clinic has since closed, for instance.
      const unbilled: TransactionItem[] = (
        Array.isArray(transactionsData?.data) ? transactionsData.data : []
      )
        .map((row: any) => mapTransaction(row, currentUserId))
        .filter(
          (item: TransactionItem | null): item is TransactionItem =>
            item !== null,
        )
        .filter((item: TransactionItem) => !billedIds.has(item.appointmentId));

      setPendingBills([...appointmentBills, ...unbilled]);
    } catch {
      // The history fetch already surfaces a failed load, so a miss here just
      // leaves the last known pending list on screen.
    }
  }, [currentUserId]);

  // Re-read on every focus, so a payment taken by reception shows up without a
  // manual reload.
  useFocusEffect(
    useCallback(() => {
      void loadTransactions();
      void loadPendingBills();
    }, [loadTransactions, loadPendingBills]),
  );

  async function loadMoreTransactions() {
    if (loadingMore || !hasMore) return;
    setLoadingMore(true);
    try {
      await loadTransactions(page + 1, true);
    } finally {
      setLoadingMore(false);
    }
  }

  // Pending Payment = the unpaid bills the server returned for this tab;
  // History = everything else, newest first.
  const activeSource = useMemo(
    () =>
      activeTopTab === "pending"
        ? pendingBills.filter((item) => item.paymentStatus !== "paid")
        : transactions,
    [activeTopTab, pendingBills, transactions],
  );

  const filteredTransactions = useMemo(
    () => activeSource.filter((item) => inDateRange(item.dateKey, dateRange)),
    [activeSource, dateRange],
  );

  function toggleDetails(key: string) {
    setExpandedKey((current) => (current === key ? null : key));
  }

  /** The payment receipt, matching what reception prints at the counter. */
  function openReceipt(item: TransactionItem) {
    setDoc(
      paymentReceiptDoc({
        referenceNumber: item.referenceNumber,
        date: item.date || t("transactions.dateUnavailable"),
        patientName: item.patientName || t("transactions.patientFallback"),
        doctor: item.doctor || t("transactions.doctorFallback"),
        services: item.serviceLines,
        gross: item.amount,
        discountType: discountTypeLabel(item.discountType),
        discountAmount: item.discountAmount,
        net: item.net,
        paymentMode: paymentModeLabel(item.paymentMode),
        paid: item.moneyPaid,
        change: item.moneyChange,
        pending: item.paymentStatus !== "paid",
      }),
    );
  }

  function handleTopTabPress(tab: TopTabKey) {
    setExpandedKey(null);
    setDateRange(EMPTY_DATE_RANGE);
    setActiveTopTab(tab);
  }

  function renderTransactions() {
    if (filteredTransactions.length === 0) {
      const isPending = activeTopTab === "pending";
      const titleKey: TranslationKey = isPending
        ? "transactions.empty.pendingTitle"
        : "transactions.empty.historyTitle";
      const textKey: TranslationKey = isPending
        ? "transactions.empty.pendingText"
        : "transactions.empty.historyText";
      return (
        <EmptyState
          icon={isPending ? "time-outline" : "receipt-outline"}
          title={t(titleKey)}
          text={
            isDateRangeActive(dateRange)
              ? `${t(textKey)} ${t("transactions.empty.dateRange")}`
              : t(textKey)
          }
        />
      );
    }

    return filteredTransactions.map((item) => {
      const expanded = expandedKey === `txn-${item.id}`;
      const status = statusMeta(item.paymentStatus);
      const discountTypeLabelText = discountTypeLabel(item.discountType);
      const discountText =
        item.discountAmount > 0
          ? `${formatCurrency(item.discountAmount)}${
              discountTypeLabelText ? ` (${discountTypeLabelText})` : ""
            }`
          : t("transactions.discountNone");
      // The card's own line for the waiver - "PWD Discount 20% · P 100.00
      // discounted" - printed under the amount it was taken off.
      const discountLine = formatDiscountLine(
        item.discountType,
        item.amount,
        item.discountAmount,
        t,
      );

      return (
        <View key={item.id} style={styles.listCard}>
          <View style={styles.listCardTop}>
            <View style={styles.listMain}>
              <View style={styles.pillRow}>
                <View
                  style={[
                    styles.statusPill,
                    { backgroundColor: status.background },
                  ]}
                >
                  <Text
                    style={[styles.statusPillText, { color: status.color }]}
                  >
                    {statusLabel(item.paymentStatus)}
                  </Text>
                </View>
                {item.isDependent ? (
                  <View style={styles.dependentPill}>
                    <Text style={styles.dependentPillText}>
                      {t("transactions.dependent")}
                    </Text>
                  </View>
                ) : null}
              </View>
              <Text style={styles.listTitle}>{formatCurrency(item.net)}</Text>
              {discountLine ? (
                <Text style={styles.listDiscount}>{discountLine}</Text>
              ) : null}
              <Text
                style={styles.listSubtitle}
              >{`${item.doctor || t("transactions.doctorFallback")} · ${
                item.date || t("transactions.dateUnavailable")
              }`}</Text>
              <Text style={styles.listMeta}>
                {item.services || t("transactions.servicesNone")}
              </Text>
              <Text style={styles.listMeta}>{`${t(item.typeKey)} · ${
                item.patientName || t("transactions.patientFallback")
              }`}</Text>
            </View>
            <Pressable
              onPress={() => toggleDetails(`txn-${item.id}`)}
              style={({ pressed }) => [
                styles.detailButton,
                pressed && { opacity: 0.85 },
              ]}
            >
              <Text style={styles.detailButtonText}>
                {expanded ? t("transactions.hide") : t("transactions.details")}
              </Text>
            </Pressable>
          </View>

          {/* Only a settled transaction on a closed-out visit gets a printed
              receipt, so the action sits on the History tab and stays hidden
              until the appointment is marked completed. */}
          {activeTopTab === "history" &&
          item.appointmentStatusRaw === "completed" ? (
            <View style={styles.actionRow}>
              <Pressable
                onPress={() => openReceipt(item)}
                style={({ pressed }) => [
                  styles.actionButton,
                  pressed && { opacity: 0.85 },
                ]}
              >
                <Ionicons name="receipt-outline" size={13} color={T.green700} />
                <Text style={styles.actionText}>
                  {t("transactions.seeReceipt")}
                </Text>
              </Pressable>
            </View>
          ) : null}
          {expanded ? (
            <View style={styles.detailPanel}>
              <View style={styles.consultGrid}>
                <View style={styles.consultGridCol}>
                  <Text style={styles.detailLabel}>
                    {t("transactions.referenceNo")}
                  </Text>
                  <Text style={styles.detailValue}>
                    {item.referenceNumber || "-"}
                  </Text>
                </View>
                <View style={styles.consultGridCol}>
                  <Text style={styles.detailLabel}>
                    {t("transactions.paymentMode")}
                  </Text>
                  <Text style={styles.detailValue}>
                    {paymentModeLabel(item.paymentMode)}
                  </Text>
                </View>
              </View>
              <View style={styles.consultGrid}>
                <View style={styles.consultGridCol}>
                  <Text style={styles.detailLabel}>
                    {t("transactions.amount")}
                  </Text>
                  <Text style={styles.detailValue}>
                    {formatCurrency(item.amount)}
                  </Text>
                </View>
                <View style={styles.consultGridCol}>
                  <Text style={styles.detailLabel}>
                    {t("transactions.discount")}
                  </Text>
                  <Text style={styles.detailValue}>{discountText}</Text>
                </View>
              </View>
              <View style={styles.consultGrid}>
                <View style={styles.consultGridCol}>
                  <Text style={styles.detailLabel}>
                    {t("transactions.netPayable")}
                  </Text>
                  <Text style={styles.detailValue}>
                    {formatCurrency(item.net)}
                  </Text>
                </View>
                <View style={styles.consultGridCol}>
                  <Text style={styles.detailLabel}>
                    {t("transactions.moneyPaid")}
                  </Text>
                  <Text style={styles.detailValue}>
                    {formatCurrency(item.moneyPaid)}
                  </Text>
                </View>
              </View>
              <View style={styles.consultGrid}>
                <View style={styles.consultGridCol}>
                  <Text style={styles.detailLabel}>
                    {t("transactions.change")}
                  </Text>
                  <Text style={styles.detailValue}>
                    {formatCurrency(item.moneyChange)}
                  </Text>
                </View>
                <View style={styles.consultGridCol}>
                  <Text style={styles.detailLabel}>
                    {t("transactions.appointmentStatus")}
                  </Text>
                  <Text style={styles.detailValue}>
                    {item.appointmentStatus}
                  </Text>
                </View>
              </View>
              <Text style={styles.detailLabel}>
                {t("transactions.reasonForVisit")}
              </Text>
              <Text style={styles.detailValue}>
                {item.reason || t("transactions.reasonFallback")}
              </Text>
            </View>
          ) : null}
        </View>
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

      {/* Patient Portal eyebrow (dot + label) + Transactions title */}
      <View style={{ flex: 1 }}>
        <View style={styles.eyebrowRow}>
          <View style={styles.eyebrowDot} />
          <Text style={styles.eyebrowText}>{t("transactions.eyebrow")}</Text>
        </View>
        <Text style={styles.headerTitle}>{t("transactions.title")}</Text>
        <Text style={styles.headerGreeting}>{t("transactions.subtitle")}</Text>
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
    // The transactions card runs edge to edge, so the gutter is dropped here.
    <AppScreen header={headerContent} contentStyle={styles.scrollContent}>
      {error ? (
        <View style={[styles.messageBadge, styles.messageBadgeError]}>
          <Ionicons name="alert-circle" size={14} color={T.red700} />
          <Text style={[styles.messageBadgeText, { color: T.red700 }]}>
            {error}
          </Text>
        </View>
      ) : null}

      {/* --- Pending Payment / Transaction History. No popup -
               everything renders inline in the same card. --- */}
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
          <DateRangeFilter range={dateRange} onChange={setDateRange} />

          <View style={styles.sectionHeaderPlain}>
            <Text style={styles.sectionSubtitle}>
              {loading
                ? t("transactions.loading")
                : t(
                    filteredTransactions.length === 1
                      ? "transactions.count.one"
                      : "transactions.count.many",
                    { count: filteredTransactions.length },
                  )}
            </Text>
            {loading ? (
              <ActivityIndicator size="small" color={T.green700} />
            ) : null}
          </View>

          {renderTransactions()}

          {/* Sits under the list rather than inside it, so it stays
                  reachable even when the current tab filters this page down.
                  The pending list is fetched whole, so only History pages. */}
          {hasMore && activeTopTab === "history" ? (
            <Pressable
              onPress={loadMoreTransactions}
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
                  <Ionicons name="chevron-down" size={14} color={T.green700} />
                  <Text style={styles.loadMoreText}>
                    {t("transactions.loadMore", { count: TXN_PAGE_SIZE })}
                  </Text>
                </>
              )}
            </Pressable>
          ) : null}
        </View>
      </AnimatedCard>

      <DocumentModal
        visible={doc !== null}
        doc={doc}
        onClose={() => setDoc(null)}
      />
    </AppScreen>
  );
}

const styles = StyleSheet.create({
  // The transactions card tucks under the header and runs edge to edge, so the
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
  dependentPill: {
    borderRadius: 999,
    paddingHorizontal: 10,
    paddingVertical: 4,
    alignSelf: "flex-start",
    backgroundColor: "rgba(6,182,212,0.10)",
  },
  dependentPillText: {
    fontSize: 10,
    fontWeight: "700",
    letterSpacing: 0.2,
    color: "#0e7490",
  },
  actionRow: {
    flexDirection: "row",
    flexWrap: "wrap",
    gap: 8,
    marginTop: 12,
  },
  actionButton: {
    flexDirection: "row",
    alignItems: "center",
    gap: 5,
    borderRadius: 999,
    borderWidth: 1,
    borderColor: T.slate200,
    backgroundColor: T.white,
    paddingHorizontal: 12,
    paddingVertical: 8,
  },
  actionText: { fontSize: 11, fontWeight: "700", color: T.green700 },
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
  // --- Light gray panel so the white cards inside it stand out ---
  sectionBody: {
    padding: 14,
    backgroundColor: T.slate100,
  },
  emptyState: {
    paddingHorizontal: 16,
    paddingVertical: 22,
    alignItems: "center",
  },
  emptyIconWrap: {
    width: 48,
    height: 48,
    borderRadius: 16,
    backgroundColor: "rgba(34,197,94,0.12)",
    alignItems: "center",
    justifyContent: "center",
    marginBottom: 12,
  },
  emptyTitle: {
    fontSize: 14,
    fontWeight: "700",
    color: T.slate800,
    marginBottom: 4,
  },
  emptyText: {
    fontSize: 12,
    color: T.slate500,
    lineHeight: 18,
    textAlign: "center",
    maxWidth: 250,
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
  listCard: {
    borderRadius: 16,
    borderWidth: 1,
    borderColor: T.slate200,
    backgroundColor: T.white,
    padding: 14,
    marginBottom: 12,
  },
  listCardTop: {
    flexDirection: "row",
    alignItems: "flex-start",
    justifyContent: "space-between",
    gap: 12,
  },
  listMain: {
    flex: 1,
  },
  pillRow: {
    flexDirection: "row",
    alignItems: "center",
    flexWrap: "wrap",
    gap: 6,
    marginBottom: 6,
  },
  statusPill: {
    borderRadius: 999,
    paddingHorizontal: 10,
    paddingVertical: 4,
    alignSelf: "flex-start",
  },
  statusPillText: {
    fontSize: 10,
    fontWeight: "700",
    letterSpacing: 0.2,
  },
  listTitle: {
    fontSize: 16,
    fontWeight: "800",
    color: T.slate800,
    marginBottom: 3,
  },
  // "PWD Discount 20% · P 100.00 discounted", under the amount it came off.
  listDiscount: {
    fontSize: 13,
    lineHeight: 18,
    fontWeight: "700",
    color: T.amber700,
    marginBottom: 3,
  },
  listSubtitle: {
    fontSize: 11,
    color: T.slate600,
    lineHeight: 15,
    marginBottom: 2,
  },
  listMeta: {
    fontSize: 11,
    color: T.slate500,
    lineHeight: 15,
  },
  detailButton: {
    paddingHorizontal: 12,
    paddingVertical: 8,
    borderRadius: 999,
    backgroundColor: T.slate50,
    borderWidth: 1,
    borderColor: T.slate200,
  },
  detailButtonText: {
    fontSize: 11,
    fontWeight: "700",
    color: T.green700,
  },
  detailPanel: {
    marginTop: 12,
    paddingTop: 12,
    borderTopWidth: 1,
    borderTopColor: T.slate200,
  },
  detailLabel: {
    fontSize: 11,
    fontWeight: "700",
    color: T.slate600,
    textTransform: "uppercase",
    letterSpacing: 0.3,
    marginBottom: 4,
    marginTop: 8,
  },
  detailValue: {
    fontSize: 12,
    lineHeight: 18,
    color: T.slate700,
  },
  consultGrid: {
    flexDirection: "row",
    gap: 12,
    marginBottom: 4,
  },
  consultGridCol: {
    flex: 1,
  },
  // --- Top-level tab row: Pending Payment / Transaction History ---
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
});
