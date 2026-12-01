<?php

namespace App\Http\Controllers;

use App\Mail\PatientAccountMail;
use App\Models\Appointment;
use App\Models\LogEntry;
use App\Models\MedicalBackground;
use App\Models\Notification;
use App\Models\Prescription;
use App\Models\PatientVerification;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Vital;
use App\Support\PiiSearch;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PatientController extends Controller
{
    public function index(Request $request)
    {
        $currentUser = $request->user();
        if ($currentUser && $currentUser->role === 'patient') {
            abort(403);
        }

        $perPage = (int) $request->query('per_page', 15);
        if ($perPage < 1) {
            $perPage = 15;
        }
        if ($perPage > 100) {
            $perPage = 100;
        }

        $request->validate([
            'search' => ['nullable', 'string'],
            'parents_only' => ['nullable', 'boolean'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:15'],
            'sort' => ['nullable', 'in:asc,desc'],
            'order_by' => ['nullable', 'in:visit_asc,visit_desc,created_asc,created_desc'],
            'age_filter' => ['nullable', 'in:all,0_5,6_12,13_19,20_64,65_up'],
            'from_opol' => ['nullable', 'boolean'],
            'barangay_id' => ['nullable', 'integer', 'min:1'],
            'match_last_name' => ['nullable', 'string'],
            'match_first_name' => ['nullable', 'string'],
            'match_middle_name' => ['nullable', 'string'],
            'match_sex' => ['nullable', 'string'],
            'match_birthdate' => ['nullable', 'string'],
            'match_nationality' => ['nullable', 'string'],
            'match_address' => ['nullable', 'string'],
            'match_philhealth' => ['nullable', 'string'],
            'match_email' => ['nullable', 'string'],
            'match_contact_number' => ['nullable', 'string'],
        ]);

        $search = trim((string) $request->query('search', ''));
        $parentsOnly = $request->boolean('parents_only');

        // Optional barangay scope. The admin Statistics page links a clicked
        // barangay card to the patient list below it; every other caller leaves
        // this unset, so the default listing is unchanged.
        $barangayId = $request->filled('barangay_id') ? (int) $request->query('barangay_id') : null;

        $query = User::query()->where('role', 'patient');

        // Preload has_pending_verification via subquery to avoid N+1
        $query->addSelect([
            'pending_verification_exists' => \App\Models\PatientVerification::selectRaw('CASE WHEN COUNT(*) > 0 THEN 1 ELSE 0 END')
                ->whereColumn('patient_id', 'users.user_id')
                ->where('status', 'pending')
                ->limit(1),
            'verification_type' => \App\Models\PatientVerification::select('type')
                ->whereColumn('patient_id', 'users.user_id')
                ->whereNotNull('type')
                ->orderByDesc('verification_id')
                ->limit(1),
        ]);

        if ($parentsOnly) {
            $query->where('is_dependent', false);
        }

        if ($barangayId !== null) {
            $query->where('barangay_id', $barangayId);
        }
        if ($request->has('from_opol')) {
            $query->where('from_opol', $request->boolean('from_opol'));
        }

        $includeCounts = $request->boolean('include_counts');

        // ── Deep patient matching ─────────────────────────────────────────
        // When any match_* field is provided, EVERY supplied detail must
        // match the patient (AND semantics - a patient is only a candidate
        // when all filled fields appear in their record). Candidates are then
        // ranked by closeness so the most exact overall match comes first.
        // Every field is optional; unfilled fields impose no constraint.
        $matchCriteria = $this->resolveMatchCriteria($request);

        if ($matchCriteria !== []) {
            $candidateQuery = User::query()->where('role', 'patient');

            $candidateQuery->addSelect([
                'pending_verification_exists' => \App\Models\PatientVerification::selectRaw('CASE WHEN COUNT(*) > 0 THEN 1 ELSE 0 END')
                    ->whereColumn('patient_id', 'users.user_id')
                    ->where('status', 'pending')
                    ->limit(1),
                'verification_type' => \App\Models\PatientVerification::select('type')
                    ->whereColumn('patient_id', 'users.user_id')
                    ->whereNotNull('type')
                    ->orderByDesc('verification_id')
                    ->limit(1),
            ]);

            if ($parentsOnly) {
                $candidateQuery->where('is_dependent', false);
            }

            if ($barangayId !== null) {
                $candidateQuery->where('barangay_id', $barangayId);
            }
            if ($request->has('from_opol')) {
                $candidateQuery->where('from_opol', $request->boolean('from_opol'));
            }

            // AND: each supplied detail must appear in the patient's record.
            // These fields are encrypted at rest, so the previous LIKE
            // predicates (and LOWER(sex) = ?) can no longer run in SQL -
            // ciphertext has no meaningful substring or ordering. This branch
            // already loads the candidates in order to score them, so the
            // filter is applied in PHP with the same "contains" semantics.
            $candidates = $candidateQuery->get()
                ->filter(fn (User $patient) => $this->patientMatchesCriteria($patient, $matchCriteria))
                ->values();

            $scored = [];
            foreach ($candidates as $patient) {
                $scored[] = ['patient' => $patient, 'score' => $this->matchScore($patient, $matchCriteria)];
            }
            usort($scored, function ($a, $b) {
                if ($b['score'] !== $a['score']) {
                    return $b['score'] <=> $a['score'];
                }

                return (int) $a['patient']->user_id <=> (int) $b['patient']->user_id;
            });

            $total = count($scored);
            $page = max(1, (int) $request->query('page', 1));
            $limit = min(100, max(1, (int) $request->query('per_page', 15)));
            $slice = array_slice($scored, ($page - 1) * $limit, $limit);
            $items = new Collection(array_map(function ($row) {
                return $row['patient'];
            }, $slice));

            $result = new LengthAwarePaginator($items, $total, $limit, $page, [
                'path' => $request->url(),
                'query' => $request->query(),
            ]);

            if ($includeCounts) {
                return response()->json(array_merge(
                    $result->toArray(),
                    ['age_counts' => $this->ageDistribution($candidates)]
                ));
            }

            return $result;
        }

        if ($search !== '') {
            $this->applyIndexedSearch($query, $search);
        }

        $this->applyAgeFilter($query, $request->query('age_filter', 'all'));
        $this->applyOrderBy($query, $request->query('order_by', 'created_desc'));

        $result = $query->paginate($perPage);

        // Hybrid search: the blind index above only matches a *complete* stored
        // value, so a partial term ("Ang" → "Angela") finds nothing. When the
        // indexed pass comes back empty, retry across the whole candidate set
        // and apply the original prefix/contains rules in PHP.
        $fallbackMatches = null;
        if ($search !== '' && $result->total() === 0) {
            $fallbackMatches = $this->searchPatientsInPhp($request, $search, $parentsOnly);
            $result = PiiSearch::paginateCollection(
                $fallbackMatches,
                $perPage,
                (int) $request->query('page', 1),
                $request->query()
            );
        }

        if ($includeCounts) {
            if ($fallbackMatches !== null) {
                $ageCounts = $this->ageDistribution($fallbackMatches);
            } else {
                // Build the same query without pagination to compute age distribution
                $countsQuery = User::query()->where('role', 'patient');

                if ($parentsOnly) {
                    $countsQuery->where('is_dependent', false);
                }

                if ($barangayId !== null) {
                    $countsQuery->where('barangay_id', $barangayId);
                }

                if ($search !== '') {
                    $this->applyIndexedSearch($countsQuery, $search);
                }

                $ageCounts = $this->ageDistribution($countsQuery->select('user_id', 'birthdate')->get());
            }

            return response()->json(array_merge(
                $result->toArray(),
                ['age_counts' => $ageCounts]
            ));
        }

        return $result;
    }

    /**
     * Add the indexed (fast-path) form of a free-text patient search.
     *
     * Plaintext columns keep their original SQL behaviour. Encrypted columns
     * can only be compared for equality through their blind index, so partial
     * matches are left to searchPatientsInPhp().
     */
    private function applyIndexedSearch(Builder $query, string $search): void
    {
        $contains = '%'.$search.'%';
        $tokens = PiiSearch::tokens($search);

        $query->where(function ($q) use ($search, $contains, $tokens) {
            $q->where('email', 'like', $contains);

            if (is_numeric($search)) {
                $q->orWhere('user_id', (int) $search);
            }

            PiiSearch::orWhereIndexed($q, $search);

            foreach ($tokens as $token) {
                PiiSearch::orWhereIndexed($q, $token);
            }
        });
    }

    /**
     * Decrypt the candidate set in batches and apply the prefix/contains rules
     * that SQL can no longer express on encrypted columns.
     *
     * The age filter stays in SQL: it only touches plaintext columns, so the
     * scan sees the same candidate set the indexed query would have.
     *
     * @return Collection<int, User>
     */
    private function searchPatientsInPhp(Request $request, string $search, bool $parentsOnly): Collection
    {
        if (mb_strlen($search) < PiiSearch::MIN_FALLBACK_LENGTH) {
            return new Collection();
        }

        $query = User::query()->where('role', 'patient');

        $query->addSelect([
            'pending_verification_exists' => \App\Models\PatientVerification::selectRaw('CASE WHEN COUNT(*) > 0 THEN 1 ELSE 0 END')
                ->whereColumn('patient_id', 'users.user_id')
                ->where('status', 'pending')
                ->limit(1),
            'verification_type' => \App\Models\PatientVerification::select('type')
                ->whereColumn('patient_id', 'users.user_id')
                ->whereNotNull('type')
                ->orderByDesc('verification_id')
                ->limit(1),
        ]);

        if ($parentsOnly) {
            $query->where('is_dependent', false);
        }

        if ($request->filled('barangay_id')) {
            $query->where('barangay_id', (int) $request->query('barangay_id'));
        }
        if ($request->has('from_opol')) {
            $query->where('from_opol', $request->boolean('from_opol'));
        }

        $this->applyAgeFilter($query, $request->query('age_filter', 'all'));

        // Walk every candidate instead of a fixed first page of them: a window
        // silently dropped older patients from the results. Only the matches are
        // capped, and only the columns the predicate needs are decrypted, which
        // roughly halves the cost per row.
        $ids = [];

        (clone $query)
            ->reorder('user_id')
            ->select(['user_id', 'firstname', 'middlename', 'lastname', 'email', 'contact_number', 'address'])
            ->chunkById(PiiSearch::SCAN_CHUNK, function (Collection $patients) use (&$ids, $search) {
                foreach ($patients as $patient) {
                    if ($this->patientMatchesSearch($patient, $search)) {
                        $ids[] = (int) $patient->user_id;
                    }
                }
            }, 'user_id', 'user_id');

        if ($ids === []) {
            return new Collection();
        }

        $this->applyOrderBy($query, $request->query('order_by', 'created_desc'));

        return $query
            ->whereIn('user_id', $ids)
            ->limit(PiiSearch::RESULT_CAP)
            ->get()
            ->values();
    }

    /**
     * PHP equivalent of the original patient search predicates.
     */
    private function patientMatchesSearch(User $patient, string $search): bool
    {
        if (PiiSearch::contains((string) $patient->email, $search)
            || PiiSearch::startsWith($patient->firstname, $search)
            || PiiSearch::startsWith($patient->lastname, $search)
            || PiiSearch::startsWith($patient->middlename, $search)
            || PiiSearch::digitsContain($patient->contact_number, $search)
            || PiiSearch::contains($patient->address, $search)) {
            return true;
        }

        if (is_numeric($search) && (int) $search === (int) $patient->user_id) {
            return true;
        }

        foreach (PiiSearch::tokens($search) as $token) {
            if (PiiSearch::startsWith($patient->firstname, $token)
                || PiiSearch::startsWith($patient->middlename, $token)
                || PiiSearch::startsWith($patient->lastname, $token)) {
                return true;
            }
        }

        return false;
    }

    private function applyAgeFilter(Builder $query, mixed $ageFilter): void
    {
        if ($ageFilter === 'all' || $ageFilter === null || $ageFilter === '') {
            return;
        }

        $ageRanges = [
            '0_5' => [0, 5],
            '6_12' => [6, 12],
            '13_19' => [13, 19],
            '20_64' => [20, 64],
            '65_up' => [65, 999],
        ];

        if (! isset($ageRanges[$ageFilter])) {
            return;
        }

        [$minAge, $maxAge] = $ageRanges[$ageFilter];
        if ($maxAge >= 999) {
            $query->whereRaw('TIMESTAMPDIFF(YEAR, birthdate, CURDATE()) >= ?', [$minAge]);
        } else {
            $query->whereRaw('TIMESTAMPDIFF(YEAR, birthdate, CURDATE()) BETWEEN ? AND ?', [$minAge, $maxAge]);
        }
    }

    private function applyOrderBy(Builder $query, mixed $orderBy): void
    {
        switch ($orderBy) {
            case 'visit_asc':
                $query->orderByRaw('(SELECT MAX(appointment_datetime) FROM appointments WHERE patient_id = users.user_id) ASC');
                break;
            case 'visit_desc':
                $query->orderByRaw('(SELECT MAX(appointment_datetime) FROM appointments WHERE patient_id = users.user_id) DESC');
                break;
            case 'created_asc':
                $query->orderBy('user_id', 'asc');
                break;
            case 'created_desc':
            default:
                $query->orderBy('user_id', 'desc');
                break;
        }
    }

    /**
     * Hard AND filter for the deep-match fields, replacing the SQL predicates
     * that no longer work on encrypted columns.
     *
     * @param  array<string, string>  $criteria
     */
    private function patientMatchesCriteria(User $patient, array $criteria): bool
    {
        foreach ($criteria as $column => $value) {
            if ($column === 'sex') {
                $variants = array_map('strtolower', $this->sexVariants($value));
                if (! in_array(mb_strtolower(trim((string) $patient->sex)), $variants, true)) {
                    return false;
                }

                continue;
            }

            if (! PiiSearch::contains((string) ($patient->{$column} ?? ''), $value)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Collect the deep-match fields that were provided in the request.
     *
     * @return array<string, string>
     */
    private function resolveMatchCriteria(Request $request): array
    {
        $fields = [
            'lastname' => 'match_last_name',
            'firstname' => 'match_first_name',
            'middlename' => 'match_middle_name',
            'sex' => 'match_sex',
            'birthdate' => 'match_birthdate',
            'nationality' => 'match_nationality',
            'address' => 'match_address',
            'philhealth_number' => 'match_philhealth',
            'email' => 'match_email',
        ];

        $criteria = [];
        foreach ($fields as $column => $param) {
            $value = trim((string) $request->query($param, ''));
            if ($value !== '') {
                $criteria[$column] = $value;
            }
        }

        return $criteria;
    }

    /**
     * Normalize a user-entered sex value into known variants.
     *
     * @return array<int, string>
     */
    private function sexVariants(string $value): array
    {
        $v = strtolower(trim($value));
        if (in_array($v, ['m', 'male', 'masculine'], true)) {
            return ['male', 'm', 'masculine'];
        }
        if (in_array($v, ['f', 'female', 'feminine'], true)) {
            return ['female', 'f', 'feminine'];
        }

        return [$v];
    }

    /**
     * Score how closely a patient matches the given criteria. Exact matches
     * outrank prefix matches which outrank simple contains matches.
     *
     * @param  array<string, string>  $criteria
     */
    private function matchScore(User $patient, array $criteria): int
    {
        $weights = [
            'lastname' => 30,
            'firstname' => 25,
            'middlename' => 20,
            'birthdate' => 40,
            'sex' => 8,
            'nationality' => 12,
            'address' => 15,
            'philhealth_number' => 35,
            'email' => 35,
            'contact_number' => 20,
        ];

        $score = 0;
        foreach ($criteria as $column => $value) {
            $weight = $weights[$column] ?? 10;
            $field = trim((string) ($patient->{$column} ?? ''));
            if ($field === '') {
                continue;
            }

            $fieldLower = mb_strtolower($field);
            $valueLower = mb_strtolower(trim($value));
            if ($valueLower === '') {
                continue;
            }

            if ($column === 'sex') {
                if (in_array($valueLower, array_map('strtolower', $this->sexVariants($value)), true)) {
                    $score += $weight * 3;
                }
                continue;
            }

            if ($fieldLower === $valueLower) {
                $score += $weight * 3;
            } elseif (str_starts_with($fieldLower, $valueLower)) {
                $score += $weight * 2;
            } elseif (str_contains($fieldLower, $valueLower)) {
                $score += $weight;
            }
        }

        return $score;
    }

    /**
     * Compute the age distribution over a set of patients.
     *
     * @return array<string, int>
     */
    private function ageDistribution(Collection $patients): array
    {
        $ageCounts = [
            'all' => 0,
            '0_5' => 0,
            '6_12' => 0,
            '13_19' => 0,
            '20_64' => 0,
            '65_up' => 0,
        ];

        foreach ($patients as $p) {
            $ageCounts['all']++;
            if ($p->birthdate === null) {
                continue;
            }

            $age = (int) $p->birthdate->diffInYears(now());
            if ($age >= 0 && $age <= 5) {
                $ageCounts['0_5']++;
            } elseif ($age >= 6 && $age <= 12) {
                $ageCounts['6_12']++;
            } elseif ($age >= 13 && $age <= 19) {
                $ageCounts['13_19']++;
            } elseif ($age >= 20 && $age <= 64) {
                $ageCounts['20_64']++;
            } elseif ($age >= 65) {
                $ageCounts['65_up']++;
            }
        }

        return $ageCounts;
    }

    public function store(Request $request)
    {
        $currentUser = $request->user();
        if ($currentUser && $currentUser->role === 'patient') {
            abort(403);
        }

        $data = $request->validate([
            'email' => ['nullable', 'email', 'unique:users,email'],
            'password' => ['nullable', 'string', 'min:8'],
            'firstname' => ['nullable', 'string', 'regex:/^[\p{L}\p{M}][\p{L}\p{M}\s\.\'\-\x{00B7}]*$/u'],
            'lastname' => ['nullable', 'string', 'regex:/^[\p{L}\p{M}][\p{L}\p{M}\s\.\'\-\x{00B7}]*$/u'],
            'middlename' => ['nullable', 'string', 'regex:/^[\p{L}\p{M}][\p{L}\p{M}\s\.\'\-\x{00B7}]*$/u'],
            'birthdate' => ['required', 'date'],
            'sex' => ['nullable', 'string'],
            'civil_status' => ['nullable', 'string'],
            'nationality' => ['nullable', 'string'],
            'address' => ['required', 'string'],
            'barangay_id' => ['nullable', 'integer', 'exists:barangays,barangay_id'],
            'from_opol' => ['nullable', 'boolean'],
            'contact_number' => ['nullable', 'string', 'regex:/^\+639\d{9}$/'],
            'emergency_contact' => ['nullable', 'string'],
            'emergency_contact_number' => ['nullable', 'string'],
            'occupation' => ['nullable', 'string'],
            'philhealth_number' => ['nullable', 'string'],
            'philhealth_member' => ['nullable', 'boolean'],
            'patient_type' => ['nullable', 'in:none,senior,pwd,pregnant,hinterlands'],
        ]);

        foreach (['firstname', 'middlename', 'lastname'] as $key) {
            if (array_key_exists($key, $data) && $data[$key] !== null) {
                $normalized = preg_replace('/\s+/u', ' ', trim((string) $data[$key]));
                $normalized = preg_replace("/\\s*([\\.'\\-\\x{00B7}])\\s*/u", '$1', $normalized);
                $data[$key] = $normalized === '' ? null : $normalized;
            }
        }

        $requestedEmail = isset($data['email']) ? trim((string) $data['email']) : '';
        if ($requestedEmail === '') {
            $requestedEmail = null;
        }

        $plainPassword = isset($data['password']) ? (string) $data['password'] : '';
        $passwordWasProvided = $plainPassword !== '';
        $requiresEmailActivation = $requestedEmail === null;

        if (! $requiresEmailActivation && ! $passwordWasProvided) {
            $plainPassword = Str::random(12);
        }

        $user = DB::transaction(function () use ($data, $plainPassword, $requestedEmail, $requiresEmailActivation) {
            $user = User::create([
                'email' => $requestedEmail,
                'password_hash' => $requiresEmailActivation ? null : Hash::make($plainPassword),
                'role' => 'patient',
                'status' => 'active',
                'firstname' => $data['firstname'] ?? null,
                'lastname' => $data['lastname'] ?? null,
                'middlename' => $data['middlename'] ?? null,
                'birthdate' => $data['birthdate'] ?? null,
                'sex' => $data['sex'] ?? null,
                'address' => $data['address'] ?? null,
                'barangay_id' => $data['barangay_id'] ?? null,
                'from_opol' => $data['from_opol'] ?? false,
                'philhealth_member' => $data['philhealth_member'] ?? false,
                'contact_number' => $data['contact_number'] ?? null,
                'is_first_login' => true,
                'must_change_credentials' => ! $requiresEmailActivation,
                'account_activated' => ! $requiresEmailActivation,
            ]);

            if (! $requiresEmailActivation && $user->email) {
                Mail::to($user->email)->queue(new PatientAccountMail($user, $plainPassword));
            }

            // The front desk may already know the patient's category. Recording
            // it as a pending verification preloads the type, so the patient only
            // has to show the ID on first login instead of choosing a type again.
            $patientType = strtolower(trim((string) ($data['patient_type'] ?? 'none')));
            if ($patientType !== '' && $patientType !== 'none') {
                PatientVerification::create([
                    'patient_id' => $user->user_id,
                    'type' => $patientType,
                    'status' => 'pending',
                    'remarks' => 'Patient type selected by staff at registration.',
                ]);
            }

            return $user;
        });

        // Notify receptionists and admins about new patient registration
        try {
            $patientName = trim(($user->firstname ?? '') . ' ' . ($user->lastname ?? ''));
            if (! $patientName) {
                $patientName = $user->email ?: 'Patient #'.$user->user_id;
            }
            Notification::notifyReceptionists(
                'A new patient has been registered: ' . $patientName,
                'system',
                'New Patient Registered',
                $user->user_id,
                'users'
            );
            Notification::notifyAdmins(
                'A new patient has been registered: ' . $patientName,
                'system',
                'New Patient Registered',
                $user->user_id,
                'users'
            );
        } catch (\Throwable $e) {
            // Silently fail if notification fails
        }

        return response()->json([
            'user' => $user->refresh(),
            'credentials_emailed' => ! $requiresEmailActivation,
            'generated_password' => ! $requiresEmailActivation && ! $passwordWasProvided,
            'activation' => [
                'requires_email' => $requiresEmailActivation,
                'prompt' => $requiresEmailActivation
                    ? 'Add an email in Patient Details to activate the patient portal later.'
                    : null,
            ],
        ], 201);
    }

    public function show(Request $request, User $patient)
    {
        $currentUser = $request->user();
        if ($currentUser && $currentUser->role === 'patient') {
            abort(403);
        }

        if ($patient->role !== 'patient') {
            abort(404);
        }

        return $patient;
    }

    public function update(Request $request, User $patient)
    {
        $currentUser = $request->user();
        if ($currentUser && $currentUser->role === 'patient') {
            abort(403);
        }

        if ($patient->role !== 'patient') {
            abort(404);
        }

        return app(UserController::class)->update($request, $patient);
    }

    public function activatePortal(Request $request, User $patient)
    {
        $currentUser = $request->user();
        if ($currentUser && $currentUser->role === 'patient') {
            abort(403);
        }

        if ($patient->role !== 'patient') {
            abort(404);
        }

        if ((bool) $patient->account_activated && filled($patient->password_hash)) {
            throw ValidationException::withMessages([
                'email' => 'Patient portal is already activated for this patient.',
            ]);
        }

        $data = $request->validate([
            'email' => ['required', 'email', "unique:users,email,{$patient->user_id},user_id"],
        ]);

        $plainPassword = Str::random(12);
        $wasActivated = (bool) $patient->account_activated;

        $patient->update([
            'email' => trim((string) $data['email']),
            'password_hash' => Hash::make($plainPassword),
            'account_activated' => true,
            'status' => 'active',
            'is_first_login' => true,
            'must_change_credentials' => true,
        ]);

        // Queued rather than sent inline: the activation is already committed,
        // and holding the dialog open while the mail server confirms delivery
        // only made activating a portal feel slow. The outcome is still reported
        // so the UI never claims an email was sent when queueing it failed.
        $mailQueued = false;
        try {
            Mail::to($patient->email)->queue(new PatientAccountMail($patient, $plainPassword));
            $mailQueued = true;
        } catch (\Throwable $e) {
            report($e);
        }

        if (! $wasActivated && (bool) $patient->account_activated) {
            Notification::notifyAdmins('[Account Activated] A user activated their account.');
        }

        return response()->json([
            'patient' => $patient->refresh(),
            'credentials_emailed' => $mailQueued,
        ]);
    }

    public function resendCredentials(Request $request, User $patient)
    {
        $currentUser = $request->user();
        if ($currentUser && $currentUser->role === 'patient') {
            abort(403);
        }

        if ($patient->role !== 'patient') {
            abort(404);
        }

        if (! (bool) $patient->account_activated) {
            throw ValidationException::withMessages([
                'email' => 'Patient portal is not activated for this patient. Activate the portal before resending credentials.',
            ]);
        }

        $data = $request->validate([
            'email' => ['required', 'email', "unique:users,email,{$patient->user_id},user_id"],
        ]);

        $plainPassword = Str::random(12);

        $patient->update([
            'email' => trim((string) $data['email']),
            'password_hash' => Hash::make($plainPassword),
            'is_first_login' => true,
            'must_change_credentials' => true,
            'status' => 'active',
        ]);

        // The old password is gone, so the patient's phone - which signed in
        // with it - has to be signed out too. Otherwise the resend only fixes
        // the account on paper while the stolen/forgotten session keeps working.
        $revoked = $patient->tokens()->delete();
        if ($revoked > 0) {
            LogEntry::write(
                (int) $patient->user_id,
                'sessions_revoked',
                'users',
                (int) $patient->user_id,
                ['reason' => 'credentials_resent', 'revoked' => $revoked]
            );
        }

        // Queued for the same reason as the activation: the new password is
        // already saved, so the front desk is answered straight away and the
        // mail is handed off in the background. The outcome is reported back so
        // the UI never claims an email was sent when queueing it failed.
        $mailQueued = false;
        try {
            Mail::to($patient->email)->queue(new PatientAccountMail($patient, $plainPassword));
            $mailQueued = true;
        } catch (\Throwable $e) {
            report($e);
        }

        return response()->json([
            'patient' => $patient->refresh(),
            'credentials_emailed' => $mailQueued,
        ]);
    }

    public function destroy(Request $request, User $patient)
    {
        $currentUser = $request->user();
        if ($currentUser && $currentUser->role === 'patient') {
            abort(403);
        }

        if ($patient->role !== 'patient') {
            abort(404);
        }

        return app(UserController::class)->destroy($patient);
    }

    public function dependents(Request $request)
    {
        $currentUser = $request->user();

        if (! $currentUser || $currentUser->role === 'patient') {
            abort(403);
        }

        $data = $request->validate([
            'parent_user_id' => ['required', 'exists:users,user_id'],
        ]);

        $parent = User::query()->findOrFail((int) $data['parent_user_id']);
        if ($parent->role !== 'patient' || $parent->is_dependent) {
            return [];
        }

        return $parent->children()->get();
    }

    public function storeDependent(Request $request)
    {
        $currentUser = $request->user();

        if (! $currentUser || $currentUser->role === 'patient') {
            abort(403);
        }

        $data = $request->validate([
            'parent_user_id' => ['required', 'exists:users,user_id'],
            'firstname' => ['nullable', 'string', 'regex:/^[\p{L}\p{M}][\p{L}\p{M}\s\.\'\-\x{00B7}]*$/u'],
            'lastname' => ['nullable', 'string', 'regex:/^[\p{L}\p{M}][\p{L}\p{M}\s\.\'\-\x{00B7}]*$/u'],
            'middlename' => ['nullable', 'string', 'regex:/^[\p{L}\p{M}][\p{L}\p{M}\s\.\'\-\x{00B7}]*$/u'],
            'birthdate' => ['required', 'date'],
            'sex' => ['nullable', 'string'],
            'civil_status' => ['nullable', 'string'],
            'nationality' => ['nullable', 'string'],
            'address' => ['nullable', 'string'],
            'barangay_id' => ['nullable', 'integer', 'exists:barangays,barangay_id'],
            'from_opol' => ['nullable', 'boolean'],
            'contact_number' => ['nullable', 'string', 'regex:/^\+639\d{9}$/'],
            'emergency_contact' => ['nullable', 'string'],
            'emergency_contact_number' => ['nullable', 'string'],
            'occupation' => ['nullable', 'string'],
            'philhealth_number' => ['nullable', 'string'],
            'relationship' => ['required', 'in:mother,father,guardian'],
            'email' => ['nullable', 'email'],
            'password' => ['nullable', 'string', 'min:8'],
        ]);

        foreach (['firstname', 'middlename', 'lastname'] as $key) {
            if (array_key_exists($key, $data) && $data[$key] !== null) {
                $normalized = preg_replace('/\s+/u', ' ', trim((string) $data[$key]));
                $normalized = preg_replace("/\\s*([\\.'\\-\\x{00B7}])\\s*/u", '$1', $normalized);
                $data[$key] = $normalized === '' ? null : $normalized;
            }
        }

        $parent = User::query()->findOrFail((int) $data['parent_user_id']);
        if ($parent->role !== 'patient' || $parent->is_dependent) {
            return response()->json([
                'message' => 'Parent must be a non-dependent patient.',
            ], 422);
        }

        $birthdate = Carbon::parse($data['birthdate']);

        $requestedEmail = isset($data['email']) ? trim((string) $data['email']) : '';
        if ($requestedEmail === '') {
            $requestedEmail = null;
        }

        $plainPassword = isset($data['password']) ? (string) $data['password'] : '';
        $passwordWasProvided = $plainPassword !== '';
        $requiresEmailActivation = $requestedEmail === null;

        if (! $requiresEmailActivation && ! $passwordWasProvided) {
            $plainPassword = Str::random(12);
        }

        if (! isset($data['address']) || trim((string) $data['address']) === '') {
            $data['address'] = $parent->address;
        }

        // A dependent with no barangay of their own lives with the parent.
        if (empty($data['barangay_id'])) {
            $data['barangay_id'] = $parent->barangay_id;
        }

        $user = User::create([
            'parent_user_id' => $parent->user_id,
            'email' => $requestedEmail,
            'password_hash' => $requiresEmailActivation ? null : Hash::make($plainPassword),
            'role' => 'patient',
            'status' => 'active',
            'firstname' => $data['firstname'] ?? null,
            'lastname' => $data['lastname'] ?? null,
            'middlename' => $data['middlename'] ?? null,
            'birthdate' => $data['birthdate'] ?? null,
            'sex' => $data['sex'] ?? null,
            'address' => $data['address'] ?? null,
            'barangay_id' => $data['barangay_id'] ?? null,
            // A child lives with the guardian, so residency follows the parent
            // unless the caller explicitly picked something else.
            'from_opol' => isset($data['from_opol'])
                ? (bool) $data['from_opol']
                : (bool) $parent->from_opol,
            'contact_number' => $data['contact_number'] ?? null,
            'is_dependent' => true,
            'account_activated' => ! $requiresEmailActivation,
            'relationship' => $data['relationship'] ?? null,
            'is_first_login' => true,
            'must_change_credentials' => ! $requiresEmailActivation,
        ]);

        if (! $requiresEmailActivation && $user->email) {
            Mail::to($user->email)->queue(new PatientAccountMail($user, $plainPassword));
        }

        return response()->json([
            'dependent' => $user->refresh(),
            'activation' => [
                'requires_email' => $requiresEmailActivation,
                'prompt' => $requiresEmailActivation
                    ? 'Add an email in Patient Details to activate the patient portal later.'
                    : null,
            ],
            'credentials_emailed' => ! $requiresEmailActivation,
        ], 201);
    }

    public function activateDependent(Request $request, User $dependent)
    {
        $currentUser = $request->user();

        if (! $currentUser || $currentUser->role === 'patient') {
            abort(403);
        }

        if (! $dependent->is_dependent) {
            return response()->json([
                'message' => 'User is not a dependent.',
            ], 422);
        }

        $data = $request->validate([
            'email' => ['required', 'email', "unique:users,email,{$dependent->user_id},user_id"],
        ]);

        $plainPassword = Str::random(12);
        $wasActivated = (bool) $dependent->account_activated;

        $dependent->update([
            'email' => trim((string) $data['email']),
            'password_hash' => Hash::make($plainPassword),
            'account_activated' => true,
            'status' => 'active',
            'is_first_login' => true,
            'must_change_credentials' => true,
        ]);

        Mail::to($dependent->email)->queue(new PatientAccountMail($dependent, $plainPassword));

        if (! $wasActivated && (bool) $dependent->account_activated) {
            Notification::notifyAdmins('[Account Activated] A user activated their account.');
        }

        return response()->json([
            'dependent' => $dependent->refresh(),
            'credentials_emailed' => true,
        ]);
    }

    /**
     * Attaches an already-registered patient to a parent/guardian account.
     *
     * The caller names both sides explicitly, so the same endpoint links a
     * dependent from the parent's profile and a guardian from the dependent's
     * profile. Only staff may link accounts; patients can read the result.
     */
    public function linkParent(Request $request, User $dependent)
    {
        $currentUser = $request->user();

        if (! $currentUser || $currentUser->role === 'patient') {
            abort(403);
        }

        $data = $request->validate([
            'parent_user_id' => ['required', 'integer', 'exists:users,user_id'],
            'relationship' => ['required', 'in:mother,father,guardian'],
        ]);

        $parent = User::query()->findOrFail((int) $data['parent_user_id']);

        if ((int) $parent->user_id === (int) $dependent->user_id) {
            return response()->json([
                'message' => 'An account cannot be its own guardian.',
            ], 422);
        }

        if ($dependent->role !== 'patient' || $parent->role !== 'patient') {
            return response()->json([
                'message' => 'Only patient accounts can be linked this way.',
            ], 422);
        }

        if ((bool) $parent->is_dependent) {
            return response()->json([
                'message' => 'That account is already a dependent, so it cannot be a guardian.',
            ], 422);
        }

        // A guardian of their own children cannot become somebody's dependent:
        // that would nest three generations into one parent_user_id column.
        if ($dependent->children()->exists()) {
            return response()->json([
                'message' => 'That account already has dependents of its own.',
            ], 422);
        }

        if ($dependent->parent_user_id && (int) $dependent->parent_user_id !== (int) $parent->user_id) {
            return response()->json([
                'message' => 'That account is already linked to a guardian. Unlink it first.',
            ], 422);
        }

        $dependent->update([
            'parent_user_id' => $parent->user_id,
            'is_dependent' => true,
            'relationship' => $data['relationship'],
        ]);

        return response()->json([
            'dependent' => $dependent->refresh(),
            'parent' => $parent,
        ]);
    }

    public function unlinkParent(Request $request, User $dependent)
    {
        $currentUser = $request->user();

        if (! $currentUser || $currentUser->role === 'patient') {
            abort(403);
        }

        if (! $dependent->is_dependent && ! $dependent->parent_user_id) {
            return response()->json([
                'message' => 'That account is not linked to a guardian.',
            ], 422);
        }

        // Back to a standalone patient: they keep their own records, and the
        // former guardian loses access to them.
        $dependent->update([
            'parent_user_id' => null,
            'is_dependent' => false,
            'relationship' => null,
        ]);

        return response()->json(['dependent' => $dependent->refresh()]);
    }

    public function vitals(Request $request)
    {
        $currentUser = $request->user();
        $isPatient = $currentUser && $currentUser->role === 'patient';

        $data = $request->validate([
            'patient_id' => [$isPatient ? 'sometimes' : 'required', 'integer', 'exists:users,user_id'],
            'appointment_id' => ['nullable', 'integer', 'exists:appointments,appointment_id'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:15'],
        ]);

        $perPage = (int) ($data['per_page'] ?? 15);
        if ($perPage < 1) {
            $perPage = 50;
        }
        if ($perPage > 100) {
            $perPage = 100;
        }

        if ($isPatient) {
            $patientId = (int) ($currentUser->user_id ?? 0);
            if (array_key_exists('patient_id', $data)) {
                $candidate = (int) $data['patient_id'];
                if (! $currentUser->canAccessPatientId($candidate)) {
                    abort(403);
                }
                $patientId = $candidate;
            }
        } else {
            $patientId = (int) $data['patient_id'];
        }

        LogEntry::write(
            $currentUser ? (int) $currentUser->user_id : null,
            'access_patient_vitals',
            'patients',
            $patientId,
            [],
            120
        );

        $query = Vital::query()
            ->where('vitals.patient_id', $patientId)
            ->leftJoin('appointments', 'vitals.appointment_id', '=', 'appointments.appointment_id')
            ->leftJoin('users as doctors', 'appointments.doctor_id', '=', 'doctors.user_id')
            ->select([
                'vitals.*',
                'appointments.appointment_datetime',
                'appointments.doctor_id',
                'doctors.firstname as doctor_firstname',
                'doctors.middlename as doctor_middlename',
                'doctors.lastname as doctor_lastname',
            ]);

        if (! empty($data['appointment_id'])) {
            $query->where('vitals.appointment_id', (int) $data['appointment_id']);
        }

        $result = $query
            ->orderByDesc('vitals.recorded_at')
            ->orderByDesc('vitals.vital_id')
            ->paginate($perPage);

        // Doctor names arrive through a JOIN alias, so no model cast decrypts
        // them - they would otherwise serialise as raw ciphertext.
        $result->getCollection()->each(function ($vital) {
            PiiSearch::decryptAliases($vital, ['doctor_firstname', 'doctor_middlename', 'doctor_lastname']);
        });

        return $result;
    }

    // The vitals one staff member recorded. The vitals table has no recorder
    // column, so the actor is read back from the audit row storeVital() writes
    // through LogEntry::write() and joined to the vital it points at.
    public function vitalsRecorded(Request $request)
    {
        $currentUser = $request->user();
        if (! $currentUser || $currentUser->role === 'patient') {
            abort(403);
        }

        $data = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,user_id'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $perPage = (int) ($data['per_page'] ?? 15);
        if ($perPage < 1) {
            $perPage = 15;
        }
        if ($perPage > 100) {
            $perPage = 100;
        }

        $logs = DB::table('logs')
            ->where('table_name', 'vitals')
            ->whereIn('action', ['patient_vitals_created', 'patient_vitals_updated'])
            ->where('user_id', (int) $data['user_id'])
            ->whereNotNull('record_id')
            ->select(['log_id', 'record_id', 'action', 'created_at'])
            ->orderByDesc('created_at')
            ->orderByDesc('log_id')
            ->paginate($perPage);

        // Loading through the model is what decrypts the vital values - a plain
        // DB::table() read would hand back ciphertext.
        $vitals = Vital::with('patient')
            ->whereIn('vital_id', collect($logs->items())->pluck('record_id')->all())
            ->get()
            ->keyBy('vital_id');

        $logs->getCollection()->transform(function ($log) use ($vitals) {
            $vital = $vitals->get((int) $log->record_id);
            $patient = $vital ? $vital->patient : null;

            return [
                'log_id' => (int) $log->log_id,
                'action' => $log->action,
                'recorded_at' => $log->created_at,
                'vital_id' => $vital ? (int) $vital->vital_id : null,
                'patient' => $patient ? [
                    'user_id' => $patient->user_id,
                    'firstname' => $patient->firstname,
                    'middlename' => $patient->middlename,
                    'lastname' => $patient->lastname,
                ] : null,
                'height_cm' => $vital ? $vital->height_cm : null,
                'weight_kg' => $vital ? $vital->weight_kg : null,
                'blood_pressure' => $vital ? $vital->blood_pressure : null,
                'temperature' => $vital ? $vital->temperature : null,
                'pulse_rate' => $vital ? $vital->pulse_rate : null,
            ];
        });

        return $logs;
    }

    public function storeVital(Request $request)
    {
        $currentUser = $request->user();
        if (! $currentUser || $currentUser->role === 'patient') {
            abort(403);
        }

        $data = $request->validate([
            'appointment_id' => ['nullable', 'integer', 'exists:appointments,appointment_id'],
            'patient_id' => ['required_without:appointment_id', 'integer', 'exists:users,user_id'],
            'height_cm' => ['nullable', 'numeric', 'min:0', 'max:999.99'],
            'weight_kg' => ['nullable', 'numeric', 'min:0', 'max:999.99'],
            'blood_pressure' => ['nullable', 'string', 'max:20'],
            'temperature' => ['nullable', 'numeric', 'min:0', 'max:99.9'],
            'pulse_rate' => ['nullable', 'integer', 'min:0', 'max:999'],
        ]);

        $vitalValues = [
            'height_cm' => array_key_exists('height_cm', $data) ? $data['height_cm'] : null,
            'weight_kg' => array_key_exists('weight_kg', $data) ? $data['weight_kg'] : null,
            'blood_pressure' => isset($data['blood_pressure']) ? trim((string) $data['blood_pressure']) : null,
            'temperature' => array_key_exists('temperature', $data) ? $data['temperature'] : null,
            'pulse_rate' => array_key_exists('pulse_rate', $data) ? $data['pulse_rate'] : null,
        ];

        if ($vitalValues['blood_pressure'] === '') {
            $vitalValues['blood_pressure'] = null;
        }

        $hasAnyValue = false;
        foreach ($vitalValues as $value) {
            if ($value !== null && $value !== '') {
                $hasAnyValue = true;
                break;
            }
        }

        if (! $hasAnyValue) {
            return response()->json([
                'message' => 'Provide at least one vital sign or close the modal to skip.',
            ], 422);
        }

        $appointment = null;
        if (! empty($data['appointment_id'])) {
            $appointment = DB::table('appointments')
                ->select('appointment_id', 'patient_id')
                ->where('appointment_id', (int) $data['appointment_id'])
                ->first();

            if (! $appointment) {
                return response()->json([
                    'message' => 'Appointment not found.',
                ], 404);
            }
        }

        $patientId = $appointment
            ? (int) $appointment->patient_id
            : (int) $data['patient_id'];

        if ($appointment && ! empty($data['patient_id']) && (int) $data['patient_id'] !== $patientId) {
            return response()->json([
                'message' => 'Patient does not match the appointment.',
            ], 422);
        }

        $payload = array_merge($vitalValues, [
            'patient_id' => $patientId,
            'appointment_id' => $appointment ? (int) $appointment->appointment_id : null,
            'recorded_at' => now(),
        ]);

        $existing = null;
        if ($appointment) {
            $existing = Vital::query()
                ->where('appointment_id', (int) $appointment->appointment_id)
                ->orderByDesc('vital_id')
                ->first();
        }

        if ($existing) {
            // Go through the model: the query builder's update() skips casts and
            // would write the vital signs as plaintext.
            $vital = Vital::findOrFail((int) $existing->vital_id);
            $vital->fill($payload)->save();

            $vitalId = (int) $vital->vital_id;
            $action = 'patient_vitals_updated';
        } else {
            // insertGetId() bypasses casts too, so use create() instead.
            $vitalId = (int) Vital::create($payload)->vital_id;
            $action = 'patient_vitals_created';
        }

        LogEntry::write(
            (int) $currentUser->user_id,
            $action,
            'vitals',
            $vitalId,
            [
                'patient_id' => $patientId,
                'appointment_id' => $appointment ? (int) $appointment->appointment_id : null,
            ]
        );

        $vital = Vital::query()
            ->leftJoin('appointments', 'vitals.appointment_id', '=', 'appointments.appointment_id')
            ->leftJoin('users as doctors', 'appointments.doctor_id', '=', 'doctors.user_id')
            ->where('vitals.vital_id', $vitalId)
            ->select([
                'vitals.*',
                'appointments.appointment_datetime',
                'appointments.doctor_id',
                'doctors.firstname as doctor_firstname',
                'doctors.middlename as doctor_middlename',
                'doctors.lastname as doctor_lastname',
            ])
            ->first();

        return response()->json($vital, $existing ? 200 : 201);
    }

    public function updateVital(Request $request, $vital)
    {
        $currentUser = $request->user();
        if (! $currentUser || $currentUser->role === 'patient') {
            abort(403);
        }

        $vitalRow = Vital::query()->where('vital_id', (int) $vital)->first();
        if (! $vitalRow) {
            return response()->json([
                'message' => 'Vital record not found.',
            ], 404);
        }

        $data = $request->validate([
            'patient_id' => ['required', 'integer', 'exists:users,user_id'],
            'height_cm' => ['nullable', 'numeric', 'min:0', 'max:999.99'],
            'weight_kg' => ['nullable', 'numeric', 'min:0', 'max:999.99'],
            'blood_pressure' => ['nullable', 'string', 'max:20'],
            'temperature' => ['nullable', 'numeric', 'min:0', 'max:99.9'],
            'pulse_rate' => ['nullable', 'integer', 'min:0', 'max:999'],
        ]);

        if ((int) $vitalRow->patient_id !== (int) $data['patient_id']) {
            return response()->json([
                'message' => 'Vital record does not belong to this patient.',
            ], 422);
        }

        $vitalValues = [
            'height_cm' => array_key_exists('height_cm', $data) ? $data['height_cm'] : null,
            'weight_kg' => array_key_exists('weight_kg', $data) ? $data['weight_kg'] : null,
            'blood_pressure' => isset($data['blood_pressure']) ? trim((string) $data['blood_pressure']) : null,
            'temperature' => array_key_exists('temperature', $data) ? $data['temperature'] : null,
            'pulse_rate' => array_key_exists('pulse_rate', $data) ? $data['pulse_rate'] : null,
        ];

        if ($vitalValues['blood_pressure'] === '') {
            $vitalValues['blood_pressure'] = null;
        }

        $hasAnyValue = false;
        foreach ($vitalValues as $value) {
            if ($value !== null && $value !== '') {
                $hasAnyValue = true;
                break;
            }
        }

        if (! $hasAnyValue) {
            return response()->json([
                'message' => 'Provide at least one vital sign.',
            ], 422);
        }

        // Go through the model: the query builder's update() skips casts and
        // would write the vital signs as plaintext.
        $vitalRow->fill($vitalValues)->save();

        LogEntry::write(
            (int) $currentUser->user_id,
            'patient_vitals_updated',
            'vitals',
            (int) $vitalRow->vital_id,
            [
                'patient_id' => (int) $vitalRow->patient_id,
                'appointment_id' => $vitalRow->appointment_id ? (int) $vitalRow->appointment_id : null,
            ]
        );

        $updated = Vital::query()
            ->leftJoin('appointments', 'vitals.appointment_id', '=', 'appointments.appointment_id')
            ->leftJoin('users as doctors', 'appointments.doctor_id', '=', 'doctors.user_id')
            ->where('vitals.vital_id', (int) $vitalRow->vital_id)
            ->select([
                'vitals.*',
                'appointments.appointment_datetime',
                'appointments.doctor_id',
                'doctors.firstname as doctor_firstname',
                'doctors.middlename as doctor_middlename',
                'doctors.lastname as doctor_lastname',
            ])
            ->first();

        if ($updated) {
            PiiSearch::decryptAliases($updated, ['doctor_firstname', 'doctor_middlename', 'doctor_lastname']);
        }

        return response()->json($updated, 200);
    }

    public function printPatientReport(Request $request)
    {
        $currentUser = $request->user();
        if (! $currentUser || ! in_array(strtolower((string) $currentUser->role), ['admin', 'doctor'])) {
            abort(403);
        }

        $data = $request->validate([
            'patient_id' => ['required', 'integer', 'exists:users,user_id'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date'],
        ]);

        $patient = User::query()->findOrFail((int) $data['patient_id']);
        if ($patient->role !== 'patient') {
            abort(404, 'User is not a patient.');
        }

        $start = ! empty($data['start_date'])
            ? Carbon::parse($data['start_date'])->startOfDay()
            : now()->startOfMonth();
        $end = ! empty($data['end_date'])
            ? Carbon::parse($data['end_date'])->endOfDay()
            : now()->endOfDay();

        if ($start->gt($end)) {
            [$start, $end] = [$end->copy()->startOfDay(), $start->copy()->endOfDay()];
        }

        // Medical background
        $medicalBackgrounds = MedicalBackground::query()
            ->where('patient_id', $patient->user_id)
            ->orderBy('category')
            ->orderByDesc('created_at')
            ->get();

        // Appointments within date range
        $appointments = Appointment::query()
            ->with(['doctor', 'services'])
            ->where('patient_id', $patient->user_id)
            ->whereBetween('appointment_datetime', [$start, $end])
            ->orderByDesc('appointment_datetime')
            ->get();

        // Completed visits (completed appointments with transactions)
        $completedVisits = Transaction::query()
            ->whereHas('appointment', function ($q) use ($patient) {
                $q->where('patient_id', $patient->user_id)->where('status', 'completed');
            })
            ->with(['appointment.doctor', 'appointment.services'])
            ->whereBetween('transaction_datetime', [$start, $end])
            ->orderByDesc('transaction_datetime')
            ->get();

        // Prescriptions within date range
        $prescriptions = Prescription::query()
            ->with(['doctor', 'items'])
            ->whereHas('transaction.appointment', function ($q) use ($patient) {
                $q->where('patient_id', $patient->user_id);
            })
            ->whereBetween('prescribed_datetime', [$start, $end])
            ->orderByDesc('prescribed_datetime')
            ->get();

        // Transactions within date range
        $transactions = Transaction::query()
            ->whereHas('appointment', function ($q) use ($patient) {
                $q->where('patient_id', $patient->user_id);
            })
            ->with(['appointment.doctor', 'appointment.services'])
            ->whereBetween('transaction_datetime', [$start, $end])
            ->orderByDesc('transaction_datetime')
            ->get();

        // All-time stats for patient summary
        $allAppointments = Appointment::query()->where('patient_id', $patient->user_id)->get();
        $totalAppointments = $allAppointments->count();
        $completedCount = $allAppointments->where('status', 'completed')->count();
        $cancelledCount = $allAppointments->where('status', 'cancelled')->count();
        $allMedBg = MedicalBackground::query()->where('patient_id', $patient->user_id)->get();
        $allergiesCount = $allMedBg->whereIn('category', ['allergy_food', 'allergy_drug'])->count();
        $conditionsCount = $allMedBg->where('category', 'condition')->count();
        $allPrescriptions = Prescription::query()
            ->whereHas('transaction.appointment', function ($q) use ($patient) {
                $q->where('patient_id', $patient->user_id);
            })
            ->count();
        $totalPaid = (float) Transaction::query()
            ->whereHas('appointment', function ($q) use ($patient) {
                $q->where('patient_id', $patient->user_id);
            })
            ->where('payment_status', 'paid')
            ->sum('amount');

        $summary = [
            'total_appointments' => $totalAppointments,
            'completed_visits' => $completedCount,
            'cancelled_appointments' => $cancelledCount,
            'allergies_recorded' => $allergiesCount,
            'active_conditions' => $conditionsCount,
            'prescriptions_issued' => $allPrescriptions,
            'total_amount_paid' => round($totalPaid, 2),
        ];

        $reportPeriodLabel = $start->isSameDay($end)
            ? $start->format('F j, Y')
            : $start->format('F j, Y').' - '.$end->format('F j, Y');

        // Role label + signature of whoever generated the report, so the
        // print view shows the correct signatory instead of always "Administrator".
        $generatedByRole = $currentUser ? $this->roleLabel((string) $currentUser->role) : 'Administrator';
        $generatedBySignature = $currentUser ? $currentUser->signature_url : null;

        return response()->view('print.patient_reports', [
            'clinicName' => 'OPOL PRIMARY HEALTHCARE CLINIC',
            'embedded' => $request->boolean('embed'),
            'reportPeriodLabel' => $reportPeriodLabel,
            'generatedOn' => now(),
            'generatedBy' => $this->userDisplayName($currentUser, 'Administrator'),
            'generatedByRole' => $generatedByRole,
            'generatedBySignature' => $generatedBySignature,
            'patient' => $patient,
            'medicalBackgrounds' => $medicalBackgrounds,
            'appointments' => $appointments,
            'completedVisits' => $completedVisits,
            'prescriptions' => $prescriptions,
            'transactions' => $transactions,
            'summary' => $summary,
        ]);
    }

    private function roleLabel(string $role): string
    {
        return match ($role) {
            'admin' => 'Administrator',
            'doctor' => 'Doctor',
            'receptionist' => 'Receptionist',
            'laboratory', 'laboratory_personnel' => 'Laboratory Personnel',
            'patient' => 'Patient',
            default => 'Staff',
        };
    }

    private function userDisplayName($user, string $fallback = 'User'): string
    {
        if (! $user) {
            return $fallback;
        }

        $name = trim(implode(' ', array_filter([
            $user->firstname ?? null,
            $user->middlename ?? null,
            $user->lastname ?? null,
        ], function ($value) {
            return trim((string) $value) !== '';
        })));

        if ($name !== '') {
            return $name;
        }

        $email = trim((string) ($user->email ?? ''));
        if ($email !== '') {
            return $email;
        }

        return $fallback;
    }
}
