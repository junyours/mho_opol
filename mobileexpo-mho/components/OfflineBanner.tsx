import { useNetInfo } from "@react-native-community/netinfo";
import { Platform, StatusBar, StyleSheet, Text, View } from "react-native";
import { useSafeAreaInsets } from "react-native-safe-area-context";

import { useI18n } from "@/lib/i18n";

/**
 * A slim bar that stays on screen only while the device has no working
 * connection, so the reason a request failed is visible before the user has to
 * make sense of an error message about it.
 *
 * `isConnected` and `isInternetReachable` are tri-state - both are null until
 * the first probe answers - so only a definite false counts as offline.
 * Treating null as offline would flash the bar on every cold start.
 */
export default function OfflineBanner() {
  const insets = useSafeAreaInsets();
  const { t } = useI18n();
  const { isConnected, isInternetReachable } = useNetInfo();

  const offline = isConnected === false || isInternetReachable === false;
  if (!offline) return null;

  // The app draws edge-to-edge on Android, so the bar has to clear the status
  // bar itself rather than relying on the screen below it to.
  const top = Math.max(
    insets.top,
    Platform.OS === "android" ? (StatusBar.currentHeight ?? 0) : 0,
  );

  return (
    <View style={[styles.banner, { paddingTop: top + 8 }]} pointerEvents="none">
      <Text style={styles.text}>{t("common.offline")}</Text>
    </View>
  );
}

const styles = StyleSheet.create({
  banner: {
    position: "absolute",
    top: 0,
    left: 0,
    right: 0,
    // The palette's red700, matching how the app already styles errors.
    backgroundColor: "#b91c1c",
    paddingHorizontal: 14,
    paddingBottom: 8,
    alignItems: "center",
    zIndex: 1000,
  },
  text: {
    color: "#ffffff",
    fontSize: 12.5,
    fontWeight: "600",
    textAlign: "center",
  },
});
