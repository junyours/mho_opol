<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Crypt;
use Throwable;

/**
 * Search support for columns that are encrypted at rest.
 *
 * Non-deterministic encryption cannot be matched with LIKE, so free-text search
 * runs in two stages:
 *
 *   1. **Blind index (fast path).** `WHERE firstname_hash = ?` matches when the
 *      term is the *complete* stored value ("Angela", or a full phone number).
 *      Indexed, so it stays fast on large tables.
 *   2. **PHP fallback (slow path).** If the indexed query found nothing, walk
 *      the filtered table in batches, decrypt each row and apply the original
 *      prefix / substring rules in PHP. This is what keeps "Ang" → "Angela"
 *      and "%Reyes%" → "Reyes Jr." working.
 *
 * The fallback caps the number of *matches* it returns, never the number of
 * candidates it inspects. A candidate cap silently hides matches (whether a
 * record is found would depend on its position in the table), whereas a result
 * cap only trims rows that pagination could not have shown anyway. Batch size
 * bounds memory; it does not bound coverage.
 */
final class PiiSearch
{
    /**
     * Encrypted `users` column => [blind-index column, hash the digits only].
     *
     * @var array<string, array{0: string, 1: bool}>
     */
    public const USER_INDEXES = [
        'firstname' => ['firstname_hash', false],
        'lastname' => ['lastname_hash', false],
        'middlename' => ['middlename_hash', false],
        'address' => ['address_hash', false],
        'contact_number' => ['contact_number_hash', true],
        'nationality' => ['nationality_hash', false],
        'philhealth_number' => ['philhealth_number_hash', true],
    ];

    /**
     * Rows decrypted per batch while scanning for a partial match.
     *
     * The scan covers the whole filtered table, so this bounds memory only.
     */
    public const SCAN_CHUNK = 500;

    /**
     * Upper bound on the number of *matches* a fallback returns.
     *
     * Deliberately a result cap rather than a candidate cap: shortening a
     * result list only trims rows beyond the first few pages, while capping the
     * candidates looked at would report "no results" for records that exist.
     */
    public const RESULT_CAP = 200;

    /**
     * Shortest term that triggers the slow fallback scan.
     *
     * Exact matches through the blind index are unaffected - only the
     * substring scan, which would otherwise decrypt the whole table for a
     * single character, is skipped.
     */
    public const MIN_FALLBACK_LENGTH = 2;

    /**
     * OR in an equality condition per blind index for a single free-text term.
     *
     * Accepts either builder because a closure passed to `Eloquent\Builder::where()`
     * is handed the underlying `Query\Builder`.
     *
     * @param  array<string, array{0: string, 1: bool}>  $indexes
     */
    public static function orWhereIndexed(EloquentBuilder|QueryBuilder $query, string $term, array $indexes = self::USER_INDEXES, ?string $table = null): bool
    {
        $added = false;
        $prefix = $table ? $table.'.' : '';

        foreach ($indexes as [$hashColumn, $digitsOnly]) {
            $digest = self::indexDigest($term, $digitsOnly);

            if ($digest === null) {
                continue;
            }

            $query->orWhere($prefix.$hashColumn, $digest);
            $added = true;
        }

        return $added;
    }

    /**
     * AND in an equality condition for one specific encrypted column.
     *
     * @param  array<string, array{0: string, 1: bool}>  $indexes
     */
    public static function whereIndexed(EloquentBuilder|QueryBuilder $query, string $column, string $term, array $indexes = self::USER_INDEXES, ?string $table = null): bool
    {
        if (! isset($indexes[$column])) {
            return false;
        }

        [$hashColumn, $digitsOnly] = $indexes[$column];
        $digest = self::indexDigest($term, $digitsOnly);

        if ($digest === null) {
            return false;
        }

        $query->where(($table ? $table.'.' : '').$hashColumn, $digest);

        return true;
    }

