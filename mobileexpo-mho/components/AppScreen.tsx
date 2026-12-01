import { Ionicons } from "@expo/vector-icons";
import React from "react";
import type { ReactElement, ReactNode } from "react";
import type {
  ImageSourcePropType,
  RefreshControlProps,
  StyleProp,
  ViewStyle,
} from "react-native";
import {
  Image,
  Platform,
  Pressable,
  ScrollView,
  StatusBar as RNStatusBar,
  StyleSheet,
  Text,
  View,
} from "react-native";
import { useSafeAreaInsets } from "react-native-safe-area-context";

// ─── AppScreen ────────────────────────────────────────────────────────────────
// One shell for every screen. It owns:
//   • Safe-area handling (top, left, right — never bottom, the tab bar owns it)
//   • StatusBar styling
//   • The header: green surface, logo circle, title / subtitle,
//     back button and right-side actions
//   • The scroll container and its bottom padding
//
// Usage (everything from before still works):
//   <AppScreen title="Records">…</AppScreen>
//   <AppScreen title="Booking" subtitle="Pick a doctor" onBack={router.back}>…</AppScreen>
//   <AppScreen header={<CustomThing />}>…</AppScreen>   // custom header
//   <AppScreen scroll={false}>…</AppScreen>             // own scroll
//   <AppScreen green={false}>…</AppScreen>              // white header
//
// NEW — logo:
//   1. Put your logo at assets/logo.png (square, transparent or white bg).
//   2. Uncomment the require() line on LOGO_SOURCE below.
//   Until then a placeholder icon is shown inside the circle.
//   Per screen you can override:  <AppScreen logo={require("…")} />
//   or hide it:                   <AppScreen showLogo={false} />
// ─────────────────────────────────────────────────────────────────────────────

export const BRAND_GREEN = "#15803D";
export const BRAND_GREEN_DARK = "#0F5F2E";
export const BRAND_GREEN_LIGHT = "#22C55E";

export const ABSOLUTE_FILL = {
  position: "absolute" as const,
  top: 0,
  left: 0,
  right: 0,
  bottom: 0,
};

/**
 * ⬇️ YOUR LOGO GOES HERE.
 * Uncomment and fix the path to your circle image. Leave as `undefined`
 * to show the placeholder icon.
 */
// export const LOGO_SOURCE: ImageSourcePropType | undefined = undefined;
export const LOGO_SOURCE: ImageSourcePropType = require("../assets/images/docfiles/MHOLogoV2.png");

/** How far the white content sheet slides up under the header. */
const HEADER_OVERLAP = 26;
/** Corner radius of that sheet. */
const SHEET_RADIUS = 30;
/** Outer diameter of the logo circle (ring included). */
const LOGO_SIZE = 50;

type IconName = React.ComponentProps<typeof Ionicons>["name"];

type AppScreenProps = {
  children: ReactNode;

  /** Shown as the header title. Ignored when `header` is set. */
  title?: string;

  /** A smaller line under the title. Ignored when `header` is set. */
  subtitle?: string;

  /**
   * Shows a round back button before the title and calls this when tapped.
   * Ignored when `header` is set.
   */
  onBack?: () => void;

  /** Screen-reader label for the back button. */
  backLabel?: string;

  /**
   * Replaces the default title bar entirely. The green background stays;
   * you draw the contents.
   */
  header?: ReactNode;

  /** Right side of the default title bar. Ignored when `header` is set. */
  headerRight?: ReactNode;

  /**
   * Logo image for this screen. Falls back to LOGO_SOURCE, then to a
   * placeholder icon.
   */
  logo?: ImageSourcePropType;

  /**
   * Show the logo circle in the default title bar. Defaults to true, except
   * on screens with a back button (the back button takes that spot).
   */
  showLogo?: boolean;

  /** Set false on screens that already scroll (e.g. a FlatList). */
  scroll?: boolean;

  /** Extra bottom padding for scroll content. Defaults to 16. */
  bottomPadding?: number;

  /** Set false for a white header instead of the brand green. */
  green?: boolean;

  /** Forwarded to the ScrollView for pull-to-refresh. */
  refreshControl?: ReactElement<RefreshControlProps>;

  style?: StyleProp<ViewStyle>;
  contentStyle?: StyleProp<ViewStyle>;
};

// ─── Logo circle ─────────────────────────────────────────────────────────────
// A white ring with a soft shadow; inside it your image (cropped to a circle)
// or a placeholder icon when no image is supplied.
type HeaderLogoProps = {
  source?: ImageSourcePropType;
  size?: number;
  onLight?: boolean;
};

