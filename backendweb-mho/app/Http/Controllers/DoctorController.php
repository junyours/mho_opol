<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Conversation;
use App\Models\LogEntry;
use App\Models\Message;
use App\Models\Notification;
use App\Models\Queue;
use App\Models\User;
use App\Support\PiiSearch;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;

class DoctorController extends Controller
{
    public function index(Request $request)
    {
        $perPage = (int) $request->query('per_page', 15);
        if ($perPage < 1) {
            $perPage = 15;
        }
        if ($perPage > 100) {
            $perPage = 100;
        }

        $paginator = User::query()
            ->where('role', 'doctor')
            ->with(['doctorSchedules'])
            ->paginate($perPage);

        // Live "patients in queue" counts per doctor (active consultation queues today).
        $queueCountsByDoctor = Queue::queueCounts()['by_doctor'] ?? [];

        $availableOnly = $request->boolean('available_only');

        $paginator->setCollection(
            $paginator->getCollection()
                ->map(function (User $doctor) use ($queueCountsByDoctor) {
                    $availability = $this->availabilityForDoctorId((int) $doctor->user_id);
                    $doctor->is_available = $availability['is_available'];
                    $doctor->unavailable_reason = $availability['unavailable_reason'];
                    $doctor->unavailable_at = $availability['unavailable_at'];
                    $doctor->queue_count = $queueCountsByDoctor[(int) $doctor->user_id] ?? 0;

                    return $doctor;
                })
                ->when($availableOnly, function ($collection) {
                    return $collection->filter(function ($doctor) {
                        return $doctor->is_available !== false;
                    })->values();
                })
        );

        return $paginator;
    }

    public function store(Request $request)
    {
        $request->merge(['role' => 'doctor']);

        return app(UserController::class)->store($request);
    }

    public function show(User $doctor)
    {
        if ($doctor->role !== 'doctor') {
            abort(404);
        }

        $doctor->load(['doctorSchedules']);
        $availability = $this->availabilityForDoctorId((int) $doctor->user_id);
        $doctor->is_available = $availability['is_available'];
        $doctor->unavailable_reason = $availability['unavailable_reason'];
        $doctor->unavailable_at = $availability['unavailable_at'];

        return $doctor;
    }

    public function update(Request $request, User $doctor)
    {
        if (!in_array($doctor->role, ['doctor', 'receptionist'])) {
            abort(404);
        }

        return app(UserController::class)->update($request, $doctor);
    }

    public function destroy(User $doctor)
    {
        if ($doctor->role !== 'doctor') {
            abort(404);
        }

        return app(UserController::class)->destroy($doctor);
    }

    public function setAvailability(Request $request, User $doctor)
    {
        $currentUser = $request->user();
        if (! $currentUser || $currentUser->role === 'patient') {
            abort(403);
        }

        if ($doctor->role !== 'doctor') {
            abort(404);
        }

        $data = $request->validate([
            'is_available' => ['required', 'boolean'],
            'reason' => ['nullable', 'string'],
        ]);

        $isAvailable = (bool) $data['is_available'];
        $reason = isset($data['reason']) ? trim((string) $data['reason']) : null;
        if ($reason === '') {
            $reason = null;
        }

        $result = DB::transaction(function () use ($doctor, $isAvailable, $reason) {
            if ($isAvailable) {
                $this->setDoctorAvailability((int) $doctor->user_id, true, null);

                $availability = $this->availabilityForDoctorId((int) $doctor->user_id);
                $doctor->is_available = $availability['is_available'];
                $doctor->unavailable_reason = $availability['unavailable_reason'];
                $doctor->unavailable_at = $availability['unavailable_at'];

                return [
                    'doctor' => $doctor,
                    'flagged_appointments' => 0,
                ];
            }

            $this->setDoctorAvailability((int) $doctor->user_id, false, $reason);

            $affectedAppointments = Appointment::query()
                ->where('doctor_id', $doctor->user_id)
                ->whereIn('status', ['pending', 'confirmed'])
                ->where(function ($q) {
                    $q->whereNull('appointment_datetime')->orWhere('appointment_datetime', '>=', now());
                })
                ->get();

            $appointmentIds = [];
            foreach ($affectedAppointments as $appointment) {
                $appointmentIds[] = (int) $appointment->appointment_id;

                $conversation = Conversation::ensureForPatient((int) $appointment->patient_id);

                Message::create([
                    'conversation_id' => $conversation->conversation_id,
                    'sender' => 'bot',
                    'message_text' => 'Doctor unavailable, reassign?',
                ]);

                Message::create([
                    'conversation_id' => $conversation->conversation_id,
                    'sender' => 'bot',
                    'message_text' => 'Update: Your doctor is currently unavailable. We will reassign your appointment and notify you.',
                ]);
            }

            $doctorName = trim(implode(' ', array_filter([
                $doctor->firstname,
                $doctor->lastname,
            ])));
            if ($doctorName === '') {
                $doctorName = 'Doctor #'.$doctor->user_id;
            }

            $flaggedCount = count($appointmentIds);
            $previewIds = array_slice($appointmentIds, 0, 20);
            $moreCount = max(0, $flaggedCount - count($previewIds));

            $appointmentListText = $flaggedCount
                ? ('Affected appointment IDs: '.implode(', ', $previewIds).($moreCount ? (' … +'.$moreCount.' more') : ''))
                : 'No upcoming appointments found.';

            $receptionists = User::query()
                ->where('role', 'receptionist')
                ->where('status', 'active')
                ->get();

            foreach ($receptionists as $receptionist) {
                Notification::create([
                    'user_id' => $receptionist->user_id,
                    'type' => 'system',
                    'message' => $doctorName.' was marked unavailable. '.$appointmentListText,
                ]);
            }

            $availability = $this->availabilityForDoctorId((int) $doctor->user_id);
            $doctor->is_available = $availability['is_available'];
            $doctor->unavailable_reason = $availability['unavailable_reason'];
            $doctor->unavailable_at = $availability['unavailable_at'];

            return [
                'doctor' => $doctor,
                'flagged_appointments' => $flaggedCount,
            ];
        });

        LogEntry::write(
            $currentUser ? (int) $currentUser->user_id : null,
            'doctor_availability_changed',
            'users',
            (int) $doctor->user_id,
            [
                'is_available' => $isAvailable,
                'reason' => $reason,
                'flagged_appointments' => (int) ($result['flagged_appointments'] ?? 0),
            ]
        );

        return response()->json($result);
    }

