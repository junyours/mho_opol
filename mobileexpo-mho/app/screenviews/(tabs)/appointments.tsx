import React, { useCallback, useEffect, useRef, useState } from "react";
import type { ReactNode } from "react";
import {
  ActivityIndicator,
  Image,
  View,
  Text,
  StyleSheet,
  Pressable,
  Animated,
  Modal,
} from "react-native";

import AppScreen, { LOGO_SOURCE } from "@/components/AppScreen";
import type { StyleProp, ViewStyle } from "react-native";
import { Ionicons } from "@expo/vector-icons";
import { useFocusEffect, useLocalSearchParams, useRouter } from "expo-router";
import { API_BASE_URL } from "@/lib/api";
import {
  DateRangeFilter,
  EMPTY_DATE_RANGE,
  inDateRange,
  isDateRangeActive,
  type DateRange,
} from "@/components/date-range-filter";
import { useI18n, type TranslationKey } from "@/lib/i18n";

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
  red700: "#b91c1c",
  amber700: "#b45309",
};

type AppointmentStatusTone = "info" | "success" | "danger" | "warning";

// Mirrors AppointmentController::CANCEL_REQUEST_WINDOW_HOURS. Closer to the
// visit than this, a confirmed booking can no longer be cancelled outright -
// the request has to be approved by reception first.
const CANCEL_REQUEST_WINDOW_HOURS = 24;

// Each tab opens on its ten newest visits; "Load more" pulls the next ten.
const APPOINTMENT_PAGE_SIZE = 10;

// --- Top-level tabs: Upcoming Appointments / History ---
type TopTabKey = "upcoming" | "history";

const TOP_TABS: { key: TopTabKey; labelKey: TranslationKey }[] = [
  { key: "upcoming", labelKey: "appointments.tab.upcoming" },
  { key: "history", labelKey: "appointments.tab.history" },
];

type AppointmentListItem = {
  id: string;
  /** `YYYY-MM-DD` local key used by the date-range filter. */
  dateKey: string;
  date: string;
  time: string;
  doctor: string;
  typeKey: TranslationKey;
  statusLabelKey: TranslationKey | null;
  statusTone: AppointmentStatusTone;
  reason: string;
  services: string[];
  queueNumber: string | null;
  patientName: string;
  isDependentAppointment: boolean;
  /** Raw API status, so a cancel request can be told apart from a new booking. */
  statusRaw: string;
  /** True while a cancellation is sitting with reception awaiting approval. */
  awaitingCancellationApproval: boolean;
  /** True when cancelling right now needs reception's approval instead. */
  cancellationNeedsApproval: boolean;
};

type AnimatedCardProps = {
  children: ReactNode;
  delay?: number;
  style?: StyleProp<ViewStyle>;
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

function statusColors(tone: AppointmentStatusTone) {
  if (tone === "success") {
    return { backgroundColor: "rgba(34,197,94,0.10)", textColor: T.green700 };
  }
  if (tone === "danger") {
    return { backgroundColor: "rgba(239,68,68,0.10)", textColor: T.red700 };
  }
  if (tone === "warning") {
    return { backgroundColor: "rgba(245,158,11,0.10)", textColor: T.amber700 };
  }
  return { backgroundColor: "rgba(6,182,212,0.10)", textColor: T.green700 };
}

// Every status either tab can show, tone-matched to the pill colours.
function statusPresentation(
  statusRaw: string,
  awaitingCancellationApproval: boolean,
): { labelKey: TranslationKey | null; tone: AppointmentStatusTone } {
  if (awaitingCancellationApproval) {
    return {
      labelKey: "appointments.status.cancellationRequested",
      tone: "warning",
    };
  }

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
      return {
        labelKey: statusRaw ? null : "appointments.status.unknown",
        tone: "info",
      };
  }
}

/** `YYYY-MM-DD` in local time; what the date-range filter compares on. */
function toDateKey(date: Date): string {
  const year = date.getFullYear();
  const month = String(date.getMonth() + 1).padStart(2, "0");
  const day = String(date.getDate()).padStart(2, "0");
  return `${year}-${month}-${day}`;
}

