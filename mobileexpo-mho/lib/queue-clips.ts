import {
  createAudioPlayer,
  setAudioModeAsync,
  type AudioPlayer,
  type AudioStatus,
} from "expo-audio";

import type { Language } from "./i18n/translations";

/**
 * The recorded queue announcements.
 *
 * Each language ships one clip per phrase plus one per place, 1-50. A sentence
 * is played by chaining those clips; anything that has no clip (a place past
 * 50, or a phrase that was never recorded) makes the caller fall back to the
 * device voice, so a missing file never leaves the patient with half a
 * sentence. Metro cannot resolve dynamic require()s, so every clip the app
 * ships is listed here by hand.
 */

const CEB_CLIPS: Record<string, number> = {
  consultation: require("../assets/audio/queue/ceb/ceb_consultation.mp3"),
  laboratory: require("../assets/audio/queue/ceb/ceb_laboratory.mp3"),
  number_lead: require("../assets/audio/queue/ceb/ceb_number_lead.mp3"),
  line: require("../assets/audio/queue/ceb/ceb_line.mp3"),
  turn: require("../assets/audio/queue/ceb/ceb_turn.mp3"),
  skipped: require("../assets/audio/queue/ceb/ceb_skipped.mp3"),
  on_hold: require("../assets/audio/queue/ceb/ceb_on_hold.mp3"),
  un_queued: require("../assets/audio/queue/ceb/ceb_unqueued.mp3"),
  sample: require("../assets/audio/queue/ceb/ceb_sample.mp3"),
  place_001: require("../assets/audio/queue/ceb/ceb_place_001.mp3"),
  place_002: require("../assets/audio/queue/ceb/ceb_place_002.mp3"),
  place_003: require("../assets/audio/queue/ceb/ceb_place_003.mp3"),
  place_004: require("../assets/audio/queue/ceb/ceb_place_004.mp3"),
  place_005: require("../assets/audio/queue/ceb/ceb_place_005.mp3"),
  place_006: require("../assets/audio/queue/ceb/ceb_place_006.mp3"),
  place_007: require("../assets/audio/queue/ceb/ceb_place_007.mp3"),
  place_008: require("../assets/audio/queue/ceb/ceb_place_008.mp3"),
  place_009: require("../assets/audio/queue/ceb/ceb_place_009.mp3"),
  place_010: require("../assets/audio/queue/ceb/ceb_place_010.mp3"),
  place_011: require("../assets/audio/queue/ceb/ceb_place_011.mp3"),
  place_012: require("../assets/audio/queue/ceb/ceb_place_012.mp3"),
  place_013: require("../assets/audio/queue/ceb/ceb_place_013.mp3"),
  place_014: require("../assets/audio/queue/ceb/ceb_place_014.mp3"),
  place_015: require("../assets/audio/queue/ceb/ceb_place_015.mp3"),
  place_016: require("../assets/audio/queue/ceb/ceb_place_016.mp3"),
  place_017: require("../assets/audio/queue/ceb/ceb_place_017.mp3"),
  place_018: require("../assets/audio/queue/ceb/ceb_place_018.mp3"),
  place_019: require("../assets/audio/queue/ceb/ceb_place_019.mp3"),
  place_020: require("../assets/audio/queue/ceb/ceb_place_020.mp3"),
  place_021: require("../assets/audio/queue/ceb/ceb_place_021.mp3"),
  place_022: require("../assets/audio/queue/ceb/ceb_place_022.mp3"),
  place_023: require("../assets/audio/queue/ceb/ceb_place_023.mp3"),
  place_024: require("../assets/audio/queue/ceb/ceb_place_024.mp3"),
  place_025: require("../assets/audio/queue/ceb/ceb_place_025.mp3"),
  place_026: require("../assets/audio/queue/ceb/ceb_place_026.mp3"),
  place_027: require("../assets/audio/queue/ceb/ceb_place_027.mp3"),
  place_028: require("../assets/audio/queue/ceb/ceb_place_028.mp3"),
  place_029: require("../assets/audio/queue/ceb/ceb_place_029.mp3"),
  place_030: require("../assets/audio/queue/ceb/ceb_place_030.mp3"),
  place_031: require("../assets/audio/queue/ceb/ceb_place_031.mp3"),
  place_032: require("../assets/audio/queue/ceb/ceb_place_032.mp3"),
  place_033: require("../assets/audio/queue/ceb/ceb_place_033.mp3"),
  place_034: require("../assets/audio/queue/ceb/ceb_place_034.mp3"),
  place_035: require("../assets/audio/queue/ceb/ceb_place_035.mp3"),
  place_036: require("../assets/audio/queue/ceb/ceb_place_036.mp3"),
  place_037: require("../assets/audio/queue/ceb/ceb_place_037.mp3"),
  place_038: require("../assets/audio/queue/ceb/ceb_place_038.mp3"),
  place_039: require("../assets/audio/queue/ceb/ceb_place_039.mp3"),
  place_040: require("../assets/audio/queue/ceb/ceb_place_040.mp3"),
  place_041: require("../assets/audio/queue/ceb/ceb_place_041.mp3"),
  place_042: require("../assets/audio/queue/ceb/ceb_place_042.mp3"),
  place_043: require("../assets/audio/queue/ceb/ceb_place_043.mp3"),
  place_044: require("../assets/audio/queue/ceb/ceb_place_044.mp3"),
  place_045: require("../assets/audio/queue/ceb/ceb_place_045.mp3"),
  place_046: require("../assets/audio/queue/ceb/ceb_place_046.mp3"),
  place_047: require("../assets/audio/queue/ceb/ceb_place_047.mp3"),
  place_048: require("../assets/audio/queue/ceb/ceb_place_048.mp3"),
  place_049: require("../assets/audio/queue/ceb/ceb_place_049.mp3"),
  place_050: require("../assets/audio/queue/ceb/ceb_place_050.mp3"),
};

