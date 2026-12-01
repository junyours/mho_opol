<?php

namespace Database\Seeders;

use App\Models\Barangay;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class PatientSeeder extends Seeder
{
    /**
     * The clinic's patient registry.
     *
     * The first ten are the household heads (account holders) - the same set the
     * rest of the system has always been seeded with. The five that follow are
     * their dependents: `parent_user_id` points at the head of the household and
     * `is_dependent` is true, which is what `User::accessiblePatientIds()` reads
     * so a parent sees their children's visits alongside their own.
     *
     * Every patient gets a barangay, a birthdate and a sex so the age-bucket and
     * "patients per barangay" reports have something to group: `address` is
     * encrypted at rest, so only the plaintext `barangay_id` column can be
     * counted in SQL. Residency (`from_opol`) is derived from that barangay's
     * `is_official` flag.
     */
    public function run(): void
    {
        // The official flag decides the residency group: a patient seeded into
        // one of the 14 Opol barangays is an Opol resident (from_opol = true);
        // the out-of-town barangays are not official, so their patients stay
        // outside Opol.
        $barangays = Barangay::query()
            ->get(['barangay_id', 'barangay_name', 'is_official'])
            ->keyBy('barangay_name');

        $password = Hash::make('global123');

       
        $patients = [
            ['Juan', 'Dela Cruz', 'juan@patient.com', '1985-03-12', 'Male', 'Married', 'Poblacion', 'Fisherman', '+639171000001', 'Purok 2, Poblacion, Opol'],
            ['Maria', 'Santos', 'maria@patient.com', '1990-07-25', 'Female', 'Married', 'Igpit', 'Public School Teacher', '+639171000002', 'Zone 4, Igpit, Opol'],
            ['Pedro', 'Reyes', 'pedro@patient.com', '1958-11-02', 'Male', 'Married', 'Taboc', 'Retired Government Employee', '+639171000003', 'Purok 1, Taboc, Opol'],
            ['Ana', 'Garcia', 'ana@patient.com', '1996-01-19', 'Female', 'Single', 'Barra', 'Nurse', '+639171000004', 'Zone 3, Barra, Opol'],
            ['Mark', 'Lopez', 'mark@patient.com', '1979-09-30', 'Male', 'Married', 'Awang', 'Tricycle Driver', '+639171000005', 'Purok 5, Awang, Opol'],
            ['Carla', 'Mendoza', 'carla@patient.com', '1962-05-14', 'Female', 'Widowed', 'Bonbon', 'Sari-sari Store Owner', '+639171000006', 'Purok 2, Bonbon, Opol'],
            ['Joshua', 'Flores', 'joshua@patient.com', '2001-06-08', 'Male', 'Single', 'Luyongbonbon', 'College Student', '+639171000007', 'Zone 1, Luyongbonbon, Opol'],
            ['Nicole', 'Castillo', 'nicole@patient.com', '1993-12-21', 'Female', 'Married', 'Nangcaon', 'Call Center Agent', '+639171000008', 'Purok 3, Nangcaon, Opol'],
            ['Kevin', 'Ramos', 'kevin@patient.com', '1988-04-17', 'Male', 'Married', 'Patag', 'Carpenter', '+639171000009', 'Zone 2, Patag, Opol'],
            ['Angela', 'Navarro', 'angela@patient.com', '1999-08-05', 'Female', 'Single', 'Malanang', 'Barangay Health Worker', '+639171000010', 'Purok 4, Malanang, Opol'],
        ];
        $outOfTownPatients = [
            ['Rosario', 'Villanueva', 'rosario@patient.com', '1952-04-19', 'Female', 'Widowed', 'Puntod', 'Retired Seamstress', '+639171000011', 'Zone 6, Puntod, Cagayan de Oro'],
            ['Benjamin', 'Aguilar', 'benjamin@patient.com', '1956-09-02', 'Male', 'Married', 'Iponan', 'Retired Soldier', '+639171000012', 'Purok 3, Iponan, Cagayan de Oro'],
            ['Lourdes', 'Salazar', 'lourdes@patient.com', '1991-02-27', 'Female', 'Single', 'Bugo', 'Factory Worker', '+639171000013', 'Purok 7, Bugo, Cagayan de Oro'],
            ['Efren', 'Marquez', 'efren@patient.com', '1983-11-11', 'Male', 'Married', 'Tablon', 'Delivery Driver', '+639171000014', 'Zone 5, Tablon, Cagayan de Oro'],
            ['Teresa', 'Domingo', 'teresa@patient.com', '1965-06-06', 'Female', 'Separated', 'Kauswagan', 'Market Vendor', '+639171000015', 'Purok 9, Kauswagan, Cagayan de Oro'],
        ];

        foreach ($outOfTownPatients as $patient) {
            [$firstname, $lastname, $email, $birthdate, $sex, $civilStatus, $barangay, $occupation, $mobile, $address] = $patient;
            $barangayRow = $barangays->get($barangay);

            User::firstOrCreate(
                ['email' => $email],
                [
                    'firstname' => $firstname,
                    'lastname' => $lastname,
                    'role' => 'patient',
                    'status' => 'active',
                    'password_hash' => $password,
                    'birthdate' => $birthdate,
                    'sex' => $sex,
                    'civil_status' => $civilStatus,
                    'nationality' => 'Filipino',
                    'barangay_id' => $barangayRow?->barangay_id,
                    'from_opol' => (bool) ($barangayRow?->is_official ?? false),
                    'address' => $address,
                    'contact_number' => $mobile,
                    'occupation' => $occupation,
                    'is_dependent' => false,
                    'account_activated' => 1,
                    'is_first_login' => 1,
                    'must_change_credentials' => 1,
                ]
            );
        }

        foreach ($patients as $patient) {
            [$firstname, $lastname, $email, $birthdate, $sex, $civilStatus, $barangay, $occupation, $mobile, $address] = $patient;
            $barangayRow = $barangays->get($barangay);

            User::firstOrCreate(
                ['email' => $email],
                [
                    'firstname' => $firstname,
                    'lastname' => $lastname,
                    'role' => 'patient',
                    'status' => 'active',
                    'password_hash' => $password,
                    'birthdate' => $birthdate,
                    'sex' => $sex,
                    'civil_status' => $civilStatus,
                    'nationality' => 'Filipino',
                    'barangay_id' => $barangayRow?->barangay_id,
                    'from_opol' => (bool) ($barangayRow?->is_official ?? false),
                    'address' => $address,
                    'contact_number' => $mobile,
                    'occupation' => $occupation,
                    'is_dependent' => false,
                    'account_activated' => 1,
                 
                    'is_first_login' => 1,
                    'must_change_credentials' => 1,
                ]
            );
        }

        $dependents = [
            ['Lito', 'Dela Cruz', 'lito@patient.com', '2016-02-11', 'Male', 'father', 'juan@patient.com'],
            ['Bea', 'Santos', 'bea@patient.com', '2019-06-30', 'Female', 'mother', 'maria@patient.com'],
            ['CJ', 'Reyes', 'cj@patient.com', '2012-10-05', 'Male', 'father', 'pedro@patient.com'],
            ['Kim', 'Lopez', 'kim@patient.com', '2014-03-23', 'Female', 'father', 'mark@patient.com'],
            ['Zoe', 'Castillo', 'zoe@patient.com', '2021-12-09', 'Female', 'guardian', 'nicole@patient.com'],
        ];

        foreach ($dependents as $dependent) {
            [$firstname, $lastname, $email, $birthdate, $sex, $relationship, $parentEmail] = $dependent;

            $parent = User::query()->where('email', $parentEmail)->first();
            if (! $parent) {
                continue;
            }

            // A dependent lives with the account holder, so they inherit the
            // household's barangay and address - the same fallback
            // PatientController::storeDependent() applies.
            User::firstOrCreate(
                ['email' => $email],
                [
                    'parent_user_id' => $parent->user_id,
                    'firstname' => $firstname,
                    'lastname' => $lastname,
                    'role' => 'patient',
                    'status' => 'active',
                    'password_hash' => $password,
                    'birthdate' => $birthdate,
                    'sex' => $sex,
                    'civil_status' => 'Single',
                    'nationality' => 'Filipino',
                    'barangay_id' => $parent->barangay_id,
                    // Residency is the household's, so it follows the head.
                    'from_opol' => (bool) $parent->from_opol,
                    'address' => $parent->address,
                    'contact_number' => $parent->contact_number,
                    'relationship' => $relationship,
                    'occupation' => 'Dependent',
                    'is_dependent' => true,
                    'account_activated' => 1,
                    'is_first_login' => 1,
                    'must_change_credentials' => 1,
                ]
            );
        }
    }
}
