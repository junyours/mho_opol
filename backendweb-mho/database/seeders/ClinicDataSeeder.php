<?php

namespace Database\Seeders;

use App\Models\Appointment;
use App\Models\AppointmentService;
use App\Models\Barangay;
use App\Models\Conversation;
use App\Models\DoctorSchedule;
use App\Models\InventoryItem;
use App\Models\LabInventoryTransaction;
use App\Models\LabRequest;
use App\Models\LabResult;
use App\Models\LogEntry;
use App\Models\MedicalBackground;
use App\Models\Medicine;
use App\Models\Message;
use App\Models\Notification;
use App\Models\PatientVerification;
use App\Models\Prescription;
use App\Models\PrescriptionItem;
use App\Models\Queue;
use App\Models\Referral;
use App\Models\Service;
use App\Models\Transaction;
use App\Models\TreasuryRecord;
use App\Models\User;
use App\Models\Vital;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Two months of clinic operations, for demos and for testing the reports.
 *
 * Walks the real workflow day by day and writes the rows each step would have
 * written: a patient checks in, triage records vitals, reception enqueues them,
 * the doctor consults (and may request a laboratory test), the laboratory
 * releases the result, the cashier collects payment, and the day's collection
 * is remitted to the treasury.
 *
 * Reference data is deliberately NOT touched: services, medicines, inventory
 * items, barangays and accounts all come from their own seeders. Every date
 * written here falls inside the window, so the "today", "this month" and custom
 * range reports all have something to show.
 */
class ClinicDataSeeder extends Seeder
{
    /** Length of the seeded window, in calendar days, ending today. */
    private const DAYS = 60;

    /** The clinic's daily load. Weekends run a little lighter. */
    private const MIN_VISITS_PER_DAY = 10;
    private const MAX_VISITS_PER_DAY = 15;

    /** Keep in sync with $discountRates in TransactionController. */
    private const DISCOUNT_RATES = [
        'none' => 0.0,
        'senior' => 0.20,
        'pwd' => 0.20,
        'local_resident' => 1.0,
    ];

    /**
     * Discount for out-of-town patients (outside the 14 official Opol barangays),
     * keyed by email. Residents of the 14 official barangays are never listed here
     * - the Local Resident Subsidy (100% waiver) applies to every one of them, as
     * it does in the payment screen. The handful of seeded non-residents are what
     * keep the income reports non-zero; two of them carry a senior card.
     *
     * @var array<string, string>
     */
    private const OUTSIDE_DISCOUNT_PROFILES = [
        'rosario@patient.com' => 'senior',
        'benjamin@patient.com' => 'senior',
        'teresa@patient.com' => 'pwd',
    ];

    private const REASONS = [
        'Hilanat ug ubo',
        'Sakit sa ulo',
        'Sakit sa tiyan',
        'Check-up sa presyon',
        'Pagsuka ug kalibanga',
        'Sakit sa kasukasuan',
        'Follow-up check-up',
        'Medical certificate para sa trabaho',
        'Rashes sa panit',
        'Sip-on ug pagbara sa ilong',
        'Sakit sa dughan',
        'Pagpanga (dizziness)',
        'Diabetes follow-up',
        'Bakuna sa bata',
        'Pagsusi sa dugo',
        'Kasakit sa likod',
    ];

    private const DIAGNOSES = [
        'Acute Upper Respiratory Tract Infection',
        'Essential Hypertension',
        'Type 2 Diabetes Mellitus',
        'Acute Gastroenteritis',
        'Acute Bronchitis',
        'Urinary Tract Infection',
        'Iron Deficiency Anemia',
        'Tension Headache',
        'Allergic Rhinitis',
        'Community-acquired Pneumonia, mild',
        'Dysmenorrhea',
        'Osteoarthritis, knee',
        'Hyperlipidemia',
        'Gastroesophageal Reflux Disease',
    ];

    private const TREATMENT_NOTES = [
        'Reseta ug tambal, balik after 7 days kung dili mawala ang simtomas.',
        'Pahulay, daghanon ang tubig, ug tambal para hilanat.',
        'Monitor sa presyon kada adlaw, likayan ang asin ug mantika.',
        'Padayon sa maintenance nga tambal, balik after 1 month.',
        'Gi-advise ang saktong dieta ug regular nga ehersisyo.',
        'Gihatagan og reseta, i-refer sa laboratoryo para sa dugang pagsusi.',
        'Wound care instructions gihatag, balik after 3 days.',
        'Hydration ug ORS, balik dayon kung mograbe.',
    ];

    private const HOSPITALS = [
        ['Northern Mindanao Medical Center', 'Internal Medicine'],
        ['Polymedic Medical Plaza', 'Cardiology'],
        ['JR Borja General Hospital', 'Surgery'],
        ['Capitol University Medical Center', 'Pulmonology'],
        ['Opol District Hospital', 'Obstetrics and Gynecology'],
    ];

    private const TRANSFER_REASONS = [
        'Nagkinahanglan og CT scan ug specialist evaluation.',
        'Wala mag-ayo bisan sa gihatag nga tambal, kinahanglan og dugang pagsusi.',
        'Kinahanglan og surgical intervention nga dili mahimo sa health center.',
        'Kinahanglan og 24-hour monitoring ug oxygen support.',
    ];