export function HeaderLogo({
  source,
  size = LOGO_SIZE,
  onLight = false,
}: HeaderLogoProps) {
  const resolved = source ?? LOGO_SOURCE;
  const ring = 3;
  const inner = size - ring * 2;

  return (
    <View
      style={[
        styles.logoRing,
        {
          width: size,
          height: size,
          borderRadius: size / 2,
          padding: ring,
        },
        onLight && styles.logoRingOnLight,
      ]}
    >
      {resolved ? (
        <Image
          source={resolved}
          style={{ width: inner, height: inner, borderRadius: inner / 2 }}
          resizeMode="cover"
          accessibilityIgnoresInvertColors
        />
      ) : (
        // Placeholder — replaced automatically once LOGO_SOURCE is set.
        <View
          style={[
            styles.logoPlaceholder,
            { width: inner, height: inner, borderRadius: inner / 2 },
          ]}
        >
          <Ionicons name="medical" size={inner * 0.5} color={BRAND_GREEN} />
        </View>
      )}
    </View>
  );
}

// ─── Header icon button ──────────────────────────────────────────────────────
type HeaderIconButtonProps = {
  icon: IconName;
  onPress?: () => void;
  /** Unread count. Hidden at 0 or undefined, shown as 99+ above 99. */
  badge?: number;
  accessibilityLabel?: string;
  /** Match a white (green={false}) header. */
  onLight?: boolean;
};

export function HeaderIconButton({
  icon,
  onPress,
  badge,
  accessibilityLabel,
  onLight = false,
}: HeaderIconButtonProps) {
  const showBadge = typeof badge === "number" && badge > 0;

  return (
    <Pressable
      onPress={onPress}
      accessibilityRole="button"
      accessibilityLabel={accessibilityLabel}
      hitSlop={6}
      style={({ pressed }) => [
        styles.iconBtn,
        onLight ? styles.iconBtnLight : styles.iconBtnGlass,
        pressed && styles.iconBtnPressed,
      ]}
    >
      <Ionicons name={icon} size={20} color={onLight ? "#334155" : "#ffffff"} />
      {showBadge ? (
        <View style={[styles.badge, onLight && styles.badgeOnLight]}>
          <Text style={styles.badgeText}>{badge > 99 ? "99+" : badge}</Text>
        </View>
      ) : null}
    </Pressable>
  );
}

export default function AppScreen({
  children,
  title,
  subtitle,
  onBack,
  backLabel = "Back",
  header,
  headerRight,
  logo,
  showLogo,
  scroll = true,
  bottomPadding = 16,
  green = true,
  refreshControl,
  style,
  contentStyle,
}: AppScreenProps) {
  const headerIsCustom = header != null;
  const logoVisible = showLogo ?? !onBack;

  // Insets are applied by hand so the header itself grows by the status bar /
  // camera cutout height. Bottom stays untouched - the tab bar owns that.
  const insets = useSafeAreaInsets();

  // Edge-to-edge Android can report a 0 top inset; floor it so the title
  // always clears the clock / camera cutout.
  const topInset = Math.max(
    insets.top,
    Platform.OS === "android" ? (RNStatusBar.currentHeight ?? 0) : 0,
    24,
  );

  const headerBackground = green ? BRAND_GREEN : "#ffffff";
  const headerTextColor = green ? "#ffffff" : "#0f172a";
  const subtitleColor = green ? "rgba(255,255,255,0.8)" : "#64748b";

  return (
    <View
      style={[
        styles.safe,
        {
          backgroundColor: headerBackground,
          paddingLeft: insets.left,
          paddingRight: insets.right,
        },
        style,
      ]}
    >
      <RNStatusBar barStyle={green ? "light-content" : "dark-content"} />

      {/* ── Header ─────────────────────────────────────────────────────── */}
      <View
        style={[
          styles.header,
          { backgroundColor: headerBackground },
          headerIsCustom ? styles.headerCustom : styles.headerDefault,
          // Last, so it wins over the static paddingTop in the styles below.
          { paddingTop: topInset + (headerIsCustom ? 22 : 16) },
        ]}
      >
        {headerIsCustom ? (
          header
        ) : (
          <View style={styles.titleRow}>
            {onBack ? (
              <Pressable
                onPress={onBack}
                accessibilityRole="button"
                accessibilityLabel={backLabel}
                hitSlop={8}
                style={({ pressed }) => [
                  styles.iconBtn,
                  green ? styles.iconBtnGlass : styles.iconBtnLight,
                  pressed && styles.iconBtnPressed,
                ]}
              >
                <Ionicons
                  name="chevron-back"
                  size={22}
                  color={green ? "#ffffff" : "#334155"}
                />
              </Pressable>
            ) : null}

            {logoVisible ? <HeaderLogo source={logo} onLight={!green} /> : null}

            <View style={styles.titleCol}>
              <Text
                style={[styles.headerTitle, { color: headerTextColor }]}
                numberOfLines={1}
              >
                {title ?? ""}
              </Text>
              {subtitle ? (
                <Text
                  style={[styles.headerSubtitle, { color: subtitleColor }]}
                  numberOfLines={1}
                >
                  {subtitle}
                </Text>
              ) : null}
            </View>

            {headerRight ? (
              <View style={styles.headerRight}>{headerRight}</View>
            ) : null}
          </View>
        )}
      </View>

      {/* ── Body: a rounded sheet that slides up under the header ───────── */}
      <View style={styles.body}>
        {scroll ? (
          <ScrollView
            contentContainerStyle={[
              styles.scrollContent,
              { paddingBottom: bottomPadding },
              contentStyle,
            ]}
            showsVerticalScrollIndicator={false}
            keyboardShouldPersistTaps="handled"
            refreshControl={refreshControl}
          >
            {children}
          </ScrollView>
        ) : (
          <View style={[styles.fixedContent, contentStyle]}>{children}</View>
        )}
      </View>
    </View>
  );
}