const EN_CLIPS: Record<string, number> = {
  consultation: require("../assets/audio/queue/en/en_consultation.mp3"),
  laboratory: require("../assets/audio/queue/en/en_laboratory.mp3"),
  number_lead: require("../assets/audio/queue/en/en_number_lead.mp3"),
  line: require("../assets/audio/queue/en/en_line.mp3"),
  turn: require("../assets/audio/queue/en/en_turn.mp3"),
  skipped: require("../assets/audio/queue/en/en_skipped.mp3"),
  // The English set named this one "hold", not "on_hold".
  on_hold: require("../assets/audio/queue/en/en_hold.mp3"),
  un_queued: require("../assets/audio/queue/en/en_unqueued.mp3"),
  sample: require("../assets/audio/queue/en/en_sample.mp3"),
  place_001: require("../assets/audio/queue/en/en_place_001.mp3"),
  place_002: require("../assets/audio/queue/en/en_place_002.mp3"),
  place_003: require("../assets/audio/queue/en/en_place_003.mp3"),
  place_004: require("../assets/audio/queue/en/en_place_004.mp3"),
  place_005: require("../assets/audio/queue/en/en_place_005.mp3"),
  place_006: require("../assets/audio/queue/en/en_place_006.mp3"),
  place_007: require("../assets/audio/queue/en/en_place_007.mp3"),
  place_008: require("../assets/audio/queue/en/en_place_008.mp3"),
  place_009: require("../assets/audio/queue/en/en_place_009.mp3"),
  place_010: require("../assets/audio/queue/en/en_place_010.mp3"),
  place_011: require("../assets/audio/queue/en/en_place_011.mp3"),
  place_012: require("../assets/audio/queue/en/en_place_012.mp3"),
  place_013: require("../assets/audio/queue/en/en_place_013.mp3"),
  place_014: require("../assets/audio/queue/en/en_place_014.mp3"),
  place_015: require("../assets/audio/queue/en/en_place_015.mp3"),
  place_016: require("../assets/audio/queue/en/en_place_016.mp3"),
  place_017: require("../assets/audio/queue/en/en_place_017.mp3"),
  place_018: require("../assets/audio/queue/en/en_place_018.mp3"),
  place_019: require("../assets/audio/queue/en/en_place_019.mp3"),
  place_020: require("../assets/audio/queue/en/en_place_020.mp3"),
  place_021: require("../assets/audio/queue/en/en_place_021.mp3"),
  place_022: require("../assets/audio/queue/en/en_place_022.mp3"),
  place_023: require("../assets/audio/queue/en/en_place_023.mp3"),
  place_024: require("../assets/audio/queue/en/en_place_024.mp3"),
  place_025: require("../assets/audio/queue/en/en_place_025.mp3"),
  place_026: require("../assets/audio/queue/en/en_place_026.mp3"),
  place_027: require("../assets/audio/queue/en/en_place_027.mp3"),
  place_028: require("../assets/audio/queue/en/en_place_028.mp3"),
  place_029: require("../assets/audio/queue/en/en_place_029.mp3"),
  place_030: require("../assets/audio/queue/en/en_place_030.mp3"),
  place_031: require("../assets/audio/queue/en/en_place_031.mp3"),
  place_032: require("../assets/audio/queue/en/en_place_032.mp3"),
  place_033: require("../assets/audio/queue/en/en_place_033.mp3"),
  place_034: require("../assets/audio/queue/en/en_place_034.mp3"),
  place_035: require("../assets/audio/queue/en/en_place_035.mp3"),
  place_036: require("../assets/audio/queue/en/en_place_036.mp3"),
  place_037: require("../assets/audio/queue/en/en_place_037.mp3"),
  place_038: require("../assets/audio/queue/en/en_place_038.mp3"),
  place_039: require("../assets/audio/queue/en/en_place_039.mp3"),
  place_040: require("../assets/audio/queue/en/en_place_040.mp3"),
  place_041: require("../assets/audio/queue/en/en_place_041.mp3"),
  place_042: require("../assets/audio/queue/en/en_place_042.mp3"),
  place_043: require("../assets/audio/queue/en/en_place_043.mp3"),
  place_044: require("../assets/audio/queue/en/en_place_044.mp3"),
  place_045: require("../assets/audio/queue/en/en_place_045.mp3"),
  place_046: require("../assets/audio/queue/en/en_place_046.mp3"),
  place_047: require("../assets/audio/queue/en/en_place_047.mp3"),
  place_048: require("../assets/audio/queue/en/en_place_048.mp3"),
  place_049: require("../assets/audio/queue/en/en_place_049.mp3"),
  place_050: require("../assets/audio/queue/en/en_place_050.mp3"),
};

