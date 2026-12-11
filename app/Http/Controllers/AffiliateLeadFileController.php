<?php

namespace App\Http\Controllers;

use App\Models\AffiliateLead;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * Serves a file or image a partner attached to a lead. Uploads sit on the
 * private disk, so this is the only way to them: the lead's partner, the
 * programme's owner and administrators may open them, nobody else.
 */
class AffiliateLeadFileController extends Controller
{
    public function __invoke(Request $request, AffiliateLead $lead, string $field)
    {
        abort_unless($lead->isVisibleTo($request->user()), 404);

        $file = $lead->answerFile($field);
        abort_unless($file && Storage::disk('local')->exists($file['path']), 404);

        $inline = str_starts_with((string) ($file['mime'] ?? ''), 'image/') || ($file['mime'] ?? null) === 'application/pdf';

        return Storage::disk('local')->response($file['path'], $file['name'], [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ], $inline ? 'inline' : 'attachment');
    }
}
