<?php

namespace App\Support;

use App\Models\Appointment;
use App\Models\Queue;
use Carbon\Carbon;

/**
 * "A doctor's clinic hours were just closed - who does that affect?"
 *
 * Availability lives on the weekly `doctor_schedules` rows (`is_available`), so
 * a close is expressed as a weekday plus a time range. The calendar date it
 * lands on is today when the weekday matches, otherwise the next occurrence of
 * that weekday - the same way the booking flow only honours `is_available` for
 * today's date.
 *
 * Everything here is pure computation: no writes, no notifications. Callers
 * decide what to do with the affected records.
 */
final class DoctorAvailabilityImpact
{
    /** Carbon's dayOfWeek indexes this list. */
    public const DAY_KEYS = ['sun', 'mon', 'tue', 'wed', 'thu', 'fri', 'sat'];

    public static function dayKeyFor(?Carbon $date = null): string
    {
        $date = $date ?: now();

        return self::DAY_KEYS[(int) $date->dayOfWeek] ?? 'mon';
    }

    /** "HH:MM[:SS]" -> minutes since midnight, or null when unparseable. */
    public static function minutes(?string $time): ?int
    {
        if (! is_string($time) || ! str_contains($time, ':')) {
            return null;
        }

        $parts = explode(':', trim($time));
        if (count($parts) < 2) {
            return null;
        }

        return ((int) $parts[0]) * 60 + ((int) $parts[1]);
    }

    public static function hhmm(int $minutes): string
    {
        $minutes = max(0, $minutes);

        return str_pad((string) intdiv($minutes, 60), 2, '0', STR_PAD_LEFT)
            .':'.str_pad((string) ($minutes % 60), 2, '0', STR_PAD_LEFT);
    }

    /** Sort + merge overlapping minute ranges, dropping empty ones. */
    public static function merge(array $ranges): array
    {
        $clean = [];
        foreach ($ranges as $range) {
            if (! is_array($range) || count($range) < 2) {
                continue;
            }

            $start = (int) $range[0];
            $end = (int) $range[1];
            if ($end <= $start) {
                continue;
            }

            $clean[] = [$start, $end];
        }

        usort($clean, fn ($a, $b) => $a[0] <=> $b[0]);

        $merged = [];
        foreach ($clean as $range) {
            if ($merged === []) {
                $merged[] = $range;
                continue;
            }

            $last = count($merged) - 1;
            if ($range[0] <= $merged[$last][1]) {
                $merged[$last][1] = max($merged[$last][1], $range[1]);
            } else {
                $merged[] = $range;
            }
        }

        return $merged;
    }

    /** Windows where the doctor is open (is_available = true). */
    public static function openWindows(iterable $rows): array
    {
        return self::windows($rows, true);
    }

    /** Windows where the doctor closed part of their clinic hours. */
    public static function closedWindows(iterable $rows): array
    {
        return self::windows($rows, false);
    }

    private static function windows(iterable $rows, bool $available): array
    {
        $ranges = [];
        foreach ($rows as $row) {
            if (! $row || (bool) $row->is_available !== $available) {
                continue;
            }

            $start = self::minutes($row->start_time);
            $end = self::minutes($row->end_time);
            if ($start === null || $end === null) {
                continue;
            }

            $ranges[] = [$start, $end];
        }

        return self::merge($ranges);
    }

    public static function inWindows(?int $minutes, array $windows): bool
    {
        if ($minutes === null) {
            return false;
        }

        foreach ($windows as [$start, $end]) {
            if ($minutes >= $start && $minutes < $end) {
                return true;
            }
        }

        return false;
    }

    /** "09:00-11:00, 14:00-15:00" for messages and cards. */
    public static function label(array $windows): string
    {
        return implode(', ', array_map(
            fn ($window) => self::hhmm($window[0]).'-'.self::hhmm($window[1]),
            $windows
        ));
    }

    /** The calendar date a weekday close applies to. */
    public static function dateForDayKey(string $dayKey, ?Carbon $from = null): Carbon
    {
        $from = ($from ?: now())->copy();
        $target = array_search(strtolower($dayKey), self::DAY_KEYS, true);

        if ($target === false) {
            return $from;
        }

        return $from->addDays(($target - (int) $from->dayOfWeek + 7) % 7);
    }

    public static function personName($user, string $fallback = 'Patient'): string
    {
        if (! $user) {
            return $fallback;
        }

        $name = trim(implode(' ', array_filter([
            $user->firstname ?? null,
            $user->middlename ?? null,
            $user->lastname ?? null,
        ])));

        if ($name !== '') {
            return $name;
        }

        $email = trim((string) ($user->email ?? ''));

        return $email !== '' ? $email : $fallback;
    }

    /**
     * Every patient a closed window puts at risk for one doctor: booked
     * appointments whose slot falls inside a window, and active walk-in queue
     * rows stamped inside one.
     *
     * @return array{date: string, scheduled: \Illuminate\Support\Collection, queue: \Illuminate\Support\Collection}
     */
    public static function collect(int $doctorId, array $windows, ?Carbon $date = null): array
    {
        $date = ($date ?: now())->copy();

        if ($doctorId < 1 || $windows === []) {
            return ['date' => $date->toDateString(), 'scheduled' => collect(), 'queue' => collect()];
        }

        $isoDate = $date->toDateString();

        $scheduled = Appointment::query()
            ->with(['patient', 'services'])
            ->where('doctor_id', $doctorId)
            ->whereDate('appointment_datetime', $isoDate)
            ->where('appointment_type', 'scheduled')
            ->whereIn('status', ['pending', 'confirmed'])
            ->orderBy('appointment_datetime')
            ->get()
            ->filter(function (Appointment $appointment) use ($windows) {
                $at = $appointment->appointment_datetime;

                return self::inWindows(self::minutes($at ? $at->format('H:i:s') : null), $windows);
            })
            ->values();

        $queue = Queue::query()
            ->with(['appointment.patient'])
            ->whereIn('status', Queue::ACTIVE_STATUSES)
            ->whereDate('queue_datetime', $isoDate)
            ->whereHas('appointment', fn ($q) => $q->where('doctor_id', $doctorId))
            ->orderBy('queue_number')
            ->get()
            ->filter(function (Queue $row) use ($windows) {
                $at = $row->queue_datetime ?: optional($row->appointment)->appointment_datetime;

                return self::inWindows(self::minutes($at ? $at->format('H:i:s') : null), $windows);
            })
            ->values();

        return ['date' => $isoDate, 'scheduled' => $scheduled, 'queue' => $queue];
    }
}
