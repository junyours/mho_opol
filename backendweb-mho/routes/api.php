<?php

use App\Http\Controllers\AppointmentController;
use App\Http\Controllers\AppointmentServiceController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ConsultationController;
use App\Http\Controllers\DeviceTokenController;
use App\Http\Controllers\DoctorController;
use App\Http\Controllers\DoctorScheduleController;
use App\Http\Controllers\MedicalBackgroundController;
use App\Http\Controllers\MedicineController;
use App\Http\Controllers\MessagingController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PatientController;
use App\Http\Controllers\PatientVerificationController;
use App\Http\Controllers\PersonalInformationController;
use App\Http\Controllers\PrescriptionController;
use App\Http\Controllers\QueueController;
use App\Http\Controllers\ReferralController;
use App\Http\Controllers\ReschedulingController;
use App\Http\Controllers\ChatbotController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\TreasuryController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\VisitController;
use App\Http\Controllers\WalkInController;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Access tiers
|--------------------------------------------------------------------------
| Fail-closed role hierarchy enforced at the route level (see AppServiceProvider):
|
|   1. auth:sanctum  → any signed-in user (patient self-service + shared reads)
|   2. can:staff     → admin, doctor, receptionist, triage_staff, laboratory_personnel
|   3. can:admin     → admin only (users/accounts, catalog, finance)
|
| Because admin ⊂ staff, staff can never reach an admin route and patients can
| never reach a staff or admin route. Endpoints live in the lowest tier that
| legitimately serves them; ownership scoping (patient A vs patient B) stays in
| the controllers via accessiblePatientIds()/canAccessPatientId().
*/

// ─────────────────────────────────────────────────────────────────────────────
// Public - no authentication
// ─────────────────────────────────────────────────────────────────────────────
Route::post('/login', [AuthController::class, 'login'])->middleware([
    \Illuminate\Cookie\Middleware\EncryptCookies::class,
    \Illuminate\Session\Middleware\StartSession::class,
]);
Route::post('/register', [UserController::class, 'register']);
// Tells a caller whose token just died WHY it died, so the dashboard can pick
// between "your password was changed" and "someone signed in as you". Public
// because the caller has no working credential left to authenticate with.
Route::post('/auth/session-status', [AuthController::class, 'sessionStatus']);
Route::post('/password/forgot', [AuthController::class, 'requestPasswordReset']);
Route::post('/password/reset', [AuthController::class, 'resetPassword']);
Route::get('/chatbot/config', [ChatbotController::class, 'config']);
Route::get('/chatbot/options', [ChatbotController::class, 'options']);

// The public Reverb app key, so a client that cannot read the server's .env
// (the mobile app) still matches whichever deployment it is pointed at. This
// is the same value layouts/app.blade.php hands to the browser at render time;
// the secret never leaves the server.
Route::get('/realtime/config', function () {
    return response()->json([
        'key' => config('reverb.client.key'),
    ]);
});

