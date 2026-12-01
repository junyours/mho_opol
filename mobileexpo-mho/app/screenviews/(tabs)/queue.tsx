import { useCallback, useEffect, useMemo, useRef, useState } from "react";
import {
  ActivityIndicator,
  AppState,
  Image,
  Pressable,
  StyleSheet,
  Text,
  View,
} from "react-native";

import { Ionicons } from "@expo/vector-icons";
import { useLocalSearchParams, useRouter } from "expo-router";
import { useIsFocused } from "expo-router/react-navigation";

import AppScreen, { LOGO_SOURCE } from "@/components/AppScreen";
import { API_BASE_URL, APP_BASE_URL } from "@/lib/api";
import { useI18n, type TranslationKey } from "@/lib/i18n";
import { useSpokenQueueAnnouncements } from "@/lib/queue-announcement";
import { queueRemarkLabel } from "@/lib/queue-remarks";
import { subscribeRealtime } from "@/lib/realtime";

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
  red700: "#b91c1c",
  amber100: "rgba(245,158,11,0.12)",
  amber700: "#b45309",
};

// --- Added: placeholder hero photo for the current-queue card. Swap this
// for your clinic's own photography whenever you have one - it's just a
// single uri string, no other code needs to change. Picsum is a free,
// stable placeholder-photo service safe to hotlink for dev/staging use. ---
const QUEUE_HERO_IMAGE_URI =
  "https://picsum.photos/seed/mho-opol-doctor/600/500";

/* ── helpers ── */

// The code patients actually hear called out - "REG-00123", "PRI-00123" or
// "EMG-00123" - shown verbatim. Falls back to the padded queue number for old
// rows that predate queue codes.
function queueCodeLabel(item: any): string {
  const code = item?.queue_code != null ? String(item.queue_code).trim() : "";
  if (code) return code;
  const number = item?.queue_number != null ? String(item.queue_number) : "";
  if (!number) return "---";
  return number.replace(/\D/g, "").padStart(3, "0") || number;
}

function formatDisplayName(
  raw: string | null | undefined,
  fallback: string,
): string {
  if (!raw) return fallback;
  const name = String(raw).trim();
  if (!name) return fallback;
  const atIdx = name.indexOf("@");
  if (atIdx > -1) {
    const prefix = name.substring(0, atIdx);
    const domain = name.substring(atIdx);
    if (prefix.length > 5) return prefix.substring(0, 5) + "....." + domain;
    return name;
  }
  if (name.indexOf("#") > -1 || /^[0-9]+$/.test(name.replace(/\s/g, ""))) {
    return fallback;
  }
  const parts = name.split(/\s+/).filter((p) => p.length > 0);
  if (parts.length === 0) return fallback;
  const last = parts[parts.length - 1];
  const firstInit = parts[0].charAt(0).toUpperCase() + ".";
  let middleInit = "";
  if (parts.length >= 3 && parts[1].length > 0) {
    middleInit = " " + parts[1].charAt(0).toUpperCase() + ".";
  }
  return firstInit + middleInit + " " + last;
}

function drDisplayName(raw: string | null | undefined, fallback: string) {
  const n = formatDisplayName(raw, fallback);
  if (!n || n === fallback || n.indexOf("@") > -1) return n;
  return "Dr. " + n;
}

function patientDisplayName(raw: string | null | undefined, fallback: string) {
  return formatDisplayName(raw, fallback);
}

function getDisplayDoctorName(item: any, fallback: string): string {
  if (item?.doctor_name) return drDisplayName(item.doctor_name, fallback);
  if (item?.doctor?.name) return drDisplayName(item.doctor.name, fallback);
  if (item?.doctor) return drDisplayName(item.doctor, fallback);
  return fallback;
}

function getDisplayPatientName(item: any, fallback: string): string {
  if (item?.patient_name)
    return patientDisplayName(item.patient_name, fallback);
  if (item?.patient?.name)
    return patientDisplayName(item.patient.name, fallback);
  return fallback;
}

function roomLabel(roomNumber: any, t: Translate): string {
  if (roomNumber == null) return "";
  const n = parseInt(roomNumber, 10);
  if (isNaN(n) || n < 1) return "";
  return t("queue.roomLabel", { number: n });
}

// The `/queues` payload nests the patient user on the appointment, unlike the
// display board which flattens the name into `patient.name`.
function queuePatientId(row: any): string {
  const id = row?.appointment?.patient_id ?? row?.patient_id;
  if (id != null) return String(id);
  const nested = row?.appointment?.patient?.user_id ?? row?.patient?.user_id;
  return nested != null ? String(nested) : "";
}

function queuePatientName(row: any, fallback: string): string {
  const patient = row?.appointment?.patient ?? row?.patient;
  if (!patient) return fallback;
  const parts = [patient.firstname, patient.middlename, patient.lastname]
    .map((part: unknown) => (typeof part === "string" ? part.trim() : ""))
    .filter(Boolean);
  return parts.length ? parts.join(" ") : fallback;
}

// Statuses that keep a patient on the board. Mirrors Queue::activeStatuses()
// on the backend - skipped and on_hold stay in line instead of disappearing.
const ACTIVE_QUEUE_STATUSES = ["waiting", "serving", "skipped", "on_hold"];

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
};

function queueStatusMeta(status: unknown, t: Translate) {
  const key = String(status ?? "")
    .toLowerCase()
    .trim();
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
    label: key ? key.replace(/_/g, " ") : t("dashboard.queueStatus.waiting"),
    fg: T.slate600,
    bg: T.slate100,
    border: T.slate200,
  };
}

/**
 * The little "You" / "Your dependent" chip on a board row, so a relative's
 * queue entry is never mistaken for a stranger's.
 */
function RowBadge({ tone }: { tone: "you" | "dependent" }) {
  const { t } = useI18n();
  const isYou = tone === "you";
  const fg = isYou ? T.green700 : T.green600;
  return (
    <View
      style={[
        styles.rowBadge,
        {
          backgroundColor: isYou ? T.green100 : "rgba(6,182,212,0.12)",
          borderColor: fg,
        },
      ]}
    >
      <Ionicons
        name={isYou ? "person" : "people-outline"}
        size={12}
        color={fg}
      />
      <Text style={[styles.rowBadgeText, { color: fg }]}>
        {isYou ? t("queue.badge.you") : t("queue.badge.dependent")}
      </Text>
    </View>
  );
}

