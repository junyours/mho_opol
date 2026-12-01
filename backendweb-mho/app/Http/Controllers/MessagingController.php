<?php

namespace App\Http\Controllers;

use App\Events\NewMessage;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\Notification;
use App\Models\User;
use App\Support\PiiSearch;
use Illuminate\Http\Request;

class MessagingController extends Controller
{
    public function index(Request $request)
    {
        $currentUser = $request->user();
        if (! $currentUser) {
            abort(401);
        }

        // Receptionists get a contact list rather than a chat list: every
        // registered patient is listed so a conversation can be started even
        // before the patient has ever written in.
        if ($currentUser->role === 'receptionist') {
            return $this->receptionistInbox($request);
        }

        if ($currentUser->role !== 'patient') {
            abort(403);
        }

        return Conversation::query()
            ->with(['user', 'latestMessage'])
            ->whereIn('user_id', $currentUser->accessiblePatientIds())
            ->withCount([
                'messages',
                'messages as unread_count' => function ($q) {
                    $q->where('sender', 'user')->where('is_read', false);
                },
            ])
            ->orderByDesc('updated_at')
            ->orderByDesc('conversation_id')
            ->paginate((int) $request->query('per_page', 15));
    }

    /**
     * One row per patient, whether or not they have ever exchanged a message.
     *
     * Patients who already have a conversation keep the usual chat payload
     * (latest message, unread count). The rest come back as a bare contact row
     * with a null conversation_id, and their conversation row is created
     * lazily the first time the receptionist sends something - so merely
     * browsing the list never writes to the database.
     */
    private function receptionistInbox(Request $request)
    {
        $perPage = (int) $request->query('per_page', 50);
        if ($perPage < 1) {
            $perPage = 50;
        }
        if ($perPage > 200) {
            $perPage = 200;
        }

        $search = trim((string) $request->query('search', ''));

        $query = User::query()
            ->where('users.role', 'patient')
            ->leftJoin('conversations as chat', function ($join) {
                $join->on('chat.user_id', '=', 'users.user_id')
                    ->whereNull('chat.deleted_at');
            })
            ->select([
                'users.user_id',
                'users.firstname',
                'users.middlename',
                'users.lastname',
                'users.email',
                'users.prof_path',
                'users.uuid',
                'chat.conversation_id',
            ])
            // Patients who already have a chat float to the top, most recent
            // activity first; everyone else stays in the list, newest account
            // first. Both groups are ordered in SQL so paging stays stable.
            ->orderByRaw('CASE WHEN chat.conversation_id IS NULL THEN 1 ELSE 0 END')
            ->orderByDesc('chat.updated_at')
            ->orderByDesc('users.user_id');

        if ($request->filled('patient_id')) {
            $query->where('users.user_id', (int) $request->query('patient_id'));
        }

        if ($search !== '') {
            $this->applyInboxSearch($query, $search);
        }

        $result = $query->paginate($perPage);

        // Same hybrid rule as the patient list: the blind index only matches a
        // *complete* stored value, so a partial term ("Ang" -> "Angela") finds
        // nothing there and is resolved by a PHP scan instead.
        if ($search !== '' && $result->total() === 0) {
            $ids = PiiSearch::userIdsMatching($search);
            $result = $query->whereIn('users.user_id', $ids !== [] ? $ids : [-1])->paginate($perPage);
        }

        return $result->setCollection($this->shapeInboxRows($result->getCollection()));
    }

    /**
     * Free-text inbox filter: plaintext email in SQL, plus the blind index for
     * exact encrypted matches and an id match for a numeric term.
     */
    private function applyInboxSearch($query, string $search): void
    {
        $query->where(function ($q) use ($search) {
            $q->where('users.email', 'like', '%'.$search.'%');

            if (is_numeric($search)) {
                $q->orWhere('users.user_id', (int) $search);
            }

            PiiSearch::orWhereIndexed($q, $search, PiiSearch::USER_INDEXES, 'users');

            foreach (PiiSearch::tokens($search) as $token) {
                PiiSearch::orWhereIndexed($q, $token, PiiSearch::USER_INDEXES, 'users');
            }
        });
    }

    /**
     * Swap each joined row for the payload the inbox renders. Rows that have a
     * conversation reuse the exact shape the patient branch returns.
     *
     * @param  \Illuminate\Support\Collection<int, User>  $rows
     * @return \Illuminate\Support\Collection<int, array<string, mixed>>
     */
    private function shapeInboxRows($rows)
    {
        $conversationIds = $rows->pluck('conversation_id')
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->values()
            ->all();

        $chats = [];

        if ($conversationIds !== []) {
            $chats = Conversation::query()
                ->with(['user', 'latestMessage'])
                ->withCount([
                    'messages',
                    'messages as unread_count' => function ($q) {
                        $q->where('sender', 'user')->where('is_read', false);
                    },
                ])
                ->whereIn('conversation_id', $conversationIds)
                ->get()
                ->keyBy('conversation_id')
                ->all();
        }

        return $rows->map(function (User $row) use ($chats) {
            $conversationId = $row->conversation_id ? (int) $row->conversation_id : null;

            if ($conversationId !== null && isset($chats[$conversationId])) {
                return $chats[$conversationId]->toArray();
            }

            // Only the handful of fields the list renders - serialising the
            // whole user model here would cost several queries per patient.
            return [
                'conversation_id' => null,
                'user' => [
                    'user_id' => (int) $row->user_id,
                    'firstname' => $row->firstname,
                    'middlename' => $row->middlename,
                    'lastname' => $row->lastname,
                    'email' => $row->email,
                    'prof_path_url' => $row->prof_path_url,
                ],
                'latest_message' => null,
                'messages_count' => 0,
                'unread_count' => 0,
                'updated_at' => null,
            ];
        })->values();
    }

