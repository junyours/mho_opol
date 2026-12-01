import React, { useEffect, useMemo, useRef, useState } from "react";
import {
  ActivityIndicator,
  Animated,
  Image,
  Modal,
  Platform,
  Pressable,
  ScrollView,
  StyleSheet,
  Text,
  TextInput,
  View,
} from "react-native";

import { Ionicons } from "@expo/vector-icons";
import { useRouter } from "expo-router";

import * as DocumentPicker from "expo-document-picker";
import AppScreen, { LOGO_SOURCE } from "@/components/AppScreen";
import {
  clearPersistedAuthSession,
  persistCurrentUser,
} from "@/lib/auth-storage";
import { API_BASE_URL } from "@/lib/api";
import { postFormData } from "@/lib/form-upload";
import { disconnectRealtime } from "@/lib/realtime";
import { LanguagePickerModal } from "@/components/language-picker";
import { useI18n, type TranslationKey } from "@/lib/i18n";
// --- Added: shared module so the tab bar picks up the uploaded avatar ---
import { cacheBustedUri, emitProfileImage } from "@/lib/profile-image";
import {
  hasFilipinoVoice,
  isVoiceAlertsEnabled,
  setVoiceAlertsEnabled,
  speakVoiceSample,
  subscribeVoiceAlerts,
} from "@/lib/queue-speech";

const T = {
  green500: "#06b6d4",
  green600: "#16A34A",
  green700: "#15803D",
  slate50: "#f8fafc",
  slate100: "#f1f5f9",
  slate200: "#e2e8f0",
  slate300: "#cbd5e1",
  slate500: "#64748b",
  slate600: "#475569",
  slate700: "#334155",
  slate800: "#1e293b",
  slate900: "#0f172a",
  white: "#ffffff",
  red100: "rgba(239,68,68,0.12)",
  red700: "#b91c1c",
  green100: "rgba(34,197,94,0.12)",
};

type IconName = React.ComponentProps<typeof Ionicons>["name"];

type ProfileUser = {
  user_id: number;
  firstname: string | null;
  middlename: string | null;
  lastname: string | null;
  birthdate: string | null;
  email: string | null;
  sex: string | null;
  address: string | null;
  contact_number: string | null;
  occupation: string | null;
  /** Staff-verified, so the app only ever shows it. */
  philhealth_number: string | null;
  emergency_contact: string | null;
  emergency_contact_number: string | null;
  prof_path_url: string | null;
};

type PickedImage = {
  uri: string;
  name: string;
  mimeType: string;
  file?: File | null;
};

type EditableProfileForm = {
  contact_number: string;
  occupation: string;
  emergency_contact: string;
  emergency_contact_number: string;
};

type VerificationType = "none" | "senior" | "pwd" | "pregnant" | "hinterlands";

type VerificationItem = {
  verification_id: number;
  /** Null on an identity-only approval, which carries no patient type. */
  type: VerificationType | null;
  status: "pending" | "approved" | "rejected";
};

function normalizeText(value: any): string {
  return typeof value === "string" ? value.trim() : "";
}

function isValidPHContact11Digits(value: string): boolean {
  return /^09\d{9}$/.test(String(value || ""));
}

type Translate = (
  key: TranslationKey,
  params?: Record<string, string | number>,
) => string;

// Type labels; reuses the verification screen's wording where it matches.
const VERIFICATION_TYPE_LABEL_KEYS: Record<VerificationType, TranslationKey> = {
  none: "profile.type.none",
  pwd: "verify.type.pwd",
  senior: "verify.type.senior",
  pregnant: "verify.type.pregnant",
  hinterlands: "verify.type.hinterlands",
};

function formatFullName(user: ProfileUser | null, t: Translate): string {
  if (!user) return t("profile.patientFallback");
  const fullName = [user.firstname, user.middlename, user.lastname]
    .map((part) => normalizeText(part))
    .filter(Boolean)
    .join(" ");
  return fullName || t("profile.patientNumbered", { id: user.user_id });
}

function formatDateOnly(value: string | null, t: Translate): string {
  if (!value) return t("profile.notProvided");
  const date = new Date(value);
  if (Number.isNaN(date.getTime())) return t("profile.notProvided");
  return formatDateToWords(date);
}