let audioModeReady = false;

/** Resolves after `ms` even when the native call never answers. */
function withTimeout(promise: Promise<unknown>, ms: number): Promise<void> {
  return new Promise((resolve) => {
    const timer = setTimeout(resolve, ms);
    promise.then(
      () => {
        clearTimeout(timer);
        resolve();
      },
      () => {
        clearTimeout(timer);
        resolve();
      },
    );
  });
}

/**
 * Sets the session announcements need: audible with the phone on silent, and
 * ducking - not stopping - whatever the patient is listening to.
 *
 * The native call is capped. A phone call, another app's player or a Bluetooth
 * handover can leave `setAudioModeAsync` pending forever, and awaiting that
 * used to freeze the whole announcement queue: every later line was queued,
 * nothing played, and no error was ever logged.
 */
async function ensureAudioMode(force = false): Promise<void> {
  if (audioModeReady && !force) return;

  await withTimeout(
    setAudioModeAsync({
      playsInSilentMode: true,
      interruptionMode: "duckOthers",
    }),
    1200,
  );
  audioModeReady = true;
}

/**
 * One player for the whole app, its source swapped per clip.
 *
 * Creating and removing a player for every clip meant a lifecycle every second
 * or so, which some Android builds answer with a silent, never-advancing
 * playback - the sentence then "finished" without a sound.
 */
