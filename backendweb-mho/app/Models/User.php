<?php

namespace App\Models;

use App\Models\Concerns\HasBlindIndexes;
use App\Support\BlindIndex;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens;
    use HasBlindIndexes;
    use HasFactory;
    use Notifiable;
    use SoftDeletes;

    protected $table = 'users';

    protected $primaryKey = 'user_id';

    protected $fillable = [
        'uuid',
        'parent_user_id',
        'email',
        'password_hash',
        'role',
        'status',
        'language_pref',
        'firstname',
        'lastname',
        'middlename',
        'birthdate',
        'sex',
        'civil_status',
        'nationality',
        'address',
        'barangay_id',
        'contact_number',
        'emergency_contact',
        'emergency_contact_number',
        'occupation',
        'philhealth_number',
        'philhealth_member',
        'prc_license',
        'ptr_number',
        'designation',
        'employment_status',
        'active_in_service',
        'signature_path',
        'prof_path',
        'employee_number',
        'hire_date',
        'is_dependent',
        'account_activated',
        'from_opol',
        'relationship',
        'is_first_login',
        'must_change_credentials',
        'password_reset_token',
        'password_reset_expires_at',
        'fcm_token',
    ];

    protected $hidden = [
        'password_hash',
        'password_reset_token',
        // A device identifier only the push service needs, so it stays out of
        // every serialised user payload.
        'fcm_token',
    ];

    protected $casts = [
        // Encrypted PII. Encryption is non-deterministic, so these values can
        // never be compared or sorted in SQL - the companion *_hash blind
        // indexes below are what SQL predicates must use instead.
        'firstname' => 'encrypted',
        'lastname' => 'encrypted',
        'middlename' => 'encrypted',
        'sex' => 'encrypted',
        'civil_status' => 'encrypted',
        'nationality' => 'encrypted',
        'address' => 'encrypted',
        'contact_number' => 'encrypted',
        'emergency_contact' => 'encrypted',
        'emergency_contact_number' => 'encrypted',
        'occupation' => 'encrypted',
        'philhealth_number' => 'encrypted',

        // A BIR tax identifier, so genuinely private. Unlike the rest of this
        // block it has no companion *_hash column: nothing ever filters, sorts
        // or aggregates on it, so there is no SQL predicate to serve.
        'ptr_number' => 'encrypted',

        // birthdate stays plaintext so age math keeps working; birth_year is
        // derived on save and indexed for the age buckets.
        'birthdate' => 'date',
        // Plaintext on purpose: the "patients per barangay" report groups and
        // joins on this column, which encrypted values can never support.
        'barangay_id' => 'integer',
        'hire_date' => 'date',
        'is_dependent' => 'bool',
        'account_activated' => 'bool',
        'from_opol' => 'bool',
        'philhealth_member' => 'bool',
        'active_in_service' => 'bool',
        'is_first_login' => 'bool',
        'must_change_credentials' => 'bool',
        'password_reset_expires_at' => 'datetime',
    ];

    protected $appends = [
        'must_change_credentials',
        'has_pending_verification',
        'in_queue',
        'current_role',
        'signature_url',
        'prof_path_url',
        'barangay_name',
        'barangay_is_official',
        'last_login_at',
    ];

    /**
     * Per-request memo for getLastLoginAtAttribute(). Keyed by user_id so a
     * list endpoint costs at most one query per distinct user instead of one
     * per serialisation.
     *
     * @var array<int, string|null>
     */
    protected static array $lastLoginCache = [];

    /**
     * Encrypted attributes that appear in a SQL predicate, mapped to their
     * companion blind-index column. Every other encrypted attribute is only
     * ever compared in PHP, where the cast has already decrypted it, so it
     * needs no hash column.
     *
     * @return array<string, string>
     */
    protected function blindIndexMap(): array
    {
        return [
            'firstname' => 'firstname_hash',
            'lastname' => 'lastname_hash',
            'middlename' => 'middlename_hash',
            'address' => 'address_hash',
            'contact_number' => 'contact_number_hash',
            'nationality' => 'nationality_hash',
            'philhealth_number' => 'philhealth_number_hash',
        ];
    }

    protected function blindIndexDigest(string $source, mixed $value): ?string
    {
        $string = is_scalar($value) ? (string) $value : null;

        // Index by digits only so "0917-555-0123" and "0917 555 0123" match.
        if (in_array($source, ['contact_number', 'philhealth_number'], true)) {
            return BlindIndex::hashDigits($string);
        }

        return BlindIndex::hash($string);
    }

    protected static function booted(): void
    {
        static::creating(function (self $user) {
            $currentUuid = is_string($user->uuid ?? null) ? trim((string) $user->uuid) : '';
            if ($currentUuid === '') {
                $user->uuid = (string) Str::uuid();
            }

            if (! in_array($user->role, ['doctor', 'receptionist', 'triage_staff'], true)) {
                return;
            }

            $current = is_string($user->employee_number) ? trim($user->employee_number) : '';
            if ($current !== '') {
                return;
            }

            $user->employee_number = self::nextEmployeeNumberForRole((string) $user->role);
        });

        // Keep the plaintext birth_year in sync so the age-bucket dashboards
        // never have to decrypt every patient row.
        static::saving(function (self $user) {
            if (! $user->isDirty('birthdate')) {
                return;
            }

            $birthdate = $user->birthdate;

            $user->birth_year = $birthdate ? (int) $birthdate->year : null;
        });
    }

    private static function employeePrefixForRole(string $role): ?string
    {
        return match (strtolower($role)) {
            'doctor' => 'DTR',
            'receptionist' => 'RCP',
            'triage_staff' => 'TRG',
            default => null,
        };
    }

    private static function nextEmployeeNumberForRole(string $role): ?string
    {
        $prefix = self::employeePrefixForRole($role);
        if (! $prefix) {
            return null;
        }

        return DB::transaction(function () use ($prefix) {
            $latest = DB::table('users')
                ->select('employee_number')
                ->where('employee_number', 'like', $prefix.'-%')
                ->orderBy('employee_number', 'desc')
                ->lockForUpdate()
                ->first();

            $latestValue = is_object($latest) ? ($latest->employee_number ?? null) : null;
            $latestValue = is_string($latestValue) ? trim($latestValue) : '';

            $next = 1;
            if ($latestValue !== '') {
                $pattern = '/^'.preg_quote($prefix, '/').'-([0-9]{4})$/';
                if (preg_match($pattern, $latestValue, $m)) {
                    $next = ((int) $m[1]) + 1;
                }
            }

            return $prefix.'-'.str_pad((string) $next, 4, '0', STR_PAD_LEFT);
        });
    }

    public function getAuthPassword(): string
    {
        return $this->password_hash;
    }

    public function parent()
    {
        return $this->belongsTo(self::class, 'parent_user_id', 'user_id');
    }

    public function children()
    {
        return $this->hasMany(self::class, 'parent_user_id', 'user_id');
    }

    public function barangay()
    {
        return $this->belongsTo(Barangay::class, 'barangay_id', 'barangay_id');
    }

    /**
     * Human-readable barangay for any screen that renders a patient's address.
     *
     * Resolved from the memoised barangay reference map rather than the loaded
     * relation, so a patient list of 100 rows costs no extra queries and the
     * label is present even when the relation was not eager loaded.
     */
    public function getBarangayNameAttribute(): ?string
    {
        return Barangay::nameFor($this->barangay_id ? (int) $this->barangay_id : null);
    }

    /**
     * True when the patient lives in one of the 14 seeded Opol barangays.
     *
     * The payment screen reads this to default the discount to the Local
     * Resident Subsidy. Comes from the same memoised reference map as
     * barangay_name, so it adds no queries to a patient list.
     */
    public function getBarangayIsOfficialAttribute(): bool
    {
        return Barangay::isOfficial($this->barangay_id ? (int) $this->barangay_id : null);
    }

    
    public function getLastLoginAtAttribute(): ?string
    {
        if (! $this->exists || ! $this->user_id) {
            return null;
        }

        $key = (int) $this->user_id;

        if (! array_key_exists($key, self::$lastLoginCache)) {
            self::$lastLoginCache[$key] = LogEntry::query()
                ->where('user_id', $key)
                ->where('action', 'auth_login')
                ->max('created_at');
        }

        return self::$lastLoginCache[$key];
    }

    public function accessiblePatientIds(): array
    {
        $selfId = (int) $this->user_id;

        if ($this->role !== 'patient') {
            return [$selfId];
        }

        if ((bool) $this->is_dependent) {
            return [$selfId];
        }

        $childIds = $this->children()->pluck('user_id')->map(fn ($id) => (int) $id)->all();
        array_unshift($childIds, $selfId);

        return array_values(array_unique($childIds));
    }

    public function canAccessPatientId(int $patientId): bool
    {
        return in_array((int) $patientId, $this->accessiblePatientIds(), true);
    }

    public function doctorSchedules()
    {
        return $this->hasMany(DoctorSchedule::class, 'doctor_id', 'user_id');
    }

    public function patientVerifications()
    {
        return $this->hasMany(PatientVerification::class, 'patient_id', 'user_id');
    }

    public function processedVerifications()
    {
        return $this->hasMany(PatientVerification::class, 'verified_by', 'user_id');
    }

    public function getMustChangeCredentialsAttribute(): bool
    {
        if ($this->role !== 'patient') {
            return (bool) $this->is_first_login;
        }

        if (array_key_exists('must_change_credentials', $this->attributes)) {
            return (bool) $this->attributes['must_change_credentials'];
        }

        return (bool) $this->is_first_login;
    }

    public function getHasPendingVerificationAttribute(): bool
    {
        if ($this->role !== 'patient') {
            return false;
        }

        // Use pre-loaded subquery value when available (eliminates N+1)
        if (array_key_exists('pending_verification_exists', $this->attributes)) {
            return (bool) $this->attributes['pending_verification_exists'];
        }

        if (! $this->exists || ! $this->user_id) {
            return false;
        }

        return $this->patientVerifications()
            ->where('status', 'pending')
            ->exists();
    }

    public function getInQueueAttribute(): bool
    {
        return \Illuminate\Support\Facades\DB::table('queues')
            ->join('appointments', 'queues.appointment_id', '=', 'appointments.appointment_id')
            ->where('appointments.patient_id', $this->user_id)
            ->whereDate('queues.queue_datetime', now()->toDateString())
            ->whereIn('queues.status', ['waiting', 'serving', 'awaiting_payment', 'skipped', 'on_hold'])
            ->whereNull('queues.deleted_at')
            ->exists();
    }

    public function getCurrentRoleAttribute(): array
    {
        return [
            'role_name' => $this->role,
        ];
    }

    public function getPersonalInformationAttribute(): object
    {
        $fullName = trim(implode(' ', array_filter([
            $this->firstname,
            $this->middlename,
            $this->lastname,
        ], function ($v) {
            return (string) $v !== '';
        })));

        if ($fullName === '') {
            $fullName = $this->email ?? 'User';
        }

        return (object) [
            'full_name' => $fullName,
            'first_name' => $this->firstname,
            'middle_name' => $this->middlename,
            'last_name' => $this->lastname,
            'birthdate' => $this->birthdate,
            'sex' => $this->sex,
            'address' => $this->address,
            'mobile_number' => $this->contact_number,
        ];
    }

    public function getSignatureUrlAttribute(): ?string
    {
        $path = $this->signature_path;
        if (! is_string($path) || trim($path) === '') {
            return null;
        }

        if (! Storage::disk('public')->exists($path)) {
            return null;
        }

        $routeUserKey = is_string($this->uuid ?? null) && trim((string) $this->uuid) !== ''
            ? $this->uuid
            : $this->user_id;

        return url('/signatures/'.$routeUserKey);
    }

    public function getProfPathUrlAttribute(): ?string
    {
        $path = $this->prof_path ?? null;
        if (! is_string($path) || trim($path) === '') {
            return null;
        }

        if (! Storage::disk('public')->exists($path)) {
            return null;
        }

        $routeUserKey = is_string($this->uuid ?? null) && trim((string) $this->uuid) !== ''
            ? $this->uuid
            : $this->user_id;

        return url('/profiles/'.$routeUserKey);
    }

    public static function findByPublicIdentifier($value): ?self
    {
        if ($value === null) {
            return null;
        }

        $key = trim((string) $value);
        if ($key === '') {
            return null;
        }

        if (Str::isUuid($key)) {
            return static::query()->where('uuid', $key)->first();
        }

        if (ctype_digit($key)) {
            return static::query()->where('user_id', (int) $key)->first();
        }

        return null;
    }

    public function resolveRouteBinding($value, $field = null)
    {
        if (is_string($field) && trim($field) !== '') {
            return parent::resolveRouteBinding($value, $field);
        }

        $user = self::findByPublicIdentifier($value);
        if (! $user) {
            abort(404);
        }

        return $user;
    }
}
