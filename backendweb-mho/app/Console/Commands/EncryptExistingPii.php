<?php

namespace App\Console\Commands;

use App\Support\BlindIndex;
use App\Support\EncryptedFile;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Throwable;


class EncryptExistingPii extends Command
{
    protected $signature = 'pii:encrypt-existing
                            {--dry-run : Report what would change without writing anything}';

    protected $description = 'One-time backfill: encrypt legacy plaintext PII and populate the blind-index columns';

    private const CHUNK = 500;

  
    private const TABLES = [
        'users' => [
            'pk' => 'user_id',
            'encrypt' => [
                'firstname', 'lastname', 'middlename', 'sex', 'civil_status', 'nationality',
                'address', 'contact_number', 'emergency_contact', 'emergency_contact_number',
                'occupation', 'philhealth_number', 'ptr_number',
            ],
            'hashes' => [
                'firstname' => 'firstname_hash',
                'lastname' => 'lastname_hash',
                'middlename' => 'middlename_hash',
                'address' => 'address_hash',
                'contact_number' => 'contact_number_hash',
                'nationality' => 'nationality_hash',
                'philhealth_number' => 'philhealth_number_hash',
            ],
            'digits' => ['contact_number', 'philhealth_number'],
        ],
        'appointments' => [
            'pk' => 'appointment_id',
            'encrypt' => ['reason_for_visit'],
            'hashes' => ['reason_for_visit' => 'reason_for_visit_hash'],
            'digits' => [],
        ],
        'medical_backgrounds' => [
            'pk' => 'medical_background_id',
            'encrypt' => ['name', 'notes', 'diagnosis_date', 'procedure_date'],
            'hashes' => [],
            'digits' => [],
        ],
        'vitals' => [
            'pk' => 'vital_id',
            'encrypt' => ['height_cm', 'weight_kg', 'blood_pressure', 'temperature', 'pulse_rate'],
            'hashes' => [],
            'digits' => [],
        ],
        'lab_requests' => [
            'pk' => 'lab_request_id',
            'encrypt' => ['remarks'],
            'hashes' => [],
            'digits' => [],
        ],
        'lab_results' => [
            'pk' => 'lab_result_id',
            'encrypt' => ['result', 'findings', 'notes', 'staff_remarks'],
            'hashes' => [],
            'digits' => [],
        ],
        'prescriptions' => [
            'pk' => 'prescription_id',
            'encrypt' => ['notes'],
            'hashes' => [],
            'digits' => [],
        ],
        'prescription_items' => [
            'pk' => 'item_id',
            'encrypt' => ['medicine_name', 'dosage', 'frequency', 'duration', 'instructions'],
            'hashes' => [],
            'digits' => [],
        ],
        'transactions' => [
            'pk' => 'transaction_id',
            'encrypt' => ['diagnosis', 'treatment_notes'],
            'hashes' => [],
            'digits' => [],
        ],
        'messages' => [
            'pk' => 'message_id',
            'encrypt' => ['message_text'],
            'hashes' => [],
            'digits' => [],
        ],
        'notifications' => [
            'pk' => 'notification_id',
            'encrypt' => ['title', 'message'],
            'hashes' => [],
            'digits' => [],
        ],
        'patient_verifications' => [
            'pk' => 'verification_id',
            'encrypt' => ['remarks'],
            'hashes' => [],
            'digits' => [],
        ],
    ];

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');

        if ($dryRun) {
            $this->warn('Dry run: no data will be written.');
        }

        foreach (self::TABLES as $table => $config) {
            $this->encryptTable($table, $config, $dryRun);
        }

        $this->encryptStoredFiles($dryRun);

        if (! $dryRun) {
            $this->deriveBirthYears();
        }

        $this->info($dryRun ? 'Dry run complete.' : 'PII backfill complete.');

