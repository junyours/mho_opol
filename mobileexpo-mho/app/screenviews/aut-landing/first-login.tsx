import React, { useEffect, useRef, useState } from "react";
import {
  View,
  Text,
  TextInput,
  StyleSheet,
  Pressable,
  Animated,
  StatusBar,
  Dimensions,
  Image,
  KeyboardAvoidingView,
  Platform,
  ScrollView,
} from "react-native";
import { SafeAreaView } from "react-native-safe-area-context";

import { Ionicons } from "@expo/vector-icons";
import { LinearGradient } from "expo-linear-gradient";
import { useRouter } from "expo-router";
import {
  clearPersistedAuthSession,
  persistCurrentUser,
} from "@/lib/auth-storage";
import { API_BASE_URL } from "@/lib/api";
import { useI18n, type TranslationKey } from "@/lib/i18n";

const { height } = Dimensions.get("window");

// Same rule the backend enforces on password create/update/change.
const PASSWORD_CHECKS: {
  key: string;
  labelKey: TranslationKey;
  test: (v: string) => boolean;
}[] = [
  {
    key: "length",
    labelKey: "firstlogin.ruleLength",
    test: (v) => v.length >= 8,
  },
  {
    key: "upper",
    labelKey: "firstlogin.ruleUpper",
    test: (v) => /[A-Z]/.test(v),
  },
  {
    key: "lower",
    labelKey: "firstlogin.ruleLower",
    test: (v) => /[a-z]/.test(v),
  },
  {
    key: "number",
    labelKey: "firstlogin.ruleNumber",
    test: (v) => /[0-9]/.test(v),
  },
  {
    key: "symbol",
    labelKey: "firstlogin.ruleSymbol",
    test: (v) => /[^A-Za-z0-9]/.test(v),
  },
];