    /** Common chief complaints mapped to a plausible laboratory result. */
    private const LAB_FINDINGS = [
        'Uric Acid' => ['5.8 mg/dL', 'Within normal range (3.4 - 7.0 mg/dL)'],
        'Urea Nitrogen' => ['14 mg/dL', 'Within normal range (7 - 20 mg/dL)'],
        'Cholesterol' => ['198 mg/dL', 'Desirable level (< 200 mg/dL)'],
        'Lipid Profile' => ['Cholesterol 205 mg/dL, Triglycerides 140 mg/dL', 'Borderline high, advise diet modification'],
        'Creatinine' => ['0.9 mg/dL', 'Within normal range (0.6 - 1.2 mg/dL)'],
        'Fasting Blood Sugar' => ['112 mg/dL', 'Impaired fasting glucose (100 - 125 mg/dL)'],
        'HbA1c' => ['7.1 %', 'Above target for diabetics (< 7.0 %)'],
        'SGOT' => ['28 U/L', 'Within normal range (5 - 40 U/L)'],
        'SGPT' => ['31 U/L', 'Within normal range (7 - 56 U/L)'],
        'Sodium' => ['138 mmol/L', 'Within normal range (135 - 145 mmol/L)'],
        'Potassium' => ['4.1 mmol/L', 'Within normal range (3.5 - 5.1 mmol/L)'],
        'Ionized Calcium' => ['1.15 mmol/L', 'Within normal range (1.10 - 1.30 mmol/L)'],
        'Blood Typing' => ['O+', 'Rh positive, no atypical antibodies detected'],
        'Hepa B' => ['Non-reactive', 'No hepatitis B surface antigen detected'],
        'VDRL' => ['Non-reactive', 'No evidence of syphilis infection'],
        'Dengue' => ['Negative', 'No dengue NS1 antigen or IgM detected'],
        'Fecalysis' => ['No ova or parasite seen', 'No enteric pathogens isolated'],
        'Urinalysis' => ['Pale yellow, pH 6.0, no protein', 'Unremarkable urinalysis'],
        'Pregnancy' => ['Positive', 'Beta-hCG detected - confirm with ultrasound'],
        'Occult Blood' => ['Negative', 'No occult blood detected in stool'],
        'Blood Count' => ['WBC 7.2, Hgb 13.4, Platelets 250', 'No significant hematologic abnormality'],
        'Chest' => ['No infiltrates or cardiomegaly', 'Essentially normal chest radiograph'],
        'Skull' => ['No fracture line or intracranial shift', 'Unremarkable skull series'],
    ];

    private Collection $consultationServices;
    private Collection $laboratoryServices;
    private Collection $medicines;

    /** @var array<int, int> Every doctor's user_id. */
    private array $doctors = [];

    /** @var array<string, array<int, int>> Doctor ids grouped by designation. */
    private array $doctorsByDept = [];

    /** @var array<int, int> */
    private array $receptionists = [];

    /** @var array<int, int> */
    private array $laboratoryStaff = [];

    /** @var array<int, int> Everyone who would sign in to the system. */
    private array $staff = [];

    /** @var array<int, array{id: int, discount: string, child: bool, weight: int}> */
    private array $patients = [];

    private int $patientWeightTotal = 0;

    public function run(): void
    {
        if (! $this->loadCatalog()) {
            return;
        }

        $this->clearOperationalData();

        // Reproducible: the same seed always lays down the same two months.
        mt_srand(20260101);

        $today = Carbon::today();

        $this->seedDoctorSchedules();
        $this->seedMedicalBackgrounds($today);
        $this->seedVerifications($today);

        for ($offset = self::DAYS - 1; $offset >= 0; $offset--) {
            $date = $today->copy()->subDays($offset);
            $isToday = $offset === 0;

            DB::transaction(function () use ($date, $isToday) {
                $this->seedDay($date, $isToday);
            });

            // Today's collection has not been remitted yet - that is the
            // receptionist's end-of-day task, and leaving it open means the
            // treasury screen still has its primary action to demonstrate.
            if (! $isToday) {
                $this->seedTreasury($date);
            }

            if ($offset % 10 === 0) {
                $this->command?->info('  seeded '.$date->toDateString().' ('.$offset.' days back)');
            }
        }

        $this->seedChatbotConversations($today);
        $this->seedStaffLoginLogs($today);
        $this->seedInventoryMovements($today);

        $this->command?->info('ClinicDataSeeder: '.self::DAYS.' days of clinic data created.');
    }

    /**
     * Replace only the generated clinic-flow data so rerunning the seeder
     * keeps the database at exactly two months of operational history.
     *
     * Reference tables stay intact: users, services, medicines, inventory
     * items, barangays and the chatbot knowledge base come from their own
     * seeders and are intentionally not touched here.
     */
    private function clearOperationalData(): void
    {
        Schema::disableForeignKeyConstraints();

        try {
            foreach ([
                'messages',
                'conversations',
                'notifications',
                'logs',
                'prescription_items',
                'prescriptions',
                'referrals',
                'lab_results',
                'lab_requests',
                'inventory_transactions',
                'treasury_records',
                'transactions',
                'queues',
                'vitals',
                'appointment_services',
                'appointments',
                'patient_verifications',
                'medical_backgrounds',
                'doctor_schedules',
            ] as $table) {
                if (Schema::hasTable($table)) {
                    DB::table($table)->delete();
                }
            }
        } finally {
            Schema::enableForeignKeyConstraints();
        }
    }

