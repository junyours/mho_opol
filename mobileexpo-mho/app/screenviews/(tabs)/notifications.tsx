import { Ionicons } from "@expo/vector-icons";
import { useRouter } from "expo-router";
import { useIsFocused } from "expo-router/react-navigation";
import React, { useEffect, useState } from "react";
import {
  ActivityIndicator,
  Image,
  Pressable,
  StyleSheet,
  Text,
  View,
} from "react-native";
import AppScreen, { LOGO_SOURCE } from "@/components/AppScreen";
import { useI18n } from "../../../lib/i18n";
import { translateAutoText } from "../../../lib/i18n/auto-text";
import { subscribeRealtime } from "../../../lib/realtime";
import {
  fetchPatientNotificationsPage,
  formatNotificationTimestamp,
  markAllPatientNotificationsAsRead,
  notificationScreenRoute,
  type PatientNotification,
} from "../../../lib/notifications";

// The list opens with the ten newest rows; "Load more" appends the next ten.
const NOTIFICATION_PAGE_SIZE = 10;

const T = {
  green500: "#06b6d4",
  green600: "#16A34A",
  green700: "#15803D",
  slate50: "#f8fafc",
  slate100: "#f1f5f9",
  slate200: "#e2e8f0",
  slate300: "#cbd5e1",
  slate400: "#94a3b8",
  slate500: "#64748b",
  slate700: "#334155",
  slate800: "#1e293b",
  white: "#ffffff",
  amber700: "#b45309",
  red700: "#b91c1c",
};

function iconForType(
  type: string,
): React.ComponentProps<typeof Ionicons>["name"] {
  const normalized = type.trim().toLowerCase();
  if (normalized === "appointment") return "calendar-clear-outline";
  if (normalized === "payment") return "card-outline";
  return "shield-checkmark-outline";
}

function iconTintForType(type: string): string {
  const normalized = type.trim().toLowerCase();
  if (normalized === "appointment") return T.green700;
  if (normalized === "payment") return T.green700;
  return T.amber700;
}

function NotificationCard({
  item,
  onPress,
}: {
  item: PatientNotification;
  /**
   * Opens the screen the notification belongs to. Undefined for rows with no
   * destination (a plain account update), which leaves the card non-tappable.
   */
  onPress?: () => void;
}) {
  const tint = iconTintForType(item.type);
  const { language } = useI18n();

  return (
    <Pressable
      onPress={onPress}
      disabled={!onPress}
      style={({ pressed }) => [
        styles.notificationCard,
        pressed && onPress && { opacity: 0.85 },
      ]}
    >
      <View
        style={[styles.notificationIconWrap, { backgroundColor: `${tint}14` }]}
      >
        <Ionicons name={iconForType(item.type)} size={18} color={tint} />
      </View>
      <View style={styles.notificationContent}>
        <View style={styles.notificationTopRow}>
          <Text style={styles.notificationTitle}>
            {translateAutoText(item.title, language)}
          </Text>
          {!item.isRead ? <View style={styles.unreadDot} /> : null}
        </View>
        <Text style={styles.notificationBody}>
          {translateAutoText(item.body, language)}
        </Text>
        <Text style={styles.notificationMeta}>
          {formatNotificationTimestamp(item.createdAt)}
        </Text>
      </View>
    </Pressable>
  );
}

