<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class ReferralReceiptController extends Controller
{
    public function show(Request $request, int $referralId)
    {
        // Only authorized staff may view referral printouts.
        $user = $request->user();
        if (! $user || ! in_array($user->role, ['admin', 'doctor', 'receptionist'], true)) {
            abort(403);
        }

        return view('print.referral_receipt', [
            'referralId' => $referralId,
        ]);
    }
}
