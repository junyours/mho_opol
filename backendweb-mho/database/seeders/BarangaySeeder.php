<?php

namespace Database\Seeders;

use App\Models\Barangay;
use Illuminate\Database\Seeder;

class BarangaySeeder extends Seeder
{
    /**
     * The 14 official barangays of Opol, Misamis Oriental.
     *
     * Names and codes are taken verbatim from the Philippine Statistics
     * Authority (PSA) Philippine Standard Geographic Code (PSGC) list for the
     * Municipality of Opol. Codes are the full 10-digit PSGC identifiers and
     * are not sequential within Opol - gaps (…010, …012) belong to barangays
     * that are not part of this municipality. Nothing here is derived or
     * invented.
     *
     * Keyed on `barangay_code` so re-running is idempotent, and so a name
     * correction from PSA propagates on the next seed instead of leaving a
     * stale row behind.
     *
     * Every row is seeded with `is_official = true`. That flag is what the
     * Statistics report uses to keep this fixed set ranked on its own,
     * separate from barangays added later through Barangay Management.
     */
    public function run(): void
    {
        $barangays = [
            ['barangay_code' => '1004321001', 'barangay_name' => 'Awang'],
            ['barangay_code' => '1004321002', 'barangay_name' => 'Bagocboc'],
            ['barangay_code' => '1004321003', 'barangay_name' => 'Barra'],
            ['barangay_code' => '1004321004', 'barangay_name' => 'Bonbon'],
            ['barangay_code' => '1004321005', 'barangay_name' => 'Cauyonan'],
            ['barangay_code' => '1004321006', 'barangay_name' => 'Igpit'],
            ['barangay_code' => '1004321007', 'barangay_name' => 'Limonda'],
            ['barangay_code' => '1004321008', 'barangay_name' => 'Luyongbonbon'],
            ['barangay_code' => '1004321009', 'barangay_name' => 'Malanang'],
            ['barangay_code' => '1004321011', 'barangay_name' => 'Nangcaon'],
            ['barangay_code' => '1004321013', 'barangay_name' => 'Patag'],
            ['barangay_code' => '1004321014', 'barangay_name' => 'Poblacion'],
            ['barangay_code' => '1004321015', 'barangay_name' => 'Taboc'],
            ['barangay_code' => '1004321016', 'barangay_name' => 'Tingalan'],
        ];

        foreach ($barangays as $barangay) {
            Barangay::updateOrCreate(
                ['barangay_code' => $barangay['barangay_code']],
                [
                    'barangay_name' => $barangay['barangay_name'],
                    'is_official' => true,
                ]
            );
        }

        // Out-of-town barangays so the seeded registry also holds patients who are
        // NOT Opol residents. These live outside the 14 official Opol barangays,
        // so `is_official` stays false - Barangay::isOfficial() is what makes a
        // patient's payment default to the 100% Local Resident Subsidy. They are
        // added with `is_official = false` (the column default), so they remain
        // deletable through Barangay Management unlike the fixed official set.
        $outOfTownBarangays = [
            ['barangay_code' => '104304001', 'barangay_name' => 'Puntod'],
            ['barangay_code' => '104304002', 'barangay_name' => 'Iponan'],
            ['barangay_code' => '104304003', 'barangay_name' => 'Bugo'],
            ['barangay_code' => '104304004', 'barangay_name' => 'Tablon'],
            ['barangay_code' => '104304005', 'barangay_name' => 'Kauswagan'],
        ];

        foreach ($outOfTownBarangays as $barangay) {
            Barangay::updateOrCreate(
                ['barangay_code' => $barangay['barangay_code']],
                [
                    'barangay_name' => $barangay['barangay_name'],
                    'is_official' => false,
                ]
            );
        }
    }
}
