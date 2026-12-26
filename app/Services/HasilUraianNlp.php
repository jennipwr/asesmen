<?php

namespace App\Services;

use RuntimeException;

class HasilUraianNlp
{
    public static function petakan(mixed $data, array $rubrik): array
    {
        $wajib = static function (bool $ok): void {
            if (!$ok) throw new RuntimeException('Respons penilaian uraian NLP tidak valid.');
        };
        $angka = static fn ($v) => (is_int($v) || is_float($v)) && is_finite((float) $v);
        $wajib(is_array($data) && ($data['status'] ?? null) === 'berhasil' && ($data['status_penilaian'] ?? null) === 'final');
        $rows = $data['criteria_scores'] ?? null;
        $wajib(is_array($rows) && array_is_list($rows) && array_is_list($rubrik) && count($rubrik) > 0 && count($rows) === count($rubrik));
        $sum = $max = 0;
        $seen = [];
        foreach ($rows as $row) {
            $wajib(is_array($row));
            $id = $row['criterion_id'] ?? null;
            $score = $row['score'] ?? null;
            $limit = $row['max_score'] ?? null;
            $wajib(is_string($id) && preg_match('/^R[0-9]+$/D', $id) === 1 && !isset($seen[$id]));
            $i = (int) substr($id, 1) - 1;
            $wajib(is_array($rubrik[$i] ?? null) && isset($rubrik[$i]['weight']) && $id === sprintf('R%02d', $i + 1));
            $wajib(! array_key_exists('criterion_id', $rubrik[$i]) || $rubrik[$i]['criterion_id'] === $id);
            $wajib($angka($score) && $angka($limit) && $limit > 0 && $limit == $rubrik[$i]['weight'] && $score >= 0 && $score <= $limit);
            $wajib(is_string($row['feedback'] ?? null));
            $seen[$id] = true;
            $sum += $score;
            $max += $limit;
        }
        $total = $data['total_score'] ?? null;
        $maximum = $data['max_score'] ?? null;
        $normalized = $data['normalized_score'] ?? null;
        $wajib($angka($total) && $angka($maximum) && $angka($normalized) && $max == 100 && $maximum == $max);
        $wajib(abs($total - $sum) < 0.0001 && $normalized >= 0 && $normalized <= 1 && abs($normalized - $sum / $max) <= 0.0001);
        $wajib(is_string($data['feedback'] ?? null));
        return ['skor_normalisasi' => $sum / $max, 'detail_rubrik_json' => $rows, 'umpan_balik' => $data['feedback']];
    }
}
