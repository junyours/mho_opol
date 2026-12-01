import { Ionicons } from "@expo/vector-icons";
import React, { useEffect, useState } from "react";
import {
  ActivityIndicator,
  Modal,
  Platform,
  Pressable,
  StyleSheet,
  Text,
  View,
} from "react-native";

import { APP_BASE_URL } from "@/lib/api";
import {
  canPrintDocuments,
  printDoc,
  resolveAuthImages,
  shareDocAsPdf,
  type PrintDoc,
} from "@/lib/print-docs";

const T = {
  green600: "#16A34A",
  green700: "#15803D",
  slate100: "#f1f5f9",
  slate200: "#e2e8f0",
  slate400: "#94a3b8",
  slate500: "#64748b",
  slate600: "#475569",
  slate900: "#0f172a",
  white: "#ffffff",
  amber700: "#b45309",
};

// react-native-webview ships no web build, so it is only required on device.
const WebView: any =
  Platform.OS === "web" ? null : require("react-native-webview").WebView;

/**
 * Preview + export sheet for a printable document.
 *
 * The sheet shows the very same HTML that gets printed, rendered in a WebView,
 * so what the patient previews is exactly what the print sheet / PDF contains.
 * The sheet is a fixed height while the header and action buttons stay put.
 */
export function DocumentModal({
  visible,
  doc,
  onClose,
}: {
  visible: boolean;
  doc: PrintDoc | null;
  onClose: () => void;
}) {
  const [busy, setBusy] = useState<"print" | "share" | null>(null);
  const [notice, setNotice] = useState("");
  const [previewHtml, setPreviewHtml] = useState("");
  const [preparing, setPreparing] = useState(false);

  const printable = canPrintDocuments();

  // The signature images sit behind auth, so the document is resolved to
  // inline data URIs before it is shown or printed.
  useEffect(() => {
    let cancelled = false;

    if (!visible || !doc) {
      setPreviewHtml("");
      return;
    }

    setPreparing(true);
    resolveAuthImages(doc.html)
      .then((html) => {
        if (!cancelled) setPreviewHtml(html);
      })
      .finally(() => {
        if (!cancelled) setPreparing(false);
      });

    return () => {
      cancelled = true;
    };
  }, [visible, doc]);

  async function run(action: "print" | "share") {
    if (!doc || busy) return;
    setBusy(action);
    setNotice("");
    try {
      if (action === "print") {
        await printDoc(doc);
      } else {
        await shareDocAsPdf(doc);
      }
    } catch (error) {
      setNotice(
        error instanceof Error && error.message
          ? error.message
          : "Unable to export this document.",
      );
    } finally {
      setBusy(null);
    }
  }

  return (
    <Modal
      visible={visible}
      transparent
      animationType="fade"
      onRequestClose={onClose}
    >
      <Pressable style={styles.backdrop} onPress={onClose}>
        <View />
      </Pressable>

      <View style={styles.sheet}>
        <View style={styles.header}>
          <View style={styles.headerText}>
            <Text style={styles.headerTitle}>{doc?.title ?? "Document"}</Text>
            <Text style={styles.headerSubtitle}>
              {doc ? "Preview the document before printing." : ""}
            </Text>
          </View>
          <Pressable
            onPress={onClose}
            style={({ pressed }) => [
              styles.closeButton,
              pressed && { opacity: 0.85 },
            ]}
          >
            <Ionicons name="close" size={16} color={T.slate600} />
          </Pressable>
        </View>

        <View style={styles.body}>
          {preparing ? (
            <View style={styles.center}>
              <ActivityIndicator color={T.green700} />
            </View>
          ) : WebView && previewHtml ? (
            <WebView
              originWhitelist={["*"]}
              source={{ html: previewHtml, baseUrl: APP_BASE_URL }}
              style={styles.webview}
              automaticallyAdjustContentInsets={false}
            />
          ) : (
            <View style={styles.center}>
              <Text style={styles.centerText}>
                Document preview is available in the mobile app.
              </Text>
            </View>
          )}
        </View>

        <View style={styles.footer}>
          {notice ? (
            <View style={styles.notice}>
              <Ionicons name="alert-circle" size={13} color={T.amber700} />
              <Text style={styles.noticeText}>{notice}</Text>
            </View>
          ) : null}

          {printable ? (
            <View style={styles.actions}>
              <Pressable
                onPress={() => run("share")}
                disabled={busy !== null || !doc}
                style={({ pressed }) => [
                  styles.secondaryButton,
                  pressed && { opacity: 0.85 },
                ]}
              >
                {busy === "share" ? (
                  <ActivityIndicator size="small" color={T.green700} />
                ) : (
                  <>
                    <Ionicons
                      name="download-outline"
                      size={14}
                      color={T.green700}
                    />
                    <Text style={styles.secondaryText}>Save as PDF</Text>
                  </>
                )}
              </Pressable>

              <Pressable
                onPress={() => run("print")}
                disabled={busy !== null || !doc}
                style={({ pressed }) => [
                  styles.primaryButton,
                  pressed && { opacity: 0.85 },
                ]}
              >
                {busy === "print" ? (
                  <ActivityIndicator size="small" color={T.white} />
                ) : (
                  <>
                    <Ionicons name="print-outline" size={14} color={T.white} />
                    <Text style={styles.primaryText}>Print</Text>
                  </>
                )}
              </Pressable>
            </View>
          ) : (
            <Text style={styles.noticeText}>
              Printing and PDF export are available in the mobile app only.
            </Text>
          )}
        </View>
      </View>
    </Modal>
  );
}

