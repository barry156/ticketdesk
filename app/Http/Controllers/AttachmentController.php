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

        // Always as download: an uploaded file must never be rendered by the browser on our domain.
        return Storage::disk($attachment->disk)->download($attachment->path, $attachment->original_name, [
            'Content-Type' => $attachment->mime_type,
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
