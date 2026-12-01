import { Ionicons } from "@expo/vector-icons";
import { useState } from "react";
import { Pressable, StyleSheet, Text, View } from "react-native";
import { CalendarModal } from "@/components/calendar-modal";

/**
 * The date filter shared by the history screens: one row of
 * `Today | from – to | Clear`, wrapping to a second line only when it has to.
 * An empty range means "all dates", which is the default.
 */
const T = {
  green700: "#15803D",
  slate50: "#f8fafc",
  slate100: "#f1f5f9",
  slate200: "#e2e8f0",
  slate400: "#94a3b8",
  slate500: "#64748b",
  slate800: "#1e293b",
  white: "#ffffff",
  red700: "#b91c1c",
};

export type DateRange = {
  /** Inclusive lower bound as `YYYY-MM-DD`; "" means unbounded. */
  fromKey: string;
  /** Inclusive upper bound as `YYYY-MM-DD`; "" means unbounded. */
  toKey: string;
};

export const EMPTY_DATE_RANGE: DateRange = { fromKey: "", toKey: "" };

/** `YYYY-MM-DD` for a Date, in local time. */
export function toDateKeyValue(value: Date): string {
  const year = value.getFullYear();
  const month = String(value.getMonth() + 1).padStart(2, "0");
  const day = String(value.getDate()).padStart(2, "0");
  return `${year}-${month}-${day}`;
}

export function todayDateKey(): string {
  return toDateKeyValue(new Date());
}

export function isDateRangeActive(range: DateRange): boolean {
  return range.fromKey.length > 0 || range.toKey.length > 0;
}

/** True when a row's `YYYY-MM-DD` key falls inside the range (an empty range matches everything). */
export function inDateRange(dateKey: string, range: DateRange): boolean {
  if (!isDateRangeActive(range)) return true;
  if (!dateKey) return false;
  if (range.fromKey && dateKey < range.fromKey) return false;
  if (range.toKey && dateKey > range.toKey) return false;
  return true;
}

function formatDateKeyLabel(value: string): string {
  const date = new Date(`${value}T00:00:00`);
  return Number.isNaN(date.getTime()) ? value : date.toLocaleDateString();
}

export function DateRangeFilter({
  range,
  onChange,
}: {
  range: DateRange;
  onChange: (range: DateRange) => void;
}) {
  // Which bound the calendar is currently editing, or null when it is closed.
  const [editing, setEditing] = useState<"from" | "to" | null>(null);
  const todayKey = todayDateKey();
  const isToday = range.fromKey === todayKey && range.toKey === todayKey;
  const active = isDateRangeActive(range);

  function handleSelect(date: Date) {
    const key = toDateKeyValue(date);
    if (editing === "from") {
      // A start after the current end would invert the range, so the end
      // follows the start rather than leaving the filter empty.
      const nextTo = range.toKey && range.toKey < key ? key : range.toKey;
      onChange({ fromKey: key, toKey: nextTo });
    } else {
      const nextFrom =
        range.fromKey && range.fromKey > key ? key : range.fromKey;
      onChange({ fromKey: nextFrom, toKey: key });
    }
  }

  return (
    <View style={styles.card}>
      <View style={styles.row}>
        <Pressable
          onPress={() => onChange({ fromKey: todayKey, toKey: todayKey })}
          style={({ pressed }) => [
            styles.todayButton,
            isToday && styles.todayButtonActive,
            pressed && { opacity: 0.85 },
          ]}
        >
          <Ionicons
            name="calendar-outline"
            size={13}
            color={isToday ? T.white : T.green700}
          />
          <Text style={[styles.todayText, isToday && styles.todayTextActive]}>
            Today
          </Text>
        </Pressable>

        <View style={styles.rangeGroup}>
          <Pressable
            onPress={() => setEditing("from")}
            style={({ pressed }) => [
              styles.field,
              pressed && { opacity: 0.85 },
            ]}
          >
            <Text style={styles.fieldLabel}>From</Text>
            <Text
              style={[
                styles.fieldValue,
                !range.fromKey && styles.fieldValueEmpty,
              ]}
              numberOfLines={1}
            >
              {range.fromKey ? formatDateKeyLabel(range.fromKey) : "Any"}
            </Text>
          </Pressable>

          <Text style={styles.dash}>–</Text>

          <Pressable
            onPress={() => setEditing("to")}
            style={({ pressed }) => [
              styles.field,
              pressed && { opacity: 0.85 },
            ]}
          >
            <Text style={styles.fieldLabel}>To</Text>
            <Text
              style={[
                styles.fieldValue,
                !range.toKey && styles.fieldValueEmpty,
              ]}
              numberOfLines={1}
            >
              {range.toKey ? formatDateKeyLabel(range.toKey) : "Any"}
            </Text>
          </Pressable>
        </View>

        <Pressable
          onPress={() => onChange(EMPTY_DATE_RANGE)}
          disabled={!active}
          style={({ pressed }) => [
            styles.clearButton,
            !active && styles.clearButtonDisabled,
            pressed && active && { opacity: 0.85 },
          ]}
        >
          <Ionicons
            name="close-circle-outline"
            size={14}
            color={active ? T.red700 : T.slate400}
          />
          <Text style={[styles.clearText, !active && styles.clearTextDisabled]}>
            Clear
          </Text>
        </Pressable>
      </View>

      <CalendarModal
        visible={editing !== null}
        allowFuture
        value={
          editing === "from" && range.fromKey
            ? new Date(`${range.fromKey}T00:00:00`)
            : editing === "to" && range.toKey
              ? new Date(`${range.toKey}T00:00:00`)
              : null
        }
        onSelect={handleSelect}
        onClose={() => setEditing(null)}
      />
    </View>
  );
}

