import { useCallback, useEffect, useRef } from "react";

import { useI18n } from "./i18n";
import type { Language, TranslationKey } from "./i18n/translations";
import { stopQueueClips } from "./queue-clips";
import { bisayaOrdinal, speakQueueAnnouncement } from "./queue-speech";

/**
 * What the app says out loud when one of the patient's queues moves.
 *
 * Consultation and laboratory are two independent lines, so each one is read on
 * its own: a patient who is called on one line and skipped on the other hears
 * both, one after the other - not just whichever happens to be checked first.
 * Shared by the dashboard and the queue screen so a patient hears the call
 * whichever of the two they are looking at.
 */

/** The translator's signature, threaded into this module-scope helper. */
type Translate = (
  key: TranslationKey,
  params?: Record<string, string | number>,
) => string;

/** How close to the front a patient is before the app speaks up. */
export const ANNOUNCE_POSITIONS_UP_TO = 3;

/** One of the patient's lines, as far as an announcement is concerned. */
export type QueuedLine = {
  position: number | null;
  status: string;
  queueCode: string;
};

export type QueueAnnouncement = {
  /** Identifies the announcement itself, so the same place is never repeated. */
  key: string;
  /** Which line this belongs to - "last said" is tracked per line, not globally. */
  line: string;
  text: string;
  /** Recorded clips to chain; empty means the device voice reads `text`. */
  clips: string[];
  /** Lower speaks first: a call, then a setback, then a near-the-front note. */
  priority: number;
};

/** The status of one line, lower-cased the way the API sends it. */
function statusOf(queue: QueuedLine | null | undefined): string {
  return String(queue?.status ?? "")
    .trim()
    .toLowerCase();
}

/**
 * Every line that has something worth saying right now - one entry per line, so
 * both queues can speak in the same pass.
 *
 * A call, skip, hold, or unqueue always speaks; a plain position only speaks in
 * the last few places, because reading out "you are number 14" on every change
 * is just noise.
 */
export function queueAnnouncements(
  consultation: QueuedLine | null | undefined,
  laboratory: QueuedLine | null | undefined,
  t: Translate,
  language: Language,
): QueueAnnouncement[] {
  // Bisaya says the place as an ordinal ("ikaw naa sa ika-upat sa linya"),
  // English keeps the plain number.
  const positionLabel = (position: number) =>
    language === "bisaya" ? bisayaOrdinal(position) : String(position);

  // The recorded clips are named by place. 1-50 exist; anything beyond that
  // has no file, so the player falls back to the voice reading the text.
  const placeClip = (position: number) =>
    `place_${String(position).padStart(3, "0")}`;

  const lines: { id: string; label: string; queue: QueuedLine }[] = [];

  if (consultation) {
    lines.push({
      id: "consultation",
      label: t("dashboard.queue.consultation"),
      queue: consultation,
    });
  }

  if (laboratory) {
    lines.push({
      id: "laboratory",
      label: t("dashboard.queue.laboratory"),
      queue: laboratory,
    });
  }

  const announcements: QueueAnnouncement[] = [];

  for (const entry of lines) {
    const status = statusOf(entry.queue);
    const position = entry.queue.position;

    if (status === "serving") {
      announcements.push({
        key: `${entry.id}-serving`,
        line: entry.id,
        text: t("dashboard.voice.yourTurn", { line: entry.label }),
        clips: [entry.id, "turn"],
        priority: 0,
      });
      continue;
    }

    if (status === "un_queued") {
      announcements.push({
        key: `${entry.id}-un_queued`,
        line: entry.id,
        text: t("dashboard.voice.unqueued", { line: entry.label }),
        clips: [entry.id, "un_queued"],
        priority: 1,
      });
      continue;
    }

    // Being skipped or put on hold is not a "you are near the front" moment -
    // it can happen anywhere in the line - so these two always speak. A skip
    // keeps the place they fall back to; a hold does not, because the entry can
    // be called the moment the missing papers arrive, whatever number it had.
    if (status === "skipped" || status === "on_hold") {
      const hasPosition =
        status === "skipped" && typeof position === "number" && position > 0;
      const key =
        status === "on_hold"
          ? "dashboard.voice.onHoldNoPosition"
          : hasPosition
            ? "dashboard.voice.skipped"
            : "dashboard.voice.skippedNoPosition";

      announcements.push({
        // The spoken fact is part of the key: a skip that moves them further
        // back is a new fact worth saying again.
        key: `${entry.id}-${status}-${hasPosition ? position : ""}`,
        line: entry.id,
        text: hasPosition
          ? t(key, {
              line: entry.label,
              position: positionLabel(position),
            })
          : t(key, { line: entry.label }),
        clips: hasPosition
          ? [entry.id, status, "number_lead", placeClip(position), "line"]
          : [entry.id, status],
        priority: 1,
      });
      continue;
    }

    if (
      position == null ||
      position < 1 ||
      position > ANNOUNCE_POSITIONS_UP_TO
    ) {
      continue;
    }

    announcements.push({
      key: `${entry.id}-position-${position}`,
      line: entry.id,
      text: t("dashboard.voice.position", {
        line: entry.label,
        position: positionLabel(position),
      }),
      clips: [entry.id, "number_lead", placeClip(position), "line"],
      priority: 2,
    });
  }

  // Sorted, so a call is heard before a skip on the other line even when the
  // consult line happens to be checked first.
  return announcements.sort((a, b) => a.priority - b.priority);
}

