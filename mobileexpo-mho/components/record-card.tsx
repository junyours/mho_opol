import { Ionicons } from "@expo/vector-icons";
import React, { type ReactNode } from "react";
import { Pressable, StyleSheet, Text, View } from "react-native";

const T = {
  green700: "#15803D",
  slate50: "#f8fafc",
  slate100: "#f1f5f9",
  slate200: "#e2e8f0",
  slate400: "#94a3b8",
  slate600: "#475569",
  slate700: "#334155",
  slate900: "#0f172a",
  white: "#ffffff",
};

const TONES = {
  info: { background: "rgba(6,182,212,0.10)", color: "#0e7490" },
  success: { background: "rgba(34,197,94,0.10)", color: T.green700 },
  warning: { background: "rgba(245,158,11,0.10)", color: "#b45309" },
  danger: { background: "rgba(239,68,68,0.10)", color: "#b91c1c" },
  muted: { background: T.slate100, color: T.slate600 },
} as const;

export type RecordBadgeTone = keyof typeof TONES;

export type RecordBadge = {
  label: string;
  tone?: RecordBadgeTone;
};

export type RecordAction = {
  label: string;
  icon: React.ComponentProps<typeof Ionicons>["name"];
  onPress: () => void;
};

/**
 * One entry card, shared by every Records tab and its laboratory sub-tabs so
 * the visit, prescription and lab lists read identically.
 */
export function RecordCard({
  badges = [],
  title,
  subtitle,
  metaLines = [],
  expanded = false,
  onToggle,
  detailLabel,
  actions = [],
  children,
  compact = false,
}: {
  badges?: RecordBadge[];
  title: string;
  subtitle?: string;
  metaLines?: string[];
  expanded?: boolean;
  onToggle?: () => void;
  /** Overrides the "View details" / "Hide details" wording. */
  detailLabel?: string;
  actions?: RecordAction[];
  children?: ReactNode;
  /** Scaled-down rendering, for a record list nested inside another card. */
  compact?: boolean;
}) {
  const visibleMeta = metaLines.filter((line) => line.length > 0);

  return (
    <View style={[styles.card, compact && styles.cardCompact]}>
      <View style={styles.top}>
        <View style={styles.main}>
          {badges.length > 0 ? (
            <View style={styles.badgeRow}>
              {badges.map((badge) => (
                <View
                  key={badge.label}
                  style={[
                    styles.badge,
                    compact && styles.badgeCompact,
                    { backgroundColor: TONES[badge.tone ?? "info"].background },
                  ]}
                >
                  <Text
                    style={[
                      styles.badgeText,
                      compact && styles.badgeTextCompact,
                      { color: TONES[badge.tone ?? "info"].color },
                    ]}
                  >
                    {badge.label}
                  </Text>
                </View>
              ))}
            </View>
          ) : null}

          <Text style={[styles.title, compact && styles.titleCompact]}>
            {title}
          </Text>
          {subtitle ? (
            <Text style={[styles.subtitle, compact && styles.subtitleCompact]}>
              {subtitle}
            </Text>
          ) : null}
          {visibleMeta.map((line, index) => (
            <Text
              key={`${line}-${index}`}
              style={[styles.meta, compact && styles.metaCompact]}
            >
              {line}
            </Text>
          ))}
        </View>

        {onToggle ? (
          <Pressable
            onPress={onToggle}
            style={({ pressed }) => [
              styles.detailButton,
              compact && styles.detailButtonCompact,
              pressed && { opacity: 0.85 },
            ]}
          >
            <Text
              style={[
                styles.detailButtonText,
                compact && styles.detailButtonTextCompact,
              ]}
            >
              {detailLabel ?? (expanded ? "Hide details" : "View details")}
            </Text>
          </Pressable>
        ) : null}
      </View>

      {actions.length > 0 ? (
        <View style={[styles.actionRow, compact && styles.actionRowCompact]}>
          {actions.map((action) => (
            <Pressable
              key={action.label}
              onPress={action.onPress}
              style={({ pressed }) => [
                styles.actionButton,
                compact && styles.actionButtonCompact,
                pressed && { opacity: 0.85 },
              ]}
            >
              <Ionicons
                name={action.icon}
                size={compact ? 11 : 13}
                color={T.green700}
              />
              <Text
                style={[styles.actionText, compact && styles.actionTextCompact]}
              >
                {action.label}
              </Text>
            </Pressable>
          ))}
        </View>
      ) : null}

      {expanded && children ? (
        <View
          style={[styles.detailPanel, compact && styles.detailPanelCompact]}
        >
          {children}
        </View>
      ) : null}
    </View>
  );
}

