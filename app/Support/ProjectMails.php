<?php

namespace App\Support;

use App\Mail\ProjectTaskAssigned;
use App\Models\ProjectTask;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * E-Mails im Projektbereich. Versandfehler werden geloggt, nie weitergereicht.
 */
class ProjectMails
{
    public static function taskAssigned(ProjectTask $task): bool
    {
        $to = $task->assignee?->email;
        if (blank($to) || ! $task->assignee->is_active) {
            return false;
        }

        try {
            Mail::to($to)->send(new ProjectTaskAssigned($task, auth()->user()));

            return true;
        } catch (\Throwable $e) {
            Log::error('E-Mail zur Projektaufgabe konnte nicht gesendet werden', [
                'task' => $task->id,
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }
}
