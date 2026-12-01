import { Ionicons } from "@expo/vector-icons";
import { useFocusEffect, useLocalSearchParams, useRouter } from "expo-router";
import type { ReactNode } from "react";
import React, {
  useCallback,
  useEffect,
  useMemo,
  useRef,
  useState,
} from "react";
import {
  Animated,
  Image,
  Modal,
  Pressable,
  ScrollView,
  StyleProp,
  StyleSheet,
  Text,
  TextInput,
  View,
  ViewStyle,
} from "react-native";

import AppScreen, { LOGO_SOURCE } from "@/components/AppScreen";
import { API_BASE_URL } from "@/lib/api";
import { useI18n, type TranslationKey } from "@/lib/i18n";

type Translate = (
  key: TranslationKey,
  params?: Record<string, string | number>,
) => string;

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

// The patient booking flow always creates a *scheduled* appointment, so only
// consultation services that can actually be booked ahead of time are offered.
// Departments come from the services' own `service_dept` (via the
// /services/departments endpoint) instead of a hard-coded list, so the admin
// catalogue stays the single source of truth.
const BOOKABLE_SERVICE_CATEGORY = "consultation";
const BOOKABLE_SERVICE_TYPE = "scheduled";

// Mirrors AppointmentController::MAX_OPEN_APPOINTMENTS so the copy shown to the
// patient matches the limit the server actually enforces.
const MAX_OPEN_APPOINTMENTS = 5;

// The department and service pickers page ten at a time, matching the server's
// per_page so "Load more" appends exactly one more page.
const PICKER_PAGE_SIZE = 10;

const DAY_LABELS = ["Sun", "Mon", "Tue", "Wed", "Thu", "Fri", "Sat"];
const MONTH_LABELS = [
  "January",
  "February",
  "March",
  "April",
  "May",
  "June",
  "July",
  "August",
  "September",
  "October",
  "November",
  "December",
];

type ServiceOption = {
  id: string;
  name: string;
  /** service_dept - the department this service belongs to. */
  department: string;
  description: string;
  price: number | null;
  durationMinutes: number | null;
};

type CalendarCell = {
  key: string;
  date: Date | null;
  inMonth: boolean;
};

/** One row from GET /services/departments. */
type DepartmentOption = {
  name: string;
  serviceCount: number;
};

/** An open booking the patient already holds - shown in the confirmation sheet. */
type OpenAppointment = {
  id: string;
  status: string;
  /** YYYY-MM-DD, used for the one-booking-per-day rule. */
  dateKey: string;
  dateLabel: string;
  timeLabel: string;
  doctor: string;
};

type AnimatedCardProps = {
  children: ReactNode;
  delay?: number;
  style?: StyleProp<ViewStyle>;
};

type SectionCardProps = {
  title: string;
  subtitle?: string;
  badge?: string;
  /** Renders the red asterisk - every step of this form is mandatory. */
  required?: boolean;
  delay?: number;
  style?: StyleProp<ViewStyle>;
  collapsed?: boolean;
  summary?: ReactNode;
  onToggleCollapse?: () => void;
  children: ReactNode;
};