export const recordCardStyles = StyleSheet.create({
  label: {
    fontSize: 11,
    fontWeight: "700",
    color: T.slate600,
    textTransform: "uppercase",
    letterSpacing: 0.3,
    marginBottom: 4,
    marginTop: 8,
  },
  value: { fontSize: 12, lineHeight: 18, color: T.slate700 },
  labelCompact: {
    fontSize: 9.5,
    marginBottom: 3,
    marginTop: 6,
  },
  valueCompact: { fontSize: 11, lineHeight: 16 },
  grid: { flexDirection: "row", gap: 12, marginBottom: 4 },
  gridCol: { flex: 1 },
});

const styles = StyleSheet.create({
  card: {
    borderRadius: 16,
    borderWidth: 1,
    borderColor: T.slate200,
    backgroundColor: T.white,
    padding: 14,
    marginBottom: 12,
  },
  // The nested variant: same anatomy, tightened so a whole list fits inside
  // another card without dwarfing it.
  cardCompact: {
    borderRadius: 12,
    padding: 10,
    marginBottom: 8,
  },
  top: {
    flexDirection: "row",
    alignItems: "flex-start",
    justifyContent: "space-between",
    gap: 12,
  },
  main: { flex: 1 },
  badgeRow: {
    flexDirection: "row",
    alignItems: "center",
    flexWrap: "wrap",
    gap: 6,
    marginBottom: 6,
  },
  badge: {
    borderRadius: 999,
    paddingHorizontal: 10,
    paddingVertical: 4,
  },
  badgeCompact: {
    paddingHorizontal: 8,
    paddingVertical: 2,
    marginBottom: 4,
  },
  badgeText: {
    fontSize: 10,
    fontWeight: "700",
    letterSpacing: 0.2,
  },
  badgeTextCompact: { fontSize: 9 },
  title: {
    fontSize: 13,
    fontWeight: "800",
    color: T.slate900,
    marginBottom: 3,
  },
  titleCompact: { fontSize: 11.5, marginBottom: 2 },
  subtitle: { fontSize: 11, color: T.slate600 },
  subtitleCompact: { fontSize: 10 },
  meta: { fontSize: 11, color: T.slate700, lineHeight: 17 },
  metaCompact: { fontSize: 10, lineHeight: 15 },
  detailButton: {
    paddingHorizontal: 12,
    paddingVertical: 8,
    borderRadius: 999,
    backgroundColor: T.slate50,
    borderWidth: 1,
    borderColor: T.slate200,
  },
  detailButtonCompact: { paddingHorizontal: 9, paddingVertical: 5 },
  detailButtonText: {
    fontSize: 11,
    fontWeight: "700",
    color: T.green700,
  },
  detailButtonTextCompact: { fontSize: 10 },
  actionRow: {
    flexDirection: "row",
    flexWrap: "wrap",
    gap: 8,
    marginTop: 12,
  },
  actionRowCompact: { gap: 6, marginTop: 8 },
  actionButton: {
    flexDirection: "row",
    alignItems: "center",
    gap: 5,
    borderRadius: 999,
    borderWidth: 1,
    borderColor: T.slate200,
    backgroundColor: T.white,
    paddingHorizontal: 12,
    paddingVertical: 8,
  },
  actionButtonCompact: { paddingHorizontal: 9, paddingVertical: 5, gap: 4 },
  actionText: { fontSize: 11, fontWeight: "700", color: T.green700 },
  actionTextCompact: { fontSize: 10 },
  detailPanel: {
    marginTop: 12,
    paddingTop: 12,
    borderTopWidth: 1,
    borderTopColor: T.slate200,
  },
  detailPanelCompact: { marginTop: 8, paddingTop: 8 },
});
