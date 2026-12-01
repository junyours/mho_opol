<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;

class PersonalInformationController extends Controller
{
    public function index(Request $request)
    {
        $currentUser = $request->user();

        if ($currentUser && $currentUser->role === 'patient' && ! $currentUser->is_dependent) {
            return User::query()
                ->whereIn('user_id', $currentUser->accessiblePatientIds())
                ->get();
        }

        return User::query()
            ->where('user_id', $currentUser->user_id)
            ->get();
    }

    public function show(User $personal_information)
    {
        $currentUser = request()->user();
        if ($currentUser && $currentUser->role === 'patient') {
            if (! $currentUser->canAccessPatientId((int) $personal_information->user_id)) {
                abort(403);
            }
        } elseif ($currentUser && (int) $personal_information->user_id !== (int) $currentUser->user_id) {
            abort(403);
        }

        return $personal_information;
    }

    public function store(Request $request)
    {
        return $this->update($request, $request->user());
    }

    public function update(Request $request, User $personal_information)
    {
        $currentUser = $request->user();
        if ($currentUser && $currentUser->role === 'patient') {
            if (! $currentUser->canAccessPatientId((int) $personal_information->user_id)) {
                abort(403);
            }
        } elseif ($currentUser && (int) $personal_information->user_id !== (int) $currentUser->user_id) {
            abort(403);
        }

        $data = $request->validate([
            'firstname' => ['sometimes', 'nullable', 'string'],
            'lastname' => ['sometimes', 'nullable', 'string'],
            'middlename' => ['sometimes', 'nullable', 'string'],
            'birthdate' => ['sometimes', 'nullable', 'date'],
            'sex' => ['sometimes', 'nullable', 'string'],
            'address' => ['sometimes', 'nullable', 'string'],
            'barangay_id' => ['sometimes', 'nullable', 'integer', 'exists:barangays,barangay_id'],
            'from_opol' => ['sometimes', 'nullable', 'boolean'],
            'contact_number' => ['sometimes', 'nullable', 'string'],
            'occupation' => ['sometimes', 'nullable', 'string'],
            'emergency_contact' => ['sometimes', 'nullable', 'string'],
            'emergency_contact_number' => ['sometimes', 'nullable', 'string'],
        ]);

        if (
            $currentUser &&
            $currentUser->role === 'patient' &&
            ! $currentUser->is_first_login &&
            (int) $personal_information->user_id === (int) $currentUser->user_id
        ) {
            // A returning patient maintains only their own reachable details.
            // Their name, birthdate and PHIC number stay staff-controlled.
            $data = array_intersect_key($data, [
                'contact_number' => true,
                'occupation' => true,
                'emergency_contact' => true,
                'emergency_contact_number' => true,
            ]);
        }

        $personal_information->update($data);

        return $personal_information->refresh();
    }
}
