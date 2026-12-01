<?php

namespace App\Http\Controllers;

use App\Mail\PatientAccountMail;
use App\Mail\UserInviteMail;
use App\Models\LogEntry;
use App\Models\Notification;
use App\Models\User;
use App\Support\EncryptedFile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\PersonalAccessToken;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $currentUser = $request->user();
        if ($currentUser && $currentUser->role === 'patient') {
            abort(403);
        }

        return User::query()->paginate();
    }

    public function store(Request $request)
    {
        $currentUser = $request->user();
        if ($currentUser && $currentUser->role === 'patient') {
            abort(403);
        }

        $data = $request->validate([
            'email' => ['required', 'email', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'role' => ['required', 'in:admin,doctor,receptionist,patient,laboratory_personnel,triage_staff'],
            'status' => ['nullable', 'in:active,inactive,suspended'],
            'firstname' => ['nullable', 'string'],
            'lastname' => ['nullable', 'string'],
            'middlename' => ['nullable', 'string'],
            'birthdate' => ['nullable', 'date'],
            'sex' => ['nullable', 'string'],
            'civil_status' => ['nullable', 'string'],
            'nationality' => ['nullable', 'string'],
            'address' => ['nullable', 'string'],
            'barangay_id' => ['nullable', 'integer', 'exists:barangays,barangay_id'],
            'contact_number' => ['nullable', 'string'],
            'emergency_contact' => ['nullable', 'string'],
            'emergency_contact_number' => ['nullable', 'string'],
            'occupation' => ['nullable', 'string'],
            'philhealth_number' => ['nullable', 'string'],
            'ptr_number' => ['nullable', 'string'],
            'employment_status' => ['nullable', 'in:contractual,permanent'],
            'active_in_service' => ['nullable', 'boolean'],
        ]);

        $data['password_hash'] = Hash::make($data['password']);
        unset($data['password']);

        if (! isset($data['status'])) {
            $data['status'] = 'active';
        }

        if (($data['role'] ?? null) === 'patient') {
            $data['is_first_login'] = true;
            $data['must_change_credentials'] = true;
        }

        $user = User::create($data);

        LogEntry::write(
            optional($request->user())->user_id ? (int) $request->user()->user_id : null,
            'user_created',
            'users',
            (int) $user->user_id,
            [
                'role' => $user->role,
            ]
        );

        if ($user->role === 'doctor') {
            Notification::notifyAdmins('[Doctor Added] A new doctor account was created.');
        } elseif ($user->role === 'triage_staff') {
            Notification::notifyAdmins('[Triage Staff Added] A new triage staff account was created.');
        }
        elseif ($user->role === 'laboratory_personnel') {
            Notification::notifyAdmins('[Laboratory Personnel Added] A new laboratory personnel account was created.');
        }
        elseif ($user->role === 'receptionist') {
            Notification::notifyAdmins('[Receptionist Added] A new receptionist account was created.');
        }

        return response()->json($user, 201);
    }

    public function show(Request $request, User $user)
    {
        $currentUser = $request->user();
        if ($currentUser && $currentUser->role === 'patient' && $user->user_id !== $currentUser->user_id) {
            abort(403);
        }

        return $user;
    }

    public function update(Request $request, User $user)
    {
        $currentUser = $request->user();
        if ($currentUser && $currentUser->role === 'patient' && $user->user_id !== $currentUser->user_id) {
            abort(403);
        }

        // Clean formatted phone numbers from the frontend
        if ($request->has('contact_number')) {
            $request->merge(['contact_number' => preg_replace('/[^\d+]/', '', $request->input('contact_number'))]);
        }
        if ($request->has('emergency_contact_number')) {
            $request->merge(['emergency_contact_number' => preg_replace('/[^\d+]/', '', $request->input('emergency_contact_number'))]);
        }

        $emailRules = ['sometimes'];
        if ($user->role === 'patient') {
            $emailRules[] = 'nullable';
        }
        $emailRules[] = 'email';
        $emailRules[] = "unique:users,email,{$user->user_id},user_id";
        if ($user->role === 'admin' && $user->is_first_login) {
            $emailRules[] = 'regex:/@(example\.com|gmail\.com|test\.com)$/i';
        }

        $mustChangeForUser = $user->role === 'patient'
            ? (bool) ($user->must_change_credentials ?? false)
            : (bool) $user->is_first_login;

        $requiresPasswordForFirstLogin = $mustChangeForUser
            && $request->has('must_change_credentials')
            && $request->boolean('must_change_credentials') === false;

        $passwordRules = [
            $requiresPasswordForFirstLogin ? 'required' : 'sometimes',
            'string',
            'min:8',
            'regex:/^(?=.*[a-z])(?=.*[A-Z])(?=.*\\d)(?=.*[^A-Za-z0-9]).+$/',
        ];

        $data = $request->validate([
            'email' => $emailRules,
            'password' => $passwordRules,
            'must_change_credentials' => ['sometimes', 'boolean'],
            'role' => ['sometimes', 'in:admin,doctor,receptionist,patient,laboratory_personnel,triage_staff'],
            'status' => ['sometimes', 'in:active,inactive,suspended'],
            // Presentation preference only; null lets the app fall back to the
            // language already chosen on the device.
            'language_pref' => ['sometimes', 'nullable', 'in:en,bisaya'],
            'firstname' => ['sometimes', 'nullable', 'string', 'regex:/^[\p{L}\p{M}][\p{L}\p{M}\s\.\'\-\x{00B7}]*$/u'],
            'lastname' => ['sometimes', 'nullable', 'string', 'regex:/^[\p{L}\p{M}][\p{L}\p{M}\s\.\'\-\x{00B7}]*$/u'],
            'middlename' => ['sometimes', 'nullable', 'string', 'regex:/^(N\/A|[\p{L}\p{M}][\p{L}\p{M}\s\.\'\-\x{00B7}]*)$/u'],
            'birthdate' => ['sometimes', 'nullable', 'date'],
            'sex' => ['sometimes', 'nullable', 'string'],
            'civil_status' => ['sometimes', 'nullable', 'string'],
            'nationality' => ['sometimes', 'nullable', 'string'],
            'address' => ['sometimes', 'nullable', 'string'],
            'barangay_id' => ['sometimes', 'nullable', 'integer', 'exists:barangays,barangay_id'],
            'from_opol' => ['sometimes', 'boolean'],
            'contact_number' => ['sometimes', 'nullable', 'string', 'regex:/^(\\+63\\d{10}|0\\d{10})$/'],
            'emergency_contact' => ['sometimes', 'nullable', 'string'],
            'emergency_contact_number' => ['sometimes', 'nullable', 'string'],
            'occupation' => ['sometimes', 'nullable', 'string'],
            'philhealth_number' => ['sometimes', 'nullable', 'string'],
            'philhealth_member' => ['sometimes', 'boolean'],
            'ptr_number' => ['sometimes', 'nullable', 'string'],
            'employment_status' => ['sometimes', 'nullable', 'in:contractual,permanent'],
            'active_in_service' => ['sometimes', 'nullable', 'boolean'],
            'account_activated' => ['sometimes', 'boolean'],
            'is_first_login' => ['sometimes', 'boolean'],
            'prc_license' => ['sometimes', 'nullable', 'string'],
            'designation' => ['sometimes', 'nullable', 'string'],
            'hire_date' => ['sometimes', 'nullable', 'date'],
            'prof_path' => ['sometimes', 'nullable', 'image', 'max:5120'],
        ], [
            'email.regex' => 'Email must be a valid email ending with @example.com.',
            'password.required' => 'Password is required.',
            'password.regex' => 'Password must be at least 8 characters and include uppercase, lowercase, a number, and a symbol.',
            'firstname.regex' => 'First name must contain letters only (accents allowed), plus hyphens, apostrophes, periods, and middle dots.',
            'middlename.regex' => 'Middle name must contain letters only (accents allowed), plus hyphens, apostrophes, periods, and middle dots.',
            'lastname.regex' => 'Last name must contain letters only (accents allowed), plus hyphens, apostrophes, periods, and middle dots.',
            'contact_number.regex' => 'Contact number must be a valid PH number.',
        ]);

        if ($currentUser && $currentUser->role === 'patient') {
            unset(
                $data['role'],
                $data['status'],
                $data['account_activated'],
                $data['is_first_login'],
                $data['prc_license'],
                $data['designation'],
                $data['hire_date'],
                $data['employment_status'],
                $data['active_in_service'],
                $data['ptr_number'],
                $data['emergency_contact'],
                $data['emergency_contact_number'],
                $data['occupation'],
                $data['civil_status'],
                $data['nationality'],
                $data['philhealth_number'],
                $data['philhealth_member'],
                $data['from_opol']
            );
        }

        $originalAccountActivated = (bool) $user->account_activated;
        $previousStatus = (string) ($user->status ?? '');

        if (array_key_exists('password', $data)) {
            $data['password_hash'] = Hash::make($data['password']);
            unset($data['password']);
        }

        if (array_key_exists('must_change_credentials', $data)) {
            if ($data['must_change_credentials'] === false && $user->role !== 'patient') {
                $user->is_first_login = false;
            }
        }

        foreach (['firstname', 'middlename', 'lastname'] as $key) {
            if (array_key_exists($key, $data) && $data[$key] !== null) {
                $normalized = preg_replace('/\s+/u', ' ', trim((string) $data[$key]));
                $normalized = preg_replace("/\\s*([\\.'\\-\\x{00B7}])\\s*/u", '$1', $normalized);
                $data[$key] = $normalized === '' ? null : $normalized;
            }
        }

        if ($user->role === 'patient' && array_key_exists('email', $data)) {
            // Convert empty string to null for non-activated patients
            if ($data['email'] === '' || $data['email'] === null) {
                if ((bool) $user->account_activated) {
                    throw ValidationException::withMessages([
                        'email' => 'Activated patient portal accounts must keep a valid email.',
                    ]);
                }
                $data['email'] = null; // allow clearing email for non-activated
            }
        }

        $this->assertAdministrationStaysReachable($currentUser, $user, $data);

        $user->update($data);

        // A password change has to end the sessions that were opened with the
        // old one - otherwise a device that is already signed in keeps working
        // and the reset is only cosmetic for whoever else holds the account.
        $newStatus = array_key_exists('status', $data) ? (string) $data['status'] : '';
        $deactivation = array_key_exists('status', $data)
            && $newStatus !== $previousStatus
            && in_array($newStatus, ['inactive', 'suspended'], true);

        if (array_key_exists('password_hash', $data)) {
            $this->revokeCredentialsOtherThan($request->user(), $user);
        } elseif ($deactivation) {
            // Setting the account inactive or suspended has to boot the
            // sessions it was using - an account that can no longer be used
            // must not keep working on a phone that already logged in.
            $this->revokeCredentialsOtherThan($request->user(), $user, 'deactivated');
        }

        // Handle profile photo upload
        if ($request->hasFile('prof_path')) {
            $path = EncryptedFile::store($request->file('prof_path'), 'profiles');
            if ($path) {
                $user->update(['prof_path' => $path]);
            }
        }

        LogEntry::write(
            optional($request->user())->user_id ? (int) $request->user()->user_id : null,
            'user_updated',
            'users',
            (int) $user->user_id,
            [
                'fields' => array_keys($data),
            ]
        );

        if (! $originalAccountActivated && (bool) $user->account_activated) {
            Notification::notifyAdmins('[Account Activated] A user activated their account.');
        }

        return $user->refresh();
    }

   
    /**
     * Refuses the two edits that can lock every administrator out of the
     * system: an admin deactivating or demoting their own account, and the last
     * usable administrator being deactivated or demoted. Without this the
     * Manage Users screen could suspend the only admin and nobody could ever
     * sign in to restore it.
     *
     * @param  array<string, mixed>  $data
     */
    private function assertAdministrationStaysReachable(?User $actor, User $target, array $data): void
    {
        $newStatus = array_key_exists('status', $data) ? (string) $data['status'] : (string) $target->status;
        $newRole = array_key_exists('role', $data) ? (string) $data['role'] : (string) $target->role;

        $deactivating = $newStatus !== (string) $target->status
            && in_array($newStatus, ['inactive', 'suspended'], true);
        $demoting = (string) $target->role === 'admin' && $newRole !== 'admin';

        if (! $deactivating && ! $demoting) {
            return;
        }

        $field = $deactivating ? 'status' : 'role';

        if ($actor && (int) $actor->user_id === (int) $target->user_id) {
            throw ValidationException::withMessages([
                $field => 'You cannot deactivate or change the role of your own account. Ask another administrator.',
            ]);
        }

        if ((string) $target->role === 'admin') {
            $otherActiveAdmin = User::query()
                ->where('role', 'admin')
                ->where('status', 'active')
                ->where('user_id', '!=', $target->user_id)
                ->exists();

            if (! $otherActiveAdmin) {
                throw ValidationException::withMessages([
                    $field => 'This is the last active administrator. Give another account the admin role first.',
                ]);
            }
        }
    }

    private function revokeCredentialsOtherThan(?User $caller, User $target, string $reason = 'password'): void
    {
        $sameAccount = $caller && (int) $caller->user_id === (int) $target->user_id;

        $keepTokenId = null;
        if ($sameAccount) {
            $token = $caller->currentAccessToken();
            if ($token instanceof PersonalAccessToken) {
                $keepTokenId = $token->getKey();
            }
        }

        $revokedSessions = $keepTokenId !== null
            ? $target->tokens()->whereKeyNot($keepTokenId)->count()
            : $target->tokens()->count();

        if ($keepTokenId !== null) {
            $target->tokens()->whereKeyNot($keepTokenId)->delete();
        } else {
            $target->tokens()->delete();
        }

        // The reason is what the killed device is told afterwards: a credential
        // change reads as a password update, while a deactivated/suspended
        // account is explained as the account being disabled - neither should
        // be mistaken for someone breaking in.
        if ($revokedSessions > 0) {
            LogEntry::write(
                (int) $target->user_id,
                'sessions_revoked',
                'users',
                (int) $target->user_id,
                ['reason' => $reason, 'revoked' => $revokedSessions]
            );
        }

        if (! $sameAccount && config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))
                ->where('user_id', $target->user_id)
                ->delete();
        }
    }

    public function destroy(Request $request, User $user)
    {
        $currentUser = $request->user();
        if ($currentUser && $currentUser->role === 'patient') {
            abort(403);
        }

        $user->delete();

        LogEntry::write(
            optional($request->user())->user_id ? (int) $request->user()->user_id : null,
            'user_deleted',
            'users',
            (int) $user->user_id
        );

        return response()->json([
            'message' => 'User deleted',
        ]);
    }

    public function register(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'firstname' => ['nullable', 'string'],
            'lastname' => ['nullable', 'string'],
        ]);

        $user = User::create([
            'email' => $data['email'],
            'password_hash' => Hash::make($data['password']),
            'role' => 'patient',
            'status' => 'active',
            'is_dependent' => false,
            'account_activated' => true,
            'is_first_login' => true,
            'must_change_credentials' => false,
            'firstname' => $data['firstname'] ?? null,
            'lastname' => $data['lastname'] ?? null,
        ]);

        LogEntry::write(
            (int) $user->user_id,
            'patient_registered',
            'users',
            (int) $user->user_id
        );

        return response()->json($user, 201);
    }

    public function invite(Request $request)
    {
        $currentUser = $request->user();
        if ($currentUser && $currentUser->role === 'patient') {
            abort(403);
        }

        $data = $request->validate([
            'email' => ['required', 'email', 'unique:users,email'],
            'role' => ['required', 'in:admin,doctor,receptionist,patient,laboratory_personnel,triage_staff'],
            // Only needed when the invite creates another administrator; see below.
            'current_password' => ['nullable', 'string'],
            'status' => ['nullable', 'in:active,inactive,suspended'],
            'firstname' => ['nullable', 'string'],
            'lastname' => ['nullable', 'string'],
            'middlename' => ['nullable', 'string'],
            'birthdate' => ['nullable', 'date'],
            'sex' => ['nullable', 'string'],
            'civil_status' => ['nullable', 'string'],
            'nationality' => ['nullable', 'string'],
            'address' => ['nullable', 'string'],
            'contact_number' => ['nullable', 'string'],
            'emergency_contact' => ['nullable', 'string'],
            'emergency_contact_number' => ['nullable', 'string'],
            'occupation' => ['nullable', 'string'],
            'philhealth_number' => ['nullable', 'string'],
            'ptr_number' => ['nullable', 'string'],
            'employment_status' => ['nullable', 'in:contractual,permanent'],
            'active_in_service' => ['nullable', 'boolean'],
            'prc_license' => ['nullable', 'string'],
            'designation' => ['nullable', 'string'],
            'employee_number' => ['nullable', 'string'],
            'hire_date' => ['nullable', 'date'],
        ]);

        // Inviting an administrator is privilege escalation, so the acting admin
        // has to re-prove it is them - the same rule the role-change flow applies.
        if (($data['role'] ?? null) === 'admin') {
            $currentPassword = (string) ($data['current_password'] ?? '');
            if ($currentPassword === ''
                || ! Hash::check($currentPassword, (string) optional($currentUser)->password_hash)) {
                throw ValidationException::withMessages([
                    'current_password' => 'Enter your password to create an administrator account.',
                ]);
            }
        }
        unset($data['current_password']);

        $plainPassword = Str::random(12);

        $data['password_hash'] = Hash::make($plainPassword);
        $data['status'] = $data['status'] ?? 'active';
        $data['is_first_login'] = true;
        if (($data['role'] ?? null) === 'patient') {
            $data['must_change_credentials'] = true;
        }

        $user = \Illuminate\Support\Facades\DB::transaction(function () use ($data, $request) {
            $user = User::create($data);

            LogEntry::write(
                optional($request->user())->user_id ? (int) $request->user()->user_id : null,
                'user_invited',
                'users',
                (int) $user->user_id,
                [
                    'role' => $user->role,
                ]
            );

          
        if ($user->role === 'doctor') {
            Notification::notifyAdmins('[Doctor Added] A new doctor account was created.');
        } elseif ($user->role === 'triage_staff') {
            Notification::notifyAdmins('[Triage Staff Added] A new triage staff account was created.');
        }
        elseif ($user->role === 'laboratory_personnel') {
            Notification::notifyAdmins('[Laboratory Personnel Added] A new laboratory personnel account was created.');
        }
        elseif ($user->role === 'receptionist') {
            Notification::notifyAdmins('[Receptionist Added] A new receptionist account was created.');
        }

            return $user;
        });

        // Queued rather than sent inline. The account is already committed by
        // this point, so holding the dialog open while Gmail confirms the
        // hand-off only made inviting someone feel slow - and a mail failure
        // left the caller with a half-done result they had no way to finish.
        // Delivery problems are logged instead.
        try {
            // This endpoint creates any role, so a patient account gets the
            // patient wording (mobile app call to action) rather than the staff
            // dashboard invite.
            Mail::to($user->email)->queue($user->role === 'patient'
                ? new PatientAccountMail($user, $plainPassword)
                : new UserInviteMail($user, $plainPassword));
        } catch (\Throwable $e) {
            report($e);
        }

        return response()->json($user, 201);
    }

    /**
     * Regenerate a staff member's temporary password and email it. Admin only -
     * the route lives in the admin tier. Patients keep their own endpoint
     * (PatientController::resendCredentials) because only theirs depends on
     * portal activation.
     */
    public function resendCredentials(Request $request, User $user)
    {
        if ($user->role === 'patient') {
            abort(404);
        }

        $data = $request->validate([
            'email' => ['required', 'email', "unique:users,email,{$user->user_id},user_id"],
        ]);

        $plainPassword = Str::random(12);

        $user->update([
            'email' => trim((string) $data['email']),
            'password_hash' => Hash::make($plainPassword),
            'is_first_login' => true,
            'must_change_credentials' => true,
        ]);

        // The old password is gone, so every device signed in with it has to go
        // too - a credential reset that left the old session alive would be
        // pointless on the very account it is meant to rescue.
        $this->revokeCredentialsOtherThan($request->user(), $user);

        LogEntry::write(
            optional($request->user())->user_id ? (int) $request->user()->user_id : null,
            'user_credentials_resent',
            'users',
            (int) $user->user_id,
            ['role' => $user->role]
        );

        // Queued for the same reason as the invite: the new password is already
        // saved, so waiting on the mail server only delayed the answer. The
        // outcome is reported back so the UI never claims an email was sent
        // when queueing it failed.
        $mailQueued = false;
        try {
            Mail::to($user->email)->queue(new UserInviteMail($user, $plainPassword));
            $mailQueued = true;
        } catch (\Throwable $e) {
            report($e);
        }

        return response()->json([
            'user' => $user->refresh(),
            'credentials_emailed' => $mailQueued,
        ]);
    }

    public function dependents(Request $request, User $user)
    {
        $currentUser = $request->user();
        if ($currentUser && $currentUser->role === 'patient' && (int) $currentUser->user_id !== (int) $user->user_id) {
            abort(403);
        }

        return $user->children()->get();
    }

    public function updateSignature(Request $request)
    {
        $currentUser = $request->user();
        if (! $currentUser) {
            abort(401);
        }
        if (! in_array($currentUser->role, ['admin', 'doctor', 'laboratory', 'laboratory_personnel'], true)) {
            abort(403);
        }

        $data = $request->validate([
            'signature' => ['required', 'image', 'max:5120'],
        ]);

        $file = $data['signature'];
        $ext = strtolower($file->guessExtension() ?: $file->extension() ?: $file->getClientOriginalExtension() ?: 'png');

        $oldPath = $currentUser->signature_path;

        $filename = 'signature_'.$currentUser->user_id.'_'.now()->format('YmdHis').'.'.$ext;
        $path = EncryptedFile::store($file, 'signatures', $filename);

        $currentUser->update([
            'signature_path' => $path,
        ]);

        if (is_string($oldPath) && trim($oldPath) !== '' && $oldPath !== $path) {
            EncryptedFile::delete($oldPath);
        }

        return $currentUser->refresh();
    }

    public function updateProfilePicture(Request $request)
    {
        $currentUser = $request->user();
        if (! $currentUser) {
            abort(401);
        }

        $data = $request->validate([
            'prof_path' => ['required', 'image', 'max:5120'],
        ]);

        $file = $data['prof_path'];
        $ext = strtolower($file->guessExtension() ?: $file->extension() ?: $file->getClientOriginalExtension() ?: 'png');

        $oldPath = $currentUser->prof_path ?? null;

        $filename = 'profile_'.$currentUser->user_id.'_'.now()->format('YmdHis').'.'.$ext;
        $path = EncryptedFile::store($file, 'profiles', $filename);

        // We use DB to update if model doesn't have it in fillable
        DB::table('users')->where('user_id', $currentUser->user_id)->update([
            'prof_path' => $path,
        ]);

        if (is_string($oldPath) && trim($oldPath) !== '' && $oldPath !== $path) {
            EncryptedFile::delete($oldPath);
        }

        return $currentUser->refresh();
    }

    public function profilePicture(Request $request, User $user)
    {
        // Reached from <Image> tags, which cannot send a bearer token, so the
        // route is unauthenticated. Only UUID-addressed avatars are public
        // (UUIDs are unguessable); numeric user_id links still need a session
        // so photos can't be enumerated by walking the id space.
        // `$request->route('user')` is the bound model, so read the raw URI
        // segment instead to know whether the caller addressed us by UUID.
        $routeKey = (string) ($request->route()->originalParameter('user') ?? '');
        if (! Str::isUuid($routeKey) && ! $request->user()) {
            abort(404);
        }

        $response = EncryptedFile::response($user->prof_path ?? null);
        if ($response === null) {
            abort(404);
        }

        return $response;
    }

    public function verifyCurrentPassword(Request $request)
    {
        $currentUser = $request->user();
        if (! $currentUser) {
            abort(401);
        }

        $data = $request->validate([
            'current_password' => ['required', 'string'],
        ]);

        $ip = (string) ($request->ip() ?? '');
        $verifyKey = 'password_verify:uid:'.(int) $currentUser->user_id.':ip:'.strtolower(trim($ip));
        $tokenKey = 'password_change_token:'.(int) $currentUser->user_id;

        if (RateLimiter::tooManyAttempts($verifyKey, 3)) {
            $retryAfter = RateLimiter::availableIn($verifyKey);

            LogEntry::write(
                (int) $currentUser->user_id,
                'password_verify_attempt',
                'users',
                (int) $currentUser->user_id,
                [
                    'success' => false,
                    'reason' => 'RATE_LIMITED',
                    'ip' => $ip,
                    'retry_after' => $retryAfter,
                ]
            );

            return response()->json([
                'message' => 'Too many password attempts. Please try again later.',
                'code' => 'PASSWORD_COOLDOWN',
                'retry_after' => $retryAfter,
            ], 429);
        }

        $currentPassword = (string) $data['current_password'];
        if (! Hash::check($currentPassword, (string) $currentUser->password_hash)) {
            RateLimiter::hit($verifyKey, 300);
            $tries = RateLimiter::attempts($verifyKey);

            LogEntry::write(
                (int) $currentUser->user_id,
                'password_verify_attempt',
                'users',
                (int) $currentUser->user_id,
                [
                    'success' => false,
                    'reason' => 'INVALID_CURRENT_PASSWORD',
                    'ip' => $ip,
                    'attempts' => $tries,
                ]
            );

            return response()->json([
                'message' => 'Current password is incorrect.',
                'code' => 'INVALID_CURRENT_PASSWORD',
                'tries_remaining' => max(0, 3 - $tries),
            ], 422);
        }

        RateLimiter::clear($verifyKey);

        $token = Str::random(48);
        $expiresAt = now()->addMinutes(10);

        Cache::store('file')->put($tokenKey, [
            'token' => $token,
            'expires_at' => $expiresAt->toIso8601String(),
        ], $expiresAt);

        LogEntry::write(
            (int) $currentUser->user_id,
            'password_verify_attempt',
            'users',
            (int) $currentUser->user_id,
            [
                'success' => true,
                'ip' => $ip,
            ],
            5
        );

        return response()->json([
            'verified' => true,
            'token' => $token,
            'expires_in' => 600,
        ]);
    }

    public function changePassword(Request $request)
    {
        $currentUser = $request->user();
        if (! $currentUser) {
            abort(401);
        }

        $data = $request->validate([
            'token' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed', 'regex:/^(?=.*[a-z])(?=.*[A-Z])(?=.*\\d)(?=.*[^A-Za-z0-9]).+$/'],
        ], [
            'password.regex' => 'Password must be at least 8 characters and include uppercase, lowercase, a number, and a symbol.',
        ]);

        $store = Cache::store('file');
        $tokenKey = 'password_change_token:'.(int) $currentUser->user_id;

        $tokenState = $store->get($tokenKey);
        $tokenState = is_array($tokenState) ? $tokenState : null;

        $expectedToken = $tokenState && isset($tokenState['token']) ? (string) $tokenState['token'] : '';
        if ($expectedToken === '' || ! hash_equals($expectedToken, (string) $data['token'])) {
            return response()->json([
                'message' => 'Password verification is required. Please verify your current password again.',
                'code' => 'PASSWORD_VERIFY_REQUIRED',
            ], 422);
        }

        $currentUser->password_hash = Hash::make((string) $data['password']);
        if ($currentUser->role === 'patient') {
            $currentUser->must_change_credentials = false;
        } else {
            if ($currentUser->is_first_login) {
                $currentUser->is_first_login = false;
            }
        }
        $currentUser->save();

        $store->forget($tokenKey);

        if ($currentUser->role === 'patient') {
            Notification::notifyUsers(
                [(int) $currentUser->user_id],
                '[Password Changed] Your account password was updated.',
                'system',
                'Password Updated',
                $currentUser->user_id,
                'users'
            );
        }

        LogEntry::write(
            (int) $currentUser->user_id,
            'password_changed',
            'users',
            (int) $currentUser->user_id,
            []
        );

        return response()->json([
            'message' => 'Password updated',
        ]);
    }

    public function signature(User $user)
    {
        $response = EncryptedFile::response($user->signature_path);
        if ($response === null) {
            abort(404);
        }

        return $response;
    }

    public function currentUser(Request $request)
    {
        $user = $request->user();
        return response()->json([
            'user_id' => $user->user_id,
            'role' => $user->role,
            'email' => $user->email,
            'firstname' => $user->firstname,
            'lastname' => $user->lastname,
        ]);
    }
}
