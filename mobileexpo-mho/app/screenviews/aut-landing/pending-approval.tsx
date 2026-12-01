import React, { useEffect, useMemo, useState } from "react";
import {
  ActivityIndicator,
  Pressable,
  ScrollView,
  StatusBar,
  StyleSheet,
  Text,
  View,
} from "react-native";
import { SafeAreaView } from "react-native-safe-area-context";
import { Ionicons } from "@expo/vector-icons";
import { useRouter } from "expo-router";
import {
  clearPersistedAuthSession,
  persistCurrentUser,
} from "@/lib/auth-storage";
import { API_BASE_URL } from "@/lib/api";
import { useI18n } from "@/lib/i18n";

const T = {
  green600: "#16A34A",
  green700: "#15803D",
  slate50: "#f8fafc",
  slate100: "#f1f5f9",
  slate200: "#e2e8f0",
  slate400: "#94a3b8",
  slate500: "#64748b",
  slate700: "#334155",
  slate800: "#1e293b",
  slate900: "#0f172a",
  white: "#ffffff",
  red100: "rgba(239,68,68,0.12)",
  red700: "#b91c1c",
};

export default function PendingApprovalScreen() {
  const router = useRouter();
  const { t } = useI18n();
  const [checking, setChecking] = useState(false);
  const [loggingOut, setLoggingOut] = useState(false);
  const [error, setError] = useState("");

  const token = (globalThis as any)?.apiToken as string | undefined;

  const canCheck = useMemo(
    () => Boolean(token) && !checking,
    [token, checking],
  );

  async function handleLogout() {
    if (loggingOut) {
      return;
    }

    setLoggingOut(true);
    try {
      const currentToken = (globalThis as any)?.apiToken as string | undefined;
      if (currentToken) {
        await fetch(`${API_BASE_URL}/logout`, {
          method: "POST",
          headers: {
            Accept: "application/json",
            Authorization: `Bearer ${currentToken}`,
          },
        }).catch(() => null);
      }
    } finally {
      await clearPersistedAuthSession();
      router.replace("/screenviews/aut-landing/login-screen" as any);
    }
  }

  async function checkStatus() {
    if (!token) {
      router.replace("/screenviews/aut-landing/login-screen" as any);
      return;
    }

    setError("");
    setChecking(true);
    try {
      const response = await fetch(`${API_BASE_URL}/user`, {
        headers: {
          Accept: "application/json",
          Authorization: `Bearer ${token}`,
        },
      });
      const data = await response.json().catch(() => ({}));
      if (!response.ok) {
        const message =
          typeof data?.message === "string" && data.message.length > 0
            ? data.message
            : t("pending.err.unableCheck");
        setError(message);
        return;
      }

      const nextUser = { ...(globalThis as any)?.currentUser, ...data };
      await persistCurrentUser(nextUser);

      if (!(data as any)?.is_first_login) {
        router.replace("/screenviews/(tabs)" as any);
        return;
      }

      if (!(data as any)?.has_pending_verification) {
        router.replace("/screenviews/verify" as any);
      }
    } catch {
      setError(t("common.networkError"));
    } finally {
      setChecking(false);
    }
  }

  useEffect(() => {
    void checkStatus();
    const id = setInterval(() => {
      void checkStatus();
    }, 7000);
    return () => clearInterval(id);
  }, []);

  return (
    <SafeAreaView style={styles.safe}>
      <StatusBar barStyle="light-content" />
      <ScrollView
        contentContainerStyle={styles.content}
        showsVerticalScrollIndicator={false}
      >
        <View style={styles.hero}>
          <View style={styles.iconCircle}>
            <Ionicons name="hourglass-outline" size={26} color={T.green700} />
          </View>
          <Text style={styles.title}>{t("pending.title")}</Text>
          <Text style={styles.subtitle}>{t("pending.subtitle")}</Text>
        </View>

        {error ? (
          <View
            style={[
              styles.messageBadge,
              styles.messageBadgeError,
              { marginTop: 12 },
            ]}
          >
            <Ionicons name="alert-circle" size={14} color={T.red700} />
            <Text style={[styles.messageBadgeText, { color: T.red700 }]}>
              {error}
            </Text>
          </View>
        ) : null}

        <View style={styles.card}>
          <Text style={styles.cardTitle}>{t("pending.statusLabel")}</Text>
          <View style={styles.statusRow}>
            {checking ? (
              <ActivityIndicator size="small" color={T.green700} />
            ) : (
              <Ionicons name="time-outline" size={18} color={T.slate500} />
            )}
            <Text style={styles.statusText}>
              {checking ? t("pending.checking") : t("pending.pendingLabel")}
            </Text>
          </View>

          <Pressable
            onPress={checkStatus}
            disabled={!canCheck}
            style={({ pressed }) => [
              styles.primaryButton,
              !canCheck && { opacity: 0.6 },
              pressed && canCheck && { opacity: 0.85 },
            ]}
          >
            <Text style={styles.primaryButtonText}>
              {checking ? t("pending.checking") : t("pending.refresh")}
            </Text>
            <Ionicons name="refresh" size={18} color={T.white} />
          </Pressable>

          <Pressable
            onPress={handleLogout}
            disabled={loggingOut}
            style={({ pressed }) => [
              styles.secondaryButton,
              loggingOut && { opacity: 0.7 },
              pressed && !loggingOut && { opacity: 0.85 },
            ]}
          >
            {loggingOut ? (
              <ActivityIndicator size="small" color={T.slate800} />
            ) : null}
            <Text style={styles.secondaryButtonText}>
              {loggingOut ? t("common.loggingOut") : t("common.logout")}
            </Text>
          </Pressable>
        </View>
      </ScrollView>
    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  safe: { flex: 1, backgroundColor: T.green700 },
  content: { flexGrow: 1, padding: 16, backgroundColor: T.slate50 },
  hero: {
    backgroundColor: T.white,
    borderWidth: 1,
    borderColor: T.slate200,
    borderRadius: 18,
    padding: 16,
    alignItems: "center",
    gap: 10,
  },
  iconCircle: {
    width: 54,
    height: 54,
    borderRadius: 27,
    alignItems: "center",
    justifyContent: "center",
    backgroundColor: "rgba(8,145,178,0.10)",
    borderWidth: 1,
    borderColor: "rgba(8,145,178,0.25)",
  },
  title: { fontSize: 18, fontWeight: "800", color: T.slate900 },
  subtitle: {
    fontSize: 12,
    color: T.slate700,
    textAlign: "center",
    lineHeight: 18,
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
  card: {
    marginTop: 12,
    backgroundColor: T.white,
    borderWidth: 1,
    borderColor: T.slate200,
    borderRadius: 18,
    padding: 16,
    gap: 12,
  },
  cardTitle: { fontSize: 14, fontWeight: "800", color: T.slate900 },
  statusRow: { flexDirection: "row", alignItems: "center", gap: 10 },
  statusText: { fontSize: 12, color: T.slate700, fontWeight: "700" },
  primaryButton: {
    backgroundColor: T.green700,
    borderRadius: 14,
    paddingVertical: 12,
    paddingHorizontal: 14,
    alignItems: "center",
    justifyContent: "center",
    flexDirection: "row",
    gap: 10,
  },
  primaryButtonText: { color: T.white, fontSize: 13, fontWeight: "800" },
  secondaryButton: {
    borderRadius: 14,
    paddingVertical: 12,
    paddingHorizontal: 14,
    alignItems: "center",
    justifyContent: "center",
    flexDirection: "row",
    gap: 10,
    backgroundColor: "rgba(100,116,139,0.10)",
    borderWidth: 1,
    borderColor: "rgba(100,116,139,0.25)",
  },
  secondaryButtonText: { color: T.slate800, fontSize: 13, fontWeight: "800" },
});