// ─────────────────────────────────────────────────────────────────────────────
// Tier 1 - any authenticated user (patient self-service + shared reads)
// ─────────────────────────────────────────────────────────────────────────────
Route::middleware('auth:sanctum')->group(function () {

    Route::post('/broadcasting/auth', function (\Illuminate\Http\Request $request) {
        return Broadcast::auth($request);
    });

    Route::get('/user', function (\Illuminate\Http\Request $request) {
        return $request->user();
    });

    // EncryptCookies as well as StartSession, matching /login: without it the
    // route cannot read the real laravel_session cookie, so StartSession loads a
    // throwaway session and invalidate() clears that instead - the user's actual
    // session row survived, and the browser stayed signed in on the cookie alone.
    Route::post('/logout', [AuthController::class, 'logout'])->middleware([
        \Illuminate\Cookie\Middleware\EncryptCookies::class,
        \Illuminate\Session\Middleware\StartSession::class,
    ]);

    // Own account / settings (scoped to self by the controller; patient ↔ self only).
    Route::get('/me', [UserController::class, 'currentUser']);
    Route::get('/users/{user}', [UserController::class, 'show']);
    // Both verbs: `update()` is a partial-update endpoint (`sometimes` rules), so
    // PATCH is the semantically correct verb and the mobile app uses it for the
    // first-login password change; the web dashboards still send PUT.
    Route::match(['put', 'patch'], '/users/{user}', [UserController::class, 'update'])->middleware('can:self-or-admin,user');
    Route::get('/users/{user}/dependents', [UserController::class, 'dependents']);
    Route::post('/users/me/signature', [UserController::class, 'updateSignature']);
    Route::post('/users/me/profile-picture', [UserController::class, 'updateProfilePicture']);
    Route::get('/users/me/profile-picture/{user}', [UserController::class, 'profilePicture']);
    Route::post('/users/me/password/verify', [UserController::class, 'verifyCurrentPassword']);
    Route::post('/users/me/password/change', [UserController::class, 'changePassword']);

    // Notifications
    Route::get('/notifications', [NotificationController::class, 'index']);
    Route::get('/notifications/unread-count', [NotificationController::class, 'unreadCount']);
    Route::put('/notifications/read-all', [NotificationController::class, 'markAllAsRead']);
    Route::patch('/notifications/{notification}', [NotificationController::class, 'update']);
    Route::delete('/notifications/{notification}', [NotificationController::class, 'destroy']);

    // Push notifications (FCM device token of the phone this account is on)
    Route::post('/device-token', [DeviceTokenController::class, 'store']);
    Route::delete('/device-token', [DeviceTokenController::class, 'destroy']);

    // Messaging
    Route::get('/conversations', [MessagingController::class, 'index']);
    Route::post('/conversations', [MessagingController::class, 'store']);
    Route::get('/conversations/{conversation}/messages', [MessagingController::class, 'messages']);
    Route::post('/conversations/{conversation}/messages', [MessagingController::class, 'send']);

    // Appointments (patients book/cancel their own; controller scopes the rest)
    Route::get('/appointments/active-exists', [AppointmentController::class, 'activeExists']);
    // Patient cancellation. Registered before the resource so the literal
    // segment is not swallowed by /appointments/{appointment}.
    Route::post('/appointments/{appointment}/cancel-request', [AppointmentController::class, 'requestCancellation']);
    Route::apiResource('appointments', AppointmentController::class);

    // Clinical history + prescriptions + visits + billing (read-only for patients;
    // the controllers scope these to accessiblePatientIds()).
    Route::get('/consultation-history', [\App\Http\Controllers\ConsultationHistoryController::class, 'index']);
    Route::apiResource('prescriptions', PrescriptionController::class)->only(['index', 'show']);
    Route::apiResource('visits', VisitController::class)->only(['index', 'show']);
    Route::apiResource('transactions', TransactionController::class)->only(['index', 'show']);

    // Doctor referrals to another facility (patients read their own; the
    // controller scopes them via accessiblePatientIds()).
    Route::apiResource('referrals', ReferralController::class)->only(['index', 'show']);

    // Patient records patients may read for themselves
    Route::apiResource('patients', PatientController::class)->only(['show']);
    Route::get('/vitals', [PatientController::class, 'vitals']);
    Route::get('/lab-records', [\App\Http\Controllers\LabRecordController::class, 'index']);
    Route::apiResource('medical-backgrounds', MedicalBackgroundController::class);
    Route::apiResource('personal-information', PersonalInformationController::class)->only(['index', 'show', 'store', 'update']);

    // Patient verifications: a patient files and reads back their own request,
    // including the uploaded document. `show` is number-constrained so that the
    // staff-only `/patient-verifications-stats` is never swallowed by it.
    Route::get('/patient-verifications', [PatientVerificationController::class, 'index'])
        ->middleware('throttle:patient-verifications');
    Route::post('/patient-verifications', [PatientVerificationController::class, 'store']);
    // Completes a request the front desk may have preselected at registration
    // (the patient attaches the ID). Staff review uses the same endpoint.
    Route::match(['put', 'patch'], '/patient-verifications/{patientVerification}', [PatientVerificationController::class, 'update'])->whereNumber('patientVerification');
    Route::get('/patient-verifications/{patientVerification}/document', [PatientVerificationController::class, 'document']);
    Route::get('/patient-verifications/{patientVerification}', [PatientVerificationController::class, 'show'])->whereNumber('patientVerification');

    // Read-only catalog needed to book (patients only ever see active records)
    Route::apiResource('doctors', DoctorController::class)->only(['index', 'show']);
    // Paged + searchable department list for the booking picker. Declared before
    // the resource so "departments" is not bound as a service id.
    Route::get('/services/departments', [\App\Http\Controllers\ServiceController::class, 'departments']);
    Route::apiResource('services', \App\Http\Controllers\ServiceController::class)->only(['index', 'show']);
    Route::get('/services-popular', [\App\Http\Controllers\ServiceController::class, 'popular']);
    Route::apiResource('doctor-schedules', DoctorScheduleController::class)->only(['index']);

    // Barangay reference data (14 Opol barangays). Needed by patients filling in
    // their own profile as well as by staff registering them, and it is
    // non-sensitive, so it sits in the lowest tier alongside the other catalogs.
    Route::get('/barangays', [\App\Http\Controllers\BarangayController::class, 'index']);

    // Queue: patients join and see their own position
    Route::post('/queues/join', [QueueController::class, 'join']);
    Route::get('/queues/active-exists', [QueueController::class, 'activeExists']);
    Route::apiResource('queues', QueueController::class)->only(['index']);
});

