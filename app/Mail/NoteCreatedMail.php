<?php

namespace App\Mail;

use App\Models\Note;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Str;

class NoteCreatedMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public Note $note)
    {
        $this->note->loadMissing('user');
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: '[Notes PKL] '.$this->note->judul,
        );
    }

    public function content(): Content
    {
        $note = $this->note->loadMissing('user');

        return new Content(
            view: 'emails.note-created',
            with: [
                'note' => $note,
                'potonganIsi' => Str::limit(trim($note->isi), 200),
                'notesUrl' => route('notes.index'),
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
