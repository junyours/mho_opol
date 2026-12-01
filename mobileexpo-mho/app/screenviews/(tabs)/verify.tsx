import React, { useEffect, useMemo, useState, useRef } from "react";
import {
  View,
  Text,
  StyleSheet,
  Pressable,
  ActivityIndicator,
  Animated,
  Image,
  Platform,
  Modal,
} from "react-native";
import AppScreen, { LOGO_SOURCE } from "@/components/AppScreen";
import { useRouter } from "expo-router";
import { Ionicons } from "@expo/vector-icons";
// @ts-ignore
import * as DocumentPicker from "expo-document-picker";
import { persistCurrentUser } from "@/lib/auth-storage";
import { API_BASE_URL } from "@/lib/api";
import { postFormData, putFormData } from "@/lib/form-upload";
import { useI18n } from "@/lib/i18n";

// ─── Design Tokens ───────────────────────────────────────────────────────────
const T = {
  green400: "#4ade80",
  green500: "#22c55e",
  green600: "#16A34A",
  green700: "#15803D",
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

type VerificationType = "none" | "senior" | "pwd" | "pregnant" | "hinterlands";

type VerificationRequest = {
  verification_id: number;
  type: VerificationType | null;
  status: "pending" | "approved" | "rejected";
  document_path: string | null;
  document_url?: string | null;
  remarks: string | null;
  verified_at: string | null;
};

type PickedDoc = {
  uri: string;
  name: string;
  mimeType: string;
  file?: File | null;
};

// ─── Animated Card ────────────────────────────────────────────────────────────
function AnimatedCard({
  children,
  delay = 0,
  style,
}: {
  children: React.ReactNode;
  delay?: number;
  style?: any;
}) {
  const anim = useRef(new Animated.Value(0)).current;
  useEffect(() => {
    Animated.timing(anim, {
      toValue: 1,
      duration: 480,
      delay,
      useNativeDriver: true,
    }).start();
  }, []);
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

function fileNameFromPath(value: string | null | undefined): string {
  const raw = typeof value === "string" ? value.trim() : "";
  if (!raw) return "Uploaded document";
  const normalized = raw.split("?")[0];
  const parts = normalized.split("/");
  return parts[parts.length - 1] || "Uploaded document";
}

function isImageLike(value: string | null | undefined): boolean {
  const raw = typeof value === "string" ? value.trim().toLowerCase() : "";
  if (!raw) return false;
  return (
    raw.startsWith("image/") ||
    /\.(png|jpe?g|gif|webp|bmp|svg|avif)$/i.test(raw)
  );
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
  return new File([blob], name || "verification-document", {
    type: mimeType || blob.type || "application/octet-stream",
  });
}

export default function PatientVerificationScreen() {
  const router = useRouter();
  const { t } = useI18n();

  // Short label, used by the picker and the history list ("Senior").
  const typeLabel = (value: VerificationType) =>
    value === "pwd"
      ? t("verify.type.pwd")
      : value === "senior"
        ? t("verify.type.senior")
        : value === "pregnant"
          ? t("verify.type.pregnant")
          : value === "hinterlands"
            ? t("verify.type.hinterlands")
            : t("verify.type.none");

  // Full label, used when naming an approved type ("Senior Citizen").
  const verificationTypeLabel = (value: VerificationType) =>
    value === "pwd"
      ? t("verify.type.pwd")
      : value === "senior"
        ? t("verify.type.seniorFull")
        : value === "pregnant"
          ? t("verify.type.pregnant")
          : value === "hinterlands"
            ? t("verify.type.hinterlands")
            : t("verify.type.verifiedPatient");

  const isOnboarding = Boolean(
    (globalThis as any)?.currentUser?.is_first_login,
  );
  const [loading, setLoading] = useState(false);
  const [submitting, setSubmitting] = useState(false);
  const [verificationType, setVerificationType] =
    useState<VerificationType>("none");
  const [verificationDoc, setVerificationDoc] = useState<PickedDoc | null>(
    null,
  );
  const [verificationItems, setVerificationItems] = useState<
    VerificationRequest[]
  >([]);
  const [error, setError] = useState("");
  const [success, setSuccess] = useState("");
  const [typeMenuOpen, setTypeMenuOpen] = useState(false);
  const [confirmOverwriteOpen, setConfirmOverwriteOpen] = useState(false);
  const [submittedDocPreview, setSubmittedDocPreview] =
    useState<PickedDoc | null>(null);
  const [existingDocUrl, setExistingDocUrl] = useState<string | null>(null);
  const [existingDocIsImage, setExistingDocIsImage] = useState(false);

  const latestRejected = useMemo(() => {
    return verificationItems.find((v) => v.status === "rejected");
  }, [verificationItems]);
  // An approved request is what a new submission would overwrite.
  const approvedType = useMemo(() => {
    const approved = verificationItems.find((v) => v.status === "approved");
    return approved ? approved.type : null;
  }, [verificationItems]);
  const approvedTypeLabel = approvedType
    ? verificationTypeLabel(approvedType)
    : null;
  // Named form for the "already verified" notice. An identity-only approval
  // ("none") has no patient type to name, so the notice drops the "as X" part.
  const approvedTypeName =
    approvedType && approvedType !== "none"
      ? verificationTypeLabel(approvedType)
      : "";
  const latestDocumentItem = useMemo(() => {
    return verificationItems.find((v) => !!v.document_path);
  }, [verificationItems]);
  // A request created at the front desk already carries the patient type, so
  // the patient only has to attach the ID instead of choosing a type again.
  const preselectedPending = useMemo(() => {
    return (
      verificationItems.find((v) => v.status === "pending" && !!v.type) ?? null
    );
  }, [verificationItems]);
  const pendingAwaitingReview = useMemo(() => {
    return verificationItems.some(
      (v) => v.status === "pending" && !!v.document_path,
    );
  }, [verificationItems]);

  useEffect(() => {
    if (preselectedPending?.type) {
      setVerificationType(preselectedPending.type);
    }
  }, [preselectedPending]);

  useEffect(() => {
    let cancelled = false;

    async function loadVerifications() {
      setLoading(true);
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

        // The server caps how often this list may be re-read, so a throttled
        // attempt says so rather than appearing to do nothing.
        if (response.status === 429) {
          if (!cancelled) setError(t("verify.err.tooManyRefreshes"));
          return;
        }

        if (!response.ok) return;

        const list: VerificationRequest[] = Array.isArray((data as any)?.data)
          ? (data as any).data
          : Array.isArray(data)
            ? data
            : [];

        if (!cancelled) setVerificationItems(list);
      } finally {
        if (!cancelled) setLoading(false);
      }
    }

    loadVerifications();
    return () => {
      cancelled = true;
    };
  }, []);

  useEffect(() => {
    if (latestDocumentItem?.document_path) {
      const ext =
        (latestDocumentItem.document_path ?? "")
          .split(".")
          .pop()
          ?.toLowerCase() ?? "";
      const isImg = ["jpg", "jpeg", "png", "gif", "webp", "bmp"].includes(ext);
      const token = (globalThis as any)?.apiToken as string | undefined;
      if (isImg && token) {
        setExistingDocUrl(
          `${API_BASE_URL}/patient-verifications/${latestDocumentItem.verification_id}/document`,
        );
        setExistingDocIsImage(true);
      } else {
        setExistingDocUrl(null);
        setExistingDocIsImage(false);
      }
    } else {
      setExistingDocUrl(null);
      setExistingDocIsImage(false);
    }
  }, [latestDocumentItem]);

  async function handlePickDoc() {
    setError("");
    setSuccess("");
    try {
      const result = await DocumentPicker.getDocumentAsync({
        type: [
          "image/*",
          "application/pdf",
          "application/msword",
          "application/vnd.openxmlformats-officedocument.wordprocessingml.document",
        ],
        copyToCacheDirectory: true,
        multiple: false,
      });

      if (result.canceled) return;
      const asset =
        result.assets && result.assets.length ? result.assets[0] : null;
      if (!asset) {
        setError(t("verify.err.unableReadDoc"));
        return;
      }

      setVerificationDoc({
        uri: asset.uri,
        name: asset.name,
        mimeType: asset.mimeType ?? "application/octet-stream",
        file: (asset as any).file instanceof File ? (asset as any).file : null,
      });
      setSubmittedDocPreview(null);
    } catch {
      setError(t("verify.err.unablePickDoc"));
    }
  }

  function handleSubmit() {
    if (!verificationDoc) {
      setError(t("verify.err.uploadFirst"));
      return;
    }
    // Submitting while already approved replaces that approval, so ask first.
    // Completing a request the front desk already started is not an overwrite.
    if (approvedType && !preselectedPending) {
      setError("");
      setSuccess("");
      setConfirmOverwriteOpen(true);
      return;
    }

    void submitVerification();
  }

  function handleConfirmOverwrite() {
    setConfirmOverwriteOpen(false);
    void submitVerification();
  }

  async function submitVerification() {
    setError("");
    setSuccess("");
    setSubmitting(true);

    try {
      const token = (globalThis as any)?.apiToken as string | undefined;
      if (!token) {
        setError(t("common.loginAgain"));
        return;
      }

      const pickedDoc = verificationDoc;
      if (!pickedDoc) {
        setError(t("verify.err.uploadFirst"));
        return;
      }

      const formData = new FormData();
      // A pending request keeps the type the front desk chose; the patient is
      // only contributing the supporting document.
      const pendingTarget =
        verificationItems.find((v) => v.status === "pending") ?? null;
      formData.append("type", pendingTarget?.type || verificationType);
      if (Platform.OS === "web") {
        const webFile = await ensureWebFile(
          pickedDoc.uri,
          pickedDoc.name,
          pickedDoc.mimeType,
          pickedDoc.file,
        );
        formData.append("document", webFile, webFile.name);
      } else {
        // React Native's own networking understands this local-file part;
        // postFormData() explains why the request cannot go through `fetch`.
        formData.append("document", {
          uri: pickedDoc.uri,
          name: pickedDoc.name,
          type: pickedDoc.mimeType,
        } as any);
      }

      const result = pendingTarget
        ? await putFormData(
            `${API_BASE_URL}/patient-verifications/${pendingTarget.verification_id}`,
            formData,
            token,
          )
        : await postFormData(
            `${API_BASE_URL}/patient-verifications`,
            formData,
            token,
          );
      const data = result.data;
      if (!result.ok) {
        const validationMessage =
          data?.errors && typeof data.errors === "object"
            ? Object.values(data.errors).flat().filter(Boolean).join(" ")
            : "";
        setError(
          validationMessage || data?.message || t("verify.err.submitFailed"),
        );
        return;
      }

      setSuccess(t("verify.notice.submitted"));
      setSubmittedDocPreview(pickedDoc);
      setVerificationDoc(null);
      setVerificationType("none");
      setTypeMenuOpen(false);

      // Best-effort housekeeping. The upload already succeeded (HTTP ok), so a
      // failure here (list refresh or local secure storage) must not be shown
      // as a failed submission.
      try {
        const refreshed = await fetch(
          `${API_BASE_URL}/patient-verifications?per_page=10`,
          {
            headers: {
              Accept: "application/json",
              Authorization: `Bearer ${token}`,
            },
          },
        );
        const refreshedData = await refreshed.json().catch(() => ({}));
        setVerificationItems(
          Array.isArray(refreshedData?.data) ? refreshedData.data : [],
        );

        const nextUser = {
          ...(globalThis as any)?.currentUser,
          has_pending_verification: true,
        };
        await persistCurrentUser(nextUser);
      } catch (e) {
        console.warn("Post-submit refresh failed", e);
      }

      if (isOnboarding) {
        router.replace("/screenviews/aut-landing/pending-approval" as any);
      }
    } catch (e) {
      const detail = e instanceof Error ? e.message : String(e);
      setError(t("verify.err.reachServer", { url: API_BASE_URL, detail }));
    } finally {
      setSubmitting(false);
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
            Patient Portal
          </Text>
        </View>
        <Text style={styles.headerTitle}>{t("verify.title")}</Text>
        <Text style={styles.headerGreeting}>
          {isOnboarding
            ? t("verify.headerGreetingOnboarding")
            : t("verify.headerGreetingDefault")}
        </Text>
      </View>
      <Pressable
        style={({ pressed }) => [
          styles.headerBtn,
          pressed && { opacity: 0.85 },
        ]}
        onPress={() =>
          router.navigate(
            isOnboarding
              ? "/screenviews/medical-bg"
              : ("/screenviews/profile" as any),
          )
        }
      >
        <Text style={styles.headerBtnText}>{t("common.back")}</Text>
      </Pressable>
    </View>
  );

  return (
    // AppScreen owns the safe area, the green header and the scrolling sheet -
    // the same shell the dashboard uses.
    <AppScreen header={headerContent}>
      <View style={styles.contentSurface}>
        {latestRejected && (
          <AnimatedCard delay={50} style={styles.remarksCard}>
            <View style={styles.remarksHeader}>
              <Ionicons name="warning-outline" size={20} color={T.red700} />
              <Text style={styles.remarksTitle}>
                {t("verify.remarks.title")}
              </Text>
            </View>
            <Text style={styles.remarksText}>
              {latestRejected.remarks || t("verify.remarks.fallback")}
            </Text>
          </AnimatedCard>
        )}

        {/* Permanent while an approval stands: a new request replaces the
              approved one and has to be reviewed again from scratch. */}
        {approvedType ? (
          <View style={[styles.messageBadge, styles.messageBadgeWarning]}>
            <Ionicons name="shield-checkmark" size={14} color={T.amber700} />
            <Text style={[styles.messageBadgeText, { color: T.amber700 }]}>
              {approvedTypeName
                ? t("verify.badge.verifiedAs", { type: approvedTypeName })
                : t("verify.badge.verified")}
            </Text>
          </View>
        ) : null}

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

        <AnimatedCard delay={100} style={styles.sectionCard}>
          <View style={styles.sectionHeader}>
            <View style={styles.sectionBadge}>
              <Text style={styles.sectionBadgeText}>Step 1</Text>
            </View>
            <Text style={styles.sectionTitle}>{t("verify.step1.title")}</Text>
          </View>
          <View style={styles.sectionBody}>
            <Text style={styles.fieldHint}>{t("verify.step1.hint")}</Text>
            {preselectedPending ? (
              <View style={[styles.messageBadge, styles.messageBadgeWarning]}>
                <Ionicons
                  name="information-circle"
                  size={14}
                  color={T.amber700}
                />
                <Text style={[styles.messageBadgeText, { color: T.amber700 }]}>
                  {t("verify.badge.preselectedType", {
                    type: typeLabel(preselectedPending.type || "none"),
                  })}
                </Text>
              </View>
            ) : null}
            <Pressable
              onPress={() => {
                if (!preselectedPending) {
                  setTypeMenuOpen((current) => !current);
                }
              }}
              disabled={!!preselectedPending}
              style={({ pressed }) => [
                styles.dropdownTrigger,
                typeMenuOpen && styles.dropdownTriggerActive,
                pressed && { opacity: 0.9 },
              ]}
            >
              <Text style={styles.dropdownTriggerText}>
                {typeLabel(verificationType)}
              </Text>
              {preselectedPending ? (
                <Ionicons
                  name="lock-closed-outline"
                  size={16}
                  color={T.slate400}
                />
              ) : (
                <Ionicons
                  name={
                    typeMenuOpen ? "chevron-up-outline" : "chevron-down-outline"
                  }
                  size={18}
                  color={T.slate600}
                />
              )}
            </Pressable>
            {typeMenuOpen && !preselectedPending ? (
              <View style={styles.dropdownMenu}>
                {(
                  ["none", "pwd", "pregnant", "senior", "hinterlands"] as const
                ).map((option) => (
                  <Pressable
                    key={option}
                    onPress={() => {
                      setVerificationType(option);
                      setTypeMenuOpen(false);
                    }}
                    style={({ pressed }) => [
                      styles.dropdownItem,
                      verificationType === option && styles.dropdownItemActive,
                      pressed && { opacity: 0.9 },
                    ]}
                  >
                    <Text
                      style={[
                        styles.dropdownItemText,
                        verificationType === option &&
                          styles.dropdownItemTextActive,
                      ]}
                    >
                      {typeLabel(option)}
                    </Text>
                    {verificationType === option ? (
                      <Ionicons
                        name="checkmark-outline"
                        size={18}
                        color={T.green700}
                      />
                    ) : null}
                  </Pressable>
                ))}
              </View>
            ) : null}
          </View>
        </AnimatedCard>

        <AnimatedCard delay={150} style={styles.sectionCard}>
          <View style={styles.sectionHeader}>
            <View style={styles.sectionBadge}>
              <Text style={styles.sectionBadgeText}>Step 2</Text>
            </View>
            <Text style={styles.sectionTitle}>{t("verify.step2.title")}</Text>
          </View>
          <View style={styles.sectionBody}>
            <Text style={styles.uploadHint}>{t("verify.step2.hint")}</Text>
            <Pressable
              onPress={handlePickDoc}
              style={({ pressed }) => [
                styles.uploadBox,
                verificationDoc && styles.uploadBoxActive,
                pressed && { opacity: 0.85 },
              ]}
            >
              <Ionicons
                name={
                  verificationDoc ? "document-attach" : "cloud-upload-outline"
                }
                size={32}
                color={verificationDoc ? T.green700 : T.slate400}
              />
              <Text
                style={[
                  styles.uploadBoxText,
                  verificationDoc && styles.uploadBoxTextActive,
                ]}
                numberOfLines={1}
                ellipsizeMode="tail"
              >
                {verificationDoc
                  ? verificationDoc.name
                  : t("verify.upload.tap")}
              </Text>
              <Text style={styles.uploadBoxSub}>
                {t("verify.upload.supports")}
              </Text>
            </Pressable>
            {verificationDoc ? (
              <View style={styles.documentPreviewCard}>
                <Text style={styles.documentPreviewTitle}>
                  {t("verify.preview.selected")}
                </Text>
                {isImageLike(verificationDoc.mimeType) ? (
                  <Image
                    source={{ uri: verificationDoc.uri }}
                    style={styles.documentPreviewImage}
                    resizeMode="cover"
                  />
                ) : (
                  <View style={styles.documentPreviewFile}>
                    <Ionicons
                      name="document-text-outline"
                      size={22}
                      color={T.green700}
                    />
                    <Text style={styles.documentPreviewName}>
                      {verificationDoc.name}
                    </Text>
                  </View>
                )}
                <Text style={styles.documentPreviewMeta}>
                  {t("verify.preview.ready")}
                </Text>
              </View>
            ) : submittedDocPreview ? (
              <View style={styles.documentPreviewCard}>
                <Text style={styles.documentPreviewTitle}>
                  {t("verify.preview.latest")}
                </Text>
                {isImageLike(submittedDocPreview.mimeType) ? (
                  <Image
                    source={{ uri: submittedDocPreview.uri }}
                    style={styles.documentPreviewImage}
                    resizeMode="cover"
                  />
                ) : (
                  <View style={styles.documentPreviewFile}>
                    <Ionicons
                      name="document-outline"
                      size={22}
                      color={T.green700}
                    />
                    <Text
                      style={styles.documentPreviewName}
                      numberOfLines={1}
                      ellipsizeMode="tail"
                    >
                      {submittedDocPreview.name}
                    </Text>
                  </View>
                )}
                <Text style={styles.documentPreviewMeta}>
                  {t("verify.preview.uploadedThisSession")}
                </Text>
              </View>
            ) : latestDocumentItem?.document_path ? (
              <View style={styles.documentPreviewCard}>
                <Text style={styles.documentPreviewTitle}>
                  {t("verify.preview.current")}
                </Text>
                {existingDocIsImage && existingDocUrl ? (
                  <Image
                    source={{
                      uri: existingDocUrl,
                      headers: {
                        Authorization: `Bearer ${(globalThis as any)?.apiToken}`,
                      },
                    }}
                    style={styles.documentPreviewImage}
                    resizeMode="cover"
                  />
                ) : (
                  <View style={styles.documentPreviewFile}>
                    <Ionicons
                      name="document-attach-outline"
                      size={22}
                      color={T.green700}
                    />
                    <Text
                      style={styles.documentPreviewName}
                      numberOfLines={1}
                      ellipsizeMode="tail"
                    >
                      {fileNameFromPath(latestDocumentItem.document_path)}
                    </Text>
                  </View>
                )}
                <Text style={styles.documentPreviewMeta}>
                  {latestDocumentItem.status === "pending"
                    ? t("verify.preview.pendingReview")
                    : t("verify.preview.status", {
                        status: latestDocumentItem.status,
                      })}
                </Text>
              </View>
            ) : null}
          </View>
        </AnimatedCard>

        <AnimatedCard delay={200} style={styles.actionSection}>
          <Pressable
            onPress={handleSubmit}
            disabled={submitting || loading || pendingAwaitingReview}
            style={({ pressed }) => [
              styles.submitBtn,
              (submitting || loading || pendingAwaitingReview) &&
                styles.submitBtnDisabled,
              pressed && { opacity: 0.85 },
            ]}
          >
            {submitting ? (
              <ActivityIndicator color={T.white} size="small" />
            ) : (
              <>
                <Text style={styles.submitBtnText}>
                  {pendingAwaitingReview
                    ? t("verify.submit.pending")
                    : isOnboarding
                      ? t("verify.submit.submit")
                      : t("verify.submit.submitVerification")}
                </Text>
                <Ionicons
                  name={pendingAwaitingReview ? "hourglass-outline" : "send"}
                  size={18}
                  color={T.white}
                />
              </>
            )}
          </Pressable>
          {pendingAwaitingReview ? (
            <Text style={styles.pendingNotice}>
              {t("verify.submit.waitNotice")}
            </Text>
          ) : null}
        </AnimatedCard>

        <AnimatedCard delay={250} style={styles.sectionCard}>
          <View style={styles.sectionHeader}>
            <View style={styles.sectionBadge}>
              <Text style={styles.sectionBadgeText}>
                {t("verify.history.badge")}
              </Text>
            </View>
            <Text style={styles.sectionTitle}>{t("verify.history.title")}</Text>
          </View>
          <View style={styles.sectionBody}>
            {loading ? (
              <ActivityIndicator style={{ margin: 20 }} color={T.green700} />
            ) : verificationItems.length === 0 ? (
              <Text style={styles.emptyText}>{t("verify.history.empty")}</Text>
            ) : (
              verificationItems.map((v, i) => (
                <View
                  key={v.verification_id}
                  style={[
                    styles.historyRow,
                    i === verificationItems.length - 1 && {
                      borderBottomWidth: 0,
                    },
                  ]}
                >
                  <View style={styles.historyIcon}>
                    <Ionicons
                      name={
                        v.status === "approved"
                          ? "checkmark-circle"
                          : v.status === "rejected"
                            ? "close-circle"
                            : "time"
                      }
                      size={20}
                      color={
                        v.status === "approved"
                          ? T.green700
                          : v.status === "rejected"
                            ? T.red700
                            : T.amber700
                      }
                    />
                  </View>
                  <View style={styles.historyMain}>
                    <Text style={styles.historyTitle}>
                      {v.type
                        ? verificationTypeLabel(v.type)
                        : t("verify.type.none")}
                    </Text>
                    <Text style={styles.historyStatus}>
                      {v.status.toUpperCase()}
                    </Text>
                    {v.document_path ? (
                      <Text
                        style={styles.historyDocName}
                        numberOfLines={1}
                        ellipsizeMode="tail"
                      >
                        {fileNameFromPath(v.document_path)}
                      </Text>
                    ) : null}
                  </View>
                  <Text style={styles.historyDate}>
                    {v.verified_at
                      ? new Date(v.verified_at).toLocaleDateString()
                      : t("verify.history.pending")}
                  </Text>
                </View>
              ))
            )}
          </View>
        </AnimatedCard>
      </View>

      <Modal
        visible={confirmOverwriteOpen}
        transparent
        animationType="fade"
        onRequestClose={() => setConfirmOverwriteOpen(false)}
      >
        <View style={styles.modalBackdrop}>
          <View style={styles.modalCard}>
            <View style={styles.modalIconWrap}>
              <Ionicons name="shield-checkmark" size={26} color={T.amber700} />
            </View>
            <Text style={styles.modalTitle}>{t("verify.modal.title")}</Text>
            <Text style={styles.modalText}>
              {t("verify.modal.text", {
                type: approvedTypeLabel ?? t("verify.type.verifiedPatient"),
              })}
            </Text>
            <View style={styles.modalActions}>
              <Pressable
                onPress={() => setConfirmOverwriteOpen(false)}
                style={({ pressed }) => [
                  styles.modalCancelBtn,
                  pressed && { opacity: 0.85 },
                ]}
              >
                <Text style={styles.modalCancelText}>
                  {t("verify.modal.cancel")}
                </Text>
              </Pressable>
              <Pressable
                onPress={handleConfirmOverwrite}
                style={({ pressed }) => [
                  styles.modalConfirmBtn,
                  pressed && { opacity: 0.85 },
                ]}
              >
                <Text style={styles.modalConfirmText}>
                  {t("verify.modal.confirm")}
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
    gap: 15,
    zIndex: 1,
  },
  headerBtn: {
    position: "absolute", // Pulls it out of the layout flow
    top: 0.1, // Distance from the top
    right: 3, // Distance from the right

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
  backBtn: {
    width: 40,
    height: 40,
    borderRadius: 20,
    backgroundColor: "rgba(255,255,255,0.15)",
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

  headerTitle: {
    fontSize: 30,
    fontWeight: "800",
    fontFamily: "serif",
    color: T.white,
    letterSpacing: 0.2,
  },
  headerGreeting: {
    fontSize: 12,
    color: "rgba(255,255,255,0.75)",
    marginTop: 2,
    fontWeight: "400",
  },
  contentSurface: {
    paddingBottom: 32,
    gap: 16,
  },
  remarksCard: {
    backgroundColor: T.red100,
    borderRadius: 18,
    padding: 16,
    borderWidth: 1,
    borderColor: "rgba(239,68,68,0.2)",
  },
  remarksHeader: {
    flexDirection: "row",
    alignItems: "center",
    gap: 8,
    marginBottom: 6,
  },
  remarksTitle: { fontSize: 14, fontWeight: "700", color: T.red700 },
  remarksText: { fontSize: 12, color: T.red700, lineHeight: 18, opacity: 0.8 },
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
  sectionCard: {
    backgroundColor: T.white,
    borderRadius: 18,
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
    alignItems: "center",
    gap: 8,
    borderBottomWidth: 1,
    borderBottomColor: T.slate100,
  },
  sectionBadge: {
    backgroundColor: "rgba(34,197,94,0.1)",
    borderRadius: 6,
    paddingHorizontal: 8,
    paddingVertical: 2,
  },
  sectionBadgeText: {
    fontSize: 9,
    fontWeight: "800",
    color: T.green700,
    textTransform: "uppercase",
  },
  sectionTitle: { fontSize: 14, fontWeight: "700", color: T.slate800 },
  sectionBody: { padding: 16 },
  fieldHint: {
    fontSize: 12,
    color: T.slate500,
    marginBottom: 12,
    lineHeight: 18,
  },
  dropdownTrigger: {
    minHeight: 48,
    borderRadius: 14,
    borderWidth: 1,
    borderColor: T.slate200,
    backgroundColor: T.slate50,
    paddingHorizontal: 14,
    paddingVertical: 12,
    flexDirection: "row",
    alignItems: "center",
    justifyContent: "space-between",
    gap: 10,
  },
  dropdownTriggerActive: {
    borderColor: "rgba(34,197,94,0.35)",
    backgroundColor: "rgba(34,197,94,0.08)",
  },
  dropdownTriggerText: {
    fontSize: 13,
    fontWeight: "600",
    color: T.slate700,
    flex: 1,
  },
  dropdownMenu: {
    marginTop: 8,
    borderRadius: 14,
    borderWidth: 1,
    borderColor: T.slate200,
    backgroundColor: T.white,
    overflow: "hidden",
  },
  dropdownItem: {
    minHeight: 44,
    paddingHorizontal: 14,
    paddingVertical: 10,
    flexDirection: "row",
    alignItems: "center",
    justifyContent: "space-between",
    gap: 10,
    borderBottomWidth: 1,
    borderBottomColor: T.slate100,
  },
  dropdownItemActive: {
    backgroundColor: "rgba(34,197,94,0.08)",
  },
  dropdownItemText: { fontSize: 13, color: T.slate700, flex: 1 },
  dropdownItemTextActive: { color: T.green700, fontWeight: "700" },
  uploadHint: {
    fontSize: 12,
    color: T.slate500,
    marginBottom: 12,
    lineHeight: 18,
  },
  uploadBox: {
    height: 140,
    borderRadius: 18,
    borderWidth: 2,
    borderStyle: "dashed",
    borderColor: T.slate200,
    backgroundColor: T.slate50,
    alignItems: "center",
    justifyContent: "center",
    gap: 8,
  },
  uploadBoxActive: {
    borderColor: T.green500,
    backgroundColor: "rgba(34,197,94,0.06)",
    borderStyle: "solid",
  },
  uploadBoxText: {
    fontSize: 13,
    fontWeight: "600",
    color: T.slate600,
    textAlign: "center",
    paddingHorizontal: 20,
    overflow: "hidden",
  },
  uploadBoxTextActive: { color: T.green700 },
  uploadBoxSub: { fontSize: 10, color: T.slate400 },
  documentPreviewCard: {
    marginTop: 12,
    borderRadius: 16,
    borderWidth: 1,
    borderColor: T.slate200,
    backgroundColor: T.slate50,
    padding: 12,
    gap: 10,
  },
  documentPreviewTitle: { fontSize: 12, fontWeight: "700", color: T.slate700 },
  documentPreviewImage: {
    width: "100%",
    height: 180,
    borderRadius: 12,
    backgroundColor: T.white,
  },
  documentPreviewFile: {
    minHeight: 56,
    borderRadius: 12,
    borderWidth: 1,
    borderColor: T.slate200,
    backgroundColor: T.white,
    paddingHorizontal: 12,
    paddingVertical: 10,
    flexDirection: "row",
    alignItems: "center",
    gap: 10,
  },
  documentPreviewName: {
    flex: 1,
    fontSize: 12,
    fontWeight: "600",
    color: T.slate700,
    overflow: "hidden",
  },
  documentPreviewMeta: { fontSize: 11, color: T.slate500 },
  actionSection: { marginTop: 4 },
  submitBtn: {
    backgroundColor: T.green700,
    borderRadius: 18,
    paddingVertical: 16,
    flexDirection: "row",
    alignItems: "center",
    justifyContent: "center",
    gap: 10,
    shadowColor: T.green700,
    shadowOffset: { width: 0, height: 4 },
    shadowOpacity: 0.2,
    shadowRadius: 8,
    elevation: 4,
  },
  submitBtnDisabled: {
    backgroundColor: T.slate400,
    shadowOpacity: 0,
    elevation: 0,
  },
  submitBtnText: { color: T.white, fontSize: 15, fontWeight: "700" },
  pendingNotice: {
    marginTop: 10,
    textAlign: "center",
    fontSize: 12,
    color: T.slate500,
  },
  emptyText: {
    textAlign: "center",
    color: T.slate400,
    fontSize: 12,
    paddingVertical: 20,
  },
  historyRow: {
    flexDirection: "row",
    alignItems: "center",
    paddingVertical: 12,
    borderBottomWidth: 1,
    borderBottomColor: T.slate100,
    gap: 12,
  },
  historyIcon: {
    width: 36,
    height: 36,
    borderRadius: 10,
    backgroundColor: T.slate50,
    alignItems: "center",
    justifyContent: "center",
  },
  historyMain: { flex: 1 },
  historyTitle: { fontSize: 13, fontWeight: "700", color: T.slate800 },
  historyStatus: {
    fontSize: 10,
    fontWeight: "600",
    color: T.slate500,
    marginTop: 1,
  },
  historyDocName: { fontSize: 10, color: T.slate500, marginTop: 4 },
  historyDate: { fontSize: 11, color: T.slate400 },
  modalBackdrop: {
    flex: 1,
    backgroundColor: "rgba(15,23,42,0.55)",
    alignItems: "center",
    justifyContent: "center",
    paddingHorizontal: 24,
  },
  modalCard: {
    width: "100%",
    maxWidth: 380,
    backgroundColor: T.white,
    borderRadius: 20,
    padding: 20,
    alignItems: "center",
    gap: 10,
  },
  modalIconWrap: {
    width: 52,
    height: 52,
    borderRadius: 26,
    backgroundColor: T.amber100,
    alignItems: "center",
    justifyContent: "center",
  },
  modalTitle: {
    fontSize: 16,
    fontWeight: "800",
    color: T.slate800,
    textAlign: "center",
  },
  modalText: {
    fontSize: 12.5,
    color: T.slate600,
    lineHeight: 19,
    textAlign: "center",
  },
  modalActions: {
    flexDirection: "row",
    gap: 10,
    marginTop: 6,
    width: "100%",
  },
  modalCancelBtn: {
    flex: 1,
    borderRadius: 14,
    borderWidth: 1,
    borderColor: T.slate200,
    backgroundColor: T.slate50,
    paddingVertical: 12,
    alignItems: "center",
    justifyContent: "center",
  },
  modalCancelText: { fontSize: 13, fontWeight: "700", color: T.slate600 },
  modalConfirmBtn: {
    flex: 1,
    borderRadius: 14,
    backgroundColor: T.amber700,
    paddingVertical: 12,
    alignItems: "center",
    justifyContent: "center",
  },
  modalConfirmText: { fontSize: 13, fontWeight: "700", color: T.white },
});
