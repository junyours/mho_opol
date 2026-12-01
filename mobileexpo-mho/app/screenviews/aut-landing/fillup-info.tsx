import {
  clearPersistedAuthSession,
  persistCurrentUser,
} from "@/lib/auth-storage";
import { Ionicons } from "@expo/vector-icons";
import { useRouter } from "expo-router";
import React, { useEffect, useMemo, useState } from "react";
import {
  ActivityIndicator,
  Image,
  KeyboardAvoidingView,
  Modal,
  Platform,
  Pressable,
  ScrollView,
  StyleSheet,
  Text,
  TextInput,
  View,
} from "react-native";
import { API_BASE_URL } from "@/lib/api";
import AppScreen, { LOGO_SOURCE } from "@/components/AppScreen";
import { CalendarModal } from "@/components/calendar-modal";
import { useI18n } from "@/lib/i18n";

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
  slate600: "#475569",
  slate700: "#334155",
  slate800: "#1e293b",
  slate900: "#0f172a",
  white: "#ffffff",
  red100: "rgba(239,68,68,0.12)",
  red700: "#b91c1c",
  green100: "rgba(34,197,94,0.12)",
};

type SexValue = "" | "Male" | "Female";

type Barangay = {
  barangay_id: number;
  barangay_code?: string | null;
  barangay_name?: string | null;
  is_official?: boolean;
};

type FormState = {
  firstname: string;
  middlename: string;
  lastname: string;
  birthdate: string;
  sex: SexValue;
  address: string;
  barangay_id: string;
  contact_number: string;
  from_opol: boolean | null;
};

function normalizeText(value: any): string {
  return typeof value === "string" ? value.trim() : "";
}

