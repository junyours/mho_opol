<?php

namespace App\Http\Controllers;

use App\Models\DoctorSchedule;
use App\Models\Queue;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class QueueDisplayController extends Controller
{
    public function page(Request $request)
    {
        $date = $this->resolveDate($request);

        $doctorId = $request->query('doctor_id');

        $queueType = strtolower(trim((string) $request->query('queue_type', 'consultation')));
        $queueType = in_array($queueType, ['consultation', 'laboratory'], true) ? $queueType : 'consultation';

        $view = $queueType === 'laboratory' ? 'public.lab_queue_display' : 'public.queue_display';

        return view($view, [
            'date' => $date,
            'doctorId' => $doctorId,
            'queueType' => $queueType,
        ]);
    }

    public function data(Request $request)
    {
        // Auto-mark past-day queues as no_show (only done status is preserved)
        Queue::whereDate('queue_datetime', '<', now()->toDateString())
            ->whereNotIn('status', ['done', Queue::STATUS_UNQUEUED])
            ->update(['status' => 'no_show']);

        $date = $this->resolveDate($request);

        $doctorId = $request->query('doctor_id');

        $queueType = strtolower(trim((string) $request->query('queue_type', 'consultation')));
        $queueType = in_array($queueType, ['consultation', 'laboratory'], true) ? $queueType : 'consultation';

        $query = Queue::query()
            ->with(['appointment.patient', 'appointment.doctor', 'appointment.services'])
            ->whereDate('queue_datetime', $date)
            ->where('queue_type', $queueType);

        if ($doctorId) {
            $query->whereHas('appointment', function ($q) use ($doctorId) {
                $q->where('doctor_id', (int) $doctorId);
            });
        }

        $items = $query->get();

        $activeStatuses = $items->filter(function ($q) {
            return in_array((string) ($q->status ?? ''), Queue::activeStatuses(), true);
        })->values();

        $waiting = $activeStatuses
            ->filter(function ($q) {
                return (string) ($q->status ?? '') === Queue::STATUS_WAITING;
            })
            ->sort(fn (Queue $a, Queue $b) => $this->compareQueueOrder($a, $b))
            ->values();

        $boardQueue = $activeStatuses
            ->filter(function ($q) {
                return (string) ($q->status ?? '') !== Queue::STATUS_SERVING;
            })
            ->sort(fn (Queue $a, Queue $b) => $this->compareQueueOrder($a, $b))
            ->values();

        $defaultMinutesPerPatient = (int) env('QUEUE_MINUTES_PER_PATIENT', 10);
        if ($defaultMinutesPerPatient < 1) {
            $defaultMinutesPerPatient = 10;
        }
        if ($defaultMinutesPerPatient > 120) {
            $defaultMinutesPerPatient = 120;
        }

        $byDoctor = $activeStatuses->groupBy(function ($q) {
            return (int) ($q->appointment?->doctor_id ?? 0);
        });

        // Estimated wait, per doctor: the sum of the service durations of the
        // patients ahead in that doctor's line. The doctor's current serving
        // patient counts as ahead, so the first person in line still shows a
        // wait instead of 0. Holds and skips are not consuming doctor time,
        // so they are excluded from the accumulation.
        $serviceMinutesFor = function (Queue $q) use ($defaultMinutesPerPatient) {
            $total = 0;
            foreach (($q->appointment?->services ?? []) as $service) {
                $minutes = (int) ($service->duration_minutes ?? 0);
                if ($minutes > 0) {
                    $total += $minutes;
                }
            }
            if ($total < 1) {
                $total = $defaultMinutesPerPatient;
            }

            return min($total, 120);
        };

        $estimatedByQueueId = [];
        foreach ($byDoctor as $docId => $group) {
            $docId = (int) $docId;
            if ($docId < 1) {
                continue;
            }

            // Serving first, then the line in queue order, then holds.
            $line = $group->sortBy(function (Queue $q) {
                $rank = match (strtolower(trim((string) ($q->status ?? '')))) {
                    Queue::STATUS_SERVING => 0,
                    Queue::STATUS_ON_HOLD => 2,
                    default => 1,
                };

                return $rank
                    .'-'.str_pad((string) $q->queue_number, 10, '0', STR_PAD_LEFT)
                    .'-'.str_pad((string) $q->queue_id, 20, '0', STR_PAD_LEFT);
            })->values();

            $minutesAhead = 0;
            $aheadCount = 0;
            foreach ($line as $row) {
                $status = strtolower(trim((string) ($row->status ?? '')));
                $isServing = $status === Queue::STATUS_SERVING;
                $consumesDoctorTime = $isServing || $status === Queue::STATUS_WAITING;

                $estimatedByQueueId[(int) $row->queue_id] = [
                    'ahead_count' => $isServing ? 0 : $aheadCount,
                    'avg_service_minutes' => $serviceMinutesFor($row),
                    'estimated_wait_minutes' => $isServing ? 0 : $minutesAhead,
                ];

                if ($consumesDoctorTime) {
                    $aheadCount++;
                    $minutesAhead += $serviceMinutesFor($row);
                }
            }
        }

        $next = $boardQueue->filter(function ($q) {
            return (string) ($q->status ?? '') === Queue::STATUS_WAITING;
        })->take(10)->values();

        $onHold = $boardQueue->filter(function ($q) {
            return (string) ($q->status ?? '') === Queue::STATUS_ON_HOLD;
        })->take(5)->values();

        // Skipped patients keep the same rank as waiting ones (see
        // compareQueueOrder), so the patient app still lists them "in line"
        // with a Skipped badge instead of dropping them off the board.
        $skipped = $boardQueue->filter(function ($q) {
            return (string) ($q->status ?? '') === Queue::STATUS_SKIPPED;
        })->take(10)->values();

        $formatPerson = function ($user, string $fallback) {
            if (! $user) {
                return $fallback;
            }
            $full = $user->personalInformation->full_name ?? null;
            $full = is_string($full) ? trim($full) : '';
            return $full !== '' ? $full : $fallback;
        };

        $roomByDoctor = [];
        if (! $doctorId) {
            $now = now();
            $dayKey = strtolower($now->format('D'));
            $time = $now->format('H:i:s');

            $activeDoctorIds = DoctorSchedule::query()
                ->where('day_of_week', $dayKey)
                ->where('is_available', true)
                ->pluck('doctor_id')
                ->unique()
                ->values()
                ->all();

            $activeDoctorIds = array_slice(array_map(fn ($v) => (int) $v, $activeDoctorIds), 0, 4);

            if (count($activeDoctorIds)) {
                $schedules = DoctorSchedule::query()
                    ->whereIn('doctor_id', $activeDoctorIds)
                    ->where('day_of_week', $dayKey)
                    ->get(['doctor_id', 'room_number', 'start_time', 'end_time', 'is_available'])
                    ->groupBy('doctor_id');

                foreach ($activeDoctorIds as $docId) {
                    $room = null;
                    $group = $schedules->get($docId);
                    $schedule = null;
                    if ($group) {
                        $schedule = $group
                            ->filter(function ($s) use ($time) {
                                return $s->start_time <= $time && $s->end_time >= $time && $s->is_available;
                            })
                            ->sortBy('start_time')
                            ->first();

                        if (! $schedule) {
                            $schedule = $group
                                ->filter(function ($s) use ($time) {
                                    return $s->start_time <= $time && $s->end_time >= $time;
                                })
                                ->sortBy('start_time')
                                ->first();
                        }

                        if (! $schedule) {
                            $schedule = $group
                                ->filter(fn ($s) => (bool) $s->is_available)
                                ->sortBy('start_time')
                                ->first();
                        }

                        if (! $schedule) {
                            $schedule = $group->sortBy('start_time')->first();
                        }
                    }
                    if ($schedule) {
                        $roomValue = $schedule->room_number;
                        // Free text - a room may be "101" or "Lab A".
                        $room = filled($roomValue) ? (string) $roomValue : null;
                    }
                    $roomByDoctor[(int) $docId] = $room;
                }
            }
        } else {
            $now = now();
            $dayKey = strtolower($now->format('D'));
            $time = $now->format('H:i:s');
            $schedule = DoctorSchedule::query()
                ->where('doctor_id', (int) $doctorId)
                ->where('day_of_week', $dayKey)
                ->get(['doctor_id', 'room_number', 'start_time', 'end_time', 'is_available']);

            $picked = $schedule
                ->filter(function ($s) use ($time) {
                    return $s->start_time <= $time && $s->end_time >= $time && $s->is_available;
                })
                ->sortBy('start_time')
                ->first();

            if (! $picked) {
                $picked = $schedule
                    ->filter(function ($s) use ($time) {
                        return $s->start_time <= $time && $s->end_time >= $time;
                    })
                    ->sortBy('start_time')
                    ->first();
            }

            if (! $picked) {
                $picked = $schedule->filter(fn ($s) => (bool) $s->is_available)->sortBy('start_time')->first();
            }

            if (! $picked) {
                $picked = $schedule->sortBy('start_time')->first();
            }

            $roomByDoctor[(int) $doctorId] = $picked && filled($picked->room_number) ? (string) $picked->room_number : null;
        }

        $servingItems = $activeStatuses
            ->filter(function ($q) {
                return (string) ($q->status ?? '') === 'serving';
            })
            ->values();

        if (! $doctorId) {
            $activeDoctorIdsForServing = array_keys($roomByDoctor);
            if (count($activeDoctorIdsForServing)) {
                $filteredServing = $servingItems
                    ->filter(function ($q) use ($activeDoctorIdsForServing) {
                        $docId = (int) ($q->appointment?->doctor_id ?? 0);
                        return in_array($docId, $activeDoctorIdsForServing, true);
                    })
                    ->sortBy(function ($q) use ($roomByDoctor) {
                        $docId = (int) ($q->appointment?->doctor_id ?? 0);
                        $room = $roomByDoctor[$docId] ?? null;
                        // Free text - a room may be "101" or "Lab A".
                        $roomKey = filled($room) ? (string) $room : '999';
                        return str_pad($roomKey, 6, '0', STR_PAD_LEFT).'-'.str_pad((string) $docId, 10, '0', STR_PAD_LEFT);
                    })->values();

                // Keep currently active doctors first, but do not hide already-serving queues
                // that fall outside the current active-doctor snapshot.
                $remainingServing = $servingItems
                    ->filter(function ($q) use ($activeDoctorIdsForServing) {
                        $docId = (int) ($q->appointment?->doctor_id ?? 0);
                        return ! in_array($docId, $activeDoctorIdsForServing, true);
                    })
                    ->values();

                $servingItems = $filteredServing
                    ->concat($remainingServing)
                    ->take(4)
                    ->values();
            } else {
                $servingItems = $servingItems->take(4)->values();
            }
        } else {
            $servingItems = $servingItems->take(1)->values();
        }

        // Waiting cards show the doctor's room too, so resolve rooms for those
        // doctors as well, not just the ones currently serving.
        $missingRoomDoctorIds = $servingItems
            ->concat($next)
            ->map(function ($q) use ($roomByDoctor) {
                $docId = (int) ($q->appointment?->doctor_id ?? 0);
                if ($docId < 1) {
                    return null;
                }
                if (array_key_exists($docId, $roomByDoctor) && $roomByDoctor[$docId] !== null) {
                    return null;
                }
                return $docId;
            })
            ->filter(fn ($v) => $v !== null)
            ->unique()
            ->values()
            ->all();

        if (count($missingRoomDoctorIds)) {
            $displayDate = Carbon::parse($date);
            $dayKey = strtolower($displayDate->format('D'));
            $time = now()->format('H:i:s');

            $fallbackSchedules = DoctorSchedule::query()
                ->whereIn('doctor_id', $missingRoomDoctorIds)
                ->whereNotNull('room_number')
                ->get(['doctor_id', 'day_of_week', 'room_number', 'start_time', 'end_time', 'is_available'])
                ->groupBy('doctor_id');

            foreach ($missingRoomDoctorIds as $docId) {
                $docId = (int) $docId;
                $group = $fallbackSchedules->get($docId);
                if (! $group || $group->isEmpty()) {
                    continue;
                }

                $picked = $group
                    ->filter(fn ($s) => strtolower((string) ($s->day_of_week ?? '')) === $dayKey && $s->start_time <= $time && $s->end_time >= $time && $s->is_available)
                    ->sortBy('start_time')
                    ->first();

                if (! $picked) {
                    $picked = $group
                        ->filter(fn ($s) => strtolower((string) ($s->day_of_week ?? '')) === $dayKey && $s->start_time <= $time && $s->end_time >= $time)
                        ->sortBy('start_time')
                        ->first();
                }

                if (! $picked) {
                    $picked = $group
                        ->filter(fn ($s) => strtolower((string) ($s->day_of_week ?? '')) === $dayKey && (bool) $s->is_available)
                        ->sortBy('start_time')
                        ->first();
                }

                if (! $picked) {
                    $picked = $group
                        ->filter(fn ($s) => strtolower((string) ($s->day_of_week ?? '')) === $dayKey)
                        ->sortBy('start_time')
                        ->first();
                }

                if (! $picked) {
                    $picked = $group
                        ->filter(fn ($s) => (bool) $s->is_available)
                        ->sortBy('start_time')
                        ->first();
                }

                if (! $picked) {
                    $picked = $group->sortBy('start_time')->first();
                }

                if ($picked && filled($picked->room_number)) {
                    $roomByDoctor[$docId] = (string) $picked->room_number;
                }
            }
        }

        // Laboratory queue: the room lives on the laboratory service itself
        // because laboratory personnel do not have a doctor schedule.
        $labRoomFor = function ($appointment): ?string {
            foreach (($appointment?->services ?? []) as $service) {
                if (strtolower((string) ($service->service_category ?? '')) !== 'laboratory') {
                    continue;
                }
                if (filled($service->room_number)) {
                    return trim((string) $service->room_number);
                }
            }

            return null;
        };

        $payload = [
            'date' => $date,
            'doctor_id' => $doctorId ? (int) $doctorId : null,
            'now_serving' => $servingItems->map(function ($q) use ($formatPerson, $roomByDoctor, $estimatedByQueueId, $queueType, $labRoomFor) {
                $docId = (int) ($q->appointment?->doctor_id ?? 0);
                // Laboratory personnel have no doctor schedule, so the room is
                // taken from the laboratory service on the appointment instead.
                $room = $queueType === 'laboratory'
                    ? $labRoomFor($q->appointment)
                    : ($docId ? ($roomByDoctor[$docId] ?? null) : null);
                $est = $estimatedByQueueId[(int) $q->queue_id] ?? null;
                return [
                    'queue_id' => $q->queue_id,
                    'queue_number' => $q->queue_number,
                    'queue_code' => $q->queue_code,
                    'status' => $q->status,
                    'priority_level' => $q->priority_level,
                    'room_number' => $room,
                    'estimated_wait_minutes' => $est['estimated_wait_minutes'] ?? 0,
                    'avg_service_minutes' => $est['avg_service_minutes'] ?? null,
                    'patient' => [
                        'user_id' => $q->appointment?->patient_id,
                        'name' => $formatPerson($q->appointment?->patient, 'Patient'),
                    ],
                    'doctor' => [
                        'user_id' => $docId ?: null,
                        'name' => $formatPerson($q->appointment?->doctor, 'Doctor'),
                    ],
                ];
            })->all(),
            'next' => $next->map(function ($q) use ($formatPerson, $estimatedByQueueId, $roomByDoctor) {
                $est = $estimatedByQueueId[(int) $q->queue_id] ?? null;
                $docId = (int) ($q->appointment?->doctor_id ?? 0);
                return [
                    'queue_id' => $q->queue_id,
                    'queue_number' => $q->queue_number,
                    'queue_code' => $q->queue_code,
                    'status' => $q->status,
                    'priority_level' => $q->priority_level,
                    'room_number' => $docId ? ($roomByDoctor[$docId] ?? null) : null,
                    'estimated_wait_minutes' => $est['estimated_wait_minutes'] ?? null,
                    'avg_service_minutes' => $est['avg_service_minutes'] ?? null,
                    'patient' => [
                        'user_id' => $q->appointment?->patient_id,
                        'name' => $formatPerson($q->appointment?->patient, 'Patient'),
                    ],
                    'doctor' => [
                        'user_id' => $q->appointment?->doctor_id,
                        'name' => $formatPerson($q->appointment?->doctor, 'Doctor'),
                    ],
                ];
            })->all(),
            'on_hold' => $onHold->map(function ($q) use ($formatPerson, $estimatedByQueueId) {
                $est = $estimatedByQueueId[(int) $q->queue_id] ?? null;
                return [
                    'queue_id' => $q->queue_id,
                    'queue_number' => $q->queue_number,
                    'queue_code' => $q->queue_code,
                    'status' => $q->status,
                    'remarks' => $q->remarks,
                    'priority_level' => $q->priority_level,
                    'estimated_wait_minutes' => $est['estimated_wait_minutes'] ?? null,
                    'avg_service_minutes' => $est['avg_service_minutes'] ?? null,
                    'patient' => [
                        'user_id' => $q->appointment?->patient_id,
                        'name' => $formatPerson($q->appointment?->patient, 'Patient'),
                    ],
                    'doctor' => [
                        'user_id' => $q->appointment?->doctor_id,
                        'name' => $formatPerson($q->appointment?->doctor, 'Doctor'),
                    ],
                ];
            })->all(),
            'skipped' => $skipped->map(function ($q) use ($formatPerson, $estimatedByQueueId) {
                $est = $estimatedByQueueId[(int) $q->queue_id] ?? null;
                return [
                    'queue_id' => $q->queue_id,
                    'queue_number' => $q->queue_number,
                    'queue_code' => $q->queue_code,
                    'status' => $q->status,
                    'remarks' => $q->remarks,
                    'priority_level' => $q->priority_level,
                    'estimated_wait_minutes' => $est['estimated_wait_minutes'] ?? null,
                    'avg_service_minutes' => $est['avg_service_minutes'] ?? null,
                    'patient' => [
                        'user_id' => $q->appointment?->patient_id,
                        'name' => $formatPerson($q->appointment?->patient, 'Patient'),
                    ],
                    'doctor' => [
                        'user_id' => $q->appointment?->doctor_id,
                        'name' => $formatPerson($q->appointment?->doctor, 'Doctor'),
                    ],
                ];
            })->all(),
            'counts' => [
                'waiting' => $waiting->count(),
                'total' => $items->count(),
            ],
            'generated_at' => now()->toIso8601String(),
        ];

        return response()->json($payload);
    }

    private function resolveDate(Request $request): string
    {
        $raw = trim((string) $request->query('date', ''));
        if ($raw !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $raw)) {
            return $raw;
        }

        return now()->toDateString();
    }

    private function compareQueueOrder(Queue $a, Queue $b): int
    {
        $statusRank = function (?string $status): int {
            return match (strtolower(trim((string) $status))) {
                Queue::STATUS_WAITING, Queue::STATUS_SKIPPED => 0,
                Queue::STATUS_SERVING => 1,
                Queue::STATUS_ON_HOLD => 2,
                Queue::STATUS_AWAITING_PAYMENT => 3,
                Queue::STATUS_DONE => 4,
                Queue::STATUS_CANCELLED => 5,
                Queue::STATUS_NO_SHOW => 6,
                default => 7,
            };
        };

        $statusCompare = $statusRank($a->status) <=> $statusRank($b->status);
        if ($statusCompare !== 0) {
            return $statusCompare;
        }

        $priorityCompare = (Queue::sanitizePriorityLevel($a->priority_level) ?? 5)
            <=> (Queue::sanitizePriorityLevel($b->priority_level) ?? 5);
        if ($priorityCompare !== 0) {
            return $priorityCompare;
        }

        $numberCompare = (int) ($a->queue_number ?? 999999) <=> (int) ($b->queue_number ?? 999999);
        if ($numberCompare !== 0) {
            return $numberCompare;
        }

        $timeCompare = (optional($a->queue_datetime)?->getTimestamp() ?? PHP_INT_MAX)
            <=> (optional($b->queue_datetime)?->getTimestamp() ?? PHP_INT_MAX);
        if ($timeCompare !== 0) {
            return $timeCompare;
        }

        return (int) ($a->queue_id ?? 0) <=> (int) ($b->queue_id ?? 0);
    }
}
