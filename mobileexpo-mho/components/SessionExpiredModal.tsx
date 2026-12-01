import { Ionicons } from "@expo/vector-icons";
import { LinearGradient } from "expo-linear-gradient";
import { useRouter } from "expo-router";
import { useEffect, useState } from "react";
import { Modal, Pressable, StyleSheet, Text, View } from "react-native";

import { clearPersistedAuthSession } from "@/lib/auth-storage";
import { disconnectRealtime } from "@/lib/realtime";
import {
  clearSessionExpired,
  getSessionExpiredState,
  subscribeSessionExpired,
  type SessionExpiredState,
} from "@/lib/session-guard";

/**
 * The mobile counterpart of the admin dashboard's `#authGuardOverlay`: a
 * blocking card that says WHY the session ended, worded differently for a
 * takeover and for a password change.
 *
 * Mounted once in the root layout so it can appear over whichever screen
 * happened to notice the dead token first. It deliberately cannot be dismissed
 * - the session is already gone, so the only way out is to sign in again.
 */
export default function SessionExpiredModal() {
  const router = useRouter();
  const [state, setState] = useState<SessionExpiredState | null>(
    getSessionExpiredState,
  );
  const [signingOut, setSigningOut] = useState(false);

  useEffect(() => {
    // Re-read on mount in case the guard fired between the first render and
    // this effect running.
    setState(getSessionExpiredState());

    return subscribeSessionExpired(setState);
  }, []);

  async function returnToLogin() {
    setSigningOut(true);

    try {
      // The token is already dead server-side; drop every local trace of it.
      disconnectRealtime();
      await clearPersistedAuthSession();
    } finally {
      setSigningOut(false);
      clearSessionExpired();
      router.replace("/screenviews/aut-landing/login-screen" as any);
    }
  }

  return (
    <Modal
      visible={state !== null}
      transparent
      animationType="fade"
      onRequestClose={() => {}}
    >
      <View style={styles.overlay}>
        <View style={styles.card}>
          <View style={styles.iconCircle}>
            <Ionicons name="lock-closed-outline" size={26} color="#dc2626" />
          </View>

          <Text style={styles.title}>Session Required</Text>
          <Text style={styles.message}>{state?.message}</Text>

          <Pressable
            onPress={returnToLogin}
            disabled={signingOut}
            style={({ pressed }) => [
              styles.buttonWrap,
              (pressed || signingOut) && { opacity: 0.85 },
            ]}
          >
            <LinearGradient
              colors={["#22c55e", "#15803d"]}
              start={{ x: 0, y: 0 }}
              end={{ x: 1, y: 1 }}
              style={styles.button}
            >
              <Text style={styles.buttonText}>
                {signingOut ? "Logging out..." : "Log In"}
              </Text>
            </LinearGradient>
          </Pressable>
        </View>
      </View>
    </Modal>
  );
}

const styles = StyleSheet.create({
  overlay: {
    flex: 1,
    alignItems: "center",
    justifyContent: "center",
    padding: 20,
    backgroundColor: "rgba(15,23,42,0.45)",
  },
  card: {
    width: "100%",
    maxWidth: 360,
    borderRadius: 20,
    backgroundColor: "#ffffff",
    paddingHorizontal: 24,
    paddingVertical: 28,
    alignItems: "center",
  },
  iconCircle: {
    width: 56,
    height: 56,
    borderRadius: 28,
    backgroundColor: "#fef2f2",
    alignItems: "center",
    justifyContent: "center",
    marginBottom: 14,
  },
  title: {
    fontSize: 17,
    fontWeight: "800",
    color: "#0f172a",
    marginBottom: 8,
    textAlign: "center",
  },
  message: {
    fontSize: 13,
    lineHeight: 19,
    color: "#64748b",
    textAlign: "center",
    marginBottom: 22,
  },
  buttonWrap: {
    width: "100%",
    borderRadius: 12,
    overflow: "hidden",
  },
  button: {
    height: 46,
    alignItems: "center",
    justifyContent: "center",
  },
  buttonText: {
    fontSize: 14,
    fontWeight: "700",
    color: "#ffffff",
  },
});