let player: AudioPlayer | null = null;

type Attempt = {
  source: number;
  label: string;
  position: number;
  total: number;
  startedAt: number;
  heard: boolean;
  loaded: boolean;
  retried: boolean;
  timers: ReturnType<typeof setTimeout>[];
  settle: (ok: boolean, retried: boolean) => void;
};

/** The clip being played right now, if any. */
let attempt: Attempt | null = null;

// Every announcement bumps this counter; a sequence notices the change and
// stops, so a newer line always wins over one still being played - and a
// cancelled line is not reported as a playback failure.
let playToken = 0;

function getPlayer(): AudioPlayer {
  if (player) return player;

  player = createAudioPlayer(null, { updateInterval: 100 });
  player.volume = 1;
  player.addListener("playbackStatusUpdate", onPlaybackStatus);
  return player;
}

function clearTimers(target: Attempt): void {
  target.timers.forEach((timer) => clearTimeout(timer));
  target.timers = [];
}

/** Ends the clip being played and reports whether it was actually heard. */
function finishAttempt(ok: boolean): void {
  const current = attempt;
  if (!current) return;

  attempt = null;
  clearTimers(current);

  try {
    player?.pause();
    void player?.seekTo(0).catch(() => undefined);
  } catch {
    // The player was already torn down.
  }

  const seconds = ((Date.now() - current.startedAt) / 1000).toFixed(2);
  console.log(
    `[clip] ${current.position}/${current.total} ${current.label} ${
      ok ? "ended" : "failed"
    } ${seconds}s${current.retried ? " (retried)" : ""}`,
  );

  current.settle(ok, current.retried);
}

/** A clip that never started or never advanced: try it once more, then give up. */
function retryOrFail(reason: string): void {
  const current = attempt;
  if (!current) return;

  console.warn(
    `[clip] ${current.position}/${current.total} ${current.label} ${reason}`,
  );

  if (current.retried) {
    finishAttempt(false);
    return;
  }

  const { source, label, position, total, settle } = current;
  attempt = null;
  clearTimers(current);
  beginAttempt(source, label, position, total, true, settle);
}

function beginAttempt(
  source: number,
  label: string,
  position: number,
  total: number,
  retried: boolean,
  settle: (ok: boolean, retried: boolean) => void,
): void {
  const current: Attempt = {
    source,
    label,
    position,
    total,
    startedAt: Date.now(),
    heard: false,
    loaded: false,
    retried,
    timers: [],
    settle,
  };
  attempt = current;

  console.log(
    `[clip] ${position}/${total} ${label} loading${retried ? " (retry)" : ""}`,
  );

  // A source that never loads must not hold the sentence hostage. The files are
  // local and a couple of seconds long, so 3s is already generous.
  current.timers.push(
    setTimeout(() => {
      if (attempt === current && !current.loaded) retryOrFail("load timeout");
    }, 3000),
  );

  // Absolute cap, in case a bogus duration makes the end check unreachable.
  current.timers.push(
    setTimeout(() => {
      if (attempt === current) retryOrFail("timeout");
    }, 15000),
  );

  try {
    const audio = getPlayer();
    audio.pause();
    audio.replace(source);
  } catch {
    retryOrFail("replace failed");
  }
}

/**
 * One status ticker for the shared player. It drives the clip being played:
 * load -> play -> end, with a nudge when the sound never starts.
 */