function formatDateToWords(date: Date): string {
  const months = [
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
  const month = months[date.getMonth()];
  const day = date.getDate();
  const year = date.getFullYear();
  return `${month} ${day}, ${year}`;
}

function calculateAge(value: string | null, t: Translate): string {
  if (!value) return t("profile.ageUnavailable");
  const birthdate = new Date(value);
  if (Number.isNaN(birthdate.getTime())) return t("profile.ageUnavailable");

  const today = new Date();
  let age = today.getFullYear() - birthdate.getFullYear();
  const monthDiff = today.getMonth() - birthdate.getMonth();
  if (
    monthDiff < 0 ||
    (monthDiff === 0 && today.getDate() < birthdate.getDate())
  ) {
    age -= 1;
  }

  if (age < 0) return t("profile.ageUnavailable");
  return t("profile.age", { age });
}

function getInitials(user: ProfileUser | null): string {
  if (!user) return "PT";
  const initials = [user.firstname, user.lastname]
    .map((part) => normalizeText(part))
    .filter(Boolean)
    .map((part) => part[0]?.toUpperCase() ?? "")
    .join("");
  return initials || "PT";
}

function mapApiUserToProfileUser(data: any): ProfileUser {
  let birthdate = data?.birthdate != null ? String(data.birthdate) : null;
  if (birthdate && birthdate.includes("T")) {
    birthdate = birthdate.split("T")[0];
  }

  return {
    user_id: Number(data?.user_id),
    firstname: data?.firstname != null ? String(data.firstname) : null,
    middlename: data?.middlename != null ? String(data.middlename) : null,
    lastname: data?.lastname != null ? String(data.lastname) : null,
    birthdate: birthdate,
    email: data?.email != null ? String(data.email) : null,
    sex: data?.sex != null ? String(data.sex) : null,
    address: data?.address != null ? String(data.address) : null,
    contact_number:
      data?.contact_number != null ? String(data.contact_number) : null,
    occupation: data?.occupation != null ? String(data.occupation) : null,
    philhealth_number:
      data?.philhealth_number != null ? String(data.philhealth_number) : null,
    emergency_contact:
      data?.emergency_contact != null ? String(data.emergency_contact) : null,
    emergency_contact_number:
      data?.emergency_contact_number != null
        ? String(data.emergency_contact_number)
        : null,
    prof_path_url:
      data?.prof_path_url != null ? String(data.prof_path_url) : null,
  };
}

async function ensureWebFile(
  uri: string,
  name: string,
  mimeType: string,
  existingFile?: File | null,
): Promise<File> {
  if (existingFile instanceof File) return existingFile;
  const response = await fetch(uri);
  const blob = await response.blob();
  return new File([blob], name || "upload-image", {
    type: mimeType || blob.type || "application/octet-stream",
  });
}

function buildEditableForm(user: ProfileUser | null): EditableProfileForm {
  return {
    contact_number: normalizeText(user?.contact_number),
    occupation: normalizeText(user?.occupation),
    emergency_contact: normalizeText(user?.emergency_contact),
    emergency_contact_number: normalizeText(user?.emergency_contact_number),
  };
}

// ─── Menu Row (matches the reference design: icon circle, title, subtitle,
// chevron, each row as its own rounded card) ────────────────────────────────
type MenuRowProps = {
  icon: IconName;
  title: string;
  subtitle: string;
  onPress?: () => void;
  /** Controls shown instead of the chevron - a switch, for a preference row. */
  right?: React.ReactNode;
};

function MenuRow({ icon, title, subtitle, onPress, right }: MenuRowProps) {
  return (
    <Pressable
      onPress={onPress}
      style={({ pressed }) => [styles.menuRow, pressed && { opacity: 0.85 }]}
    >
      <View style={styles.menuIconWrap}>
        <Ionicons name={icon} size={20} color={T.green700} />
      </View>
      <View style={styles.menuTextWrap}>
        <Text style={styles.menuTitle}>{title}</Text>
        <Text style={styles.menuSubtitle}>{subtitle}</Text>
      </View>
      {right ?? (
        <Ionicons name="chevron-forward" size={18} color={T.slate300} />
      )}
    </Pressable>
  );
}

// Native Switch falls back to the platform accent (blue) on some Android
// builds, so this small toggle keeps the brand green in both states.
function BrandSwitch({
  value,
  onChange,
}: {
  value: boolean;
  onChange: (next: boolean) => void;
}) {
  const shift = useRef(new Animated.Value(value ? 1 : 0)).current;

  useEffect(() => {
    Animated.timing(shift, {
      toValue: value ? 1 : 0,
      duration: 150,
      useNativeDriver: true,
    }).start();
  }, [value, shift]);

  return (
    <Pressable
      accessibilityRole="switch"
      accessibilityState={{ checked: value }}
      hitSlop={6}
      onPress={() => onChange(!value)}
      style={[
        styles.brandSwitchTrack,
        { backgroundColor: value ? T.green600 : T.slate300 },
      ]}
    >
      <Animated.View
        style={[
          styles.brandSwitchThumb,
          {
            transform: [
              {
                translateX: shift.interpolate({
                  inputRange: [0, 1],
                  outputRange: [0, 20],
                }),
              },
            ],
          },
        ]}
      />
    </Pressable>
  );
}

export default function ProfileScreen() {
  const router = useRouter();
  const { t, language } = useI18n();
  const [user, setUser] = useState<ProfileUser | null>(
    (globalThis as any)?.currentUser ?? null,
  );
  const [loading, setLoading] = useState(false);
  const [uploadingImage, setUploadingImage] = useState(false);
  const [savingInfo, setSavingInfo] = useState(false);
  const [editingInfo, setEditingInfo] = useState(false);
  // --- Added: controls the "Personal info" modal opened from the menu ---
  const [personalInfoOpen, setPersonalInfoOpen] = useState(false);
  const [logoutOpen, setLogoutOpen] = useState(false);
  const [loggingOut, setLoggingOut] = useState(false);
  // --- Added: controls the language chooser opened from the menu ---
  const [languageOpen, setLanguageOpen] = useState(false);
  // --- Added: spoken queue announcements, mirrored from lib/queue-speech ---
  const [voiceAlerts, setVoiceAlerts] = useState(() => isVoiceAlertsEnabled());
  const [error, setError] = useState("");
  const [success, setSuccess] = useState("");
  const [form, setForm] = useState<EditableProfileForm>(
    buildEditableForm((globalThis as any)?.currentUser ?? null),
  );
  const [verificationTypeLabelKey, setVerificationTypeLabelKey] =
    useState<TranslationKey>("profile.notSpecified");
  const [profileImageUri, setProfileImageUri] = useState<string>(() =>
    cacheBustedUri(
      ((globalThis as any)?.currentUser?.prof_path_url as
        | string
        | null
        | undefined) ?? "",
    ),
  );
  // --- Added: tracks whether the current avatar URL failed to load, so we
  // can fall back to initials instead of showing a blank circle ---
  const [avatarLoadFailed, setAvatarLoadFailed] = useState(false);

  useEffect(() => {
    setAvatarLoadFailed(false);
  }, [profileImageUri]);

  // --- Added: the voice-alert switch mirrors the shared setting ---
  useEffect(() => subscribeVoiceAlerts(setVoiceAlerts), []);

  // A phone without a Cebuano/Filipino voice reads Bisaya with an English
  // accent. Nothing in the app can install one, so the row says how.
  const [filipinoVoiceMissing, setFilipinoVoiceMissing] = useState(false);
  useEffect(() => {
    // The web speech API reports voices differently; the hint is for phones.
    if (Platform.OS === "web") return;

    let cancelled = false;

    void hasFilipinoVoice().then((available) => {
      if (!cancelled) setFilipinoVoiceMissing(!available);
    });

    return () => {
      cancelled = true;
    };
  }, []);

  /** Flips announcements, reading a sample line so the choice is audible. */
  function toggleVoiceAlerts(next: boolean) {
    setVoiceAlertsEnabled(next);
    if (next) void speakVoiceSample(t("settings.voiceSample"));
  }

  const profileName = useMemo(() => formatFullName(user, t), [user, t]);
  const profileDobLabel = useMemo(() => {
    return `${formatDateOnly(user?.birthdate ?? null, t)} (${calculateAge(user?.birthdate ?? null, t)})`;
  }, [user?.birthdate, t]);
  const verificationTypeLabel = t(verificationTypeLabelKey);

  useEffect(() => {
    let cancelled = false;

    async function loadProfile() {
      setLoading(true);
      setError("");
      setSuccess("");

      try {
        const token = (globalThis as any)?.apiToken as string | undefined;
        if (!token) {
          if (!cancelled) setError(t("common.loginAgain"));
          return;
        }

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
              : t("profile.err.loadFailed");
          if (!cancelled) setError(message);
          return;
        }

        const nextUser = mapApiUserToProfileUser(data);

        if (!cancelled) {
          setUser(nextUser);
          setForm(buildEditableForm(nextUser));
          const nextUri = cacheBustedUri(nextUser.prof_path_url);
          setProfileImageUri(nextUri);
          // --- Added: let the tab bar know what the avatar looks like ---
          emitProfileImage(nextUri || null);
          await persistCurrentUser({
            ...(globalThis as any)?.currentUser,
            ...data,
          });
        }
      } catch {
        if (!cancelled) setError(t("common.networkError"));
      } finally {
        if (!cancelled) setLoading(false);
      }
    }

    void loadProfile();
    return () => {
      cancelled = true;
    };
  }, []);

  useEffect(() => {
    if (!error && !success) return;
    const timeout = setTimeout(() => {
      setError("");
      setSuccess("");
    }, 3500);
    return () => clearTimeout(timeout);
  }, [error, success]);

  useEffect(() => {
    let cancelled = false;

    async function loadVerificationType() {
      try {
        const token = (globalThis as any)?.apiToken as string | undefined;
        if (!token) return;

        const response = await fetch(
          `${API_BASE_URL}/patient-verifications?per_page=10`,
          {
            headers: {
              Accept: "application/json",
              Authorization: `Bearer ${token}`,
            },
          },
        );
        const data = await response.json().catch(() => ({}));
        if (!response.ok) return;

        const list: VerificationItem[] = Array.isArray((data as any)?.data)
          ? (data as any).data
          : Array.isArray(data)
            ? data
            : [];

        const approved = list.find((item) => item?.status === "approved");
        const nextKey: TranslationKey =
          approved && approved.type
            ? VERIFICATION_TYPE_LABEL_KEYS[approved.type]
            : "profile.notSpecified";
        if (!cancelled) {
          setVerificationTypeLabelKey(nextKey);
        }
      } catch {
        if (!cancelled) {
          setVerificationTypeLabelKey("profile.notSpecified");
        }
      }
    }

    void loadVerificationType();
    return () => {
      cancelled = true;
    };
  }, []);

  async function handlePickProfileImage() {
    setError("");
    setSuccess("");

    try {
      const result = await DocumentPicker.getDocumentAsync({
        type: ["image/*"],
        copyToCacheDirectory: true,
        multiple: false,
      });

      if (result.canceled) return;
      const asset =
        result.assets && result.assets.length ? result.assets[0] : null;
      if (!asset) {
        setError(t("profile.err.readImage"));
        return;
      }

      const pickedImage: PickedImage = {
        uri: asset.uri,
        name: asset.name,
        mimeType: asset.mimeType ?? "image/jpeg",
        file: (asset as any).file instanceof File ? (asset as any).file : null,
      };

      setProfileImageUri(asset.uri);
      // --- Added: show the picked image on the tab bar immediately too ---
      emitProfileImage(asset.uri);
      await uploadProfileImage(pickedImage);
    } catch {
      setError(t("profile.err.pickImage"));
    }
  }

  async function uploadProfileImage(image: PickedImage) {
    setUploadingImage(true);
    setError("");
    setSuccess("");

    try {
      const token = (globalThis as any)?.apiToken as string | undefined;
      if (!token) {
        setError(t("common.loginAgain"));
        return;
      }

      const formData = new FormData();
      if (Platform.OS === "web") {
        const webFile = await ensureWebFile(
          image.uri,
          image.name,
          image.mimeType,
          image.file,
        );
        formData.append("prof_path", webFile, webFile.name);
      } else {
        // React Native's own networking understands this local-file part;
        // postFormData() explains why the request cannot go through `fetch`.
        formData.append("prof_path", {
          uri: image.uri,
          name: image.name,
          type: image.mimeType,
        } as any);
      }

      const result = await postFormData(
        `${API_BASE_URL}/users/me/profile-picture`,
        formData,
        token,
      );
      const data = result.data;

      if (!result.ok) {
        const validationMessage =
          data?.errors && typeof data.errors === "object"
            ? Object.values(data.errors).flat().filter(Boolean).join(" ")
            : "";
        const message =
          validationMessage ||
          (typeof data?.message === "string" && data.message.length > 0
            ? data.message
            : t("profile.err.updateImage"));
        setError(message);
        const revertUri = cacheBustedUri(user?.prof_path_url);
        setProfileImageUri(revertUri);
        // --- Added: revert the tab bar avatar too if the upload failed ---
        emitProfileImage(revertUri || null);
        return;
      }

      const nextUser = mapApiUserToProfileUser(data);

      setUser(nextUser);
      setForm(buildEditableForm(nextUser));
      const finalUri = cacheBustedUri(nextUser.prof_path_url) || image.uri;
      setProfileImageUri(finalUri);
      // --- Added: broadcast the confirmed avatar to the tab bar ---
      emitProfileImage(finalUri || null);
      await persistCurrentUser({
        ...(globalThis as any)?.currentUser,
        ...data,
      });
      setSuccess(t("profile.notice.imageUpdated"));
    } catch (e) {
      // Surface the real cause: a bare "Network error" hides whether the
      // request failed to send or a response could not be parsed.
      const detail = e instanceof Error ? e.message : String(e);
      setError(t("verify.err.reachServer", { url: API_BASE_URL, detail }));
      const revertUri = cacheBustedUri(user?.prof_path_url);
      setProfileImageUri(revertUri);
      emitProfileImage(revertUri || null);
    } finally {
      setUploadingImage(false);
    }
  }

  function updateForm<K extends keyof EditableProfileForm>(
    key: K,
    value: EditableProfileForm[K],
  ) {
    setForm((current) => ({
      ...current,
      [key]: value,
    }));
  }

  function handleStartEditing() {
    setForm(buildEditableForm(user));
    setEditingInfo(true);
    setError("");
    setSuccess("");
  }

  function handleCancelEditing() {
    setForm(buildEditableForm(user));
    setEditingInfo(false);
    setError("");
  }

  // --- Added: opens the Personal info modal from the menu row ---
  function handleOpenPersonalInfo() {
    setForm(buildEditableForm(user));
    setEditingInfo(false);
    setError("");
    setSuccess("");
    setPersonalInfoOpen(true);
  }

  function handleClosePersonalInfo() {
    setPersonalInfoOpen(false);
    setEditingInfo(false);
    setError("");
  }

  async function handleSavePersonalInfo() {
    if (!user?.user_id) {
      setError(t("common.loginAgain"));
      return;
    }

    const trimmedContact = form.contact_number.trim();
    const trimmedOccupation = form.occupation.trim();
    const trimmedEmergencyContact = form.emergency_contact.trim();
    const trimmedEmergencyNumber = form.emergency_contact_number.trim();

    if (!trimmedContact || !isValidPHContact11Digits(trimmedContact)) {
      setError(t("profile.err.contactInvalid"));
      return;
    }

    // Optional, but a half-typed number is worse than none at all.
    if (
      trimmedEmergencyNumber &&
      !isValidPHContact11Digits(trimmedEmergencyNumber)
    ) {
      setError(t("profile.err.emergencyContactInvalid"));
      return;
    }

    setSavingInfo(true);
    setError("");
    setSuccess("");

    try {
      const token = (globalThis as any)?.apiToken as string | undefined;
      if (!token) {
        setError(t("common.loginAgain"));
        return;
      }

      const payload = {
        contact_number: trimmedContact,
        occupation: trimmedOccupation,
        emergency_contact: trimmedEmergencyContact,
        emergency_contact_number: trimmedEmergencyNumber,
      };

      const response = await fetch(
        `${API_BASE_URL}/personal-information/${user.user_id}`,
        {
          method: "PATCH",
          headers: {
            "Content-Type": "application/json",
            Accept: "application/json",
            Authorization: `Bearer ${token}`,
          },
          body: JSON.stringify(payload),
        },
      );
      const data = await response.json().catch(() => ({}));

      if (!response.ok) {
        const message =
          typeof data?.message === "string" && data.message.length > 0
            ? data.message
            : t("profile.err.updateInfo");
        setError(message);
        return;
      }

      const currentGlobalUser = (globalThis as any)?.currentUser ?? {};
      const nextUser = mapApiUserToProfileUser({
        ...currentGlobalUser,
        ...data,
      });
      setUser(nextUser);
      setForm(buildEditableForm(nextUser));
      setEditingInfo(false);
      await persistCurrentUser({ ...currentGlobalUser, ...data });
      setSuccess(t("profile.notice.infoUpdated"));
    } catch {
      setError(t("common.networkError"));
    } finally {
      setSavingInfo(false);
    }
  }

  async function performLogout() {
    setLoggingOut(true);
    setError("");
    setSuccess("");

    try {
      const token = (globalThis as any)?.apiToken as string | undefined;
      if (token) {
        await fetch(`${API_BASE_URL}/logout`, {
          method: "POST",
          headers: {
            Accept: "application/json",
            Authorization: `Bearer ${token}`,
          },
        }).catch(() => null);
      }
    } finally {
      // Never let the socket outlive the session.
      disconnectRealtime();
      await clearPersistedAuthSession();
      setUser(null);
      // --- Added: clear the tab bar avatar on logout ---
      emitProfileImage(null);
      setLogoutOpen(false);
      setLoggingOut(false);
      router.replace("/screenviews/aut-landing/login-screen" as any);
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
            {t("profile.eyebrow")}
          </Text>
        </View>

        <Text style={styles.headerTitle}>{t("profile.title")}</Text>
        <Text style={styles.subtitle}>{t("profile.subtitle")}</Text>
      </View>
    </View>
  );

  return (
    // AppScreen owns the safe area, the green header and the scrolling sheet -
    // the same shell the dashboard uses.
    <AppScreen header={headerContent}>
      <View style={styles.content}>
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

        <View style={styles.heroCard}>
          <View style={styles.avatarWrap}>
            {profileImageUri && !avatarLoadFailed ? (
              <Image
                source={{ uri: profileImageUri }}
                style={styles.avatarImage}
                resizeMode="cover"
                onError={(event) => {
                  // --- Added: surface load failures instead of a silent
                  // blank circle, and fall back to initials ---
                  console.warn(
                    "Profile image failed to load:",
                    profileImageUri,
                    event?.nativeEvent?.error,
                  );
                  setAvatarLoadFailed(true);
                }}
                onLoad={() => setAvatarLoadFailed(false)}
              />
            ) : (
              <Text style={styles.avatarInitials}>{getInitials(user)}</Text>
            )}
          </View>
          <Text style={styles.profileName}>{profileName}</Text>
          <Text style={styles.profileSubtext}>
            {user?.email ?? t("profile.noEmail")}
          </Text>
          <Pressable
            onPress={handlePickProfileImage}
            disabled={uploadingImage || loading}
            style={({ pressed }) => [
              styles.primaryButton,
              (uploadingImage || loading) && { opacity: 0.6 },
              pressed && { opacity: 0.85 },
            ]}
          >
            <Text style={styles.primaryButtonText}>
              {uploadingImage
                ? t("profile.uploading")
                : t("profile.uploadImage")}
            </Text>
          </Pressable>
        </View>

        {/* --- Menu list: replaces the old inline cards/buttons --- */}
        <View style={styles.menuList}>
          <MenuRow
            icon="person-outline"
            title={t("profile.menu.personalInfo")}
            subtitle={t("profile.menu.personalInfoSub")}
            onPress={handleOpenPersonalInfo}
          />
          <MenuRow
            icon="medkit-outline"
            title={t("profile.menu.medicalBg")}
            subtitle={t("profile.menu.medicalBgSub")}
            onPress={() => router.push("/screenviews/medical-bg" as any)}
          />
          <MenuRow
            icon="shield-checkmark-outline"
            title={t("profile.menu.verify")}
            subtitle={t("profile.menu.verifySub")}
            onPress={() => router.push("/screenviews/verify" as any)}
          />
          <MenuRow
            icon="chatbubble-ellipses-outline"
            title={t("profile.menu.chat")}
            subtitle={t("profile.menu.chatSub")}
            onPress={() => router.push("/screenviews/chat" as any)}
          />
          <MenuRow
            icon="folder-open-outline"
            title={t("profile.menu.records")}
            subtitle={t("profile.menu.recordsSub")}
            onPress={() => router.push("/screenviews/records" as any)}
          />
          <MenuRow
            icon="globe-outline"
            title="Language"
            subtitle={t("settings.languageSub")}
            onPress={() => setLanguageOpen(true)}
          />
          <MenuRow
            icon="volume-high-outline"
            title={t("settings.voice")}
            subtitle={
              language === "bisaya" && filipinoVoiceMissing
                ? t("settings.voiceHint")
                : t("settings.voiceSub")
            }
            onPress={() => toggleVoiceAlerts(!voiceAlerts)}
            right={
              <BrandSwitch value={voiceAlerts} onChange={toggleVoiceAlerts} />
            }
          />
          <MenuRow
            icon="log-out-outline"
            title={t("common.logout")}
            subtitle={t("profile.menu.logoutSub")}
            onPress={() => setLogoutOpen(true)}
          />
        </View>
      </View>

      {/* --- Personal info modal (opened from the "Personal info" menu row) --- */}
      <Modal
        visible={personalInfoOpen}
        transparent
        animationType="slide"
        onRequestClose={handleClosePersonalInfo}
      >
        <View style={styles.modalOverlay}>
          <View style={styles.personalInfoModalCard}>
            <View style={styles.personalInfoModalHeader}>
              <Text style={styles.modalTitle}>
                {t("profile.menu.personalInfo")}
              </Text>
              <Pressable
                onPress={handleClosePersonalInfo}
                style={({ pressed }) => [
                  styles.modalCloseBtn,
                  pressed && { opacity: 0.75 },
                ]}
              >
                <Ionicons name="close" size={18} color={T.slate600} />
              </Pressable>
            </View>

            <ScrollView
              style={{ maxHeight: 640 }}
              showsVerticalScrollIndicator={false}
            >
              {loading ? (
                <View style={styles.loadingRow}>
                  <ActivityIndicator size="small" color={T.green700} />
                  <Text style={styles.loadingText}>
                    {t("profile.loadingProfile")}
                  </Text>
                </View>
              ) : editingInfo ? (
                <View style={styles.infoList}>
                  <View style={styles.infoRow}>
                    <Text style={styles.infoLabel}>
                      {t("profile.field.name")}
                    </Text>
                    <Text style={styles.infoValue}>{profileName}</Text>
                  </View>
                  <View style={styles.infoRow}>
                    <Text style={styles.infoLabel}>
                      {t("profile.field.dob")}
                    </Text>
                    <Text style={styles.infoValue}>{profileDobLabel}</Text>
                  </View>
                  <View style={styles.infoRow}>
                    <Text style={styles.infoLabel}>{t("common.email")}</Text>
                    <Text style={styles.infoValue}>
                      {normalizeText(user?.email) || t("profile.notProvided")}
                    </Text>
                  </View>
                  <View style={styles.infoRow}>
                    <Text style={styles.infoLabel}>
                      {t("profile.field.sex")}
                    </Text>
                    <Text style={styles.infoValue}>
                      {normalizeText(user?.sex) || t("profile.notProvided")}
                    </Text>
                  </View>
                  <View style={styles.infoRow}>
                    <Text style={styles.infoLabel}>
                      {t("profile.field.address")}
                    </Text>
                    <Text style={styles.infoValue}>
                      {normalizeText(user?.address) || t("profile.notProvided")}
                    </Text>
                  </View>
                  <View style={styles.infoRow}>
                    <Text style={styles.infoLabel}>
                      {t("profile.field.type")}
                    </Text>
                    <Text style={styles.infoValue}>
                      {verificationTypeLabel}
                    </Text>
                  </View>
                  <View style={styles.fieldGroup}>
                    <Text style={styles.infoLabel}>
                      {t("profile.field.contactNumber")}
                    </Text>
                    <TextInput
                      value={form.contact_number}
                      onChangeText={(value) =>
                        updateForm(
                          "contact_number",
                          value.replace(/\D/g, "").slice(0, 11),
                        )
                      }
                      placeholder="09XXXXXXXXX"
                      placeholderTextColor="#9ca3af"
                      keyboardType="phone-pad"
                      maxLength={11}
                      style={styles.input}
                    />
                    <Text style={styles.helperText}>
                      {t("profile.helper.contactFormat")}
                    </Text>
                  </View>
                  <View style={styles.fieldGroup}>
                    <Text style={styles.infoLabel}>
                      {t("profile.field.occupation")}
                    </Text>
                    <TextInput
                      value={form.occupation}
                      onChangeText={(value) => updateForm("occupation", value)}
                      placeholder={t("profile.placeholder.occupation")}
                      placeholderTextColor="#9ca3af"
                      style={styles.input}
                    />
                  </View>
                  {/* PHIC is verified by staff, so the app only displays it. */}
                  <View style={styles.infoRow}>
                    <Text style={styles.infoLabel}>
                      {t("profile.field.phicNumber")}
                    </Text>
                    <Text style={styles.infoValue}>
                      {normalizeText(user?.philhealth_number) ||
                        t("profile.notProvided")}
                    </Text>
                  </View>
                  <View style={styles.fieldGroup}>
                    <Text style={styles.infoLabel}>
                      {t("profile.field.emergencyContact")}
                    </Text>
                    <TextInput
                      value={form.emergency_contact}
                      onChangeText={(value) =>
                        updateForm("emergency_contact", value)
                      }
                      placeholder={t("profile.placeholder.fullName")}
                      placeholderTextColor="#9ca3af"
                      style={styles.input}
                    />
                  </View>
                  <View style={styles.fieldGroup}>
                    <Text style={styles.infoLabel}>
                      {t("profile.field.emergencyContactNumber")}
                    </Text>
                    <TextInput
                      value={form.emergency_contact_number}
                      onChangeText={(value) =>
                        updateForm(
                          "emergency_contact_number",
                          value.replace(/\D/g, "").slice(0, 11),
                        )
                      }
                      placeholder="09XXXXXXXXX"
                      placeholderTextColor="#9ca3af"
                      keyboardType="phone-pad"
                      maxLength={11}
                      style={styles.input}
                    />
                    <Text style={styles.helperText}>
                      {t("profile.helper.emergencyContactFormat")}
                    </Text>
                  </View>
                  <View style={styles.actionRow}>
                    <Pressable
                      onPress={handleCancelEditing}
                      disabled={savingInfo}
                      style={({ pressed }) => [
                        styles.secondaryButton,
                        pressed && { opacity: 0.85 },
                      ]}
                    >
                      <Text style={styles.secondaryButtonText}>
                        {t("common.cancel")}
                      </Text>
                    </Pressable>
                    <Pressable
                      onPress={handleSavePersonalInfo}
                      disabled={savingInfo}
                      style={({ pressed }) => [
                        styles.primaryActionButton,
                        savingInfo && { opacity: 0.7 },
                        pressed && { opacity: 0.85 },
                      ]}
                    >
                      <Text style={styles.primaryButtonText}>
                        {savingInfo
                          ? t("common.saving")
                          : t("profile.saveChanges")}
                      </Text>
                    </Pressable>
                  </View>

                  {error ? (
                    <View
                      style={[styles.messageBadge, styles.messageBadgeError]}
                    >
                      <Ionicons
                        name="alert-circle"
                        size={14}
                        color={T.red700}
                      />
                      <Text
                        style={[styles.messageBadgeText, { color: T.red700 }]}
                      >
                        {error}
                      </Text>
                    </View>
                  ) : null}
                  {success ? (
                    <View
                      style={[styles.messageBadge, styles.messageBadgeSuccess]}
                    >
                      <Ionicons
                        name="checkmark-circle"
                        size={14}
                        color={T.green700}
                      />
                      <Text
                        style={[styles.messageBadgeText, { color: T.green700 }]}
                      >
                        {success}
                      </Text>
                    </View>
                  ) : null}
                </View>
              ) : (
                <View style={styles.infoList}>
                  <View style={styles.infoRow}>
                    <Text style={styles.infoLabel}>
                      {t("profile.field.name")}
                    </Text>
                    <Text style={styles.infoValue}>{profileName}</Text>
                  </View>
                  <View style={styles.infoRow}>
                    <Text style={styles.infoLabel}>
                      {t("profile.field.dob")}
                    </Text>
                    <Text style={styles.infoValue}>{profileDobLabel}</Text>
                  </View>
                  <View style={styles.infoRow}>
                    <Text style={styles.infoLabel}>{t("common.email")}</Text>
                    <Text style={styles.infoValue}>
                      {normalizeText(user?.email) || t("profile.notProvided")}
                    </Text>
                  </View>
                  <View style={styles.infoRow}>
                    <Text style={styles.infoLabel}>
                      {t("profile.field.sex")}
                    </Text>
                    <Text style={styles.infoValue}>
                      {normalizeText(user?.sex) || t("profile.notProvided")}
                    </Text>
                  </View>
                  <View style={styles.infoRow}>
                    <Text style={styles.infoLabel}>
                      {t("profile.field.address")}
                    </Text>
                    <Text style={styles.infoValue}>
                      {normalizeText(user?.address) || t("profile.notProvided")}
                    </Text>
                  </View>
                  <View style={styles.infoRow}>
                    <Text style={styles.infoLabel}>
                      {t("profile.field.contactNumber")}
                    </Text>
                    <Text style={styles.infoValue}>
                      {normalizeText(user?.contact_number) ||
                        t("profile.notProvided")}
                    </Text>
                  </View>
                  <View style={styles.infoRow}>
                    <Text style={styles.infoLabel}>
                      {t("profile.field.occupation")}
                    </Text>
                    <Text style={styles.infoValue}>
                      {normalizeText(user?.occupation) ||
                        t("profile.notProvided")}
                    </Text>
                  </View>
                  {/* PHIC is verified by staff, so the app only displays it. */}
                  <View style={styles.infoRow}>
                    <Text style={styles.infoLabel}>
                      {t("profile.field.phicNumber")}
                    </Text>
                    <Text style={styles.infoValue}>
                      {normalizeText(user?.philhealth_number) ||
                        t("profile.notProvided")}
                    </Text>
                  </View>
                  <View style={styles.infoRow}>
                    <Text style={styles.infoLabel}>
                      {t("profile.field.emergencyContact")}
                    </Text>
                    <Text style={styles.infoValue}>
                      {normalizeText(user?.emergency_contact) ||
                        t("profile.notProvided")}
                    </Text>
                  </View>
                  <View style={styles.infoRow}>
                    <Text style={styles.infoLabel}>
                      {t("profile.field.emergencyContactNumber")}
                    </Text>
                    <Text style={styles.infoValue}>
                      {normalizeText(user?.emergency_contact_number) ||
                        t("profile.notProvided")}
                    </Text>
                  </View>
                  <View style={styles.infoRow}>
                    <Text style={styles.infoLabel}>
                      {t("profile.field.type")}
                    </Text>
                    <Text style={styles.infoValue}>
                      {verificationTypeLabel}
                    </Text>
                  </View>
                  <Pressable
                    onPress={handleStartEditing}
                    style={({ pressed }) => [
                      styles.primaryButton,
                      pressed && { opacity: 0.85 },
                    ]}
                  >
                    <Text style={styles.primaryButtonText}>
                      {t("profile.editProfileInfo")}
                    </Text>
                  </Pressable>

                  {error ? (
                    <View
                      style={[styles.messageBadge, styles.messageBadgeError]}
                    >
                      <Ionicons
                        name="alert-circle"
                        size={14}
                        color={T.red700}
                      />
                      <Text
                        style={[styles.messageBadgeText, { color: T.red700 }]}
                      >
                        {error}
                      </Text>
                    </View>
                  ) : null}
                  {success ? (
                    <View
                      style={[styles.messageBadge, styles.messageBadgeSuccess]}
                    >
                      <Ionicons
                        name="checkmark-circle"
                        size={14}
                        color={T.green700}
                      />
                      <Text
                        style={[styles.messageBadgeText, { color: T.green700 }]}
                      >
                        {success}
                      </Text>
                    </View>
                  ) : null}
                </View>
              )}
            </ScrollView>
          </View>
        </View>
      </Modal>

      <LanguagePickerModal
        visible={languageOpen}
        onClose={() => setLanguageOpen(false)}
      />

      <Modal
        visible={logoutOpen}
        transparent
        animationType="fade"
        onRequestClose={() => setLogoutOpen(false)}
      >
        <View style={styles.modalOverlay}>
          <View style={styles.modalCard}>
            <Text style={styles.modalTitle}>
              {t("profile.logoutModal.title")}
            </Text>
            <Text style={styles.modalText}>
              {t("profile.logoutModal.text")}
            </Text>
            <View style={styles.modalActions}>
              <Pressable
                onPress={() => setLogoutOpen(false)}
                disabled={loggingOut}
                style={({ pressed }) => [
                  styles.modalSecondaryButton,
                  pressed && { opacity: 0.85 },
                ]}
              >
                <Text style={styles.modalSecondaryButtonText}>
                  {t("common.cancel")}
                </Text>
              </Pressable>
              <Pressable
                onPress={performLogout}
                disabled={loggingOut}
                style={({ pressed }) => [
                  styles.modalDangerButton,
                  loggingOut && { opacity: 0.7 },
                  pressed && { opacity: 0.85 },
                ]}
              >
                <Text style={styles.modalDangerButtonText}>
                  {loggingOut ? t("common.loggingOut") : t("common.logout")}
                </Text>
              </Pressable>
            </View>
          </View>
        </View>
      </Modal>
    </AppScreen>
  );
}

const styles = StyleSheet.create({
  // ── Header (AppScreen shell, same as the dashboard) ──
  headerRow: {
    flexDirection: "row",
    alignItems: "flex-start",
    justifyContent: "space-between",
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
  headerTitle: {
    fontSize: 30,
    fontWeight: "800",
    fontFamily: "serif",
    color: T.white,
    letterSpacing: 0.2,
    lineHeight: 34,
  },
  subtitle: { marginTop: 4, fontSize: 12, color: "rgba(255,255,255,0.78)" },

  // AppScreen owns the sheet padding; this only adds the card rhythm.
  content: { paddingBottom: 32, gap: 14 },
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
  messageBadgeText: {
    flex: 1,
    fontSize: 12,
    fontWeight: "600",
    lineHeight: 17,
  },
  heroCard: {
    backgroundColor: T.white,
    borderRadius: 22,
    borderWidth: 1,
    borderColor: T.slate200,
    padding: 20,
    alignItems: "center",
    shadowColor: T.slate900,
    shadowOpacity: 0.05,
    shadowOffset: { width: 0, height: 2 },
    shadowRadius: 8,
    elevation: 2,
  },
  avatarWrap: {
    width: 104,
    height: 104,
    borderRadius: 52,
    backgroundColor: "rgba(6,182,212,0.12)",
    alignItems: "center",
    justifyContent: "center",
    overflow: "hidden",
    marginBottom: 14,
  },
  avatarImage: {
    width: "100%",
    height: "100%",
  },
  avatarInitials: {
    fontSize: 28,
    fontWeight: "800",
    color: T.green700,
  },
  profileName: {
    fontSize: 20,
    fontWeight: "800",
    color: T.slate900,
    textAlign: "center",
    marginBottom: 4,
  },
  profileSubtext: {
    fontSize: 13,
    color: T.slate500,
    textAlign: "center",
    marginBottom: 14,
  },

  // --- Added: menu list (replaces the old Personal info card and the
  // Medical Background / Verify / Logout buttons) ---
  menuList: {
    gap: 10,
  },
  menuRow: {
    flexDirection: "row",
    alignItems: "center",
    gap: 14,
    backgroundColor: T.white,
    borderRadius: 18,
    borderWidth: 1,
    borderColor: T.slate200,
    paddingHorizontal: 16,
    paddingVertical: 14,
    shadowColor: T.slate900,
    shadowOpacity: 0.04,
    shadowOffset: { width: 0, height: 2 },
    shadowRadius: 6,
    elevation: 1,
  },
  menuIconWrap: {
    width: 44,
    height: 44,
    borderRadius: 14,
    backgroundColor: "rgba(6,182,212,0.1)",
    alignItems: "center",
    justifyContent: "center",
    flexShrink: 0,
  },
  menuTextWrap: {
    flex: 1,
  },
  brandSwitchTrack: {
    width: 46,
    height: 26,
    borderRadius: 13,
    padding: 3,
    justifyContent: "center",
    flexShrink: 0,
  },
  brandSwitchThumb: {
    width: 20,
    height: 20,
    borderRadius: 10,
    backgroundColor: T.white,
    shadowColor: "#000000",
    shadowOpacity: 0.18,
    shadowOffset: { width: 0, height: 1 },
    shadowRadius: 2,
    elevation: 2,
  },
  menuTitle: {
    fontSize: 15,
    fontWeight: "700",
    color: T.slate800,
    marginBottom: 2,
  },
  menuSubtitle: {
    fontSize: 11,
    color: T.slate500,
    lineHeight: 15,
  },

  cardHeader: {
    flexDirection: "row",
    alignItems: "flex-start",
    gap: 12,
    marginBottom: 14,
  },
  iconWrap: {
    width: 42,
    height: 42,
    borderRadius: 14,
    backgroundColor: "rgba(6,182,212,0.1)",
    alignItems: "center",
    justifyContent: "center",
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

  cardHeaderText: {
    flex: 1,
  },
  cardTitle: {
    fontSize: 16,
    fontWeight: "700",
    color: T.slate800,
    marginBottom: 4,
  },
  cardText: {
    fontSize: 12,
    lineHeight: 18,
    color: T.slate500,
  },
  loadingRow: {
    flexDirection: "row",
    alignItems: "center",
    gap: 10,
    paddingVertical: 20,
  },
  loadingText: {
    fontSize: 12,
    color: T.slate600,
  },
  infoList: {
    gap: 10,
  },
  fieldGroup: {
    gap: 6,
  },
  infoRow: {
    borderRadius: 14,
    borderWidth: 1,
    borderColor: T.slate200,
    backgroundColor: T.slate50,
    padding: 12,
  },
  infoLabel: {
    fontSize: 11,
    fontWeight: "700",
    textTransform: "uppercase",
    color: T.slate500,
    marginBottom: 4,
  },
  infoValue: {
    fontSize: 13,
    lineHeight: 18,
    color: T.slate800,
  },
  input: {
    borderRadius: 14,
    borderWidth: 1,
    borderColor: T.slate200,
    backgroundColor: T.white,
    paddingHorizontal: 12,
    paddingVertical: 11,
    fontSize: 13,
    color: T.slate800,
  },
  helperText: {
    fontSize: 11,
    color: T.slate500,
  },
  actionRow: {
    flexDirection: "row",
    gap: 10,
  },
  primaryButton: {
    width: "100%",
    borderRadius: 14,
    backgroundColor: T.green700,
    paddingVertical: 12,
    alignItems: "center",
    justifyContent: "center",
  },
  primaryButtonText: {
    fontSize: 13,
    fontWeight: "700",
    color: T.white,
    textAlign: "center",
  },
  primaryActionButton: {
    flex: 1,
    borderRadius: 14,
    backgroundColor: T.green700,
    paddingVertical: 12,
    alignItems: "center",
    justifyContent: "center",
  },
  secondaryButton: {
    flex: 1,
    borderRadius: 14,
    borderWidth: 1,
    borderColor: T.slate200,
    backgroundColor: T.white,
    paddingVertical: 12,
    alignItems: "center",
    justifyContent: "center",
  },
  secondaryButtonText: {
    fontSize: 13,
    fontWeight: "700",
    color: T.slate700,
  },

  modalOverlay: {
    flex: 1,
    backgroundColor: "rgba(15,23,42,0.45)",
    alignItems: "center",
    justifyContent: "center",
    padding: 20,
  },
  modalCard: {
    width: "100%",
    maxWidth: 360,
    borderRadius: 20,
    backgroundColor: T.white,
    padding: 20,
  },
  // --- Added: Personal info modal card (taller, scrollable) ---
  personalInfoModalCard: {
    width: "100%",
    maxWidth: 420,
    maxHeight: "92%",
    minHeight: "70%",
    borderRadius: 20,
    backgroundColor: T.white,
    padding: 20,
  },
  personalInfoModalHeader: {
    flexDirection: "row",
    alignItems: "center",
    justifyContent: "space-between",
    marginBottom: 14,
  },
  modalCloseBtn: {
    width: 30,
    height: 30,
    borderRadius: 15,
    backgroundColor: T.slate50,
    alignItems: "center",
    justifyContent: "center",
  },
  modalTitle: {
    fontSize: 18,
    fontWeight: "800",
    color: T.slate900,
    marginBottom: 8,
  },
  modalText: {
    fontSize: 13,
    lineHeight: 19,
    color: T.slate600,
    marginBottom: 18,
  },
  modalActions: {
    flexDirection: "row",
    gap: 10,
  },
  modalSecondaryButton: {
    flex: 1,
    borderRadius: 14,
    borderWidth: 1,
    borderColor: T.slate200,
    backgroundColor: T.white,
    paddingVertical: 12,
    alignItems: "center",
    justifyContent: "center",
  },
  modalSecondaryButtonText: {
    fontSize: 13,
    fontWeight: "700",
    color: T.slate700,
  },
  modalDangerButton: {
    flex: 1,
    borderRadius: 14,
    backgroundColor: T.red700,
    paddingVertical: 12,
    alignItems: "center",
    justifyContent: "center",
  },
  modalDangerButtonText: {
    fontSize: 13,
    fontWeight: "700",
    color: T.white,
  },
});
