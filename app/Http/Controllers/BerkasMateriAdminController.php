<?php

namespace App\Http\Controllers;

use App\Models\Materi;
use Illuminate\Support\Facades\Storage;

class BerkasMateriAdminController extends Controller
{
    public function __invoke(Materi $materi)
    {
        $disk = Storage::disk('local');

        abort_unless(
            strtolower((string) $materi->tipe_file) === 'pdf'
                && $materi->path_file
                && $disk->exists($materi->path_file),
            404
        );

        return response()->file($disk->path($materi->path_file), [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
            'X-Frame-Options' => 'SAMEORIGIN',
        ]);
    }
}
