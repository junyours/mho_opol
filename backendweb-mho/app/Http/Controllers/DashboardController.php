<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\AppointmentService;
use App\Models\Barangay;
use App\Models\DoctorSchedule;
use App\Models\LogEntry;
use App\Models\Notification;
use App\Models\PatientVerification;
use App\Models\Prescription;
use App\Models\Queue;
use App\Http\LabControllers\LabController; // ========gi dugang nako ni=========//
use App\Models\Transaction;
use App\Models\User;
use App\Support\ReasonBuckets;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function show(Request $request, string $role = 'admin')
    {
        $role = strtolower($role);

        $allowed = ['admin', 'doctor', 'receptionist', 'patient', 'laboratory', 'laboratory_personnel', 'triage_staff'];

        if (! in_array($role, $allowed, true)) {
            abort(404);
        }

        // The role in the URL is not authoritative: a signed-in user may only
        // open the dashboard matching their own role. Guests still receive the
        // shell, which renders the login overlay when no API token is present.
        $authUser = $request->user();
        if ($authUser) {
            $canonical = fn (string $r): string => in_array($r, ['laboratory', 'laboratory_personnel'], true) ? 'laboratory' : $r;
            $authRole = $canonical(strtolower((string) $authUser->role));

            if (in_array($authRole, $allowed, true) && $canonical($role) !== $authRole) {
                $params = ['role' => $authRole];
                if ($authRole !== 'admin' && $authUser->uuid) {
                    $params['user_uuid'] = $authUser->uuid;
                }
                if ($request->query('section')) {
                    $params['section'] = $request->query('section');
                }

                return redirect()->route('dashboard', $params);
            }
        }

        $section = $request->query('section');
        $userUuid = $request->query('user_uuid');
        $userId = $request->query('user_id');

        $currentUser = null;
        $doctorId = null;

        if ($role !== 'admin') {
            $publicUserKey = $userUuid ?: $userId;
            if ($publicUserKey) {
                $currentUser = User::findByPublicIdentifier($publicUserKey);
            }
        }

        if ($role === 'doctor' && $currentUser) {
            $doctorId = $currentUser->user_id;
        }

        $data = [
            'role' => $role,
            'section' => $section,
            'currentUser' => $currentUser,
        ];

        if ($role === 'admin') {
            // Admin dashboards use shell caching: the page render only ships static
            // structure + skeleton loaders. Dynamic data is served by GET /dashboard/data
            // (see data()) and fetched by each section's init function on every shell show.
            if ($section === 'statistics') {
                $data = array_merge($data, $this->statisticsData());
            }
        } elseif ($role === 'doctor') {
            $today = now()->toDateString();

            $appointmentsToday = Appointment::whereDate('appointment_datetime', $today)
                ->when($doctorId, function ($q) use ($doctorId) {
                    $q->where('doctor_id', $doctorId);
                })
                ->count();

            $queueToday = Queue::whereDate('queue_datetime', $today)
                ->where('queue_type', 'consultation')
                ->when($doctorId, function ($q) use ($doctorId) {
                    $q->whereHas('appointment', function ($sub) use ($doctorId) {
                        $sub->where('doctor_id', $doctorId);
                    });
                })
                ->count();

            $completedToday = Appointment::whereDate('appointment_datetime', $today)
                ->where('status', 'completed')
                ->when($doctorId, function ($q) use ($doctorId) {
                    $q->where('doctor_id', $doctorId);
                })
                ->count();

            $pendingPrescriptionsToday = Transaction::query()
                ->whereDate('visit_datetime', $today)
                ->when($doctorId, function ($q) use ($doctorId) {
                    $q->whereHas('appointment', function ($sub) use ($doctorId) {
                        $sub->where('doctor_id', $doctorId);
                    });
                })
                ->whereDoesntHave('prescriptions')
                ->count();

            $unreadNotificationsCount = 0;
            $recentNotifications = collect();
            if ($currentUser) {
                $unreadNotificationsCount = Notification::where('user_id', $currentUser->user_id)
                    ->whereNull('read_at')
                    ->count();
                $recentNotifications = Notification::where('user_id', $currentUser->user_id)
                    ->latest('created_at')
                    ->limit(10)
                    ->get();
            }

            $recentAppointments = Appointment::with(['patient', 'doctor'])
                ->when($doctorId, function ($q) use ($doctorId) {
                    $q->where('doctor_id', $doctorId);
                })
                ->latest('appointment_datetime')
                ->limit(50)
                ->get();

            $recentVisits = Transaction::with(['appointment.patient'])
                ->when($doctorId, function ($q) use ($doctorId) {
                    $q->whereHas('prescriptions', function ($sub) use ($doctorId) {
                        $sub->where('doctor_id', $doctorId);
                    });
                })
                ->latest('visit_datetime')
                ->limit(50)
                ->get();

            $recentQueue = Queue::with(['appointment.patient', 'appointment.doctor'])
                // Doctor queue view is consultation-scoped - laboratory queues
                // for direct-lab walk-ins must not appear here.
                ->where('queue_type', 'consultation')
                ->when($doctorId, function ($q) use ($doctorId) {
                    $q->whereHas('appointment', function ($sub) use ($doctorId) {
                        $sub->where('doctor_id', $doctorId);
                    });
                })
                ->latest('queue_datetime')
                ->limit(50)
                ->get();

            $todayAppointments = Appointment::with(['patient', 'doctor', 'queue', 'transaction', 'services'])
                ->whereDate('appointment_datetime', $today)
                ->when($doctorId, function ($q) use ($doctorId) {
                    $q->where('doctor_id', $doctorId);
                })
                ->orderByDesc('appointment_datetime')
                ->get();

            $todayQueue = Queue::with(['appointment.patient', 'appointment.doctor'])
                ->whereDate('queue_datetime', $today)
                ->where('queue_type', 'consultation')
                ->when($doctorId, function ($q) use ($doctorId) {
                    $q->whereHas('appointment', function ($sub) use ($doctorId) {
                        $sub->where('doctor_id', $doctorId);
                    });
                })
                ->orderBy('queue_number')
                ->orderBy('queue_datetime')
                ->get();

            $activeQueueCount = $todayQueue->filter(function ($row) {
                return in_array($row->status, ['waiting', 'serving'], true);
            })->count();

            $doctorPatients = collect();

            if ($doctorId) {
                $patientIds = Appointment::where('doctor_id', $doctorId)
                    ->distinct()
                    ->pluck('patient_id');

                $doctorPatients = User::where('role', 'patient')
                    ->whereIn('user_id', $patientIds)
                    ->latest('user_id')
                    ->limit(50)
                    ->get();
            }

            $recentPrescriptions = Prescription::with(['transaction.appointment.patient', 'doctor', 'items'])
                ->when($doctorId, function ($q) use ($doctorId) {
                    $q->where('doctor_id', $doctorId);
                })
                ->latest('prescribed_datetime')
                ->limit(50)
                ->get();

            $appointmentsCountQuery = Appointment::query();
            $visitsCountQuery = Transaction::query();
            $prescriptionsCountQuery = Prescription::query();
            $queueCountQuery = Queue::query()->where('queue_type', 'consultation');

            if ($doctorId) {
                $appointmentsCountQuery->where('doctor_id', $doctorId);
                $visitsCountQuery->whereHas('prescriptions', function ($q) use ($doctorId) {
                    $q->where('doctor_id', $doctorId);
                });
                $prescriptionsCountQuery->where('doctor_id', $doctorId);
                $queueCountQuery->whereHas('appointment', function ($q) use ($doctorId) {
                    $q->where('doctor_id', $doctorId);
                });
            }

            $activitySummary = [
                'totalAppointments' => $appointmentsCountQuery->count(),
                'totalVisits' => $visitsCountQuery->count(),
                'totalPrescriptions' => $prescriptionsCountQuery->count(),
                'totalQueueEntries' => $queueCountQuery->count(),
            ];

            $data['doctorMetrics'] = [
                'appointmentsToday' => $appointmentsToday,
                'queueToday' => $activeQueueCount,
                'completedToday' => $completedToday,
                'pendingPrescriptionsToday' => $pendingPrescriptionsToday,
                'unreadNotificationsCount' => $unreadNotificationsCount,
            ];

            $data['doctorRecentAppointments'] = $recentAppointments;
            $data['doctorRecentVisits'] = $recentVisits;
            $data['doctorRecentQueue'] = $recentQueue;
            $data['doctorTodayAppointments'] = $todayAppointments;
            $data['doctorTodayQueue'] = $todayQueue;
            $data['doctorRecentNotifications'] = $recentNotifications;
            $data['doctorPatients'] = $doctorPatients;
            $data['doctorRecentPrescriptions'] = $recentPrescriptions;
            $data['doctorActivitySummary'] = $activitySummary;
            $data['currentUser'] = $currentUser;
        } elseif ($role === 'laboratory' || $role === 'laboratory_personnel') {
            $today = now()->toDateString();

            // Laboratory queue: only queue entries of type 'laboratory' (mirrors
            // the doctor/reception consultation-scoped queries, inverted for lab).
            $labTodayQueue = Queue::with(['appointment.patient', 'appointment.services'])
                ->whereDate('queue_datetime', $today)
                ->where('queue_type', 'laboratory')
                ->orderBy('queue_number')
                ->orderBy('queue_datetime')
                ->get();

            $data['labTodayQueue'] = $labTodayQueue;
            $data['currentUser'] = $currentUser;
        } elseif ($role === 'receptionist') {
            $today = now()->toDateString();

            $newRegistrationsToday = User::where('role', 'patient')
                ->whereDate('created_at', $today)
                ->count();

            $appointmentsToday = Appointment::whereDate('appointment_datetime', $today)->count();

            $walkInsToday = Appointment::whereDate('appointment_datetime', $today)
                ->where('appointment_type', 'walk_in')
                ->count();

            $pendingQueueRequests = Appointment::query()
                ->where('status', 'pending')
                ->whereDate('created_at', $today)
                ->where(function ($q) {
                    $q->where('appointment_type', 'scheduled')
                        ->orWhere(function ($inner) {
                            $inner->where('appointment_type', 'walk_in')
                                ->whereNull('created_by');
                        });
                })
                ->count();

            $waitingCount = Queue::whereDate('queue_datetime', $today)
                ->where('queue_type', 'consultation')
                ->where('status', 'waiting')
                ->count();

            $currentQueueCount = Queue::whereDate('queue_datetime', $today)
                ->where('queue_type', 'consultation')
                ->whereIn('status', ['waiting', 'serving'])
                ->count();

            // Income is the money actually taken in, so a waived discount is not
            // part of it: gross billed minus the discount, with the discount kept
            // alongside so the card can report how much was waived today.
            $paidTodayQuery = Transaction::whereDate('transaction_datetime', $today)
                ->where('payment_status', 'paid');

            $grossToday = round((float) (clone $paidTodayQuery)->sum('amount'), 2);
            $discountToday = round((float) (clone $paidTodayQuery)->sum('discount_amount'), 2);
            $transactionsToday = round($grossToday - $discountToday, 2);

            $receptionQueue = Queue::with([
                    'appointment.patient',
                    'appointment.doctor',
                    'appointment.services',
                ])
                ->whereDate('queue_datetime', $today)
                ->where('queue_type', 'consultation')
                ->orderBy('priority_level')
                ->orderBy('queue_number')
                ->get();

            $now = now();
            $dayKey = strtolower($now->format('D'));
            $time = $now->format('H:i:s');

            $todayDoctorSchedules = DoctorSchedule::query()
                ->with(['doctor'])
                ->where('day_of_week', $dayKey)
                ->where('is_available', true)
                ->orderBy('start_time')
                ->get();

            $activeDoctorSchedules = $todayDoctorSchedules
                ->filter(function (DoctorSchedule $schedule) use ($time) {
                    return $schedule->start_time <= $time && $schedule->end_time >= $time;
                })
                ->values();

            $receptionDoctorSlots = $activeDoctorSchedules
                ->groupBy('doctor_id')
                ->map(function ($group) {
                    return $group->sortBy('start_time')->first();
                })
                ->filter()
                ->values();

            $receptionAppointments = Appointment::with(['patient', 'doctor'])
                ->whereDate('appointment_datetime', $today)
                ->orderBy('appointment_datetime')
                ->get();

            $data['receptionMetrics'] = [
                'newRegistrationsToday' => $newRegistrationsToday,
                'appointmentsToday' => $appointmentsToday,
                'walkInsToday' => $walkInsToday,
                'pendingQueueRequests' => $pendingQueueRequests,
                'waitingCount' => $waitingCount,
                'currentQueueCount' => $currentQueueCount,
                'transactionsToday' => $transactionsToday,
                'grossToday' => $grossToday,
                'discountToday' => $discountToday,
            ];

            $data['receptionQueue'] = $receptionQueue;
            $data['receptionAppointments'] = $receptionAppointments;
            $data['receptionDoctorSlots'] = $receptionDoctorSlots;
        } elseif ($role === 'triage_staff') {
            $today = now()->toDateString();

            $data['triageMetrics'] = [
                'newRegistrationsToday' => User::where('role', 'patient')
                    ->whereDate('created_at', $today)
                    ->count(),
                'totalPatients' => User::where('role', 'patient')->count(),
            ];
        } elseif ($role === 'patient') {
            $data['patientDashboard'] = true;
        }

        return view('dashviews.main', $data);
    }

    
    public function data(Request $request)
{
  
    $user = $request->user();
    if ($user) {
        Auth::guard('web')->login($user);
    }

  
    $canonical = fn (string $r): string => in_array($r, ['laboratory', 'laboratory_personnel'], true) ? 'laboratory' : $r;
    $authRole = $user ? $canonical(strtolower((string) $user->role)) : '';
    $requestedRole = $canonical(strtolower((string) $request->query('role', $user ? $authRole : 'admin')));

    if ($user && $requestedRole !== $authRole) {
        return response()->json(['ok' => false, 'message' => 'You are not allowed to load this dashboard.'], 403);
    }

    $role = $user ? $authRole : $requestedRole;
    if (!in_array($role, ['admin', 'doctor', 'receptionist', 'patient', 'laboratory', 'laboratory_personnel', 'triage_staff'], true)) {
        return response()->json(['ok' => false, 'message' => 'Invalid role.'], 422);
    }

    if ($role === 'admin') {
        return response()->json(['ok' => true, 'data' => $this->adminData(
            (string) $request->query('section', 'overview'),
            $request->query('report_start_date'),
            $request->query('report_end_date'),
            $request->query('chart_type'),
            $request->query('chart_month'),
            $request->query('chart_start'),
            $request->query('chart_end'),
            $request->query('chart_year')
        )]);
    }

    if ($role === 'receptionist') {
        return response()->json(['ok' => true, 'data' => $this->receptionistData((string) $request->query('section', 'overview'))]);
    }

    if ($role === 'triage_staff') {
        return response()->json(['ok' => true, 'data' => $this->triageData((string) $request->query('section', 'overview'))]);
    }

    if ($role === 'doctor') {
        if ($user && strtolower((string) $user->role) === 'doctor') {
            // A doctor always loads their own data, regardless of query params.
            $doctorId = (int) $user->user_id;
        } else {
            $doctorId = $request->query('doctor_id') ? (int) $request->query('doctor_id') : null;
            if (!$doctorId) {
                $publicUserKey = $request->query('user_uuid') ?: $request->query('user_id');
                if ($publicUserKey) {
                    $target = User::findByPublicIdentifier($publicUserKey);
                    $doctorId = $target ? (int) $target->user_id : null;
                }
            }
        }
        return response()->json(['ok' => true, 'data' => $this->doctorData((string) $request->query('section', 'overview'), $doctorId)]);
    }

    // =============gi dugang nako ni Laboratory ================ //
    if ($role === 'laboratory' || $role === 'laboratory_personnel') {
        return response()->json([
            'ok' => true,
            'data' => app(LabController::class)->sectionData(
                (string) $request->query('section', 'overview'),
                $request
            ),
        ]);
    }

    return response()->json(['ok' => true, 'data' => []]);
}

    /**
     * Section-aware dynamic data for the doctor role.
     */
    private function doctorData(?string $section, ?int $doctorId): array
    {
        $today = now()->toDateString();

        $metrics = function () use ($today, $doctorId) {
            $appointmentsToday = Appointment::whereDate('appointment_datetime', $today)
                ->when($doctorId, function ($q) use ($doctorId) {
                    $q->where('doctor_id', $doctorId);
                })
                ->count();

            $todayQueue = Queue::with(['appointment'])
                ->whereDate('queue_datetime', $today)
                ->where('queue_type', 'consultation')
                ->when($doctorId, function ($q) use ($doctorId) {
                    $q->whereHas('appointment', function ($sub) use ($doctorId) {
                        $sub->where('doctor_id', $doctorId);
                    });
                })
                ->get();

            $activeQueueCount = $todayQueue->filter(function ($row) {
                return in_array($row->status, ['waiting', 'serving'], true);
            })->count();

            $completedToday = Appointment::whereDate('appointment_datetime', $today)
                ->where('status', 'completed')
                ->when($doctorId, function ($q) use ($doctorId) {
                    $q->where('doctor_id', $doctorId);
                })
                ->count();

            return [
                'appointmentsToday' => $appointmentsToday,
                'queueToday' => $activeQueueCount,
                'completedToday' => $completedToday,
            ];
        };

        $todayAppointments = function () use ($today, $doctorId) {
            return Appointment::with(['patient', 'doctor', 'queue', 'transaction', 'services'])
                ->whereDate('appointment_datetime', $today)
                ->when($doctorId, function ($q) use ($doctorId) {
                    $q->where('doctor_id', $doctorId);
                })
                ->orderByDesc('appointment_datetime')
                ->get()
                ->map(function ($a) {
                    $patient = optional($a->patient);
                    $queue = optional($a->queue);
                    return [
                        'appointment_id' => $a->appointment_id,
                        'appointment_datetime' => optional($a->appointment_datetime)->format('Y-m-d H:i'),
                        'appointment_type' => $a->appointment_type,
                        'status' => $a->status,
                        'reason_for_visit' => $a->reason_for_visit,
                        'patient' => [
                            'user_id' => $patient->user_id ?? null,
                            'firstname' => $patient->firstname ?? null,
                            'middlename' => $patient->middlename ?? null,
                            'lastname' => $patient->lastname ?? null,
                            'email' => $patient->email ?? null,
                            'contact_no' => $patient->contact_no ?? ($patient->contact_number ?? null),
                            'sex' => $patient->sex ?? null,
                            'birthdate' => optional($patient->birthdate)->format('Y-m-d'),
                            'address' => $patient->address ?? null,
                        ],
                        'queue' => [
                            'status' => $queue->status ?? null,
                            'queue_code' => $queue->queue_code ?? null,
                        ],
                        'services' => collect($a->services ?? [])->map(function ($s) {
                            return [
                                'name' => $s->name ?? null,
                                'service_name' => $s->service_name ?? null,
                                'service_id' => $s->service_id ?? null,
                            ];
                        })->values(),
                    ];
                })
                ->values()
                ->all();
        };

        $queueRows = function (string $statusFilter) use ($today, $doctorId) {
            $queueItems = Queue::with(['appointment.patient'])
                ->whereDate('queue_datetime', $today)
                ->where('queue_type', 'consultation')
                ->when($doctorId, function ($q) use ($doctorId) {
                    $q->whereHas('appointment', function ($sub) use ($doctorId) {
                        $sub->where('doctor_id', $doctorId);
                    });
                })
                ->get();

            $rows = $statusFilter === 'on_hold'
                ? $queueItems->filter(function ($q) {
                    return strtolower((string) ($q->status ?? '')) === 'on_hold';
                })
                : $queueItems->reject(function ($q) {
                    return strtolower((string) ($q->status ?? '')) === 'on_hold';
                });

            return $rows->sortBy(function ($q) {
                $status = strtolower((string) ($q->status ?? ''));
                $rank = match ($status) {
                    'serving' => 1,
                    'waiting', 'skipped' => 3,
                    'awaiting_payment' => 4,
                    'done' => 5,
                    'on_hold' => 2,
                    default => 6,
                };
                $priority = (int) ($q->priority_level ?? 5);
                $number = (int) ($q->queue_number ?? 999999);
                return str_pad((string) $rank, 6, '0', STR_PAD_LEFT) . '-' . str_pad((string) $priority, 6, '0', STR_PAD_LEFT) . '-' . str_pad((string) $number, 6, '0', STR_PAD_LEFT);
            })->map(function ($q) {
                $patient = optional(optional($q->appointment)->patient);
                $patientParts = array_filter([
                    $patient->firstname ?? null,
                    $patient->middlename ?? null,
                    $patient->lastname ?? null,
                ], function ($v) {
                    return (string) $v !== '';
                });
                $patientName = trim(implode(' ', $patientParts));
                if ($patientName === '') {
                    $patientName = $patient->email ?? ('Patient #' . (optional($q->appointment)->patient_id ?? ''));
                }
                return [
                    'queue_id' => $q->queue_id,
                    'queue_code' => $q->queue_code,
                    'queue_number' => $q->queue_number,
                    'status' => $q->status,
                    'queue_datetime' => optional($q->queue_datetime)->format('Y-m-d H:i'),
                    'patient_name' => $patientName,
                ];
            })->values()->all();
        };

        switch ($section) {
            case 'overview':
            default:
                return [
                    'metrics' => $metrics(),
                    'todayAppointments' => $todayAppointments(),
                    'activeQueue' => $queueRows('active'),
                    'onHoldQueue' => $queueRows('on_hold'),
                ];
        }
    }

    /**
     * Section-aware dynamic data for the receptionist role.
     */
    private function receptionistData(?string $section): array
    {
        $today = now()->toDateString();

        $metrics = function () use ($today) {
            $pendingQueueRequests = Appointment::query()
                ->where('status', 'pending')
                ->whereDate('created_at', $today)
                ->where(function ($q) {
                    $q->where('appointment_type', 'scheduled')
                        ->orWhere(function ($inner) {
                            $inner->where('appointment_type', 'walk_in')
                                ->whereNull('created_by');
                        });
                })
                ->count();

            return [
                'newRegistrationsToday' => User::where('role', 'patient')
                    ->whereDate('created_at', $today)
                    ->count(),
                'appointmentsToday' => Appointment::whereDate('appointment_datetime', $today)->count(),
                'walkInsToday' => Appointment::whereDate('appointment_datetime', $today)
                    ->where('appointment_type', 'walk_in')
                    ->count(),
                'pendingQueueRequests' => $pendingQueueRequests,
                'waitingCount' => Queue::whereDate('queue_datetime', $today)
                    ->where('queue_type', 'consultation')
                    ->where('status', 'waiting')
                    ->count(),
                'currentQueueCount' => Queue::whereDate('queue_datetime', $today)
                    ->where('queue_type', 'consultation')
                    ->whereIn('status', ['waiting', 'serving'])
                    ->count(),
                'transactionsToday' => (float) Transaction::whereDate('transaction_datetime', $today)
                    ->where('payment_status', 'paid')
                    ->sum('amount'),
            ];
        };

        $doctorSlots = function () {
            $now = now();
            $dayKey = strtolower($now->format('D'));
            $time = $now->format('H:i:s');

            $todayDoctorSchedules = DoctorSchedule::query()
                ->with(['doctor'])
                ->where('day_of_week', $dayKey)
                ->where('is_available', true)
                ->orderBy('start_time')
                ->get();

            $activeDoctorSchedules = $todayDoctorSchedules
                ->filter(function (DoctorSchedule $schedule) use ($time) {
                    return $schedule->start_time <= $time && $schedule->end_time >= $time;
                })
                ->values();

            return $activeDoctorSchedules
                ->groupBy('doctor_id')
                ->map(function ($group) {
                    return $group->sortBy('start_time')->first();
                })
                ->filter()
                ->values()
                ->map(function ($slot) {
                    $doctor = optional($slot)->doctor;
                    return [
                        'doctor_id' => (int) ($slot->doctor_id ?? 0),
                        'doctor_name' => (string) (
                            optional(optional($doctor)->personalInformation)->full_name
                            ?? $slot->doctor_name
                            ?? 'Doctor'
                        ),
                        'doctor_designation' => (string) (
                            optional($doctor)->designation
                            ?? $slot->doctor_designation
                            ?? ''
                        ),
                        'slot_start' => optional($slot)->start_time,
                        'slot_end' => optional($slot)->end_time,
                    ];
                })
                ->filter(function ($slot) {
                    return $slot['doctor_id'] > 0;
                })
                ->values()
                ->all();
        };

        switch ($section) {
            case 'overview':
            default:
                return [
                    'metrics' => $metrics(),
                    'doctorSlots' => $doctorSlots(),
                ];
        }
    }

    /**
     * Section-aware dynamic data for the triage staff role.
     */
    private function triageData(?string $section): array
    {
        $today = now()->toDateString();

        $metrics = [
            'newRegistrationsToday' => User::where('role', 'patient')
                ->whereDate('created_at', $today)
                ->count(),
            'totalPatients' => User::where('role', 'patient')->count(),
        ];

        switch ($section) {
            case 'overview':
            default:
                return ['metrics' => $metrics];
        }
    }

    /**
     * How many rows each Statistics ranking list shows.
     */
    private const STATISTICS_TOP = 6;

    /** How many patients the "most visits" chart ranks. */
    private const STATISTICS_TOP_VISITS = 10;

    /**
     * Statistics section payload.
     *
     * Shared by show() (server render) and adminData() (SPA refresh) so the two
     * paths can never disagree about what the section is showing.
     */
    private function statisticsData(): array
    {
       
        $serviceCounts = AppointmentService::query()
            ->join('services', 'services.service_id', '=', 'appointment_services.service_id')
            ->join('appointments', 'appointments.appointment_id', '=', 'appointment_services.appointment_id')
            ->whereNull('appointments.deleted_at')
            ->whereNotNull('services.service_name')
            ->where('appointment_services.status', '!=', 'cancelled')
            ->selectRaw('services.service_name as label, COUNT(*) as total_count')
            ->groupBy('services.service_name')
            ->orderByDesc('total_count')
            ->get();

       
        $reasonCounts = [];
        $otherReasons = 0;

        Appointment::query()
            ->select('appointment_id', 'reason_for_visit')
            ->whereNotNull('reason_for_visit')
            ->whereNotIn('status', ['cancelled', 'no_show'])
            ->get()
            ->each(function ($appointment) use (&$reasonCounts, &$otherReasons) {
                $reason = trim((string) $appointment->reason_for_visit);
                if ($reason === '') {
                    return;
                }

                $bucket = ReasonBuckets::bucket($reason);
                if ($bucket === null) {
                    $otherReasons++;

                    return;
                }

                $reasonCounts[$bucket] = ($reasonCounts[$bucket] ?? 0) + 1;
            });

        if ($otherReasons > 0) {
            $reasonCounts['Other'] = $otherReasons;
        }

        $reasonCounts = collect($reasonCounts)
            ->map(fn ($count, $label) => (object) ['label' => $label, 'total_count' => $count])
            ->sortByDesc('total_count')
            ->values();

       
        $medicineCounts = DB::table('prescription_items as pi')
            ->join('prescriptions as p', 'p.prescription_id', '=', 'pi.prescription_id')
            ->join('medicines as m', 'm.medicine_id', '=', 'pi.medicine_id')
            ->whereNull('p.deleted_at')
            ->selectRaw('m.generic_name as label, COUNT(*) as total_count')
            ->groupBy('m.medicine_id', 'm.generic_name')
            ->orderByDesc('total_count')
            ->get();

      
        $servedStart = now()->subMonths(11)->startOfMonth();

        $servedRows = Appointment::query()
            ->selectRaw("DATE_FORMAT(appointment_datetime, '%Y-%m') as month_key, COUNT(DISTINCT patient_id) as patient_count")
            ->whereNotNull('appointment_datetime')
            ->where('appointment_datetime', '>=', $servedStart)
            ->whereIn('status', Appointment::SERVED_STATUSES)
            ->groupBy(DB::raw("DATE_FORMAT(appointment_datetime, '%Y-%m')"))
            ->get()
            ->keyBy('month_key');

        $servedLabels = [];
        $servedValues = [];
        for ($cursor = $servedStart->copy(); $cursor->lte(now()); $cursor->addMonth()) {
            $key = $cursor->format('Y-m');
            $servedLabels[] = $key;
            $servedValues[] = (int) ($servedRows[$key]->patient_count ?? 0);
        }

        // "name => count" collections collapse to the {label, total} rows both the
        // Blade @forelse and the JS renderer expect.
        $rank = fn ($rows) => $rows->map(fn ($row) => [
            'label' => (string) $row->label,
            'total' => (int) $row->total_count,
        ])->values();

        // ── Patients with the most visits ───────────────────────────────────
        // Same served-appointment filter as above, so "visit" means the same
        // thing in both charts. Patient names are encrypted, so the ranking is
        // counted in SQL and the names are resolved in PHP.
        $visitRows = Appointment::query()
            ->selectRaw('patient_id, COUNT(*) as visit_count')
            ->whereNotNull('patient_id')
            ->whereIn('status', Appointment::SERVED_STATUSES)
            ->groupBy('patient_id')
            ->orderByDesc('visit_count')
            ->orderBy('patient_id')
            ->limit(self::STATISTICS_TOP_VISITS)
            ->get();

        $visitPatients = User::query()
            ->whereIn('user_id', $visitRows->pluck('patient_id')->all())
            ->get()
            ->keyBy('user_id');

        $topVisitPatients = $visitRows->map(function ($row) use ($visitPatients) {
            $patient = $visitPatients->get($row->patient_id);
            $name = $patient ? trim((string) $patient->personal_information->full_name) : '';

            return [
                'label' => $name !== '' ? $name : 'Patient #'.$row->patient_id,
                'total' => (int) $row->visit_count,
                'patient_id' => (int) $row->patient_id,
            ];
        })->values()->all();

        $serviceRanking = $rank($serviceCounts);
        $medicineRanking = $rank($medicineCounts);

        // ── Where patients live ─────────────────────────────────────────────
        // from_opol splits the registry into "in Opol" and "outside Opol". The
        // recent lists feed the drill-down preview on the Statistics page.
        $residencyQuery = fn (bool $inOpol) => User::query()
            ->where('role', 'patient')
            ->when(
                $inOpol,
                fn (Builder $q) => $q->where('from_opol', true),
                fn (Builder $q) => $q->where(function (Builder $inner) {
                    $inner->where('from_opol', false)->orWhereNull('from_opol');
                })
            );

        $recentResidents = function (bool $inOpol) use ($residencyQuery): array {
            return $residencyQuery($inOpol)
                ->orderByDesc('created_at')
                ->orderByDesc('user_id')
                ->limit(5)
                ->get()
                ->map(fn (User $patient) => [
                    'name' => (string) $patient->personal_information->full_name,
                    'place' => (string) ($patient->barangay_name ?? ''),
                    'created_at' => optional($patient->created_at)->toIso8601String(),
                ])->values()->all();
        };

        return [
            'barangayDistribution' => Barangay::patientDistribution()->values()->all(),
            'residency' => [
                'opol' => (int) $residencyQuery(true)->count(),
                'outside' => (int) $residencyQuery(false)->count(),
                'recentOpol' => $recentResidents(true),
                'recentOutside' => $recentResidents(false),
            ],
            'topServices' => $serviceRanking->take(self::STATISTICS_TOP)->all(),
            'servicesTotal' => $serviceRanking->sum('total'),
            'topReasons' => $rank($reasonCounts)->take(self::STATISTICS_TOP)->all(),
            'topMedicines' => $medicineRanking->take(self::STATISTICS_TOP)->all(),
            'medicinesTotal' => $medicineRanking->sum('total'),
            'medicinesDistinct' => $medicineRanking->count(),
            'patientsServedPerMonth' => [
                'labels' => $servedLabels,
                'values' => $servedValues,
            ],
            'topVisits' => $topVisitPatients,
        ];
    }

    /**
     * Printable geographic statistics report for a chosen date or date range.
     *
     *
     *
     * Admin only: the Statistics section itself is admin-only.
     */
    public function printStatisticsReport(Request $request)
    {
        $currentUser = $request->user();
        if (! $currentUser || strtolower((string) $currentUser->role) !== 'admin') {
            abort(403);
        }

        $data = $request->validate([
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date'],
            'scope' => ['nullable', 'in:all,opol,outside,barangay'],
            'barangay_id' => ['nullable', 'integer', 'min:1'],
        ]);

        // Report coverage: everyone, the Opol residents, the patients outside
        // Opol, or one barangay. A barangay scope without a barangay falls back
        // to the whole clinic rather than printing an empty report.
        $scope = (string) ($data['scope'] ?? 'all');
        $barangayId = ! empty($data['barangay_id']) ? (int) $data['barangay_id'] : null;
        if ($scope !== 'barangay') {
            $barangayId = null;
        } elseif ($barangayId === null) {
            $scope = 'all';
        }

        $start = ! empty($data['start_date'])
            ? Carbon::parse($data['start_date'])->startOfDay()
            : now()->startOfDay();
        $end = ! empty($data['end_date'])
            ? Carbon::parse($data['end_date'])->endOfDay()
            : $start->copy()->endOfDay();

        // A backwards range is a typo, not an error worth refusing a report for:
        // the two dates are swapped and the report still covers exactly the days
        // the user picked.
        if ($start->gt($end)) {
            [$start, $end] = [$end->copy()->startOfDay(), $start->copy()->endOfDay()];
        }

        $generatedBy = trim(implode(' ', array_filter([
            $currentUser->firstname ?? null,
            $currentUser->middlename ?? null,
            $currentUser->lastname ?? null,
        ], fn ($value) => trim((string) $value) !== '')));

        $scopeLabel = match ($scope) {
            'opol' => 'Patients in Opol only',
            'outside' => 'Patients outside Opol only',
            'barangay' => 'Barangay: '.(Barangay::nameFor($barangayId) ?? 'Selected barangay'),
            default => 'All patients',
        };

        $distribution = Barangay::patientDistribution($start, $end, $scope, $barangayId)->values();
        if ($scope === 'barangay') {
            // Only the chosen barangay belongs in the printed table.
            $distribution = $distribution
                ->filter(fn (array $row): bool => (int) ($row['barangay_id'] ?? 0) === $barangayId)
                ->values();
        }

        return response()->view('print.geo_statistics_reports', [
            'clinicName' => 'OPOL PRIMARY HEALTHCARE CLINIC',
            'embedded' => $request->boolean('embed'),
            'reportPeriodLabel' => $start->isSameDay($end)
                ? $start->format('F j, Y')
                : $start->format('F j, Y').' - '.$end->format('F j, Y'),
            'reportScope' => $scope,
            'reportScopeLabel' => $scopeLabel,
            'scopeServedTotal' => Barangay::servedPatientCount($start, $end, $scope, $barangayId),
            'generatedOn' => now(),
            'generatedBy' => $generatedBy !== '' ? $generatedBy : 'Administrator',
            'barangayDistribution' => $distribution->all(),
            'patientsServedPerMonth' => $this->servedPerMonth($start, $end, $scope, $barangayId),
        ]);
    }

    /**
     * Distinct patients served in each month the period touches, oldest first,
     * zero-filled so a quiet month still prints a row.

     *
     * @return array{labels: list<string>, values: list<int>}
     */
    private function servedPerMonth(Carbon $start, Carbon $end, string $scope = 'all', ?int $barangayId = null): array
    {
        $rows = Appointment::query()
            // The residency / barangay filters live on the patient record, so
            // the scope has to join users the same way the distributions do.
            ->join('users', 'users.user_id', '=', 'appointments.patient_id')
            ->whereNull('users.deleted_at')
            ->where('users.role', 'patient')
            ->when($scope === 'opol', fn (Builder $q) => $q->where('users.from_opol', true))
            ->when($scope === 'outside', fn (Builder $q) => $q->where(function (Builder $inner) {
                $inner->where('users.from_opol', false)->orWhereNull('users.from_opol');
            }))
            ->when($scope === 'barangay' && $barangayId !== null, fn (Builder $q) => $q->where('users.barangay_id', $barangayId))
            ->selectRaw("DATE_FORMAT(appointments.appointment_datetime, '%Y-%m') as month_key, COUNT(DISTINCT appointments.patient_id) as patient_count")
            ->whereNotNull('appointments.appointment_datetime')
            ->whereBetween('appointments.appointment_datetime', [$start, $end])
            ->whereIn('appointments.status', Appointment::SERVED_STATUSES)
            ->groupBy(DB::raw("DATE_FORMAT(appointments.appointment_datetime, '%Y-%m')"))
            ->get()
            ->keyBy('month_key');

        $labels = [];
        $values = [];

        for ($cursor = $start->copy()->startOfMonth(); $cursor->lte($end); $cursor->addMonth()) {
            $key = $cursor->format('Y-m');
            $labels[] = $key;
            $values[] = (int) ($rows[$key]->patient_count ?? 0);
        }

        return ['labels' => $labels, 'values' => $values];
    }

    /**
     * Audit trail for a single account - the Activity Logs tab in the profile
     * viewer.
     *
     */
    public function activityLogs(Request $request)
    {
        $actor = $request->user();
        if (! $actor) {
            abort(401);
        }

        $data = $request->validate([
            'user_id' => ['nullable', 'integer', 'exists:users,user_id'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
            'action' => ['nullable', 'string', 'max:100'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
        ]);

        $userId = (int) ($data['user_id'] ?? $actor->user_id);
        $actorId = (int) $actor->user_id;
        $actorIsAdmin = strtolower((string) $actor->role) === 'admin';

        if (! $actorIsAdmin && $userId !== $actorId) {
            abort(403);
        }
        $perPage = (int) ($data['per_page'] ?? 15);
        $perPage = max(1, min(100, $perPage));

        $query = LogEntry::with('user')->where('user_id', $userId);

        if (! empty($data['action'])) {
            $query->where('action', 'like', '%' . $data['action'] . '%');
        }
        if (! empty($data['from'])) {
            $query->where('created_at', '>=', Carbon::parse($data['from'])->startOfDay());
        }
        if (! empty($data['to'])) {
            $query->where('created_at', '<=', Carbon::parse($data['to'])->endOfDay());
        }

        $logs = $query->orderByDesc('created_at')->orderByDesc('log_id')->paginate($perPage);

        $rows = $logs->getCollection()->map(function (LogEntry $log) {
            $user = $log->user;
            $details = $log->details ? json_decode($log->details, true) : null;

            return [
                'log_id' => (int) $log->log_id,
                'action' => (string) $log->action,
                'table_name' => $log->table_name,
                'record_id' => $log->record_id !== null ? (int) $log->record_id : null,
                'created_at' => optional($log->created_at)->format('Y-m-d H:i'),
                'details' => is_array($details) ? $details : null,
                'actor' => $this->logUserPayload($user),
            ];
        })->all();

        // One extra query per page turns "users #12" into the account it names.
        $logs->setCollection(collect($this->attachLogUsers($rows)));

        return $logs;
    }

    /**
     * The account a log row points at, for a whole page of rows, in two queries.
     *
     * A record is often a person: `users` for account actions, `patients` for
     * record-access entries - patients live in `users`, so a patient id IS a
     * user id. `details.email` (login attempts store the address they tried)
     * is resolved too, so the audit details can link an address to its profile.
     */
    private function attachLogUsers(array $rows): array
    {
        $recordIds = [];
        $emails = [];

        foreach ($rows as $row) {
            $table = strtolower((string) ($row['table_name'] ?? ''));
            if (in_array($table, ['users', 'patients'], true) && ! empty($row['record_id'])) {
                $recordIds[] = (int) $row['record_id'];
            }
            $email = is_array($row['details'] ?? null) ? ($row['details']['email'] ?? null) : null;
            if (is_string($email) && $email !== '') {
                $emails[] = $email;
            }
        }

        $byId = [];
        if ($recordIds) {
            foreach (User::whereIn('user_id', array_values(array_unique($recordIds)))->get() as $user) {
                $byId[(int) $user->user_id] = $user;
            }
        }

        $byEmail = [];
        if ($emails) {
            foreach (User::whereIn('email', array_values(array_unique($emails)))->get() as $user) {
                $byEmail[strtolower((string) $user->email)] = $user;
            }
        }

        foreach ($rows as &$row) {
            $table = strtolower((string) ($row['table_name'] ?? ''));
            $recordUser = (in_array($table, ['users', 'patients'], true) && ! empty($row['record_id']))
                ? ($byId[(int) $row['record_id']] ?? null)
                : null;
            $row['record_user'] = $this->logUserPayload($recordUser);

            $email = is_array($row['details'] ?? null) ? ($row['details']['email'] ?? null) : null;
            $row['details_user'] = (is_string($email) && $email !== '')
                ? $this->logUserPayload($byEmail[strtolower($email)] ?? null)
                : null;
        }
        unset($row);

        return $rows;
    }

    /**
     * Only the fields a log list needs to render (and re-open) an account link:
     * clicking fetches the full record by id, so the rest would just bloat every
     * row's markup.
     */
    private function logUserPayload(?User $user): ?array
    {
        if (! $user) {
            return null;
        }

        return [
            'user_id' => (int) $user->user_id,
            'firstname' => $user->firstname,
            'middlename' => $user->middlename,
            'lastname' => $user->lastname,
            'email' => $user->email,
            'role' => $user->role,
        ];
    }

    /**
     * Section-aware dynamic data for the admin role.
     */
    private function adminData(?string $section, $reportStartDate = null, $reportEndDate = null, $chartType = null, $chartMonth = null, $chartStart = null, $chartEnd = null, $chartYear = null): array
    {
        $today = now()->toDateString();
        $startOfMonth = now()->startOfMonth()->toDateString();

        $metrics = function () use ($today, $startOfMonth) {
            return [
                'patientCount' => User::where('role', 'patient')->count(),
                'doctorCount' => User::where('role', 'doctor')->count(),
                'pendingVerificationsCount' => PatientVerification::where('status', 'pending')->count(),
                'recentLogsCount' => LogEntry::count(),
                'appointmentsToday' => Appointment::whereDate('appointment_datetime', $today)->count(),
                // Revenue is cash actually received, so a waived discount is not
                // income: net = amount - discount_amount. The discount totals are
                // reported separately so the report can show what was waived.
                'revenueToday' => round((float) Transaction::whereDate('transaction_datetime', $today)
                    ->where('payment_status', 'paid')
                    ->sum(DB::raw('amount - discount_amount')), 2),
                'grossToday' => round((float) Transaction::whereDate('transaction_datetime', $today)
                    ->where('payment_status', 'paid')
                    ->sum('amount'), 2),
                'discountToday' => round((float) Transaction::whereDate('transaction_datetime', $today)
                    ->where('payment_status', 'paid')
                    ->sum('discount_amount'), 2),
                'revenueThisMonth' => round((float) Transaction::whereBetween('transaction_datetime', [$startOfMonth, now()])
                    ->where('payment_status', 'paid')
                    ->sum(DB::raw('amount - discount_amount')), 2),
                'discountThisMonth' => round((float) Transaction::whereBetween('transaction_datetime', [$startOfMonth, now()])
                    ->where('payment_status', 'paid')
                    ->sum('discount_amount'), 2),
            ];
        };

        $logs = function (string $kind) {
            $query = LogEntry::with('user');
            if ($kind === 'access') {
                $query->where('action', 'like', 'access_%');
            } elseif ($kind === 'treasury') {
                // Every correction/invalidation the treasury module writes, kept
                // on its own tab so it cannot be buried by routine activity.
                $query->where(function ($q) {
                    $q->where('action', 'like', 'treasury_%')
                        ->orWhere('table_name', 'treasury_records');
                });
            } else {
                $query->where('action', 'not like', 'access_%');
            }
            $rows = $query->latest('created_at')->limit(60)->get()->map(function ($log) {
                $details = $log->details ? json_decode($log->details, true) : null;

                return [
                    'created_at' => optional($log->created_at)->format('Y-m-d H:i'),
                    'user_email' => $log->user ? $log->user->email : null,
                    // The audit view links the user column to that account's
                    // profile, which needs the id and role.
                    'user_id' => $log->user ? (int) $log->user->user_id : null,
                    'user_role' => $log->user ? $log->user->role : null,
                    'action' => $log->action,
                    'table_name' => $log->table_name,
                    'record_id' => $log->record_id,
                    // Drives the "See details" panel for non-account records.
                    'details' => is_array($details) ? $details : null,
                ];
            })->values()->all();

            return $this->attachLogUsers($rows);
        };

        $charts = function () {
            $appointmentsChartStart = now()->subDays(13)->startOfDay();
            $revenueChartStart = now()->subMonths(11)->startOfMonth();

            $appointmentsCounts = Appointment::query()
                ->selectRaw('DATE(appointment_datetime) as day, COUNT(*) as total_count')
                ->whereNotNull('appointment_datetime')
                ->where('appointment_datetime', '>=', $appointmentsChartStart)
                ->groupBy(DB::raw('DATE(appointment_datetime)'))
                ->orderBy('day')
                ->get()
                ->keyBy('day');

            $appointmentLabels = [];
            $appointmentValues = [];
            for ($cursor = $appointmentsChartStart->copy(); $cursor->lte(now()); $cursor->addDay()) {
                $key = $cursor->toDateString();
                $appointmentLabels[] = $key;
                $appointmentValues[] = (int) (($appointmentsCounts[$key]->total_count ?? 0));
            }

            $revenueRows = Transaction::query()
                ->selectRaw("DATE_FORMAT(transaction_datetime, '%Y-%m') as month_key, SUM(amount) as total_amount")
                ->whereNotNull('transaction_datetime')
                ->where('transaction_datetime', '>=', $revenueChartStart)
                ->where('payment_status', 'paid')
                ->groupBy(DB::raw("DATE_FORMAT(transaction_datetime, '%Y-%m')"))
                ->orderBy('month_key')
                ->get()
                ->keyBy('month_key');

            $revenueLabels = [];
            $revenueValues = [];
            for ($cursor = $revenueChartStart->copy(); $cursor->lte(now()); $cursor->addMonth()) {
                $key = $cursor->format('Y-m');
                $revenueLabels[] = $key;
                $revenueValues[] = (float) (($revenueRows[$key]->total_amount ?? 0));
            }

            return [
                'appointmentsPerDay' => ['labels' => $appointmentLabels, 'values' => $appointmentValues],
                'revenuePerMonth' => ['labels' => $revenueLabels, 'values' => $revenueValues],
            ];
        };

        $recentUsers = function () {
            return User::withCount('children')->latest('user_id')->limit(100)->get()->map(function ($u) {
                return [
                    'user_id' => $u->user_id,
                    'email' => $u->email,
                    'firstname' => $u->firstname,
                    'middlename' => $u->middlename,
                    'lastname' => $u->lastname,
                    'contact_number' => $u->contact_number,
                    'role' => $u->role,
                    'status' => $u->status ?? 'active',
                    'created_at' => optional($u->created_at)->format('Y-m-d'),
                    'created_ts' => optional($u->created_at)->timestamp ?? 0,
                    'children_count' => (int) ($u->children_count ?? 0),
                ];
            })->values();
        };

        switch ($section) {
            case 'statistics':
                return $this->statisticsData();
            case 'user-management':
                return [
                    'recentUsers' => $recentUsers(),
                    // The table above is fed from the capped recentUsers list while
                    // the stat cards count every account, so the view has to be
                    // able to say when it is only showing part of the set.
                    'usersListCap' => 100,
                    // Accounts stat cards. "Newly registered" is scoped to today,
                    // so it drops back to 0 on its own each day.
                    'userStats' => [
                        'newToday' => (int) User::where('created_at', '>=', now()->startOfDay())->count(),
                        'inactive' => (int) User::where('status', 'inactive')->count(),
                        'active' => (int) User::where('status', 'active')->count(),
                        'suspended' => (int) User::where('status', 'suspended')->count(),
                        'total' => (int) User::count(),
                        // Lets the Manage Users screen disable "Suspend" on the
                        // last administrator instead of only failing server-side.
                        'adminsActive' => (int) User::where('role', 'admin')->where('status', 'active')->count(),
                    ],
                ];
            case 'reports':
                return [
                    'metrics' => $this->reportMetrics($reportStartDate, $reportEndDate),
                ];
            case 'logs':
                return [
                    'recentAuditLogs' => $logs('audit'),
                    'recentTreasuryLogs' => $logs('treasury'),
                    'recentAccessLogs' => $logs('access'),
                ];
            case 'chart':
                return $this->chartData($chartType, $chartMonth, $chartStart, $chartEnd, $chartYear);
            case 'overview':
            default:
                return [
                    'metrics' => $metrics(),
                    'charts' => $charts(),
                    'recentAuditLogs' => $logs('audit'),
                ];
        }
    }

    /**
     * Report-section metrics, scoped to an optional date range.
     *
     * The reports screen has its own From/To date picker at the top of the main
     * card. When a range is supplied the appointment status cards and the income
     * figures read within those bounds (inclusive); otherwise they fall back to
     * the current day, mirroring the "today" metrics elsewhere. Income is cash
     * actually received, so it nets out any waived discount the same way the
     * overview metrics do.
     */
    private function reportMetrics($startDate = null, $endDate = null): array
    {
        $start = $startDate ? Carbon::parse($startDate)->startOfDay() : now()->startOfDay();
        $end = $endDate ? Carbon::parse($endDate)->endOfDay() : now()->endOfDay();

        $apptsInRange = Appointment::query()
            ->whereNotNull('appointment_datetime')
            ->whereBetween('appointment_datetime', [$start, $end]);

        $appointmentStatuses = (clone $apptsInRange)
            ->select('status')
            ->get()
            ->pluck('status')
            ->map(fn ($status) => strtolower((string) $status));

        $paidInRange = Transaction::query()
            ->whereNotNull('transaction_datetime')
            ->whereBetween('transaction_datetime', [$start, $end])
            ->where('payment_status', 'paid');

        return [
            'patientCount' => User::where('role', 'patient')->count(),
            'doctorCount' => User::where('role', 'doctor')->count(),
            'pendingVerificationsCount' => PatientVerification::where('status', 'pending')->count(),
            'recentLogsCount' => LogEntry::count(),
            'appointmentTotal' => (clone $apptsInRange)->count(),
            'appointmentCompleted' => $appointmentStatuses->filter(fn ($s) => $s === 'completed')->count(),
            'appointmentNoShow' => $appointmentStatuses->filter(fn ($s) => $s === 'no_show')->count(),
            'appointmentCancelled' => $appointmentStatuses->filter(fn ($s) => $s === 'cancelled')->count(),
            'revenue' => round((float) (clone $paidInRange)->sum(DB::raw('amount - discount_amount')), 2),
            'gross' => round((float) (clone $paidInRange)->sum('amount'), 2),
            'discount' => round((float) (clone $paidInRange)->sum('discount_amount'), 2),
        ];
    }

    /**
     * Drill-down datasets for the admin overview + reports charts.
     *
     * The admin overview shows the last 12 months of income and the last 14 days
     * of appointments at a glance; the reports screen shows the full income chart
     * with month→day drill-down. Supported chart types:
     *
     *   - revenueByYear:      income per year across every seeded year
     *   - revenueByMonth:     income per month across a year (`chart_year=YYYY`)
     *   - revenueByDay:       income per day across a month (`chart_month=YYYY-MM`)
     *   - appointmentsByDay:  appointments per day across a month (`chart_month=YYYY-MM`)
     *
     * A custom `chart_start`/`chart_end` (inclusive, YYYY-MM-DD) can override the
     * month cursor for the day-level types. Each dataset always fills every slot so
     * the frontend can draw a full, evenly-spaced axis.
     */
    private function chartData($type = null, $month = null, $chartStart = null, $chartEnd = null, $chartYear = null): array
    {
        $labels = [];
        $values = [];

        if (! in_array($type, ['revenueByYear', 'revenueByMonth', 'revenueByDay', 'appointmentsByDay'], true)) {
            return ['labels' => $labels, 'values' => $values, 'meta' => ['type' => $type]];
        }

        if ($type === 'revenueByYear') {
            $rows = Transaction::query()
                ->selectRaw('YEAR(transaction_datetime) as y, SUM(amount - discount_amount) as total_amount')
                ->whereNotNull('transaction_datetime')
                ->where('payment_status', 'paid')
                ->groupBy(DB::raw('YEAR(transaction_datetime)'))
                ->orderBy(DB::raw('YEAR(transaction_datetime)'))
                ->get()
                ->keyBy('y');

            foreach ($rows as $year => $row) {
                $labels[] = (string) $year;
                $values[] = (float) $row->total_amount;
            }

            return [
                'labels' => $labels,
                'values' => $values,
                'meta' => [
                    'type' => $type,
                    'start' => $labels[0] ?? null,
                    'end' => $labels[count($labels) - 1] ?? null,
                ],
            ];
        }

        if ($type === 'revenueByMonth') {
            $year = (int) preg_replace('/[^0-9]/', '', (string) ($chartYear ?: now()->format('Y')));
            $rows = Transaction::query()
                ->selectRaw('MONTH(transaction_datetime) as m, SUM(amount - discount_amount) as total_amount')
                ->whereNotNull('transaction_datetime')
                ->where('payment_status', 'paid')
                ->whereYear('transaction_datetime', $year)
                ->groupBy(DB::raw('MONTH(transaction_datetime)'))
                ->get()
                ->keyBy('m');

            for ($i = 1; $i <= 12; $i++) {
                $labels[] = $year.'-'.str_pad((string) $i, 2, '0', STR_PAD_LEFT);
                $values[] = (float) ($rows[$i]->total_amount ?? 0);
            }

            return [
                'labels' => $labels,
                'values' => $values,
                'meta' => [
                    'type' => $type,
                    'year' => $year,
                    'start' => $labels[0] ?? null,
                    'end' => $labels[11] ?? null,
                ],
            ];
        }

        if ($chartStart && $chartEnd) {
            $cursor = Carbon::parse($chartStart)->startOfDay();
            $stop = Carbon::parse($chartEnd)->endOfDay();
        } else {
            $firstOfMonth = $month
                ? Carbon::createFromFormat('Y-m', preg_replace('/[^0-9-]/', '', (string) $month).'') ?: Carbon::parse($month)
                : now()->startOfMonth();
            $cursor = $firstOfMonth->copy()->startOfMonth();
            $stop = $firstOfMonth->copy()->endOfMonth()->endOfDay();
        }

        if ($type === 'appointmentsByDay') {
            $rows = Appointment::query()
                ->selectRaw('DATE(appointment_datetime) as day, COUNT(*) as total_count')
                ->whereNotNull('appointment_datetime')
                ->whereBetween('appointment_datetime', [$cursor->copy()->startOfDay(), $stop->copy()->endOfDay()])
                ->groupBy(DB::raw('DATE(appointment_datetime)'))
                ->get()
                ->keyBy('day');
        } else {
            $rows = Transaction::query()
                ->selectRaw('DATE(transaction_datetime) as day, SUM(amount - discount_amount) as total_amount')
                ->whereNotNull('transaction_datetime')
                ->where('payment_status', 'paid')
                ->whereBetween('transaction_datetime', [$cursor->copy()->startOfDay(), $stop->copy()->endOfDay()])
                ->groupBy(DB::raw('DATE(transaction_datetime)'))
                ->get()
                ->keyBy('day');
        }

        $days = (int) $cursor->copy()->startOfDay()->diffInDays($stop->copy()->startOfDay()) + 1;
        for ($i = 0; $i < $days; $i++) {
            $day = $cursor->copy()->addDays($i)->toDateString();
            $labels[] = $day;
            $values[] = $type === 'appointmentsByDay'
                ? (float) ($rows[$day]->total_count ?? 0)
                : (float) ($rows[$day]->total_amount ?? 0);
        }

        return [
            'labels' => $labels,
            'values' => $values,
            'meta' => [
                'type' => $type,
                'month' => $cursor->format('Y-m'),
                'start' => $labels[0] ?? null,
                'end' => $labels[count($labels) - 1] ?? null,
            ],
        ];
    }
}