    public function store(Request $request)
    {
        $currentUser = $request->user();
        if (! $currentUser) {
            abort(401);
        }

        $data = $request->validate([
            'patient_id' => ['nullable', 'exists:users,user_id'],
        ]);

        $targetPatientId = null;
        if ($currentUser->role === 'patient') {
            $targetPatientId = (int) $currentUser->user_id;
            if (array_key_exists('patient_id', $data) && $data['patient_id']) {
                $candidate = (int) $data['patient_id'];
                if (! $currentUser->canAccessPatientId($candidate)) {
                    abort(403);
                }
                $targetPatientId = $candidate;
            }
        } elseif ($currentUser->role === 'receptionist') {
            $targetPatientId = (int) ($data['patient_id'] ?? 0);
            if (! $targetPatientId) {
                return response()->json([
                    'message' => 'patient_id is required.',
                ], 422);
            }
        } else {
            abort(403);
        }

        $patient = User::query()->findOrFail($targetPatientId);
        if ($patient->role !== 'patient') {
            return response()->json([
                'message' => 'Target user must be a patient.',
            ], 422);
        }

        $conversation = Conversation::ensureForPatient($targetPatientId);

        return $conversation->load('user');
    }

    public function messages(Request $request, Conversation $conversation)
    {
        $currentUser = $request->user();
        if (! $currentUser) {
            abort(401);
        }

        if (! $this->canAccessConversation($currentUser, $conversation)) {
            abort(403);
        }

        $perPage = (int) $request->query('per_page', 15);
        if ($perPage < 1) {
            $perPage = 50;
        }
        if ($perPage > 200) {
            $perPage = 200;
        }

        if ($request->boolean('mark_read') && $currentUser->role === 'receptionist') {
            Message::where('conversation_id', $conversation->conversation_id)
                ->where('sender', 'user')
                ->where('is_read', false)
                ->update(['is_read' => true]);
        }

        return Message::query()
            ->where('conversation_id', $conversation->conversation_id)
            ->orderByDesc('message_id')
            ->paginate($perPage);
    }

    public function send(Request $request, Conversation $conversation)
    {
        $currentUser = $request->user();
        if (! $currentUser) {
            abort(401);
        }

        if (! $this->canAccessConversation($currentUser, $conversation)) {
            abort(403);
        }

        $data = $request->validate([
            'message_text' => ['required', 'string'],
        ]);

        $sender = null;

        if ($currentUser->role === 'patient') {
            $sender = 'user';
        } elseif ($currentUser->role === 'receptionist') {
            $sender = 'bot';
        } else {
            abort(403);
        }

        $message = Message::create([
            'conversation_id' => $conversation->conversation_id,
            'sender' => $sender,
            'message_text' => $data['message_text'],
            'is_read' => $sender === 'bot',
        ]);

        if ($currentUser->role === 'patient') {
            // Typed as a message alert rather than a plain system row so it
            // lands in the header's message bucket, not the notification one.
            Notification::notifyReceptionists('A patient has sent a message.', 'message', 'New Message');
        } else {
            // The patient's unread-chat badge is counted from the notifications
            // table, so every reply leaves a row the patient can clear by
            // opening the chat screen.
            Notification::notifyUsers(
                [$conversation->user_id],
                '[New Message] You have a new message from the clinic.',
                'message',
                'New Message'
            );
        }

        // Determine receiver for real-time event
        $receiverId = null;
        if ($currentUser->role === 'patient') {
            // Find a receptionist to notify
            $receptionist = User::where('role', 'receptionist')->where('status', 'active')->first();
            $receiverId = $receptionist?->user_id;
        } elseif ($currentUser->role === 'receptionist') {
            $receiverId = $conversation->user_id; // the patient
        }

        if ($receiverId) {
            try {
                event(new NewMessage($currentUser->user_id, $receiverId, $message, (int) $conversation->user_id));
            } catch (\Throwable $e) {
                // Silently fail
            }
        }

        return response()->json($message, 201);
    }

    private function canAccessConversation(User $currentUser, Conversation $conversation): bool
    {
        if ($currentUser->role === 'patient') {
            return $currentUser->canAccessPatientId((int) $conversation->user_id);
        }

        if ($currentUser->role === 'receptionist') {
            return true;
        }

        return false;
    }
}