// The service picker is a two-step sheet: choose a department first, then tick
// one or more of its services. Both steps page ten at a time from the server
// and re-query as the patient types, so the lists are backed by
// /services/departments and /services rather than a single upfront download.
type ServiceSelectionSheetProps = {
  visible: boolean;
  step: "department" | "service";
  activeDepartment: string;
  departments: DepartmentOption[];
  serviceOptions: ServiceOption[];
  selectedServiceIds: string[];
  searchQuery: string;
  onSearchChange: (value: string) => void;
  loading: boolean;
  loadingMore: boolean;
  total: number;
  hasMore: boolean;
  onLoadMore: () => void;
  onClose: () => void;
  onSelectDepartment: (name: string) => void;
  onBack: () => void;
  onToggleService: (service: ServiceOption) => void;
  /** Set when the load failed, so the sheet can show it instead of an empty list. */
  error: string;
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

function SectionCard({
  title,
  subtitle,
  badge,
  required = false,
  delay = 0,
  style,
  collapsed = false,
  summary,
  onToggleCollapse,
  children,
}: SectionCardProps) {
  return (
    <AnimatedCard delay={delay} style={[styles.sectionCard, style]}>
      <View style={styles.sectionHeader}>
        <View style={styles.sectionHeaderMain}>
          {badge ? (
            <View style={styles.sectionBadge}>
              <Text style={styles.sectionBadgeText}>{badge}</Text>
            </View>
          ) : null}
          <View style={{ flex: 1 }}>
            <View style={styles.sectionTitleRow}>
              <Text style={styles.sectionTitle}>{title}</Text>
              {required ? <Text style={styles.requiredMark}>*</Text> : null}
            </View>
            {subtitle ? (
              <Text style={styles.sectionSubtitle}>{subtitle}</Text>
            ) : null}
            {summary ? (
              <View style={styles.sectionSummaryWrap}>{summary}</View>
            ) : null}
          </View>
        </View>
        {onToggleCollapse ? (
          <Pressable
            onPress={onToggleCollapse}
            style={({ pressed }) => [
              styles.sectionToggleButton,
              pressed && { opacity: 0.8 },
            ]}
          >
            <Ionicons
              name={collapsed ? "chevron-down" : "chevron-up"}
              size={18}
              color={T.slate600}
            />
          </Pressable>
        ) : null}
      </View>
      {!collapsed ? <View style={styles.sectionBody}>{children}</View> : null}
    </AnimatedCard>
  );
}

// The service picker: choose a department, then tick its services. Both steps
// search and page against the server rather than slicing a downloaded list.
function ServiceSelectionSheet({
  visible,
  step,
  activeDepartment,
  departments,
  serviceOptions,
  selectedServiceIds,
  searchQuery,
  onSearchChange,
  loading,
  loadingMore,
  total,
  hasMore,
  onLoadMore,
  onClose,
  onSelectDepartment,
  onBack,
  onToggleService,
  error,
}: ServiceSelectionSheetProps) {
  const { t } = useI18n();
  const isDepartmentStep = step === "department";
  const showEmptyState = !loading && !error && total === 0;

  return (
    <Modal
      visible={visible}
      transparent
      animationType="fade"
      onRequestClose={onClose}
    >
      <Pressable style={styles.modalBackdrop} onPress={onClose}>
        <View />
      </Pressable>
      <View style={styles.sheet}>
        <View style={styles.sheetHeader}>
          {!isDepartmentStep ? (
            <Pressable
              onPress={onBack}
              style={({ pressed }) => [
                styles.sheetBackButton,
                pressed && { opacity: 0.75 },
              ]}
            >
              <Ionicons name="chevron-back" size={18} color={T.slate700} />
            </Pressable>
          ) : null}
          <View style={{ flex: 1 }}>
            <Text style={styles.sheetTitle}>
              {isDepartmentStep
                ? t("booking.sheet.departmentTitle")
                : activeDepartment}
            </Text>
            <Text style={styles.sheetSubtitle}>
              {isDepartmentStep
                ? t("booking.sheet.departmentSub")
                : t("booking.sheet.serviceSub")}
            </Text>
          </View>
          <Pressable
            style={({ pressed }) => [
              styles.sheetClose,
              pressed && { opacity: 0.75 },
            ]}
            onPress={onClose}
          >
            <Ionicons name="close" size={18} color={T.slate700} />
          </Pressable>
        </View>

        {/* Both steps are searchable, and each keystroke re-queries the server
            so paging never strands the patient on a stale page. */}
        <View style={styles.searchBarWrap}>
          <View style={styles.searchInputWrap}>
            <Ionicons name="search" size={16} color={T.slate400} />
            <TextInput
              value={searchQuery}
              onChangeText={onSearchChange}
              placeholder={
                isDepartmentStep
                  ? t("booking.sheet.searchDepartments")
                  : t("booking.sheet.searchServices")
              }
              placeholderTextColor={T.slate400}
              style={styles.searchInput}
              autoCorrect={false}
            />
            {searchQuery.length > 0 ? (
              <Pressable
                onPress={() => onSearchChange("")}
                hitSlop={8}
                style={({ pressed }) => [pressed && { opacity: 0.7 }]}
              >
                <Ionicons name="close-circle" size={16} color={T.slate400} />
              </Pressable>
            ) : null}
          </View>
        </View>

        <ScrollView
          style={styles.sheetScroll}
          contentContainerStyle={styles.sheetScrollContent}
          keyboardShouldPersistTaps="handled"
        >
          {error ? (
            <Text style={styles.sheetErrorText}>{error}</Text>
          ) : showEmptyState ? (
            <Text style={styles.helperText}>
              {isDepartmentStep
                ? t("booking.sheet.noDepartments")
                : t("booking.sheet.noServices")}
            </Text>
          ) : isDepartmentStep ? (
            departments.map((department) => (
              <Pressable
                key={department.name}
                onPress={() => onSelectDepartment(department.name)}
                style={({ pressed }) => [
                  styles.sheetOption,
                  pressed && { opacity: 0.85 },
                ]}
              >
                <View style={{ flex: 1 }}>
                  <Text style={styles.sheetOptionLabel}>{department.name}</Text>
                  <Text style={styles.sheetOptionDescription}>
                    {t(
                      department.serviceCount === 1
                        ? "booking.departmentServiceCountOne"
                        : "booking.departmentServiceCountMany",
                      { count: department.serviceCount },
                    )}
                  </Text>
                </View>
                <Ionicons name="chevron-forward" size={18} color={T.slate400} />
              </Pressable>
            ))
          ) : (
            serviceOptions.map((option) => {
              const selected = selectedServiceIds.includes(option.id);
              return (
                <Pressable
                  key={option.id}
                  onPress={() => onToggleService(option)}
                  style={({ pressed }) => [
                    styles.sheetOption,
                    selected && styles.sheetOptionActive,
                    pressed && { opacity: 0.85 },
                  ]}
                >
                  <View style={{ flex: 1 }}>
                    <Text
                      style={[
                        styles.sheetOptionLabel,
                        selected && styles.sheetOptionLabelActive,
                      ]}
                    >
                      {option.name}
                    </Text>
                    <Text style={styles.sheetOptionDescription}>
                      {getServiceDescription(option, t)}
                    </Text>
                    <Text style={styles.sheetOptionMeta}>
                      {`${formatPriceLabel(option.price, t)} • ${formatDurationLabel(option.durationMinutes, t)}`}
                    </Text>
                  </View>
                  <Ionicons
                    name={selected ? "checkbox" : "square-outline"}
                    size={20}
                    color={selected ? T.green700 : T.slate400}
                  />
                </Pressable>
              );
            })
          )}

          {loading ? (
            <Text style={styles.helperText}>
              {isDepartmentStep
                ? t("booking.sheet.loadingDepartments")
                : t("booking.sheet.loadingServices")}
            </Text>
          ) : null}

          {hasMore ? (
            <Pressable
              onPress={onLoadMore}
              disabled={loadingMore}
              style={({ pressed }) => [
                styles.loadMoreButton,
                loadingMore && { opacity: 0.6 },
                pressed && !loadingMore && { opacity: 0.85 },
              ]}
            >
              <Text style={styles.loadMoreButtonText}>
                {loadingMore
                  ? t("common.loading")
                  : t("booking.sheet.loadMore", { count: total })}
              </Text>
            </Pressable>
          ) : null}
        </ScrollView>
      </View>
    </Modal>
  );
}

function formatPriceLabel(value: number | null, t: Translate): string {
  if (typeof value !== "number" || Number.isNaN(value))
    return t("booking.priceUnavailable");
  return `P ${value.toFixed(2)}`;
}

function formatDurationLabel(value: number | null, t: Translate): string {
  if (typeof value !== "number" || Number.isNaN(value) || value <= 0)
    return t("booking.durationUnavailable");
  return t("booking.durationMins", { count: value });
}

function normalizeCompareValue(value: string): string {
  return value.trim().toLowerCase().replace(/\s+/g, " ");
}

function getServiceDescription(service: ServiceOption, t: Translate): string {
  const description =
    typeof service.description === "string" ? service.description.trim() : "";
  if (!description) return t("booking.noDescription");
  if (
    normalizeCompareValue(description) === normalizeCompareValue(service.name)
  )
    return t("booking.noDescription");
  return description;
}

function toDateKey(date: Date): string {
  const year = date.getFullYear();
  const month = String(date.getMonth() + 1).padStart(2, "0");
  const day = String(date.getDate()).padStart(2, "0");
  return `${year}-${month}-${day}`;
}

function fromDateKey(dateKey: string): Date {
  const [year, month, day] = dateKey.split("-").map((value) => Number(value));
  return new Date(year, (month || 1) - 1, day || 1);
}

function formatDateLabel(dateKey: string): string {
  const date = fromDateKey(dateKey);
  return `${MONTH_LABELS[date.getMonth()]} ${date.getDate()}, ${date.getFullYear()}`;
}

function buildCalendarCells(monthDate: Date): CalendarCell[] {
  const first = new Date(monthDate.getFullYear(), monthDate.getMonth(), 1);
  const start = new Date(first);
  start.setDate(first.getDate() - first.getDay());

  // Five rows is the shape the card is built around. A month whose 1st lands on
  // a Friday or Saturday runs one week long; that sixth row is added instead of
  // letting the month's last day or two fall off the calendar.
  const daysInMonth = new Date(
    monthDate.getFullYear(),
    monthDate.getMonth() + 1,
    0,
  ).getDate();
  const rows = first.getDay() + daysInMonth > 35 ? 6 : 5;

  return Array.from({ length: rows * 7 }, (_, index) => {
    const date = new Date(start);
    date.setDate(start.getDate() + index);
    return {
      key: toDateKey(date),
      date,
      inMonth: date.getMonth() === monthDate.getMonth(),
    };
  });
}

function readRouteParam(value: string | string[] | undefined): string {
  if (Array.isArray(value))
    return typeof value[0] === "string" ? value[0].trim() : "";
  return typeof value === "string" ? value.trim() : "";
}

/** One label/value line inside the pre-submit review sheet. */
function ConfirmRow({ label, value }: { label: string; value: string }) {
  return (
    <View style={styles.confirmRow}>
      <Text style={styles.confirmRowLabel}>{label}</Text>
      <Text style={styles.confirmRowValue}>{value}</Text>
    </View>
  );
}

export default function BookingScreen() {
  const router = useRouter();
  const { t } = useI18n();
  const params = useLocalSearchParams<{
    patient_id?: string | string[];
    patient_name?: string | string[];
  }>();
  const currentUserId = Number((globalThis as any)?.currentUser?.user_id ?? 0);
  const requestedPatientId = Number(readRouteParam(params.patient_id));
  const targetPatientId =
    requestedPatientId > 0 ? requestedPatientId : currentUserId;
  const targetPatientName = readRouteParam(params.patient_name);
  const isDependentBooking =
    targetPatientId > 0 &&
    currentUserId > 0 &&
    targetPatientId !== currentUserId;
  // Ticked services are kept as full records so the summary, the confirmation
  // sheet and the submit payload can all use them without the app holding the
  // whole catalogue - the picker only ever has the page it fetched.
  const [selectedServices, setSelectedServices] = useState<ServiceOption[]>([]);
  const [selectedDateKey, setSelectedDateKey] = useState("");
  const [reason, setReason] = useState("");

  const [displayMonth, setDisplayMonth] = useState(() => {
    const now = new Date();
    return new Date(now.getFullYear(), now.getMonth(), 1);
  });
  const [stepOneCollapsed, setStepOneCollapsed] = useState(false);
  const [stepTwoCollapsed, setStepTwoCollapsed] = useState(false);
  const [serviceSheetOpen, setServiceSheetOpen] = useState(false);
  const [serviceSheetStep, setServiceSheetStep] = useState<
    "department" | "service"
  >("department");
  const [activeDepartment, setActiveDepartment] = useState("");
  const [serviceSearchQuery, setServiceSearchQuery] = useState("");

  // Department step of the picker: paged and searched on the server.
  const [departments, setDepartments] = useState<DepartmentOption[]>([]);
  const [departmentPage, setDepartmentPage] = useState(1);
  const [departmentTotal, setDepartmentTotal] = useState(0);
  const [departmentHasMore, setDepartmentHasMore] = useState(false);
  const [departmentLoading, setDepartmentLoading] = useState(false);
  const [departmentLoadingMore, setDepartmentLoadingMore] = useState(false);
  const [departmentError, setDepartmentError] = useState("");

  // Service step of the picker: mirrored paging and search.
  const [pickerServices, setPickerServices] = useState<ServiceOption[]>([]);
  const [servicePage, setServicePage] = useState(1);
  const [serviceTotal, setServiceTotal] = useState(0);
  const [serviceHasMore, setServiceHasMore] = useState(false);
  const [serviceLoading, setServiceLoading] = useState(false);
  const [serviceLoadingMore, setServiceLoadingMore] = useState(false);
  const [serviceError, setServiceError] = useState("");

  const [loading, setLoading] = useState(false);
  const [booking, setBooking] = useState(false);
  const [pageScrollEnabled, setPageScrollEnabled] = useState(true);

  // The patient's open bookings, used for the max-5 cap, the one-booking-per-
  // day rule, the notice at the top and the confirmation sheet.
  const [openAppointments, setOpenAppointments] = useState<OpenAppointment[]>(
    [],
  );
  // Whether another booking still fits under the five-booking cap. This comes
  // from the server rather than from the list above: the cap counts pending
  // requests too, and those are deliberately kept out of that list.
  const [canBookMore, setCanBookMore] = useState(true);
  // The "appointment requests" sheet - pending bookings waiting on reception.
  const [requestsVisible, setRequestsVisible] = useState(false);

  const [error, setError] = useState("");
  const [success, setSuccess] = useState("");
  const [validationError, setValidationError] = useState("");
  const [confirmVisible, setConfirmVisible] = useState(false);
  // Snapshot of what was booked, kept so the success sheet can still show the
  // details after the form has been cleared.
  const [successSummary, setSuccessSummary] = useState<{
    department: string;
    services: string;
    date: string;
    reason: string;
  } | null>(null);

  const selectedServiceIds = useMemo(
    () => selectedServices.map((service) => service.id),
    [selectedServices],
  );
  const selectedDepartment = selectedServices[0]?.department ?? "";
  const calendarCells = useMemo(
    () => buildCalendarCells(displayMonth),
    [displayMonth],
  );
  const todayKey = useMemo(() => toDateKey(new Date()), []);

  // Days the patient already holds a booking on - bookings must not share a day.
  // Pending requests count here too, matching the server's own rule.
  const bookedDateKeys = useMemo(
    () => new Set(openAppointments.map((appointment) => appointment.dateKey)),
    [openAppointments],
  );
  // A pending booking is still a request awaiting reception, so it is listed in
  // its own sheet instead of being presented as a booked appointment.
  const confirmedAppointments = useMemo(
    () =>
      openAppointments.filter(
        (appointment) => appointment.status === "confirmed",
      ),
    [openAppointments],
  );
  const requestedAppointments = useMemo(
    () =>
      openAppointments.filter(
        (appointment) => appointment.status === "pending",
      ),
    [openAppointments],
  );
  const reachedMaxAppointments = !canBookMore;
  const selectedDateAlreadyBooked =
    selectedDateKey.length > 0 && bookedDateKeys.has(selectedDateKey);

  // Explains, up front, why another booking may or may not be allowed.
  const bookingNotice = reachedMaxAppointments
    ? t("booking.notice.max", { max: MAX_OPEN_APPOINTMENTS })
    : confirmedAppointments.length > 0
      ? t(
          confirmedAppointments.length === 1
            ? "booking.notice.existingOne"
            : "booking.notice.existingMany",
          { count: confirmedAppointments.length },
        )
      : "";

  const stepOneSummary = useMemo(() => {
    if (selectedServices.length === 0) return null;

    return (
      <View style={styles.summaryStack}>
        <Text style={styles.summaryText}>
          {selectedDepartment || t("booking.selectedServicesFallback")}
        </Text>
        {selectedServices.slice(0, 2).map((service) => (
          <Text key={service.id} style={styles.summaryText}>
            {`${service.name} • ${formatPriceLabel(service.price, t)} • ${formatDurationLabel(service.durationMinutes, t)}`}
          </Text>
        ))}
        {selectedServices.length > 2 ? (
          <Text style={styles.summaryText}>
            {t("booking.moreServices", {
              count: selectedServices.length - 2,
            })}
          </Text>
        ) : null}
      </View>
    );
  }, [selectedDepartment, selectedServices, t]);

  const stepTwoSummary = useMemo(() => {
    if (!selectedDateKey) return null;

    return (
      <View style={styles.summaryStack}>
        <Text style={styles.summaryText}>
          {formatDateLabel(selectedDateKey)}
        </Text>
      </View>
    );
  }, [selectedDateKey]);

  // Loads the patient's open bookings. Everything the screen gates on - the
  // five-booking cap, one booking per day, and the confirmation sheet's list -
  // comes from this one call, so it is refreshed after every submit.
  const loadOpenAppointments = useCallback(async () => {
    const token = (globalThis as any)?.apiToken as string | undefined;
    if (!token) {
      router.replace("/screenviews/aut-landing/login-screen" as any);
      return;
    }

    // Only SCHEDULED bookings count towards the five-booking cap and the
    // one-booking-per-day rule, so walk-in visits are excluded here - otherwise
    // being seen today would look like "you already have a booking today".
    const params = new URLSearchParams({ appointment_type: "scheduled" });
    if (requestedPatientId > 0) {
      params.set("patient_id", String(targetPatientId));
    }
    const query = `?${params.toString()}`;

    const response = await fetch(
      `${API_BASE_URL}/appointments/active-exists${query}`,
      {
        headers: {
          Accept: "application/json",
          Authorization: `Bearer ${token}`,
        },
      },
    );
    const data = await response.json().catch(() => ({}));

    if (!response.ok) {
      throw new Error(
        typeof data?.message === "string" && data.message.length > 0
          ? data.message
          : t("booking.err.loadOpen"),
      );
    }

    const rows = Array.isArray(data?.appointments) ? data.appointments : [];

    // The cap is the server's call, so its answer is what blocks the form -
    // rather than counting the rows below, which also carry pending requests.
    setCanBookMore(data?.can_book !== false);

    setOpenAppointments(
      rows.map((row: any) => {
        const raw =
          typeof row?.appointment_datetime === "string"
            ? row.appointment_datetime
            : "";
        const parsed = raw ? new Date(raw) : null;
        const valid = parsed !== null && !Number.isNaN(parsed.getTime());
        // A brand-new request only carries a date, so its timestamp is
        // midnight - showing "12:00 AM" as the time would be misleading.
        const hasTime =
          valid && !(parsed!.getHours() === 0 && parsed!.getMinutes() === 0);

        return {
          id: String(row?.appointment_id ?? ""),
          status: String(row?.status ?? ""),
          dateKey: valid ? toDateKey(parsed!) : "",
          dateLabel: valid
            ? parsed!.toLocaleDateString()
            : t("booking.pending.date"),
          timeLabel: hasTime
            ? parsed!.toLocaleTimeString([], {
                hour: "2-digit",
                minute: "2-digit",
              })
            : t("booking.pending.time"),
          doctor:
            typeof row?.doctor_name === "string" && row.doctor_name.length > 0
              ? row.doctor_name
              : t("booking.pending.doctor"),
        };
      }),
    );
  }, [requestedPatientId, router, targetPatientId, t]);

  // Fetches one page of departments. Page 1 replaces the list (a fresh search),
  // a later page appends to it (Load more).
  const fetchDepartments = useCallback(
    async (page: number, search: string) => {
      const token = (globalThis as any)?.apiToken as string | undefined;
      if (!token) return;

      if (page === 1) {
        setDepartmentLoading(true);
      } else {
        setDepartmentLoadingMore(true);
      }
      setDepartmentError("");

      try {
        const query = new URLSearchParams({
          per_page: String(PICKER_PAGE_SIZE),
          page: String(page),
        });
        if (search.trim().length > 0) query.set("search", search.trim());

        const response = await fetch(
          `${API_BASE_URL}/services/departments?${query.toString()}`,
          {
            headers: {
              Accept: "application/json",
              Authorization: `Bearer ${token}`,
            },
          },
        );
        const data = await response.json().catch(() => ({}));

        if (!response.ok) {
          throw new Error(
            typeof data?.message === "string" && data.message.length > 0
              ? data.message
              : t("booking.err.loadDepartments"),
          );
        }

        const rows: DepartmentOption[] = (
          Array.isArray(data?.data) ? data.data : []
        )
          .map((row: any) => ({
            name: typeof row?.name === "string" ? row.name : "",
            serviceCount: Number(row?.service_count ?? 0),
          }))
          .filter((row: DepartmentOption) => row.name.length > 0);

        setDepartments((current) =>
          page === 1 ? rows : [...current, ...rows],
        );
        setDepartmentPage(page);
        setDepartmentTotal(Number(data?.total ?? rows.length));
        setDepartmentHasMore(page < Number(data?.last_page ?? page));
      } catch (fetchError) {
        setDepartmentError(
          fetchError instanceof Error
            ? fetchError.message
            : t("booking.err.loadDepartments"),
        );
        if (page === 1) setDepartments([]);
      } finally {
        setDepartmentLoading(false);
        setDepartmentLoadingMore(false);
      }
    },
    [t],
  );

  // The service step mirrors the department step exactly.
  const fetchServices = useCallback(
    async (page: number, department: string, search: string) => {
      const token = (globalThis as any)?.apiToken as string | undefined;
      if (!token || department.length === 0) return;

      if (page === 1) {
        setServiceLoading(true);
      } else {
        setServiceLoadingMore(true);
      }
      setServiceError("");

      try {
        const query = new URLSearchParams({
          category: BOOKABLE_SERVICE_CATEGORY,
          service_type: BOOKABLE_SERVICE_TYPE,
          dept: department,
          per_page: String(PICKER_PAGE_SIZE),
          page: String(page),
          sort: "name_asc",
        });
        if (search.trim().length > 0) query.set("search", search.trim());

        const response = await fetch(
          `${API_BASE_URL}/services?${query.toString()}`,
          {
            headers: {
              Accept: "application/json",
              Authorization: `Bearer ${token}`,
            },
          },
        );
        const data = await response.json().catch(() => ({}));

        if (!response.ok) {
          throw new Error(
            typeof data?.message === "string" && data.message.length > 0
              ? data.message
              : t("booking.err.loadServices"),
          );
        }

        const rows: ServiceOption[] = (
          Array.isArray(data?.data) ? data.data : []
        )
          .map((row: any) => ({
            id: String(row?.service_id ?? ""),
            name: typeof row?.service_name === "string" ? row.service_name : "",
            department:
              typeof row?.service_dept === "string"
                ? row.service_dept.trim()
                : "",
            description:
              typeof row?.description === "string" ? row.description : "",
            price:
              typeof row?.price === "number"
                ? row.price
                : row?.price != null
                  ? Number(row.price)
                  : null,
            durationMinutes:
              typeof row?.duration_minutes === "number"
                ? row.duration_minutes
                : row?.duration_minutes != null
                  ? Number(row.duration_minutes)
                  : null,
          }))
          .filter((row: ServiceOption) => row.id.length > 0);

        setPickerServices((current) =>
          page === 1 ? rows : [...current, ...rows],
        );
        setServicePage(page);
        setServiceTotal(Number(data?.total ?? rows.length));
        setServiceHasMore(page < Number(data?.last_page ?? page));
      } catch (fetchError) {
        setServiceError(
          fetchError instanceof Error
            ? fetchError.message
            : t("booking.err.loadServices"),
        );
        if (page === 1) setPickerServices([]);
      } finally {
        setServiceLoading(false);
        setServiceLoadingMore(false);
      }
    },
    [t],
  );

  // Re-runs on every focus, so a booking made elsewhere - or a request
  // reception has just approved - is reflected without a manual reload.
  useFocusEffect(
    useCallback(() => {
      let cancelled = false;

      async function loadInitialData() {
        setLoading(true);
        setError("");

        try {
          const token = (globalThis as any)?.apiToken as string | undefined;
          if (!token) {
            router.replace("/screenviews/aut-landing/login-screen" as any);
            return;
          }
          await loadOpenAppointments();
        } catch (loadError) {
          if (!cancelled) {
            setError(
              loadError instanceof Error
                ? loadError.message
                : t("booking.err.loadOptions"),
            );
          }
        } finally {
          if (!cancelled) setLoading(false);
        }
      }

      loadInitialData();
      return () => {
        cancelled = true;
      };
    }, [loadOpenAppointments, router, t]),
  );

  // Re-query the department list as the patient types. Debounced so a fast
  // typist does not fire a request per character.
  useEffect(() => {
    if (!serviceSheetOpen || serviceSheetStep !== "department") return;

    const handle = setTimeout(
      () => {
        void fetchDepartments(1, serviceSearchQuery);
      },
      serviceSearchQuery.trim().length > 0 ? 300 : 0,
    );

    return () => clearTimeout(handle);
  }, [
    serviceSheetOpen,
    serviceSheetStep,
    serviceSearchQuery,
    fetchDepartments,
  ]);

  useEffect(() => {
    if (
      !serviceSheetOpen ||
      serviceSheetStep !== "service" ||
      activeDepartment.length === 0
    )
      return;

    const handle = setTimeout(
      () => {
        void fetchServices(1, activeDepartment, serviceSearchQuery);
      },
      serviceSearchQuery.trim().length > 0 ? 300 : 0,
    );

    return () => clearTimeout(handle);
  }, [
    serviceSheetOpen,
    serviceSheetStep,
    activeDepartment,
    serviceSearchQuery,
    fetchServices,
  ]);

  function isDateSelectable(date: Date | null, inMonth: boolean): boolean {
    if (!date || !inMonth) return false;
    return toDateKey(date) >= todayKey;
  }

  function openServiceSheet() {
    setServiceSearchQuery("");
    if (selectedDepartment) {
      setActiveDepartment(selectedDepartment);
      setServiceSheetStep("service");
    } else {
      setActiveDepartment("");
      setServiceSheetStep("department");
    }
    setServiceSheetOpen(true);
  }

  function chooseDepartmentInSheet(name: string) {
    // Moving to a different department than the one already selected clears the
    // previous picks - the server requires every consultation in one department.
    if (selectedDepartment && selectedDepartment !== name) {
      setSelectedServices([]);
      setSelectedDateKey("");
      setStepOneCollapsed(false);
      setStepTwoCollapsed(false);
    }
    setServiceSearchQuery("");
    setActiveDepartment(name);
    setServiceSheetStep("service");
  }

  function backToDepartmentStep() {
    setServiceSearchQuery("");
    setServiceSheetStep("department");
  }

  function closeServiceSheet() {
    setServiceSheetOpen(false);
    setServiceSearchQuery("");
  }

  function toggleService(service: ServiceOption) {
    setError("");
    setSuccess("");
    setValidationError("");

    const alreadySelected = selectedServices.some(
      (item) => item.id === service.id,
    );
    if (alreadySelected) {
      const next = selectedServices.filter((item) => item.id !== service.id);
      setSelectedServices(next);
      if ((next[0]?.department ?? "") !== selectedDepartment) {
        setSelectedDateKey("");
        setStepOneCollapsed(false);
        setStepTwoCollapsed(false);
      }
      return;
    }

    if (selectedDepartment && selectedDepartment !== service.department) {
      setError(t("booking.err.sameDepartment"));
      return;
    }

    setSelectedServices((current) => [...current, service]);
    setStepOneCollapsed(false);
  }

  // Shown under the Submit button, next to the field it refers to.
  function validateForm(): string {
    if (selectedServices.length === 0) return t("booking.err.chooseService");
    if (!selectedDateKey) return t("booking.err.chooseDate");
    if (!reason.trim()) return t("booking.err.addReason");

    if (reachedMaxAppointments) {
      return t("booking.notice.max", { max: MAX_OPEN_APPOINTMENTS });
    }
    if (selectedDateAlreadyBooked) {
      return t("booking.err.dateBooked", {
        date: formatDateLabel(selectedDateKey),
      });
    }

    return "";
  }

  function handleReviewBooking() {
    setError("");
    setSuccess("");

    const message = validateForm();
    setValidationError(message);

    if (message) {
      // Leave the steps expanded so the patient can see what is still missing.
      setStepOneCollapsed(false);
      setStepTwoCollapsed(false);
      return;
    }

    setConfirmVisible(true);
  }

  async function submitBooking() {
    setError("");
    setSuccess("");
    setBooking(true);

    try {
      const token = (globalThis as any)?.apiToken as string | undefined;
      if (!token) {
        router.replace("/screenviews/aut-landing/login-screen" as any);
        return;
      }

      const response = await fetch(`${API_BASE_URL}/appointments`, {
        method: "POST",
        headers: {
          "Content-Type": "application/json",
          Accept: "application/json",
          Authorization: `Bearer ${token}`,
        },
        body: JSON.stringify({
          ...(requestedPatientId > 0 ? { patient_id: targetPatientId } : {}),
          appointment_type: "scheduled",
          appointment_datetime: `${selectedDateKey} 00:00:00`,
          reason_for_visit: reason.trim(),
          service_ids: selectedServices.map((service) => Number(service.id)),
        }),
      });

      const data = await response.json().catch(() => ({}));
      setConfirmVisible(false);

      if (!response.ok) {
        const message =
          typeof data?.message === "string" && data.message.length > 0
            ? data.message
            : t("booking.err.book");
        setError(message);
        setValidationError(message);
        return;
      }

      setSuccessSummary({
        department: selectedDepartment,
        services: selectedServices.map((service) => service.name).join(", "),
        date: selectedDateKey ? formatDateLabel(selectedDateKey) : "",
        reason: reason.trim(),
      });
      setSuccess(t("booking.notice.submitted"));
      setValidationError("");
      setSelectedServices([]);
      setSelectedDateKey("");
      setReason("");
      setStepOneCollapsed(false);
      setStepTwoCollapsed(false);
      await loadOpenAppointments();
    } catch (requestError) {
      setConfirmVisible(false);
      const message =
        requestError instanceof Error
          ? requestError.message
          : t("common.networkError");
      setError(message);
    } finally {
      setBooking(false);
    }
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
            {t("booking.eyebrow")}
          </Text>
        </View>
        <Text style={styles.headerTitle}>{t("booking.title")}</Text>
        <Text style={styles.headerGreeting}>{t("booking.headerSub")}</Text>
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
    // AppScreen owns the safe area and the green header. The page keeps its own
    // ScrollView because nested pickers temporarily disable page scrolling.
    <AppScreen
      header={headerContent}
      scroll={false}
      contentStyle={styles.sheetContent}
    >
      <ScrollView
        style={styles.pageScroll}
        contentContainerStyle={styles.pageScrollContent}
        showsVerticalScrollIndicator={false}
        keyboardShouldPersistTaps="handled"
        nestedScrollEnabled
        scrollEnabled={pageScrollEnabled}
      >
        {error ? (
          <View style={[styles.messageBadge, styles.messageBadgeError]}>
            <Ionicons name="alert-circle" size={14} color={T.red700} />
            <Text style={[styles.messageBadgeText, { color: T.red700 }]}>
              {error}
            </Text>
          </View>
        ) : null}
        {/* Explains the booking limits up front instead of only failing at
              submit time. Turns red once the cap is actually reached. */}
        {bookingNotice ? (
          <View
            style={[
              styles.messageBadge,
              reachedMaxAppointments
                ? styles.messageBadgeError
                : styles.messageBadgeInfo,
            ]}
          >
            <Ionicons
              name={
                reachedMaxAppointments ? "alert-circle" : "information-circle"
              }
              size={14}
              color={reachedMaxAppointments ? T.red700 : T.green700}
            />
            <Text
              style={[
                styles.messageBadgeText,
                { color: reachedMaxAppointments ? T.red700 : T.green700 },
              ]}
            >
              {bookingNotice}
            </Text>
          </View>
        ) : null}
        {isDependentBooking ? (
          <View style={styles.contextBanner}>
            <Text style={styles.contextBannerTitle}>
              {t("booking.dependentBannerTitle")}
            </Text>
            <Text style={styles.contextBannerText}>
              {targetPatientName ||
                t("booking.dependentFallback", { id: targetPatientId })}
            </Text>
          </View>
        ) : null}

        {/* Appointment requests: the bookings still waiting on reception.
              Given their own sheet so a request is never mistaken for a
              confirmed slot in the flow below. */}
        <Pressable
          onPress={() => setRequestsVisible(true)}
          style={({ pressed }) => [
            styles.requestsTabButton,
            pressed && { opacity: 0.85 },
          ]}
        >
          <View style={styles.requestsTabIcon}>
            <Ionicons name="hourglass-outline" size={16} color={T.amber700} />
          </View>
          <View style={{ flex: 1 }}>
            <Text style={styles.requestsTabText}>
              {t("booking.requests.button")}
            </Text>
            <Text style={styles.requestsTabHint}>
              {requestedAppointments.length > 0
                ? t("booking.requests.hintCount", {
                    count: requestedAppointments.length,
                  })
                : t("booking.requests.hintNone")}
            </Text>
          </View>
          {requestedAppointments.length > 0 ? (
            <View style={styles.requestsTabBadge}>
              <Text style={styles.requestsTabBadgeText}>
                {requestedAppointments.length}
              </Text>
            </View>
          ) : null}
          <Ionicons name="chevron-forward" size={16} color={T.slate400} />
        </Pressable>

        <SectionCard
          title={t("booking.step.service")}
          subtitle={t("booking.step.serviceSub")}
          badge={t("booking.stepLabel", { step: 1 })}
          required
          delay={80}
          collapsed={stepOneCollapsed}
          summary={stepOneSummary}
          onToggleCollapse={() => setStepOneCollapsed((current) => !current)}
        >
          {/* The appointment is always "scheduled" here, so the type is no
                longer shown - the flow only ever books a scheduled visit. */}
          <Text style={styles.label}>{t("booking.departmentLabel")}</Text>
          <Pressable
            onPress={openServiceSheet}
            style={({ pressed }) => [
              styles.dropdownButton,
              pressed && { opacity: 0.85 },
            ]}
          >
            <View style={{ flex: 1 }}>
              <Text style={styles.dropdownValue}>
                {selectedServices.length > 0
                  ? selectedServices.map((service) => service.name).join(", ")
                  : t("booking.servicePlaceholder")}
              </Text>
              <Text style={styles.dropdownHint}>{selectedDepartment}</Text>
            </View>
            <Ionicons name="chevron-down" size={18} color={T.slate500} />
          </Pressable>

          {selectedServices.length > 0 ? (
            <View style={styles.selectedServicesSection}>
              {selectedServices.length > 1 ? (
                <Text style={styles.slideHint}>{t("booking.slideHint")}</Text>
              ) : null}
              <ScrollView
                horizontal
                nestedScrollEnabled
                directionalLockEnabled
                showsHorizontalScrollIndicator={false}
                style={styles.selectedServicesScroller}
                contentContainerStyle={styles.selectedServicesRow}
                onTouchStart={() => setPageScrollEnabled(false)}
                onTouchEnd={() => setPageScrollEnabled(true)}
                onTouchCancel={() => setPageScrollEnabled(true)}
                onScrollEndDrag={() => setPageScrollEnabled(true)}
                onMomentumScrollEnd={() => setPageScrollEnabled(true)}
              >
                {selectedServices.map((service) => (
                  <View key={service.id} style={styles.selectedServiceCard}>
                    <Text style={styles.selectedServiceTitle}>
                      {service.name}
                    </Text>
                    <Text style={styles.selectedServiceDescription}>
                      {getServiceDescription(service, t)}
                    </Text>
                    <Text style={styles.selectedServiceMeta}>
                      {formatPriceLabel(service.price, t)} ·{" "}
                      {formatDurationLabel(service.durationMinutes, t)}
                    </Text>
                  </View>
                ))}
              </ScrollView>
            </View>
          ) : null}
        </SectionCard>

        <SectionCard
          title={t("booking.step.date")}
          subtitle={t("booking.step.dateSub")}
          badge={t("booking.stepLabel", { step: 2 })}
          required
          delay={120}
          collapsed={stepTwoCollapsed}
          summary={stepTwoSummary}
          onToggleCollapse={() => setStepTwoCollapsed((current) => !current)}
        >
          <View style={styles.monthHeader}>
            <Pressable
              onPress={() =>
                setDisplayMonth(
                  (current) =>
                    new Date(current.getFullYear(), current.getMonth() - 1, 1),
                )
              }
              style={({ pressed }) => [
                styles.monthNavBtn,
                pressed && { opacity: 0.85 },
              ]}
            >
              <Ionicons name="chevron-back" size={16} color={T.slate700} />
            </Pressable>
            <Text
              style={styles.monthTitle}
            >{`${MONTH_LABELS[displayMonth.getMonth()]} ${displayMonth.getFullYear()}`}</Text>
            <Pressable
              onPress={() =>
                setDisplayMonth(
                  (current) =>
                    new Date(current.getFullYear(), current.getMonth() + 1, 1),
                )
              }
              style={({ pressed }) => [
                styles.monthNavBtn,
                pressed && { opacity: 0.85 },
              ]}
            >
              <Ionicons name="chevron-forward" size={16} color={T.slate700} />
            </Pressable>
          </View>

          <View style={styles.calendarWeekRow}>
            {DAY_LABELS.map((label) => (
              <Text key={label} style={styles.calendarWeekLabel}>
                {label}
              </Text>
            ))}
          </View>

          <View style={styles.calendarGrid}>
            {calendarCells.map((cell) => {
              const selectable = isDateSelectable(cell.date, cell.inMonth);
              const dateKey = cell.date ? toDateKey(cell.date) : "";
              const selected = dateKey === selectedDateKey;
              // Days the patient already holds a booking on stay tappable so
              // they can see which day is the blocker, but they are flagged
              // here instead of only failing at submit time.
              const booked = dateKey.length > 0 && bookedDateKeys.has(dateKey);

              return (
                <View key={cell.key} style={styles.calendarCellWrap}>
                  <Pressable
                    disabled={!selectable}
                    onPress={() => {
                      if (!cell.date) return;
                      setSelectedDateKey(dateKey);
                      setSuccess("");
                      setError("");
                      setValidationError("");
                      setStepTwoCollapsed(false);
                    }}
                    style={({ pressed }) => [
                      styles.calendarCell,
                      !cell.inMonth && styles.calendarCellOutside,
                      selectable && styles.calendarCellAvailable,
                      booked && styles.calendarCellBooked,
                      selected && styles.calendarCellSelected,
                      pressed && selectable && { opacity: 0.85 },
                    ]}
                  >
                    <Text
                      style={[
                        styles.calendarCellText,
                        !cell.inMonth && styles.calendarCellTextOutside,
                        selectable && styles.calendarCellTextAvailable,
                        selected && styles.calendarCellTextSelected,
                      ]}
                    >
                      {cell.date ? String(cell.date.getDate()) : ""}
                    </Text>
                    {booked && !selected ? (
                      <View style={styles.calendarCellBookedDot} />
                    ) : null}
                  </Pressable>
                </View>
              );
            })}
          </View>

          {selectedDateAlreadyBooked ? (
            <View
              style={[
                styles.messageBadge,
                styles.messageBadgeWarning,
                styles.calendarWarning,
              ]}
            >
              <Ionicons name="alert-circle" size={14} color={T.amber700} />
              <Text style={[styles.messageBadgeText, { color: T.amber700 }]}>
                {t("booking.calendarBookedWarning", {
                  date: formatDateLabel(selectedDateKey),
                })}
              </Text>
            </View>
          ) : null}

          <Text style={[styles.helperText, { marginTop: 12 }]}>
            {t("booking.calendarHelper")}
          </Text>
        </SectionCard>

        <SectionCard
          title={t("booking.step.reason")}
          subtitle={t("booking.step.reasonSub")}
          badge={t("booking.stepLabel", { step: 3 })}
          required
          delay={160}
          style={{ marginBottom: 20 }}
        >
          <TextInput
            value={reason}
            onChangeText={(value) => {
              setReason(value);
              setValidationError("");
              setSuccess("");
            }}
            placeholder={t("booking.reasonPlaceholder")}
            placeholderTextColor={T.slate400}
            multiline
            textAlignVertical="top"
            scrollEnabled
            style={styles.reasonInput}
          />

          <Pressable
            disabled={loading || booking}
            onPress={handleReviewBooking}
            style={({ pressed }) => [
              styles.primaryButton,
              (loading || booking) && { opacity: 0.6 },
              pressed && !(loading || booking) && { opacity: 0.85 },
            ]}
          >
            <Text style={styles.primaryButtonText}>
              {booking ? t("booking.submittingRequest") : t("booking.submit")}
            </Text>
          </Pressable>

          {/* Validation sits directly under the action that triggered it, so
                the reason a submit was refused is right beside the button. */}
          {validationError ? (
            <View
              style={[
                styles.messageBadge,
                styles.messageBadgeError,
                styles.validationBadge,
              ]}
            >
              <Ionicons name="alert-circle" size={14} color={T.red700} />
              <Text style={[styles.messageBadgeText, { color: T.red700 }]}>
                {validationError}
              </Text>
            </View>
          ) : null}

          <Pressable
            onPress={() =>
              router.push(
                requestedPatientId > 0
                  ? ({
                      pathname: "/screenviews/queue",
                      params: {
                        patient_id: String(targetPatientId),
                        patient_name:
                          targetPatientName ||
                          t("booking.dependentFallback", {
                            id: targetPatientId,
                          }),
                      },
                    } as any)
                  : ("/screenviews/queue" as any),
              )
            }
            style={({ pressed }) => [
              styles.secondaryButton,
              pressed && { opacity: 0.85 },
            ]}
          >
            <Text style={styles.secondaryButtonText}>
              {t("booking.joinQueue")}
            </Text>
          </Pressable>
        </SectionCard>

        {/* Confirmation of a submitted request. It sits at the very bottom,
              right under the action that produced it, instead of in the header
              area where it used to appear before the form. */}
        {success ? (
          <View style={[styles.messageBadge, styles.messageBadgeSuccess]}>
            <Ionicons name="checkmark-circle" size={14} color={T.green700} />
            <Text style={[styles.messageBadgeText, { color: T.green700 }]}>
              {success}
            </Text>
          </View>
        ) : null}
      </ScrollView>

      <ServiceSelectionSheet
        visible={serviceSheetOpen}
        step={serviceSheetStep}
        activeDepartment={activeDepartment}
        departments={departments}
        serviceOptions={pickerServices}
        selectedServiceIds={selectedServiceIds}
        searchQuery={serviceSearchQuery}
        onSearchChange={setServiceSearchQuery}
        loading={
          serviceSheetStep === "department" ? departmentLoading : serviceLoading
        }
        loadingMore={
          serviceSheetStep === "department"
            ? departmentLoadingMore
            : serviceLoadingMore
        }
        total={
          serviceSheetStep === "department" ? departmentTotal : serviceTotal
        }
        hasMore={
          serviceSheetStep === "department" ? departmentHasMore : serviceHasMore
        }
        onLoadMore={() => {
          if (serviceSheetStep === "department") {
            void fetchDepartments(departmentPage + 1, serviceSearchQuery);
          } else {
            void fetchServices(
              servicePage + 1,
              activeDepartment,
              serviceSearchQuery,
            );
          }
        }}
        onClose={closeServiceSheet}
        onSelectDepartment={chooseDepartmentInSheet}
        onBack={backToDepartmentStep}
        onToggleService={toggleService}
        error={
          serviceSheetStep === "department" ? departmentError : serviceError
        }
      />

      {/* Appointment requests: bookings still pending with reception. Listed
          apart from the confirmed ones so a request is never read as a slot
          the clinic has already agreed to. */}
      <Modal
        visible={requestsVisible}
        transparent
        animationType="fade"
        onRequestClose={() => setRequestsVisible(false)}
      >
        <Pressable
          style={styles.modalBackdrop}
          onPress={() => setRequestsVisible(false)}
        >
          <View />
        </Pressable>
        <View style={styles.confirmSheet}>
          <View style={styles.sheetHeader}>
            <View style={{ flex: 1 }}>
              <Text style={styles.sheetTitle}>
                {t("booking.requests.title")}
              </Text>
              <Text style={styles.sheetSubtitle}>
                {t("booking.requests.subtitle")}
              </Text>
            </View>
            <Pressable
              style={({ pressed }) => [
                styles.sheetClose,
                pressed && { opacity: 0.75 },
              ]}
              onPress={() => setRequestsVisible(false)}
            >
              <Ionicons name="close" size={18} color={T.slate700} />
            </Pressable>
          </View>

          <ScrollView
            style={styles.confirmScroll}
            contentContainerStyle={styles.confirmScrollContent}
          >
            {requestedAppointments.length > 0 ? (
              <>
                <Text style={styles.confirmSectionLabel}>
                  {t("booking.requests.section")}
                </Text>
                {requestedAppointments.map((appointment, index) => (
                  <View key={appointment.id} style={styles.confirmExistingCard}>
                    <View style={styles.confirmExistingRow}>
                      <Ionicons
                        name="hourglass-outline"
                        size={14}
                        color={T.amber700}
                      />
                      <Text style={styles.confirmExistingDate}>
                        {t("booking.requests.item", { number: index + 1 })}
                      </Text>
                    </View>
                    <View style={styles.confirmExistingRow}>
                      <Ionicons
                        name="calendar-clear-outline"
                        size={14}
                        color={T.slate500}
                      />
                      <Text style={styles.confirmExistingText}>
                        {appointment.dateLabel}
                      </Text>
                    </View>
                    <View style={styles.confirmExistingRow}>
                      <Ionicons
                        name="time-outline"
                        size={14}
                        color={T.slate500}
                      />
                      <Text style={styles.confirmExistingText}>
                        {appointment.timeLabel}
                      </Text>
                    </View>
                    <View style={styles.confirmExistingRow}>
                      <Ionicons
                        name="medkit-outline"
                        size={14}
                        color={T.slate500}
                      />
                      <Text style={styles.confirmExistingText}>
                        {appointment.doctor}
                      </Text>
                    </View>
                  </View>
                ))}
              </>
            ) : (
              <Text style={styles.confirmSectionLabel}>
                {t("booking.requests.empty")}
              </Text>
            )}
          </ScrollView>

          <View style={styles.confirmActions}>
            <Pressable
              onPress={() => setRequestsVisible(false)}
              style={({ pressed }) => [
                styles.confirmCancelButton,
                pressed && { opacity: 0.85 },
              ]}
            >
              <Text style={styles.confirmCancelText}>
                {t("booking.requests.close")}
              </Text>
            </Pressable>
          </View>
        </View>
      </Modal>

      {/* Pre-submit review. When the patient already holds bookings they are
          listed first, so it is obvious this request would be an additional
          one rather than a replacement. */}
      <Modal
        visible={confirmVisible}
        transparent
        animationType="fade"
        onRequestClose={() => setConfirmVisible(false)}
      >
        <Pressable
          style={styles.modalBackdrop}
          onPress={() => setConfirmVisible(false)}
        >
          <View />
        </Pressable>
        <View style={styles.confirmSheet}>
          <View style={styles.sheetHeader}>
            <View style={{ flex: 1 }}>
              <Text style={styles.sheetTitle}>
                {confirmedAppointments.length > 0
                  ? t("booking.confirm.titleExisting")
                  : t("booking.confirm.titleNew")}
              </Text>
              <Text style={styles.sheetSubtitle}>
                {confirmedAppointments.length > 0
                  ? t(
                      confirmedAppointments.length === 1
                        ? "booking.confirm.subExistingOne"
                        : "booking.confirm.subExistingMany",
                      { count: confirmedAppointments.length },
                    )
                  : t("booking.confirm.subNew")}
              </Text>
            </View>
            <Pressable
              style={({ pressed }) => [
                styles.sheetClose,
                pressed && { opacity: 0.75 },
              ]}
              onPress={() => setConfirmVisible(false)}
            >
              <Ionicons name="close" size={18} color={T.slate700} />
            </Pressable>
          </View>

          <ScrollView
            style={styles.confirmScroll}
            contentContainerStyle={styles.confirmScrollContent}
          >
            {confirmedAppointments.length > 0 ? (
              <>
                <Text style={styles.confirmSectionLabel}>
                  {t(
                    confirmedAppointments.length === 1
                      ? "booking.confirm.existingSectionOne"
                      : "booking.confirm.existingSectionMany",
                  )}
                </Text>
                {confirmedAppointments.map((appointment) => (
                  <View key={appointment.id} style={styles.confirmExistingCard}>
                    <View style={styles.confirmExistingRow}>
                      <Ionicons
                        name="calendar-clear-outline"
                        size={14}
                        color={T.slate500}
                      />
                      <Text style={styles.confirmExistingDate}>
                        {appointment.dateLabel}
                      </Text>
                    </View>
                    <View style={styles.confirmExistingRow}>
                      <Ionicons
                        name="time-outline"
                        size={14}
                        color={T.slate500}
                      />
                      <Text style={styles.confirmExistingText}>
                        {appointment.timeLabel}
                      </Text>
                    </View>
                    <View style={styles.confirmExistingRow}>
                      <Ionicons
                        name="medkit-outline"
                        size={14}
                        color={T.slate500}
                      />
                      <Text style={styles.confirmExistingText}>
                        {appointment.doctor}
                      </Text>
                    </View>
                  </View>
                ))}
              </>
            ) : null}

            <Text style={styles.confirmSectionLabel}>
              {t("booking.confirm.newSection")}
            </Text>
            <View style={styles.confirmNewCard}>
              <ConfirmRow
                label={t("booking.departmentLabel")}
                value={selectedDepartment || "—"}
              />
              <ConfirmRow
                label={t("booking.step.service")}
                value={
                  selectedServices.map((service) => service.name).join(", ") ||
                  "—"
                }
              />
              <ConfirmRow
                label={t("booking.step.date")}
                value={selectedDateKey ? formatDateLabel(selectedDateKey) : "—"}
              />
              <ConfirmRow
                label={t("booking.step.reason")}
                value={reason.trim() || "—"}
              />
            </View>

            <Text style={styles.confirmQuestion}>
              {confirmedAppointments.length > 0
                ? t("booking.confirm.questionExisting")
                : t("booking.confirm.questionNew")}
            </Text>
          </ScrollView>

          <View style={styles.confirmActions}>
            <Pressable
              onPress={() => setConfirmVisible(false)}
              disabled={booking}
              style={({ pressed }) => [
                styles.confirmCancelButton,
                pressed && { opacity: 0.85 },
              ]}
            >
              <Text style={styles.confirmCancelText}>{t("common.cancel")}</Text>
            </Pressable>
            <Pressable
              onPress={submitBooking}
              disabled={booking}
              style={({ pressed }) => [
                styles.confirmSubmitButton,
                booking && { opacity: 0.6 },
                pressed && !booking && { opacity: 0.9 },
              ]}
            >
              <Text style={styles.confirmSubmitText}>
                {booking
                  ? t("booking.confirm.submitting")
                  : t("booking.confirm.submit")}
              </Text>
            </Pressable>
          </View>
        </View>
      </Modal>

      {/* A submitted request is confirmed with its own dialog, so the outcome
          cannot be mistaken for a form that is still waiting to be sent. */}
      <Modal
        visible={successSummary !== null}
        transparent
        animationType="fade"
        onRequestClose={() => setSuccessSummary(null)}
      >
        <Pressable
          style={styles.modalBackdrop}
          onPress={() => setSuccessSummary(null)}
        >
          <View />
        </Pressable>
        <View style={styles.successDialogWrap} pointerEvents="box-none">
          <View style={styles.successDialog}>
            <View style={styles.successIconCircle}>
              <Ionicons name="checkmark" size={30} color={T.white} />
            </View>
            <Text style={styles.successTitle}>
              {t("booking.success.title")}
            </Text>
            <Text style={styles.successSubtitle}>
              {t("booking.success.subtitle")}
            </Text>
            {successSummary ? (
              <View style={styles.successSummary}>
                <ConfirmRow
                  label={t("booking.departmentLabel")}
                  value={successSummary.department || "—"}
                />
                <ConfirmRow
                  label={t("booking.step.service")}
                  value={successSummary.services || "—"}
                />
                <ConfirmRow
                  label={t("booking.step.date")}
                  value={successSummary.date || "—"}
                />
                <ConfirmRow
                  label={t("booking.step.reason")}
                  value={successSummary.reason || "—"}
                />
              </View>
            ) : null}
            <Pressable
              onPress={() => setSuccessSummary(null)}
              style={({ pressed }) => [
                styles.successButton,
                pressed && { opacity: 0.9 },
              ]}
            >
              <Text style={styles.confirmSubmitText}>{t("common.done")}</Text>
            </Pressable>
          </View>
        </View>
      </Modal>
    </AppScreen>
  );
}

const styles = StyleSheet.create({
  // The page keeps its own ScrollView, so the shell renders a plain sheet.
  sheetContent: {
    paddingHorizontal: 0,
    paddingTop: 0,
  },
  // Content gutter that used to live on the removed contentSurface.
  pageScroll: {
    flex: 1,
  },
  pageScrollContent: {
    flexGrow: 1,
    paddingTop: 20,
    paddingHorizontal: 14,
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
  // ── Badged messages ────────────────────────────────────────────────────────
  // Every error/success/notice on this screen is a bordered badge tinted with
  // the same palette as the text it carries, instead of loose coloured text.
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
    backgroundColor: T.red100,
    borderColor: "rgba(185,28,28,0.28)",
  },
  messageBadgeSuccess: {
    backgroundColor: T.green100,
    borderColor: "rgba(21,128,61,0.28)",
  },
  messageBadgeInfo: {
    backgroundColor: "rgba(6,182,212,0.10)",
    borderColor: "rgba(6,182,212,0.28)",
  },
  messageBadgeWarning: {
    backgroundColor: T.amber100,
    borderColor: "rgba(180,83,9,0.28)",
  },
  messageBadgeText: {
    flex: 1,
    fontSize: 12,
    fontWeight: "600",
    lineHeight: 17,
  },
  validationBadge: {
    marginTop: 10,
    marginBottom: 0,
  },
  contextBanner: {
    borderRadius: 16,
    borderWidth: 1,
    borderColor: "rgba(6,182,212,0.18)",
    backgroundColor: "rgba(6,182,212,0.08)",
    paddingHorizontal: 14,
    paddingVertical: 12,
    marginBottom: 14,
  },
  contextBannerTitle: {
    fontSize: 11,
    fontWeight: "700",
    color: T.green700,
    textTransform: "uppercase",
    marginBottom: 4,
  },
  contextBannerText: {
    fontSize: 13,
    fontWeight: "700",
    color: T.slate800,
  },
  warningButton: {
    borderRadius: 999,
    backgroundColor: T.amber100,
    borderWidth: 1,
    borderColor: "rgba(245,158,11,0.25)",
    paddingVertical: 11,
    alignItems: "center",
    justifyContent: "center",
    marginBottom: 14,
  },
  warningButtonText: {
    fontSize: 13,
    fontWeight: "700",
    color: T.amber700,
  },
  infoRow: {
    flexDirection: "row",
    gap: 8,
    marginBottom: 18,
    alignItems: "stretch",
  },
  infoCard: {
    flex: 1,
  },
  infoCardInner: {
    flex: 1,
    backgroundColor: T.white,
    borderRadius: 16,
    padding: 12,
    borderWidth: 1,
    borderColor: T.slate200,
    shadowColor: T.slate900,
    shadowOffset: { width: 0, height: 2 },
    shadowOpacity: 0.06,
    shadowRadius: 8,
    elevation: 2,
    minHeight: 136,
  },

  secondaryButton: {
    marginTop: 10,
    borderRadius: 999,
    borderWidth: 1,
    borderColor: T.slate200,
    backgroundColor: T.white,
    paddingVertical: 13,
    alignItems: "center",
    justifyContent: "center",
  },
  secondaryButtonText: {
    fontSize: 13,
    fontWeight: "700",
    color: T.slate700,
  },

  infoIconCircle: {
    width: 36,
    height: 36,
    borderRadius: 10,
    backgroundColor: "rgba(6,182,212,0.1)",
    alignItems: "center",
    justifyContent: "center",
    marginBottom: 8,
  },
  infoLabel: {
    fontSize: 9,
    fontWeight: "600",
    color: T.slate400,
    letterSpacing: 0.2,
    marginBottom: 4,
    lineHeight: 12,
  },
  infoValue: {
    fontSize: 13,
    fontWeight: "800",
    color: T.green700,
    lineHeight: 16,
    marginBottom: 3,
  },
  infoSub: {
    fontSize: 9,
    color: T.slate500,
    lineHeight: 13,
  },
  sectionCard: {
    backgroundColor: T.white,
    borderRadius: 18,
    marginBottom: 12,
    borderWidth: 1,
    borderColor: T.slate200,
    shadowColor: T.slate900,
    shadowOffset: { width: 0, height: 2 },
    shadowOpacity: 0.05,
    shadowRadius: 8,
    elevation: 2,
    overflow: "hidden",
  },
  sectionHeader: {
    paddingHorizontal: 16,
    paddingTop: 14,
    paddingBottom: 10,
    flexDirection: "row",
    alignItems: "flex-start",
    justifyContent: "space-between",
    gap: 8,
    borderBottomWidth: 1,
    borderBottomColor: T.slate100,
  },
  sectionHeaderMain: {
    flex: 1,
    flexDirection: "row",
    alignItems: "flex-start",
    gap: 8,
  },
  sectionBadge: {
    backgroundColor: "rgba(6,182,212,0.1)",
    borderRadius: 6,
    paddingHorizontal: 8,
    paddingVertical: 2,
  },
  sectionBadgeText: {
    fontSize: 9,
    fontWeight: "800",
    color: T.green700,
    letterSpacing: 0.5,
    textTransform: "uppercase",
  },
  sectionTitleRow: {
    flexDirection: "row",
    alignItems: "center",
    gap: 4,
  },
  sectionTitle: {
    fontSize: 14,
    fontWeight: "700",
    color: T.slate800,
  },
  // Marks a mandatory step - every card on this form is required.
  requiredMark: {
    fontSize: 14,
    fontWeight: "800",
    color: T.red700,
    lineHeight: 16,
  },
  sectionSubtitle: {
    fontSize: 11,
    color: T.slate500,
    marginTop: 2,
    lineHeight: 15,
  },
  sectionSummaryWrap: {
    marginTop: 8,
  },
  sectionToggleButton: {
    width: 32,
    height: 32,
    borderRadius: 16,
    borderWidth: 1,
    borderColor: T.slate200,
    backgroundColor: T.slate50,
    alignItems: "center",
    justifyContent: "center",
    marginLeft: 10,
  },
  sectionBody: {
    padding: 16,
  },
  summaryStack: {
    gap: 2,
  },
  summaryText: {
    fontSize: 11,
    color: T.slate600,
    lineHeight: 15,
    fontWeight: "600",
  },
  label: {
    fontSize: 11,
    fontWeight: "700",
    color: T.slate600,
    marginBottom: 6,
    textTransform: "uppercase",
    letterSpacing: 0.4,
  },
  dropdownButton: {
    borderRadius: 14,
    borderWidth: 1,
    borderColor: T.slate200,
    backgroundColor: T.white,
    paddingHorizontal: 14,
    paddingVertical: 12,
    flexDirection: "row",
    alignItems: "center",
    gap: 10,
  },
  dropdownButtonDisabled: {
    backgroundColor: T.slate50,
  },
  dropdownValue: {
    fontSize: 13,
    fontWeight: "600",
    color: T.slate800,
    marginBottom: 3,
  },
  dropdownValueMuted: {
    color: T.slate400,
  },
  dropdownHint: {
    fontSize: 10,
    lineHeight: 14,
    color: T.slate500,
  },
  // --- Added: informational note shown instead of the Doctor picker
  // for diagnostic categories (Laboratory / X-ray / Ultrasound) ---
  diagnosticNote: {
    flexDirection: "row",
    alignItems: "flex-start",
    gap: 8,
    borderRadius: 14,
    borderWidth: 1,
    borderColor: "rgba(6,182,212,0.18)",
    backgroundColor: "rgba(6,182,212,0.08)",
    paddingHorizontal: 12,
    paddingVertical: 10,
  },
  diagnosticNoteText: {
    flex: 1,
    fontSize: 11,
    lineHeight: 15,
    color: T.green700,
    fontWeight: "600",
  },
  selectedServicesSection: {
    marginTop: 10,
  },
  slideHint: {
    alignSelf: "flex-end",
    fontSize: 10,
    fontWeight: "700",
    color: T.green700,
    marginBottom: 6,
  },
  selectedServicesRow: {
    paddingRight: 10,
    gap: 10,
  },
  selectedServicesScroller: {
    marginHorizontal: -2,
  },
  selectedServiceCard: {
    width: 235,
    borderRadius: 16,
    backgroundColor: T.green100,
    borderWidth: 1,
    borderColor: "rgba(8,145,178,0.16)",
    paddingHorizontal: 12,
    paddingVertical: 10,
  },
  selectedServiceTitle: {
    fontSize: 12,
    fontWeight: "700",
    color: T.green700,
    marginBottom: 4,
  },
  selectedServiceDescription: {
    fontSize: 10,
    lineHeight: 14,
    color: T.slate700,
    marginBottom: 6,
  },
  selectedServiceMeta: {
    fontSize: 10,
    fontWeight: "700",
    color: T.slate700,
  },
  monthHeader: {
    flexDirection: "row",
    alignItems: "center",
    justifyContent: "space-between",
    marginBottom: 12,
  },
  monthNavBtn: {
    width: 34,
    height: 34,
    borderRadius: 17,
    alignItems: "center",
    justifyContent: "center",
    borderWidth: 1,
    borderColor: T.slate200,
    backgroundColor: T.slate50,
  },
  monthTitle: {
    fontSize: 14,
    fontWeight: "700",
    color: T.slate800,
  },
  calendarWeekRow: {
    flexDirection: "row",
    marginBottom: 8,
  },
  calendarWeekLabel: {
    flex: 1,
    textAlign: "center",
    fontSize: 10,
    fontWeight: "700",
    color: T.slate400,
    textTransform: "uppercase",
  },
  calendarGrid: {
    flexDirection: "row",
    flexWrap: "wrap",
    marginHorizontal: -2,
    marginTop: 2,
  },
  calendarCellWrap: {
    width: "14.2857%",
    paddingHorizontal: 2,
    paddingVertical: 2,
  },
  calendarCell: {
    width: "100%",
    aspectRatio: 1,
    borderRadius: 10,
    borderWidth: 1,
    borderColor: T.slate200,
    backgroundColor: T.slate50,
    alignItems: "center",
    justifyContent: "center",
  },
  calendarCellOutside: {
    backgroundColor: T.slate50,
    borderColor: T.slate100,
  },
  calendarCellAvailable: {
    backgroundColor: T.white,
  },
  // A day the patient already holds a booking on - amber, matching the notice
  // that explains the one-booking-per-day rule.
  calendarCellBooked: {
    backgroundColor: T.amber100,
    borderColor: "rgba(180,83,9,0.30)",
  },
  calendarCellBookedDot: {
    position: "absolute",
    bottom: 4,
    width: 4,
    height: 4,
    borderRadius: 2,
    backgroundColor: T.amber700,
  },
  calendarWarning: {
    marginTop: 12,
    marginBottom: 0,
  },
  calendarCellSelected: {
    backgroundColor: T.green700,
    borderColor: T.green700,
  },
  calendarCellText: {
    fontSize: 11,
    fontWeight: "600",
    color: T.slate300,
  },
  calendarCellTextOutside: {
    color: T.slate300,
  },
  calendarCellTextAvailable: {
    color: T.slate700,
  },
  calendarCellTextSelected: {
    color: T.white,
  },
  slotHeader: {
    marginTop: 16,
    marginBottom: 8,
    flexDirection: "row",
    alignItems: "center",
    justifyContent: "space-between",
  },
  helperText: {
    fontSize: 11,
    lineHeight: 16,
    color: T.slate500,
  },
  slotWrap: {
    flexDirection: "row",
    flexWrap: "wrap",
    gap: 10,
  },
  slotChip: {
    minWidth: "48%",
    borderRadius: 14,
    borderWidth: 1,
    borderColor: T.slate200,
    backgroundColor: T.white,
    paddingHorizontal: 12,
    paddingVertical: 10,
  },
  slotChipDisabled: {
    backgroundColor: T.slate50,
    borderColor: T.slate200,
  },
  slotChipActive: {
    backgroundColor: T.green100,
    borderColor: T.green700,
  },
  slotChipText: {
    fontSize: 12,
    fontWeight: "600",
    color: T.slate700,
  },
  slotChipTextDisabled: {
    color: T.slate400,
  },
  slotChipTextActive: {
    color: T.green700,
  },
  bookedFlag: {
    marginTop: 4,
    fontSize: 10,
    fontWeight: "700",
    color: T.red700,
    textTransform: "uppercase",
    letterSpacing: 0.4,
  },
  reasonInput: {
    minHeight: 112,
    maxHeight: 160,
    borderRadius: 14,
    borderWidth: 1,
    borderColor: T.slate200,
    backgroundColor: T.white,
    paddingHorizontal: 14,
    paddingVertical: 12,
    fontSize: 13,
    lineHeight: 18,
    color: T.slate800,
  },
  primaryButton: {
    marginTop: 16,
    borderRadius: 999,
    backgroundColor: T.green700,
    paddingVertical: 13,
    alignItems: "center",
    justifyContent: "center",
  },
  primaryButtonText: {
    fontSize: 13,
    fontWeight: "700",
    color: T.white,
  },
  // The appointment-requests tab: a full-width row above the service card.
  requestsTabButton: {
    flexDirection: "row",
    alignItems: "center",
    gap: 10,
    backgroundColor: T.white,
    borderWidth: 1,
    borderColor: T.slate200,
    borderRadius: 16,
    paddingHorizontal: 14,
    paddingVertical: 12,
    marginBottom: 14,
  },
  requestsTabIcon: {
    width: 30,
    height: 30,
    borderRadius: 15,
    alignItems: "center",
    justifyContent: "center",
    backgroundColor: T.amber100,
  },
  requestsTabText: {
    fontSize: 13,
    fontWeight: "700",
    color: T.slate800,
  },
  requestsTabHint: {
    fontSize: 11,
    color: T.slate500,
    marginTop: 1,
  },
  requestsTabBadge: {
    minWidth: 22,
    height: 22,
    borderRadius: 11,
    paddingHorizontal: 6,
    alignItems: "center",
    justifyContent: "center",
    backgroundColor: T.amber700,
  },
  requestsTabBadgeText: {
    fontSize: 11,
    fontWeight: "700",
    color: T.white,
  },
  modalBackdrop: {
    ...StyleSheet.absoluteFill,
    backgroundColor: "rgba(15,23,42,0.45)",
  },
  sheet: {
    position: "absolute",
    left: 0,
    right: 0,
    bottom: 0,
    // Both steps now carry a search bar, so the sheet always needs the extra
    // vertical room the old `sheetTall` variant provided.
    maxHeight: "88%",
    backgroundColor: T.white,
    borderTopLeftRadius: 18,
    borderTopRightRadius: 18,
    borderWidth: 1,
    borderColor: T.slate200,
    overflow: "hidden",
  },
  sheetHeader: {
    flexDirection: "row",
    alignItems: "flex-start",
    gap: 12,
    paddingHorizontal: 16,
    paddingVertical: 14,
    borderBottomWidth: 1,
    borderBottomColor: T.slate100,
  },
  // --- Added: back button shown on the "service" step of the
  // service-selection sheet, to return to the category list ---
  sheetBackButton: {
    width: 32,
    height: 32,
    borderRadius: 16,
    alignItems: "center",
    justifyContent: "center",
    backgroundColor: T.slate50,
    borderWidth: 1,
    borderColor: T.slate200,
  },
  sheetTitle: {
    fontSize: 15,
    fontWeight: "700",
    color: T.slate900,
    marginBottom: 2,
  },
  sheetSubtitle: {
    fontSize: 11,
    color: T.slate500,
    lineHeight: 15,
  },
  sheetClose: {
    width: 32,
    height: 32,
    borderRadius: 16,
    alignItems: "center",
    justifyContent: "center",
    backgroundColor: T.slate50,
    borderWidth: 1,
    borderColor: T.slate200,
  },
  // --- Added: search bar shown below the sheet header, only on the
  // service step for Laboratory / X-ray / Ultrasound ---
  searchBarWrap: {
    paddingHorizontal: 16,
    paddingTop: 12,
    paddingBottom: 4,
  },
  searchInputWrap: {
    flexDirection: "row",
    alignItems: "center",
    gap: 8,
    borderRadius: 12,
    borderWidth: 1,
    borderColor: T.slate200,
    backgroundColor: T.slate50,
    paddingHorizontal: 12,
    paddingVertical: 9,
  },
  searchInput: {
    flex: 1,
    fontSize: 13,
    color: T.slate800,
    padding: 0,
  },
  sheetScroll: {
    flex: 1,
  },
  sheetScrollContent: {
    padding: 16,
    gap: 10,
  },
  sheetOption: {
    flexDirection: "row",
    alignItems: "center",
    gap: 12,
    borderRadius: 14,
    borderWidth: 1,
    borderColor: T.slate200,
    backgroundColor: T.white,
    paddingHorizontal: 14,
    paddingVertical: 12,
  },
  sheetOptionActive: {
    borderColor: T.green700,
    backgroundColor: T.green100,
  },
  sheetOptionDisabled: {
    backgroundColor: T.slate50,
    opacity: 0.65,
  },
  sheetOptionLabel: {
    fontSize: 13,
    fontWeight: "600",
    color: T.slate800,
    marginBottom: 2,
  },
  sheetOptionLabelActive: {
    color: T.green700,
  },
  sheetOptionLabelDisabled: {
    color: T.slate400,
  },
  sheetOptionDescription: {
    fontSize: 11,
    color: T.slate500,
    lineHeight: 15,
  },
  sheetOptionMeta: {
    marginTop: 4,
    fontSize: 10,
    fontWeight: "700",
    color: T.green700,
    lineHeight: 14,
  },
  sheetErrorText: {
    fontSize: 12,
    fontWeight: "600",
    color: T.red700,
    lineHeight: 17,
  },
  // "Load more" for the department/service lists - appends the next ten.
  loadMoreButton: {
    borderRadius: 999,
    borderWidth: 1,
    borderColor: T.slate200,
    backgroundColor: T.slate50,
    paddingVertical: 11,
    alignItems: "center",
    justifyContent: "center",
  },
  loadMoreButtonText: {
    fontSize: 12,
    fontWeight: "700",
    color: T.slate700,
  },

  // ── Pre-submit review sheet ────────────────────────────────────────────────
  confirmSheet: {
    position: "absolute",
    left: 0,
    right: 0,
    bottom: 0,
    maxHeight: "82%",
    backgroundColor: T.white,
    borderTopLeftRadius: 18,
    borderTopRightRadius: 18,
    borderWidth: 1,
    borderColor: T.slate200,
    overflow: "hidden",
  },
  confirmScroll: {
    flex: 1,
  },
  confirmScrollContent: {
    padding: 16,
    gap: 10,
  },
  confirmSectionLabel: {
    fontSize: 10,
    fontWeight: "800",
    letterSpacing: 0.6,
    textTransform: "uppercase",
    color: T.slate500,
  },
  // One card per booking the patient already holds.
  confirmExistingCard: {
    borderRadius: 14,
    borderWidth: 1,
    borderColor: T.slate200,
    backgroundColor: T.slate50,
    paddingHorizontal: 12,
    paddingVertical: 10,
    gap: 6,
  },
  confirmExistingRow: {
    flexDirection: "row",
    alignItems: "center",
    gap: 8,
  },
  confirmExistingDate: {
    fontSize: 12,
    fontWeight: "800",
    color: T.slate800,
    flexShrink: 1,
  },
  confirmExistingText: {
    fontSize: 11,
    fontWeight: "600",
    color: T.slate600,
    flexShrink: 1,
  },
  confirmNewCard: {
    borderRadius: 14,
    borderWidth: 1,
    borderColor: "rgba(6,182,212,0.28)",
    backgroundColor: T.green100,
    paddingHorizontal: 12,
    paddingVertical: 10,
    gap: 8,
  },
  confirmRow: {
    flexDirection: "row",
    alignItems: "flex-start",
    gap: 10,
  },
  confirmRowLabel: {
    width: 88,
    fontSize: 10,
    fontWeight: "800",
    letterSpacing: 0.4,
    textTransform: "uppercase",
    color: T.slate500,
    lineHeight: 15,
  },
  confirmRowValue: {
    flex: 1,
    fontSize: 12,
    fontWeight: "600",
    color: T.slate800,
    lineHeight: 16,
  },
  confirmQuestion: {
    fontSize: 12,
    fontWeight: "700",
    color: T.slate800,
    lineHeight: 17,
    marginTop: 2,
  },
  confirmActions: {
    flexDirection: "row",
    gap: 10,
    paddingHorizontal: 16,
    paddingTop: 12,
    paddingBottom: 18,
    borderTopWidth: 1,
    borderTopColor: T.slate100,
  },
  confirmCancelButton: {
    flex: 1,
    borderRadius: 999,
    borderWidth: 1,
    borderColor: T.slate200,
    backgroundColor: T.white,
    paddingVertical: 12,
    alignItems: "center",
    justifyContent: "center",
  },
  confirmCancelText: {
    fontSize: 12,
    fontWeight: "700",
    color: T.slate700,
  },
  confirmSubmitButton: {
    flex: 1.4,
    borderRadius: 999,
    backgroundColor: T.green700,
    paddingVertical: 12,
    alignItems: "center",
    justifyContent: "center",
  },
  confirmSubmitText: {
    fontSize: 12,
    fontWeight: "700",
    color: T.white,
  },
  // Success dialog shown once a request has been accepted by the server.
  successDialogWrap: {
    ...StyleSheet.absoluteFill,
    alignItems: "center",
    justifyContent: "center",
    paddingHorizontal: 24,
  },
  successDialog: {
    width: "100%",
    maxWidth: 380,
    borderRadius: 20,
    borderWidth: 1,
    borderColor: T.slate200,
    backgroundColor: T.white,
    paddingHorizontal: 20,
    paddingVertical: 22,
    alignItems: "center",
  },
  successIconCircle: {
    width: 56,
    height: 56,
    borderRadius: 28,
    backgroundColor: T.green700,
    alignItems: "center",
    justifyContent: "center",
    marginBottom: 14,
  },
  successTitle: {
    fontSize: 16,
    fontWeight: "800",
    color: T.slate800,
    textAlign: "center",
  },
  successSubtitle: {
    marginTop: 6,
    fontSize: 12,
    fontWeight: "600",
    color: T.slate500,
    textAlign: "center",
    lineHeight: 17,
  },
  successSummary: {
    width: "100%",
    marginTop: 16,
    borderRadius: 14,
    borderWidth: 1,
    borderColor: T.slate200,
    backgroundColor: T.slate50,
    paddingHorizontal: 12,
    paddingVertical: 10,
    gap: 8,
  },
  successButton: {
    width: "100%",
    marginTop: 18,
    borderRadius: 999,
    backgroundColor: T.green700,
    paddingVertical: 12,
    alignItems: "center",
    justifyContent: "center",
  },
});
