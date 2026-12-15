<?php

namespace App\Http\Controllers;

use App\Support\Talent\TemporaryCv;
use Symfony\Component\HttpFoundation\Response;

/**
 * A scanned CV page (Phase 9) for the copy panel in the Talent Network form.
 *
 * The CV is personal data, so the link is signed (TemporaryCv::scanPageUrl:
 * the 40-character upload token plus a signature, ending when the upload is
 * deleted) and the image is never cached by shared caches or indexed.
 */
class CvScanPageController extends Controller
{
    public function __invoke(string $token, int $page): Response
    {
        $cv = TemporaryCv::find($token);
        $path = $cv?->scanPagePath($page);

        abort_if($path === null || ! TemporaryCv::disk()->exists($path), 404);

        return response((string) TemporaryCv::disk()->get($path), 200, [
            'Content-Type' => 'image/png',
            'Cache-Control' => 'private, max-age=3600',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Disposition' => 'inline; filename="cv-page-'.$page.'.png"',
        ]);
    }
}