/** One API appointment → the card model both tabs render. */
function mapAppointmentRow(
  appointment: any,
  currentUserId: number,
): AppointmentListItem | null {
  if (!appointment?.appointment_datetime) return null;

  // Both tabs are scheduled bookings only - a walk-in never shows up here,
  // even if the endpoint ever hands one back.
  if (
    String(appointment?.appointment_type ?? "")
      .trim()
      .toLowerCase() !== "scheduled"
  ) {
    return null;
  }

  const dt = new Date(appointment.appointment_datetime);
  const doctorFirst = appointment?.doctor?.firstname
    ? String(appointment.doctor.firstname)
    : "";
  const doctorLast = appointment?.doctor?.lastname
    ? String(appointment.doctor.lastname)
    : "";
  const doctorName =
    `Dr. ${[doctorFirst, doctorLast].filter(Boolean).join(" ")}`.trim();
  const statusRaw =
    typeof appointment?.status === "string"
      ? appointment.status.toLowerCase()
      : "";
  const patientFirst = appointment?.patient?.firstname
    ? String(appointment.patient.firstname)
    : "";
  const patientLast = appointment?.patient?.lastname
    ? String(appointment.patient.lastname)
    : "";
  const patientName = [patientFirst, patientLast]
    .filter(Boolean)
    .join(" ")
    .trim();
  const patientId = Number(
    appointment?.patient_id ?? appointment?.patient?.user_id ?? 0,
  );

  // A `pending` booking that already carries a doctor is not a new request -
  // it is a confirmed visit parked back on pending while reception reviews the
  // patient's cancellation.
  const doctorIdPresent =
    Number(appointment?.doctor_id ?? appointment?.doctor?.user_id ?? 0) > 0;
  const awaitingCancellationApproval =
    statusRaw === "pending" && doctorIdPresent;
  const cancellationNeedsApproval =
    statusRaw === "confirmed" &&
    dt.getTime() - Date.now() <= CANCEL_REQUEST_WINDOW_HOURS * 60 * 60 * 1000;

  const services = Array.isArray(appointment?.services)
    ? appointment.services
        .map((service: any) =>
          typeof service?.service_name === "string" &&
          service.service_name.trim().length > 0
            ? service.service_name.trim()
            : null,
        )
        .filter(Boolean)
    : [];

  const { labelKey: statusLabelKey, tone: statusTone } = statusPresentation(
    statusRaw,
    awaitingCancellationApproval,
  );

  return {
    id: String(appointment.appointment_id),
    dateKey: toDateKey(dt),
    date: dt.toLocaleDateString(),
    time: dt.toLocaleTimeString([], {
      hour: "2-digit",
      minute: "2-digit",
    }),
    doctor: doctorName === "Dr." ? "" : doctorName,
    typeKey:
      appointment?.appointment_type === "scheduled"
        ? "appointments.type.scheduled"
        : "appointments.type.walkIn",
    statusLabelKey,
    statusTone,
    reason:
      typeof appointment?.reason_for_visit === "string" &&
      appointment.reason_for_visit.trim().length > 0
        ? appointment.reason_for_visit.trim()
        : "",
    services: services as string[],
    queueNumber:
      appointment?.queue?.queue_number != null
        ? String(appointment.queue.queue_number)
        : null,
    patientName,
    isDependentAppointment:
      patientId > 0 && currentUserId > 0 && patientId !== currentUserId,
    statusRaw,
    awaitingCancellationApproval,
    cancellationNeedsApproval,
  };
}