    /**
     * Resolve the staff, services and medicines the run depends on. Returns
     * false (and writes a warning) when a prerequisite seeder has not run.
     */
    private function loadCatalog(): bool
    {
        $this->consultationServices = Service::query()
            ->where('service_category', 'consultation')
            ->where('is_active', true)
            ->get();

        $this->laboratoryServices = Service::query()
            ->where('service_category', 'laboratory')
            ->where('is_active', true)
            ->get();

        $this->medicines = Medicine::query()->get();

        $staff = User::query()
            ->whereIn('role', ['admin', 'doctor', 'receptionist', 'laboratory_personnel', 'triage_staff'])
            ->get(['user_id', 'role', 'designation', 'email']);

        foreach ($staff as $member) {
            $this->staff[] = (int) $member->user_id;

            switch ($member->role) {
                case 'doctor':
                    $this->doctors[] = (int) $member->user_id;
                    $this->doctorsByDept[(string) $member->designation][] = (int) $member->user_id;
                    break;
                case 'receptionist':
                    $this->receptionists[] = (int) $member->user_id;
                    break;
                case 'laboratory_personnel':
                    $this->laboratoryStaff[] = (int) $member->user_id;
                    break;
            }
        }

        $patients = User::query()
            ->where('role', 'patient')
            ->get(['user_id', 'email', 'birthdate', 'barangay_id']);

        foreach ($patients as $patient) {
            $isChild = $patient->birthdate ? $patient->birthdate->age < 18 : false;

            // Mirror the payment screen: every resident of the 14 official Opol
            // barangays is fully subsidised (local_resident), so only patients who
            // live outside - the not-yet-assigned out-of-town accounts - pay, and
            // they qualify for a card discount where one is seeded.
            $discount = Barangay::isOfficial((int) $patient->barangay_id)
                ? 'local_resident'
                : (self::OUTSIDE_DISCOUNT_PROFILES[(string) $patient->email] ?? 'none');

            $this->patients[] = [
                'id' => (int) $patient->user_id,
                'discount' => $discount,
                'child' => $isChild,
                // Household heads attend more often than their dependents.
                'weight' => $isChild ? 1 : 2,
            ];
            $this->patientWeightTotal += $isChild ? 1 : 2;
        }

        foreach ([
            'consultation services' => $this->consultationServices,
            'laboratory services' => $this->laboratoryServices,
            'doctor accounts' => $this->doctors,
            'receptionist accounts' => $this->receptionists,
            'patient accounts' => $this->patients,
        ] as $label => $value) {
            $count = $value instanceof Collection ? $value->count() : count($value);
            if ($count === 0) {
                $this->command?->warn('ClinicDataSeeder: no '.$label.' found - run the base seeders first.');

                return false;
            }
        }

        return true;
    }

    // ─────────────────────────────────────────────────────────────────────────
    // One operating day
    // ─────────────────────────────────────────────────────────────────────────

    private function seedDay(Carbon $date, bool $isToday): void
    {
        $visits = $date->isWeekend()
            ? mt_rand(self::MIN_VISITS_PER_DAY, self::MIN_VISITS_PER_DAY + 2)
            : mt_rand(self::MIN_VISITS_PER_DAY, self::MAX_VISITS_PER_DAY);

        $consultationNumber = 0;
        $laboratoryNumber = 0;
        $activeCount = 0;

        for ($i = 0; $i < $visits; $i++) {
            $this->seedVisit($date, $isToday, $consultationNumber, $laboratoryNumber, $activeCount);
        }
    }

    /**
     * One patient encounter, from check-in to payment.
     *
     * @param  int  $consultationNumber  Running queue counter for the day.
     * @param  int  $laboratoryNumber    Running laboratory queue counter for the day.
     * @param  int  $activeCount         How many of today's visits are still in progress.
     */
    private function seedVisit(
        Carbon $date,
        bool $isToday,
        int &$consultationNumber,
        int &$laboratoryNumber,
        int &$activeCount
    ): void {
        $patient = $this->pickPatient();
        $isScheduled = ! $patient['child'] && mt_rand(1, 100) <= 25;

        $service = $this->pickConsultationService($isScheduled, $patient['child']);
        if (! $service) {
            return;
        }

        $doctorId = $this->pickDoctorFor((string) $service->service_dept);
        $arrival = $this->arrivalTime($date, $isToday);

        // The last couple of walk-ins of the day are still working their way
        // through the clinic, so the queue and "call next" screens have live
        // rows to show instead of an empty board.
        $stillInProgress = $isToday
            && $activeCount < 2
            && $arrival->greaterThan(now()->copy()->subMinutes(120));

        if ($stillInProgress) {
            $outcome = 'active';
            $activeCount++;
        } else {
            $roll = mt_rand(1, 100);
            $outcome = $roll <= 88 ? 'completed' : ($roll <= 94 ? 'no_show' : 'cancelled');
        }

        $priority = 5;
        if (mt_rand(1, 100) <= 12) {
            $priority = 2;
        }
        if (mt_rand(1, 100) <= 2) {
            $priority = 1;
        }

        $appointment = $this->createAppointment(
            $patient,
            $doctorId,
            $arrival,
            $isScheduled,
            $outcome,
            $priority,
            $date
        );

        $appointmentServices = [];
        $appointmentServices[] = $this->createAppointmentService(
            $appointment,
            $service,
            $this->serviceStatusFor($outcome),
            $doctorId,
            $arrival
        );

        // The doctor orders a laboratory test for roughly a third of the
        // consultations - two tests for a small slice of those.
        $labServices = collect();
        if ($outcome !== 'cancelled' && $outcome !== 'no_show') {
            $labRoll = mt_rand(1, 100);
            if ($labRoll <= 30) {
                $labServices->push($this->pickLaboratoryService());
            }
            if ($labRoll <= 8) {
                $labServices->push($this->pickLaboratoryService());
            }
        }

        foreach ($labServices as $labService) {
            $appointmentServices[] = $this->createAppointmentService(
                $appointment,
                $labService,
                $this->serviceStatusFor($outcome),
                $doctorId,
                $arrival->copy()->addMinutes(mt_rand(10, 30))
            );
        }

        // Triage records vitals on arrival, unless the patient never showed.
        if (in_array($outcome, ['completed', 'active'], true)) {
            $this->createVitals($patient, $appointment, $arrival);
        }

        // Reception places the patient on the consultation queue.
        if (in_array($outcome, ['completed', 'active'], true)) {
            $consultationNumber++;
            $queuedAt = $arrival->copy()->addMinutes(2);

            $this->createQueue(
                $appointment,
                null,
                'consultation',
                $consultationNumber,
                $priority,
                $queuedAt,
                $outcome === 'active' ? ($activeCount === 1 ? 'serving' : 'waiting') : 'done'
            );

            // What QueueJoinNotifier would have sent when the patient was
            // enqueued, written with the queue's own timestamp.
            $this->createQueueJoinNotification($patient['id'], $consultationNumber, $queuedAt);
        }

        $consultFinishedAt = $arrival->copy()->addMinutes(mt_rand(25, 75));

        // Laboratory work: the request, the queue to the lab window, and the
        // released result.
        foreach ($labServices as $index => $labService) {
            $appointmentService = $appointmentServices[1 + $index] ?? null;
            if (! $appointmentService) {
                continue;
            }

            $laboratoryNumber++;
            $this->createLaboratoryWork(
                $appointment,
                $appointmentService,
                $labService,
                $doctorId,
                $consultFinishedAt,
                $laboratoryNumber,
                $priority,
                $outcome
            );
        }

        if ($outcome !== 'completed') {
            return;
        }

        $this->createTransaction($appointment, $patient, $doctorId, $arrival, $consultFinishedAt, $appointmentServices);
    }

