<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Attachment;
use App\Models\Lease;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** GET /attachments/{id} — photos are private; only the owning landlord can load them. */
class AttachmentController extends Controller
{
    public function show(Request $request, Attachment $attachment): StreamedResponse
    {
        // Photos of a signed lease show ID numbers.
        abort_if($request->user()->isCaretaker() && $attachment->attachable_type === (new Lease)->getMorphClass(), 403, __('team.landlord_only'));
        // The BelongsToLandlord scope already 404s other landlords' files.
        abort_unless(Storage::disk(Attachment::DISK)->exists($attachment->path), 404);

        return Storage::disk(Attachment::DISK)->response($attachment->path, null, [
            'Content-Type' => $attachment->mime,
            'Cache-Control' => 'private, max-age=604800',
        ]);
    }
}
