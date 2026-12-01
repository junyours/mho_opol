import type { ReactNode } from "react";
import { useEffect, useMemo, useRef, useState } from "react";
import {
  ActivityIndicator,
  Animated,
  Image,
  Keyboard,
  Platform,
  Pressable,
  ScrollView,
  type ScrollViewInstance,
  StyleSheet,
  Text,
  TextInput,
  View,
} from "react-native";

import AppScreen, { LOGO_SOURCE } from "@/components/AppScreen";
import { API_BASE_URL } from "@/lib/api";
import { useI18n } from "@/lib/i18n";
import { translateAutoText } from "@/lib/i18n/auto-text";
import { markPatientMessagesAsRead } from "@/lib/notifications";
import { subscribeRealtime } from "@/lib/realtime";
import { Ionicons } from "@expo/vector-icons";
import { useRouter } from "expo-router";
import { useIsFocused } from "expo-router/react-navigation";
import type { StyleProp, ViewStyle } from "react-native";
import { useSafeAreaInsets } from "react-native-safe-area-context";

// The thread opens on the ten newest messages; "Load older messages" pulls in
// the next ten before them, and so on.
const MESSAGE_PAGE_SIZE = 10;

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
  red700: "#b91c1c",
};

type ConversationUser = {
  user_id: number;
  firstname?: string | null;
  middlename?: string | null;
  lastname?: string | null;
};

type ConversationItem = {
  conversation_id: number;
  user_id: number;
  messages_count?: number;
  user?: ConversationUser | null;
};

type MessageItem = {
  message_id: number;
  sender: "user" | "bot";
  message_text: string;
  created_at?: string;
};

type AnimatedCardProps = {
  children: ReactNode;
  delay?: number;
  style?: StyleProp<ViewStyle>;
};

