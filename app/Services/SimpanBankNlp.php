<?php

namespace App\Services;

use App\Models\Materi;
use App\Models\Soal;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class SimpanBankNlp
{
    private function wajib(bool $ok, string $pesan): void
    {
        if (! $ok) {
            throw new RuntimeException($pesan);
        }
    }

    private function teks($v): bool
    {
        return is_string($v) && trim($v) !== '';
    }

    private function normalisasiTeks(string $teks): string
    {
        return trim(preg_replace('/\s+/u', ' ', $teks) ?? $teks);
    }

    public function buktiSesuai(array $bukti, string $teks, int $awal, int $akhir): bool
    {
        $kutipan = $bukti['quote'] ?? null;

        if (! $this->teks($kutipan)
            || ! str_contains($this->normalisasiTeks($teks), $this->normalisasiTeks($kutipan))) {
            return false;
        }

        if (array_key_exists('start', $bukti) || array_key_exists('end', $bukti)) {
            $mulai = $bukti['start'] ?? null;
            $selesai = $bukti['end'] ?? null;

            if (! is_int($mulai) || ! is_int($selesai) || $mulai < 0
                || $selesai <= $mulai || $selesai > mb_strlen($teks)
                || mb_substr($teks, $mulai, $selesai - $mulai) !== $kutipan) {
                return false;
            }
        }

        if (array_key_exists('pages', $bukti)) {
            $halaman = $bukti['pages'];

            if (! is_array($halaman) || ! array_is_list($halaman) || $halaman === []) {
                return false;
            }

            foreach ($halaman as $nomor) {
                if (! is_int($nomor) || $nomor < $awal || $nomor > $akhir) {
                    return false;
                }
            }
        }

        return true;
    }

    public function petakan(array $item): array
    {
        $level = $item['bloom'] ?? '';
        $q = $item['question'] ?? [];

        $levelValid = in_array($level, ['C1', 'C2', 'C3', 'C4', 'C5', 'C6'], true)
            && is_array($q);
        $this->wajib($levelValid, 'Level atau question tidak valid.');

        foreach (['question_id', 'plan_id', 'ref_topik'] as $k) {
            $idValid = $this->teks($item[$k] ?? null) && strlen($item[$k]) <= 100;
            $this->wajib($idValid, "Identitas NLP tidak valid: {$k}");
        }

        foreach (['stem', 'explanation'] as $k) {
            $this->wajib($this->teks($q[$k] ?? null), "Question tidak lengkap: {$k}");
        }

        $pg = in_array($level, ['C1', 'C2', 'C3', 'C4'], true);
        $review = $item['review'] ?? [];

        $this->wajib(is_array($review), 'Review NLP tidak valid.');

        foreach (['layak', 'quality', 'consistent', 'supported'] as $k) {
            $this->wajib(($review[$k] ?? null) === true, "Review NLP tidak lulus: {$k}");
        }

        $jawabanReview = $pg ? ($q['key'] ?? null) : 'ESSAY';
        $reviewKonsisten = ($review['bloom'] ?? null) === $level
            && ($review['jawaban'] ?? null) === $jawabanReview;
        $this->wajib($reviewKonsisten, 'Review tidak konsisten.');

        $ids = $item['assessed_target_ids'] ?? [];
        $targets = $item['target_ids'] ?? [];
        $ev = $item['evidence'] ?? [];

        $targetValid = is_array($ids)
            && array_is_list($ids)
            && count($ids) > 0
            && is_array($targets)
            && array_is_list($targets)
            && count($targets) > 0
            && is_array($ev);
        $this->wajib($targetValid, 'Target atau evidence kosong.');

        foreach (array_merge($ids, $targets) as $tid) {
            $this->wajib($this->teks($tid), 'ID target tidak valid.');
        }

        $this->wajib(
            count(array_unique($ids)) === count($ids)
            && count(array_unique($targets)) === count($targets),
            'ID target berulang.'
        );

        foreach ($ids as $tid) {
            $evidenceValid = $this->teks($tid)
                && in_array($tid, $targets, true)
                && ! empty($ev[$tid])
                && is_array($ev[$tid])
                && array_is_list($ev[$tid]);
            $this->wajib($evidenceValid, 'Evidence target tidak lengkap.');

            foreach ($ev[$tid] as $ref) {
                $refValid = is_array($ref)
                    && $this->teks($ref['chunk_id'] ?? null)
                    && $this->teks($ref['quote'] ?? null);
                $this->wajib($refValid, 'Referensi evidence tidak lengkap.');
            }
        }

        $opsi = [];

        if ($pg) {
            $options = $q['options'] ?? [];
            $key = $q['key'] ?? '';

            $opsiValid = is_array($options)
                && array_is_list($options)
                && count($options) === 4
                && in_array($key, ['A', 'B', 'C', 'D'], true);
            $this->wajib($opsiValid, 'Opsi atau kunci tidak valid.');

            foreach ($options as $i => $v) {
                $this->wajib($this->teks($v), 'Opsi kosong.');

                $label = 'ABCD'[$i];
                $opsi[] = [
                    'label_opsi' => $label,
                    'isi_opsi' => $v,
                    'is_benar' => $label === $key,
                ];
            }

            $opsiUnik = count(array_unique(array_map(fn ($opsi) => mb_strtolower($this->normalisasiTeks($opsi)), $options))) === 4;
            $this->wajib($opsiUnik, 'Opsi duplikat.');
        } else {
            $pedomanValid = ! isset($q['options'])
                && $this->teks($q['expected_answer'] ?? null)
                && $this->teks($q['alternative_answers'] ?? null);
            $this->wajib($pedomanValid, 'Pedoman uraian tidak lengkap.');

            $rub = $q['rubric'] ?? [];
            $rubValid = is_array($rub) && array_is_list($rub) && count($rub) >= 2;
            $this->wajib($rubValid, 'Rubrik tidak lengkap.');

            $sum = 0;
            $criteria = [];

            foreach ($rub as $i => $r) {
                $this->wajib(is_array($r), 'Kriteria rubrik tidak valid.');

                if (array_key_exists('criterion_id', $r)) {
                    $this->wajib($r['criterion_id'] === sprintf('R%02d', $i + 1), 'ID kriteria rubrik tidak sesuai.');
                }

                foreach (['criterion', 'full', 'partial', 'zero'] as $k) {
                    $this->wajib($this->teks($r[$k] ?? null), 'Deskriptor rubrik kosong.');
                }

                $bobotValid = is_int($r['weight'] ?? null) && $r['weight'] > 0;
                $this->wajib($bobotValid, 'Bobot rubrik tidak valid.');

                $sum += $r['weight'];
                $criteria[] = mb_strtolower($this->normalisasiTeks($r['criterion']));
            }

            $rubrikValid = $sum === 100 && count(array_unique($criteria)) === count($criteria);
            $this->wajib($rubrikValid, 'Rubrik harus unik dan total 100.');
        }

        return [
            'soal' => [
                'ref_soal_nlp' => $item['question_id'],
                'pertanyaan' => $q['stem'],
                'penjelasan_jawaban' => $q['explanation'],
                'level_kognitif' => $level,
                'tipe_soal' => $pg ? 'pilihan_ganda' : 'uraian',
                'sumber_soal' => 'nlp',
                'status_validasi' => 'valid',
                'is_aktif' => true,
                'versi' => 1,
                'rubrik_json' => $pg ? null : $q['rubric'],
                'jawaban_acuan' => $pg ? null : $q['expected_answer'],
                'alternatif_jawaban' => $pg ? null : $q['alternative_answers'],
                'metadata_nlp_json' => $item,
            ],
            'opsi' => $opsi,
        ];
    }

    // Caller must bind the completed generation job to its original extraction and quota.
    public function simpan(int $id, array $job, string $extractionJob, array $quota): array
    {
        $result = $job['result'] ?? [];

        $jobValid = ($job['status'] ?? null) === 'completed'
            && is_array($result)
            && ($result['status'] ?? null) === 'preview_only'
            && is_array($result['private_items'] ?? null)
            && array_is_list($result['private_items'])
            && Str::isUuid($job['id'] ?? '');
        $this->wajib($jobValid, 'Job generasi belum valid.');

        return DB::transaction(function () use ($id, $job, $extractionJob, $quota, $result) {
            $m = Materi::query()->lockForUpdate()->findOrFail($id);

            $materiValid = $m->nlp_job_id === $extractionJob
                && $m->status_pemrosesan === 'berhasil'
                && in_array($m->status_materi, ['draft', 'published'], true);
            $this->wajib($materiValid, 'Materi sumber tidak sesuai.');

            $topics = $m->topik()->with('chunks')->get()->keyBy('ref_topik_nlp');
            $daftarChunk = $topics->flatMap(fn ($t) => $t->chunks)
                ->filter(fn ($c) => $c->status_chunk === 'aktif' && $this->teks($c->ref_chunk_nlp));
            $chunks = $daftarChunk->keyBy('ref_chunk_nlp');
            $this->wajib($chunks->count() === $daftarChunk->count(), 'Referensi chunk berulang.');

            $count = [];
            $seen = [];
            $saved = 0;
            $skipped = 0;

            foreach ($result['private_items'] as $item) {
                $this->wajib(is_array($item), 'Item soal NLP tidak valid.');
                $row = $this->petakan($item);
                $ref = $item['question_id'];
                $cell = $item['ref_topik'] . '|' . $item['bloom'];

                $count[$cell] = ($count[$cell] ?? 0) + 1;
                $kuotaValid = ! isset($seen[$ref]) && $count[$cell] <= ($quota[$cell] ?? 0);
                $this->wajib($kuotaValid, 'ID berulang atau kuota output berlebih.');

                $seen[$ref] = true;
                $t = $topics->get($item['ref_topik']);
                $this->wajib($t !== null, 'Topik soal tidak ditemukan.');

                $primary = null;
                $quote = null;

                foreach ($item['assessed_target_ids'] as $tid) {
                    foreach ($item['evidence'][$tid] as $e) {
                        $c = $chunks->get($e['chunk_id']);
                        $this->wajib($c !== null, 'Chunk evidence aktif tidak ditemukan.');
                        $this->wajib(
                            $this->buktiSesuai($e, $c->isi_teks, $c->halaman_mulai, $c->halaman_selesai),
                            'Kutipan atau halaman evidence tidak sesuai chunk: ' . $e['chunk_id']
                        );

                        if ($primary === null && $c->id_topik === $t->id_topik) {
                            $primary = $c;
                            $quote = $e['quote'];
                        }
                    }
                }

                $this->wajib($primary !== null, 'Evidence utama tidak sesuai topik.');

                $old = Soal::where('ref_soal_nlp', $ref)->first();
                if ($old) {
                    $identitasSama = $old->id_topik === $t->id_topik
                        && $old->nlp_generation_job_id === $job['id'];
                    $this->wajib($identitasSama, 'Konflik identitas soal NLP.');

                    $skipped++;
                    continue;
                }

                if (Soal::fingerprintAda($row['soal']['pertanyaan'])) {
                    $skipped++;
                    continue;
                }

                $s = $t->soal()->create($row['soal'] + [
                    'id_chunk' => $primary->id_chunk,
                    'kutipan_sumber' => $quote,
                    'subtopik' => mb_substr($primary->judul_bagian ?? '', 0, 150),
                    'konsep_target' => mb_substr(implode(', ', $item['assessed_target_ids']), 0, 200),
                    'fingerprint_soal' => Soal::fingerprint($row['soal']['pertanyaan']),
                    'nlp_generation_job_id' => $job['id'],
                ]);

                $s->opsi()->createMany($row['opsi']);
                $saved++;
            }

            return [
                'tersimpan' => $saved,
                'dilewati' => $skipped,
                'shortfall_nlp' => $result['shortfall'] ?? null,
            ];
        });
    }
}