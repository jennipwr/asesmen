<?php

namespace App\Http\Controllers;

use App\Models\Soal;
use App\Services\RekomendasiMateriEvidence;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Process\Process;

class ReferensiSoalController extends Controller
{
    public function __invoke(Soal $soal)
    {
        $soal->loadMissing(['topik.materi', 'chunk']);
        $materi = $soal->topik->materi;
        $chunk = $soal->chunk;
        abort_unless($chunk && $chunk->id_topik === $soal->id_topik, 404);
        abort_unless(strtolower($materi->tipe_file) === 'pdf', 404);

        $source = Storage::disk('local')->path($materi->path_file);
        abort_unless(is_file($source), 404);
        abort_unless($materi->source_sha256 && hash_file('sha256', $source) === strtolower($materi->source_sha256), 409, 'Dokumen sumber tidak cocok.');

        $item = $soal->metadata_nlp_json ?? [];
        $references = [];
        foreach ($item['assessed_target_ids'] ?? [] as $target) {
            foreach ($item['evidence'][$target] ?? [] as $ref) {
                if (! is_array($ref) || ($ref['chunk_id'] ?? null) !== $chunk->ref_chunk_nlp
                    || ! filled($soal->kutipan_sumber) || ($ref['quote'] ?? null) !== $soal->kutipan_sumber) {
                    continue;
                }

                $pages = RekomendasiMateriEvidence::halamanValid($ref, $chunk->isi_teks, $chunk->halaman_json ?? []);
                if ($pages) {
                    $references[] = ['quote' => $ref['quote'], 'pages' => $pages];
                }
            }
        }

        abort_unless($references, 422, 'Evidence soal belum dapat diverifikasi.');
        $folder = storage_path('app/private/highlight-materi');
        if (! is_dir($folder) && ! mkdir($folder, 0700, true) && ! is_dir($folder)) {
            abort(500, 'Folder highlight tidak tersedia.');
        }

        $temporary = $folder . DIRECTORY_SEPARATOR . bin2hex(random_bytes(16)) . '.pdf';
        $python = base_path('../nlp/.venv/' . (PHP_OS_FAMILY === 'Windows' ? 'Scripts/python.exe' : 'bin/python'));
        try {
            $process = new Process([$python, base_path('scripts/highlight_pdf.py'), $source, $temporary]);
            $process->setInput(json_encode($references, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE));
            $process->setTimeout(30);
            $process->mustRun();
            abort_unless(is_file($temporary), 422, 'Kutipan tidak ditemukan pada PDF.');

            return response()->file($temporary, ['Content-Type' => 'application/pdf', 'Cache-Control' => 'private, no-store'])->deleteFileAfterSend(true);
        } catch (\Throwable $exception) {
            if (is_file($temporary)) {
                unlink($temporary);
            }
            throw $exception;
        }
    }
}