function onPlaybackStatus(status: AudioStatus): void {
  const current = attempt;
  if (!current) return;

  if (status.error) {
    retryOrFail(`error: ${status.error}`);
    return;
  }

  // Pressing play before the source is loaded is a no-op on some Android
  // builds, which then reported the clip as finished and the sentence came out
  // silent.
  if (!status.isLoaded) return;

  if (!current.loaded) {
    current.loaded = true;
    try {
      getPlayer().play();
    } catch {
      retryOrFail("play threw");
      return;
    }

    // "Loaded" alone is not proof of sound: a player that never advances would
    // otherwise hold the line until the hard cap.
    current.timers.push(
      setTimeout(() => {
        if (attempt === current && !current.heard) retryOrFail("no progress");
      }, 1500),
    );
    return;
  }

  if (status.currentTime > 0) current.heard = true;

  // Some Android builds never flag didJustFinish; reaching the end of the file
  // is the same fact. Both need `heard` first: a reused player can still report
  // the previous clip's position for a tick, which would "finish" the new clip
  // before it made a sound.
  const atEnd =
    status.duration > 0 && status.currentTime >= status.duration - 0.15;
  if (current.heard && (status.didJustFinish || atEnd)) finishAttempt(true);
}

/** Plays one file and resolves with whether it was heard to the end. */
function runClip(
  source: number,
  label: string,
  position: number,
  total: number,
): Promise<{ ok: boolean; retried: boolean }> {
  return new Promise((resolve) => {
    beginAttempt(source, label, position, total, false, (ok, retried) => {
      resolve({ ok, retried });
    });
  });
}

/**
 * Plays the clips in order. Resolves false when the sentence should be spoken
 * by the device voice instead: a clip is missing, or one failed to play.
 *
 * `announcementKey` only labels the trace lines, so a silent line can be traced
 * back to the queue update that produced it.
 */
export async function playQueueClips(
  ids: string[],
  language: Language,
  announcementKey = "",
): Promise<boolean> {
  const table = language === "en" ? EN_CLIPS : CEB_CLIPS;
  const label = announcementKey || "line";
  const sources: { id: string; source: number }[] = [];

  for (const id of ids) {
    const source = table[id] as number | undefined;
    if (source == null) {
      // This line has no clip (a place past 50, or a phrase never recorded).
      // Stop anything still playing so the voice fallback is not talked over.
      stopQueueClips();
      console.warn(
        `[clips] ${label} has no clip for "${id}" - the device voice reads it`,
      );
      return false;
    }
    sources.push({ id, source });
  }

  if (sources.length === 0) return false;

  // Never let the session call decide whether the line plays at all.
  await ensureAudioMode(true);

  // A newer line always wins: cut whatever is still playing before queueing
  // this one, so two announcements never overlap.
  stopQueueClips();

  const token = ++playToken;
  const startedAt = Date.now();
  let played = 0;
  let retried = 0;

  for (let index = 0; index < sources.length; index += 1) {
    if (token !== playToken) return true;

    const { id, source } = sources[index];
    const result = await runClip(source, id, index + 1, sources.length);

    // A stop is not a failure: the caller asked for it (voice switched off,
    // another line took over), so the device voice must not jump in.
    if (token !== playToken) return true;

    if (!result.ok) {
      console.warn(
        `[clips] ${label} stopped at "${id}"${
          result.retried ? " after a retry" : ""
        } - the device voice reads the whole line`,
      );
      return false;
    }

    played += 1;
    if (result.retried) retried += 1;
  }

  console.log(
    `[clips] ${label} played ${played}/${sources.length}${
      retried ? `, ${retried} retried` : ""
    } in ${((Date.now() - startedAt) / 1000).toFixed(2)}s`,
  );

  return true;
}

/** Cuts the announcement off, e.g. when the patient switches the voice off. */
export function stopQueueClips(): void {
  playToken += 1;

  const current = attempt;
  attempt = null;

  if (current) {
    clearTimers(current);
    current.settle(false, current.retried);
  }

  try {
    player?.pause();
  } catch {
    // The player was already torn down.
  }
}