// --- Added: "Est. Waiting Time" formatting, minutes-only since that's what
// the API gives us (no seconds field) ---
function formatWaitTime(minutes: number | null, t: Translate): string {
  if (minutes == null) return t("queue.wait.calculating");
  if (minutes <= 0) return t("queue.wait.anyMoment");
  return t("queue.wait.minutes", { minutes });
}

/** A service fee, written the way the rest of the app prints money. */
function formatFee(value: number): string {
  return `P ${(Number.isFinite(value) ? value : 0).toFixed(2)}`;
}

/**
 * The services that belong to one line, each with its own fee: the laboratory
 * card lists the lab tests only, the consultation card runs on without them.
 * A visit whose services carry no category falls back to the whole list, so
 * nothing is ever silently dropped from the card.
 */
function queueServicesFor(
  services: any,
  queueType: QueueLine,
): QueueServiceItem[] {
  if (!Array.isArray(services)) return [];

  const rows = services
    .map((service: any) => {
      const name = String(service?.service_name ?? service?.name ?? "").trim();
      const rawFee = Number(service?.price ?? 0);
      return {
        name,
        fee: Number.isFinite(rawFee) ? rawFee : 0,
        laboratory:
          String(service?.service_category ?? "")
            .trim()
            .toLowerCase() === "laboratory",
      };
    })
    .filter((item) => item.name.length > 0);

  const wanted = rows.filter(
    (item) => item.laboratory === (queueType === "laboratory"),
  );
  const list = wanted.length > 0 ? wanted : rows;

  return list.map((item) => ({ name: item.name, fee: item.fee }));
}

/* ── types ── */

type QueueLine = "consultation" | "laboratory";

/** One service on a queue entry - shown as "name ... fee" on the card. */
type QueueServiceItem = {
  name: string;
  fee: number;
};

type MyQueueEntry = {
  queueId: string;
  queueNumber: string;
  queueCode: string;
  queueType: QueueLine;
  patientId: string;
  isDependent: boolean;
  patientName: string;
  doctorId: string;
  doctor: string;
  status: string;
  position: number | null;
  estimatedWaitMinutes: number | null;
  /** Why the patient was skipped or put on hold, "" otherwise. */
  remarks: string;
  /** What this line is for, one entry per service, with its own fee. */
  services: QueueServiceItem[];
};

type DisplayItem = Record<string, any>;

type DisplayData = {
  now_serving: DisplayItem[];
  next: DisplayItem[];
  skipped: DisplayItem[];
  on_hold: DisplayItem[];
  counts?: Record<string, number>;
};

/**
 * The services behind the queue entry, one per line so a long name never wraps
 * into the fee. Only the first is shown until the patient asks for the rest.
 */
