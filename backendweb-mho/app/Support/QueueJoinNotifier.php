<?php

namespace App\Support;

use App\Models\Conversation;
use App\Models\Message;
use App\Models\Notification;
use App\Models\Queue;

/**
 * Tells a patient they have been placed on a queue.
 *
 * Being enqueued used to be silent - the first the patient heard was a status
 * change once staff started calling people, so a walk-in who never reached
 * "serving" got nothing at all. The in-app alert and the chatbot line quote the
 * same queue code, so the app and the chat can never disagree about which entry
 * the patient is waiting on.
 */
class QueueJoinNotifier
{
    public static function notify(Queue $queue): void
    {
        $queue->loadMissing('appointment');

        $patientId = (int) ($queue->appointment->patient_id ?? 0);
        if ($patientId < 1) {
            return;
        }

        $queueType = strtolower(trim((string) $queue->queue_type)) === 'laboratory'
            ? 'laboratory'
            : 'consultation';

        // The queue code is what the patient's app shows for the entry, so that
        // is what the message quotes. The number covers a row created before
        // codes existed.
        $code = trim((string) $queue->queue_code);
        if ($code === '') {
            $code = (string) (int) $queue->queue_number;
        }

        $body = 'You have been added to the '.$queueType
            .' queue. Your queue code is '.$code.'.';

        $conversation = Conversation::ensureForPatient($patientId);

        Message::create([
            'conversation_id' => $conversation->conversation_id,
            'sender' => 'bot',
            'message_text' => 'Queue update: '.$body,
        ]);

        Notification::notifyUsers(
            [$patientId],
            '[Queue Joined] '.$body,
            'queue',
            'Queue Joined',
            $queue->queue_id,
            'queues'
        );
    }
}