function AppointmentDetailsCard({
  item,
  isNext = false,
  onRequestCancel,
}: {
  item: AppointmentListItem;
  /** The soonest upcoming visit, flagged so it reads as "next" at a glance. */
  isNext?: boolean;
  onRequestCancel?: () => void;
}) {
  const { t } = useI18n();
  const colors = statusColors(item.statusTone);
  // Only the first service shows until the patient asks for the rest.
  const [showAllServices, setShowAllServices] = useState(false);
  const [expanded, setExpanded] = useState(false);
  const visibleServices = showAllServices
    ? item.services
    : item.services.slice(0, 1);

  const metaLine = [
    t(item.typeKey),
    item.queueNumber
      ? t("appointments.queueNumber", { number: item.queueNumber })
      : null,
    item.isDependentAppointment
      ? t("appointments.forDependent", {
          name: item.patientName || t("appointments.dependent"),
        })
      : null,
  ]
    .filter(Boolean)
    .join(" · ");

  return (
    <View style={styles.listCard}>
      <View style={styles.listCardTop}>
        <View style={styles.listMain}>
          <View style={styles.pillRow}>
            {isNext ? (
              <View style={styles.nextBadge}>
                <Text style={styles.nextBadgeText}>
                  {t("appointments.next")}
                </Text>
              </View>
            ) : null}
            <View
              style={[
                styles.statusPill,
                { backgroundColor: colors.backgroundColor },
              ]}
            >
              <Text
                style={[styles.statusPillText, { color: colors.textColor }]}
              >
                {item.statusLabelKey
                  ? t(item.statusLabelKey)
                  : item.statusRaw.replace(/_/g, " ")}
              </Text>
            </View>
            {item.isDependentAppointment ? (
              <View style={styles.dependentPill}>
                <Text style={styles.dependentPillText}>
                  {t("appointments.dependent")}
                </Text>
              </View>
            ) : null}
          </View>

          <Text style={styles.listTitle}>
            {item.doctor || t("appointments.doctorFallback")}
          </Text>
          <Text
            style={styles.listSubtitle}
          >{`${item.date} · ${item.time}`}</Text>

          <View style={styles.serviceBlock}>
            {item.services.length === 0 ? (
              <Text style={styles.listMeta}>
                {t("appointments.servicesNotSpecified")}
              </Text>
            ) : (
              <>
                {visibleServices.map((service, index) => (
                  <Text key={`${index}-${service}`} style={styles.listMeta}>
                    {`• ${service}`}
                  </Text>
                ))}
                {item.services.length > 1 ? (
                  <Pressable
                    onPress={() => setShowAllServices((current) => !current)}
                    style={({ pressed }) => [
                      styles.showAllServicesButton,
                      pressed && { opacity: 0.85 },
                    ]}
                  >
                    <Text style={styles.showAllServicesText}>
                      {showAllServices
                        ? t("appointments.showLess")
                        : t("appointments.showAllServices", {
                            count: item.services.length,
                          })}
                    </Text>
                    <Ionicons
                      name={showAllServices ? "chevron-up" : "chevron-down"}
                      size={12}
                      color={T.green700}
                    />
                  </Pressable>
                ) : null}
              </>
            )}
          </View>

          <Text style={styles.listMeta}>{metaLine}</Text>
        </View>

        <Pressable
          onPress={() => setExpanded((current) => !current)}
          style={({ pressed }) => [
            styles.detailButton,
            pressed && { opacity: 0.85 },
          ]}
        >
          <Text style={styles.detailButtonText}>
            {expanded ? t("appointments.hide") : t("appointments.details")}
          </Text>
        </Pressable>
      </View>

      {expanded ? (
        <View style={styles.detailPanel}>
          {item.isDependentAppointment ? (
            <>
              <Text style={styles.detailLabel}>
                {t("appointments.dependent")}
              </Text>
              <Text style={styles.detailValue}>
                {t("appointments.appointmentFor", {
                  name: item.patientName || t("appointments.dependent"),
                })}
              </Text>
            </>
          ) : null}
          <Text style={styles.detailLabel}>
            {t("appointments.reasonLabel")}
          </Text>
          <Text style={styles.detailValue}>
            {item.reason || t("appointments.reasonNotProvided")}
          </Text>
        </View>
      ) : null}

      {/* A request already sitting with reception must not be sent twice. */}
      {item.awaitingCancellationApproval ? (
        <View style={styles.cancelPendingNote}>
          <Ionicons name="hourglass-outline" size={14} color={T.amber700} />
          <Text style={styles.cancelPendingText}>
            {t("appointments.cancelPendingNote")}
          </Text>
        </View>
      ) : onRequestCancel ? (
        <Pressable
          onPress={onRequestCancel}
          style={({ pressed }) => [
            styles.cancelButton,
            pressed && { opacity: 0.85 },
          ]}
        >
          <Ionicons name="close-circle-outline" size={15} color={T.red700} />
          <Text style={styles.cancelButtonText}>
            {t("appointments.requestCancellation")}
          </Text>
        </Pressable>
      ) : null}
    </View>
  );
}

function EmptyState({ title, text }: { title: string; text: string }) {
  return (
    <View style={styles.emptyState}>
      <View style={styles.emptyIconWrap}>
        <Ionicons name="calendar-outline" size={22} color={T.green700} />
      </View>
      <Text style={styles.emptyTitle}>{title}</Text>
      <Text style={styles.emptyText}>{text}</Text>
    </View>
  );
}