// ─────────────────────────────────────────────────────────────────────────────
// Tier 2 - operational staff only (patients blocked)
// ─────────────────────────────────────────────────────────────────────────────
Route::middleware(['auth:sanctum', 'can:staff'])->group(function () {

    Route::get('/staff', [DoctorController::class, 'staffIndex']);
    Route::patch('/doctors/{doctor}/availability', [DoctorController::class, 'setAvailability']);

    // Patient registration / management (patient-facing writes)
    Route::apiResource('patients', PatientController::class)->only(['index', 'store', 'update', 'destroy']);
    Route::post('/patients/{patient}/activate-portal', [PatientController::class, 'activatePortal']);
    Route::post('/patients/{patient}/resend-credentials', [PatientController::class, 'resendCredentials']);
    Route::get('/patients/report/print', [PatientController::class, 'printPatientReport']);
    Route::get('/dependents', [PatientController::class, 'dependents']);
    Route::post('/dependents', [PatientController::class, 'storeDependent']);
    Route::post('/dependents/{dependent}/activate', [PatientController::class, 'activateDependent']);
    // Links an existing (already-registered) patient to a guardian, and undoes
    // it. Works from either profile: the caller names both sides.
    Route::post('/patients/{dependent}/link-parent', [PatientController::class, 'linkParent']);
    Route::delete('/patients/{dependent}/link-parent', [PatientController::class, 'unlinkParent']);

    // Patient distribution report: patients per barangay, highest first.
    Route::get('/barangays/patient-distribution', [\App\Http\Controllers\BarangayController::class, 'distribution']);
    Route::post('/vitals', [PatientController::class, 'storeVital']);
    Route::put('/vitals/{vital}', [PatientController::class, 'updateVital']);
    // Vitals one staff member recorded (triage history), resolved via the audit log.
    Route::get('/vitals-recorded', [PatientController::class, 'vitalsRecorded']);

 
    Route::post('consultations/submit', [ConsultationController::class, 'submit']);

    // Filing a referral is a clinical action, so it stays staff-only. Reads live
    // in Tier 1 because patients may see their own.
    Route::apiResource('referrals', ReferralController::class)->only(['store']);
    Route::apiResource('prescriptions', PrescriptionController::class)->only(['store', 'update', 'destroy']);
    Route::apiResource('prescription-items', \App\Http\Controllers\PrescriptionItemController::class);
    Route::apiResource('medicines', MedicineController::class)->only(['index', 'show']);
    Route::patch('/appointment-services/{appointmentService}/status', [AppointmentServiceController::class, 'updateStatus']);

    // Mid-consultation service line-up changes. Additive only - the booking
    // resource above syncs (and would therefore detach) the whole service set.
    Route::post('/appointments/{appointment}/services', [AppointmentServiceController::class, 'store']);
    Route::delete('/appointments/{appointment}/services/{appointmentService}', [AppointmentServiceController::class, 'destroy']);

    // Manual appointment status override (admin Appointments section).
    Route::patch('/appointments/{appointment}/status', [AppointmentController::class, 'updateStatus']);

    // Queue operations
    Route::post('/queues/call-next', [QueueController::class, 'callNext']);
    Route::post('/queues/{queue}/move', [QueueController::class, 'move']);
    Route::apiResource('queues', QueueController::class)->only(['store', 'update', 'destroy']);
    Route::get('/queues/{queue}', [QueueController::class, 'show']);

    // Walk-ins
    Route::apiResource('walk-ins', WalkInController::class)->only(['index', 'show', 'store']);

    // Verification review
    Route::get('/patient-verifications-stats', [PatientVerificationController::class, 'stats']);
    Route::get('/patient-verifications/{patientVerification}/audit-logs', [PatientVerificationController::class, 'auditLogs']);
    Route::delete('/patient-verifications/{patientVerification}', [PatientVerificationController::class, 'destroy']);

    // Doctor schedules (write). Bulk maintenance is admin-only (see below).
    Route::patch('/doctor-schedules/bulk-availability', [DoctorScheduleController::class, 'bulkAvailability'])->middleware('can:admin');
    Route::delete('/doctor-schedules/bulk-delete', [DoctorScheduleController::class, 'bulkDelete'])->middleware('can:admin');
    Route::patch('/doctor-schedules/toggle-slot', [DoctorScheduleController::class, 'toggleSlot']);
    Route::apiResource('doctor-schedules', DoctorScheduleController::class)->only(['store', 'update', 'destroy']);

    
    Route::get('/rescheduling/summary', [ReschedulingController::class, 'summary']);
    Route::get('/rescheduling/overview', [ReschedulingController::class, 'overview']);
    Route::post('/rescheduling/transfer', [ReschedulingController::class, 'transfer']);

   
    Route::get('/transactions/report/print', [TransactionController::class, 'printReport']);
    Route::get('/transactions/{transactionId}/print', [TransactionController::class, 'printPaymentReceipt']);
    Route::apiResource('transactions', TransactionController::class)->only(['store', 'update', 'destroy']);
    Route::get('/treasury/summary', [TreasuryController::class, 'summary']);
    Route::post('/treasury/remit', [TreasuryController::class, 'store']);
    Route::get('/treasury/records', [TreasuryController::class, 'index']);
    Route::get('/treasury/records/{record}', [TreasuryController::class, 'show']);
    Route::get('/treasury/records/{record}/print', [TreasuryController::class, 'printReceipt']);
});

