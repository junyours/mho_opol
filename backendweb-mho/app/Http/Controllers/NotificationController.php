<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use App\Models\PatientVerification;
use App\Models\User;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        $query = Notification::query()->where('user_id', $user->user_id);

        if ($request->boolean('unread_only')) {
            $query->whereNull('read_at');
        }

        if ($request->boolean('exclude_message')) {
            $query->where('type', '!=', 'message');
        }

        if ($request->filled('type')) {
            $query->where('type', $request->query('type'));
        }

        $start = $this->normalizeDate($request->query('start_date'));
        $end = $this->normalizeDate($request->query('end_date'));

        // Legacy single-date param: treat it as a one-day range so existing
        // consumers keep working while callers migrate to start_date/end_date.
        if ($start === null && $end === null) {
            $legacy = $this->normalizeDate($request->query('date'));
            $start = $legacy;
            $end = $legacy;
        }

        // A one-sided range stays open-ended on the missing side, so "from"
        // alone means "everything since" rather than a single day.
        if ($start !== null) {
            $query->where('created_at', '>=', $start.' 00:00:00');
        }
        if ($end !== null) {
            $query->where('created_at', '<=', $end.' 23:59:59');
        }

        $perPage = (int) $request->query('per_page', 15);
        if ($perPage < 1) $perPage = 15;
        if ($perPage > 100) $perPage = 100;

        $notifications = $query->orderByDesc('created_at')->paginate($perPage);

        // Convert to arrays to include navigation data in serialization
        $notifications->getCollection()->transform(function ($notification) use ($user) {
            $data = $notification->toArray();
            $data['navigation'] = $this->getNavigationData($notification, $user);
            return $data;
        });

        return $notifications;
    }

    public function unreadCount(Request $request)
    {
        $userId = $request->user()->user_id;

        $totalUnread = Notification::where('user_id', $userId)
            ->whereNull('read_at')
            ->count();

        $messageUnread = Notification::where('user_id', $userId)
            ->whereNull('read_at')
            ->where('type', 'message')
            ->count();

        $notificationUnread = $totalUnread - $messageUnread;

        return response()->json([
            'total' => $totalUnread,
            'messages' => $messageUnread,
            'notifications' => max(0, $notificationUnread),
        ]);
    }

    public function markAllAsRead(Request $request)
    {
        $userId = $request->user()->user_id;

        $query = Notification::where('user_id', $userId)->whereNull('read_at');

        $ids = $request->input('ids');
        $type = $request->query('type');

        if (is_array($ids) && $ids !== []) {
            // The dashboard dropdown shows one page of rows; only those the
            // patient actually saw are cleared, the rest stay unread for the
            // notifications screen.
            $query->whereIn('notification_id', array_map('intval', $ids));
        } elseif (is_string($type) && $type !== '') {
            // Scoped sweep - the chat screen clears its own "message" rows so
            // the two header badges stay independent.
            $query->where('type', $type);
        } else {
            // A blanket clear must leave unread chat messages alone; those have
            // their own badge and are only cleared by opening the chat.
            $query->where('type', '!=', 'message');
        }

        $updated = $query->update(['read_at' => now()]);

        return response()->json([
            'message' => 'All notifications marked as read.',
            'updated' => $updated,
        ]);
    }

    public function update(Request $request, Notification $notification)
    {
        $this->authorizeNotificationOwner($request, $notification);

        $data = $request->validate([
            'read_at' => ['sometimes', 'nullable', 'date'],
        ]);

        if ($request->has('is_read')) {
            $isRead = $request->boolean('is_read');
            $data['read_at'] = $isRead ? now() : null;
        }

        $notification->update($data);

        $result = $notification->fresh()->toArray();
        $result['navigation'] = $this->getNavigationData($notification->fresh(), $request->user());

        return response()->json($result);
    }

    public function destroy(Request $request, Notification $notification)
    {
        $this->authorizeNotificationOwner($request, $notification);

        $notification->delete();

        return response()->json([
            'message' => 'Notification deleted',
        ]);
    }

    protected function authorizeNotificationOwner(Request $request, Notification $notification): void
    {
        if ($notification->user_id !== $request->user()->user_id) {
            abort(403, 'Unauthorized');
        }
    }

    /**
     * Role-aware section mapping for navigation URLs.
     */
    protected function getSectionForRole(string $role, string $route): ?string
    {
        $map = [
            'receptionist' => [
                'appointments' => 'book-appointment',
                'walk-ins'     => 'walk-ins',
                'queue'        => 'queue-management',
                'transactions' => 'record-payment',
                'verifications'=> 'verification-oversight',
                'patients'     => 'register-patient',
                'messages'     => null, // special - open modal
            ],
            'triage_staff' => [
                'patients'     => 'register-patient',
            ],
            'admin' => [
                'appointments'     => 'appointments',
                'user-management'  => 'user-management',
                'verifications'    => 'verification-oversight',
                'patient-records'  => 'patient-records',
                'patients'         => 'patient-records',
                'transactions'     => 'reports',
                'staff'            => 'doctor-management',
                'reports'          => 'reports',
                'inventory'        => 'lab-inventory',
                'logs'             => 'logs',
            ],
            'laboratory_personnel' => [
                'inventory'        => 'lab-inventory',
            ],
            'laboratory' => [
                'inventory'        => 'lab-inventory',
            ],
            'doctor' => [
                'appointments' => 'my-schedule',
                'walk-ins'     => 'my-schedule',
                'queue'        => 'queue',
                'visits'       => 'visits',
                'prescriptions'=> 'prescriptions',
                'patients'     => 'my-patients',
            ],
        ];

        return $map[$role][$route] ?? null;
    }

    /**
     * Generate navigation data for a notification based on user role.
     */
    protected function getNavigationData($notification, User $user): array
    {
        $role = $user->role ?? 'receptionist';

        $navData = [
            'route'        => null,
            'label'        => null,
            'section'      => null,
            'navigate_url' => null,
            'action'       => null,     // 'open-messages-modal' | 'open-rescheduling-panel' | null
            'params'       => [],
        ];

        $type = $notification->type ?? '';
        $refTable = $notification->reference_table ?? '';
        $refId = $notification->reference_id;

        // A closed clinic window that stranded patients is worked out of the
        // header's rescheduling panel, so the alert opens that panel instead of
        // a dashboard section - for the admin and the front desk alike.
        if (in_array($role, ['admin', 'receptionist'], true)
            && $notification->message
            && str_contains(strtolower((string) $notification->message), '[affected patients]')) {
            $navData['action'] = 'open-rescheduling-panel';
            $navData['label'] = 'Open Reschedule Panel';

            return $navData;
        }

        // An administrator corrected or voided a remittance the front desk
        // filed. Treasury has no entry in the reference-table enum, so the alert
        // is recognised by the marker its creator prefixes to the message, and
        // it opens the Treasury screen it is about.
        if ($role === 'receptionist'
            && $notification->message
            && str_contains(strtolower((string) $notification->message), '[treasury ')) {
            $navData['route'] = 'treasury';
            $navData['section'] = 'treasury';
            $navData['label'] = 'View Treasury';
            $navData['navigate_url'] = route('dashboard', ['role' => $role, 'section' => 'treasury'], false);

            return $navData;
        }

        // Laboratory result notifications open the doctor's consultation screen
        // for the appointment the result belongs to.
        if ($type === 'lab' && $role === 'doctor' && $refId) {
            $labRequest = \App\Models\LabRequest::with('appointmentService')->find($refId);
            $appointmentId = $labRequest && $labRequest->appointmentService
                ? $labRequest->appointmentService->appointment_id
                : null;
            if ($appointmentId) {
                $navData['section'] = 'consultation';
                $navData['label'] = 'View Lab Result';
                $navData['navigate_url'] = route('dashboard', [
                    'role' => $role,
                    'section' => 'consultation',
                    'appointment_id' => $appointmentId,
                ], false);
            }
            return $navData;
        }

        // Determine abstract route name
        $abstractRoute = null;

        switch ($type) {
            case 'appointment':
                $abstractRoute = 'appointments';
                $navData['label'] = 'View Appointment';
                break;
            case 'queue':
                $abstractRoute = 'queue';
                $navData['label'] = 'View Queue';
                break;
            case 'payment':
                $abstractRoute = 'transactions';
                $navData['label'] = 'View Transaction';
                break;
            case 'medical_record':
                $abstractRoute = 'patient-records';
                $navData['label'] = 'View Medical Record';
                break;
            case 'message':
                // The receptionist opens the messages modal; the patient's app
                // maps the same route onto its chat screen.
                $abstractRoute = 'messages';
                $navData['label'] = 'Open Messages';
                break;
            default:
                if ($refTable === 'patient_verifications') {
                    $abstractRoute = 'verifications';
                    $navData['label'] = 'View Verification';
                } elseif ($refTable === 'users') {
                    $abstractRoute = 'patients';
                    $navData['label'] = 'View Patient';
                } elseif ($refTable === 'transactions' || $refTable === 'payments') {
                    $abstractRoute = 'transactions';
                    $navData['label'] = 'View Transaction';
                } elseif ($refTable === 'inventory') {
                    $abstractRoute = 'inventory';
                    $navData['label'] = 'View Inventory';
                }
                break;
        }

        // For walk-in type notifications, route to walk-ins
        if ($notification->message && str_contains(strtolower($notification->message), 'walk-in')) {
            $abstractRoute = 'walk-ins';
            $navData['label'] = 'View Walk-ins';
        }

        // For patient message notifications
        if ($notification->message && str_contains(strtolower($notification->message), 'sent a message')) {
            $abstractRoute = 'messages';
            $navData['label'] = 'Open Messages';
        }

        // Admin account alerts carry no reference row - they are plain "system"
        // notifications - so they are recognised by the marker their creator
        // prefixes to the message. Sign-in failures belong to the audit log,
        // newly created accounts to User Management.
        if ($role === 'admin' && $notification->message) {
            $lowerMessage = strtolower((string) $notification->message);

            if (str_contains($lowerMessage, '[failed login attempts]')) {
                $abstractRoute = 'logs';
                $navData['label'] = 'View Logs';
            } elseif (str_contains($lowerMessage, '[doctor unavailable]')) {
                // Closed clinic slots are audited, so the admin lands on the log.
                $abstractRoute = 'logs';
                $navData['label'] = 'View Activity Log';
            } elseif (str_contains($lowerMessage, 'account was created')) {
                $abstractRoute = 'user-management';
                $navData['label'] = 'View Users';
            }
        }

        // Map abstract route to role-specific section
        if ($abstractRoute) {
            $navData['route'] = $abstractRoute;

            // Doctor: appointment & queue notifications → consultation view
            if ($role === 'doctor' && in_array($abstractRoute, ['appointments', 'queue'], true)) {
                // Appointment reminder notifications → navigate to my-schedule (appointments page)
                $isReminder = $notification->message && str_contains($notification->message, '[Appointment Reminder]');
                if ($isReminder) {
                    $navData['section'] = 'my-schedule';
                    $navData['label'] = 'View Appointments';
                    $navData['navigate_url'] = route('dashboard', [
                        'role' => $role,
                        'section' => 'my-schedule',
                    ], false);
                } else {
                    $appointmentId = null;
                    if ($abstractRoute === 'appointments') {
                        $appointmentId = $refId;
                    } elseif ($abstractRoute === 'queue') {
                        $queue = \App\Models\Queue::find($refId);
                        $appointmentId = $queue?->appointment_id;
                    }
                    $navData['section'] = 'consultation';
                    $navData['label'] = 'Start Consultation';
                    $navData['navigate_url'] = route('dashboard', [
                        'role' => $role,
                        'section' => 'consultation',
                        'appointment_id' => $appointmentId,
                    ], false);
                }
            } elseif ($abstractRoute === 'messages' && $role === 'receptionist') {
                $navData['action'] = 'open-messages-modal';
                $navData['label'] = 'Open Messages';
            } else {
                $section = $this->getSectionForRole($role, $abstractRoute);
                if ($section) {
                    $navData['section'] = $section;

                    $navParams = [
                        'role' => $role,
                        'section' => $section,
                    ];

                    // A patient's appointment request opens the receptionist's
                    // "Appointment requests" tab straight away.
                    if ($role === 'receptionist'
                        && $section === 'book-appointment'
                        && $notification->message
                        && str_contains($notification->message, '[Appointment Request]')) {
                        $navParams['tab'] = 'requests';
                        $navData['label'] = 'Review Request';
                    }

                    // The receptionist books against a doctor's slots, so a
                    // "doctor unavailable" alert opens the booking screen.
                    if ($role === 'receptionist'
                        && $section === 'book-appointment'
                        && $notification->message
                        && str_contains($notification->message, '[Doctor Unavailable]')) {
                        $navData['label'] = 'View Doctor Schedule';
                    }

                    $navData['navigate_url'] = route('dashboard', $navParams, false);
                }
            }
        }

        return $navData;
    }
}