/** How long one line gets before the queue gives up on it and moves on. */
const ANNOUNCEMENT_BUDGET_MS = 30000;

/** How many lines may wait behind the one being spoken. */
const MAX_PENDING_ANNOUNCEMENTS = 3;

/**
 * Says one line, but never lets it hold the queue forever.
 *
 * The clips have their own per-clip caps; this is the outer one, for the case
 * where the native player stops answering entirely. Without it one stuck line
 * silenced every announcement after it.
 */
async function speakWithWatchdog(
  announcement: QueueAnnouncement,
): Promise<void> {
  let expired = false;
  let timer: ReturnType<typeof setTimeout> | null = null;

  const watchdog = new Promise<void>((resolve) => {
    timer = setTimeout(() => {
      expired = true;
      resolve();
    }, ANNOUNCEMENT_BUDGET_MS);
  });

  try {
    await Promise.race([
      speakQueueAnnouncement(
        announcement.clips,
        announcement.text,
        announcement.key,
      ),
      watchdog,
    ]);
  } finally {
    if (timer) clearTimeout(timer);
  }

  if (expired) {
    console.warn("[announce] watchdog: giving up on", announcement.key);
    stopQueueClips();
  }
}

/**
 * Keeps the waiting line short. A call, a skip or a hold always keeps its
 * place; only the "you are near the front" notes are expendable, and a stale
 * place is worse than silence.
 */
function trimPending(list: QueueAnnouncement[]): QueueAnnouncement[] {
  if (list.length <= MAX_PENDING_ANNOUNCEMENTS) return list;

  const important = list.filter((item) => item.priority <= 1);
  const notes = list.filter((item) => item.priority === 2);
  const room = Math.max(0, MAX_PENDING_ANNOUNCEMENTS - important.length);
  const kept = new Set([...important, ...notes.slice(-room)]);

  return list.filter((item) => kept.has(item));
}

/**
 * Speaks the patient's queue changes for one screen.
 *
 * Each line is tracked separately and the announcements are played strictly one
 * after another, so being put on hold at the consultation desk and skipped at
 * the laboratory both get said - the second used to be swallowed because the
 * first line was still the "current" setback.
 */
export function useSpokenQueueAnnouncements(
  consultation: QueuedLine | null | undefined,
  laboratory: QueuedLine | null | undefined,
  enabled: boolean,
): void {
  const { t, language } = useI18n();

  // The last thing said on each line - not every key ever said. A status that
  // actually changes again (serving -> skipped -> serving) is a new fact and
  // has to be spoken again; remembering the whole history used to silence the
  // rest of the session once every status had been used once.
  const announcedRef = useRef<Map<string, string>>(new Map());
  // Duplicates already reported in the log, so a periodic refresh does not
  // repeat the same "already said" line on every poll.
  const reportedRef = useRef<Set<string>>(new Set());
  // Announcements waiting for their turn - the queue is drained in order so two
  // lines never talk over each other.
  const pendingRef = useRef<QueueAnnouncement[]>([]);
  const speakingRef = useRef(false);

  const drain = useCallback(async () => {
    if (speakingRef.current) return;

    speakingRef.current = true;
    try {
      while (pendingRef.current.length > 0) {
        const next = pendingRef.current.shift();
        if (!next) break;
        await speakWithWatchdog(next);
      }
    } finally {
      speakingRef.current = false;
    }
  }, []);

  useEffect(() => {
    if (!enabled) return;

    // A line that ended (or was cancelled) forgets what it last said, so the
    // next visit on that line announces from scratch.
    if (!consultation) announcedRef.current.delete("consultation");
    if (!laboratory) announcedRef.current.delete("laboratory");

    const announcements = queueAnnouncements(
      consultation,
      laboratory,
      t,
      language,
    );

    if (announcements.length === 0) {
      // Nothing to say - a fresh visit (or a dropped queue) starts the next
      // round of announcements from scratch.
      announcedRef.current.clear();
      reportedRef.current.clear();
      return;
    }

    const fresh = announcements.filter(
      (announcement) =>
        announcedRef.current.get(announcement.line) !== announcement.key,
    );

    if (fresh.length === 0) {
      // The queue state is unchanged since the last thing we said. Logged once
      // per key so a silent screen can be told apart from a playback failure.
      announcements.forEach((announcement) => {
        if (reportedRef.current.has(announcement.key)) return;
        reportedRef.current.add(announcement.key);
        console.log("[announce] already said", announcement.key);
      });
      return;
    }

    fresh.forEach((announcement) => {
      announcedRef.current.set(announcement.line, announcement.key);
      // Visible in the Metro log while testing: says which line and status was
      // queued, which is the first thing to check if a line stays silent. The
      // [clip] lines then show how far playback actually got.
      console.log("[announce] queued", announcement.key);
    });
    pendingRef.current = trimPending([...pendingRef.current, ...fresh]);
    void drain();
  }, [enabled, consultation, laboratory, t, language, drain]);
}
