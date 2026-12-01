import { persistAuthSession } from "@/lib/auth-storage";
import { Ionicons } from "@expo/vector-icons";
import { LinearGradient } from "expo-linear-gradient";
import { useRouter } from "expo-router";
import React, { useEffect, useRef, useState } from "react";
import {
  Animated,
  Dimensions,
  Image,
  KeyboardAvoidingView,
  Platform,
  Pressable,
  ScrollView,
  StatusBar,
  StyleSheet,
  Text,
  TextInput,
  View,
} from "react-native";
import { SafeAreaView } from "react-native-safe-area-context";
import { API_BASE_URL } from "@/lib/api";
import { languageFromAccount, useI18n, type TranslationKey } from "@/lib/i18n";
import { saveAccountLanguage } from "@/lib/language-pref";

const { height } = Dimensions.get("window");

// Same rule the backend enforces on password create/update/change, and the
// same checklist shown on the first-login screen.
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

export default function CreateAccountScreen() {
  const router = useRouter();
  const { t, language, setLanguage } = useI18n();

  const [email, setEmail] = useState("");
  const [password, setPassword] = useState("");
  const [confirmPassword, setConfirmPassword] = useState("");
  const [showPassword, setShowPassword] = useState(false);
  const [showConfirmPassword, setShowConfirmPassword] = useState(false);
  const [submitting, setSubmitting] = useState(false);
  const [error, setError] = useState("");
  const [success, setSuccess] = useState("");

  const fadeAnim = useRef(new Animated.Value(0)).current;
  const slideAnim = useRef(new Animated.Value(30)).current;
  const pulseAnim = useRef(new Animated.Value(1)).current;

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

    Animated.loop(
      Animated.sequence([
        Animated.timing(pulseAnim, {
          toValue: 1.06,
          duration: 1600,
          useNativeDriver: true,
        }),
        Animated.timing(pulseAnim, {
          toValue: 1,
          duration: 1600,
          useNativeDriver: true,
        }),
      ]),
    ).start();
  }, []);

  async function resolvePatientRoute(token: string, user: any) {
    if (user?.must_change_credentials) {
      router.replace("/screenviews/aut-landing/first-login" as any);
      return;
    }

    if (user?.is_first_login) {
      let hasPendingVerification = false;
      try {
        const verificationResponse = await fetch(
          `${API_BASE_URL}/patient-verifications?status=pending&per_page=1`,
          {
            headers: {
              Accept: "application/json",
              Authorization: `Bearer ${token}`,
            },
          },
        );
        const verificationData = await verificationResponse
          .json()
          .catch(() => ({}));
        const verificationItems = Array.isArray((verificationData as any)?.data)
          ? (verificationData as any).data
          : Array.isArray(verificationData)
            ? verificationData
            : [];
        hasPendingVerification =
          verificationResponse.ok && verificationItems.length > 0;
      } catch {
        hasPendingVerification = false;
      }

      await persistAuthSession(token, {
        ...user,
        has_pending_verification: hasPendingVerification,
      });
      router.replace(
        hasPendingVerification
          ? "/screenviews/aut-landing/pending-approval"
          : "/screenviews/aut-landing/fillup-info",
      );
      return;
    }

    await persistAuthSession(token, {
      ...user,
      has_pending_verification: false,
    });
    router.replace("/screenviews/(tabs)" as any);
  }

  async function handleRegister() {
    const normalizedEmail = String(email || "")
      .trim()
      .toLowerCase();
    const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

    if (!normalizedEmail || !password || !confirmPassword) {
      setError(t("common.pleaseFillAll"));
      return;
    }

    if (!emailPattern.test(normalizedEmail)) {
      setError(t("create.err.invalidEmail"));
      return;
    }

    if (password.length < 8) {
      setError(t("common.passwordMin"));
      return;
    }

    if (!PASSWORD_CHECKS.every((check) => check.test(password))) {
      setError(t("create.err.passwordStrong"));
      return;
    }

    if (password !== confirmPassword) {
      setError(t("common.passwordsDoNotMatch"));
      return;
    }

    setSubmitting(true);
    setError("");
    setSuccess("");

    try {
      const registerResponse = await fetch(`${API_BASE_URL}/register`, {
        method: "POST",
        headers: {
          "Content-Type": "application/json",
          Accept: "application/json",
        },
        body: JSON.stringify({
          email: normalizedEmail,
          password,
          password_confirmation: confirmPassword,
        }),
      });

      let registerData: any = {};
      try {
        registerData = await registerResponse.json();
      } catch {
        registerData = {};
      }

      if (!registerResponse.ok) {
        setError(registerData?.message || t("create.err.unableCreate"));
        return;
      }

      const loginResponse = await fetch(`${API_BASE_URL}/login`, {
        method: "POST",
        headers: {
          "Content-Type": "application/json",
          Accept: "application/json",
        },
        body: JSON.stringify({
          email: normalizedEmail,
          password,
          device_name: "mobiledoc",
        }),
      });

      let loginData: any = {};
      try {
        loginData = await loginResponse.json();
      } catch {
        loginData = {};
      }

      if (!loginResponse.ok) {
        setError(loginData?.message || t("create.err.autoLoginFailed"));
        return;
      }

      await persistAuthSession(
        String(loginData?.token ?? ""),
        loginData?.user ?? null,
      );

      // A brand-new account has no language yet, so it inherits the one used
      // during sign-up and stores it; a returning one overrides the device.
      const accountLanguage = languageFromAccount(loginData?.user);
      if (accountLanguage) {
        setLanguage(accountLanguage);
      } else if (loginData?.user) {
        void saveAccountLanguage(language);
      }

      const role = String(loginData?.user?.role ?? "")
        .toLowerCase()
        .trim();
      if (role && role !== "patient") {
        router.replace("/screenviews/aut-landing/staff-account-only");
        return;
      }

      setSuccess(t("create.notice.created"));
      await new Promise((resolve) => setTimeout(resolve, 900));

      await resolvePatientRoute(
        String(loginData?.token ?? ""),
        loginData?.user ?? null,
      );
    } catch {
      setError(t("common.networkError"));
    } finally {
      setSubmitting(false);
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

      {/* Keyboard + scroll wrapper. The sign-up form is long enough to run
          past the bottom of shorter phones, and opening the keyboard buried
          the fields being typed in and the SIGN UP button under it with no way
          to scroll down. SafeAreaView already applies the status-bar and
          navigation-bar insets, so the paddings below are only the design's
          own spacing. */}
      <KeyboardAvoidingView
        style={{ flex: 1 }}
        behavior={Platform.OS === "ios" ? "padding" : "height"}
      >
        <ScrollView
          style={{ flex: 1 }}
          contentContainerStyle={[
            styles.container,
            { paddingTop: 68, paddingBottom: 24 },
          ]}
          showsVerticalScrollIndicator={false}
          keyboardShouldPersistTaps="handled"
        >
          {/* LOGO - no white ring, transparent background */}
          <Animated.View
            style={[styles.logoWrapper, { transform: [{ scale: pulseAnim }] }]}
          >
            <Image
              source={require("../../../assets/images/docfiles/MHOLogoV2.png")}
              style={styles.logoImage}
              resizeMode="contain"
            />
          </Animated.View>

          {/* HEADER */}
          <Animated.View
            style={{
              opacity: fadeAnim,
              transform: [{ translateY: slideAnim }],
              alignItems: "center",
            }}
          >
            <Text style={styles.title}>OPOL PRIMARY{"\n"}CARE FACILITY</Text>
            <View style={styles.dividerRow}>
              <View style={styles.dividerLine} />
              <View style={styles.dividerDot} />
              <View style={styles.dividerLine} />
            </View>
            <Text style={styles.subtitle}>OPOL, MISAMIS ORIENTAL</Text>
          </Animated.View>

          {/* FORM */}
          <Animated.View style={[styles.form, { opacity: fadeAnim }]}>
            <Text style={styles.label}>{t("common.email")}</Text>
            <View style={styles.inputWrap}>
              <Ionicons
                name="mail-outline"
                size={18}
                color="#64748b"
                style={styles.inputIcon}
              />
              <TextInput
                placeholder="you@patient.com"
                placeholderTextColor="#94a3b8"
                value={email}
                onChangeText={setEmail}
                autoCapitalize="none"
                keyboardType="email-address"
                style={styles.inputField}
              />
            </View>

            <Text style={styles.label}>{t("common.password")}</Text>
            <View style={styles.inputWrap}>
              <Ionicons
                name="lock-closed-outline"
                size={18}
                color="#64748b"
                style={styles.inputIcon}
              />
              <TextInput
                placeholder="••••••••"
                placeholderTextColor="#94a3b8"
                secureTextEntry={!showPassword}
                value={password}
                onChangeText={setPassword}
                style={styles.inputField}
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

            <Text style={styles.label}>{t("common.confirmPassword")}</Text>
            <View style={styles.inputWrap}>
              <Ionicons
                name="lock-closed-outline"
                size={18}
                color="#64748b"
                style={styles.inputIcon}
              />
              <TextInput
                placeholder="••••••••"
                placeholderTextColor="#94a3b8"
                secureTextEntry={!showConfirmPassword}
                value={confirmPassword}
                onChangeText={setConfirmPassword}
                style={styles.inputField}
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

            {/* Listed under the confirm field so the two boxes stay together and
              the rules read as one block. */}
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
                      check.met
                        ? styles.checklistTextMet
                        : styles.checklistTextUnmet,
                    ]}
                  >
                    {check.label}
                  </Text>
                </View>
              ))}
            </View>

            {error ? (
              <View
                style={[
                  styles.messageBadge,
                  styles.messageBadgeError,
                  { marginTop: 6 },
                ]}
              >
                <Ionicons name="alert-circle" size={14} color="#ffffff" />
                <Text style={[styles.messageBadgeText, { color: "#ffffff" }]}>
                  {error}
                </Text>
              </View>
            ) : null}
            {success ? (
              <View
                style={[
                  styles.messageBadge,
                  styles.messageBadgeSuccess,
                  { marginTop: 6 },
                ]}
              >
                <Ionicons name="checkmark-circle" size={14} color="#ffffff" />
                <Text style={[styles.messageBadgeText, { color: "#ffffff" }]}>
                  {success}
                </Text>
              </View>
            ) : null}
          </Animated.View>

          {/* BUTTONS */}
          <View style={styles.buttons}>
            <Pressable
              onPress={handleRegister}
              disabled={submitting}
              style={({ pressed }) => [
                styles.btn,
                pressed && { opacity: 0.85 },
              ]}
            >
              <LinearGradient
                colors={["rgba(255,255,255,0.24)", "rgba(255,255,255,0.10)"]}
                style={styles.btnGradient}
              >
                <Text style={styles.btnText}>
                  {submitting ? "Creating..." : "SIGN UP"}
                </Text>
              </LinearGradient>
            </Pressable>

            <Pressable
              onPress={() =>
                router.replace("/screenviews/aut-landing/login-screen")
              }
            >
              <Text style={styles.link}>
                {t("create.haveAccount")}{" "}
                <Text style={styles.linkBold}>{t("create.logIn")}</Text>
              </Text>
            </Pressable>
          </View>
        </ScrollView>
      </KeyboardAvoidingView>
    </SafeAreaView>
  );
}

