<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class ConsultationReceiptController extends Controller
{
    public function shell(Request $request)
    {
        $user = $request->user();
        if (! $user || ! in_array($user->role, ['admin', 'doctor', 'receptionist'], true)) {
            abort(403);
        }

        return view('print.consultation_receipt', [
            'transactionId' => null,
        ]);
    }

    public function show(Request $request, int $transactionId)
    {
        // Only authorized staff may view consultation receipt printouts.
        $user = $request->user();
        if (! $user || ! in_array($user->role, ['admin', 'doctor', 'receptionist'], true)) {
            abort(403);
        }

        return view('print.consultation_receipt', [
            'transactionId' => $transactionId,
        ]);
    }
}
