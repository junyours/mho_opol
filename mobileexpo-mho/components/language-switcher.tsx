import React from "react";
import { Pressable, StyleSheet, Text, View } from "react-native";

import { LANGUAGE_OPTIONS, useI18n } from "@/lib/i18n";

/**
 * Two-chip Bisaya / English toggle.
 *
 * `onDark` is for the green gradient auth screens (white text on a translucent
 * track); the default `onLight` matches the light Settings cards.
 */
export default function LanguageSwitcher({
  variant = "onLight",
}: {
  variant?: "onDark" | "onLight";
}) {
  const { language, setLanguage } = useI18n();
  const onDark = variant === "onDark";

  return (
    <View style={[styles.track, onDark ? styles.trackDark : styles.trackLight]}>
      {LANGUAGE_OPTIONS.map((option) => {
        const active = option.value === language;

        return (
          <Pressable
            key={option.value}
            onPress={() => setLanguage(option.value)}
            accessibilityRole="button"
            accessibilityState={{ selected: active }}
            style={({ pressed }) => [
              styles.chip,
              active && (onDark ? styles.chipActiveDark : styles.chipActiveLight),
              pressed && { opacity: 0.85 },
            ]}
          >
            <Text
              style={[
                styles.chipText,
                onDark ? styles.chipTextDark : styles.chipTextLight,
                active &&
                  (onDark
                    ? styles.chipTextActiveDark
                    : styles.chipTextActiveLight),
              ]}
            >
              {option.label}
            </Text>
          </Pressable>
        );
      })}
    </View>
  );
}

const styles = StyleSheet.create({
  track: {
    flexDirection: "row",
    alignSelf: "center",
    borderRadius: 999,
    borderWidth: 1,
    padding: 3,
    gap: 4,
  },
  trackDark: {
    backgroundColor: "rgba(255,255,255,0.10)",
    borderColor: "rgba(255,255,255,0.22)",
  },
  trackLight: {
    backgroundColor: "#f1f5f9",
    borderColor: "#e2e8f0",
    alignSelf: "stretch",
  },
  chip: {
    flex: 1,
    borderRadius: 999,
    paddingHorizontal: 14,
    paddingVertical: 7,
    alignItems: "center",
    justifyContent: "center",
  },
  chipActiveDark: { backgroundColor: "rgba(255,255,255,0.92)" },
  chipActiveLight: { backgroundColor: "#ffffff" },
  chipText: { fontSize: 12, fontWeight: "700" },
  chipTextDark: { color: "rgba(255,255,255,0.85)" },
  chipTextLight: { color: "#64748b" },
  chipTextActiveDark: { color: "#15803D" },
  chipTextActiveLight: { color: "#15803D" },
});