        return self::SUCCESS;
    }

    /**
     * Upload roots that hold PII documents. Every file under them is encrypted
     * byte-for-byte, so orphaned leftovers are covered too - not just the files
     * the `*_path` columns still point at.
     *
     * @var array<int, string>
     */
    private const FILE_DIRECTORIES = ['profiles', 'signatures', 'verifications', 'receipts'];

    private function encryptStoredFiles(bool $dryRun): void
    {
        foreach (self::FILE_DIRECTORIES as $directory) {
            $scanned = 0;
            $encrypted = 0;

            foreach (EncryptedFile::disk()->allFiles($directory) as $path) {
                $scanned++;

                if (EncryptedFile::isEncrypted($path)) {
                    continue;
                }

                if ($dryRun || EncryptedFile::encryptInPlace($path)) {
                    $encrypted++;
                }
            }

            $this->line(sprintf(
                '%-22s %d / %d file(s) %s',
                $directory.'/',
                $encrypted,
                $scanned,
                $dryRun ? 'would encrypt' : 'encrypted'
            ));
        }
    }

    private function encryptTable(string $table, array $config, bool $dryRun): void
    {
        $pk = $config['pk'];
        $columns = $config['encrypt'];
        $hashes = $config['hashes'];
        $digits = $config['digits'];

        $total = DB::table($table)->count();

        if ($total === 0) {
            $this->line(sprintf('%-22s no rows', $table));

            return;
        }

        $changed = 0;

        DB::table($table)
            ->select(array_merge([$pk], $columns, array_values($hashes)))
            ->orderBy($pk)
            ->chunkById(self::CHUNK, function ($rows) use ($table, $pk, $columns, $hashes, $digits, $dryRun, &$changed) {
                foreach ($rows as $row) {
                    $update = [];

                    foreach ($columns as $column) {
                        $value = $row->$column ?? null;

                        // Empty strings are encrypted too: an `encrypted` cast
                        // cannot decrypt '' any more than it can decrypt a name.
                        if ($value === null || $this->isEncrypted((string) $value)) {
                            continue;
                        }

                        $update[$column] = Crypt::encryptString((string) $value);
                    }

                    foreach ($hashes as $source => $hashColumn) {
                        // Never rotate an existing index - a re-run must not
                        // invalidate hashes written by the models.
                        if (($row->$hashColumn ?? null) !== null) {
                            continue;
                        }

                        $value = $row->$source ?? null;

                        if ($value === null || $this->isEncrypted((string) $value)) {
                            continue;
                        }

                        $update[$hashColumn] = in_array($source, $digits, true)
                            ? BlindIndex::hashDigits((string) $value)
                            : BlindIndex::hash((string) $value);
                    }

                    if (empty($update)) {
                        continue;
                    }

                    $changed++;

                    if (! $dryRun) {
                        DB::table($table)->where($pk, $row->$pk)->update($update);
                    }
                }
            }, $pk);

        $this->line(sprintf('%-22s %d / %d row(s) %s', $table, $changed, $total, $dryRun ? 'would change' : 'updated'));
    }

    
    private function deriveBirthYears(): void
    {
        $rows = DB::table('users')
            ->select('user_id', 'birthdate', 'birth_year')
            ->whereNotNull('birthdate')
            ->orderBy('user_id')
            ->get();

        $changed = 0;
        $thisYear = (int) date('Y');

        foreach ($rows as $row) {
            $year = (int) substr((string) $row->birthdate, 0, 4);

            if ($year < 1900 || $year > $thisYear) {
                continue;
            }

            if ((int) $row->birth_year === $year) {
                continue;
            }

            DB::table('users')->where('user_id', $row->user_id)->update(['birth_year' => $year]);
            $changed++;
        }

        $this->line(sprintf('%-22s %d birth_year value(s) set', 'users.birth_year', $changed));
    }

  
    private function isEncrypted(string $value): bool
    {
        if (! str_starts_with($value, 'eyJ')) {
            return false;
        }

        try {
            Crypt::decryptString($value);

            return true;
        } catch (Throwable) {
            return false;
        }
    }
}
