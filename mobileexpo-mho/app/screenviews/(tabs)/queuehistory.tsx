import { useCallback, useEffect, useMemo, useState } from "react";
import {
  ActivityIndicator,
  Image,
  Pressable,
  StyleSheet,
  Text,
  View,
} from "react-native";

import { Ionicons } from "@expo/vector-icons";
import { useRouter } from "expo-router";
import { useIsFocused } from "expo-router/react-navigation";

import AppScreen, { LOGO_SOURCE } from "@/components/AppScreen";

import { API_BASE_URL } from "@/lib/api";
import EmptyState from "@/components/empty-state";
import { useI18n } from "@/lib/i18n";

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
  red100: "rgba(239,68,68,0.12)",
  amber100: "rgba(245,158,11,0.12)",
  amber700: "#b45309",
};

/* ── tabs ── */

// --- Added: filter tabs. "All" shows every queue entry the patient has
// ever had; "Completed" narrows to status === "completed". Add more
// tabs here later (e.g. "Cancelled") if the clinic wants them. ---
type HistoryTab = "all History" | "completed" | "cancelled";

const TABS: { key: HistoryTab; label: string }[] = [
  { key: "all History", label: "All History" },
  { key: "completed", label: "Completed" },
  { key: "cancelled", label: "Cancelled" },
];

// --- Added: a general date-range filter that applies on top of whichever
// status tab is active, kept to a single row of chips. ---
type DateRangeKey = "all" | "today" | "7d" | "30d";

const DATE_RANGES: { key: DateRangeKey; label: string }[] = [
  { key: "all", label: "All time" },
  { key: "today", label: "Today" },
  { key: "7d", label: "7 days" },
  { key: "30d", label: "30 days" },
];

// The queue table's terminal statuses are done / cancelled / no_show - there is
// no "completed" status, so the old `status === "completed"` test matched
// nothing and every tab rendered its empty state.
const FINISHED_STATUSES = ["done", "cancelled", "no_show"];

// The list opens on the ten newest entries; "Load more" pulls the next ten.
const HISTORY_PAGE_SIZE = 10;

/* ── helpers ── */

// Timestamps come back as "2026-09-27 08:30:00", which most JS engines refuse
// to parse without the "T" separator.
function entryTime(item: any): number {
  const raw = item?.created_at ?? item?.queue_datetime ?? item?.queue_date;
  if (!raw) return 0;
  const normalized = typeof raw === "string" ? raw.replace(" ", "T") : raw;
  const time = new Date(normalized).getTime();
  return Number.isFinite(time) ? time : 0;
}

function entryDateLabel(item: any): string {
  const time = entryTime(item);
  if (!time) return "";
  return new Date(time).toLocaleDateString();
}