// ─── Styles ───────────────────────────────────────────────────────────────────
const styles = StyleSheet.create({
  safe: {
    flex: 1,
  },

  // ── Header ──
  header: {
    paddingHorizontal: 20,
    // Clips decorative header art (e.g. the dashboard's zoomed logo watermark)
    // to the green surface instead of letting it spill onto the content sheet.
    overflow: "hidden",
  },
  headerDefault: {
    paddingTop: 12,
    paddingBottom: HEADER_OVERLAP + 20,
  },
  headerCustom: {
    paddingTop: 8,
    paddingBottom: HEADER_OVERLAP + 22,
  },

  // ── Default title bar ──
  titleRow: {
    flexDirection: "row",
    alignItems: "center",
    gap: 12,
    minHeight: LOGO_SIZE,
  },
  titleCol: {
    flex: 1,
    justifyContent: "center",
  },
  headerTitle: {
    fontSize: 23,
    fontWeight: "800",
    letterSpacing: 0.2,
    lineHeight: 29,
  },
  headerSubtitle: {
    fontSize: 12.5,
    fontWeight: "500",
    lineHeight: 17,
    marginTop: 2,
    letterSpacing: 0.2,
  },
  headerRight: {
    flexDirection: "row",
    alignItems: "center",
    gap: 8,
    flexShrink: 0,
  },

  // ── Logo circle ──
  logoRing: {
    backgroundColor: "#ffffff",
    alignItems: "center",
    justifyContent: "center",
    shadowColor: "#000000",
    shadowOpacity: 0.22,
    shadowRadius: 8,
    shadowOffset: { width: 0, height: 3 },
    elevation: 6,
  },
  logoRingOnLight: {
    borderWidth: 1,
    borderColor: "#e2e8f0",
    shadowOpacity: 0.1,
  },
  logoPlaceholder: {
    backgroundColor: "#dcfce7",
    alignItems: "center",
    justifyContent: "center",
  },

  // ── Round header buttons (back + HeaderIconButton) ──
  iconBtn: {
    width: 42,
    height: 42,
    borderRadius: 21,
    alignItems: "center",
    justifyContent: "center",
    borderWidth: 1,
  },
  iconBtnGlass: {
    backgroundColor: "rgba(255,255,255,0.18)",
    borderColor: "rgba(255,255,255,0.32)",
  },
  iconBtnLight: {
    backgroundColor: "#f1f5f9",
    borderColor: "#e2e8f0",
  },
  iconBtnPressed: {
    opacity: 0.8,
    transform: [{ scale: 0.96 }],
  },
  badge: {
    position: "absolute",
    top: -3,
    right: -3,
    minWidth: 18,
    height: 18,
    paddingHorizontal: 4,
    borderRadius: 9,
    backgroundColor: "#ef4444",
    borderWidth: 2,
    borderColor: BRAND_GREEN, // cuts the badge out of the green around it
    alignItems: "center",
    justifyContent: "center",
  },
  badgeOnLight: {
    borderColor: "#ffffff",
  },
  badgeText: {
    fontSize: 9,
    fontWeight: "800",
    color: "#ffffff",
  },

  // ── Body sheet ──
  body: {
    flex: 1,
    backgroundColor: "#f1f5f9", // slate100 — the surface behind content
    borderTopLeftRadius: SHEET_RADIUS,
    borderTopRightRadius: SHEET_RADIUS,
    marginTop: -HEADER_OVERLAP, // slides up under the header's bottom edge
    overflow: "hidden",
  },

  scrollContent: {
    paddingHorizontal: 16,
    paddingTop: 20,
  },
  fixedContent: {
    flex: 1,
    paddingHorizontal: 16,
    paddingTop: 20,
  },
});
