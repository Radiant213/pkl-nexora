<?php

namespace App\Mail;

use App\Models\Presence;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class IzinSakitNotificationMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public Presence $presence)
    {
        $this->presence->loadMissing('user');
    }

    public function envelope(): Envelope
    {
        $nama = $this->presence->user?->name ?? 'Anggota PKL';

        return new Envelope(
            subject: '[Presensi PKL] '.$this->presence->status->value.' — '.$nama,
        );
    }

    public function content(): Content
    {
        $presence = $this->presence->loadMissing('user');

        return new Content(
            view: 'emails.izin-sakit',
            with: [
                'presence' => $presence,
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