const styles = StyleSheet.create({
  backdrop: {
    position: "absolute",
    top: 0,
    left: 0,
    right: 0,
    bottom: 0,
    backgroundColor: "rgba(15,23,42,0.45)",
  },
  // Fixed height so the document scrolls inside and the actions stay pinned.
  sheet: {
    position: "absolute",
    left: 0,
    right: 0,
    bottom: 0,
    height: "88%",
    backgroundColor: T.slate100,
    borderTopLeftRadius: 20,
    borderTopRightRadius: 20,
    borderWidth: 1,
    borderColor: T.slate200,
    overflow: "hidden",
  },
  header: {
    flexDirection: "row",
    alignItems: "flex-start",
    gap: 12,
    paddingHorizontal: 18,
    paddingTop: 16,
    paddingBottom: 12,
    backgroundColor: T.white,
    borderBottomWidth: 1,
    borderBottomColor: T.slate200,
  },
  headerText: { flex: 1 },
  headerTitle: {
    fontSize: 15,
    fontWeight: "800",
    color: T.slate900,
  },
  headerSubtitle: {
    marginTop: 3,
    fontSize: 11,
    color: T.slate500,
  },
  closeButton: {
    width: 30,
    height: 30,
    borderRadius: 15,
    alignItems: "center",
    justifyContent: "center",
    backgroundColor: T.slate100,
  },
  body: {
    flex: 1,
    backgroundColor: T.slate100,
  },
  webview: {
    flex: 1,
    backgroundColor: T.slate100,
  },
  center: {
    flex: 1,
    alignItems: "center",
    justifyContent: "center",
    paddingHorizontal: 24,
  },
  centerText: {
    fontSize: 12,
    textAlign: "center",
    color: T.slate500,
  },
  footer: {
    paddingHorizontal: 18,
    paddingTop: 12,
    paddingBottom: 18,
    backgroundColor: T.white,
    borderTopWidth: 1,
    borderTopColor: T.slate200,
    gap: 10,
  },
  actions: { flexDirection: "row", gap: 10 },
  primaryButton: {
    flex: 1.3,
    flexDirection: "row",
    alignItems: "center",
    justifyContent: "center",
    gap: 6,
    borderRadius: 999,
    backgroundColor: T.green600,
    paddingVertical: 12,
  },
  primaryText: { fontSize: 12, fontWeight: "700", color: T.white },
  secondaryButton: {
    flex: 1,
    flexDirection: "row",
    alignItems: "center",
    justifyContent: "center",
    gap: 6,
    borderRadius: 999,
    borderWidth: 1,
    borderColor: T.slate200,
    backgroundColor: T.white,
    paddingVertical: 12,
  },
  secondaryText: { fontSize: 12, fontWeight: "700", color: T.green700 },
  notice: {
    flexDirection: "row",
    alignItems: "center",
    gap: 6,
    borderRadius: 12,
    backgroundColor: "rgba(245,158,11,0.10)",
    paddingHorizontal: 10,
    paddingVertical: 8,
  },
  noticeText: { flex: 1, fontSize: 11, lineHeight: 16, color: T.amber700 },
});