// ─────────────────────────────────────────────────────────────────────────────
// Tier 3 - admin only (users/accounts, catalog, finance)
// ─────────────────────────────────────────────────────────────────────────────
Route::middleware(['auth:sanctum', 'can:admin'])->group(function () {

    // User / staff account management
    Route::post('/users/invite', [UserController::class, 'invite']);
    // Staff credential reset. Admin tier only - patient resets stay on
    // /patients/{patient}/resend-credentials, which reception and triage also use.
    Route::post('/users/{user}/resend-credentials', [UserController::class, 'resendCredentials']);
    Route::apiResource('users', UserController::class)->only(['index', 'store', 'destroy']);
    Route::apiResource('doctors', DoctorController::class)->only(['store', 'update', 'destroy']);

    // Service catalog
    Route::delete('/services/departments/{name}', [\App\Http\Controllers\ServiceController::class, 'deleteDepartment']);
    Route::apiResource('services', \App\Http\Controllers\ServiceController::class)->only(['store', 'update', 'destroy']);

    // Medicine catalog (reads stay available to staff)
    Route::apiResource('medicines', MedicineController::class)->only(['store', 'update', 'destroy']);

    // Barangay reference data (writes). The read endpoints live in tiers 1 and
    // 2 so every role can keep consuming the list; only the admin edits it.
    // `barangays/manage` is the paginator behind Barangay Management - admin
    // only, because tier 1's plain `barangays` has to stay unpaginated for the
    // dropdowns every role uses.
    Route::get('barangays/manage', [\App\Http\Controllers\BarangayController::class, 'manage']);
    Route::apiResource('barangays', \App\Http\Controllers\BarangayController::class)->only(['store', 'update', 'destroy']);

    // Finance overrides
    Route::post('/treasury/records/{record}/override', [TreasuryController::class, 'override']);

    // Printable geographic statistics report (single date or range). Admin only
    // because the Statistics section it belongs to is admin-only.
    Route::get('/statistics/report/print', [\App\Http\Controllers\DashboardController::class, 'printStatisticsReport']);

    // Printable laboratory inventory report (single date or range). Admin only
    // because the Laboratory Inventory section it belongs to is admin-only.
    Route::get('/inventory/report/print', [\App\Http\Controllers\LabInventoryReportController::class, 'printReport']);

    // Chatbot configuration
    Route::post('/chatbot/options', [ChatbotController::class, 'storeOption']);
    Route::put('/chatbot/options/{chatbotOption}', [ChatbotController::class, 'updateOption']);
    Route::delete('/chatbot/options/{chatbotOption}', [ChatbotController::class, 'destroyOption']);
});

// Per-account audit trail for the Activity Logs tab of the profile viewer.
// Deliberately NOT inside the `can:admin` tier above: every role may read its
// OWN trail (that is the point of the tab on your own profile), and an admin
// may read anyone's. activityLogs() enforces that scope server-side, so the
// route cannot be used to read somebody else's trail directly.
Route::middleware('auth:sanctum')->get('/activity-logs', [\App\Http\Controllers\DashboardController::class, 'activityLogs']);
