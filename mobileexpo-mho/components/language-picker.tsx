import React, { useState } from "react";
import { Modal, Pressable, StyleSheet, Text, View } from "react-native";
import { Ionicons } from "@expo/vector-icons";

import { LANGUAGE_OPTIONS, useI18n } from "@/lib/i18n";
import { saveAccountLanguage } from "@/lib/language-pref";

const T = {
  green700: "#15803D",
  slate100: "#f1f5f9",
  slate200: "#e2e8f0",
  slate500: "#64748b",
  slate700: "#334155",
  slate900: "#0f172a",
  white: "#ffffff",
};

/**
 * The language chooser as a modal.
 *
 * Kept separate from its trigger so a screen can open it from whatever control
 * fits: the login screen uses a header pill, the profile screen a menu row.
 */
export function LanguagePickerModal({
  visible,
  onClose,
}: {
  visible: boolean;
  onClose: () => void;
}) {
  const { t, language, setLanguage } = useI18n();

  return (
    <Modal
      visible={visible}
      transparent
      animationType="fade"
      onRequestClose={onClose}
    >
      <View style={styles.backdrop}>
        <View style={styles.card}>
          <Text style={styles.title}>{t("common.language")}</Text>
          <Text style={styles.subtitle}>{t("settings.languageSub")}</Text>

          <View style={styles.options}>
            {LANGUAGE_OPTIONS.map((option) => {
              const active = option.value === language;

              return (
                <Pressable
                  key={option.value}
                  onPress={() => {
                    setLanguage(option.value);
                    // Signed-out callers keep the choice on the device only;
                    // the helper no-ops without a session.
                    void saveAccountLanguage(option.value);
                    onClose();
                  }}
                  style={({ pressed }) => [
                    styles.option,
                    active && styles.optionActive,
                    pressed && { opacity: 0.9 },
                  ]}
                >
                  <Text
                    style={[
                      styles.optionText,
                      active && styles.optionTextActive,
                    ]}
                  >
                    {option.label}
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
          </View>

          <Pressable
            onPress={onClose}
            style={({ pressed }) => [
              styles.closeBtn,
              pressed && { opacity: 0.85 },
            ]}
          >
            <Text style={styles.closeText}>{t("common.close")}</Text>
          </Pressable>
        </View>
      </View>
    </Modal>
  );
}

/** A compact "Language" pill that opens the chooser modal. */
export default function LanguagePickerButton({
  variant = "onDark",
  iconOnly = false,
}: {
  variant?: "onDark" | "onLight";
  /** Renders just the globe so it can sit in a corner without crowding. */
  iconOnly?: boolean;
}) {
  const { t } = useI18n();
  const [open, setOpen] = useState(false);
  const onDark = variant === "onDark";

  return (
    <>
      <Pressable
        onPress={() => setOpen(true)}
        accessibilityRole="button"
        accessibilityLabel={t("common.language")}
        style={({ pressed }) => [
          styles.trigger,
          onDark ? styles.triggerDark : styles.triggerLight,
          iconOnly && styles.triggerIconOnly,
          pressed && { opacity: 0.85 },
        ]}
      >
        <Ionicons
          name="globe-outline"
          size={iconOnly ? 16 : 15}
          color={onDark ? T.white : T.green700}
        />
        {iconOnly ? null : (
          <Text
            style={[
              styles.triggerText,
              onDark ? styles.triggerTextDark : styles.triggerTextLight,
            ]}
          >
            {t("common.language")}
          </Text>
        )}
      </Pressable>

      <LanguagePickerModal visible={open} onClose={() => setOpen(false)} />
    </>
  );
}

const styles = StyleSheet.create({
  trigger: {
    flexDirection: "row",
    alignItems: "center",
    gap: 6,
    borderRadius: 999,
    borderWidth: 1,
    paddingHorizontal: 12,
    paddingVertical: 7,
  },
  triggerDark: {
    backgroundColor: "rgba(255,255,255,0.12)",
    borderColor: "rgba(255,255,255,0.25)",
  },
  triggerLight: {
    backgroundColor: T.white,
    borderColor: T.slate200,
  },
  triggerIconOnly: {
    width: 32,
    height: 32,
    paddingHorizontal: 0,
    paddingVertical: 0,
    alignItems: "center",
    justifyContent: "center",
  },
  triggerText: { fontSize: 12, fontWeight: "700" },
  triggerTextDark: { color: T.white },
  triggerTextLight: { color: T.green700 },

  backdrop: {
    flex: 1,
    backgroundColor: "rgba(15,23,42,0.5)",
    alignItems: "center",
    justifyContent: "center",
    padding: 18,
  },
  card: {
    width: "100%",
    maxWidth: 320,
    backgroundColor: T.white,
    borderRadius: 18,
    borderWidth: 1,
    borderColor: T.slate200,
    padding: 16,
  },
  title: { fontSize: 16, fontWeight: "800", color: T.slate900 },
  subtitle: { fontSize: 12, color: T.slate500, marginTop: 2 },
  options: { marginTop: 14, gap: 8 },
  option: {
    flexDirection: "row",
    alignItems: "center",
    justifyContent: "space-between",
    paddingHorizontal: 12,
    paddingVertical: 12,
    borderRadius: 12,
    borderWidth: 1,
    borderColor: T.slate200,
    backgroundColor: T.white,
  },
  optionActive: {
    backgroundColor: "#f0fdf4",
    borderColor: "rgba(21,128,61,0.35)",
  },
  optionText: { fontSize: 13, fontWeight: "600", color: T.slate700 },
  optionTextActive: { color: T.green700, fontWeight: "700" },
  closeBtn: {
    marginTop: 14,
    borderRadius: 12,
    paddingVertical: 11,
    alignItems: "center",
    justifyContent: "center",
    backgroundColor: T.slate100,
  },
  closeText: { fontSize: 13, fontWeight: "700", color: T.slate700 },
});