function formatQueueLabel(item: any): string {
  // Shown verbatim, matching the queue screen: "REG-00123".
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

function drDisplayName(raw: string | null | undefined, fallback = "Doctor") {
  const n = formatDisplayName(raw, fallback);
  if (!n || n === fallback || n.indexOf("@") > -1) return n;
  return "Dr. " + n;
}

function getDisplayDoctorName(item: any): string {
  if (
    item?.appointment?.doctor?.firstname ||
    item?.appointment?.doctor?.lastname
  ) {
    const first = item.appointment.doctor.firstname ?? "";
    const last = item.appointment.doctor.lastname ?? "";
    const full = `Dr. ${[first, last].filter(Boolean).join(" ")}`.trim();
    return full === "Dr." ? "Doctor" : full;
  }
  if (item?.doctor_name) return drDisplayName(item.doctor_name);
  if (item?.doctor?.name) return drDisplayName(item.doctor.name);
  if (item?.doctor) return drDisplayName(item.doctor);
  return "Doctor";
}

type StatusStyle = { bg: string; fg: string; label: string };

// --- Added: status → pill styling. Only the finished statuses listed in
// FINISHED_STATUSES can ever reach here now. ---
function statusStyleFor(status: string | undefined): StatusStyle {
  switch (status) {
    case "done":
      return { bg: T.green100, fg: T.green700, label: "Completed" };
    case "cancelled":
      return { bg: T.red100, fg: T.red700, label: "Cancelled" };
    case "no_show":
      return { bg: T.slate100, fg: T.slate500, label: "No show" };
    default:
      return {
        bg: T.slate100,
        fg: T.slate500,
        label: status ? status.charAt(0).toUpperCase() + status.slice(1) : "-",
      };
  }
}

/* ── component ── */

export default function QueueHistoryScreen() {
  const router = useRouter();
  const isFocused = useIsFocused();
  const { t } = useI18n();

  const [activeTab, setActiveTab] = useState<HistoryTab>("all History");
  const [dateRange, setDateRange] = useState<DateRangeKey>("all");
  const [entries, setEntries] = useState<any[]>([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState("");
  const [page, setPage] = useState(1);
  const [hasMore, setHasMore] = useState(false);
  const [loadingMore, setLoadingMore] = useState(false);

  // One page of finished entries, newest first. The tab and date filters stay
  // client-side, so a page can render fewer than ten rows.
  const loadHistory = useCallback(
    async (targetPage = 1, append = false) => {
      if (!append) {
        setLoading(true);
        setError("");
      }

      try {
        const token = (globalThis as any)?.apiToken as string | undefined;
        if (!token) {
          router.replace("/screenviews/aut-landing/login-screen" as any);
          return;
        }

        const res = await fetch(
          `${API_BASE_URL}/queues?per_page=${HISTORY_PAGE_SIZE}&page=${targetPage}`,
          {
            headers: {
              Accept: "application/json",
              Authorization: `Bearer ${token}`,
            },
          },
        );
        const data = await res.json().catch(() => ({}));
        if (!res.ok) {
          setError(
            typeof data?.message === "string" && data.message.length > 0
              ? data.message
              : "Unable to load queue history.",
          );
          return;
        }

        const rawList = Array.isArray(data?.data) ? data.data : [];
        const currentPage =
          typeof data?.current_page === "number"
            ? data.current_page
            : targetPage;
        const lastPage =
          typeof data?.last_page === "number" ? data.last_page : currentPage;

        // --- Queue History only ever shows finished records. Active statuses
        // (waiting, serving, skipped, on_hold) and awaiting_payment are excluded
        // so they can never appear, in any tab. ---
        const finishedOnly = rawList.filter((item: any) =>
          FINISHED_STATUSES.includes(String(item?.status ?? "").toLowerCase()),
        );

        setEntries((current) => {
          // Most-recent-first across every page loaded so far.
          const combined = append
            ? [...current, ...finishedOnly]
            : finishedOnly;
          const seen = new Set<string>();
          return combined
            .filter((item: any) => {
              const key = String(item?.queue_id ?? `${entryTime(item)}`);
              if (seen.has(key)) return false;
              seen.add(key);
              return true;
            })
            .sort((a: any, b: any) => entryTime(b) - entryTime(a));
        });
        setPage(currentPage);
        setHasMore(currentPage < lastPage);
        setError("");
      } catch {
        // Was a hardcoded English line; now the shared bilingual one so the
        // screen reads the same as every other fetch failure.
        setError(t("common.networkError"));
      } finally {
        if (!append) setLoading(false);
      }
    },
    [router, t],
  );

  useEffect(() => {
    if (!isFocused) return;
    void loadHistory();
  }, [isFocused, loadHistory]);

  async function loadMoreHistory() {
    if (loadingMore || !hasMore) return;
    setLoadingMore(true);
    try {
      await loadHistory(page + 1, true);
    } finally {
      setLoadingMore(false);
    }
  }

  // Start of the selected window, or null for "All time".
  const rangeStart = useMemo(() => {
    if (dateRange === "all") return null;
    const start = new Date();
    start.setHours(0, 0, 0, 0);
    if (dateRange === "7d") start.setDate(start.getDate() - 6);
    if (dateRange === "30d") start.setDate(start.getDate() - 29);
    return start.getTime();
  }, [dateRange]);

  // Status tab and date range compose - the date filter applies to every tab.
  const filteredEntries = useMemo(
    () =>
      entries.filter((item) => {
        const status = String(item?.status ?? "").toLowerCase();
        if (activeTab === "completed" && status !== "done") return false;
        if (activeTab === "cancelled" && status !== "cancelled") return false;
        if (rangeStart != null && entryTime(item) < rangeStart) return false;
        return true;
      }),
    [entries, activeTab, rangeStart],
  );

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
            Patient Portal
          </Text>
        </View>
        <Text style={styles.headerTitle}>Queue History</Text>
        <Text style={styles.headerGreeting}>
          Review your past visits and queue records.
        </Text>
      </View>
      <Pressable
        style={({ pressed }) => [
          styles.headerBtn,
          pressed && { opacity: 0.85 },
        ]}
        onPress={() => router.replace("/screenviews/queue" as any)}
      >
        <Text style={styles.headerBtnText}>Back</Text>
      </Pressable>
    </View>
  );

  return (
    // AppScreen owns the safe area, the green header and the scrolling sheet.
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

        {/* ── tabs - single evenly-spaced row ── */}
        <View style={styles.tabRow}>
          {TABS.map((tab) => {
            const active = tab.key === activeTab;
            return (
              <Pressable
                key={tab.key}
                onPress={() => setActiveTab(tab.key)}
                style={({ pressed }) => [
                  styles.tabChip,
                  active && styles.tabChipActive,
                  pressed && { opacity: 0.85 },
                ]}
              >
                <Text
                  style={[
                    styles.tabChipText,
                    active && styles.tabChipTextActive,
                  ]}
                >
                  {tab.key === "all History" ? "All" : tab.label}
                </Text>
              </Pressable>
            );
          })}
        </View>

        {/* ── date range - one row, applies to every status tab ── */}
        <View style={styles.dateRow}>
          {DATE_RANGES.map((range) => {
            const active = range.key === dateRange;
            return (
              <Pressable
                key={range.key}
                onPress={() => setDateRange(range.key)}
                style={({ pressed }) => [
                  styles.dateChip,
                  active && styles.dateChipActive,
                  pressed && { opacity: 0.85 },
                ]}
              >
                <Text
                  style={[
                    styles.dateChipText,
                    active && styles.dateChipTextActive,
                  ]}
                >
                  {range.label}
                </Text>
              </Pressable>
            );
          })}
        </View>

        {loading ? (
          <View style={styles.loadingWrap}>
            <ActivityIndicator size="large" color={T.green700} />
            <Text style={styles.loadingText}>{t("queuehistory.loading")}</Text>
          </View>
        ) : filteredEntries.length === 0 ? (
          <EmptyState
            icon="time-outline"
            title={
              entries.length > 0 && dateRange !== "all"
                ? t("queuehistory.empty.rangeTitle")
                : activeTab === "completed"
                  ? t("queuehistory.empty.completedTitle")
                  : activeTab === "cancelled"
                    ? t("queuehistory.empty.cancelledTitle")
                    : t("queuehistory.empty.title")
            }
            text={t("queuehistory.empty.text")}
          />
        ) : (
          filteredEntries.map((item, idx) => {
            const status = statusStyleFor(item?.status);
            return (
              <View key={item?.queue_id ?? idx} style={styles.historyCard}>
                <View style={styles.historyTopRow}>
                  <Text style={styles.historyCode}>
                    {formatQueueLabel(item)}
                  </Text>
                  <View
                    style={[styles.statusPill, { backgroundColor: status.bg }]}
                  >
                    <Text style={[styles.statusPillText, { color: status.fg }]}>
                      {status.label}
                    </Text>
                  </View>
                </View>

                <View style={styles.historyMetaRow}>
                  <Ionicons
                    name="medkit-outline"
                    size={13}
                    color={T.slate500}
                  />
                  <Text style={styles.historyMetaText}>
                    {getDisplayDoctorName(item)}
                  </Text>
                  {entryDateLabel(item) ? (
                    <>
                      <Text style={styles.historyMetaDot}>·</Text>
                      <Text style={styles.historyMetaText}>
                        {entryDateLabel(item)}
                      </Text>
                    </>
                  ) : null}
                </View>
              </View>
            );
          })
        )}

        {/* Sits under the list rather than inside it, so it stays reachable
              even when the current tab filters this page down to nothing. */}
        {hasMore && !loading ? (
          <Pressable
            onPress={loadMoreHistory}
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
                  {`Load ${HISTORY_PAGE_SIZE} more`}
                </Text>
              </>
            )}
          </Pressable>
        ) : null}
      </View>
    </AppScreen>
  );
}

