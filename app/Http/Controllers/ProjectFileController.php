<?php

namespace App\Http\Controllers;

use App\Models\ProjectFile;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Download aus der Dateiablage – nur für das Projektteam.
 */
class ProjectFileController extends Controller
{
    public function download(ProjectFile $file): StreamedResponse
    {
        abort_unless(auth()->user()?->isProjectMember(), 403);

        $disk = Storage::disk(ProjectFile::DISK);
        abort_unless($disk->exists($file->path), 404, 'Die Datei fehlt auf dem Server.');

        $inline = request()->boolean('ansehen') && in_array($file->mime, ['application/pdf', 'image/jpeg', 'image/png', 'image/webp', 'image/gif'], true);

        return $inline
            ? $disk->response($file->path, $file->name, ['Content-Type' => $file->mime])
            : $disk->download($file->path, $file->name);
    }
}
