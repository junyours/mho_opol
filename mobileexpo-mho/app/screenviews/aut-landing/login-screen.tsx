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
import LanguagePickerButton from "@/components/language-picker";
import { languageFromAccount, useI18n } from "@/lib/i18n";
import { saveAccountLanguage } from "@/lib/language-pref";

const { height } = Dimensions.get("window");

export default function LoginScreen() {
  const router = useRouter();
  const { t, language, setLanguage } = useI18n();

  const [mode, setMode] = useState<"login" | "forgot-password">("login");
  const [resetStep, setResetStep] = useState<1 | 2 | 3>(1);
  const [email, setEmail] = useState("");
  const [password, setPassword] = useState("");
  const [showPassword, setShowPassword] = useState(false);
  const [submitting, setSubmitting] = useState(false);
  const [error, setError] = useState("");
  const [resetEmail, setResetEmail] = useState("");
  const [resetCode, setResetCode] = useState("");
  const [resetPassword, setResetPassword] = useState("");
  const [resetPasswordConfirm, setResetPasswordConfirm] = useState("");
  const [showResetPassword, setShowResetPassword] = useState(false);
  const [showResetPasswordConfirm, setShowResetPasswordConfirm] =
    useState(false);
  const [resetSubmitting, setResetSubmitting] = useState(false);
  const [resetError, setResetError] = useState("");
  const [resetNotice, setResetNotice] = useState("");

  // Animations (same system as landing)
  const fadeAnim = useRef(new Animated.Value(0)).current;
  const slideAnim = useRef(new Animated.Value(30)).current;
  const pulseAnim = useRef(new Animated.Value(1)).current;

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
          toValue: 1.08,
          duration: 1500,
          useNativeDriver: true,
        }),
        Animated.timing(pulseAnim, {
          toValue: 1,
          duration: 1500,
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

  async function handleLogin() {
    if (!email || !password) {
      setError(t("login.err.enterEmailPassword"));
      return;
    }

    setError("");
    setSubmitting(true);

    try {
      const response = await fetch(`${API_BASE_URL}/login`, {
        method: "POST",
        headers: {
          "Content-Type": "application/json",
          Accept: "application/json",
        },
        body: JSON.stringify({
          email,
          password,
          device_name: "mobiledoc",
        }),
      });

      let data: any = {};

      try {
        data = await response.json();
      } catch {
        data = {};
      }

      if (!response.ok) {
        setError(data?.message || t("login.err.unableToSignIn"));
        return;
      }

      await persistAuthSession(String(data?.token ?? ""), data?.user ?? null);

      // The account's saved language replaces whatever this device had, so the
      // screens painted after this navigation are already in the right tongue.
      // An account that never chose inherits the device language and keeps it.
      const accountLanguage = languageFromAccount(data?.user);
      if (accountLanguage) {
        setLanguage(accountLanguage);
      } else if (data?.user) {
        void saveAccountLanguage(language);
      }

      const role = String(data?.user?.role ?? "")
        .toLowerCase()
        .trim();
      if (role && role !== "patient") {
        router.replace("/screenviews/aut-landing/staff-account-only");
        return;
      }

      await resolvePatientRoute(String(data?.token ?? ""), data?.user ?? null);
    } catch {
      setError(t("common.networkError"));
    } finally {
      setSubmitting(false);
    }
  }

  function openForgotPassword() {
    setMode("forgot-password");
    setResetStep(1);
    setResetEmail(email);
    setResetCode("");
    setResetPassword("");
    setResetPasswordConfirm("");
    setShowResetPassword(false);
    setShowResetPasswordConfirm(false);
    setResetError("");
    setResetNotice("");
  }

  function closeForgotPassword() {
    setMode("login");
    setResetStep(1);
    setResetCode("");
    setResetPassword("");
    setResetPasswordConfirm("");
    setShowResetPassword(false);
    setShowResetPasswordConfirm(false);
    setResetSubmitting(false);
    setResetError("");
    setResetNotice("");
  }

  async function handleSendPasscode() {
    const target = resetEmail.trim().toLowerCase();
    setResetError("");
    setResetNotice("");

    if (!target) {
      setResetError(t("login.err.enterEmail"));
      return;
    }

    setResetSubmitting(true);

    try {
      const response = await fetch(`${API_BASE_URL}/password/forgot`, {
        method: "POST",
        headers: {
          "Content-Type": "application/json",
          Accept: "application/json",
        },
        body: JSON.stringify({ email: target }),
      });
      const data = await response.json().catch(() => ({}));

      if (!response.ok) {
        setResetError(
          response.status === 429
            ? t("login.err.tooManyRequests")
            : typeof data?.message === "string" && data.message.length > 0
              ? data.message
              : t("common.networkError"),
        );
        return;
      }

      setResetEmail(target);
      setResetStep(2);
      setResetNotice(t("login.notice.passcodeSent", { email: target }));
    } catch {
      setResetError(t("common.networkError"));
    } finally {
      setResetSubmitting(false);
    }
  }

  // The one-time code is only checked when the new password is submitted - the
  // backend has no separate "verify code" step, so this screen just moves on.
  function handleVerifyPasscode() {
    setResetError("");
    setResetNotice("");

    if (!resetCode.trim()) {
      setResetError(t("login.err.invalidCode"));
      return;
    }

    setResetStep(3);
    setResetNotice(t("login.notice.passcodeAccepted"));
  }

  async function handleResetPassword() {
    setResetError("");
    setResetNotice("");

    if (!resetPassword || !resetPasswordConfirm) {
      setResetError(t("login.err.enterConfirmNewPassword"));
      return;
    }

    if (resetPassword.length < 8) {
      setResetError(t("common.passwordMin"));
      return;
    }

    if (resetPassword !== resetPasswordConfirm) {
      setResetError(t("common.passwordsDoNotMatch"));
      return;
    }

    setResetSubmitting(true);

    try {
      const response = await fetch(`${API_BASE_URL}/password/reset`, {
        method: "POST",
        headers: {
          "Content-Type": "application/json",
          Accept: "application/json",
        },
        body: JSON.stringify({
          email: resetEmail.trim().toLowerCase(),
          token: resetCode.trim(),
          password: resetPassword,
          password_confirmation: resetPasswordConfirm,
        }),
      });
      const data = await response.json().catch(() => ({}));

      if (!response.ok) {
        if (response.status === 429) {
          setResetError(t("login.err.tooManyRequests"));
        } else if (response.status === 422) {
          // Wrong or expired code.
          setResetError(t("login.err.invalidCode"));
        } else {
          setResetError(
            typeof data?.message === "string" && data.message.length > 0
              ? data.message
              : t("common.networkError"),
          );
        }
        return;
      }

      // Carry the new password back to the sign-in form so the reset can be
      // followed by an immediate log in.
      setPassword(resetPassword);
      setMode("login");
      setResetStep(1);
      setResetCode("");
      setResetPassword("");
      setResetPasswordConfirm("");
      setShowResetPassword(false);
      setShowResetPasswordConfirm(false);
      setResetError("");
      setResetNotice("");
      setError(t("login.notice.canLoginNow"));
    } catch {
      setResetError(t("common.networkError"));
    } finally {
      setResetSubmitting(false);
    }
  }

  return (
    <SafeAreaView style={styles.safe}>
      <StatusBar barStyle="light-content" />

      {/* Background */}
      <LinearGradient
        colors={["#16A34A", "#15803D", "#166534"]}
        style={StyleSheet.absoluteFill}
      />

      {/* Decorative circles */}
      <View style={styles.circleTopRight} />
      <View style={styles.circleBottomLeft} />
      <View style={styles.circleMidLeft} />

      {/* Keyboard + scroll wrapper. The form used to sit in a fixed column, so
          the keyboard covered the field being typed in and the sign-in button
          with no way to scroll down, and the bottom of the screen was the first
          thing lost on phones whose navigation bar is taller. SafeAreaView
          already applies the status-bar and navigation-bar insets, so the
          paddings below are only the design's own spacing. */}
      <KeyboardAvoidingView
        style={{ flex: 1 }}
        behavior={Platform.OS === "ios" ? "padding" : "height"}
      >
        <ScrollView
          style={{ flex: 1 }}
          contentContainerStyle={[
            styles.container,
            {
              paddingTop: Platform.select({ web: 40, default: 20 }),
              paddingBottom: Platform.select({ web: 40, default: 30 }),
            },
          ]}
          showsVerticalScrollIndicator={false}
          keyboardShouldPersistTaps="handled"
        >
          {/* Language chooser, parked in the corner so it never crowds the
            logo or the form. */}
          <Animated.View
            style={[
              styles.langRow,
              { opacity: fadeAnim, transform: [{ translateY: slideAnim }] },
            ]}
          >
            <LanguagePickerButton variant="onDark" iconOnly />
          </Animated.View>

          {/* Only show the step header while doing password reset */}
          {mode === "forgot-password" ? (
            <Animated.View
              style={{
                opacity: fadeAnim,
                transform: [{ translateY: slideAnim }],
                alignItems: "center",
              }}
            >
              <Text style={styles.title}>{t("login.resetTitle")}</Text>
              <View style={styles.divider} />
              <Text style={styles.subtitle}>
                {resetStep === 1
                  ? t("login.resetStep1Sub")
                  : resetStep === 2
                    ? t("login.resetStep2Sub")
                    : t("login.resetStep3Sub")}
              </Text>
            </Animated.View>
          ) : null}

          {/* LOGO */}
          <Animated.View
            style={[
              styles.logoWrapper,
              { opacity: fadeAnim, transform: [{ scale: pulseAnim }] },
            ]}
          >
            <View style={styles.logoRing}>
              <Image
                source={require("../../../assets/images/docfiles/MHOLogoV2.png")}
                style={styles.logoImage}
                resizeMode="contain"
              />
            </View>
          </Animated.View>

          {/* FACILITY NAME - below logo, matching reference */}
          <Animated.View
            style={{
              opacity: fadeAnim,
              transform: [{ translateY: slideAnim }],
              alignItems: "center",
            }}
          >
            <Text style={styles.facilityName}>
              OPOL PRIMARY{"\n"}CARE FACILITY
            </Text>
            <View style={styles.facilityDividerRow}>
              <View style={styles.facilityDividerLine} />
              <View style={styles.facilityDividerDot} />
              <View style={styles.facilityDividerLine} />
            </View>
            <Text style={styles.facilityLocation}>OPOL, MISAMIS ORIENTAL</Text>
          </Animated.View>

          {/* INPUTS */}
          <Animated.View style={[styles.form, { opacity: fadeAnim }]}>
            {mode === "login" ? (
              <>
                <Text style={styles.label}>{t("common.email")}</Text>
                <View style={styles.inputWrap}>
                  <Ionicons
                    name="mail-outline"
                    size={18}
                    color="#94a3b8"
                    style={styles.leftIcon}
                  />
                  <TextInput
                    placeholder={t("login.emailPlaceholder")}
                    placeholderTextColor="#94a3b8"
                    keyboardType="email-address"
                    autoCapitalize="none"
                    value={email}
                    onChangeText={setEmail}
                    accessibilityLabel={t("common.email")}
                    accessibilityHint={t("login.emailPlaceholder")}
                    style={styles.inputFieldWithIcon}
                  />
                </View>

                <Text style={styles.label}>{t("common.password")}</Text>
                <View style={styles.inputWrap}>
                  <Ionicons
                    name="lock-closed-outline"
                    size={18}
                    color="#94a3b8"
                    style={styles.leftIcon}
                  />
                  <TextInput
                    placeholder={t("login.passwordPlaceholder")}
                    placeholderTextColor="#94a3b8"
                    secureTextEntry={!showPassword}
                    value={password}
                    onChangeText={setPassword}
                    accessibilityLabel={t("common.password")}
                    accessibilityHint={t("login.passwordPlaceholder")}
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

                <Pressable onPress={openForgotPassword}>
                  <Text style={styles.forgotText}>
                    {t("login.forgotPassword")}
                  </Text>
                </Pressable>
              </>
            ) : null}

            {mode === "forgot-password" && resetStep === 1 ? (
              <>
                <View style={styles.stepBadge}>
                  <Text style={styles.stepBadgeText}>
                    {t("login.stepOf", { step: 1 })}
                  </Text>
                </View>
                <TextInput
                  placeholder={t("login.emailPlaceholder")}
                  placeholderTextColor="#94a3b8"
                  keyboardType="email-address"
                  autoCapitalize="none"
                  value={resetEmail}
                  onChangeText={setResetEmail}
                  style={styles.input}
                />
              </>
            ) : null}

            {mode === "forgot-password" && resetStep === 2 ? (
              <>
                <View style={styles.stepBadge}>
                  <Text style={styles.stepBadgeText}>
                    {t("login.stepOf", { step: 2 })}
                  </Text>
                </View>
                <TextInput
                  placeholder={t("login.passcodePlaceholder")}
                  placeholderTextColor="#94a3b8"
                  keyboardType="number-pad"
                  maxLength={5}
                  value={resetCode}
                  onChangeText={setResetCode}
                  style={styles.input}
                />
              </>
            ) : null}

            {mode === "forgot-password" && resetStep === 3 ? (
              <>
                <View style={styles.stepBadge}>
                  <Text style={styles.stepBadgeText}>
                    {t("login.stepOf", { step: 3 })}
                  </Text>
                </View>
                <View style={styles.inputWrap}>
                  <TextInput
                    placeholder={t("common.newPassword")}
                    placeholderTextColor="#94a3b8"
                    secureTextEntry={!showResetPassword}
                    value={resetPassword}
                    onChangeText={setResetPassword}
                    style={styles.inputField}
                  />
                  <Pressable
                    onPress={() => setShowResetPassword((value) => !value)}
                    style={styles.inputToggle}
                    hitSlop={8}
                  >
                    <Ionicons
                      name={
                        showResetPassword ? "eye-off-outline" : "eye-outline"
                      }
                      size={20}
                      color="#94a3b8"
                    />
                  </Pressable>
                </View>

                <View style={styles.inputWrap}>
                  <TextInput
                    placeholder={t("common.confirmNewPassword")}
                    placeholderTextColor="#94a3b8"
                    secureTextEntry={!showResetPasswordConfirm}
                    value={resetPasswordConfirm}
                    onChangeText={setResetPasswordConfirm}
                    style={styles.inputField}
                  />
                  <Pressable
                    onPress={() =>
                      setShowResetPasswordConfirm((value) => !value)
                    }
                    style={styles.inputToggle}
                    hitSlop={8}
                  >
                    <Ionicons
                      name={
                        showResetPasswordConfirm
                          ? "eye-off-outline"
                          : "eye-outline"
                      }
                      size={20}
                      color="#94a3b8"
                    />
                  </Pressable>
                </View>
              </>
            ) : null}

            {mode === "login" && error ? (
              <View style={[styles.messageBadge, styles.messageBadgeError]}>
                <Ionicons name="alert-circle" size={14} color="#ffffff" />
                <Text style={[styles.messageBadgeText, { color: "#ffffff" }]}>
                  {error}
                </Text>
              </View>
            ) : null}
            {mode === "forgot-password" && resetNotice ? (
              <View style={[styles.messageBadge, styles.messageBadgeSuccess]}>
                <Ionicons name="checkmark-circle" size={14} color="#ffffff" />
                <Text style={[styles.messageBadgeText, { color: "#ffffff" }]}>
                  {resetNotice}
                </Text>
              </View>
            ) : null}
            {mode === "forgot-password" && resetError ? (
              <View style={[styles.messageBadge, styles.messageBadgeError]}>
                <Ionicons name="alert-circle" size={14} color="#ffffff" />
                <Text style={[styles.messageBadgeText, { color: "#ffffff" }]}>
                  {resetError}
                </Text>
              </View>
            ) : null}
          </Animated.View>

          {/* BUTTONS */}
          <View style={styles.buttons}>
            {mode === "login" ? (
              <Pressable
                onPress={handleLogin}
                disabled={submitting}
                style={({ pressed }) => [
                  styles.loginBtn,
                  pressed && { opacity: 0.85 },
                ]}
              >
                <LinearGradient
                  colors={["rgba(255,255,255,0.24)", "rgba(255,255,255,0.10)"]}
                  style={styles.loginGradient}
                >
                  <Text style={styles.loginText}>
                    {submitting ? "Signing In..." : "SIGN IN"}
                  </Text>
                </LinearGradient>
              </Pressable>
            ) : null}

            {mode === "forgot-password" && resetStep === 1 ? (
              <Pressable
                onPress={handleSendPasscode}
                disabled={resetSubmitting}
                style={({ pressed }) => [
                  styles.loginBtn,
                  pressed && { opacity: 0.85 },
                ]}
              >
                <LinearGradient
                  colors={["rgba(255,255,255,0.24)", "rgba(255,255,255,0.10)"]}
                  style={styles.loginGradient}
                >
                  <Text style={styles.loginText}>
                    {resetSubmitting
                      ? t("login.sendingPasscode")
                      : t("login.sendPasscode")}
                  </Text>
                </LinearGradient>
              </Pressable>
            ) : null}

            {mode === "forgot-password" && resetStep === 2 ? (
              <Pressable
                onPress={handleVerifyPasscode}
                disabled={resetSubmitting}
                style={({ pressed }) => [
                  styles.loginBtn,
                  pressed && { opacity: 0.85 },
                ]}
              >
                <LinearGradient
                  colors={["rgba(255,255,255,0.24)", "rgba(255,255,255,0.10)"]}
                  style={styles.loginGradient}
                >
                  <Text style={styles.loginText}>
                    {resetSubmitting
                      ? t("login.verifying")
                      : t("login.verifyPasscode")}
                  </Text>
                </LinearGradient>
              </Pressable>
            ) : null}

            {mode === "forgot-password" && resetStep === 3 ? (
              <Pressable
                onPress={handleResetPassword}
                disabled={resetSubmitting}
                style={({ pressed }) => [
                  styles.loginBtn,
                  pressed && { opacity: 0.85 },
                ]}
              >
                <LinearGradient
                  colors={["rgba(255,255,255,0.24)", "rgba(255,255,255,0.10)"]}
                  style={styles.loginGradient}
                >
                  <Text style={styles.loginText}>
                    {resetSubmitting
                      ? t("login.updatingPassword")
                      : t("login.updatePassword")}
                  </Text>
                </LinearGradient>
              </Pressable>
            ) : null}

            {mode === "login" ? (
              <Pressable
                onPress={() =>
                  router.push("/screenviews/aut-landing/create-account")
                }
              >
                <Text style={styles.createText}>
                  {t("login.noAccount")}{" "}
                  <Text style={styles.createTextBold}>
                    {t("login.register")}
                  </Text>
                </Text>
              </Pressable>
            ) : null}

            {mode === "forgot-password" ? (
              <Pressable onPress={closeForgotPassword}>
                <Text style={styles.createText}>{t("login.backToLogin")}</Text>
              </Pressable>
            ) : null}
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
  },

  langRow: {
    width: "100%",
    alignItems: "flex-end",
    marginTop: -14,
    marginBottom: 8,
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

  logoWrapper: {
    marginTop: 28,
    marginBottom: 10,
  },
  logoRing: {
    width: 168,
    height: 168,
    borderRadius: 84,
    alignItems: "center",
    justifyContent: "center",
  },
  logoImage: {
    width: 168,
    height: 168,
    borderRadius: 84,
  },

  facilityName: {
    color: "#ffffff",
    fontSize: 26,
    fontWeight: "800",
    textAlign: "center",
    lineHeight: 30,
  },
  facilityDividerRow: {
    flexDirection: "row",
    alignItems: "center",
    justifyContent: "center",
    marginVertical: 10,
  },
  facilityDividerLine: {
    width: 30,
    height: 1.5,
    backgroundColor: "rgba(255,255,255,0.4)",
  },
  facilityDividerDot: {
    width: 7,
    height: 7,
    borderRadius: 3.5,
    backgroundColor: "#4ADE80",
    marginHorizontal: 8,
    borderWidth: 1.5,
    borderColor: "rgba(255,255,255,0.6)",
  },
  facilityLocation: {
    color: "rgba(255,255,255,0.75)",
    fontSize: 12,
    letterSpacing: 1,
    textAlign: "center",
    marginBottom: 8,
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
  input: {
    borderRadius: 14,
    padding: 14,
    color: "#1e293b",
    backgroundColor: "#ffffff",
    borderWidth: 1,
    borderColor: "#cbd5e1",
  },
  inputWrap: {
    position: "relative",
    justifyContent: "center",
  },
  inputField: {
    borderRadius: 14,
    padding: 14,
    paddingRight: 48,
    color: "#1e293b",
    backgroundColor: "#ffffff",
    borderWidth: 1,
    borderColor: "#cbd5e1",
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
  forgotText: {
    color: "#ffffff",
    textAlign: "right",
    fontSize: 13,
    fontWeight: "600",
    marginTop: 4,
  },
  stepBadge: {
    alignSelf: "center",
    borderRadius: 999,
    borderWidth: 1,
    borderColor: "rgba(255,255,255,0.22)",
    backgroundColor: "rgba(255,255,255,0.10)",
    paddingHorizontal: 12,
    paddingVertical: 6,
  },
  stepBadgeText: {
    color: "#fff",
    fontSize: 11,
    fontWeight: "600",
  },

  // buttons
  buttons: {
    width: "100%",
    marginTop: 24,
    gap: 12,
  },
  loginBtn: {
    borderRadius: 999,
    overflow: "hidden",
    borderWidth: 1.5,
    borderColor: "rgba(255,255,255,0.4)",
  },
  loginGradient: {
    padding: 16,
    alignItems: "center",
  },
  loginText: {
    color: "#fff",
    fontWeight: "700",
    fontSize: 15,
    letterSpacing: 0.5,
  },
  createText: {
    color: "rgba(255,255,255,0.8)",
    textAlign: "center",
    marginTop: 10,
    fontSize: 13,
  },
  createTextBold: {
    color: "#ffffff",
    fontWeight: "700",
  },
});