/* ── styles ── */

const styles = StyleSheet.create({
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
    alignItems: "center",
    justifyContent: "space-between",
    gap: 12,
    zIndex: 1,
  },
  // --- Added: circular icon buttons (back / calendar) framing the
  // centered title, matching the reference layout ---
  circleIconBtn: {
    width: 38,
    height: 38,
    borderRadius: 19,
    alignItems: "center",
    justifyContent: "center",
    backgroundColor: "rgba(255,255,255,0.15)",
    borderWidth: 1,
    borderColor: "rgba(255,255,255,0.25)",
  },
  headerCenterTitle: {
    flex: 1,
    textAlign: "center",
    fontSize: 18,
    fontWeight: "800",
    color: T.white,
    letterSpacing: 0.2,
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
  },
  headerBtnText: {
    fontSize: 12,
    fontWeight: "700",
    color: T.white,
  },
  contentSurface: {
    paddingBottom: 84,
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

  /* ── tabs - Added: single row, evenly spaced across the full width ── */
  tabRow: {
    flexDirection: "row",
    alignItems: "center",
    justifyContent: "space-between",
    marginBottom: 16,
  },
  tabChip: {
    flex: 1,
    alignItems: "center",
    justifyContent: "center",
    paddingHorizontal: 12,
    paddingVertical: 10,
    marginHorizontal: 4,
    borderRadius: 999,
    backgroundColor: T.white,
    borderWidth: 1,
    borderColor: T.slate200,
  },
  tabChipActive: {
    backgroundColor: T.green700,
    borderColor: T.green700,
  },
  tabChipText: {
    fontSize: 12,
    fontWeight: "700",
    color: T.slate600,
  },
  tabChipTextActive: {
    color: T.white,
  },

  /* ── date range - Added: single row, secondary to the status tabs ── */
  dateRow: {
    flexDirection: "row",
    alignItems: "center",
    justifyContent: "space-between",
    marginBottom: 16,
  },
  dateChip: {
    flex: 1,
    alignItems: "center",
    justifyContent: "center",
    paddingHorizontal: 4,
    paddingVertical: 7,
    marginHorizontal: 3,
    borderRadius: 999,
    backgroundColor: T.white,
    borderWidth: 1,
    borderColor: T.slate200,
  },
  dateChipActive: {
    backgroundColor: T.green100,
    borderColor: T.green700,
  },
  dateChipText: {
    fontSize: 10,
    fontWeight: "700",
    color: T.slate600,
  },
  dateChipTextActive: {
    color: T.green700,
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

  /* ── load more ── */
  loadMoreButton: {
    alignSelf: "center",
    flexDirection: "row",
    alignItems: "center",
    justifyContent: "center",
    gap: 6,
    marginTop: 2,
    marginBottom: 6,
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

  /* ── empty state ── */
  emptyCard: {
    borderRadius: 14,
    borderWidth: 1,
    borderColor: T.slate200,
    backgroundColor: T.white,
    paddingHorizontal: 14,
    paddingVertical: 24,
  },
  emptyText: {
    fontSize: 12,
    color: T.slate400,
    lineHeight: 16,
    textAlign: "center",
  },

  /* ── history card ── */
  historyCard: {
    borderRadius: 16,
    borderWidth: 1,
    borderColor: T.slate200,
    backgroundColor: T.white,
    padding: 14,
    marginBottom: 10,
    shadowColor: T.slate900,
    shadowOffset: { width: 0, height: 2 },
    shadowOpacity: 0.05,
    shadowRadius: 6,
    elevation: 1,
  },
  historyTopRow: {
    flexDirection: "row",
    alignItems: "center",
    justifyContent: "space-between",
    marginBottom: 10,
  },
  historyCode: {
    fontSize: 18,
    fontWeight: "800",
    fontFamily: "serif",
    color: T.slate800,
    letterSpacing: 0.3,
  },
  statusPill: {
    borderRadius: 999,
    paddingHorizontal: 10,
    paddingVertical: 4,
  },
  statusPillText: {
    fontSize: 10,
    fontWeight: "800",
    letterSpacing: 0.3,
  },
  historyMetaRow: {
    flexDirection: "row",
    alignItems: "center",
    gap: 6,
    marginTop: 4,
  },
  historyMetaText: {
    fontSize: 12,
    color: T.slate600,
    fontWeight: "600",
  },
  historyMetaDot: {
    fontSize: 12,
    color: T.slate400,
    fontWeight: "700",
  },
});
