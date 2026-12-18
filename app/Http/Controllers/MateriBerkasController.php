<?php

namespace App\Http\Controllers;

use App\Models\Materi;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class MateriBerkasController extends Controller
{
    public function __invoke(Materi $materi): BinaryFileResponse
    {
        abort_unless(auth()->user()?->isAdmin(), 403);
        $tipe = strtolower($materi->tipe_file ?? '');
        abort_unless(in_array($tipe, ['pdf', 'pptx'], true), 404);

        $disk = Storage::disk('local');
        $folder = realpath($disk->path('materi'));
        $path = realpath($disk->path($materi->path_file ?? ''));
        abort_unless($folder && $path && is_file($path) && str_starts_with($path, $folder.DIRECTORY_SEPARATOR), 404);

        $nama = basename(str_replace('\\', '/', $materi->nama_file_asli ?: 'materi.'.$tipe));
        $response = response()->file($path, [
            'Content-Type' => $tipe === 'pdf' ? 'application/pdf' : 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
        $response->setPrivate();
        $response->headers->addCacheControlDirective('no-store');
        $response->setContentDisposition($tipe === 'pdf' ? 'inline' : 'attachment', $nama, 'materi.'.$tipe);

        return $response;
    }
}