    public function staffIndex(Request $request)
    {
        $perPage = (int) $request->query('per_page', 15);
        if ($perPage < 1) {
            $perPage = 15;
        }
        if ($perPage > 100) {
            $perPage = 100;
        }

        $request->validate([
            'role' => ['nullable', 'in:doctor,receptionist,laboratory_personnel,triage_staff'],
            'search' => ['nullable', 'string', 'max:120'],
        ]);

        $query = User::query()
            ->whereIn('role', ['doctor', 'receptionist', 'laboratory_personnel', 'triage_staff'])
            ->with(['doctorSchedules']);

        // The role filter and the search box are applied on the SERVER. They used
        // to run in the browser against the single page that had been fetched, so
        // "Triage Staff" reported an empty table whenever no triage account
        // happened to fall inside the first ten rows.
        if ($request->filled('role')) {
            $query->where('role', (string) $request->query('role'));
        }

        $search = trim((string) $request->query('search', ''));
        $unsearched = null;

        if ($search !== '') {
            $contains = '%'.$search.'%';
            $unsearched = clone $query;

            $query->where(function ($q) use ($search, $contains) {
                $q->where('email', 'like', $contains)
                    ->orWhere('role', 'like', $contains);

                // Names are encrypted, so this only matches a complete value.
                PiiSearch::orWhereIndexed($q, $search);
            });
        }

        $staff = $query->orderByDesc('created_at')->orderByDesc('user_id')->paginate($perPage);

        if ($search !== '' && $staff->total() === 0 && $unsearched) {
            // Nothing through the blind index, so the substring rules ("Ang" ->
            // "Angela") are re-applied in PHP over the whole filtered table.
            $ids = PiiSearch::userIdsMatching($search);
            $rows = $ids
                ? $unsearched->whereIn('user_id', $ids)->orderByDesc('created_at')->orderByDesc('user_id')->get()
                : collect();

            $staff = PiiSearch::paginateCollection($rows, $perPage, (int) $request->query('page', 1), $request->query());
        }

        return response()->json($staff->through(fn (User $user) => $this->presentStaffRow($user)));
    }

    /**
     * A staff row carries a live availability flag (doctors) and an avatar URL
     * pointing at the serving route, because the stored bytes are encrypted.
     */
    private function presentStaffRow(User $user): User
    {
        if ($user->role === 'doctor') {
            $availability = $this->availabilityForDoctorId((int) $user->user_id);
            $user->is_available = $availability['is_available'];
            $user->unavailable_reason = $availability['unavailable_reason'];
            $user->unavailable_at = $availability['unavailable_at'];
        }

        if ($user->prof_path) {
            // Avatar bytes are encrypted at rest, so the raw
            // /storage/{path} URL no longer resolves to an image - hand
            // out the serving route instead.
            $user->prof_path = $user->prof_path_url;
        }

        return $user;
    }

    private function availabilityForDoctorId(int $doctorId): array
    {
        $payload = Cache::store('file')->get($this->doctorAvailabilityKey($doctorId));

        $isAvailable = true;
        $reason = null;
        $at = null;

        if (is_array($payload) && ($payload['is_available'] ?? null) === false) {
            $isAvailable = false;
            $reason = isset($payload['reason']) ? (string) $payload['reason'] : null;
            $at = isset($payload['at']) ? (string) $payload['at'] : null;
        }

        return [
            'is_available' => $isAvailable,
            'unavailable_reason' => $reason,
            'unavailable_at' => $at,
        ];
    }

    private function setDoctorAvailability(int $doctorId, bool $isAvailable, ?string $reason): void
    {
        $key = $this->doctorAvailabilityKey($doctorId);

        if ($isAvailable) {
            Cache::store('file')->forget($key);

            return;
        }

        Cache::store('file')->put($key, [
            'is_available' => false,
            'reason' => $reason,
            'at' => now()->toDateTimeString(),
        ]);
    }

    private function doctorAvailabilityKey(int $doctorId): string
    {
        return 'doctor_availability:'.$doctorId;
    }
}