function AnimatedCard({ children, delay = 0, style }: AnimatedCardProps) {
  const anim = useRef(new Animated.Value(0)).current;

  useEffect(() => {
    Animated.timing(anim, {
      toValue: 1,
      duration: 480,
      delay,
      useNativeDriver: true,
    }).start();
  }, [anim, delay]);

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

type SectionCardProps = {
  title: string;
  badge?: string;
  children: ReactNode;
  delay?: number;
  style?: StyleProp<ViewStyle>;
};

function SectionCard({
  title,
  badge,
  children,
  delay = 0,
  style,
}: SectionCardProps) {
  return (
    <AnimatedCard delay={delay} style={[styles.sectionCard, style]}>
      <View style={styles.sectionHeader}>
        {badge ? (
          <View style={styles.sectionBadge}>
            <Text style={styles.sectionBadgeText}>{badge}</Text>
          </View>
        ) : null}
        <Text style={styles.sectionTitle}>{title}</Text>
      </View>
      <View style={styles.sectionBody}>{children}</View>
    </AnimatedCard>
  );
}

function formatTimeLabel(value?: string) {
  if (!value) return "Just now";
  const dt = new Date(value);
  if (Number.isNaN(dt.getTime())) return "Just now";
  return dt.toLocaleString([], {
    month: "short",
    day: "numeric",
    hour: "2-digit",
    minute: "2-digit",
    // Force a 12-hour clock so the reader always sees AM/PM instead of the
    // locale default (which is 24-hour in many regions).
    hour12: true,
  });
}

export default function ChatScreen() {
  const router = useRouter();
  const isFocused = useIsFocused();
  const { language } = useI18n();
  // The screen runs edge to edge, so the composer carries the bottom inset
  // itself instead of the SafeAreaView reserving it.
  const insets = useSafeAreaInsets();

  // Edge-to-edge Android no longer resizes the window when the keyboard opens,
  // so KeyboardAvoidingView's padding never lifts the composer - the keyboard
  // ended up sitting right on top of the field being typed in. The lift is
  // driven from the keyboard events instead, which land on both platforms.
  const keyboardPad = useRef(new Animated.Value(0)).current;
  useEffect(() => {
    const showEvent =
      Platform.OS === "ios" ? "keyboardWillShow" : "keyboardDidShow";
    const hideEvent =
      Platform.OS === "ios" ? "keyboardWillHide" : "keyboardDidHide";

    const liftTo = (value: number, duration: number) => {
      Animated.timing(keyboardPad, {
        toValue: value,
        duration,
        // Padding cannot run on the native driver.
        useNativeDriver: false,
      }).start();
    };

    const showSub = Keyboard.addListener(showEvent, (event) => {
      const height = Number(event?.endCoordinates?.height ?? 0);
      // The composer already sits above the home-indicator inset, so only the
      // keyboard height beyond that inset has to be added.
      liftTo(Math.max(0, height - insets.bottom), 200);
      // Keep the newest message in view instead of leaving the reader parked
      // behind the keyboard.
      scrollMessagesToEnd(true);
    });
    const hideSub = Keyboard.addListener(hideEvent, () => liftTo(0, 180));

    return () => {
      showSub.remove();
      hideSub.remove();
    };
  }, [insets.bottom, keyboardPad]);

  const messageScrollRef = useRef<ScrollViewInstance | null>(null);
  const loadingConversationsRef = useRef(false);
  const loadingMessagesRef = useRef(false);
  // True until the message list has scrolled to the bottom at least once
  // for the currently-open conversation. Lets us jump (no animation) on
  // first open, then animate smoothly for anything after that.
  const hasScrolledToBottomRef = useRef(false);
  // Where the reader is parked, plus the height of the content that far. Older
  // pages are prepended from the top, so the two are used to hold the reader's
  // place instead of dragging the view back down to the newest message.
  const scrollOffsetRef = useRef(0);
  const contentHeightRef = useRef(0);
  const prependingOlderRef = useRef(false);
  // Mirrors `messagePage` for the polling closure, which is created once per
  // conversation and would otherwise keep seeing page one.
  const messagePageRef = useRef(1);

  const [conversations, setConversations] = useState<ConversationItem[]>([]);
  const [selectedConversationId, setSelectedConversationId] = useState<
    number | null
  >(null);
  const [messages, setMessages] = useState<MessageItem[]>([]);
  const [draft, setDraft] = useState("");
  const [loadingConversations, setLoadingConversations] = useState(false);
  const [loadingMessages, setLoadingMessages] = useState(false);
  const [sending, setSending] = useState(false);
  const [error, setError] = useState("");
  const [messagePage, setMessagePage] = useState(1);
  const [hasOlderMessages, setHasOlderMessages] = useState(false);
  const [loadingOlder, setLoadingOlder] = useState(false);

  // Read by the realtime handler so the socket is not re-subscribed every time
  // the patient opens another conversation.
  const selectedConversationRef = useRef<number | null>(null);
  // Bumped when a message arrives for a thread that is not open.
  const [realtimeTick, setRealtimeTick] = useState(0);

  const selectedConversation = useMemo(
    () =>
      conversations.find(
        (item) => item.conversation_id === selectedConversationId,
      ) ?? null,
    [conversations, selectedConversationId],
  );

  function scrollMessagesToEnd(animated: boolean) {
    requestAnimationFrame(() => {
      messageScrollRef.current?.scrollToEnd({ animated });
    });
  }

  async function loadConversations(selectId?: number | null) {
    if (loadingConversationsRef.current) return;

    const token = (globalThis as any)?.apiToken as string | undefined;
    if (!token) {
      setError("Please log in again.");
      return;
    }

    loadingConversationsRef.current = true;
    setLoadingConversations(true);
    try {
      const response = await fetch(
        `${API_BASE_URL}/conversations?per_page=50`,
        {
          headers: {
            Accept: "application/json",
            Authorization: `Bearer ${token}`,
          },
        },
      );

      const data = await response.json().catch(() => ({}));
      if (!response.ok) {
        const message =
          typeof data?.message === "string" && data.message.length > 0
            ? data.message
            : "Unable to load conversations.";
        setError(message);
        return;
      }

      const list: ConversationItem[] = Array.isArray(data?.data)
        ? data.data
        : Array.isArray(data)
          ? data
          : [];

      if (list.length === 0) {
        const createResponse = await fetch(`${API_BASE_URL}/conversations`, {
          method: "POST",
          headers: {
            "Content-Type": "application/json",
            Accept: "application/json",
            Authorization: `Bearer ${token}`,
          },
          body: JSON.stringify({}),
        });

        const created = await createResponse.json().catch(() => ({}));
        if (createResponse.ok && created?.conversation_id) {
          const createdConversation = created as ConversationItem;
          setConversations([createdConversation]);
          setSelectedConversationId(createdConversation.conversation_id);
          setError("");
          return;
        }
      }

      setConversations(list.length > 0 ? [list[0]] : []);
      setSelectedConversationId((current) => {
        if (selectId && list.some((item) => item.conversation_id === selectId))
          return selectId;
        if (current && list.some((item) => item.conversation_id === current))
          return current;
        return list[0]?.conversation_id ?? null;
      });
      setError("");
    } catch {
      setError("Network error. Please try again.");
    } finally {
      loadingConversationsRef.current = false;
      setLoadingConversations(false);
    }
  }

  async function loadMessages(conversationId: number, page = 1) {
    if (loadingMessagesRef.current) return;

    const token = (globalThis as any)?.apiToken as string | undefined;
    if (!token) {
      setError("Please log in again.");
      return;
    }

    loadingMessagesRef.current = true;
    setLoadingMessages(true);
    try {
      const response = await fetch(
        `${API_BASE_URL}/conversations/${conversationId}/messages?per_page=${MESSAGE_PAGE_SIZE}&page=${page}`,
        {
          headers: {
            Accept: "application/json",
            Authorization: `Bearer ${token}`,
          },
        },
      );

      const data = await response.json().catch(() => ({}));
      if (!response.ok) {
        const message =
          typeof data?.message === "string" && data.message.length > 0
            ? data.message
            : "Unable to load messages.";
        setError(message);
        return;
      }

      const raw: MessageItem[] = Array.isArray(data?.data)
        ? data.data
        : Array.isArray(data)
          ? data
          : [];
      const currentPage =
        typeof data?.current_page === "number" ? data.current_page : page;
      const lastPage =
        typeof data?.last_page === "number" ? data.last_page : currentPage;

      // The server pages newest-first, so page one is the latest ten. On screen
      // the thread still reads oldest to newest.
      setMessages([...raw].reverse());
      messagePageRef.current = currentPage;
      setMessagePage(currentPage);
      setHasOlderMessages(currentPage < lastPage);
      setError("");
    } catch {
      setError("Network error. Please try again.");
    } finally {
      loadingMessagesRef.current = false;
      setLoadingMessages(false);
    }
  }

  async function loadOlderMessages() {
    if (loadingOlder || !hasOlderMessages || !selectedConversationId) return;

    const token = (globalThis as any)?.apiToken as string | undefined;
    if (!token) {
      setError("Please log in again.");
      return;
    }

    const nextPage = messagePage + 1;
    setLoadingOlder(true);
    // The list is parked at the newest message, so the size handler has to
    // re-anchor rather than follow the taller content down.
    prependingOlderRef.current = true;
    try {
      const response = await fetch(
        `${API_BASE_URL}/conversations/${selectedConversationId}/messages?per_page=${MESSAGE_PAGE_SIZE}&page=${nextPage}`,
        {
          headers: {
            Accept: "application/json",
            Authorization: `Bearer ${token}`,
          },
        },
      );

      const data = await response.json().catch(() => ({}));
      if (!response.ok) {
        prependingOlderRef.current = false;
        const message =
          typeof data?.message === "string" && data.message.length > 0
            ? data.message
            : "Unable to load older messages.";
        setError(message);
        return;
      }

      const raw: MessageItem[] = Array.isArray(data?.data)
        ? data.data
        : Array.isArray(data)
          ? data
          : [];
      const older = [...raw].reverse();
      const currentPage =
        typeof data?.current_page === "number" ? data.current_page : nextPage;
      const lastPage =
        typeof data?.last_page === "number" ? data.last_page : currentPage;

      setMessages((current) => {
        const seen = new Set(current.map((item) => item.message_id));
        return [
          ...older.filter((item) => !seen.has(item.message_id)),
          ...current,
        ];
      });
      messagePageRef.current = currentPage;
      setMessagePage(currentPage);
      setHasOlderMessages(currentPage < lastPage);
      setError("");
    } catch {
      prependingOlderRef.current = false;
      setError("Network error. Please try again.");
    } finally {
      setLoadingOlder(false);
    }
  }

  async function handleSend() {
    const trimmed = draft.trim();
    if (!trimmed || !selectedConversationId || sending) return;

    const token = (globalThis as any)?.apiToken as string | undefined;
    if (!token) {
      setError("Please log in again.");
      return;
    }

    setSending(true);
    try {
      const response = await fetch(
        `${API_BASE_URL}/conversations/${selectedConversationId}/messages`,
        {
          method: "POST",
          headers: {
            "Content-Type": "application/json",
            Accept: "application/json",
            Authorization: `Bearer ${token}`,
          },
          body: JSON.stringify({ message_text: trimmed }),
        },
      );

      const data = await response.json().catch(() => ({}));
      if (!response.ok) {
        const message =
          typeof data?.message === "string" && data.message.length > 0
            ? data.message
            : "Unable to send message.";
        setError(message);
        return;
      }

      setDraft("");

      // The POST already returns the stored row, so it is appended straight
      // away - reloading page one would throw away any older messages the
      // patient had pulled in above.
      const sent: MessageItem = {
        message_id: Number(data?.message_id),
        sender: data?.sender === "bot" ? "bot" : "user",
        message_text: String(data?.message_text ?? trimmed),
        created_at: data?.created_at ?? undefined,
      };
      setMessages((current) =>
        current.some((item) => item.message_id === sent.message_id)
          ? current
          : [...current, sent],
      );
      await loadConversations(selectedConversationId);
    } catch {
      setError("Network error. Please try again.");
    } finally {
      setSending(false);
    }
  }

  useEffect(() => {
    if (!isFocused) return;
    loadConversations();
  }, [isFocused]);

  // Opening the chat is the patient reading their messages, so the header's
  // unread-message badge is cleared on the server; the dashboard re-reads it
  // when the patient comes back.
  useEffect(() => {
    if (!isFocused) return;

    const token = (globalThis as any)?.apiToken as string | undefined;
    if (!token) return;

    void markPatientMessagesAsRead(token).catch(() => {
      // A refusal only leaves the badge on; nothing else depends on it.
    });
  }, [isFocused]);

  useEffect(() => {
    selectedConversationRef.current = selectedConversationId;
  }, [selectedConversationId]);

  useEffect(() => {
    if (!isFocused) return;

    if (!selectedConversationId) {
      setMessages([]);
      return;
    }

    // New thread opened: reset so the first render jumps straight to the
    // bottom instead of animating from wherever the previous thread left off.
    hasScrolledToBottomRef.current = false;
    messagePageRef.current = 1;
    setMessagePage(1);
    loadMessages(selectedConversationId);

    // Safety net for when the socket is unavailable; live updates arrive
    // through the subscription below. Only the newest page is polled - a
    // reload would drop the older pages the patient already pulled in.
    const intervalId = setInterval(() => {
      if (messagePageRef.current === 1)
        void loadMessages(selectedConversationId);
    }, 60000);

    return () => {
      clearInterval(intervalId);
    };
  }, [isFocused, selectedConversationId]);

  // Live messages. The backend emits NewMessage on private-messages.<userId>
  // for both the receiver and the sender.
  useEffect(() => {
    if (!isFocused) return;

    const userId = (globalThis as any)?.currentUser?.user_id;
    if (!userId) return;

    return subscribeRealtime(
      `private-messages.${userId}`,
      "message.new",
      (payload: any) => {
        // Our own message is already on screen: handleSend() reloads the thread.
        if (Number(payload?.sender_id) === Number(userId)) return;

        const raw = payload?.message;
        const conversationId = Number(
          raw?.conversation_id ?? payload?.conversation_id,
        );

        if (!raw || conversationId !== selectedConversationRef.current) {
          // A different thread changed, so refresh the list and unread badges.
          if (conversationId) setRealtimeTick((tick) => tick + 1);
          return;
        }

        const incoming: MessageItem = {
          message_id: Number(raw.message_id),
          sender: raw.sender === "bot" ? "bot" : "user",
          message_text: String(raw.message_text ?? ""),
          created_at: raw.created_at ?? undefined,
        };

        setMessages((current) =>
          current.some((item) => item.message_id === incoming.message_id)
            ? current
            : [...current, incoming],
        );
      },
    );
  }, [isFocused]);

  // Refreshes the conversation list after a message landed in another thread.
  useEffect(() => {
    if (realtimeTick === 0) return;
    void loadConversations(selectedConversationRef.current);
  }, [realtimeTick]);

  const selectedName = "Receptionist";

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

        <Text style={styles.headerTitle}>Messages</Text>
        <Text style={styles.headerGreeting}>
          Communicate with the receptionist.
        </Text>
      </View>
      <Pressable
        style={({ pressed }) => [
          styles.headerBtn,
          pressed && { opacity: 0.85 },
        ]}
        onPress={() => router.replace("/screenviews/(tabs)" as any)}
      >
        <Text style={styles.headerBtnText}>Back</Text>
      </Pressable>
    </View>
  );

  return (
    // AppScreen owns the safe area and the green header; the chat surface is a
    // fixed sheet, so the screen itself must not scroll.
    <AppScreen header={headerContent} scroll={false}>
      <View style={styles.contentSurface}>
        {error ? (
          <View style={[styles.messageBadge, styles.messageBadgeError]}>
            <Ionicons name="alert-circle" size={14} color={T.red700} />
            <Text style={[styles.messageBadgeText, { color: T.red700 }]}>
              {error}
            </Text>
          </View>
        ) : null}

        <SectionCard
          title="Receptionist Chat"
          badge="Messages"
          delay={120}
          // Full-bleed: the panel runs edge to edge, so the thread gets the
          // whole width instead of sitting inside a floating card.
          style={styles.chatPanel}
        >
          {selectedConversation ? (
            <Animated.View
              // The padding is animated from the keyboard height, so the
              // message list shrinks and the composer slides up with it.
              style={[styles.chatBody, { paddingBottom: keyboardPad }]}
            >
              <ScrollView
                ref={messageScrollRef as any}
                style={styles.messageScroll}
                contentContainerStyle={styles.messageContent}
                scrollEventThrottle={16}
                onScroll={(event) => {
                  scrollOffsetRef.current = event.nativeEvent.contentOffset.y;
                }}
                onContentSizeChange={(_width, height) => {
                  const previousHeight = contentHeightRef.current;
                  contentHeightRef.current = height;

                  if (prependingOlderRef.current) {
                    // Older messages landed above the reader: shift down by
                    // exactly the height they added so the message they were
                    // reading stays where it was.
                    prependingOlderRef.current = false;
                    const added = height - previousHeight;
                    if (added > 0) {
                      messageScrollRef.current?.scrollTo({
                        y: scrollOffsetRef.current + added,
                        animated: false,
                      });
                    }
                    return;
                  }

                  // Fires whenever the message content grows (new message,
                  // initial load, keyboard-driven relayout, etc). Jump
                  // instantly the first time a thread opens, then animate.
                  scrollMessagesToEnd(hasScrolledToBottomRef.current);
                  hasScrolledToBottomRef.current = true;
                }}
              >
                {hasOlderMessages ? (
                  <Pressable
                    onPress={loadOlderMessages}
                    disabled={loadingOlder}
                    style={({ pressed }) => [
                      styles.loadOlderBtn,
                      pressed && { opacity: 0.85 },
                    ]}
                  >
                    {loadingOlder ? (
                      <ActivityIndicator size="small" color={T.green700} />
                    ) : (
                      <>
                        <Ionicons
                          name="chevron-up"
                          size={14}
                          color={T.green700}
                        />
                        <Text style={styles.loadOlderText}>
                          Load older messages
                        </Text>
                      </>
                    )}
                  </Pressable>
                ) : null}

                {loadingMessages && messages.length === 0 ? (
                  <Text style={styles.mutedText}>Loading messages…</Text>
                ) : messages.length === 0 ? (
                  <Text style={styles.mutedText}>
                    No messages yet. Start your conversation with the
                    receptionist below.
                  </Text>
                ) : (
                  messages.map((message) => (
                    <View
                      key={message.message_id}
                      style={[
                        styles.bubbleRow,
                        message.sender === "user"
                          ? styles.bubbleRowUser
                          : styles.bubbleRowBot,
                      ]}
                    >
                      <View
                        style={[
                          styles.bubble,
                          message.sender === "user"
                            ? styles.bubbleUser
                            : styles.bubbleBot,
                        ]}
                      >
                        <Text
                          style={[
                            styles.bubbleText,
                            message.sender === "user"
                              ? styles.bubbleTextUser
                              : styles.bubbleTextBot,
                          ]}
                        >
                          {message.sender === "bot"
                            ? translateAutoText(message.message_text, language)
                            : message.message_text}
                        </Text>
                        <Text
                          style={[
                            styles.bubbleTime,
                            message.sender === "user"
                              ? styles.bubbleTimeUser
                              : styles.bubbleTimeBot,
                          ]}
                        >
                          {formatTimeLabel(message.created_at)}
                        </Text>
                      </View>
                    </View>
                  ))
                )}
              </ScrollView>

              <View
                style={[
                  styles.composeRow,
                  // Lift the composer clear of the bottom edge / gesture bar.
                  { paddingBottom: 18 + insets.bottom },
                ]}
              >
                <TextInput
                  value={draft}
                  onChangeText={setDraft}
                  placeholder="Type your message"
                  placeholderTextColor={T.slate400}
                  multiline
                  style={styles.composeInput}
                />
                <Pressable
                  onPress={handleSend}
                  disabled={!draft.trim() || sending}
                  style={({ pressed }) => [
                    styles.sendBtn,
                    (!draft.trim() || sending) && { opacity: 0.6 },
                    pressed && { opacity: 0.85 },
                  ]}
                >
                  <Ionicons name="send" size={16} color={T.white} />
                </Pressable>
              </View>
            </Animated.View>
          ) : (
            <Text style={styles.mutedText}>
              {loadingConversations
                ? "Opening your receptionist conversation…"
                : "Unable to open the receptionist conversation right now."}
            </Text>
          )}
        </SectionCard>
      </View>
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
    alignItems: "flex-start",
    justifyContent: "space-between",
    position: "relative",
    zIndex: 1,
    gap: 12,
  },
  headerEyebrow: {
    fontSize: 9,
    fontWeight: "700",
    letterSpacing: 1.2,
    color: "rgba(255,255,255,0.65)",
    marginBottom: 2,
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
    backgroundColor: T.green600,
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
    lineHeight: 34,
  },
  headerGreeting: {
    fontSize: 12,
    color: "rgba(255,255,255,0.75)",
    marginTop: 2,
    fontWeight: "400",
    maxWidth: 255,
  },
  headerBtn: {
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
  // Fixed panel that fills all remaining sheet height below the header.
  // This — not an outer page ScrollView — is what keeps the chat card
  // pinned and lets only the message list scroll, Messenger-style.
  contentSurface: {
    flex: 1,
    paddingBottom: 14,
  },
  // The chat panel itself — the same floating card as the other screens.
  chatPanel: {
    flex: 1,
    marginBottom: 0,
    borderRadius: 18,
    borderWidth: 1,
    borderColor: T.slate200,
  },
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
    marginHorizontal: 14,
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
    marginBottom: 12,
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
    backgroundColor: "rgba(6,182,212,0.1)",
    borderRadius: 6,
    paddingHorizontal: 8,
    paddingVertical: 2,
  },
  sectionBadgeText: {
    fontSize: 9,
    fontWeight: "800",
    color: T.green700,
    letterSpacing: 0.5,
    textTransform: "uppercase",
  },
  sectionTitle: {
    fontSize: 14,
    fontWeight: "700",
    color: T.slate800,
  },
  sectionBody: {
    flex: 1,
    paddingBottom: 0,
  },
  chatHeader: {
    paddingHorizontal: 16,
    paddingTop: 14,
    paddingBottom: 10,
    borderBottomWidth: 1,
    borderBottomColor: T.slate100,
  },
  chatTitle: {
    fontSize: 13,
    fontWeight: "700",
    color: T.slate800,
  },
  chatMeta: {
    marginTop: 2,
    fontSize: 10,
    color: T.slate500,
  },
  // Wraps the message list + composer so only this part takes the animated
  // keyboard padding, not the header.
  chatBody: {
    flex: 1,
  },
  messageScroll: {
    flex: 1,
    backgroundColor: T.white,
  },
  messageContent: {
    padding: 14,
    gap: 10,
    // Pushes short threads to the bottom of the list instead of the top,
    // so a handful of messages still sit against the composer like Messenger.
    flexGrow: 1,
    justifyContent: "flex-end",
  },
  // Sits above the oldest message on screen and pulls in the previous ten.
  loadOlderBtn: {
    alignSelf: "center",
    flexDirection: "row",
    alignItems: "center",
    gap: 5,
    borderRadius: 999,
    borderWidth: 1,
    borderColor: T.slate200,
    backgroundColor: T.white,
    paddingHorizontal: 14,
    paddingVertical: 7,
  },
  loadOlderText: {
    fontSize: 11,
    fontWeight: "700",
    color: T.green700,
  },
  bubbleRow: {
    flexDirection: "row",
  },
  bubbleRowBot: {
    justifyContent: "flex-start",
  },
  bubbleRowUser: {
    justifyContent: "flex-end",
  },
  bubble: {
    maxWidth: "86%",
    borderRadius: 16,
    borderWidth: 1,
    paddingHorizontal: 12,
    paddingVertical: 10,
  },
  bubbleBot: {
    backgroundColor: T.slate50,
    borderColor: T.slate200,
  },
  bubbleUser: {
    backgroundColor: T.green700,
    borderColor: T.green700,
  },
  bubbleText: {
    fontSize: 13,
    lineHeight: 18,
  },
  bubbleTextBot: {
    color: T.slate900,
  },
  bubbleTextUser: {
    color: T.white,
  },
  bubbleTime: {
    marginTop: 6,
    fontSize: 10,
  },
  bubbleTimeBot: {
    color: T.slate400,
  },
  bubbleTimeUser: {
    color: "rgba(255,255,255,0.75)",
  },
  composeRow: {
    flexDirection: "row",
    alignItems: "flex-end",
    gap: 10,
    paddingHorizontal: 14,
    paddingTop: 12,
    // paddingBottom is set at the call site so the bottom inset can be added.
    borderTopWidth: 1,
    borderTopColor: T.slate100,
    backgroundColor: T.white,
  },
  composeInput: {
    flex: 1,
    minHeight: 44,
    maxHeight: 120,
    borderRadius: 12,
    borderWidth: 1,
    borderColor: T.slate200,
    paddingHorizontal: 12,
    paddingVertical: 10,
    fontSize: 13,
    color: T.slate900,
    backgroundColor: T.white,
  },
  sendBtn: {
    width: 44,
    height: 44,
    borderRadius: 12,
    backgroundColor: T.green700,
    alignItems: "center",
    justifyContent: "center",
  },
  mutedText: {
    paddingHorizontal: 16,
    paddingVertical: 16,
    fontSize: 12,
    color: T.slate500,
  },
});
