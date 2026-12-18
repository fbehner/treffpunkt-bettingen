<?php

namespace App\Mail;

use App\Models\ProjectTask;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Hinweis an die verantwortliche Person: neue Aufgabe im Projektbereich.
 */
class ProjectTaskAssigned extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public ProjectTask $task, public ?User $assignedBy = null) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Neue Aufgabe für dich: '.$this->task->title);
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.project-task-assigned');
    }
}
