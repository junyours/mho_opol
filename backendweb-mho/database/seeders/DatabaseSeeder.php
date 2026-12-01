<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            BarangaySeeder::class,
            AdminUserSeeder::class,
            StaffUsersSeeder::class,
            PatientSeeder::class,
            ServicesSeeder::class,
            MedicinesSeeder::class,
            InventorySeeder::class,
            LabServicesSeeder::class,
            InventoryTransactionSeeder::class,
            ChatbotSeeder::class,
            // Runs last: it needs the accounts, services and medicines above,
            // and it writes the two months of clinic operations on top of them.
            ClinicDataSeeder::class,
        ]);
    }
}
