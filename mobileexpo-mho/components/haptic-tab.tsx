import { PlatformPressable } from '@react-navigation/elements';
import * as Haptics from 'expo-haptics';
import { BottomTabBarButtonProps } from 'expo-router/js-tabs';

export function HapticTab(props: BottomTabBarButtonProps) {
  return (
    <PlatformPressable
      {...(props as any)}
      onPressIn={(ev) => {
        if (process.env.EXPO_OS === 'ios') {
          Haptics.impactAsync(Haptics.ImpactFeedbackStyle.Light);
        }
        props.onPressIn?.(ev);
      }}
    />
  );
}