<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class PrescriptionReceiptController extends Controller
{
    public function shell(Request $request)
    {
        $user = $request->user();
        if (! $user || ! in_array($user->role, ['admin', 'doctor', 'receptionist'], true)) {
            abort(403);
        }

        return view('print.prescription_receipt', [
            'prescriptionId' => null,
        ]);
    }

    public function show(Request $request, int $prescriptionId)
    {
        // Only authorized staff may view prescription printouts.
        $user = $request->user();
        if (! $user || ! in_array($user->role, ['admin', 'doctor', 'receptionist'], true)) {
            abort(403);
        }

        return view('print.prescription_receipt', [
            'prescriptionId' => $prescriptionId,
        ]);
    }
}
