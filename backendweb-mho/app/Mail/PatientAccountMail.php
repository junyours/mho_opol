<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Sign-in details for a patient account.
 *
 * Kept separate from UserInviteMail because patients sign in through the mobile
 * app rather than the staff dashboard, so the call to action points at the app
 * store instead of the web portal.
 */
class PatientAccountMail extends Mailable
{
    use Queueable;
    use SerializesModels;

    public User $user;

    public string $plainPassword;

    public function __construct(User $user, string $plainPassword)
    {
        $this->user = $user;
        $this->plainPassword = $plainPassword;
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Your patient account details - OPOL - MHO',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.patient_account_mail',
        );
    }
}