function QueueServiceList({ services }: { services: QueueServiceItem[] }) {
  const { t } = useI18n();
  const [expanded, setExpanded] = useState(false);

  if (services.length === 0) return null;

  const shown = expanded ? services : services.slice(0, 1);

  return (
    <View style={styles.heroServices}>
      <Text style={styles.heroServicesTitle}>{t("queue.services.title")}</Text>
      {shown.map((service, index) => (
        <View key={`${service.name}-${index}`} style={styles.heroServiceRow}>
          <Text style={styles.heroServiceName} numberOfLines={1}>
            {service.name}
          </Text>
          <Text style={styles.heroServiceFee}>{formatFee(service.fee)}</Text>
        </View>
      ))}
      {services.length > 1 ? (
        <Pressable
          onPress={() => setExpanded((current) => !current)}
          style={({ pressed }) => [
            styles.heroServicesToggle,
            pressed && { opacity: 0.85 },
          ]}
        >
          <Text style={styles.heroServicesToggleText}>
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

/* ── component ── */

export default function QueueDisplayScreen() {
  const router = useRouter();
  const isFocused = useIsFocused();
  const { t, language } = useI18n();
  const params = useLocalSearchParams<{ tab?: string }>();
  const loadingQueueRef = useRef(false);
  const loadingDisplayRef = useRef(false);

  const [loading, setLoading] = useState(true);
  const [myQueues, setMyQueues] = useState<MyQueueEntry[]>([]);
  const [activeType, setActiveType] = useState<QueueLine>("consultation");
  const [listTab, setListTab] = useState<"next" | "hold">("next");
  const [displayData, setDisplayData] = useState<DisplayData>({
    now_serving: [],
    next: [],
    skipped: [],
    on_hold: [],
  });
  const [error, setError] = useState("");

  // The dashboard's split queue card deep-links straight to the laboratory tab.
  useEffect(() => {
    if (params.tab === "laboratory") setActiveType("laboratory");
    else if (params.tab === "consultation") setActiveType("consultation");
  }, [params.tab]);

  const ownQueues = useMemo(
    () => myQueues.filter((q) => !q.isDependent),
    [myQueues],
  );
  const dependentQueues = useMemo(
    () => myQueues.filter((q) => q.isDependent),
    [myQueues],
  );

  const ownConsultation =
    ownQueues.find((q) => q.queueType === "consultation") ?? null;
  const ownLaboratory =
    ownQueues.find((q) => q.queueType === "laboratory") ?? null;

  const ownEntry =
    activeType === "laboratory" ? ownLaboratory : ownConsultation;
  // A dependent's queue is still surfaced here (clearly labelled) rather than
  // silently dropped, but the patient's own line always wins the hero card.
  const dependentEntry =
    dependentQueues.find((q) => q.queueType === activeType) ?? null;
  const heroEntry = ownEntry ?? dependentEntry;

  // The laboratory is a single shared line, exactly as the staff
  // lab_queue.blade.php lists it - it is not owned by the doctor who ordered
  // the test, so the lab board is never filtered by doctor. The consultation
  // board stays scoped to the doctor treating this patient.
  const boardDoctorId =
    activeType === "laboratory" ? "" : (heroEntry?.doctorId ?? "");
  const canLoadBoard = activeType === "laboratory" || boardDoctorId !== "";

  // Read by the realtime / AppState listeners, which fire outside of render
  // and therefore cannot close over the latest state.
  const boardRef = useRef<{
    doctorId: string;
    queueType: QueueLine;
    canLoad: boolean;
  }>({
    doctorId: "",
    queueType: "consultation",
    canLoad: true,
  });
  boardRef.current = {
    doctorId: boardDoctorId,
    queueType: activeType,
    canLoad: canLoadBoard,
  };

  /* ── fetch every active queue for this patient and their dependents ── */
  const loadMyQueues = useCallback(async () => {
    if (loadingQueueRef.current) return;
    loadingQueueRef.current = true;
    try {
      const token = (globalThis as any)?.apiToken as string | undefined;
      if (!token) {
        router.replace("/screenviews/aut-landing/login-screen" as any);
        return;
      }
      // `per_page=10` (the old value) dropped the active entry whenever the
      // patient had a handful of dependents queued as well. The endpoint caps
      // at 100, and the date/status filter below narrows it back down.
      const res = await fetch(`${API_BASE_URL}/queues?per_page=100`, {
        headers: {
          Accept: "application/json",
          Authorization: `Bearer ${token}`,
        },
      });
      const data = await res.json().catch(() => ({}));
      if (!res.ok) {
        setMyQueues([]);
        return;
      }
      const rawList = Array.isArray(data?.data) ? data.data : [];
      const ownId = String((globalThis as any)?.currentUser?.user_id ?? "");

      const mapped: MyQueueEntry[] = rawList
        // `/queues` is scoped to accessiblePatientIds(), so dependents show up
        // here too. Skipped / on-hold entries are kept on purpose: they are
        // still in line, and used to vanish from the card entirely.
        .filter((q: any) =>
          ACTIVE_QUEUE_STATUSES.includes(
            String(q?.status ?? "")
              .toLowerCase()
              .trim(),
          ),
        )
        .map((q: any) => {
          const docFirst = q?.appointment?.doctor?.firstname ?? "";
          const docLast = q?.appointment?.doctor?.lastname ?? "";
          const docName =
            `Dr. ${[docFirst, docLast].filter(Boolean).join(" ")}`.trim();
          const type = String(q?.queue_type ?? "")
            .toLowerCase()
            .trim();
          return {
            queueId: String(q.queue_id ?? ""),
            queueNumber: q.queue_number != null ? String(q.queue_number) : "",
            // REG-00123 / PRI-00123 / EMG-00123 - the code patients actually
            // hear called out, so the card shows this rather than "001".
            queueCode: q.queue_code != null ? String(q.queue_code) : "",
            queueType: type === "laboratory" ? "laboratory" : "consultation",
            patientId: queuePatientId(q),
            isDependent: ownId !== "" && queuePatientId(q) !== ownId,
            patientName: queuePatientName(q, t("queue.patientFallback")),
            doctorId:
              q?.appointment?.doctor_id != null
                ? String(q.appointment.doctor_id)
                : "",
            doctor: docName === "Dr." ? t("queue.doctorFallback") : docName,
            status: String(q.status ?? "waiting")
              .toLowerCase()
              .trim(),
            position: typeof q.position === "number" ? q.position : null,
            estimatedWaitMinutes:
              typeof q.estimated_wait_minutes === "number"
                ? q.estimated_wait_minutes
                : null,
            remarks: String(q?.remarks ?? "").trim(),
            services: queueServicesFor(
              q?.appointment?.services,
              type === "laboratory" ? "laboratory" : "consultation",
            ),
          };
        });

      setMyQueues(mapped);
    } catch {
      setMyQueues([]);
    } finally {
      loadingQueueRef.current = false;
    }
  }, [router, t]);

  /* ── fetch the board for the active line ── */
  const loadDisplayData = useCallback(
    async (doctorId: string, queueType: QueueLine) => {
      if (loadingDisplayRef.current) return;
      loadingDisplayRef.current = true;
      try {
        // queue_type keeps the consultation and laboratory boards from being
        // ranked into one another, matching Queue::activeStatuses() ordering.
        // An empty doctorId is deliberate for the laboratory line: it returns
        // the whole lab queue for the day, like the staff lab queue screen.
        const doctorParam = doctorId
          ? `&doctor_id=${encodeURIComponent(doctorId)}`
          : "";
        const res = await fetch(
          `${APP_BASE_URL}/queue-display/data?queue_type=${queueType}${doctorParam}`,
          {
            headers: { Accept: "application/json" },
          },
        );
        const data = await res.json().catch(() => ({}));
        if (!res.ok) return;
        setDisplayData({
          now_serving: Array.isArray(data?.now_serving) ? data.now_serving : [],
          next: Array.isArray(data?.next) ? data.next : [],
          skipped: Array.isArray(data?.skipped) ? data.skipped : [],
          on_hold: Array.isArray(data?.on_hold) ? data.on_hold : [],
          counts: data?.counts,
        });
      } catch {
        // silent - polling will retry
      } finally {
        loadingDisplayRef.current = false;
      }
    },
    [],
  );

  /* ── pull the patient's line every time the screen gains focus ── */
  useEffect(() => {
    if (!isFocused) return;
    let cancelled = false;

    async function init() {
      setLoading(true);
      setError("");
      const token = (globalThis as any)?.apiToken as string | undefined;
      if (!token) {
        router.replace("/screenviews/aut-landing/login-screen" as any);
        return;
      }
      try {
        await loadMyQueues();
      } catch {
        if (!cancelled) setError(t("common.networkError"));
      } finally {
        if (!cancelled) setLoading(false);
      }
    }
    void init();
    return () => {
      cancelled = true;
    };
  }, [isFocused, loadMyQueues, router, t]);

  /* ── reload the board whenever the doctor or the visible line changes ── */
  useEffect(() => {
    if (!isFocused || !canLoadBoard) return;
    void loadDisplayData(boardDoctorId, activeType);
  }, [isFocused, canLoadBoard, boardDoctorId, activeType, loadDisplayData]);

  /* ── realtime, with a slow poll as a safety net ── */
  useEffect(() => {
    if (!isFocused) return;

    const resync = () => {
      void loadMyQueues();
      const { doctorId, queueType, canLoad } = boardRef.current;
      if (canLoad) void loadDisplayData(doctorId, queueType);
    };

    // QueueUpdated broadcasts on the public `queue.display` channel for every
    // change, so a single subscription covers both lines; the doctor's private
    // channel is added once we know who is treating the patient.
    const doctorIds = Array.from(
      new Set(
        [ownConsultation?.doctorId, ownLaboratory?.doctorId].filter(
          (id): id is string => !!id,
        ),
      ),
    );

    const unsubscribers = [
      subscribeRealtime("queue.display", "queue.updated", resync),
      ...doctorIds.map((id) =>
        subscribeRealtime(`private-queue.${id}`, "queue.updated", resync),
      ),
    ];

    const intervalId = setInterval(resync, 60000);

    return () => {
      clearInterval(intervalId);
      unsubscribers.forEach((unsubscribe) => unsubscribe());
    };
  }, [
    isFocused,
    loadDisplayData,
    loadMyQueues,
    ownConsultation?.doctorId,
    ownLaboratory?.doctorId,
  ]);

  /* ── resuming the app drops the socket, so refetch on foreground ── */
  useEffect(() => {
    const subscription = AppState.addEventListener("change", (next) => {
      if (next !== "active") return;
      void loadMyQueues();
      const { doctorId, queueType, canLoad } = boardRef.current;
      if (canLoad) void loadDisplayData(doctorId, queueType);
    });
    return () => subscription.remove();
  }, [loadDisplayData, loadMyQueues]);

  // ── Spoken announcements ──
  // The dashboard speaks too, but only while it is the visible screen - and the
  // laboratory line is usually watched here. Both of this patient's lines are
  // read out, one after the other, so a call is never missed just because they
  // were on the queue tab instead of the dashboard.
  useSpokenQueueAnnouncements(ownConsultation, ownLaboratory, isFocused);

  /* ── derived board values ── */
  // The board is the source of truth for "serving": it can tick over before
  // the patient's own row is refetched.
  const isServing =
    heroEntry?.status === "serving" ||
    displayData.now_serving.some(
      (item) =>
        item?.queue_id != null &&
        heroEntry?.queueId != null &&
        String(item.queue_id) === heroEntry.queueId,
    );
  // One pill, so the same fact is never printed twice: the place in line while
  // the patient is waiting, otherwise only the status. A skipped or held row
  // keeps a rank for ordering, but that number is not a place they can count
  // down, and a serving patient is already at the front.
  const heroPill = (() => {
    if (!heroEntry) {
      return {
        label: t("queue.notInQueue"),
        fg: T.slate600,
        bg: T.slate100,
        border: T.slate200,
        solid: false,
        reason: "",
      };
    }

    const raw = String(heroEntry.status ?? "")
      .toLowerCase()
      .trim();
    const meta = queueStatusMeta(isServing ? "serving" : raw, t);
    // Only a skipped or held entry carries a reason worth showing.
    const reason =
      raw === "skipped" || raw === "on_hold"
        ? queueRemarkLabel(heroEntry.remarks, language)
        : "";

    if (
      !isServing &&
      (raw === "" || raw === "waiting") &&
      heroEntry.position != null
    ) {
      return {
        ...meta,
        label: t("dashboard.yourPosition", { position: heroEntry.position }),
        solid: true,
        reason: "",
      };
    }

    return {
      ...meta,
      label:
        raw === "skipped" || raw === "on_hold"
          ? t("dashboard.statusLine", { status: meta.label })
          : meta.label,
      solid: false,
      reason,
    };
  })();
  // The backend ranks a serving patient after everyone still waiting (waiting
  // ranks below serving in compareQueueOrder), so their position already
  // includes patients who are behind them. Nobody counts as "ahead" once the
  // patient is the one being served.
  const patientsAhead =
    !isServing && heroEntry?.position != null && heroEntry.position > 1
      ? heroEntry.position - 1
      : null;
  const isLaboratoryLine = activeType === "laboratory";
  const heroLineLabel = isLaboratoryLine
    ? t("dashboard.queue.laboratory")
    : t("dashboard.queue.consultation");

  // Skipped entries keep the same rank as waiting ones on the backend
  // (see reception_queue_management.blade.php), so they stay on the
  // "Next in line" tab instead of vanishing from the board.
  const nextList = useMemo(
    () => [...displayData.next, ...displayData.skipped].slice(0, 10),
    [displayData.next, displayData.skipped],
  );
  const listItems = listTab === "next" ? nextList : displayData.on_hold;
  const waitingCount = displayData.counts?.waiting ?? displayData.next.length;

  // Lets a board row flag itself when the waiting patient is one of the
  // signed-in patient's dependents.
  const dependentPatientIds = useMemo(
    () => new Set(dependentQueues.map((q) => q.patientId)),
    [dependentQueues],
  );

  const rowToneFor = (item: DisplayItem): "you" | "dependent" | null => {
    const patientId =
      item?.patient?.user_id != null ? String(item.patient.user_id) : "";

    // The hero card falls back to a dependent's entry when the patient has none
    // of their own on this line - but that board row is still the dependent's,
    // so it must not be tagged "You" just because the hero is showing it.
    if (
      heroEntry &&
      !heroEntry.isDependent &&
      String(item?.queue_id) === heroEntry.queueId
    ) {
      return "you";
    }

    return patientId && dependentPatientIds.has(patientId) ? "dependent" : null;
  };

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
            {t("queue.eyebrow")}
          </Text>
        </View>
        <Text style={styles.headerTitle}>{t("queue.title")}</Text>
        <Text style={styles.headerGreeting}>{t("queue.subtitle")}</Text>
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

  /* ── render ── */
  return (
    // AppScreen owns the safe area, the green header and the scrolling sheet -
    // the same shell the dashboard uses.
    <AppScreen header={headerContent}>
      {/* ── content surface ── */}
      <View style={styles.contentSurface}>
        {error ? (
          <View style={[styles.messageBadge, styles.messageBadgeError]}>
            <Ionicons name="alert-circle" size={14} color={T.red700} />
            <Text style={[styles.messageBadgeText, { color: T.red700 }]}>
              {error}
            </Text>
          </View>
        ) : null}

        {loading ? (
          <View style={styles.loadingWrap}>
            <ActivityIndicator size="large" color={T.green700} />
            <Text style={styles.loadingText}>{t("queue.loading")}</Text>
          </View>
        ) : (
          <>
            {/* ── Added: "We'll notify you" banner ── */}
            <View style={styles.notifyCard}>
              <View style={styles.notifyIconCircle}>
                <Ionicons name="notifications" size={20} color={T.green700} />
              </View>
              <View style={{ flex: 1 }}>
                <Text style={styles.notifyTitle}>
                  {t("queue.notify.title")}
                </Text>
                <Text style={styles.notifySubtitle}>
                  {t("queue.notify.subtitle")}
                </Text>
              </View>
              {/* --- Added: History button, right side of the notify card --- */}
              <Pressable
                style={({ pressed }) => [
                  styles.notifyHistoryBtn,
                  pressed && { opacity: 0.8 },
                ]}
                onPress={() => router.push("/screenviews/queuehistory" as any)}
              >
                <Ionicons name="time-outline" size={16} color={T.green700} />
                <Text style={styles.notifyHistoryBtnText}>
                  {t("queue.history")}
                </Text>
              </Pressable>
            </View>

            {/* ── Consultation | Laboratory: the two lines are tracked
                   separately, exactly like the backend's queue_type. ── */}
            <View style={styles.lineTabs}>
              {(["consultation", "laboratory"] as QueueLine[]).map((line) => {
                const active = activeType === line;
                const inLine =
                  line === "consultation" ? !!ownConsultation : !!ownLaboratory;
                return (
                  <Pressable
                    key={line}
                    onPress={() => setActiveType(line)}
                    style={({ pressed }) => [
                      styles.lineTab,
                      active && styles.lineTabActive,
                      pressed && { opacity: 0.85 },
                    ]}
                  >
                    <Ionicons
                      name={line === "laboratory" ? "flask" : "medkit"}
                      size={14}
                      color={active ? T.white : T.slate500}
                    />
                    <Text
                      style={[
                        styles.lineTabText,
                        active && styles.lineTabTextActive,
                      ]}
                    >
                      {line === "laboratory"
                        ? t("dashboard.queue.laboratory")
                        : t("dashboard.queue.consultation")}
                    </Text>
                    {inLine ? (
                      <View
                        style={[
                          styles.lineTabDot,
                          active && styles.lineTabDotActive,
                        ]}
                      />
                    ) : null}
                  </Pressable>
                );
              })}
            </View>

            {/* ── Current queue: the photo sits behind an edge-to-edge
                   translucent white overlay, so the text stays readable
                   without cropping the image into a column. The same card is
                   mirrored on both tabs - only the line it reports changes. ── */}
            <View style={styles.heroCard}>
              <Image
                source={{ uri: QUEUE_HERO_IMAGE_URI }}
                style={styles.heroImage}
                resizeMode="cover"
              />
              <View style={styles.heroOverlay} />
              <View style={styles.heroContent}>
                <View style={styles.heroEyebrowRow}>
                  <View style={styles.heroEyebrowDot} />
                  <Text style={styles.heroEyebrowText} numberOfLines={1}>
                    {heroEntry?.isDependent
                      ? t("queue.hero.dependentEyebrow", {
                          name: heroEntry.patientName,
                        })
                      : t(
                          isLaboratoryLine
                            ? "dashboard.status.eyebrow.laboratoryQueue"
                            : "dashboard.status.eyebrow.consultationQueue",
                        )}
                  </Text>
                </View>

                <Text style={styles.heroQueueNumber}>
                  {heroEntry
                    ? heroEntry.queueCode || heroEntry.queueNumber || "-"
                    : "-"}
                </Text>

                <View style={styles.heroPillRow}>
                  {heroPill.solid ? (
                    <View style={styles.heroPositionBadge}>
                      <Text style={styles.heroPositionBadgeText}>
                        {heroPill.label}
                      </Text>
                    </View>
                  ) : (
                    <View style={styles.heroPillWithReason}>
                      <View
                        style={[
                          styles.heroStatusPill,
                          {
                            backgroundColor: heroPill.bg,
                            borderColor: heroPill.border,
                          },
                        ]}
                      >
                        <View
                          style={[
                            styles.heroStatusDot,
                            { backgroundColor: heroPill.fg },
                          ]}
                        />
                        <Text
                          style={[
                            styles.heroStatusPillText,
                            { color: heroPill.fg },
                          ]}
                        >
                          {heroPill.label}
                        </Text>
                      </View>
                      {heroPill.reason ? (
                        <Text style={styles.heroStatusReason} numberOfLines={2}>
                          {t("dashboard.queue.reason", {
                            reason: heroPill.reason,
                          })}
                        </Text>
                      ) : null}
                    </View>
                  )}
                </View>

                <View style={styles.heroDivider} />
                {heroEntry ? (
                  <>
                    <View style={styles.heroWaitRow}>
                      <Ionicons
                        name="time-outline"
                        size={14}
                        color={T.green700}
                      />
                      <Text style={styles.heroWaitLabel}>
                        {t("queue.hero.estWait")}{" "}
                      </Text>
                      <Text style={styles.heroWaitValue}>
                        {formatWaitTime(heroEntry.estimatedWaitMinutes, t)}
                      </Text>
                    </View>
                    {patientsAhead != null ? (
                      <Text style={styles.heroWaitHint}>
                        {t(
                          patientsAhead === 1
                            ? "queue.hero.patientsAheadOne"
                            : "queue.hero.patientsAheadMany",
                          { count: patientsAhead },
                        )}
                      </Text>
                    ) : null}
                    <QueueServiceList services={heroEntry.services} />
                  </>
                ) : (
                  <Text style={styles.heroWaitHint}>
                    {t("queue.hero.notInQueue", {
                      count: waitingCount,
                      line: heroLineLabel,
                    })}
                  </Text>
                )}
              </View>
            </View>

            {/* ── Now Serving: always rendered, so an idle line reads as
                   "Serving None" instead of the section silently vanishing.
                   The same block serves both tabs, filtered by queue_type. ── */}
            <View style={styles.displaySection}>
              <Text style={styles.displaySectionTitle}>
                {t("dashboard.queueStatus.nowServing")}
              </Text>
              {displayData.now_serving.length === 0 ? (
                <View style={styles.emptyCard}>
                  <Text style={styles.emptyText}>
                    {t("queue.serving.none")}
                  </Text>
                </View>
              ) : (
                displayData.now_serving.map((item, idx) => {
                  const tone = rowToneFor(item);
                  const isMine = tone === "you";
                  return (
                    <View
                      key={item.queue_id ?? idx}
                      style={[
                        styles.servingCard,
                        isMine && styles.servingCardHighlighted,
                      ]}
                    >
                      <View style={styles.servingTopRow}>
                        <Text
                          style={[
                            styles.servingCode,
                            isMine && styles.servingCodeHighlighted,
                          ]}
                          numberOfLines={1}
                        >
                          {queueCodeLabel(item)}
                        </Text>
                        <View style={styles.servingTopRight}>
                          {tone ? <RowBadge tone={tone} /> : null}
                          {roomLabel(item?.room_number, t) ? (
                            <View style={styles.roomPill}>
                              <Text style={styles.roomPillText}>
                                {roomLabel(item?.room_number, t)}
                              </Text>
                            </View>
                          ) : null}
                        </View>
                      </View>
                      <View style={styles.servingBottomRow}>
                        <Text style={styles.servingPatient} numberOfLines={1}>
                          {getDisplayPatientName(
                            item,
                            t("queue.patientFallback"),
                          )}
                        </Text>
                        <Text style={styles.servingDoctor} numberOfLines={1}>
                          {getDisplayDoctorName(
                            item,
                            t("queue.doctorFallback"),
                          )}
                        </Text>
                      </View>
                    </View>
                  );
                })
              )}
            </View>

            {/* ── The board: Next in line | On hold, matching how the
                   receptionist screen ranks waiting/skipped/on_hold. The
                   toggle reuses the Consultation/Laboratory tab styling. ── */}
            <View style={styles.displaySection}>
              <View style={styles.lineTabs}>
                {(
                  [
                    {
                      key: "next",
                      labelKey: "queue.tab.nextInLine",
                      icon: "time",
                    },
                    {
                      key: "hold",
                      labelKey: "dashboard.queueStatus.onHold",
                      icon: "pause",
                    },
                  ] as const
                ).map((tab) => {
                  const active = listTab === tab.key;
                  return (
                    <Pressable
                      key={tab.key}
                      onPress={() => setListTab(tab.key)}
                      style={({ pressed }) => [
                        styles.lineTab,
                        active && styles.lineTabActive,
                        pressed && { opacity: 0.85 },
                      ]}
                    >
                      <Ionicons
                        name={tab.icon}
                        size={14}
                        color={active ? T.white : T.slate500}
                      />
                      <Text
                        style={[
                          styles.lineTabText,
                          active && styles.lineTabTextActive,
                        ]}
                      >
                        {t(tab.labelKey)}
                      </Text>
                    </Pressable>
                  );
                })}
              </View>
              <Text style={styles.nextInLineSubtitle}>
                {listTab === "next"
                  ? t(
                      waitingCount === 1
                        ? "queue.count.waitingOne"
                        : "queue.count.waitingMany",
                      { count: waitingCount },
                    )
                  : t(
                      displayData.on_hold.length === 1
                        ? "queue.count.onHoldOne"
                        : "queue.count.onHoldMany",
                      { count: displayData.on_hold.length },
                    )}
              </Text>

              {listItems.length === 0 ? (
                <View style={styles.emptyCard}>
                  <Text style={styles.emptyText}>
                    {listTab === "next"
                      ? t("queue.empty.next")
                      : t("queue.empty.hold")}
                  </Text>
                </View>
              ) : (
                listItems.map((item, idx) => {
                  const meta = queueStatusMeta(item?.status, t);
                  const position = listTab === "next" ? idx + 1 : null;
                  const tone = rowToneFor(item);
                  const isMine = tone === "you";
                  return (
                    <View
                      key={item?.queue_id ?? idx}
                      style={[
                        styles.lineListCard,
                        isMine && styles.servingCardHighlighted,
                      ]}
                    >
                      <View style={styles.lineListTopRow}>
                        <Text style={styles.lineListCode}>
                          {queueCodeLabel(item)}
                        </Text>
                        <View style={styles.lineListTopRight}>
                          {position != null ? (
                            <View style={styles.pillService}>
                              <Text style={styles.pillServiceText}>
                                {t("queue.positionInLine", { position })}
                              </Text>
                            </View>
                          ) : null}
                          {tone ? <RowBadge tone={tone} /> : null}
                          <View
                            style={[
                              styles.statusPill,
                              {
                                backgroundColor: meta.bg,
                                borderColor: meta.border,
                              },
                            ]}
                          >
                            <Text
                              style={[
                                styles.statusPillText,
                                { color: meta.fg },
                              ]}
                            >
                              {meta.label}
                            </Text>
                          </View>
                        </View>
                      </View>
                      <View style={styles.lineListBottomRow}>
                        <Text style={styles.lineListPatient} numberOfLines={1}>
                          {getDisplayPatientName(
                            item,
                            t("queue.patientFallback"),
                          )}
                        </Text>
                        <Text style={styles.lineListDoctor} numberOfLines={1}>
                          {getDisplayDoctorName(
                            item,
                            t("queue.doctorFallback"),
                          )}
                        </Text>
                      </View>
                    </View>
                  );
                })
              )}
            </View>
          </>
        )}
      </View>
    </AppScreen>
  );
}

/* ── styles ── */

const styles = StyleSheet.create({
  // AppScreen already paints the slate sheet and applies its 16px gutter, so
  // this wrapper only carries the extra clearance above the tab bar.
  contentSurface: {
    paddingBottom: 84,
  },

  // ── Header (AppScreen shell, same as the dashboard) ──
  headerRow: {
    flexDirection: "row",
    alignItems: "flex-start",
    justifyContent: "space-between",
    gap: 12,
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
    backgroundColor: T.green500,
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
    flexDirection: "row",
    alignItems: "center",
    gap: 4,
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

  /* ── loading ── */
  loadingWrap: {
    paddingVertical: 48,
    alignItems: "center",
    justifyContent: "center",
    gap: 12,
  },
  loadingText: {
    fontSize: 12,
    color: T.slate500,
    fontWeight: "600",
  },

  /* ── Added: notify banner ── */
  notifyCard: {
    flexDirection: "row",
    alignItems: "center",
    gap: 12,
    backgroundColor: "rgba(34,197,94,0.08)",
    borderRadius: 18,
    borderWidth: 1,
    borderColor: "rgba(34,197,94,0.18)",
    padding: 14,
    marginBottom: 18,
  },
  notifyIconCircle: {
    width: 40,
    height: 40,
    borderRadius: 20,
    backgroundColor: T.white,
    alignItems: "center",
    justifyContent: "center",
  },
  notifyTitle: {
    fontSize: 14,
    fontWeight: "800",
    color: T.green700,
    marginBottom: 2,
  },
  notifySubtitle: {
    fontSize: 11,
    lineHeight: 15,
    color: T.green700,
    opacity: 0.85,
  },
  // --- Added: History button docked to the right side of the notify card ---
  notifyHistoryBtn: {
    flexDirection: "row",
    alignItems: "center",
    gap: 4,
    alignSelf: "flex-start",
    borderRadius: 999,
    paddingHorizontal: 10,
    paddingVertical: 6,
    backgroundColor: T.white,
    borderWidth: 1,
    borderColor: "rgba(34,197,94,0.25)",
  },
  notifyHistoryBtnText: {
    fontSize: 11,
    fontWeight: "700",
    color: T.green700,
  },

  /* ── line tabs (Consultation | Laboratory) ── */
  lineTabs: {
    flexDirection: "row",
    gap: 8,
    padding: 4,
    borderRadius: 999,
    backgroundColor: T.white,
    borderWidth: 1,
    borderColor: T.slate200,
    marginBottom: 12,
  },
  lineTab: {
    flex: 1,
    flexDirection: "row",
    alignItems: "center",
    justifyContent: "center",
    gap: 6,
    paddingVertical: 10,
    borderRadius: 999,
  },
  lineTabActive: {
    backgroundColor: T.green700,
  },
  lineTabText: {
    fontSize: 13,
    fontWeight: "700",
    color: T.slate500,
  },
  lineTabTextActive: {
    color: T.white,
  },
  // A dot marks the lines this patient (or a dependent) is currently in.
  lineTabDot: {
    width: 7,
    height: 7,
    borderRadius: 4,
    backgroundColor: T.green600,
  },
  lineTabDotActive: {
    backgroundColor: T.white,
  },

  /* ── photo-backed hero card ── */
  heroCard: {
    borderRadius: 20,
    overflow: "hidden",
    // White, not slate: the overlay is translucent, so a dark backdrop used
    // to bleed through and made the card look covered in a black wash.
    backgroundColor: T.white,
    marginBottom: 18,
    shadowColor: T.slate900,
    shadowOffset: { width: 0, height: 4 },
    shadowOpacity: 0.08,
    shadowRadius: 12,
    elevation: 3,
    minHeight: 210,
    justifyContent: "center",
  },
  heroImage: {
    ...StyleSheet.absoluteFill,
  },
  // The white rectangle over the photo: it bleeds past the image on every
  // side (left, top, bottom and out to the right edge) instead of sitting in
  // an inset column, and stays slightly translucent so the photo still reads.
  heroOverlay: {
    ...StyleSheet.absoluteFill,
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
  },
  heroQueueNumber: {
    fontSize: 40,
    fontWeight: "800",
    fontFamily: "serif",
    color: T.green700,
    letterSpacing: 0.5,
    marginBottom: 8,
  },
  heroPillRow: {
    flexDirection: "row",
    alignItems: "center",
    flexWrap: "wrap",
    gap: 6,
    marginBottom: 12,
  },
  // "Your position: N" - solid rather than a subtle label so it reads at a
  // glance, which is what the old "Queue pos" line failed at.
  heroPositionBadge: {
    borderRadius: 999,
    paddingHorizontal: 10,
    paddingVertical: 5,
    backgroundColor: T.green700,
  },
  heroPositionBadgeText: {
    fontSize: 11,
    fontWeight: "800",
    color: T.white,
  },
  heroStatusPill: {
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
    fontSize: 10,
    fontWeight: "800",
    letterSpacing: 0.3,
  },
  // Status pill + the reason under it, for skipped / on-hold entries.
  heroPillWithReason: {
    alignItems: "flex-start",
    gap: 3,
    maxWidth: "100%",
  },
  heroStatusReason: {
    fontSize: 10,
    lineHeight: 14,
    fontWeight: "600",
    color: T.slate600,
  },
  heroDivider: {
    height: 1,
    backgroundColor: "rgba(15,23,42,0.08)",
    marginBottom: 12,
  },
  heroWaitRow: {
    flexDirection: "row",
    alignItems: "center",
    gap: 6,
  },
  heroWaitLabel: {
    fontSize: 12,
    fontWeight: "600",
    color: T.green700,
  },
  heroWaitValue: {
    fontSize: 13,
    fontWeight: "800",
    color: T.slate800,
  },
  heroWaitHint: {
    // Was 10pt, which was too small to read comfortably on the hero card.
    fontSize: 12,
    lineHeight: 17,
    color: T.slate600,
    marginTop: 8,
  },

  /* ── services behind the queue entry ── */
  heroServices: {
    marginTop: 10,
    borderTopWidth: 1,
    borderTopColor: "rgba(15,23,42,0.08)",
    paddingTop: 8,
  },
  heroServicesTitle: {
    fontSize: 10,
    fontWeight: "800",
    letterSpacing: 0.5,
    textTransform: "uppercase",
    color: T.slate500,
    marginBottom: 4,
  },
  heroServiceRow: {
    flexDirection: "row",
    alignItems: "center",
    justifyContent: "space-between",
    gap: 8,
    paddingVertical: 2,
  },
  heroServiceName: {
    flex: 1,
    fontSize: 12,
    fontWeight: "600",
    color: T.slate700,
  },
  heroServiceFee: {
    fontSize: 12,
    fontWeight: "700",
    color: T.slate600,
  },
  heroServicesToggle: {
    flexDirection: "row",
    alignItems: "center",
    alignSelf: "flex-start",
    gap: 3,
    marginTop: 6,
  },
  heroServicesToggleText: {
    fontSize: 11,
    fontWeight: "800",
    color: T.green700,
  },

  /* ── display sections ── */
  displaySection: {
    marginBottom: 20,
  },
  displaySectionTitle: {
    fontSize: 13,
    fontWeight: "700",
    color: T.slate700,
    textTransform: "uppercase",
    letterSpacing: 1.2,
    marginBottom: 10,
  },

  /* ── Next in line | On hold toggle (reuses the line-tab styling) ── */
  nextInLineSubtitle: {
    fontSize: 12,
    color: T.slate400,
    marginTop: 8,
    marginBottom: 12,
  },

  /* ── empty state ── */
  emptyCard: {
    borderRadius: 14,
    borderWidth: 1,
    borderColor: T.slate200,
    backgroundColor: T.white,
    paddingHorizontal: 14,
    paddingVertical: 14,
  },
  emptyText: {
    fontSize: 12,
    color: T.slate400,
    lineHeight: 16,
    textAlign: "center",
  },

  /* ── now serving card ── */
  servingCard: {
    borderRadius: 16,
    borderWidth: 1,
    borderColor: T.slate200,
    backgroundColor: T.white,
    padding: 14,
    marginBottom: 10,
  },
  servingCardHighlighted: {
    borderColor: T.green700,
    // Solid, not translucent: a rgba() fill on top of the card read as a grey
    // film laid over the content rather than as a highlight.
    backgroundColor: "#f0fdf4",
  },
  servingTopRow: {
    flexDirection: "row",
    alignItems: "center",
    justifyContent: "space-between",
    gap: 8,
    marginBottom: 10,
  },
  // Holds the "You" / "Your dependent" badge and the room pill on the right of
  // the top row. They used to be absolutely positioned on the card edge, which
  // read as a stray overlap when they sat half outside the border.
  servingTopRight: {
    flexDirection: "row",
    alignItems: "center",
    justifyContent: "flex-end",
    flexWrap: "wrap",
    gap: 6,
    flexShrink: 1,
  },
  servingCode: {
    fontSize: 28,
    fontWeight: "800",
    fontFamily: "serif",
    color: T.slate800,
    letterSpacing: 0.5,
    // Truncates instead of shoving the "You" badge and room pill across the
    // code, which used to look like a stray element sitting on top of it.
    flexShrink: 1,
  },
  servingCodeHighlighted: {
    color: T.green700,
  },
  roomPill: {
    borderRadius: 999,
    paddingHorizontal: 10,
    paddingVertical: 4,
    backgroundColor: "rgba(6,182,212,0.08)",
    borderWidth: 1,
    borderColor: "rgba(6,182,212,0.18)",
  },
  roomPillText: {
    fontSize: 10,
    fontWeight: "700",
    color: T.green600,
    letterSpacing: 0.3,
  },
  servingBottomRow: {
    flexDirection: "row",
    alignItems: "center",
    justifyContent: "space-between",
    borderTopWidth: 1,
    borderTopColor: T.slate100,
    paddingTop: 10,
  },
  servingPatient: {
    fontSize: 15,
    fontWeight: "700",
    color: T.slate800,
    flex: 1,
  },
  servingDoctor: {
    fontSize: 13,
    fontWeight: "600",
    color: T.green500,
    textAlign: "right",
  },
  // Shared chip for "You" / "Your dependent" on a board row.
  rowBadge: {
    flexDirection: "row",
    alignItems: "center",
    gap: 3,
    borderRadius: 999,
    paddingHorizontal: 8,
    paddingVertical: 2,
    backgroundColor: T.green100,
    borderWidth: 1,
    borderColor: T.green700,
  },
  rowBadgeText: {
    fontSize: 9,
    fontWeight: "800",
    color: T.green700,
  },

  /* ── Next in line / On hold card: the "Now serving" card at a smaller size ── */
  lineListCard: {
    borderRadius: 14,
    borderWidth: 1,
    borderColor: T.slate200,
    backgroundColor: T.white,
    paddingHorizontal: 12,
    paddingVertical: 10,
    marginBottom: 8,
  },
  lineListTopRow: {
    flexDirection: "row",
    alignItems: "center",
    justifyContent: "space-between",
    gap: 8,
    marginBottom: 8,
  },
  lineListTopRight: {
    flexDirection: "row",
    alignItems: "center",
    justifyContent: "flex-end",
    flexWrap: "wrap",
    gap: 6,
    flexShrink: 1,
  },
  lineListCode: {
    fontSize: 18,
    fontWeight: "800",
    fontFamily: "serif",
    color: T.slate800,
    letterSpacing: 0.4,
  },
  lineListBottomRow: {
    flexDirection: "row",
    alignItems: "center",
    justifyContent: "space-between",
    gap: 8,
    borderTopWidth: 1,
    borderTopColor: T.slate100,
    paddingTop: 8,
  },
  lineListPatient: {
    fontSize: 13,
    fontWeight: "700",
    color: T.slate800,
    flex: 1,
  },
  lineListDoctor: {
    fontSize: 11,
    fontWeight: "600",
    color: T.green500,
    textAlign: "right",
    flexShrink: 1,
  },
  pillService: {
    flexDirection: "row",
    alignItems: "center",
    gap: 3,
    borderRadius: 999,
    paddingHorizontal: 9,
    paddingVertical: 3,
    backgroundColor: T.slate100,
  },
  pillServiceText: {
    fontSize: 10,
    fontWeight: "700",
    color: T.slate500,
  },
  statusPill: {
    borderRadius: 999,
    borderWidth: 1,
    paddingHorizontal: 9,
    paddingVertical: 3,
  },
  statusPillText: {
    fontSize: 10,
    fontWeight: "800",
  },
});
