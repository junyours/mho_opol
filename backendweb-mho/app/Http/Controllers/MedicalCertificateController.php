<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class MedicalCertificateController extends Controller
{
    public function show(Request $request)
    {
        $user = $request->user();
        if (! $user || ! in_array($user->role, ['admin', 'doctor', 'receptionist'], true)) {
            abort(403);
        }

        return view('print.medical_cert', [
            'transactionId' => $request->query('transaction_id'),
        ]);
    }
}
