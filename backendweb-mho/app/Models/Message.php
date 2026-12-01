<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Message extends Model
{
    use HasFactory;

    protected $table = 'messages';

    protected $primaryKey = 'message_id';

    protected $touches = ['conversation'];

    protected $fillable = [
        'conversation_id',
        'sender',
        'message_text',
        'is_read',
    ];

    protected $casts = [
        'message_text' => 'encrypted',
        'is_read' => 'boolean',
    ];

    /**
     * Messages the clinic wrote - queue updates, appointment notices - are not
     * "unread" for the staff who caused them. Only a patient's own message can
     * be unread, which is what the receptionist inbox counts.
     */
    protected static function booted(): void
    {
        static::creating(function (Message $message) {
            if ($message->sender !== 'user') {
                $message->is_read = true;
            }
        });
    }

    public function conversation()
    {
        return $this->belongsTo(Conversation::class, 'conversation_id', 'conversation_id');
    }

}
