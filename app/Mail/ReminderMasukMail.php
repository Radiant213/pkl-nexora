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

class ReminderMasukMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public User $user,
        public string $tanggalLabel,
        public string $jamMasuk,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Pengingat Presensi Masuk PKL — '.$this->tanggalLabel,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.reminder-masuk',
            with: [
                'user' => $this->user,
                'tanggalLabel' => $this->tanggalLabel,
                'jamMasuk' => $this->jamMasuk,
                'presensiUrl' => route('presensi.index'),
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