export default function PatientAppointmentsScreen() {
  const router = useRouter();
  const { t } = useI18n();
  const params = useLocalSearchParams<{ filter?: string }>();
  const currentUserId = Number((globalThis as any)?.currentUser?.user_id ?? 0);

  const [upcoming, setUpcoming] = useState<AppointmentListItem[]>([]);
  const [history, setHistory] = useState<AppointmentListItem[]>([]);
  const [activeTopTab, setActiveTopTab] = useState<TopTabKey>("upcoming");
  // Arrives already switched on when the dependents screen's "Track
  // Appointments" button opens this screen.
  const [showDependentsOnly, setShowDependentsOnly] = useState(
    params.filter === "dependents",
  );
  const [error, setError] = useState("");
  const [success, setSuccess] = useState("");
  // Empty by default, so both tabs open showing every appointment.
  const [dateRange, setDateRange] = useState<DateRange>(EMPTY_DATE_RANGE);
  // The appointment awaiting the "are you sure?" confirmation, if any.
  const [cancelTarget, setCancelTarget] = useState<AppointmentListItem | null>(
    null,
  );
  const [cancelling, setCancelling] = useState(false);
  const [loading, setLoading] = useState(false);
  const [loadingMore, setLoadingMore] = useState(false);
  const [upcomingPage, setUpcomingPage] = useState(1);
  const [upcomingHasMore, setUpcomingHasMore] = useState(false);
  const [historyPage, setHistoryPage] = useState(1);
  const [historyHasMore, setHistoryHasMore] = useState(false);

  // One page of a single tab. Upcoming carries confirmed visits plus the
  // pending requests still waiting on reception - a request the patient has
  // already filed belongs here too, it just must not be counted as a booked
  // appointment on the dashboard. History deliberately carries no status
  // filter.
  const loadAppointments = useCallback(
    async (tab: TopTabKey, targetPage = 1, append = false) => {
      const isUpcoming = tab === "upcoming";

      try {
        const token = (globalThis as any)?.apiToken as string | undefined;
        if (!token) {
          setError(t("common.loginAgain"));
          return;
        }

        const response = await fetch(
          `${API_BASE_URL}/appointments?per_page=${APPOINTMENT_PAGE_SIZE}&page=${targetPage}&order=${
            isUpcoming ? "oldest" : "latest"
          }&appointment_type=scheduled${isUpcoming ? "&status=pending,confirmed" : ""}`,
          {
            headers: {
              Accept: "application/json",
              Authorization: `Bearer ${token}`,
            },
          },
        );

        const data = await response.json().catch(() => ({}));
        if (!response.ok) {
          const message =
            typeof data?.message === "string" && data.message.length > 0
              ? data.message
              : t("appointments.err.unableToLoad");
          setError(message);
          return;
        }

        const raw = Array.isArray(data?.data) ? data.data : [];
        const mapped = raw
          .map((appointment: any) =>
            mapAppointmentRow(appointment, currentUserId),
          )
          .filter(
            (item: AppointmentListItem | null): item is AppointmentListItem =>
              item !== null,
          );
        const currentPage =
          typeof data?.current_page === "number"
            ? data.current_page
            : targetPage;
        const lastPage =
          typeof data?.last_page === "number" ? data.last_page : currentPage;

        if (isUpcoming) {
          setUpcoming((current) => {
            if (!append) return mapped;
            const seen = new Set(current.map((item) => item.id));
            return [
              ...current,
              ...mapped.filter(
                (item: AppointmentListItem) => !seen.has(item.id),
              ),
            ];
          });
          setUpcomingPage(currentPage);
          setUpcomingHasMore(currentPage < lastPage);
        } else {
          setHistory((current) => {
            if (!append) return mapped;
            const seen = new Set(current.map((item) => item.id));
            return [
              ...current,
              ...mapped.filter(
                (item: AppointmentListItem) => !seen.has(item.id),
              ),
            ];
          });
          setHistoryPage(currentPage);
          setHistoryHasMore(currentPage < lastPage);
        }
        setError("");
      } catch {
        setError(t("common.networkError"));
      }
    },
    [currentUserId, t],
  );

  // Both tabs are fetched up front so the "Next Appointment" card and the tab
  // switch are instant; each keeps its own paging state afterwards.
  const refreshAppointments = useCallback(async () => {
    setLoading(true);
    setError("");
    try {
      await Promise.all([
        loadAppointments("upcoming", 1, false),
        loadAppointments("history", 1, false),
      ]);
    } finally {
      setLoading(false);
    }
  }, [loadAppointments]);

  // Re-read on every focus, so a booking made on the booking screen (or an
  // approval made by reception) shows up without a manual reload.
  useFocusEffect(
    useCallback(() => {
      void refreshAppointments();
    }, [refreshAppointments]),
  );

  async function loadMoreAppointments() {
    if (loadingMore) return;

    const isUpcoming = activeTopTab === "upcoming";
    if (!(isUpcoming ? upcomingHasMore : historyHasMore)) return;

    setLoadingMore(true);
    try {
      await loadAppointments(
        activeTopTab,
        (isUpcoming ? upcomingPage : historyPage) + 1,
        true,
      );
    } finally {
      setLoadingMore(false);
    }
  }

  // Sends the cancellation, then re-reads the list. The server decides whether
  // it takes effect immediately or waits for reception: a visit further out is
  // cancelled on the spot, one inside the late window is parked for approval.
  async function confirmCancellation() {
    if (!cancelTarget || cancelling) return;

    const token = (globalThis as any)?.apiToken as string | undefined;
    if (!token) {
      setError(t("common.loginAgain"));
      return;
    }

    setCancelling(true);
    setError("");
    setSuccess("");

    try {
      const response = await fetch(
        `${API_BASE_URL}/appointments/${encodeURIComponent(cancelTarget.id)}/cancel-request`,
        {
          method: "POST",
          headers: {
            Accept: "application/json",
            Authorization: `Bearer ${token}`,
          },
        },
      );

      const data = await response.json().catch(() => ({}));
      setCancelTarget(null);

      if (!response.ok) {
        setError(
          typeof data?.message === "string" && data.message.length > 0
            ? data.message
            : t("appointments.err.unableToCancel"),
        );
        return;
      }

      setSuccess(
        typeof data?.message === "string" && data.message.length > 0
          ? data.message
          : t("appointments.notice.cancelled"),
      );
      await refreshAppointments();
    } catch {
      setCancelTarget(null);
      setError(t("common.networkError"));
    } finally {
      setCancelling(false);
    }
  }

  const activeItems = activeTopTab === "upcoming" ? upcoming : history;
  const activeHasMore =
    activeTopTab === "upcoming" ? upcomingHasMore : historyHasMore;

  // The Dependents filter narrows whichever tab is on screen to the children's
  // bookings, and the date range narrows it to the picked span; load-more keeps
  // walking the full underlying list.
  const visibleItems = activeItems.filter(
    (item) =>
      inDateRange(item.dateKey, dateRange) &&
      (!showDependentsOnly || item.isDependentAppointment),
  );
  // The soonest visible upcoming visit carries the "Next" badge, so the next
  // appointment still announces itself now that its own card is gone.
  const nextId =
    activeTopTab === "upcoming" ? (visibleItems[0]?.id ?? null) : null;

  // "N upcoming" / "N past" appointment counts, singular or plural, with the
  // dependents-only suffix appended when that filter is on.
  const countLabel = (() => {
    const count = visibleItems.length;
    const oneKey: TranslationKey =
      activeTopTab === "upcoming"
        ? "appointments.count.upcomingOne"
        : "appointments.count.pastOne";
    const manyKey: TranslationKey =
      activeTopTab === "upcoming"
        ? "appointments.count.upcomingMany"
        : "appointments.count.pastMany";
    const base = t(count === 1 ? oneKey : manyKey, { count });
    return showDependentsOnly
      ? base + t("appointments.count.dependentsSuffix")
      : base;
  })();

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
      <View style={{ flex: 1 }}>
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
            {t("appointments.eyebrow")}
          </Text>
        </View>

        <Text style={styles.headerTitle}>{t("appointments.title")}</Text>
        <Text style={styles.headerGreeting}>{t("appointments.subtitle")}</Text>
      </View>
      <Pressable
        style={({ pressed }) => [
          styles.headerBtn,
          pressed && { opacity: 0.85 },
        ]}
        onPress={() => router.replace("/screenviews/(tabs)" as any)}
      >
        <Text style={styles.headerBtnText}>{t("common.back")}</Text>
      </Pressable>
    </View>
  );

  return (
    // AppScreen owns the safe area, the green header and the scrolling sheet.
    // The tab card runs edge to edge, so the shell's gutter is dropped here.
    <AppScreen header={headerContent} contentStyle={styles.scrollContent}>
      {error ? (
        <View style={[styles.messageBadge, styles.messageBadgeError]}>
          <Ionicons name="alert-circle" size={14} color={T.red700} />
          <Text style={[styles.messageBadgeText, { color: T.red700 }]}>
            {error}
          </Text>
        </View>
      ) : null}
      {success ? (
        <View style={[styles.messageBadge, styles.messageBadgeSuccess]}>
          <Ionicons name="checkmark-circle" size={14} color={T.green700} />
          <Text style={[styles.messageBadgeText, { color: T.green700 }]}>
            {success}
          </Text>
        </View>
      ) : null}

      {/* --- Upcoming Appointments / History. The tab row and the single
               Dependents filter sit in one card pinned to the top; each entry
               below is its own card. --- */}
      <AnimatedCard delay={120} style={styles.sectionCard}>
        <View style={styles.topTabRow}>
          {TOP_TABS.map((tab) => (
            <Pressable
              key={tab.key}
              onPress={() => {
                // Switching tabs drops the date range, so a narrow window
                // never hides the other list's entries by surprise.
                setDateRange(EMPTY_DATE_RANGE);
                setActiveTopTab(tab.key);
              }}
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

        {/* One full-width filter tab: narrows either list to dependents. */}
        <Pressable
          onPress={() => setShowDependentsOnly((current) => !current)}
          style={({ pressed }) => [
            styles.dependentFilterButton,
            showDependentsOnly && styles.dependentFilterButtonActive,
            pressed && { opacity: 0.85 },
          ]}
        >
          <Ionicons
            name="people-outline"
            size={14}
            color={showDependentsOnly ? T.white : T.slate500}
          />
          <Text
            style={[
              styles.dependentFilterText,
              showDependentsOnly && styles.dependentFilterTextActive,
            ]}
          >
            {t("appointments.dependents")}
          </Text>
        </Pressable>

        <View style={styles.sectionBody}>
          <DateRangeFilter range={dateRange} onChange={setDateRange} />

          <View style={styles.listCountRow}>
            <Text style={styles.listCountText}>
              {loading ? t("appointments.loading") : countLabel}
            </Text>
            {loading ? (
              <ActivityIndicator size="small" color={T.green700} />
            ) : null}
          </View>

          {visibleItems.length === 0 ? (
            <EmptyState
              title={
                activeTopTab === "upcoming"
                  ? t("appointments.empty.upcomingTitle")
                  : t("appointments.empty.historyTitle")
              }
              text={
                isDateRangeActive(dateRange)
                  ? t("appointments.empty.dateRange")
                  : showDependentsOnly
                    ? t("appointments.empty.dependents")
                    : activeTopTab === "upcoming"
                      ? t("appointments.empty.upcomingText")
                      : t("appointments.empty.historyText")
              }
            />
          ) : (
            visibleItems.map((item) => (
              <AppointmentDetailsCard
                key={item.id}
                item={item}
                isNext={item.id === nextId}
                onRequestCancel={
                  item.statusRaw === "confirmed"
                    ? () => setCancelTarget(item)
                    : undefined
                }
              />
            ))
          )}

          {activeHasMore ? (
            <Pressable
              onPress={loadMoreAppointments}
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
                    {t("appointments.loadMore", {
                      count: APPOINTMENT_PAGE_SIZE,
                    })}
                  </Text>
                </>
              )}
            </Pressable>
          ) : null}
        </View>
      </AnimatedCard>

      {/* Confirmation before anything is sent. The wording says which of the
          two server behaviours applies, so the patient is not surprised when a
          near-term cancellation comes back as "pending approval". */}
      <Modal
        visible={cancelTarget !== null}
        transparent
        animationType="fade"
        onRequestClose={() => setCancelTarget(null)}
      >
        <Pressable
          style={styles.modalBackdrop}
          onPress={() => setCancelTarget(null)}
        >
          <View />
        </Pressable>
        <View style={styles.confirmSheet}>
          <View style={styles.confirmHeader}>
            <View style={styles.confirmIconWrap}>
              <Ionicons
                name="close-circle-outline"
                size={20}
                color={T.red700}
              />
            </View>
            <Text style={styles.confirmTitle}>
              {t("appointments.cancelModal.title")}
            </Text>
            <Text style={styles.confirmSubtitle}>
              {cancelTarget?.cancellationNeedsApproval
                ? t("appointments.cancelModal.approvalText")
                : t("appointments.cancelModal.immediateText")}
            </Text>
          </View>

          {cancelTarget ? (
            <View style={styles.confirmDetailCard}>
              <View style={styles.confirmDetailRow}>
                <Ionicons
                  name="calendar-clear-outline"
                  size={14}
                  color={T.slate500}
                />
                <Text style={styles.confirmDetailText}>
                  {`${cancelTarget.date} · ${cancelTarget.time}`}
                </Text>
              </View>
              <View style={styles.confirmDetailRow}>
                <Ionicons name="medkit-outline" size={14} color={T.slate500} />
                <Text style={styles.confirmDetailText}>
                  {cancelTarget.doctor || t("appointments.doctorFallback")}
                </Text>
              </View>
            </View>
          ) : null}

          <View style={styles.confirmActions}>
            <Pressable
              onPress={() => setCancelTarget(null)}
              disabled={cancelling}
              style={({ pressed }) => [
                styles.confirmKeepButton,
                pressed && { opacity: 0.85 },
              ]}
            >
              <Text style={styles.confirmKeepText}>
                {t("appointments.cancelModal.keep")}
              </Text>
            </Pressable>
            <Pressable
              onPress={confirmCancellation}
              disabled={cancelling}
              style={({ pressed }) => [
                styles.confirmCancelButton,
                cancelling && { opacity: 0.6 },
                pressed && !cancelling && { opacity: 0.9 },
              ]}
            >
              <Text style={styles.confirmCancelButtonText}>
                {cancelling
                  ? t("appointments.cancelModal.sending")
                  : cancelTarget?.cancellationNeedsApproval
                    ? t("appointments.cancelModal.sendRequest")
                    : t("appointments.cancelModal.confirmCancel")}
              </Text>
            </Pressable>
          </View>
        </View>
      </Modal>
    </AppScreen>
  );
}

