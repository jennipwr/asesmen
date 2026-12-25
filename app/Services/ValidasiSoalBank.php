<?php

namespace App\Services;

use App\Models\Soal;

class ValidasiSoalBank
{
    // Kriteria yang sama untuk menghitung stok dan memilih soal latihan.
    public static function layak(Soal $soal, bool $pakaiBloom): bool
    {
        if ($soal->tipe_soal === 'uraian') {
            $itemNlp = $soal->metadata_nlp_json;
            // Endpoint grade-essay membutuhkan private_item yang cocok dengan soal.
            $metadataValid = is_array($itemNlp)
                && is_array($itemNlp['question'] ?? null)
                && ($itemNlp['question']['stem'] ?? null) === $soal->pertanyaan
                && ($itemNlp['question']['rubric'] ?? null) == $soal->rubrik_json
                && ! array_key_exists('options', $itemNlp['question'] ?? []);

            return $metadataValid
                && in_array($soal->level_kognitif, ['C5', 'C6'], true)
                && ! empty($soal->rubrik_json)
                && trim((string) $soal->jawaban_acuan) !== '';
        }

        $levelValid = $pakaiBloom
            ? in_array($soal->level_kognitif, ['C1', 'C2', 'C3', 'C4'], true)
            : ! in_array($soal->level_kognitif, ['C5', 'C6'], true);

        return $soal->tipe_soal === 'pilihan_ganda'
            && $levelValid
            && $soal->opsi->count() >= 2
            && $soal->opsi->count() <= 5
            && $soal->opsi->where('is_benar', true)->count() === 1
            && $soal->opsi->every(fn ($opsi) => trim((string) $opsi->isi_opsi) !== '');
    }
}
