import { Ionicons } from "@expo/vector-icons";
import React from "react";
import { StyleSheet, Text, View } from "react-native";

const T = {
  green700: "#15803D",
  slate500: "#64748b",
  slate800: "#1e293b",
};

/**
 * Tinted icon + title + line of context, used to make an empty list obvious.
 * Shared by the records screen and its X-Ray / Ultrasound / Laboratory tabs.
 */
export default function EmptyState({
  icon,
  title,
  text,
}: {
  icon: React.ComponentProps<typeof Ionicons>["name"];
  title: string;
  text: string;
}) {
  return (
    <View style={styles.wrap}>
      <View style={styles.iconWrap}>
        <Ionicons name={icon} size={22} color={T.green700} />
      </View>
      <Text style={styles.title}>{title}</Text>
      <Text style={styles.text}>{text}</Text>
    </View>
  );
}

const styles = StyleSheet.create({
  wrap: {
    paddingHorizontal: 16,
    paddingVertical: 22,
    alignItems: "center",
  },
  iconWrap: {
    width: 48,
    height: 48,
    borderRadius: 16,
    backgroundColor: "rgba(34,197,94,0.12)",
    alignItems: "center",
    justifyContent: "center",
    marginBottom: 12,
  },
  title: {
    fontSize: 14,
    fontWeight: "700",
    color: T.slate800,
    marginBottom: 4,
    textAlign: "center",
  },
  text: {
    fontSize: 12,
    color: T.slate500,
    lineHeight: 18,
    textAlign: "center",
    maxWidth: 250,
  },
});