const styles = StyleSheet.create({
  safe: { flex: 1 },

  container: {
    flexGrow: 1,
    paddingHorizontal: 28,
    alignItems: "center",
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

  logoWrapper: {
    marginBottom: 10,
    alignItems: "center",
    justifyContent: "center",
  },

  logoImage: {
    width: 160,
    height: 160,
  },

  title: {
    color: "#fff",
    fontSize: 22,
    fontWeight: "800",
    textAlign: "center",
    letterSpacing: 0.5,
  },

  dividerRow: {
    flexDirection: "row",
    alignItems: "center",
    marginVertical: 8,
  },
  dividerLine: {
    width: 40,
    height: 1,
    backgroundColor: "rgba(255,255,255,0.4)",
  },
  dividerDot: {
    width: 6,
    height: 6,
    borderRadius: 3,
    backgroundColor: "rgba(255,255,255,0.6)",
    marginHorizontal: 8,
  },

  subtitle: {
    color: "rgba(255,255,255,0.75)",
    fontSize: 12,
    letterSpacing: 1,
  },

  form: {
    width: "100%",
    gap: 6,
    marginTop: 22,
  },

  label: {
    color: "rgba(255,255,255,0.9)",
    fontSize: 13,
    fontWeight: "600",
    marginBottom: 2,
    marginTop: 8,
  },

  inputWrap: {
    borderRadius: 14,
    flexDirection: "row",
    alignItems: "center",
    backgroundColor: "#ffffff",
    paddingHorizontal: 12,
  },
  inputIcon: {
    marginRight: 8,
  },
  inputField: {
    flex: 1,
    paddingVertical: 14,
    color: "#1e293b",
  },
  inputToggle: {
    paddingHorizontal: 6,
    paddingVertical: 10,
  },

  checklist: {
    width: "100%",
    marginTop: 6,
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
    color: "#fca5a5",
  },
  checklistText: {
    color: "rgba(255,255,255,0.8)",
    fontSize: 11,
  },
  checklistTextMet: {
    color: "#86efac",
  },
  checklistTextUnmet: {
    color: "#fca5a5",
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
    backgroundColor: "#dc2626",
    borderColor: "#b91c1c",
  },
  messageBadgeSuccess: {
    backgroundColor: "#16A34A",
    borderColor: "#15803D",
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
    gap: 12,
    marginTop: 26,
  },

  btn: {
    borderRadius: 999,
    overflow: "hidden",
    borderWidth: 1.5,
    borderColor: "rgba(255,255,255,0.4)",
  },

  btnGradient: {
    paddingVertical: 16,
    alignItems: "center",
  },

  btnText: {
    color: "#fff",
    fontSize: 15,
    fontWeight: "700",
    letterSpacing: 0.5,
  },

  link: {
    textAlign: "center",
    marginTop: 4,
    color: "rgba(255,255,255,0.8)",
    fontSize: 13,
  },
  linkBold: {
    fontWeight: "700",
    color: "#fff",
  },
});
