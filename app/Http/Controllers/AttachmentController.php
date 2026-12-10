<?php

namespace App\Http\Controllers;

use App\Models\Attachment;
use App\Models\Ticket;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AttachmentController extends Controller
{
    public function show(Ticket $ticket, Attachment $attachment): StreamedResponse
    {
        $this->authorize('downloadAttachment', [$ticket, $attachment]);

        // The file can be gone on hosts without persistent disk (e.g. after a redeploy).
        abort_unless(Storage::disk($attachment->disk)->exists($attachment->path), 404, 'Datei nicht mehr vorhanden.');

        // Always as download: an uploaded file must never be rendered by the browser on our domain.
        return Storage::disk($attachment->disk)->download($attachment->path, $attachment->original_name, [
            'Content-Type' => $attachment->mime_type,
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
