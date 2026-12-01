import { Stack } from "expo-router";
import {
  DarkTheme,
  DefaultTheme,
  ThemeProvider,
} from "expo-router/react-navigation";
import { StatusBar } from "expo-status-bar";
import { useEffect, useState } from "react";
import { Image, StyleSheet, View } from "react-native";
import "react-native-reanimated";
import { SafeAreaProvider } from "react-native-safe-area-context";

import ChatbotOverlay from "@/components/ChatbotOverlay";
import OfflineBanner from "@/components/OfflineBanner";
import SessionExpiredModal from "@/components/SessionExpiredModal";
import { useColorScheme } from "@/hooks/use-color-scheme";
import { hydrateAuthSession } from "@/lib/auth-storage";
import {
  LanguageProvider,
  languageFromAccount,
  persistLanguage,
  readStoredLanguageChoice,
  resolveInitialLanguage,
  type Language,
} from "@/lib/i18n";
import { setupPushNotifications } from "@/lib/push-notifications";
import { hydrateVoiceAlerts } from "@/lib/queue-speech";
import { installSessionGuard } from "@/lib/session-guard";

export const unstable_settings = {
  anchor: "screenviews/(tabs)",
};

// Installed here rather than in an effect: child screens fetch from their own
// effects, and React runs those before the parent's, so a guard installed in
// RootLayout's effect would miss the very first 401.
installSessionGuard();

export default function RootLayout() {
  const colorScheme = useColorScheme();
  const [hydrated, setHydrated] = useState(false);
  const [language, setLanguage] = useState<Language | null>(null);

  useEffect(() => {
    let cancelled = false;

    // Language is read here as well as the session so the first painted frame
    // is already in the right tongue - otherwise the auth landing would flash
    // Bisaya before switching to a saved English choice. The voice-alert
    // choice rides along so the first queue announcement already respects it.
    // Priority is the signed-in account's own preference, then this device's
    // last choice, then the phone's system language.
    Promise.all([
      hydrateAuthSession().catch(() => undefined),
      readStoredLanguageChoice().catch(() => null),
      hydrateVoiceAlerts().catch(() => undefined),
    ])
      .then(([session, storedLanguage]) => {
        if (cancelled) return;

        const accountLanguage = languageFromAccount(session?.user);

        // The account wins over the device, exactly like a fresh login does -
        // and the device is updated so guest mode matches the last account.
        if (accountLanguage) void persistLanguage(accountLanguage);

        setLanguage(resolveInitialLanguage(session?.user, storedLanguage));
      })
      .finally(() => {
        if (!cancelled) setHydrated(true);
      });

    return () => {
      cancelled = true;
    };
  }, []);

  // Push is set up once the session (if any) has been restored, so a token can
  // be registered straight away for an already-signed-in account.
  useEffect(() => {
    if (!hydrated) return;
    return setupPushNotifications();
  }, [hydrated]);

  if (!hydrated || language === null) {
    return (
      <SafeAreaProvider>
        <ThemeProvider
          value={colorScheme === "dark" ? DarkTheme : DefaultTheme}
        >
          <View style={styles.bootScreen}>
            {/* The native splash hands off to this, so the logo stays on screen
                while the session and language hydrate instead of flashing
                blank. Same artwork and width as expo-splash-screen's config, so
                the crest does not resize when the two stages swap. */}
            <Image
              source={require("../assets/images/splash-logo.png")}
              style={styles.bootLogo}
              resizeMode="contain"
            />
          </View>
          {/* Light icons, so the clock and battery stay legible on the green. */}
          <StatusBar style="light" />
        </ThemeProvider>
      </SafeAreaProvider>
    );
  }

  return (
    // SafeAreaProvider is what makes useSafeAreaInsets() reliable across the
    // whole app. Without it, Android can report a bottom inset of 0 on devices
    // with a 3-button system nav bar, which is why the tab bar's icons used to
    // sit under the system buttons.
    <SafeAreaProvider>
      <ThemeProvider value={colorScheme === "dark" ? DarkTheme : DefaultTheme}>
        <LanguageProvider initialLanguage={language}>
          <Stack screenOptions={{ headerShown: false }}>
            <Stack.Screen
              name="screenviews/(tabs)"
              options={{ headerShown: false }}
            />
          </Stack>
          <ChatbotOverlay />
          {/* Mounted here, above the navigation stack, so the bar covers every
              screen instead of each one needing its own offline handling. */}
          <OfflineBanner />
          <SessionExpiredModal />
          <StatusBar style="auto" />
        </LanguageProvider>
      </ThemeProvider>
    </SafeAreaProvider>
  );
}

const styles = StyleSheet.create({
  bootScreen: {
    flex: 1,
    alignItems: "center",
    justifyContent: "center",
    backgroundColor: "#16A34A",
  },
  bootLogo: {
    width: 260,
    height: 260,
  },
});