export default function NotificationsScreen() {
  const router = useRouter();
  const isFocused = useIsFocused();
  const [notifications, setNotifications] = useState<PatientNotification[]>([]);
  const [total, setTotal] = useState(0);
  const [page, setPage] = useState(1);
  const [hasMore, setHasMore] = useState(false);
  const [loading, setLoading] = useState(true);
  const [loadingMore, setLoadingMore] = useState(false);
  const [error, setError] = useState("");
  const [loadMoreError, setLoadMoreError] = useState("");
  const [markingAll, setMarkingAll] = useState(false);

  useEffect(() => {
    if (!isFocused) return;

    let cancelled = false;

    // `silent` keeps a real-time refresh from flashing the loading state.
    async function loadNotifications(silent = false) {
      const token = (globalThis as any)?.apiToken as string | undefined;
      if (!token) {
        if (!cancelled) {
          setError("Please log in again.");
          setNotifications([]);
          setLoading(false);
        }
        return;
      }

      if (!cancelled && !silent) {
        setLoading(true);
        setError("");
      }

      try {
        const result = await fetchPatientNotificationsPage(
          token,
          1,
          NOTIFICATION_PAGE_SIZE,
        );
        if (cancelled) return;
        setNotifications(result.items);
        setTotal(result.total);
        setPage(1);
        setHasMore(result.hasMore);
        setLoadMoreError("");
      } catch (err) {
        if (!cancelled && !silent) {
          setError(
            err instanceof Error && err.message
              ? err.message
              : "Unable to load notifications.",
          );
          setNotifications([]);
        }
      } finally {
        if (!cancelled && !silent) {
          setLoading(false);
        }
      }
    }

    loadNotifications();

    // The pushed event only carries the user id, so the list is re-read to pick
    // up the new row.
    const userId = (globalThis as any)?.currentUser?.user_id;
    const unsubscribe = userId
      ? subscribeRealtime(
          `private-notifications.${userId}`,
          "notification.new",
          () => {
            void loadNotifications(true);
          },
        )
      : () => {};

    return () => {
      cancelled = true;
      unsubscribe();
    };
  }, [isFocused]);

  async function loadMore() {
    if (loadingMore || !hasMore) return;

    const token = (globalThis as any)?.apiToken as string | undefined;
    if (!token) return;

    const nextPage = page + 1;
    setLoadingMore(true);
    setLoadMoreError("");

    try {
      const result = await fetchPatientNotificationsPage(
        token,
        nextPage,
        NOTIFICATION_PAGE_SIZE,
      );
      // Guard against a row that arrived on a previous page being listed twice.
      setNotifications((current) => {
        const seen = new Set(current.map((item) => item.id));
        return [
          ...current,
          ...result.items.filter((item) => !seen.has(item.id)),
        ];
      });
      setPage(nextPage);
      setTotal(result.total);
      setHasMore(result.hasMore);
    } catch (err) {
      setLoadMoreError(
        err instanceof Error && err.message
          ? err.message
          : "Unable to load more notifications.",
      );
    } finally {
      setLoadingMore(false);
    }
  }

  /**
   * The explicit sweep behind this screen's "Mark all as read". Opening the
   * list no longer marks anything by itself, so the red dots only disappear
   * when the patient asks for it - and only once the server accepted it.
   */
  async function markAllAsRead() {
    if (markingAll) return;

    const token = (globalThis as any)?.apiToken as string | undefined;
    if (!token) return;

    setMarkingAll(true);
    try {
      await markAllPatientNotificationsAsRead(token);
      setNotifications((current) =>
        current.map((item) => ({ ...item, isRead: true })),
      );
    } catch {
      // Server refused: leave the dots so the button can be tapped again.
    } finally {
      setMarkingAll(false);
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
      <View style={styles.headerTitleWrap}>
        <View style={styles.eyebrowRow}>
          <Text style={styles.eyebrowText}>Patient Portal</Text>
        </View>
        <Text style={styles.headerTitle}>Notifications</Text>
        <Text style={styles.headerSubtitle}>
          Appointment, queue, payment, and account updates in one place.
        </Text>
      </View>

      <Pressable style={styles.backBtn} onPress={() => router.back()}>
        <Ionicons name="arrow-back" size={18} color={T.white} />
      </Pressable>
    </View>
  );

  // Only offered while something is actually unread, so the control never
  // reads as a dead button.
  const hasUnread = notifications.some((item) => !item.isRead);

  return (
    // AppScreen owns the safe area, the green header and the scrolling sheet.
    <AppScreen header={headerContent}>
      <View style={styles.contentSurface}>
        <View style={styles.sectionHeader}>
          <View>
            <Text style={styles.sectionTitle}>Notifications Center</Text>
            <Text style={styles.sectionSubtitle}>
              {`Showing ${notifications.length} of ${total} updates.`}
            </Text>
          </View>
          <View style={styles.sectionActions}>
            <View style={styles.sectionBadge}>
              <Text style={styles.sectionBadgeText}>{total}</Text>
            </View>
            {hasUnread ? (
              <Pressable
                onPress={markAllAsRead}
                disabled={markingAll}
                style={({ pressed }) => [
                  styles.markAllBtn,
                  pressed && !markingAll && { opacity: 0.7 },
                  markingAll && { opacity: 0.6 },
                ]}
              >
                {markingAll ? (
                  <ActivityIndicator size="small" color={T.green700} />
                ) : (
                  <Text style={styles.markAllText}>Mark all as read</Text>
                )}
              </Pressable>
            ) : null}
          </View>
        </View>

        {loading ? (
          <View style={styles.stateWrap}>
            <ActivityIndicator size="small" color={T.green700} />
            <Text style={styles.stateText}>Loading notifications...</Text>
          </View>
        ) : error ? (
          <View style={[styles.messageBadge, styles.messageBadgeError]}>
            <Ionicons name="alert-circle" size={14} color={T.red700} />
            <Text style={[styles.messageBadgeText, { color: T.red700 }]}>
              {error}
            </Text>
          </View>
        ) : notifications.length === 0 ? (
          <View style={styles.stateWrap}>
            <Ionicons
              name="notifications-off-outline"
              size={24}
              color={T.slate400}
            />
            <Text style={styles.emptyTitle}>No notifications yet</Text>
            <Text style={styles.emptyText}>
              New appointment, queue, payment, and account updates will appear
              here.
            </Text>
          </View>
        ) : (
          <View style={styles.listWrap}>
            {notifications.map((item) => {
              const target = notificationScreenRoute(item);
              return (
                <NotificationCard
                  key={item.id}
                  item={item}
                  onPress={
                    target ? () => router.push(target as any) : undefined
                  }
                />
              );
            })}

            {loadMoreError ? (
              <View style={[styles.messageBadge, styles.messageBadgeError]}>
                <Ionicons name="alert-circle" size={14} color={T.red700} />
                <Text style={[styles.messageBadgeText, { color: T.red700 }]}>
                  {loadMoreError}
                </Text>
              </View>
            ) : null}

            {hasMore ? (
              <Pressable
                onPress={loadMore}
                disabled={loadingMore}
                style={({ pressed }) => [
                  styles.loadMoreButton,
                  loadingMore && { opacity: 0.6 },
                  pressed && !loadingMore && { opacity: 0.85 },
                ]}
              >
                {loadingMore ? (
                  <ActivityIndicator size="small" color={T.green700} />
                ) : (
                  <>
                    <Text style={styles.loadMoreText}>
                      {`Load ${NOTIFICATION_PAGE_SIZE} more`}
                    </Text>
                    <Ionicons
                      name="chevron-down"
                      size={14}
                      color={T.green700}
                    />
                  </>
                )}
              </Pressable>
            ) : null}
          </View>
        )}
      </View>
    </AppScreen>
  );
}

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
    alignItems: "flex-start",
    justifyContent: "space-between",
    gap: 14,
    zIndex: 1,
  },
  headerTitleWrap: {
    flex: 1,
    paddingRight: 8,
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
    fontSize: 30,
    fontWeight: "800",
    fontFamily: "serif",
    color: T.white,
    letterSpacing: 0.2,
    lineHeight: 34,
  },
  headerSubtitle: {
    fontSize: 12,
    lineHeight: 18,
    color: "rgba(255,255,255,0.78)",
    marginTop: 6,
  },
  backBtn: {
    width: 40,
    height: 40,
    borderRadius: 20,
    backgroundColor: "rgba(255,255,255,0.15)",
    borderWidth: 1,
    borderColor: "rgba(255,255,255,0.25)",
    alignItems: "center",
    justifyContent: "center",
  },
  contentSurface: {
    paddingBottom: 24,
  },
  sectionHeader: {
    flexDirection: "row",
    alignItems: "center",
    justifyContent: "space-between",
    gap: 10,
    marginBottom: 16,
  },
  sectionTitle: {
    fontSize: 18,
    fontWeight: "700",
    color: T.slate800,
  },
  sectionSubtitle: {
    fontSize: 12,
    color: T.slate500,
    marginTop: 4,
  },
  sectionBadge: {
    minWidth: 34,
    height: 34,
    borderRadius: 17,
    paddingHorizontal: 10,
    backgroundColor: "rgba(22,163,74,0.12)",
    alignItems: "center",
    justifyContent: "center",
  },
  sectionActions: {
    alignItems: "flex-end",
    gap: 6,
  },
  markAllBtn: {
    paddingVertical: 2,
  },
  markAllText: {
    fontSize: 12,
    fontWeight: "800",
    color: T.green700,
  },
  sectionBadgeText: {
    fontSize: 12,
    fontWeight: "800",
    color: T.green700,
  },
  listWrap: {
    gap: 10,
  },
  notificationCard: {
    backgroundColor: T.white,
    borderRadius: 18,
    borderWidth: 1,
    borderColor: T.slate200,
    padding: 14,
    flexDirection: "row",
    alignItems: "flex-start",
    gap: 12,
    shadowColor: "#0f172a",
    shadowOffset: { width: 0, height: 2 },
    shadowOpacity: 0.05,
    shadowRadius: 8,
    elevation: 2,
  },
  notificationIconWrap: {
    width: 40,
    height: 40,
    borderRadius: 12,
    alignItems: "center",
    justifyContent: "center",
    flexShrink: 0,
  },
  notificationContent: {
    flex: 1,
  },
  notificationTopRow: {
    flexDirection: "row",
    alignItems: "center",
    justifyContent: "space-between",
    gap: 8,
    marginBottom: 4,
  },
  notificationTitle: {
    flex: 1,
    fontSize: 13,
    fontWeight: "700",
    color: T.slate800,
  },
  unreadDot: {
    width: 8,
    height: 8,
    borderRadius: 4,
    // Red, so an unread row reads the same as the red count badge on the
    // dashboard's notification button.
    backgroundColor: "#ef4444",
    flexShrink: 0,
    marginTop: 3,
  },
  notificationBody: {
    fontSize: 12,
    lineHeight: 18,
    color: T.slate700,
  },
  notificationMeta: {
    fontSize: 11,
    color: T.slate500,
    marginTop: 8,
  },
  stateWrap: {
    backgroundColor: T.white,
    borderRadius: 18,
    borderWidth: 1,
    borderColor: T.slate200,
    paddingHorizontal: 22,
    paddingVertical: 30,
    alignItems: "center",
    justifyContent: "center",
  },
  stateText: {
    fontSize: 12,
    color: T.slate500,
    marginTop: 10,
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
  emptyTitle: {
    fontSize: 14,
    fontWeight: "700",
    color: T.slate700,
    marginTop: 10,
    marginBottom: 4,
  },
  emptyText: {
    fontSize: 12,
    lineHeight: 18,
    color: T.slate500,
    textAlign: "center",
  },
  // Appends the next page of history to the list already on screen.
  loadMoreButton: {
    marginTop: 2,
    borderRadius: 999,
    borderWidth: 1,
    borderColor: T.slate200,
    backgroundColor: T.slate50,
    paddingVertical: 11,
    flexDirection: "row",
    alignItems: "center",
    justifyContent: "center",
    gap: 6,
  },
  loadMoreText: {
    fontSize: 12,
    fontWeight: "700",
    color: T.green700,
  },
});
