<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ConsultationReceiptController;
use App\Http\Controllers\MedicalCertificateController;
use App\Http\Controllers\QueueDisplayController;
use App\Http\Controllers\PrescriptionReceiptController;
use App\Http\Controllers\ReferralReceiptController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\UserController;
use App\Http\LabControllers\LabController;
use App\Http\Middleware\RequireFirstLoginPending;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('landings.webadmin-login');
});

Route::get('/webadmin-login', function () {
    return view('landings.webadmin-login');
})->name('webadmin.login');

// Both first-login screens are guarded: they are a step in the sign-in flow, so
// only a signed-in account that still owes the password change may open them.
Route::get('/first-login', function () {
    return view('landings.first-login');
})->middleware(RequireFirstLoginPending::class)->name('first.login');

Route::get('/staff-first-login', function () {
    return view('landings.staff-first-login');
})->middleware(RequireFirstLoginPending::class)->name('staff.first.login');

// Route::get('/forgot-password', function () {
//     return view('landings.forgot-password');
// })->name('password.forgot');

Route::get('/create-account', function () {
    return view('landings.create-account');
})->name('create.account');

Route::get('/dashboard/data', [DashboardController::class, 'data'])->name('dashboard.data')->middleware('auth:sanctum');
Route::get('/dashboard/{role?}', [DashboardController::class, 'show'])->name('dashboard');

Route::get('/queue-display', [QueueDisplayController::class, 'page'])->name('queue.display');
Route::get('/queue-display/data', [QueueDisplayController::class, 'data'])->name('queue.display.data');

Route::get('/print/prescription-shell', [PrescriptionReceiptController::class, 'shell'])->name('print.prescription-shell')->middleware('auth:sanctum');
Route::get('/print/prescriptions/{prescriptionId}', [PrescriptionReceiptController::class, 'show'])->name('print.prescription')->middleware('auth:sanctum');
Route::get('/print/referrals/{referralId}', [ReferralReceiptController::class, 'show'])->name('print.referral')->middleware('auth:sanctum');
Route::get('/print/consultation-shell', [ConsultationReceiptController::class, 'shell'])->name('print.consultation-shell')->middleware('auth:sanctum');
Route::get('/print/consultations/{transactionId}', [ConsultationReceiptController::class, 'show'])->name('print.consultation')->middleware('auth:sanctum');
Route::get('/print/medical-certificate', [MedicalCertificateController::class, 'show'])->name('print.medical-certificate')->middleware('auth:sanctum');
Route::get('/print/lab-results/{id}', [LabController::class, 'printResult'])->name('print.lab-result')->middleware('auth:sanctum');
Route::get('/print/payment-receipt/{transactionId}', [TransactionController::class, 'printPaymentReceipt'])->name('print.payment-receipt')->middleware('auth:sanctum');

Route::get('/signatures/{user}', [UserController::class, 'signature'])->name('public.signature')->middleware('auth:sanctum');

Route::get('/profiles/{user}', [UserController::class, 'profilePicture'])->name('public.profile_picture');