    public static function indexDigest(string $value, bool $digitsOnly = false): ?string
    {
        $value = trim($value);

        if ($value === '') {
            return null;
        }

        return $digitsOnly ? BlindIndex::hashDigits($value) : BlindIndex::hash($value);
    }

    /**
     * Decrypt encrypted columns that arrived through a JOIN alias.
     *
     * `select('doctors.firstname as doctor_firstname')` bypasses the model's
     * `encrypted` cast on the joined table, so those attributes would otherwise
     * serialise as raw ciphertext. Values that are empty or are not ciphertext
     * (legacy plain values) are left untouched.
     *
     * @param  \Illuminate\Database\Eloquent\Model  $model
     * @param  array<int, string>  $aliases
     * @return \Illuminate\Database\Eloquent\Model
     */
    public static function decryptAliases($model, array $aliases)
    {
        foreach ($aliases as $alias) {
            $value = $model->getAttribute($alias);

            // Laravel ciphertext is base64 of a JSON envelope, so it always
            // starts with "eyJ" - a cheap pre-filter before a real decrypt.
            if (! is_string($value) || $value === '' || ! str_starts_with($value, 'eyJ')) {
                continue;
            }

            try {
                $model->setAttribute($alias, Crypt::decryptString($value));
            } catch (Throwable) {
                // Not ciphertext after all - keep the stored value.
            }
        }

        return $model;
    }

    /**
     * PHP equivalent of `column LIKE '%needle%'`, case-insensitive.
     */
    public static function contains(?string $haystack, string $needle): bool
    {
        if ($haystack === null || $haystack === '' || $needle === '') {
            return false;
        }

        return mb_stripos($haystack, $needle) !== false;
    }

    /**
     * PHP equivalent of `column LIKE 'needle%'`, case-insensitive.
     */
    public static function startsWith(?string $haystack, string $needle): bool
    {
        if ($haystack === null || $haystack === '' || $needle === '') {
            return false;
        }

        return mb_stripos($haystack, $needle) === 0;
    }

    /**
     * PHP equivalent of `column LIKE '%needle%'` for phone-like values, where
     * "917 555" should match "+63 917-555-0123".
     */
    public static function digitsContain(?string $haystack, string $needle): bool
    {
        $needle = self::digitsOnly($needle);

        if ($needle === '') {
            return false;
        }

        return str_contains(self::digitsOnly((string) $haystack), $needle);
    }

    public static function digitsOnly(string $value): string
    {
        return preg_replace('/\D+/', '', $value) ?? '';
    }

    /**
     * Split a search string into whitespace-separated tokens, as the previous
     * SQL searches did when matching a full name typed across several columns.
     *
     * @return list<string>
     */
    public static function tokens(string $search): array
    {
        return preg_split('/\s+/u', trim($search), -1, PREG_SPLIT_NO_EMPTY) ?: [];
    }

    /**
     * Ids of users whose name, email or phone contains the given term.
     *
     * Mirrors the pre-encryption SQL searches: substring match on the name
     * columns, email, contact number and the concatenated full name, plus a
     * per-token name match. Used as the PHP fallback by the modules that
     * search *through* a relationship (appointments, transactions, ...).
     *
     * Every user is inspected, not just the first N: a fixed window made the
     * result depend on insertion order, so a matching patient could be reported
     * as "no results" purely because newer rows filled the window first.
     *
     * @return list<int>
     */
    public static function userIdsMatching(string $search, int $limit = self::RESULT_CAP): array
    {
        $search = trim($search);

        if (mb_strlen($search) < self::MIN_FALLBACK_LENGTH) {
            return [];
        }

        $tokens = self::tokens($search);
        $matches = [];

        User::query()
            ->reorder('user_id')
            ->select(['user_id', 'firstname', 'middlename', 'lastname', 'email', 'contact_number'])
            ->chunkById(self::SCAN_CHUNK, function (Collection $users) use (&$matches, $search, $tokens) {
                foreach ($users as $user) {
                    if (self::userMatches($user, $search, $tokens)) {
                        $matches[] = (int) $user->user_id;
                    }
                }
            }, 'user_id', 'user_id');

        return array_slice($matches, 0, max(0, $limit));
    }

