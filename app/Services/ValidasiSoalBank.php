<?php

namespace App\Services;

use App\Models\Soal;

class ValidasiSoalBank
{
    // Kriteria yang sama untuk menghitung stok dan memilih soal latihan.
    public static function layak(Soal $soal, bool $pakaiBloom): bool
    {
        if ($soal->tipe_soal === 'uraian') {
            $metadata = $soal->metadata_nlp_json ?? [];
            $itemNlp = $metadata['private_item'] ?? $metadata;
            // Endpoint grade-essay membutuhkan private_item yang cocok dengan soal.
            return in_array($soal->level_kognitif, ['C5', 'C6'], true)
                && self::itemUraianValid(
                    $itemNlp,
                    $soal->pertanyaan,
                    $soal->rubrik_json,
                    $soal->jawaban_acuan,
                    $soal->alternatif_jawaban
                );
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

    // Kontrak minimum score_essay Marco; gunakan juga sebelum mengirim jawaban.
    public static function itemUraianValid(
        mixed $item,
        string $pertanyaan,
        ?array $rubrik,
        ?string $acuan,
        ?string $alternatif
    ): bool {
        if (! is_array($item) || ! is_array($item['question'] ?? null)) {
            return false;
        }

        $q = $item['question'];

        if (array_key_exists('options', $q)
            || ($q['stem'] ?? null) !== $pertanyaan
            || trim($pertanyaan) === ''
            || ($q['rubric'] ?? null) != $rubrik
            || trim((string) $acuan) === ''
            || trim((string) $alternatif) === ''
            || ($q['expected_answer'] ?? null) !== $acuan
            || ($q['alternative_answers'] ?? null) !== $alternatif) {
            return false;
        }

        foreach ([$item['bloom'] ?? null, $q['bloom'] ?? null] as $level) {
            if ($level !== null && ! in_array($level, ['C5', 'C6'], true)) {
                return false;
            }
        }

        if (! $rubrik || ! array_is_list($rubrik)) {
            return false;
        }

        $total = 0;
        $kriteria = [];

        foreach ($rubrik as $i => $baris) {
            if (! is_array($baris) || ! is_int($baris['weight'] ?? null) || $baris['weight'] <= 0
                || (isset($baris['criterion_id']) && $baris['criterion_id'] !== sprintf('R%02d', $i + 1))) {
                return false;
            }

            foreach (['criterion', 'full', 'partial', 'zero'] as $field) {
                if (! is_string($baris[$field] ?? null) || trim($baris[$field]) === '') {
                    return false;
                }
            }

            $kriteria[] = mb_strtolower(trim(preg_replace('/\s+/u', ' ', $baris['criterion'])));
            $total += $baris['weight'];
        }

        if ($total !== 100 || count(array_unique($kriteria)) !== count($kriteria)) {
            return false;
        }

        $ids = $item['assessed_target_ids'] ?? null;
        $bukti = $item['evidence'] ?? null;

        if (! is_array($ids) || ! array_is_list($ids) || ! $ids || ! is_array($bukti)) {
            return false;
        }

        foreach ($ids as $id) {
            if (! is_string($id) || trim($id) === '' || ! is_array($bukti[$id] ?? null)
                || ! array_is_list($bukti[$id]) || ! $bukti[$id]) {
                return false;
            }

            foreach ($bukti[$id] as $ref) {
                if (! is_array($ref)
                    || ! is_string($ref['chunk_id'] ?? null) || trim($ref['chunk_id']) === ''
                    || ! is_string($ref['quote'] ?? null) || trim($ref['quote']) === '') {
                    return false;
                }
            }
        }

        return true;
    }
}
