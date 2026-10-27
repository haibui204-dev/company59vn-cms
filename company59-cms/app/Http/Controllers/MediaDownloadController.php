<?php

namespace App\Http\Controllers;

use App\Services\PathContainment;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * B-12: attachment delivery for media-library PDFs.
 *
 * PDFs live under public/uploads (the media library contract). The web-server
 * rule adds Content-Disposition/nosniff to direct hits; this route is the
 * explicit controller-layer path and is what the admin library links to.
 */
class MediaDownloadController extends Controller
{
    public function show(string $uuid): Response
    {
        if (! Str::isUuid($uuid)) {
            abort(404);
        }

        $media = DB::table('media')->where('uuid', $uuid)->first();
        if (! $media || ! is_string($media->file_path ?? null) || $media->file_path === '') {
            abort(404);
        }

        $isPdf = str_starts_with((string) ($media->mime_type ?? ''), 'application/pdf')
            || strtolower(pathinfo($media->file_path, PATHINFO_EXTENSION)) === 'pdf';

        if (! $isPdf) {
            abort(404);
        }

        $absolute = PathContainment::publicPath($media->file_path, ['uploads']);
        if ($absolute === null || ! is_file($absolute)) {
            abort(404);
        }

        $filename = $this->safeFilename((string) ($media->file_name ?? basename($absolute)));

        return response()
            ->file($absolute, [
                'Content-Type' => 'application/pdf',
                'X-Content-Type-Options' => 'nosniff',
                'Content-Security-Policy' => "default-src 'none'; sandbox",
                'Cache-Control' => 'private, max-age=0, no-store',
            ])
            ->setContentDisposition('attachment', $filename);
    }

    private function safeFilename(string $name): string
    {
        $name = basename(str_replace('\\', '/', $name));
        $name = Str::ascii($name);
        $name = preg_replace('/[^A-Za-z0-9._-]+/', '_', $name) ?? 'document.pdf';
        $name = trim($name, '._-');

        if ($name === '' || ! str_contains($name, '.')) {
            return 'document.pdf';
        }

        return $name;
    }
}