    private function createAppointment(
        array $patient,
        ?int $doctorId,
        Carbon $arrival,
        bool $isScheduled,
        string $outcome,
        int $priority,
        Carbon $date
    ): Appointment {
        $status = match ($outcome) {
            'completed' => 'completed',
            'active' => 'confirmed',
            'no_show' => 'no_show',
            default => 'cancelled',
        };

        // A scheduled booking is made ahead of the visit; a walk-in is created
        // at the counter, a few minutes before the patient is seen.
        $bookedAt = $isScheduled
            ? $arrival->copy()->subDays(mt_rand(1, 12))->setTime(mt_rand(9, 16), mt_rand(0, 59))
            : $arrival->copy()->subMinutes(mt_rand(3, 20));

        if ($bookedAt->lessThan($date->copy()->subDays(14))) {
            $bookedAt = $date->copy()->subDays(14)->setTime(9, 0);
        }

        $appointment = new Appointment([
            'patient_id' => $patient['id'],
            'doctor_id' => $doctorId,
            'created_by' => $isScheduled ? $patient['id'] : $this->pick($this->receptionists),
            'appointment_datetime' => $arrival,
            'appointment_type' => $isScheduled ? 'scheduled' : 'walk_in',
            'status' => $status,
            'reason_for_visit' => $this->pick(self::REASONS),
            'priority_level' => $priority,
            'check_in_time' => in_array($outcome, ['completed', 'active'], true) ? $arrival : null,
        ]);

        return $this->saveBackdated($appointment, $bookedAt, $arrival);
    }

    private function createAppointmentService(
        Appointment $appointment,
        Service $service,
        string $status,
        ?int $doctorId,
        Carbon $at
    ): AppointmentService {
        return AppointmentService::create([
            'appointment_id' => $appointment->appointment_id,
            'service_id' => $service->service_id,
            'status' => $status,
            'completed_by' => $status === 'completed' ? $doctorId : null,
            'completed_at' => $status === 'completed' ? $at->copy()->addMinutes((int) ($service->duration_minutes ?: 20)) : null,
        ]);
    }

    private function createVitals(array $patient, Appointment $appointment, Carbon $arrival): void
    {
        $isChild = $patient['child'];

        Vital::create([
            'patient_id' => $patient['id'],
            'appointment_id' => $appointment->appointment_id,
            'height_cm' => (string) ($isChild ? mt_rand(95, 160) : mt_rand(150, 180)),
            'weight_kg' => (string) ($isChild ? mt_rand(15, 55) : mt_rand(45, 92)),
            'blood_pressure' => mt_rand(100, 140).'/'.mt_rand(60, 95),
            'temperature' => number_format(mt_rand(360, 385) / 10, 1),
            'pulse_rate' => (string) mt_rand(62, 104),
            'recorded_at' => $arrival->copy()->addMinutes(mt_rand(1, 8)),
        ]);
    }

    private function createQueue(
        Appointment $appointment,
        ?int $appointmentServiceId,
        string $type,
        int $number,
        int $priority,
        Carbon $at,
        string $status
    ): Queue {
        // Events are suppressed so the queue-join notification and chatbot line
        // are written once, here in the seeder, with the correct back-dated
        // timestamp instead of "now".
        $queue = new Queue([
            'appointment_id' => $appointment->appointment_id,
            'appointment_service_id' => $appointmentServiceId,
            'queue_type' => $type,
            'queue_number' => $number,
            'queue_code' => Queue::generateUniqueQueueCode($priority),
            'queue_datetime' => $at,
            'status' => $status,
            'priority_level' => $priority,
        ]);

        Queue::withoutEvents(function () use ($queue) {
            $this->saveBackdated($queue, $queue->queue_datetime, $queue->queue_datetime);
        });

        return $queue;
    }

    private function createLaboratoryWork(
        Appointment $appointment,
        AppointmentService $appointmentService,
        Service $labService,
        ?int $doctorId,
        Carbon $consultFinishedAt,
        int $queueNumber,
        int $priority,
        string $outcome
    ): void {
        $requestedAt = $consultFinishedAt->copy()->subMinutes(mt_rand(10, 25));
        $inProgress = $outcome === 'active';

        $request = new LabRequest([
            'appointment_service_id' => $appointmentService->id,
            'requested_by' => $doctorId,
            'status' => $inProgress ? 'processing' : 'completed',
            'requested_at' => $requestedAt,
            'remarks' => 'Requested during consultation.',
        ]);
        $this->saveBackdated($request, $requestedAt, $requestedAt);

        $this->createQueue(
            $appointment,
            $appointmentService->id,
            'laboratory',
            $queueNumber,
            $priority,
            $requestedAt->copy()->addMinutes(5),
            $inProgress ? 'serving' : 'done'
        );

        if ($inProgress) {
            return;
        }

        $completedAt = $requestedAt->copy()->addMinutes(mt_rand(35, 180));
        [$result, $findings] = $this->labResultFor((string) $labService->service_name);

        $labResult = new LabResult([
            'lab_request_id' => $request->lab_request_id,
            'performed_by' => $this->pick($this->laboratoryStaff),
            'result' => $result,
            'findings' => $findings,
            'notes' => 'Sample collected at the laboratory, processed the same day.',
            'staff_remarks' => 'Result verified and released to the attending physician.',
            'status' => 'released',
            'completed_at' => $completedAt,
            'released_at' => $completedAt->copy()->addMinutes(mt_rand(5, 45)),
        ]);
        $this->saveBackdated($labResult, $completedAt, $completedAt);

        $this->log($doctorId, 'lab_result_released', 'lab_results', (int) $labResult->lab_result_id, [
            'service' => $labService->service_name,
        ], $labResult->released_at);

        $this->notify(
            $appointment->patient_id,
            'lab',
            'Laboratory Result Ready',
            'Your '.$labService->service_name.' result has been released.',
            (int) $request->lab_request_id,
            'lab_requests',
            $labResult->released_at
        );
    }

