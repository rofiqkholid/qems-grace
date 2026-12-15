<?php

namespace App\Http\Controllers;

use App\Support\GraceStorage;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class GraceFileController extends Controller
{
    /**
     * Serve uploaded photos and documents from GRACE_STORAGE_PATH.
     */
    public function serve(Request $request, string $path): StreamedResponse
    {
        $folder = (string) $request->route('folder', '');
        $cleanPath = ltrim(str_replace('\\', '/', $path), '/');

        if ($folder === '' || $cleanPath === '' || str_contains($cleanPath, '..')) {
            abort(404);
        }

        $relativePath = trim($folder, '/') . '/' . $cleanPath;
        $fullPath = GraceStorage::resolveExistingPath($relativePath);

        if ($fullPath === null) {
            abort(404);
        }

        $stream = @fopen($fullPath, 'rb');
        if ($stream === false) {
            abort(404);
        }

        $mime = @mime_content_type($fullPath) ?: $this->guessMimeType($fullPath);
        $size = @filesize($fullPath);

        $headers = [
            'Content-Type' => $mime,
            'Cache-Control' => 'public, max-age=86400',
        ];
        if ($size !== false) {
            $headers['Content-Length'] = (string) $size;
        }

        return response()->stream(function () use ($stream) {
            fpassthru($stream);
            if (is_resource($stream)) {
                fclose($stream);
            }
        }, 200, $headers);
    }

    private function guessMimeType(string $filePath): string
    {
        $ext = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));

        return match ($ext) {
            'png' => 'image/png',
            'jpg', 'jpeg' => 'image/jpeg',
            'gif' => 'image/gif',
            'webp' => 'image/webp',
            'svg' => 'image/svg+xml',
            'pdf' => 'application/pdf',
            'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'xls' => 'application/vnd.ms-excel',
            'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'doc' => 'application/msword',
            'csv' => 'text/csv',
            'txt' => 'text/plain',
            default => 'application/octet-stream',
        };
    }
}