const styles = StyleSheet.create({
  // The tab card tucks under the header and runs edge to edge, so the shell's
  // default gutter is dropped here.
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
    zIndex: 1,
  },
  headerEyebrow: {
    fontSize: 9,
    fontWeight: "700",
    letterSpacing: 1.2,
    color: "rgba(255,255,255,0.65)",
    marginBottom: 2,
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
  headerGreeting: {
    fontSize: 12,
    color: "rgba(255,255,255,0.75)",
    marginTop: 2,
    fontWeight: "400",
    maxWidth: 250,
  },
  headerBtn: {
    marginTop: 4,
    paddingHorizontal: 12,
    paddingVertical: 8,
    borderRadius: 999,
    backgroundColor: "rgba(255,255,255,0.15)",
    borderWidth: 1,
    borderColor: "rgba(255,255,255,0.25)",
  },
  headerBtnText: {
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
    marginTop: 14,
    marginHorizontal: 14,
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
  sectionBody: {
    padding: 14,
    backgroundColor: T.slate100,
  },
  // --- One card per appointment entry ---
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
  nextBadge: {
    borderRadius: 999,
    backgroundColor: T.green700,
    paddingHorizontal: 10,
    paddingVertical: 4,
  },
  nextBadgeText: {
    fontSize: 10,
    fontWeight: "800",
    letterSpacing: 0.4,
    textTransform: "uppercase",
    color: T.white,
  },
  listTitle: {
    fontSize: 15,
    fontWeight: "800",
    color: T.slate800,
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
  serviceBlock: {
    marginBottom: 4,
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
  // --- Services: first one always visible, the rest behind "Show all" ---
  showAllServicesButton: {
    flexDirection: "row",
    alignItems: "center",
    gap: 4,
    alignSelf: "flex-start",
    marginTop: 6,
    borderRadius: 999,
    borderWidth: 1,
    borderColor: T.slate200,
    backgroundColor: T.slate50,
    paddingHorizontal: 10,
    paddingVertical: 5,
  },
  showAllServicesText: {
    fontSize: 10,
    fontWeight: "700",
    color: T.green700,
  },
  // --- Top-level tab row: Upcoming Appointments / History ---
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
  // --- One full-width filter "tab": Dependents ---
  dependentFilterButton: {
    flexDirection: "row",
    alignItems: "center",
    justifyContent: "center",
    gap: 6,
    width: "100%",
    paddingTop: 10,
    paddingBottom: 10,
    backgroundColor: T.white,
    borderTopWidth: 1,
    borderTopColor: T.slate100,
  },
  dependentFilterButtonActive: {
    backgroundColor: T.green700,
    borderTopColor: T.green700,
  },
  dependentFilterText: {
    fontSize: 13,
    fontWeight: "700",
    color: T.slate500,
  },
  dependentFilterTextActive: {
    color: T.white,
  },
  listCountRow: {
    flexDirection: "row",
    alignItems: "center",
    justifyContent: "space-between",
    gap: 12,
    paddingHorizontal: 16,
    paddingTop: 12,
    paddingBottom: 4,
  },
  listCountText: {
    flex: 1,
    fontSize: 11,
    color: T.slate500,
  },
  loadMoreButton: {
    alignSelf: "center",
    flexDirection: "row",
    alignItems: "center",
    justifyContent: "center",
    gap: 6,
    marginTop: 14,
    marginBottom: 12,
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
    fontSize: 11,
    color: T.slate500,
    lineHeight: 16,
    textAlign: "center",
    maxWidth: 250,
  },

  // ── Cancellation ───────────────────────────────────────────────────────────
  cancelButton: {
    flexDirection: "row",
    alignItems: "center",
    justifyContent: "center",
    gap: 6,
    marginTop: 12,
    borderRadius: 999,
    borderWidth: 1,
    borderColor: "rgba(185,28,28,0.28)",
    backgroundColor: "rgba(239,68,68,0.06)",
    paddingVertical: 10,
  },
  cancelButtonText: {
    fontSize: 12,
    fontWeight: "700",
    color: T.red700,
  },
  cancelPendingNote: {
    flexDirection: "row",
    alignItems: "flex-start",
    gap: 8,
    marginTop: 12,
    borderRadius: 12,
    borderWidth: 1,
    borderColor: "rgba(180,83,9,0.28)",
    backgroundColor: "rgba(245,158,11,0.10)",
    paddingHorizontal: 12,
    paddingVertical: 10,
  },
  cancelPendingText: {
    flex: 1,
    fontSize: 11,
    fontWeight: "600",
    color: T.amber700,
    lineHeight: 16,
  },
  modalBackdrop: {
    ...StyleSheet.absoluteFill,
    backgroundColor: "rgba(15,23,42,0.45)",
  },
  confirmSheet: {
    position: "absolute",
    left: 0,
    right: 0,
    bottom: 0,
    backgroundColor: T.white,
    borderTopLeftRadius: 18,
    borderTopRightRadius: 18,
    borderWidth: 1,
    borderColor: T.slate200,
    overflow: "hidden",
  },
  confirmHeader: {
    paddingHorizontal: 18,
    paddingTop: 18,
    paddingBottom: 6,
  },
  confirmIconWrap: {
    width: 40,
    height: 40,
    borderRadius: 20,
    backgroundColor: "rgba(239,68,68,0.10)",
    alignItems: "center",
    justifyContent: "center",
    marginBottom: 10,
  },
  confirmTitle: {
    fontSize: 16,
    fontWeight: "800",
    color: T.slate900,
    marginBottom: 4,
  },
  confirmSubtitle: {
    fontSize: 12,
    color: T.slate600,
    lineHeight: 17,
  },
  confirmDetailCard: {
    marginHorizontal: 18,
    marginTop: 12,
    borderRadius: 14,
    borderWidth: 1,
    borderColor: T.slate200,
    backgroundColor: T.slate50,
    paddingHorizontal: 12,
    paddingVertical: 10,
    gap: 6,
  },
  confirmDetailRow: {
    flexDirection: "row",
    alignItems: "center",
    gap: 8,
  },
  confirmDetailText: {
    flex: 1,
    fontSize: 12,
    fontWeight: "600",
    color: T.slate700,
    lineHeight: 16,
  },
  confirmActions: {
    flexDirection: "row",
    gap: 10,
    paddingHorizontal: 18,
    paddingTop: 16,
    paddingBottom: 20,
  },
  confirmKeepButton: {
    flex: 1,
    borderRadius: 999,
    borderWidth: 1,
    borderColor: T.slate200,
    backgroundColor: T.white,
    paddingVertical: 12,
    alignItems: "center",
    justifyContent: "center",
  },
  confirmKeepText: {
    fontSize: 12,
    fontWeight: "700",
    color: T.slate700,
  },
  confirmCancelButton: {
    flex: 1.3,
    borderRadius: 999,
    backgroundColor: T.red700,
    paddingVertical: 12,
    alignItems: "center",
    justifyContent: "center",
  },
  confirmCancelButtonText: {
    fontSize: 12,
    fontWeight: "700",
    color: T.white,
  },
});