    private function createTransaction(
        Appointment $appointment,
        array $patient,
        ?int $doctorId,
        Carbon $arrival,
        Carbon $consultFinishedAt,
        array $appointmentServices
    ): void {
        $serviceIds = collect($appointmentServices)->pluck('service_id')->all();
        $amount = (float) Service::query()->whereIn('service_id', $serviceIds)->sum('price');
        if ($amount <= 0) {
            $amount = 300.00;
        }

        $discountType = $patient['discount'];
        $discountAmount = round($amount * (float) self::DISCOUNT_RATES[$discountType], 2);
        $net = round($amount - $discountAmount, 2);

        // A small share of completed visits are still at the cashier.
        $isPaid = mt_rand(1, 100) <= 95;
        $paidAt = $consultFinishedAt->copy()->addMinutes(mt_rand(5, 40));

        $moneyPaid = null;
        $moneyChange = null;
        if ($isPaid && $net > 0) {
            $moneyPaid = (float) (ceil($net / 50) * 50);
            $moneyChange = round($moneyPaid - $net, 2);
        }

        $transaction = new Transaction([
            'appointment_id' => $appointment->appointment_id,
            'processed_by' => $this->pick($this->receptionists),
            'amount' => $amount,
            'discount_amount' => $discountAmount,
            'discount_type' => $discountType,
            'money_paid' => $moneyPaid,
            'money_change' => $moneyChange,
            'payment_mode' => $isPaid ? 'cash' : null,
            'payment_status' => $isPaid ? 'paid' : 'pending',
            'reference_number' => 'TXN-'.$paidAt->format('Ymd-Hi').'-'.str_pad((string) mt_rand(0, 9999), 4, '0', STR_PAD_LEFT),
            'transaction_datetime' => $isPaid ? $paidAt : null,
            'visit_datetime' => $arrival,
            'diagnosis' => $this->pick(self::DIAGNOSES),
            'treatment_notes' => $this->pick(self::TREATMENT_NOTES),
        ]);
        $this->saveBackdated($transaction, $paidAt, $paidAt);

        if ($isPaid) {
            // Every service on a paid visit has been delivered.
            AppointmentService::query()
                ->where('appointment_id', $appointment->appointment_id)
                ->update(['status' => 'completed', 'completed_by' => $doctorId, 'completed_at' => $paidAt]);

            $this->log($transaction->processed_by, 'payment_recorded', 'transactions', (int) $transaction->transaction_id, [
                'amount' => $amount,
                'discount_amount' => $discountAmount,
                'payment_status' => 'paid',
            ], $paidAt);

            $this->notify(
                $appointment->patient_id,
                'payment',
                'Payment Received',
                'Payment of '.number_format($net, 2).' received. Reference '.$transaction->reference_number.'.',
                (int) $transaction->transaction_id,
                'transactions',
                $paidAt
            );

            $this->createPrescription($appointment, $transaction, $doctorId, $paidAt);

            if (mt_rand(1, 100) <= 2) {
                $this->createReferral($appointment, $doctorId, $paidAt);
            }

            return;
        }

        // Left at the cashier, so the appointment is not finished yet.
        Appointment::query()
            ->where('appointment_id', $appointment->appointment_id)
            ->update(['status' => 'awaiting_payment']);
    }

    private function createPrescription(
        Appointment $appointment,
        Transaction $transaction,
        ?int $doctorId,
        Carbon $at
    ): void {
        if (! $doctorId || $this->medicines->isEmpty() || mt_rand(1, 100) > 55) {
            return;
        }

        $prescription = new Prescription([
            'transaction_id' => $transaction->transaction_id,
            'doctor_id' => $doctorId,
            'notes' => 'Tumar sumala sa gihatag nga instruksyon.',
            'prescribed_datetime' => $at,
        ]);
        $this->saveBackdated($prescription, $at, $at);

        $dosages = ['1 tablet', '1 capsule', '5 mL', '10 mL', '2 tablets'];
        $frequencies = ['once a day', 'twice a day', 'three times a day', 'every 6 hours', 'every 8 hours'];
        $durations = ['3 days', '5 days', '7 days', '10 days', '1 month'];
        $instructions = [
            'Tumaron human sa pagkaon.',
            'Tumaron kung naay kasakit.',
            'Tumaron sa wala pa matulog.',
            'Tumaron uban sa daghan nga tubig.',
        ];

        $count = mt_rand(1, min(3, $this->medicines->count()));
        $prescribed = $count === 1 ? collect([$this->medicines->random()]) : $this->medicines->random($count);

        foreach ($prescribed as $medicine) {
            PrescriptionItem::create([
                'prescription_id' => $prescription->prescription_id,
                'medicine_id' => $medicine->medicine_id,
                'medicine_name' => trim(($medicine->generic_name ?? '').' '.($medicine->brand_name ? '('.$medicine->brand_name.')' : '')),
                'dosage' => $this->pick($dosages),
                'frequency' => $this->pick($frequencies),
                'duration' => $this->pick($durations),
                'instructions' => $this->pick($instructions),
            ]);
        }
    }