function isValidPersonName(value: string): boolean {
  const v = String(value || "").trim();
  if (v === "") {
    return true;
  }

  try {
    return /^[\p{L}\p{M}][\p{L}\p{M}\s.'\-\u00B7]*$/u.test(v);
  } catch {
    return /^[A-Za-z][A-Za-z\s.'-]*$/.test(v);
  }
}

function normalizePersonName(value: string): string {
  let s = String(value || "").trim();
  if (!s) return "";
  s = s.replace(/\s+/g, " ");
  s = s.replace(/\s*([.'\-\u00B7])\s*/g, "$1");
  return s;
}

function normalizePHContact(value: string): string {
  const raw = String(value || "").trim();
  if (!raw) return "";

  const compact = raw.replace(/[^\d+]/g, "");
  if (compact === "+63") return "";

  const digits = compact.replace(/[^\d]/g, "");
  if (!digits) return "";

  if (digits.length === 11 && digits.startsWith("09")) {
    return `+63${digits.slice(1)}`;
  }
  if (digits.length === 10 && digits.startsWith("9")) {
    return `+63${digits}`;
  }
  if (digits.length === 12 && digits.startsWith("639")) {
    return `+${digits}`;
  }
  if (
    compact.startsWith("+") &&
    digits.length === 12 &&
    digits.startsWith("639")
  ) {
    return `+${digits}`;
  }

  return "";
}

function isValidPHContact(value: string): boolean {
  return /^\+639\d{9}$/.test(String(value || ""));
}

function formatPhoneInput(value: string): string {
  const raw = String(value || "").replace(/[^\d]/g, "");
  let digits = raw;
  if (digits.startsWith("63")) digits = digits.slice(2);
  if (digits.startsWith("0")) digits = digits.slice(1);
  digits = digits.slice(0, 10);
  if (!digits) return "";
  let formatted = "+63 ";
  formatted += digits.slice(0, 3);
  if (digits.length > 3) formatted += " " + digits.slice(3, 6);
  if (digits.length > 6) formatted += " " + digits.slice(6);
  return formatted;
}

function formatDateInput(value: Date): string {
  const year = value.getFullYear();
  const month = String(value.getMonth() + 1).padStart(2, "0");
  const day = String(value.getDate()).padStart(2, "0");
  return `${year}-${month}-${day}`;
}

function parseDateInput(value: string): Date {
  if (/^\d{4}-\d{2}-\d{2}$/.test(value)) {
    const [year, month, day] = value.split("-").map(Number);
    return new Date(year, (month || 1) - 1, day || 1);
  }
  return new Date();
}

function formatDateToWords(value: string): string {
  if (!/^\d{4}-\d{2}-\d{2}$/.test(value)) {
    return "";
  }

  const date = parseDateInput(value);
  if (Number.isNaN(date.getTime())) {
    return "";
  }

  return date.toLocaleDateString("en-US", {
    month: "long",
    day: "numeric",
    year: "numeric",
  });
}

function buildInitialForm(user: any): FormState {
  let birthdate = user?.birthdate != null ? String(user.birthdate) : "";
  if (birthdate && birthdate.includes("T")) {
    birthdate = birthdate.split("T")[0];
  }
  const normalizedSex = normalizeText(user?.sex).toLowerCase();
  const sexValue: SexValue =
    normalizedSex === "male"
      ? "Male"
      : normalizedSex === "female"
        ? "Female"
        : "";

  return {
    firstname: normalizeText(user?.firstname),
    middlename: normalizeText(user?.middlename),
    lastname: normalizeText(user?.lastname),
    birthdate: normalizeText(birthdate),
    sex: sexValue,
    address: normalizeText(user?.address),
    barangay_id: user?.barangay_id != null ? String(user.barangay_id) : "",
    contact_number: normalizeText(user?.contact_number),
    from_opol: user?.from_opol == null ? null : Boolean(user?.from_opol),
  };
}

type BarangayModalProps = {
  visible: boolean;
  barangays: Barangay[];
  selectedId: string;
  loading: boolean;
  title: string;
  placeholder: string;
  emptyText: string;
  onSelect: (id: number) => void;
  onClose: () => void;
};

function BarangaySelectModal({
  visible,
  barangays,
  selectedId,
  loading,
  title,
  placeholder,
  emptyText,
  onSelect,
  onClose,
}: BarangayModalProps) {
  return (
    <Modal
      visible={visible}
      transparent
      animationType="fade"
      onRequestClose={onClose}
    >
      <Pressable style={styles.barangayOverlay} onPress={onClose}>
        <Pressable
          style={styles.barangayContainer}
          onPress={(e) => e.stopPropagation()}
        >
          <View style={styles.barangayHeader}>
            <Text style={styles.barangayHeaderTitle}>{title}</Text>
            <Pressable onPress={onClose} style={styles.barangayCloseBtn}>
              <Ionicons name="close" size={20} color={T.slate500} />
            </Pressable>
          </View>
          {loading ? (
            <View style={styles.barangayState}>
              <ActivityIndicator color={T.green700} size="small" />
              <Text style={styles.barangayStateText}>{placeholder}</Text>
            </View>
          ) : barangays.length === 0 ? (
            <View style={styles.barangayState}>
              <Ionicons
                name="alert-circle-outline"
                size={22}
                color={T.slate400}
              />
              <Text style={styles.barangayStateText}>{emptyText}</Text>
            </View>
          ) : (
            <ScrollView style={styles.barangayList}>
              {barangays.map((barangay) => {
                const name = String(barangay.barangay_name || "");
                const id = String(barangay.barangay_id);
                const active = id === selectedId;
                return (
                  <Pressable
                    key={id}
                    onPress={() => {
                      onSelect(barangay.barangay_id);
                      onClose();
                    }}
                    style={({ pressed }) => [
                      styles.barangayItem,
                      active && styles.barangayItemActive,
                      pressed && { opacity: 0.85 },
                    ]}
                  >
                    <Ionicons
                      name="location-outline"
                      size={16}
                      color={active ? T.green700 : T.slate400}
                    />
                    <Text
                      style={[
                        styles.barangayItemText,
                        active && styles.barangayItemTextActive,
                      ]}
                    >
                      {name}
                    </Text>
                    {active ? (
                      <Ionicons
                        name="checkmark-circle"
                        size={18}
                        color={T.green700}
                      />
                    ) : null}
                  </Pressable>
                );
              })}
            </ScrollView>
          )}
        </Pressable>
      </Pressable>
    </Modal>
  );
}

export default function FillupInfoScreen() {
  const router = useRouter();
  const { t } = useI18n();
  const currentUser = (globalThis as any)?.currentUser as any | undefined;
  const userId = Number(currentUser?.user_id || 0);

  // Display label for a sex value. The stored value stays "Male"/"Female" (the
  // backend expects those), so only the visible text is translated.
  const sexLabel = (value: SexValue) =>
    value === "Male"
      ? t("fillup.sex.male")
      : value === "Female"
        ? t("fillup.sex.female")
        : "";

  const [form, setForm] = useState<FormState>(() =>
    buildInitialForm(currentUser ?? null),
  );
  const [saving, setSaving] = useState(false);
  const [error, setError] = useState("");
  const [success, setSuccess] = useState("");
  const [showBirthdatePicker, setShowBirthdatePicker] = useState(false);
  const [birthdateDate, setBirthdateDate] = useState<Date | null>(() => {
    const bd = buildInitialForm(currentUser ?? null).birthdate;
    if (bd && /^\d{4}-\d{2}-\d{2}$/.test(bd)) {
      return parseDateInput(bd);
    }
    return null;
  });
  const [sexMenuOpen, setSexMenuOpen] = useState(false);
  const [showBarangayModal, setShowBarangayModal] = useState(false);
  const [barangays, setBarangays] = useState<Barangay[]>([]);
  const [barangaysLoaded, setBarangaysLoaded] = useState(false);

  useEffect(() => {
    let active = true;
    const token = (globalThis as any)?.apiToken as string | undefined;
    if (!token) return;

    fetch(`${API_BASE_URL}/barangays`, {
      method: "GET",
      headers: { Accept: "application/json", Authorization: `Bearer ${token}` },
    })
      .then((response) => response.json().catch(() => null))
      .then((data) => {
        if (!active) return;
        const rows = Array.isArray(data?.data)
          ? (data.data as Barangay[])
          : Array.isArray(data)
            ? (data as Barangay[])
            : [];
        setBarangays(rows);
        setBarangaysLoaded(true);
      })
      .catch(() => {
        if (!active) return;
        setBarangays([]);
        setBarangaysLoaded(true);
      });

    return () => {
      active = false;
    };
  }, []);

  const selectedBarangayName = useMemo(() => {
    const id = form.barangay_id;
    if (!id) return "";
    const match = barangays.find((b) => String(b.barangay_id) === id);
    return match ? String(match.barangay_name || "") : "";
  }, [form.barangay_id, barangays]);

  // Only official (Opol resident) barangays appear when "From Opol?" is Yes;
  // only non-official ones when it is No. None are shown until Yes/No is picked.
  const availableBarangays = useMemo(() => {
    if (form.from_opol == null) return [];
    return barangays.filter((b) =>
      form.from_opol ? Boolean(b.is_official) : !b.is_official,
    );
  }, [barangays, form.from_opol]);

  const canContinue = useMemo(() => {
    if (saving) return false;
    if (!normalizeText(form.firstname) || !normalizeText(form.lastname))
      return false;
    if (!form.birthdate || !/^\d{4}-\d{2}-\d{2}$/.test(form.birthdate))
      return false;
    if (form.sex !== "Male" && form.sex !== "Female") return false;
    if (!normalizeText(form.address)) return false;
    // Residency is required; when the patient is from Opol a barangay is too.
    if (form.from_opol == null) return false;
    if (form.from_opol && !Number(form.barangay_id)) return false;
    if (
      !normalizePHContact(form.contact_number) ||
      !isValidPHContact(normalizePHContact(form.contact_number))
    )
      return false;
    return true;
  }, [form, saving]);

  function update<K extends keyof FormState>(key: K, value: FormState[K]) {
    setForm((prev) => ({ ...prev, [key]: value }));
  }

  async function handleLogout() {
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
      await clearPersistedAuthSession();
      router.replace("/screenviews/aut-landing/login-screen" as any);
    }
  }

  async function handleSaveAndContinue() {
    setError("");
    setSuccess("");

    if (!userId) {
      router.replace("/screenviews/aut-landing/login-screen" as any);
      return;
    }

    const firstname = normalizePersonName(form.firstname);
    const middlename = normalizePersonName(form.middlename);
    const lastname = normalizePersonName(form.lastname);
    const birthdate = normalizeText(form.birthdate);
    const address = normalizeText(form.address);
    const barangayId = Number(form.barangay_id);
    const contact = normalizePHContact(form.contact_number);

    if (!firstname || !lastname) {
      setError(t("fillup.err.nameRequired"));
      return;
    }
    if (
      !isValidPersonName(firstname) ||
      (middlename !== "" && !isValidPersonName(middlename)) ||
      !isValidPersonName(lastname)
    ) {
      setError(t("fillup.err.nameFormat"));
      return;
    }
    if (!/^\d{4}-\d{2}-\d{2}$/.test(birthdate)) {
      setError(t("fillup.err.birthdateFormat"));
      return;
    }
    if (form.sex !== "Male" && form.sex !== "Female") {
      setError(t("fillup.err.sexInvalid"));
      return;
    }
    if (!address) {
      setError(t("fillup.err.addressRequired"));
      return;
    }
    if (form.from_opol == null) {
      setError(t("fillup.err.fromOpolRequired"));
      return;
    }
    if (form.from_opol && !barangayId) {
      setError(t("fillup.err.barangayRequired"));
      return;
    }
    if (!contact || !isValidPHContact(contact)) {
      setError(t("fillup.err.contactInvalid"));
      return;
    }

    const token = (globalThis as any)?.apiToken as string | undefined;
    if (!token) {
      router.replace("/screenviews/aut-landing/login-screen" as any);
      return;
    }

    setSaving(true);
    try {
      const payload = {
        firstname: firstname || null,
        middlename: middlename || null,
        lastname: lastname || null,
        birthdate: birthdate || null,
        sex: form.sex || null,
        address: address || null,
        barangay_id: barangayId || null,
        contact_number: contact || null,
        from_opol: Boolean(form.from_opol),
      };

      const response = await fetch(
        `${API_BASE_URL}/personal-information/${userId}`,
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
        const validationMessage =
          data?.errors && typeof data.errors === "object"
            ? Object.values(data.errors).flat().filter(Boolean).join(" ")
            : "";
        const message =
          validationMessage ||
          (typeof data?.message === "string" && data.message.length > 0
            ? data.message
            : t("fillup.err.unableSave"));
        setError(message);
        return;
      }

      const nextUser = { ...(globalThis as any)?.currentUser, ...data };
      await persistCurrentUser(nextUser);
      setSuccess(t("common.saved"));
      router.push("/screenviews/medical-bg" as any);
    } catch {
      setError(t("common.networkError"));
    } finally {
      setSaving(false);
    }
  }

  // ── Header (AppScreen shell, same as the dashboard) ──
  const headerContent = (
    <View style={styles.headerInner}>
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
        <Text style={styles.headerTitle}>{t("fillup.title")}</Text>
        <Text style={styles.headerSub}>{t("fillup.subtitle")}</Text>
      </View>
      <Pressable
        style={({ pressed }) => [
          styles.headerBtn,
          pressed && { opacity: 0.85 },
        ]}
        onPress={handleLogout}
      >
        <Text style={styles.headerBtnText}>{t("common.logout")}</Text>
      </Pressable>
    </View>
  );

  return (
    // The address and contact fields sit low on the form and were covered by
    // the keyboard while typing; this lifts the content out of its way.
    <KeyboardAvoidingView
      style={{ flex: 1 }}
      behavior={Platform.OS === "ios" ? "padding" : "height"}
    >
      <AppScreen header={headerContent}>
        <View style={styles.scrollContent}>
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

          <View style={styles.card}>
            <View style={styles.cardHeader}>
              <Text style={styles.cardTitle}>{t("fillup.title")}</Text>
            </View>

            <View style={styles.cardBody}>
              <Text style={styles.label}>{t("common.firstName")}</Text>
              <TextInput
                value={form.firstname}
                onChangeText={(v) => update("firstname", v)}
                placeholder={t("common.firstName")}
                placeholderTextColor="#9ca3af"
                style={styles.input}
              />

              <Text style={[styles.label, { marginTop: 12 }]}>
                {t("fillup.middleNameOptional")}
              </Text>
              <TextInput
                value={form.middlename}
                onChangeText={(v) => update("middlename", v)}
                placeholder={t("fillup.middleName")}
                placeholderTextColor="#9ca3af"
                style={styles.input}
              />

              <Text style={[styles.label, { marginTop: 12 }]}>
                {t("common.lastName")}
              </Text>
              <TextInput
                value={form.lastname}
                onChangeText={(v) => update("lastname", v)}
                placeholder={t("common.lastName")}
                placeholderTextColor="#9ca3af"
                style={styles.input}
              />

              <Text style={[styles.label, { marginTop: 12 }]}>
                {t("fillup.birthdate")}
              </Text>
              <Pressable
                onPress={() => {
                  setSexMenuOpen(false);
                  // Sync birthdateDate from current form value before opening
                  if (
                    form.birthdate &&
                    /^\d{4}-\d{2}-\d{2}$/.test(form.birthdate)
                  ) {
                    setBirthdateDate(parseDateInput(form.birthdate));
                  }
                  setShowBirthdatePicker(true);
                }}
                style={({ pressed }) => [
                  styles.selectInput,
                  pressed && { opacity: 0.85 },
                ]}
              >
                <Text
                  style={
                    form.birthdate
                      ? styles.selectInputValue
                      : styles.selectInputPlaceholder
                  }
                >
                  {form.birthdate || "YYYY-MM-DD"}
                </Text>
                <Ionicons
                  name="calendar-outline"
                  size={18}
                  color={T.slate600}
                />
              </Pressable>
              {form.birthdate ? (
                <Text style={styles.helperText}>
                  {formatDateToWords(form.birthdate)}
                </Text>
              ) : null}

              <Text style={[styles.label, { marginTop: 12 }]}>
                {t("fillup.sex")}
              </Text>
              <View style={styles.dropdownWrap}>
                <Pressable
                  onPress={() => setSexMenuOpen((current) => !current)}
                  style={({ pressed }) => [
                    styles.selectInput,
                    sexMenuOpen && styles.selectInputActive,
                    pressed && { opacity: 0.9 },
                  ]}
                >
                  <Text
                    style={
                      form.sex
                        ? styles.selectInputValue
                        : styles.selectInputPlaceholder
                    }
                  >
                    {form.sex ? sexLabel(form.sex) : t("fillup.selectSex")}
                  </Text>
                  <Ionicons
                    name={
                      sexMenuOpen
                        ? "chevron-up-outline"
                        : "chevron-down-outline"
                    }
                    size={18}
                    color={T.slate600}
                  />
                </Pressable>
                {sexMenuOpen ? (
                  <View style={styles.dropdownMenu}>
                    {(
                      [
                        { value: "Male", labelKey: "fillup.sex.male" },
                        { value: "Female", labelKey: "fillup.sex.female" },
                      ] as const
                    ).map(({ value: option, labelKey }) => (
                      <Pressable
                        key={option}
                        onPress={() => {
                          update("sex", option);
                          setSexMenuOpen(false);
                        }}
                        style={({ pressed }) => [
                          styles.dropdownItem,
                          form.sex === option && styles.dropdownItemActive,
                          pressed && { opacity: 0.9 },
                        ]}
                      >
                        <Text
                          style={[
                            styles.dropdownItemText,
                            form.sex === option &&
                              styles.dropdownItemTextActive,
                          ]}
                        >
                          {t(labelKey)}
                        </Text>
                        {form.sex === option ? (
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

              <Text style={[styles.label, { marginTop: 12 }]}>
                {t("fillup.address")}
              </Text>
              <TextInput
                value={form.address}
                onChangeText={(v) => update("address", v)}
                onFocus={() => setSexMenuOpen(false)}
                placeholder={t("fillup.addressPlaceholder")}
                placeholderTextColor="#9ca3af"
                style={[styles.input, { height: 92, textAlignVertical: "top" }]}
                multiline
              />

              <Text style={[styles.label, { marginTop: 12 }]}>From Opol?</Text>
              <View style={styles.opolRow}>
                {[
                  { value: true, label: "Yes" },
                  { value: false, label: "No" },
                ].map(({ value: option, label }) => {
                  const active = form.from_opol === option;
                  return (
                    <Pressable
                      key={label}
                      onPress={() => {
                        setSexMenuOpen(false);
                        // Clear a barangay that no longer fits the new residency.
                        if (form.from_opol !== option) {
                          update("barangay_id", "");
                        }
                        update("from_opol", option);
                      }}
                      style={({ pressed }) => [
                        styles.opolOption,
                        active && styles.opolOptionActive,
                        pressed && { opacity: 0.9 },
                      ]}
                    >
                      <Text
                        style={[
                          styles.opolOptionText,
                          active && styles.opolOptionTextActive,
                        ]}
                      >
                        {label}
                      </Text>
                    </Pressable>
                  );
                })}
              </View>
              <Text style={styles.opolHint}>
                {form.from_opol == null
                  ? t("fillup.fromOpolHint")
                  : t("fillup.barangayHint")}
              </Text>

              <Text style={[styles.label, { marginTop: 12 }]}>
                {t("fillup.barangay")}
              </Text>
              <Pressable
                onPress={() => {
                  if (form.from_opol == null) return;
                  setSexMenuOpen(false);
                  setShowBarangayModal(true);
                }}
                disabled={form.from_opol == null}
                style={({ pressed }) => [
                  styles.selectInput,
                  form.from_opol == null && styles.selectInputDisabled,
                  pressed && form.from_opol != null && { opacity: 0.9 },
                ]}
              >
                <Text
                  style={
                    selectedBarangayName
                      ? styles.selectInputValue
                      : form.from_opol == null
                        ? styles.selectInputDisabledText
                        : styles.selectInputPlaceholder
                  }
                >
                  {selectedBarangayName ||
                    (form.from_opol == null
                      ? t("fillup.selectFromOpolFirst")
                      : t("fillup.selectBarangay"))}
                </Text>
                <Ionicons
                  name="location-outline"
                  size={18}
                  color={form.from_opol == null ? T.slate300 : T.slate600}
                />
              </Pressable>

              <Text style={[styles.label, { marginTop: 12 }]}>
                {t("fillup.contactNumber")}
              </Text>
              <TextInput
                value={form.contact_number}
                onChangeText={(v) =>
                  update("contact_number", formatPhoneInput(v))
                }
                onFocus={() => setSexMenuOpen(false)}
                onBlur={() => {
                  const normalized = normalizePHContact(form.contact_number);
                  if (normalized) {
                    update("contact_number", normalized);
                  } else if (form.contact_number) {
                    update("contact_number", "");
                  }
                }}
                placeholder="+63 912 345 6789"
                placeholderTextColor="#9ca3af"
                keyboardType="phone-pad"
                maxLength={16}
                style={styles.input}
              />

              <View style={styles.noticeBadge}>
                <Ionicons
                  name="information-circle-outline"
                  size={16}
                  color="#d97706"
                />
                <Text style={styles.noticeText}>{t("fillup.notice")}</Text>
              </View>

              <Pressable
                onPress={handleSaveAndContinue}
                disabled={!canContinue}
                style={({ pressed }) => [
                  styles.primaryButton,
                  !canContinue && { opacity: 0.6 },
                  pressed && canContinue && { opacity: 0.85 },
                ]}
              >
                {saving ? (
                  <ActivityIndicator color={T.white} size="small" />
                ) : null}
                <Text style={styles.primaryButtonText}>
                  {saving ? t("common.saving") : t("common.next")}
                </Text>
                {!saving ? (
                  <Ionicons name="arrow-forward" size={18} color={T.white} />
                ) : null}
              </Pressable>
            </View>
          </View>
        </View>

        <CalendarModal
          visible={showBirthdatePicker}
          value={birthdateDate}
          onSelect={(date) => {
            setBirthdateDate(date);
            update("birthdate", formatDateInput(date));
          }}
          onClose={() => setShowBirthdatePicker(false)}
        />

        <BarangaySelectModal
          visible={showBarangayModal}
          barangays={availableBarangays}
          selectedId={form.barangay_id}
          loading={!barangaysLoaded}
          title={t("fillup.barangay")}
          placeholder={t("common.loading")}
          emptyText={
            barangaysLoaded && availableBarangays.length === 0
              ? t("fillup.err.noBarangayForResidency")
              : t("fillup.err.barangayLoad")
          }
          onSelect={(id) => update("barangay_id", String(id))}
          onClose={() => setShowBarangayModal(false)}
        />
      </AppScreen>
    </KeyboardAvoidingView>
  );
}

const styles = StyleSheet.create({
  // ── Header (AppScreen shell, same as the dashboard) ──
  headerInner: {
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
  headerTitle: {
    fontFamily: "serif",
    fontSize: 30,
    fontWeight: "700",
    color: T.white,
    marginBottom: 2,
    letterSpacing: 0.3,
  },
  headerSub: {
    fontSize: 12,
    color: "rgba(255,255,255,0.75)",
    fontWeight: "400",
  },
  headerBtn: {
    paddingHorizontal: 12,
    paddingVertical: 8,
    borderRadius: 999,
    backgroundColor: "rgba(255,255,255,0.16)",
    borderWidth: 1,
    borderColor: "rgba(255,255,255,0.25)",
  },
  headerBtnText: { color: T.white, fontSize: 12, fontWeight: "600" },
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
  // AppScreen owns the sheet padding; this only adds the card rhythm.
  scrollContent: { gap: 12, paddingBottom: 28 },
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
    backgroundColor: T.white,
    borderWidth: 1,
    borderColor: T.slate200,
    borderRadius: 18,
    overflow: "hidden",
    shadowColor: "#0f172a",
    shadowOpacity: 0.04,
    shadowOffset: { width: 0, height: 2 },
    shadowRadius: 10,
    elevation: 2,
  },
  cardHeader: { paddingHorizontal: 14, paddingTop: 14, paddingBottom: 10 },
  cardTitle: {
    fontSize: 16,
    fontWeight: "700",
    color: T.slate900,
    marginBottom: 3,
  },
  cardBody: { paddingHorizontal: 14, paddingBottom: 14, gap: 10 },
  label: { fontSize: 11, fontWeight: "600", color: T.slate700 },
  opolRow: {
    flexDirection: "row",
    gap: 10,
  },
  opolOption: {
    flex: 1,
    minHeight: 44,
    borderRadius: 12,
    borderWidth: 1,
    borderColor: T.slate200,
    backgroundColor: T.white,
    alignItems: "center",
    justifyContent: "center",
  },
  opolOptionActive: {
    backgroundColor: T.green600,
    borderColor: T.green600,
  },
  opolOptionText: { fontSize: 13, fontWeight: "700", color: T.slate700 },
  opolOptionTextActive: { color: T.white },
  opolHint: { fontSize: 11, color: "#d97706", marginTop: -2 },
  input: {
    borderRadius: 12,
    borderWidth: 1,
    borderColor: T.slate200,
    paddingHorizontal: 12,
    paddingVertical: 10,
    fontSize: 13,
    color: T.slate800,
    backgroundColor: T.white,
  },
  helperText: { fontSize: 11, color: T.slate500, marginTop: -4 },
  noticeBadge: {
    flexDirection: "row",
    alignItems: "center",
    gap: 8,
    backgroundColor: "rgba(217,119,6,0.10)",
    borderWidth: 1,
    borderColor: "rgba(217,119,6,0.25)",
    borderRadius: 10,
    paddingHorizontal: 12,
    paddingVertical: 10,
    marginTop: -2,
  },
  noticeText: {
    flex: 1,
    fontSize: 11,
    color: "#92400e",
    lineHeight: 16,
  },
  dropdownWrap: {
    position: "relative",
    zIndex: 10,
  },
  selectInput: {
    borderRadius: 12,
    borderWidth: 1,
    borderColor: T.slate200,
    paddingHorizontal: 12,
    paddingVertical: 10,
    backgroundColor: T.white,
    flexDirection: "row",
    alignItems: "center",
    justifyContent: "space-between",
    gap: 10,
  },
  selectInputActive: {
    borderColor: "rgba(8,145,178,0.35)",
  },
  selectInputPlaceholder: { fontSize: 13, color: T.slate400 },
  selectInputValue: { fontSize: 13, color: T.slate800 },
  selectInputDisabled: {
    backgroundColor: T.slate100,
    borderColor: T.slate200,
  },
  selectInputDisabledText: { fontSize: 13, color: T.slate400 },
  dropdownMenu: {
    marginTop: 8,
    borderRadius: 14,
    borderWidth: 1,
    borderColor: T.slate200,
    backgroundColor: T.white,
    overflow: "hidden",
    shadowColor: "#0f172a",
    shadowOpacity: 0.06,
    shadowOffset: { width: 0, height: 4 },
    shadowRadius: 10,
    elevation: 3,
  },
  dropdownItem: {
    minHeight: 44,
    paddingHorizontal: 12,
    paddingVertical: 10,
    flexDirection: "row",
    alignItems: "center",
    justifyContent: "space-between",
    gap: 10,
    borderBottomWidth: 1,
    borderBottomColor: T.slate100,
  },
  dropdownItemActive: {
    backgroundColor: "#ecfeff",
  },
  dropdownItemText: {
    fontSize: 13,
    color: T.slate700,
    flex: 1,
  },
  dropdownItemTextActive: {
    color: T.green700,
    fontWeight: "700",
  },
  primaryButton: {
    marginTop: 8,
    backgroundColor: T.green700,
    borderRadius: 14,
    paddingVertical: 12,
    paddingHorizontal: 14,
    alignItems: "center",
    justifyContent: "center",
    flexDirection: "row",
    gap: 10,
  },
  primaryButtonText: { color: T.white, fontSize: 13, fontWeight: "700" },
  barangayOverlay: {
    flex: 1,
    backgroundColor: "rgba(15,23,42,0.45)",
    justifyContent: "center",
    alignItems: "center",
    padding: 24,
  },
  barangayContainer: {
    width: "100%",
    maxWidth: 360,
    maxHeight: "70%",
    backgroundColor: T.white,
    borderRadius: 18,
    overflow: "hidden",
    shadowColor: "#000",
    shadowOpacity: 0.15,
    shadowOffset: { width: 0, height: 8 },
    shadowRadius: 24,
    elevation: 10,
  },
  barangayHeader: {
    flexDirection: "row",
    alignItems: "center",
    justifyContent: "space-between",
    paddingHorizontal: 16,
    paddingVertical: 14,
    borderBottomWidth: 1,
    borderBottomColor: T.slate100,
  },
  barangayHeaderTitle: {
    fontSize: 15,
    fontWeight: "700",
    color: T.slate800,
  },
  barangayCloseBtn: {
    width: 32,
    height: 32,
    borderRadius: 16,
    alignItems: "center",
    justifyContent: "center",
  },
  barangayState: {
    paddingVertical: 40,
    alignItems: "center",
    justifyContent: "center",
    gap: 10,
  },
  barangayStateText: {
    fontSize: 13,
    color: T.slate500,
  },
  barangayList: {
    maxHeight: 420,
  },
  barangayItem: {
    minHeight: 48,
    paddingHorizontal: 16,
    paddingVertical: 10,
    flexDirection: "row",
    alignItems: "center",
    gap: 10,
    borderBottomWidth: 1,
    borderBottomColor: T.slate100,
  },
  barangayItemActive: {
    backgroundColor: "#ecfeff",
  },
  barangayItemText: {
    flex: 1,
    fontSize: 14,
    color: T.slate700,
  },
  barangayItemTextActive: {
    color: T.green700,
    fontWeight: "700",
  },
});
