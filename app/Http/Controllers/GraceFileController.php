<?php

namespace App\Http\Controllers;

use App\Support\GraceStorage;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class GraceFileController extends Controller
{
    /**
     * Serve uploaded photos and documents from GRACE_STORAGE_PATH (or public fallback).
     */
    public function serve(Request $request, string $path): BinaryFileResponse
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

        return response()->file($fullPath);
    }
}