// Every control in the row is pinned to this so Today, the two date fields and
// Clear line up as one strip instead of each sizing to its own content.
const ROW_HEIGHT = 38;

const styles = StyleSheet.create({
  card: {
    backgroundColor: T.white,
    borderRadius: 18,
    borderWidth: 1,
    borderColor: T.slate200,
    padding: 14,
    marginBottom: 14,
  },
  // One line by preference, a second only when the three parts cannot fit.
  row: {
    flexDirection: "row",
    flexWrap: "wrap",
    alignItems: "center",
    gap: 6,
  },
  todayButton: {
    flexDirection: "row",
    alignItems: "center",
    justifyContent: "center",
    gap: 4,
    height: ROW_HEIGHT,
    borderRadius: 999,
    borderWidth: 1,
    borderColor: T.slate200,
    backgroundColor: T.white,
    paddingHorizontal: 10,
  },
  todayButtonActive: {
    backgroundColor: T.green700,
    borderColor: T.green700,
  },
  todayText: {
    fontSize: 10,
    fontWeight: "700",
    color: T.green700,
  },
  todayTextActive: {
    color: T.white,
  },
  rangeGroup: {
    flex: 1,
    minWidth: 168,
    flexDirection: "row",
    alignItems: "center",
    gap: 5,
  },
  field: {
    flex: 1,
    height: ROW_HEIGHT,
    justifyContent: "center",
    borderRadius: 12,
    borderWidth: 1,
    borderColor: T.slate200,
    backgroundColor: T.slate50,
    paddingHorizontal: 8,
  },
  fieldLabel: {
    fontSize: 8,
    fontWeight: "800",
    color: T.slate400,
    textTransform: "uppercase",
    letterSpacing: 0.3,
  },
  fieldValue: {
    fontSize: 11,
    fontWeight: "700",
    color: T.slate800,
    marginTop: 1,
  },
  fieldValueEmpty: {
    color: T.slate400,
  },
  dash: {
    fontSize: 13,
    fontWeight: "700",
    color: T.slate400,
  },
  clearButton: {
    flexDirection: "row",
    alignItems: "center",
    justifyContent: "center",
    gap: 4,
    height: ROW_HEIGHT,
    borderRadius: 999,
    borderWidth: 1,
    borderColor: "rgba(185,28,28,0.28)",
    backgroundColor: "rgba(239,68,68,0.06)",
    paddingHorizontal: 10,
  },
  clearButtonDisabled: {
    borderColor: T.slate200,
    backgroundColor: T.slate50,
  },
  clearText: {
    fontSize: 10,
    fontWeight: "700",
    color: T.red700,
  },
  clearTextDisabled: {
    color: T.slate400,
  },
});