    /**
     * Substring rules for a single user, mirroring the pre-encryption SQL.
     *
     * @param  list<string>  $tokens
     */
    private static function userMatches(User $user, string $search, array $tokens): bool
    {
        $fullName = trim(implode(' ', array_filter([
            (string) $user->firstname,
            (string) $user->middlename,
            (string) $user->lastname,
        ], fn ($part) => $part !== '')));

        if (self::contains((string) $user->email, $search)
            || self::contains($user->firstname, $search)
            || self::contains($user->middlename, $search)
            || self::contains($user->lastname, $search)
            || self::digitsContain($user->contact_number, $search)
            || self::contains($fullName, $search)) {
            return true;
        }

        foreach ($tokens as $token) {
            if (self::contains($user->firstname, $token)
                || self::contains($user->middlename, $token)
                || self::contains($user->lastname, $token)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Ids of patients whose first/last name contains the supplied parts, and
     * whose middle name matches when one was given (AND semantics, as used by
     * the walk-in duplicate check).
     *
     * An exact name hits the blind index; anything else falls back to a PHP
     * scan of every patient so partial names still match.
     *
     * @return list<int>
     */
    public static function patientIdsByName(string $first, ?string $middle, string $last, int $limit = 25): array
    {
        $first = trim($first);
        $middle = trim((string) $middle);
        $last = trim($last);

        if ($first === '' || $last === '') {
            return [];
        }

        $indexed = User::query()
            ->where('role', 'patient')
            ->where('firstname_hash', self::indexDigest($first))
            ->where('lastname_hash', self::indexDigest($last))
            ->when($middle !== '', function ($query) use ($middle) {
                $query->where('middlename_hash', self::indexDigest($middle));
            }, function ($query) {
                // An empty middle name stores no hash at all.
                $query->whereNull('middlename_hash');
            })
            ->limit($limit)
            ->pluck('user_id');

        if ($indexed->isNotEmpty()) {
            return $indexed
                ->map(fn ($value) => (int) $value)
                ->filter(fn ($value) => $value > 0)
                ->values()
                ->all();
        }

        // The exact name is not on record, so retry with substring matching
        // ("Maria" vs "Ma.", a dropped middle name, a typo). Every patient is
        // inspected - a bounded window would answer "no duplicate" simply
        // because the earlier record fell outside it, which is exactly the
        // failure a duplicate check must never make.
        $matches = [];

        User::query()
            ->where('role', 'patient')
            ->reorder('user_id')
            ->select(['user_id', 'firstname', 'middlename', 'lastname'])
            ->chunkById(self::SCAN_CHUNK, function (Collection $patients) use (&$matches, $first, $middle, $last) {
                foreach ($patients as $patient) {
                    if (! self::contains($patient->firstname, $first) || ! self::contains($patient->lastname, $last)) {
                        continue;
                    }

                    $middleMatches = $middle !== ''
                        ? self::contains($patient->middlename, $middle)
                        : trim((string) $patient->middlename) === '';

                    if ($middleMatches) {
                        $matches[] = (int) $patient->user_id;
                    }
                }
            }, 'user_id', 'user_id');

        return array_slice($matches, 0, max(0, $limit));
    }

    /**
     * Paginate an already-filtered in-memory collection.
     *
     * @param  Collection<int, mixed>  $items
     */
    public static function paginateCollection(Collection $items, int $perPage, int $page, array $query = []): LengthAwarePaginator
    {
        $page = max(1, $page);
        $total = $items->count();
        $slice = $items->slice(($page - 1) * $perPage, $perPage)->values();

        return new LengthAwarePaginator($slice, $total, $perPage, $page, [
            'path' => request()->url(),
            'query' => $query,
        ]);
    }
}
