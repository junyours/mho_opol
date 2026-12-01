<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class StaffUsersSeeder extends Seeder
{
    public function run(): void
    {
        $users = [

            // Receptionists
            [
                'role' => 'receptionist',
                'firstname' => 'Angela',
                'lastname' => 'Reyes',
                'email' => 'angela@reception.com',
                'password' => 'global123',
                'employment_status' => 'permanent',
                'active_in_service' => true,
                'hire_date' => '2024-02-01',
            ],
            [
                'role' => 'receptionist',
                'firstname' => 'Karen',
                'lastname' => 'Lopez',
                'email' => 'karen@reception.com',
                'password' => 'global123',
                'employment_status' => 'permanent',
                'active_in_service' => true,
                'hire_date' => '2024-06-15',
            ],

            // Doctors
            [
                'role' => 'doctor',
                'firstname' => 'John',
                'lastname' => 'Dela Cruz',
                'email' => 'john@doctor.com',
                'password' => 'global123',
                'designation' => 'Pediatrics',
                'employment_status' => 'permanent',
                'active_in_service' => true,
                'hire_date' => '2020-08-03',
            ],
            [
                'role' => 'doctor',
                'firstname' => 'Michael',
                'lastname' => 'Garcia',
                'email' => 'michael@doctor.com',
                'password' => 'global123',
                'designation' => 'General Medicine',
                'employment_status' => 'permanent',
                'active_in_service' => true,
                'hire_date' => '2021-01-18',
            ],
            [
                'role' => 'doctor',
                'firstname' => 'Sarah',
                'lastname' => 'Lim',
                'email' => 'sarah@doctor.com',
                'password' => 'global123',
                'designation' => 'General Medicine',
                'employment_status' => 'permanent',
                'active_in_service' => true,
                'hire_date' => '2021-03-22',
            ],
            [
                'role' => 'doctor',
                'firstname' => 'James',
                'lastname' => 'Torres',
                'email' => 'james@doctor.com',
                'password' => 'global123',
                'designation' => 'Internal Medicine',
                'employment_status' => 'permanent',
                'active_in_service' => true,
                'hire_date' => '2019-10-10',
            ],
            [
                'role' => 'doctor',
                'firstname' => 'Patricia',
                'lastname' => 'Fernandez',
                'email' => 'patricia@doctor.com',
                'password' => 'global123',
                'designation' => 'General Surgeon',
                'employment_status' => 'permanent',
                'active_in_service' => true,
                'hire_date' => '2018-05-14',
            ],

            // Laboratory Personnel
            [
                'role' => 'laboratory_personnel',
                'firstname' => 'Miguel',
                'lastname' => 'Santos',
                'email' => 'basadrejhon61@gmail.com',
                'password' => 'global123',
                'designation' => 'Medical Technologist',
                'employment_status' => 'permanent',
                'active_in_service' => true,
                'hire_date' => '2022-04-11',
            ],
            [
                'role' => 'laboratory_personnel',
                'firstname' => 'Rosa',
                'lastname' => 'Aquino',
                'email' => 'rosa@lab.com',
                'password' => 'global123',
                'designation' => 'Radiologic Technologist',
                'employment_status' => 'contractual',
                'active_in_service' => true,
                'hire_date' => '2023-09-01',
            ],
            [
                'role' => 'laboratory_personnel',
                'firstname' => 'Danilo',
                'lastname' => 'Villanueva',
                'email' => 'danilo@lab.com',
                'password' => 'global123',
                'designation' => 'Laboratory Assistant',
                'employment_status' => 'contractual',
                'active_in_service' => true,
                'hire_date' => '2023-11-20',
            ],

            // Triage Staff
            [
                'role' => 'triage_staff',
                'firstname' => 'Maria',
                'lastname' => 'Cruz',
                'email' => 'maria@triage.com',
                'password' => 'global123',
                'employment_status' => 'contractual',
                'active_in_service' => true,
                'hire_date' => '2024-01-08',
            ],
            [
                'role' => 'triage_staff',
                'firstname' => 'Ramon',
                'lastname' => 'Bautista',
                'email' => 'ramon@triage.com',
                'password' => 'global123',
                'employment_status' => 'contractual',
                'active_in_service' => true,
                'hire_date' => '2024-02-12',
            ],
            [
                'role' => 'triage_staff',
                'firstname' => 'Liza',
                'lastname' => 'Mendoza',
                'email' => 'liza@triage.com',
                'password' => 'global123',
                'employment_status' => 'contractual',
                'active_in_service' => true,
                'hire_date' => '2024-03-05',
            ],
        ];

        foreach ($users as $user) {
            User::firstOrCreate(
                ['email' => $user['email']],
                [
                    'firstname' => $user['firstname'],
                    'lastname' => $user['lastname'],
                    'role' => $user['role'],
                    'designation' => $user['designation'] ?? null,
                    'status' => 'active',
                    'password_hash' => Hash::make($user['password']),
                    'account_activated' => 1,
                    'is_first_login' => 1,
                    'employment_status' => $user['employment_status'] ?? null,
                    'active_in_service' => $user['active_in_service'] ?? null,
                    'hire_date' => $user['hire_date'] ?? null,
                ]
            );
        }
    }
}