    private function createReferral(Appointment $appointment, ?int $doctorId, Carbon $at): void
    {
        $hospital = $this->pick(self::HOSPITALS);

        $referral = new Referral([
            'appointment_id' => $appointment->appointment_id,
            'patient_id' => $appointment->patient_id,
            'doctor_id' => $doctorId,
            'destination_hospital' => $hospital[0],
            'destination_department' => $hospital[1],
            'transfer_reason' => $this->pick(self::TRANSFER_REASONS),
            'urgency_level' => $this->pick(['routine', 'routine', 'urgent', 'stat']),
        ]);
        $this->saveBackdated($referral, $at, $at);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Standing data that supports the flow
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Weekly clinic hours for every doctor.
     *
     * Nothing else seeds this table, and the booking screens read their
     * available slots straight from it - without it the receptionist cannot
     * book anything at all.
     */
    private function seedDoctorSchedules(): void
    {
        if (DoctorSchedule::query()->exists()) {
            return;
        }

        $days = ['mon', 'tue', 'wed', 'thu', 'fri'];

        foreach ($this->doctors as $doctorId) {
            foreach ($days as $day) {
                DoctorSchedule::create([
                    'doctor_id' => $doctorId,
                    'day_of_week' => $day,
                    'start_time' => '08:00:00',
                    'end_time' => '12:00:00',
                    'room_number' => 'Room '.mt_rand(1, 5),
                    'max_patients' => 20,
                    'is_available' => true,
                ]);
                DoctorSchedule::create([
                    'doctor_id' => $doctorId,
                    'day_of_week' => $day,
                    'start_time' => '13:00:00',
                    'end_time' => '17:00:00',
                    'room_number' => 'Room '.mt_rand(1, 5),
                    'max_patients' => 20,
                    'is_available' => true,
                ]);
            }

            DoctorSchedule::create([
                'doctor_id' => $doctorId,
                'day_of_week' => 'sat',
                'start_time' => '08:00:00',
                'end_time' => '12:00:00',
                'room_number' => 'Room '.mt_rand(1, 5),
                'max_patients' => 15,
                'is_available' => true,
            ]);
        }
    }

    private function seedMedicalBackgrounds(Carbon $today): void
    {
        $foods = ['Shellfish', 'Peanuts', 'Egg', 'Seafood', 'Cow milk'];
        $drugs = ['Penicillin', 'Aspirin', 'Sulfa drugs', 'Mefenamic acid'];
        $conditions = ['Hypertension', 'Type 2 Diabetes Mellitus', 'Bronchial Asthma', 'Peptic Ulcer Disease', 'Chronic Kidney Disease'];
        $family = ['Family history of hypertension', 'Family history of diabetes', 'Family history of asthma', 'Smoker, 1 pack per day', 'Occasional alcohol drinker'];
        $surgical = ['Appendectomy', 'Cesarean section', 'Cholecystectomy', 'Fracture repair, right arm'];

        foreach ($this->patients as $patient) {
            $entries = [];

            if (mt_rand(1, 100) <= 35) {
                $entries[] = ['allergy_food', $this->pick($foods), null, null];
            }
            if (mt_rand(1, 100) <= 25) {
                $entries[] = ['allergy_drug', $this->pick($drugs), null, null];
            }
            if (mt_rand(1, 100) <= 60) {
                $entries[] = ['condition', $this->pick($conditions), $today->copy()->subMonths(mt_rand(3, 60))->toDateString(), null];
            }
            if (mt_rand(1, 100) <= 40) {
                $entries[] = ['family_social_history', $this->pick($family), null, null];
            }
            if (mt_rand(1, 100) <= 20) {
                $entries[] = ['surgical_history', $this->pick($surgical), null, $today->copy()->subMonths(mt_rand(6, 120))->toDateString()];
            }

            foreach ($entries as [$category, $name, $diagnosisDate, $procedureDate]) {
                MedicalBackground::create([
                    'patient_id' => $patient['id'],
                    'category' => $category,
                    'name' => $name,
                    'notes' => null,
                    'diagnosis_date' => $diagnosisDate,
                    'procedure_date' => $procedureDate,
                ]);
            }
        }
    }

    /**
     * Senior and PWD discount cards, approved before the seeded window so the
     * cashier's discount is already backed by a verification.
     */
    private function seedVerifications(Carbon $today): void
    {
        $verifiedBy = $this->pick($this->receptionists);

        foreach ($this->patients as $patient) {
            $type = match ($patient['discount']) {
                'senior' => 'senior',
                'pwd' => 'pwd',
                default => null,
            };

            if (! $type) {
                continue;
            }

            $at = $today->copy()->subMonths(mt_rand(4, 24))->setTime(mt_rand(9, 15), mt_rand(0, 59));

            $verification = new PatientVerification([
                'patient_id' => $patient['id'],
                'type' => $type,
                'status' => 'approved',
                'remarks' => 'ID presented and photocopied at the reception counter.',
                'verified_by' => $verifiedBy,
                'verified_at' => $at,
            ]);
            $this->saveBackdated($verification, $at, $at);
        }
    }

    /**
     * A day's collection, remitted by the receptionist.
     *
     * The figures mirror TreasuryController::computeTotals(): income is cash
     * actually received (net of the waived discount), and patients/services are
     * counted off the paid transactions of that day.
     */
    private function seedTreasury(Carbon $date): void
    {
        $paid = Transaction::query()
            ->where('payment_status', 'paid')
            ->whereBetween('transaction_datetime', [$date->copy()->startOfDay(), $date->copy()->endOfDay()])
            ->get(['transaction_id', 'appointment_id', 'amount', 'discount_amount']);

        if ($paid->isEmpty()) {
            return;
        }

        $totalIncome = round((float) $paid->sum(fn ($t) => (float) $t->amount - (float) $t->discount_amount), 2);
        $appointmentIds = $paid->pluck('appointment_id')->unique()->values();
        $totalPatients = (int) Appointment::query()
            ->whereIn('appointment_id', $appointmentIds)
            ->distinct()
            ->count('patient_id');
        $totalServices = (int) AppointmentService::query()
            ->whereIn('appointment_id', $appointmentIds)
            ->count();

        // Most days the drawer balances; a few run short or long, which is what
        // the admin override flow exists for.
        $difference = mt_rand(1, 100) <= 88
            ? 0.0
            : round(mt_rand(-40, 40) - 0.25, 2);
        $cashOnHand = round($totalIncome + $difference, 2);
        $recordedBy = $this->pick($this->receptionists);
        $recordedAt = $date->copy()->setTime(17, mt_rand(0, 59));

        $record = new TreasuryRecord([
            'recorded_by' => $recordedBy,
            'record_date' => $date->toDateString(),
            'total_patients_handled' => $totalPatients,
            'total_services_covered' => $totalServices,
            'total_income' => $totalIncome,
            'cash_on_hand' => $cashOnHand,
            'difference' => $difference,
            'status' => abs($difference) < 0.005 ? 'matched' : 'mismatched',
        ]);
        $this->saveBackdated($record, $recordedAt, $recordedAt);

        $this->log($recordedBy, 'treasury_recorded', 'treasury_records', (int) $record->treasury_id, [
            'record_date' => $date->toDateString(),
            'total_income' => $totalIncome,
            'cash_on_hand' => $cashOnHand,
            'status' => $record->status,
        ], $recordedAt);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Audit trail and messaging
    // ─────────────────────────────────────────────────────────────────────────

    private function seedChatbotConversations(Carbon $today): void
    {
        $prompts = [
            ['Unsa ang mga serbisyo nga available?', 'Available namo ang consultation, laboratory tests, ug X-ray. Pwede ka mag-walk in o mag-book online.'],
            ['Unsa ang oras sa clinic?', 'Bukas ang clinic gikan 8:00 AM hangtod 5:00 PM, Lunes hangtod Sabado.'],
            ['Pila ang consultation?', 'Ang general consultation kay ₱300. Libre kini kung qualified ka sa Local Resident Subsidy.'],
            ['Naa ba moy bakuna?', 'Naa, naa mi pediatric vaccination sa Pediatrics nga departamento.'],
            ['Unsaon pag-book og appointment?', 'Pindota ang Book Appointment sa app, pilia ang serbisyo ug petsa, ug kumpirmahon.'],
        ];

        foreach ($this->patients as $patient) {
            if (mt_rand(1, 100) > 60) {
                continue;
            }

            $startedAt = $today->copy()->subDays(mt_rand(1, self::DAYS - 1))->setTime(mt_rand(8, 18), mt_rand(0, 59));

            $conversation = new Conversation(['user_id' => $patient['id']]);
            $this->saveBackdated($conversation, $startedAt, $startedAt);

            $lastAt = $startedAt;

            for ($batch = 0; $batch < mt_rand(1, 3); $batch++) {
                [$question, $answer] = $this->pick($prompts);
                $lastAt = $startedAt->copy()->addMinutes(($batch + 1) * mt_rand(2, 30));

                Message::withoutEvents(function () use ($conversation, $question, $answer, $lastAt, $startedAt) {
                    $ask = new Message([
                        'conversation_id' => $conversation->conversation_id,
                        'sender' => 'user',
                        'message_text' => $question,
                    ]);
                    $this->saveBackdated($ask, $startedAt, $lastAt);

                    $reply = new Message([
                        'conversation_id' => $conversation->conversation_id,
                        'sender' => 'bot',
                        'message_text' => $answer,
                    ]);
                    $this->saveBackdated($reply, $lastAt, $lastAt);
                });
            }

            Conversation::withoutEvents(function () use ($conversation, $startedAt, $lastAt) {
                $conversation->created_at = $startedAt;
                $conversation->updated_at = $lastAt;
                $conversation->save();
            });
        }
    }

    private function seedStaffLoginLogs(Carbon $today): void
    {
        for ($offset = self::DAYS - 1; $offset >= 0; $offset--) {
            $date = $today->copy()->subDays($offset);

            foreach ($this->staff as $staffId) {
                $at = $date->copy()->setTime(mt_rand(7, 9), mt_rand(0, 59));

                // Everyone does not sign in every single day - a mix of daily
                // and occasional users reads more like real attendance.
                if (mt_rand(1, 100) > 85) {
                    continue;
                }

                $this->log($staffId, 'auth_login', 'users', $staffId, [
                    'ip' => '192.168.1.'.mt_rand(2, 250),
                ], $at);
            }
        }
    }

    /**
     * A restock-and-consume ledger for a few inventory items.
     *
     * Each month's usage is followed by the delivery that replaces it, so the
     * running quantity in the ledger always balances back to the item's current
     * stock and the inventory reports keep showing the quantities InventorySeeder
     * set.
     */
    private function seedInventoryMovements(Carbon $today): void
    {
        if ($this->laboratoryStaff === []) {
            return;
        }

        $userId = $this->pick($this->laboratoryStaff);
        $items = InventoryItem::query()->limit(6)->get();

        foreach ($items as $item) {
            $quantity = (int) $item->quantity;
            if ($quantity < 10) {
                continue;
            }

            for ($monthsBack = 2; $monthsBack >= 1; $monthsBack--) {
                $issued = max(1, (int) floor($quantity * (mt_rand(5, 12) / 100)));
                $issuedAt = $today->copy()->subMonths($monthsBack)->setTime(mt_rand(8, 16), mt_rand(0, 59));
                $deliveredAt = $issuedAt->copy()->addDays(mt_rand(2, 6));

                $out = new LabInventoryTransaction([
                    'inventory_id' => $item->inventory_id,
                    'user_id' => $userId,
                    'type' => 'out',
                    'quantity' => $issued,
                    'previous_quantity' => $quantity,
                    'new_quantity' => $quantity - $issued,
                    'reason' => 'Issued to laboratory services',
                    'reference_number' => 'OUT-'.$issuedAt->format('Ymd').'-'.$item->inventory_id,
                ]);
                $this->saveBackdated($out, $issuedAt, $issuedAt);

                $in = new LabInventoryTransaction([
                    'inventory_id' => $item->inventory_id,
                    'user_id' => $userId,
                    'type' => 'in',
                    'quantity' => $issued,
                    'previous_quantity' => $quantity - $issued,
                    'new_quantity' => $quantity,
                    'reason' => 'Restock delivery from supplier',
                    'reference_number' => 'IN-'.$deliveredAt->format('Ymd').'-'.$item->inventory_id,
                ]);
                $this->saveBackdated($in, $deliveredAt, $deliveredAt);
            }
        }
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Helpers
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Insert a row with its created_at/updated_at set explicitly.
     *
     * Eloquent leaves a timestamp alone when the attribute is already dirty, so
     * assigning it directly on the instance (which also sidesteps $fillable) is
     * what makes a back-dated seed possible.
     */
    private function saveBackdated(Model $model, Carbon $createdAt, ?Carbon $updatedAt = null): Model
    {
        $model->created_at = $createdAt;
        $model->updated_at = $updatedAt ?? $createdAt;
        $model->save();

        return $model;
    }

    private function log(?int $userId, string $action, string $table, ?int $recordId, array $details, Carbon $at): void
    {
        LogEntry::create([
            'user_id' => $userId,
            'action' => $action,
            'table_name' => $table,
            'record_id' => $recordId,
            'details' => json_encode($details),
            'created_at' => $at,
        ]);
    }

    private function notify(int $userId, string $type, string $title, string $message, ?int $referenceId, ?string $referenceTable, Carbon $at): void
    {
        $notification = new Notification([
            'user_id' => $userId,
            'type' => $type,
            'title' => $title,
            'message' => $message,
            'reference_id' => $referenceId,
            'reference_table' => $referenceTable,
            'read_at' => mt_rand(1, 100) <= 70 ? $at->copy()->addHours(mt_rand(1, 48)) : null,
        ]);
        $this->saveBackdated($notification, $at, $at);
    }

    private function createQueueJoinNotification(int $patientId, int $queueNumber, Carbon $at): void
    {
        $this->notify(
            $patientId,
            'queue',
            'Queue Joined',
            'You have been added to the consultation queue. Your queue number is '.$queueNumber.'.',
            null,
            'queues',
            $at
        );
    }

    private function pickPatient(): array
    {
        $roll = mt_rand(1, $this->patientWeightTotal);

        foreach ($this->patients as $patient) {
            $roll -= $patient['weight'];
            if ($roll <= 0) {
                return $patient;
            }
        }

        return $this->patients[array_key_last($this->patients)];
    }

    private function pickConsultationService(bool $isScheduled, bool $isChild): ?Service
    {
        if ($isChild) {
            $pool = $this->consultationServices
                ->where('service_dept', 'Pediatrics')
                ->where('service_type', 'walk_in');

            // Fall back to anything walk-in if the Pediatrics services are
            // missing from this install.
            if ($pool->isEmpty()) {
                $pool = $this->consultationServices->where('service_type', 'walk_in');
            }
        } else {
            $pool = $isScheduled
                ? $this->consultationServices->whereIn('service_type', ['scheduled', 'both'])
                : $this->consultationServices->whereIn('service_type', ['walk_in', 'both']);
        }

        if ($pool->isEmpty()) {
            $pool = $this->consultationServices;
        }

        return $pool->isEmpty() ? null : $pool->random();
    }

    private function pickLaboratoryService(): Service
    {
        return $this->laboratoryServices->random();
    }

    private function pickDoctorFor(string $department): ?int
    {
        $candidates = $this->doctorsByDept[$department] ?? [];

        if ($candidates !== []) {
            return $candidates[array_rand($candidates)];
        }

        return $this->doctors === [] ? null : $this->doctors[array_rand($this->doctors)];
    }

    private function serviceStatusFor(string $outcome): string
    {
        return match ($outcome) {
            'completed' => 'completed',
            'active' => 'in_progress',
            'cancelled' => 'cancelled',
            default => 'pending',
        };
    }

    private function arrivalTime(Carbon $date, bool $isToday): Carbon
    {
        $opensAt = $date->copy()->setTime(8, 0);

        if (! $isToday) {
            $hour = mt_rand(8, 15);
            if ($hour === 12) {
                $hour = 13; // closed for lunch
            }

            return $date->copy()->setTime($hour, mt_rand(0, 59));
        }

        // Today: spread arrivals between opening time and the moment the seeder
        // runs, so nothing lands in the future.
        $latest = now()->copy();
        if ($latest->lessThanOrEqualTo($opensAt)) {
            $latest = $opensAt->copy()->addHours(2);
        }

        $span = max(1, (int) round(abs($latest->getTimestamp() - $opensAt->getTimestamp()) / 60));

        return $opensAt->copy()->addMinutes(mt_rand(0, $span));
    }

    /**
     * @return array{0: string, 1: string} [result, findings]
     */
    private function labResultFor(string $serviceName): array
    {
        foreach (self::LAB_FINDINGS as $needle => $values) {
            if (stripos($serviceName, $needle) !== false) {
                return $values;
            }
        }

        return ['Normal', 'No significant findings.'];
    }

    /**
     * @template T
     *
     * @param  array<int, T>  $values
     * @return T
     */
    private function pick(array $values)
    {
        return $values[array_rand($values)];
    }
}
