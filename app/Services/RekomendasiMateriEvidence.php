<?php

namespace App\Services;

use App\Models\ChunkMateri;
use Illuminate\Support\Facades\Storage;

class RekomendasiMateriEvidence
{
    public static function prioritas(bool $uraian, ?bool $benar, ?int $yakin, ?float $skor): int
    {
        if ($uraian) {
            return $skor !== null && $skor >= 0 && $skor < 1 ? 4 : 0;
        }

        if ($benar === null || ! in_array($yakin, [1, 2, 3], true)) {
            return 0;
        }

        return $benar ? 3 - $yakin : $yakin + 2;
    }

    public function susun($percobaan, bool $tinjauan): array
    {
        if ($percobaan->status_hasil !== 'final') {
            return [];
        }

        $percobaan->loadMissing(['hasilTopik.topik.materi', 'soalPercobaan.jawaban']);
        $hasil = $percobaan->hasilTopik->keyBy('id_topik');
        $kelompok = [];
        $fileValid = [];
        $chunks = ChunkMateri::whereIn('id_topik', $hasil->keys())
            ->where('status_chunk', 'aktif')
            ->get()->groupBy('id_topik');

        foreach ($percobaan->soalPercobaan as $soal) {
            $jawaban = $soal->jawaban;
            $h = $hasil->get($soal->id_topik);
            if (! $jawaban || ! $h || $h->persentase === null) {
                continue;
            }

            $uraian = $soal->tipe_soal_snapshot === 'uraian';
            $benar = $soal->jawaban_benar_snapshot !== null && $jawaban->jawaban_dipilih_snapshot !== null
                ? $soal->jawaban_benar_snapshot === $jawaban->jawaban_dipilih_snapshot : null;
            $prioritas = self::prioritas($uraian, $benar, $jawaban->tingkat_keyakinan, $jawaban->skor_normalisasi);
            if ($prioritas === 0) {
                continue;
            }

            $materi = $h->topik?->materi;
            $id = $soal->id_topik;
            $kelompok[$id] ??= ['hasil' => $h, 'materi' => $materi, 'bagian' => []];
            if (! $tinjauan || ! $materi || $materi->status_materi !== 'published') {
                continue;
            }

            $mid = $materi->getKey();
            if (! array_key_exists($mid, $fileValid)) {
                $disk = Storage::disk('local');
                $fileValid[$mid] = strtolower((string) $materi->tipe_file) === 'pdf'
                    && $materi->path_file && $materi->source_sha256
                    && $disk->exists($materi->path_file)
                    && hash_file('sha256', $disk->path($materi->path_file)) === strtolower($materi->source_sha256);
            }
            if (! $fileValid[$mid]) {
                continue;
            }

            $item = $soal->metadata_soal_snapshot['private_item'] ?? [];
            foreach (($item['assessed_target_ids'] ?? []) as $target) {
                foreach (($item['evidence'][$target] ?? []) as $ref) {
                    if (! is_array($ref)) {
                        continue;
                    }
                    $matches = $chunks->get($id, collect())->where('ref_chunk_nlp', $ref['chunk_id'] ?? null);
                    if ($matches->count() !== 1) {
                        continue;
                    }
                    $chunk = $matches->first();
                    $pages = self::halamanValid($ref, $chunk->isi_teks, $chunk->halaman_json ?? []);
                    if (! $pages || ! $chunk->judul_bagian) {
                        continue;
                    }
                    $judul = trim(last(explode(' > ', $chunk->judul_bagian)));
                    $key = $chunk->judul_bagian . ':' . implode(',', $pages);
                    $lama = $kelompok[$id]['bagian'][$key]['prioritas'] ?? 0;
                    $kelompok[$id]['bagian'][$key] = [
                        'judul' => $judul,
                        'halaman' => $pages,
                        'prioritas' => max($lama, $prioritas),
                        'kutipan' => array_values(array_unique(array_merge(
                            $kelompok[$id]['bagian'][$key]['kutipan'] ?? [],
                            [$ref['quote']]
                        ))),
                    ];
                }
            }
        }

        foreach ($kelompok as &$grup) {
            $grup['bagian'] = array_values($grup['bagian']);
            usort($grup['bagian'], fn ($a, $b) => $b['prioritas'] <=> $a['prioritas'] ?: $a['halaman'][0] <=> $b['halaman'][0]);
        }
        unset($grup);

        uasort($kelompok, fn ($a, $b) => $a['hasil']->persentase <=> $b['hasil']->persentase);
        return $kelompok;
    }

    public static function halamanValid(array $ref, string $teks, array $halaman): array
    {
        $awal = $ref['start'] ?? null;
        $akhir = $ref['end'] ?? null;
        $quote = $ref['quote'] ?? null;
        $pages = $ref['pages'] ?? null;
        if (! is_int($awal) || ! is_int($akhir) || $awal < 0 || $akhir <= $awal
            || ! is_string($quote) || trim($quote) === '' || ! is_array($pages) || ! $pages
            || mb_substr($teks, $awal, $akhir - $awal) !== $quote) {
            return [];
        }
        foreach ($pages as $page) {
            if (! is_int($page) || $page < 1 || ! in_array($page, $halaman, true)) {
                return [];
            }
        }
        $pages = array_values(array_unique($pages));
        sort($pages);
        return $pages;
    }
}
