<?php

namespace App\Services;

use App\Models\Materi;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Process\Process;

class HighlightMateriService
{
    public function buat(Materi $materi, $percobaan, $idSoal = null): ?string
    {
        if (! $percobaan || $percobaan->status_hasil !== 'final') {
            return null;
        }

        $references = [];
        if ($idSoal !== null) {
            if (! is_scalar($idSoal) || ! ctype_digit((string) $idSoal)) {
                return null;
            }
            $soal = $percobaan->soalPercobaan()->whereKey($idSoal)->first();
            if (! $soal || ! $materi->source_sha256) {
                return null;
            }
            $source = Storage::disk('local')->path($materi->path_file);
            if (! is_file($source) || hash_file('sha256', $source) !== strtolower($materi->source_sha256)) {
                return null;
            }
            $chunks = \App\Models\ChunkMateri::where('id_topik', $soal->id_topik)
                ->whereHas('topik', fn ($query) => $query->where('id_materi', $materi->getKey()))
                ->where('status_chunk', 'aktif')->get();
            $metadata = $soal->metadata_soal_snapshot ?? [];
            $item = $metadata['private_item'] ?? [];
            $quote = $metadata['kutipan_sumber'] ?? '';
            foreach ($item['assessed_target_ids'] ?? [] as $target) {
                foreach ($item['evidence'][$target] ?? [] as $ref) {
                    if (! is_array($ref) || ! is_string($quote) || trim($quote) === '' || trim($ref['quote'] ?? '') !== trim($quote)) {
                        continue;
                    }
                    $matches = $chunks->where('ref_chunk_nlp', $ref['chunk_id'] ?? null);
                    if ($matches->count() !== 1) {
                        continue;
                    }
                    $chunk = $matches->first();
                    $pages = RekomendasiMateriEvidence::halamanValid($ref, $chunk->isi_teks, $chunk->halaman_json ?? []);
                    if ($pages) {
                        $references[] = ['quote' => $quote, 'pages' => $pages];
                    }
                }
            }
        } else {
        foreach (app(RekomendasiMateriEvidence::class)->susun($percobaan, true) as $grup) {
            if ($grup['materi']?->getKey() !== $materi->getKey()) {
                continue;
            }
            foreach ($grup['bagian'] as $bagian) {
                foreach ($bagian['kutipan'] ?? [] as $quote) {
                    $references[] = ['quote' => $quote, 'pages' => $bagian['halaman']];
                }
            }
        }

        }

        if (! $references) {
            return null;
        }

        $temporary = null;
        try {
            $source = Storage::disk('local')->path($materi->path_file);
            $folder = storage_path('app/private/highlight-materi');
            if (! is_dir($folder) && ! mkdir($folder, 0700, true) && ! is_dir($folder)) {
                return null;
            }
            $payload = json_encode($references, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
            $key = hash('sha256', $percobaan->getKey() . ':' . hash_file('sha256', $source) . ':' . $payload);
            $destination = $folder . DIRECTORY_SEPARATOR . $key . '.pdf';
            if (is_file($destination)) {
                return $destination;
            }

            $temporary = $folder . DIRECTORY_SEPARATOR . bin2hex(random_bytes(16)) . '.pdf';
            $python = base_path('../nlp/.venv/' . (PHP_OS_FAMILY === 'Windows' ? 'Scripts/python.exe' : 'bin/python'));
            $process = new Process([$python, base_path('scripts/highlight_pdf.py'), $source, $temporary]);
            $process->setInput($payload);
            $process->setTimeout(30);
            $process->mustRun();
            if (! is_file($temporary)) {
                return null;
            }
            if (! rename($temporary, $destination)) {
                return null;
            }
            return $destination;
        } catch (\Throwable $exception) {
            report($exception);
            return null;
        } finally {
            if ($temporary && is_file($temporary)) {
                unlink($temporary);
            }
        }
    }
}