export default function FirstLoginScreen() {
  const router = useRouter();
  const { t } = useI18n();

  const fadeAnim = useRef(new Animated.Value(0)).current;
  const slideAnim = useRef(new Animated.Value(30)).current;

  const [password, setPassword] = useState("");
  const [confirmPassword, setConfirmPassword] = useState("");
  const [showPassword, setShowPassword] = useState(false);
  const [showConfirmPassword, setShowConfirmPassword] = useState(false);
  const [submitting, setSubmitting] = useState(false);
  const [loggingOut, setLoggingOut] = useState(false);
  const [error, setError] = useState("");

  const passwordChecks = PASSWORD_CHECKS.map((check) => ({
    key: check.key,
    met: check.test(password),
    label: t(check.labelKey),
  }));

  useEffect(() => {
    Animated.parallel([
      Animated.timing(fadeAnim, {
        toValue: 1,
        duration: 700,
        useNativeDriver: true,
      }),
      Animated.timing(slideAnim, {
        toValue: 0,
        duration: 700,
        useNativeDriver: true,
      }),
    ]).start();

    const user = (globalThis as any)?.currentUser as any | undefined;
    const role = String(user?.role ?? "")
      .toLowerCase()
      .trim();
    if (role && role !== "patient") {
      router.replace("/screenviews/aut-landing/staff-account-only");
    }
  }, []);

  async function handleSetPassword() {
    if (!password || !confirmPassword) {
      setError(t("common.pleaseFillAll"));
      return;
    }

    if (!PASSWORD_CHECKS.every((check) => check.test(password))) {
      setError(t("firstlogin.err.passwordPolicy"));
      return;
    }

    if (password !== confirmPassword) {
      setError(t("common.passwordsDoNotMatch"));
      return;
    }

    const token = (globalThis as any)?.apiToken as string | undefined;
    const currentUser = (globalThis as any)?.currentUser as any | undefined;

    if (!token || !currentUser?.user_id) {
      router.replace("/screenviews/aut-landing/login-screen");
      return;
    }

    setError("");
    setSubmitting(true);

    try {
      const response = await fetch(
        `${API_BASE_URL}/users/${currentUser.user_id}`,
        {
          method: "PATCH",
          headers: {
            "Content-Type": "application/json",
            Accept: "application/json",
            Authorization: `Bearer ${token}`,
          },
          body: JSON.stringify({
            password,
            must_change_credentials: false,
          }),
        },
      );

      let data: any = {};
      try {
        data = await response.json();
      } catch {
        data = {};
      }

      if (!response.ok) {
        const message =
          typeof data.message === "string" && data.message.length > 0
            ? data.message
            : t("firstlogin.err.unableUpdate");
        setError(message);
        return;
      }

      await persistCurrentUser(data);
      if ((data as any)?.is_first_login) {
        router.replace("/screenviews/aut-landing/fillup-info" as any);
        return;
      }
      router.replace("/screenviews/(tabs)" as any);
    } catch {
      setError(t("common.networkError"));
    } finally {
      setSubmitting(false);
    }
  }

  async function handleLogout() {
    if (loggingOut) return;
    setLoggingOut(true);

    const token = (globalThis as any)?.apiToken as string | undefined;
    try {
      if (token) {
        await fetch(`${API_BASE_URL}/logout`, {
          method: "POST",
          headers: {
            Accept: "application/json",
            Authorization: `Bearer ${token}`,
          },
        }).catch(() => undefined);
      }
    } finally {
      await clearPersistedAuthSession();
      router.replace("/screenviews/aut-landing/login-screen" as any);
      setLoggingOut(false);
    }
  }

  return (
    <SafeAreaView style={styles.safe}>
      <StatusBar barStyle="light-content" />

      <LinearGradient
        colors={["#16A34A", "#15803D", "#166534"]}
        style={StyleSheet.absoluteFill}
      />

      <View style={styles.circleTopRight} />
      <View style={styles.circleBottomLeft} />
      <View style={styles.circleMidLeft} />

      {/* Keyboard + scroll wrapper. This form used to sit in a fixed, centred
          container, so opening the keyboard buried the Save button under it
          with no way to scroll down, and the bottom of the screen was the
          first thing lost on phones whose navigation bar is taller.
          SafeAreaView already applies the status-bar and navigation-bar
          insets, so the paddings below are only the design's own spacing. */}
      <KeyboardAvoidingView
        style={{ flex: 1 }}
        behavior={Platform.OS === "ios" ? "padding" : "height"}
      >
        <ScrollView
          style={{ flex: 1 }}
          contentContainerStyle={[
            styles.container,
            { paddingTop: 40, paddingBottom: 30 },
          ]}
          showsVerticalScrollIndicator={false}
          keyboardShouldPersistTaps="handled"
        >
          <Animated.View
            style={{
              opacity: fadeAnim,
              transform: [{ translateY: slideAnim }],
              alignItems: "center",
            }}
          >
            <Text style={styles.tagline}>{t("firstlogin.tagline")}</Text>
            <Text style={styles.title}>{t("firstlogin.title")}</Text>
            <View style={styles.divider} />
            <Text style={styles.subtitle}>{t("firstlogin.subtitle")}</Text>
          </Animated.View>

          <Animated.View style={[styles.form, { opacity: fadeAnim }]}>
            <Text style={styles.label}>{t("common.newPassword")}</Text>
            <View style={styles.inputWrap}>
              <Ionicons
                name="lock-closed-outline"
                size={18}
                color="#94a3b8"
                style={styles.leftIcon}
              />
              <TextInput
                placeholder={t("firstlogin.newPasswordPlaceholder")}
                placeholderTextColor="#94a3b8"
                secureTextEntry={!showPassword}
                value={password}
                onChangeText={setPassword}
                style={styles.inputFieldWithIcon}
              />
              <Pressable
                onPress={() => setShowPassword((value) => !value)}
                style={styles.inputToggle}
                hitSlop={8}
              >
                <Ionicons
                  name={showPassword ? "eye-off-outline" : "eye-outline"}
                  size={20}
                  color="#94a3b8"
                />
              </Pressable>
            </View>

            <Text style={styles.label}>{t("common.confirmNewPassword")}</Text>
            <View style={styles.inputWrap}>
              <Ionicons
                name="lock-closed-outline"
                size={18}
                color="#94a3b8"
                style={styles.leftIcon}
              />
              <TextInput
                placeholder={t("firstlogin.confirmPlaceholder")}
                placeholderTextColor="#94a3b8"
                secureTextEntry={!showConfirmPassword}
                value={confirmPassword}
                onChangeText={setConfirmPassword}
                style={styles.inputFieldWithIcon}
              />
              <Pressable
                onPress={() => setShowConfirmPassword((value) => !value)}
                style={styles.inputToggle}
                hitSlop={8}
              >
                <Ionicons
                  name={showConfirmPassword ? "eye-off-outline" : "eye-outline"}
                  size={20}
                  color="#94a3b8"
                />
              </Pressable>
            </View>

            {/* Listed under the confirm field, not the first one, so the two
              boxes stay together and the rules read as one block. */}
            <View style={styles.checklist}>
              <Text style={styles.checklistTitle}>
                {t("firstlogin.checklistTitle")}
              </Text>
              {passwordChecks.map((check) => (
                <View key={check.key} style={styles.checklistRow}>
                  <Text
                    style={[
                      styles.checklistMark,
                      check.met
                        ? styles.checklistMarkMet
                        : styles.checklistMarkUnmet,
                    ]}
                  >
                    {check.met ? "\u2713" : "\u2717"}
                  </Text>
                  <Text
                    style={[
                      styles.checklistText,
                      check.met && styles.checklistTextMet,
                    ]}
                  >
                    {check.label}
                  </Text>
                </View>
              ))}
            </View>

            {error ? (
              <View style={[styles.messageBadge, styles.messageBadgeError]}>
                <Ionicons name="alert-circle" size={14} color="#b91c1c" />
                <Text style={[styles.messageBadgeText, { color: "#b91c1c" }]}>
                  {error}
                </Text>
              </View>
            ) : null}
          </Animated.View>

          <View style={styles.buttons}>
            <Pressable
              onPress={handleSetPassword}
              disabled={submitting}
              style={({ pressed }) => [
                styles.primaryButton,
                pressed && { opacity: 0.85 },
              ]}
            >
              <LinearGradient
                colors={["rgba(255,255,255,0.24)", "rgba(255,255,255,0.10)"]}
                style={styles.primaryButtonGradient}
              >
                <Text style={styles.primaryButtonText}>
                  {submitting ? t("common.saving") : t("common.savePassword")}
                </Text>
              </LinearGradient>
            </Pressable>

            <Pressable onPress={handleLogout} disabled={loggingOut} hitSlop={8}>
              <Text style={styles.signOutText}>
                {loggingOut ? t("common.signingOut") : t("common.signOut")}
              </Text>
            </Pressable>

            <Text style={styles.footerNote}>{t("firstlogin.footerNote")}</Text>
          </View>
        </ScrollView>
      </KeyboardAvoidingView>
    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  safe: { flex: 1, backgroundColor: "#ffffff" },
  container: {
    flexGrow: 1,
    width: "100%",
    maxWidth: 480,
    alignSelf: "center",
    paddingHorizontal: 28,
    alignItems: "center",
    justifyContent: "center", // This centers content vertically
  },
  circleTopRight: {
    position: "absolute",
    top: -80,
    right: -80,
    width: 280,
    height: 280,
    borderRadius: 140,
    backgroundColor: "rgba(255,255,255,0.08)",
  },
  circleBottomLeft: {
    position: "absolute",
    bottom: -60,
    left: -60,
    width: 200,
    height: 200,
    borderRadius: 100,
    backgroundColor: "rgba(255,255,255,0.07)",
  },
  circleMidLeft: {
    position: "absolute",
    top: height * 0.4,
    left: -100,
    width: 220,
    height: 220,
    borderRadius: 110,
    backgroundColor: "rgba(255,255,255,0.05)",
  },
  tagline: {
    color: "rgba(255,255,255,0.75)",
    fontSize: 10,
    letterSpacing: 2,
  },
  title: {
    color: "#ffffff",
    fontSize: 26,
    fontWeight: "700",
    textAlign: "center",
    marginTop: 8,
  },
  divider: {
    width: 40,
    height: 2,
    backgroundColor: "rgba(255,255,255,0.4)",
    marginVertical: 12,
  },
  subtitle: {
    color: "rgba(255,255,255,0.75)",
    fontSize: 13,
    fontStyle: "italic",
    textAlign: "center",
  },
  form: {
    width: "100%",
    gap: 8,
    marginTop: 20,
  },
  label: {
    color: "#ffffff",
    fontSize: 13,
    fontWeight: "600",
    marginBottom: 2,
    marginTop: 8,
  },
  inputWrap: {
    position: "relative",
    justifyContent: "center",
  },
  leftIcon: {
    position: "absolute",
    left: 14,
    zIndex: 1,
  },
  inputFieldWithIcon: {
    borderRadius: 14,
    padding: 14,
    paddingLeft: 42,
    paddingRight: 40,
    color: "#1e293b",
    backgroundColor: "#ffffff",
    borderWidth: 1,
    borderColor: "#cbd5e1",
  },
  inputToggle: {
    position: "absolute",
    right: 14,
    height: "100%",
    justifyContent: "center",
    alignItems: "center",
  },
  checklist: {
    width: "100%",
    marginTop: -4,
    gap: 2,
  },
  checklistTitle: {
    color: "rgba(255,255,255,0.9)",
    fontSize: 11,
    fontWeight: "600",
    marginBottom: 2,
  },
  checklistRow: {
    flexDirection: "row",
    alignItems: "center",
    gap: 6,
  },
  checklistMark: {
    width: 12,
    textAlign: "center",
    fontSize: 11,
    fontWeight: "700",
  },
  checklistMarkMet: {
    color: "#86efac",
  },
  checklistMarkUnmet: {
    color: "rgba(255,255,255,0.7)",
  },
  checklistText: {
    color: "rgba(255,255,255,0.8)",
    fontSize: 11,
  },
  checklistTextMet: {
    color: "#86efac",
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
  buttons: {
    width: "100%",
    marginTop: 24,
    gap: 12,
  },
  primaryButton: {
    borderRadius: 999,
    overflow: "hidden",
    borderWidth: 1.5,
    borderColor: "rgba(255,255,255,0.4)",
  },
  primaryButtonGradient: {
    padding: 16,
    alignItems: "center",
  },
  primaryButtonText: {
    fontSize: 15,
    fontWeight: "700",
    color: "#fff",
    letterSpacing: 0.5,
  },
  signOutText: {
    color: "#ffffff",
    textAlign: "center",
    fontSize: 13,
    fontWeight: "600",
    marginTop: 10,
  },
  footerNote: {
    fontSize: 11,
    color: "rgba(255,255,255,0.8)",
    textAlign: "center",
    lineHeight: 16,
  },
});
