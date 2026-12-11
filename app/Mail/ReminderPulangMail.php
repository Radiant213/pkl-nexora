<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ReminderPulangMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public User $user,
        public string $tanggalLabel,
        public bool $belumCheckOut,
        public bool $belumIsiLogbook,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Pengingat Check-out & Logbook PKL — '.$this->tanggalLabel,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.reminder-pulang',
            with: [
                'user' => $this->user,
                'tanggalLabel' => $this->tanggalLabel,
                'belumCheckOut' => $this->belumCheckOut,
                'belumIsiLogbook' => $this->belumIsiLogbook,
                'presensiUrl' => route('presensi.index'),
                'logbookUrl' => route('logbooks.create'),
            ],
        );
    }

    /**
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        return [];
    }
}
