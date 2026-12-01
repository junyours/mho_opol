<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class Barangay extends Model
{
    protected $table = 'barangays';

    protected $primaryKey = 'barangay_id';

    protected $fillable = [
        'barangay_code',
        'barangay_name',
        'is_official',
    ];

    protected $casts = [
        'barangay_id' => 'integer',
        'is_official' => 'boolean',
    ];

   
    private static ?Collection $options = null;

    /** @var array<int, string>|null */
    private static ?array $nameMap = null;

    public function patients()
    {
        return $this->hasMany(User::class, 'barangay_id', 'barangay_id');
    }

    /**
     * The 14 Opol barangays, alphabetical - the source for every dropdown.
     */
    public static function options(): Collection
    {
        return self::$options ??= self::query()
            ->orderBy('barangay_name')
            ->get(['barangay_id', 'barangay_code', 'barangay_name', 'is_official']);
    }

    
    public static function flushCache(): void
    {
        self::$options = null;
        self::$nameMap = null;
    }

    /**
     * @return array<int, string> barangay_id => barangay_name
     */
    public static function nameMap(): array
    {
        return self::$nameMap ??= self::query()
            ->orderBy('barangay_id')
            ->pluck('barangay_name', 'barangay_id')
            ->all();
    }

    public static function nameFor(?int $barangayId): ?string
    {
        if (! $barangayId) {
            return null;
        }

        return self::nameMap()[$barangayId] ?? null;
    }

    /**
     * Whether a barangay is one of the 14 seeded Opol barangays (as opposed to a
     * row added later through Barangay Management). Residency in this fixed set
     * is what qualifies a patient for the Local Resident Subsidy.
     */
    public static function isOfficial(?int $barangayId): bool
    {
        if (! $barangayId) {
            return false;
        }

        $barangay = self::options()->firstWhere('barangay_id', (int) $barangayId);

        return $barangay ? (bool) $barangay->is_official : false;
    }

    /**
     * Patient distribution report: how many patients live in each barangay,
     * highest first.
     *
     * Every barangay is always present, including those with zero patients -
     * a barangay that disappears from the report when it drops to zero would
     * read as "no such barangay" rather than "no patients there". Patients with
     * no barangay recorded are reported as a trailing "Unassigned" row instead
     * of being silently dropped.
     *
     * The count runs off the plaintext `barangay_id` column: `users.address` is
     * encrypted at rest, so it can never be grouped on.
     *
     * Two modes, both counted with the project's existing patient convention -
     * `User::where('role', 'patient')`, which already excludes soft-deleted rows:
     *
     *  - No period: the registry snapshot. How many patients are on file per
     *    barangay right now. This is what the live Statistics page shows.
     *  - With a period: how many distinct patients were *served* (a finished
     *    visit - see Appointment::SERVED_STATUSES) inside that period, grouped by
     *    the barangay on their record. Same reader, different question: who did
     *    we actually reach between these dates, rather than who is on file.
     *
     * `is_official` travels with every row so the Statistics report can keep
     * the 14 seeded barangays and the barangays added through Barangay
     * Management in two separately ranked groups that never mix.
     *
     * @param  \Illuminate\Support\Carbon|null  $start  Period start, inclusive. Null for the registry snapshot.
     * @param  \Illuminate\Support\Carbon|null  $end    Period end, inclusive.
     * @param  string  $scope  all | opol | outside | barangay - narrows the patients counted.
     * @param  int|null  $barangayId  The one barangay when $scope is "barangay".
     * @return Collection<int, array{barangay_id: int|null, barangay_code: string|null, barangay_name: string, patient_count: int, is_official: bool}>
     */
    public static function patientDistribution(?Carbon $start = null, ?Carbon $end = null, string $scope = 'all', ?int $barangayId = null): Collection
    {
        $period = $start !== null;

        $counts = $period
            ? self::applyScope(self::servedVisits($start, $end), $scope, $barangayId)
                ->whereNotNull('users.barangay_id')
                ->selectRaw('users.barangay_id as barangay_id, COUNT(DISTINCT appointments.patient_id) as patient_count')
                ->groupBy('users.barangay_id')
                ->pluck('patient_count', 'barangay_id')
            : self::applyScope(User::query()->where('role', 'patient'), $scope, $barangayId)
                ->whereNotNull('barangay_id')
                ->selectRaw('barangay_id, COUNT(*) as patient_count')
                ->groupBy('barangay_id')
                ->pluck('patient_count', 'barangay_id');

        $rows = self::options()->map(fn (self $barangay): array => [
            'barangay_id' => (int) $barangay->barangay_id,
            'barangay_code' => $barangay->barangay_code,
            'barangay_name' => $barangay->barangay_name,
            'patient_count' => (int) ($counts[(int) $barangay->barangay_id] ?? 0),
            'is_official' => (bool) $barangay->is_official,
        ]);

        $unassigned = $period
            ? self::applyScope(self::servedVisits($start, $end), $scope, $barangayId)
                ->whereNull('users.barangay_id')
                ->distinct()
                ->count('appointments.patient_id')
            : self::applyScope(User::query()->where('role', 'patient'), $scope, $barangayId)
                ->whereNull('barangay_id')
                ->count();

        if ($unassigned > 0) {
            $rows->push([
                'barangay_id' => null,
                'barangay_code' => null,
                'barangay_name' => 'Unassigned',
                'patient_count' => $unassigned,
                'is_official' => false,
            ]);
        }

        return $rows
            ->sortByDesc('patient_count')
            ->values();
    }

    /**
     * Distinct patients served inside the period under the same residency /
     * barangay scope the report is limited to.
     */
    public static function servedPatientCount(Carbon $start, Carbon $end, string $scope = 'all', ?int $barangayId = null): int
    {
        return (int) self::applyScope(self::servedVisits($start, $end), $scope, $barangayId)
            ->distinct()
            ->count('appointments.patient_id');
    }

    /**
     * Narrows a patient query to a residency group or a single barangay.
     * "outside" also covers rows saved before from_opol was filled, because a
     * patient is either on record as living in Opol or not.
     */
    private static function applyScope(Builder $query, string $scope, ?int $barangayId): Builder
    {
        if ($scope === 'barangay') {
            return $barangayId === null
                ? $query->whereRaw('1 = 0')
                : $query->where('users.barangay_id', $barangayId);
        }

        if ($scope === 'opol') {
            return $query->where('users.from_opol', true);
        }

        if ($scope === 'outside') {
            return $query->where(function (Builder $q) {
                $q->where('users.from_opol', false)->orWhereNull('users.from_opol');
            });
        }

        return $query;
    }

    /**
     * Finished visits inside the period, joined to the patient who attended.
     *
     * The join to `users` is hand-written, so the soft-delete scope the User
     * model would normally apply has to be added explicitly - without it a
     * deleted patient's visit would still be counted.
     */
    private static function servedVisits(Carbon $start, Carbon $end): Builder
    {
        return Appointment::query()
            ->join('users', 'users.user_id', '=', 'appointments.patient_id')
            ->whereNull('users.deleted_at')
            ->where('users.role', 'patient')
            ->whereNotNull('appointments.appointment_datetime')
            ->whereBetween('appointments.appointment_datetime', [$start, $end])
            ->whereIn('appointments.status', Appointment::SERVED_STATUSES);
    }
}
