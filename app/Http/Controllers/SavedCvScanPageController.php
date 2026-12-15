<?php

namespace App\Http\Controllers;

use App\Support\Talent\SavedCvScan;
use Symfony\Component\HttpFoundation\Response;

/**
 * A page image of a saved CV's scan (Phase 11 addition), for the copy panel
 * beside the education and work experience forms.
 *
 * The CV is personal data, so the link is signed (SavedCvScan::scanPageUrl:
 * the CV file's 40 random characters plus a signature that ends within two
 * hours) and the image is never cached by shared caches or indexed.
 */
class SavedCvScanPageController extends Controller
{
    public function __invoke(string $key, int $page): Response
    {
        $scan = SavedCvScan::find($key);
        $path = $scan?->scanPagePath($page);

        abort_if($path === null || ! SavedCvScan::disk()->exists($path), 404);

        return response((string) SavedCvScan::disk()->get($path), 200, [
            'Content-Type' => 'image/png',
            'Cache-Control' => 'private, max-age=3600',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Disposition' => 'inline; filename="cv-page-'.$page.'.png"',
        ]);
    }
}
