<?php

namespace App\Services;

use App\Models\LaporanSoal;
use App\Models\PemeriksaanLaporanSoal;
use App\Models\Soal;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RevisiSoalNlp
{
    // Dipakai bersama oleh pratinjau dan penyimpanan agar hasilnya konsisten.
    public function pratinjau(
        LaporanSoal $laporan,
        PemeriksaanLaporanSoal $pemeriksaan,
        Soal $soal,
        bool $kunciLaporan = false
    ): array {
        $usulan = $pemeriksaan->usulan_revisi ?? [];
        $snapshot = $laporan->soalPercobaan;

        $this->wajib(
            $laporan->status_laporan === 'menunggu_admin'
                && $pemeriksaan->status_pemeriksaan === 'berhasil'
                && $pemeriksaan->rekomendasi_ai === 'revise'
                && $pemeriksaan->keputusan_akhir === null,
            'Laporan tidak menunggu persetujuan revisi NLP.'
        );

        $this->wajib(
            ($usulan['versi_skema'] ?? null) === 1
                && is_array($usulan['perubahan'] ?? null)
                && count($usulan['perubahan']) > 0,
            'Usulan lama belum berisi perubahan terstruktur.'
        );

        $this->wajib(
            ($usulan['id_soal'] ?? null) === $soal->getKey()
                && $snapshot->id_soal === $soal->getKey()
                && ($usulan['versi_soal'] ?? null) === $soal->versi
                && $snapshot->versi_soal_snapshot === $soal->versi
                && ($usulan['tipe_soal'] ?? null) === $soal->tipe_soal
                && $snapshot->tipe_soal_snapshot === $soal->tipe_soal
                && $soal->is_aktif
                && $soal->status_validasi === 'valid',
            'ID, tipe, status atau versi soal telah berubah. Usulan tidak dapat diterapkan.'
        );

        // Jangan melepaskan karantina ketika ada laporan lain yang belum diselesaikan.
        $queryLaporan = $soal->laporanAktif()
            ->where('id_laporan', '!=', $laporan->getKey());

        if ($kunciLaporan) {
            $queryLaporan->lockForUpdate();
        }

        $laporanLain = $queryLaporan->pluck('id_laporan');

        $this->wajib(
            $laporanLain->isEmpty(),
            'Selesaikan laporan lain pada versi soal ini terlebih dahulu: #' . $laporanLain->implode(', #') . '.'
        );

        $pg = $soal->tipe_soal === 'pilihan_ganda';
        $this->wajib($pg || $soal->tipe_soal === 'uraian', 'Tipe soal tidak didukung.');

        $perubahan = $usulan['perubahan'];
        $fieldTeks = ['pertanyaan', 'penjelasan_jawaban'];

        if (! $pg) {
            $fieldTeks = array_merge($fieldTeks, ['jawaban_acuan', 'alternatif_jawaban']);
        }

        $fieldDiizinkan = array_merge(
            $fieldTeks,
            $pg ? ['id_opsi_benar', 'opsi'] : ['rubrik_json']
        );

        $this->wajib(
            array_diff(array_keys($perubahan), $fieldDiizinkan) === [],
            'Usulan berisi atribut di luar kontrak revisi.'
        );

        $dataSoal = [];

        foreach ($fieldTeks as $field) {
            if (array_key_exists($field, $perubahan)) {
                $dataSoal[$field] = $this->teks($perubahan[$field], $field);
            }
        }

        if (isset($dataSoal['pertanyaan']) && $dataSoal['pertanyaan'] !== $soal->pertanyaan) {
            $this->wajib(
                ! Soal::fingerprintAda($dataSoal['pertanyaan'], $soal->getKey()),
                'Pertanyaan revisi sudah ada di bank soal.'
            );

            $dataSoal['fingerprint_soal'] = Soal::fingerprint($dataSoal['pertanyaan']);
        }

        $opsiAwal = $soal->opsi->sortBy('label_opsi')->values()
            ->map(fn ($opsi) => $opsi->only(['id_opsi', 'label_opsi', 'isi_opsi', 'is_benar']))
            ->all();

        $opsiBaru = $pg ? $this->revisiOpsi($opsiAwal, $perubahan) : [];

        if (! $pg) {
            $rubrik = $perubahan['rubrik_json'] ?? $soal->rubrik_json;

            if (array_key_exists('rubrik_json', $perubahan)) {
                $rubrik = $perubahan['rubrik_json'];
            }

            $this->validasiRubrik($rubrik, $soal->rubrik_json ?? []);

            if (array_key_exists('rubrik_json', $perubahan)) {
                $dataSoal['rubrik_json'] = $rubrik;
            }
        }

        $beda = [];

        foreach ($fieldTeks as $field) {
            if (array_key_exists($field, $dataSoal) && $dataSoal[$field] !== $soal->{$field}) {
                $beda[$field] = ['sebelum' => $soal->{$field}, 'sesudah' => $dataSoal[$field]];
            }
        }

        if ($pg && $opsiAwal !== $opsiBaru) {
            $beda['opsi'] = ['sebelum' => $opsiAwal, 'sesudah' => $opsiBaru];
        }

        if (! $pg && isset($dataSoal['rubrik_json']) && $dataSoal['rubrik_json'] != $soal->rubrik_json) {
            $beda['rubrik_json'] = ['sebelum' => $soal->rubrik_json, 'sesudah' => $dataSoal['rubrik_json']];
        }

        $this->wajib($beda !== [], 'Usulan tidak mengubah isi soal.');

        $meta = $soal->metadata_nlp_json;
        $item = is_array($meta) ? ($meta['private_item'] ?? $meta) : null;

        $this->wajib(
            is_array($item)
                && is_array($item['question'] ?? null)
                && ($item['bloom'] ?? null) === $soal->level_kognitif,
            'Metadata NLP soal tidak lengkap atau Bloom tidak cocok.'
        );

        $this->validasiReferensi($item, $usulan['referensi_chunk'] ?? null);

        $dataSoal['metadata_nlp_json'] = $this->metadataBaru(
            $soal, $dataSoal, $opsiBaru, $pemeriksaan
        );

        // Gunakan validasi bank yang sama dengan seleksi paket mahasiswa.
        $calon = clone $soal;
        $calon->fill($dataSoal);
        $calon->setRelation('opsi', collect($opsiBaru)->map(
            fn ($opsi) => new \App\Models\OpsiSoal($opsi)
        ));

        $this->wajib(ValidasiSoalBank::layak($calon, true), 'Soal hasil revisi tidak memenuhi validasi bank.');

        return [
            'beda' => $beda,
            'data_soal' => $dataSoal,
            'opsi' => $opsiBaru,
        ];
    }

    public function terapkan(int $idLaporan, int $idPemeriksaan): void
    {
        DB::transaction(function () use ($idLaporan, $idPemeriksaan) {
            $laporan = LaporanSoal::whereKey($idLaporan)->lockForUpdate()->firstOrFail();
            $pemeriksaan = $laporan->pemeriksaan()
                ->orderByDesc('pemeriksaan_ke')
                ->lockForUpdate()
                ->firstOrFail();

            $this->wajib(
                $pemeriksaan->getKey() === $idPemeriksaan,
                'Hasil pemeriksaan telah berubah. Buka ulang laporan.'
            );

            // Klik ulang tidak boleh menaikkan versi untuk kedua kalinya.
            if ($laporan->status_laporan === 'selesai'
                && $pemeriksaan->keputusan_akhir === 'revise'
                && $pemeriksaan->diterapkan_pada !== null) {
                return;
            }

            $soal = Soal::whereKey($laporan->soalPercobaan->id_soal)
                ->lockForUpdate()
                ->firstOrFail();

            $soal->setRelation('opsi', $soal->opsi()->orderBy('label_opsi')->lockForUpdate()->get());
            $rencana = $this->pratinjau($laporan, $pemeriksaan, $soal, true);
            $sebelum = $soal->toArray();
            $versi = $soal->versi;

            $soal->update($rencana['data_soal'] + ['versi' => $versi + 1]);

            foreach ($rencana['opsi'] as $opsi) {
                $soal->opsi()->whereKey($opsi['id_opsi'])->update([
                    'isi_opsi' => $opsi['isi_opsi'],
                    'is_benar' => $opsi['is_benar'],
                ]);
            }

            $alasan = $pemeriksaan->usulan_revisi['catatan'] ?? '';
            $alasan = is_string($alasan) && trim($alasan) !== ''
                ? mb_substr($alasan, 0, 2000)
                : 'Admin menyetujui usulan perbaikan NLP.';

            // Audit lengkap, termasuk metadata generasi asli dan kunci sebelum revisi.
            $soal->riwayatPerubahan()->create([
                'id_pemeriksaan' => $pemeriksaan->getKey(),
                'versi_sebelum' => $versi,
                'versi_sesudah' => $soal->versi,
                'data_sebelum' => $sebelum,
                'data_sesudah' => $soal->fresh('opsi')->toArray(),
                'alasan' => $alasan,
            ]);

            $pemeriksaan->update([
                'keputusan_akhir' => 'revise',
                'sumber_keputusan' => 'admin',
                'alasan_keputusan' => $alasan,
                'diputuskan_pada' => now(),
                'diterapkan_pada' => now(),
            ]);

            $laporan->update([
                'status_laporan' => 'selesai',
                'waktu_selesai' => now(),
            ]);

            $laporan->pelapor->user->notifikasi()->create([
                'id_laporan' => $laporan->getKey(),
                'pesan' => "Perbaikan soal untuk laporan #{$idLaporan} telah selesai.",
            ]);

            // Tidak mengubah snapshot, jawaban, nilai atau meminta generasi baru.
        }, 3);
    }

    private function revisiOpsi(array $awal, array $perubahan): array
    {
        $this->wajib(count($awal) === 4, 'Revisi terstruktur PG membutuhkan empat opsi.');
        $this->wajib(array_column($awal, 'label_opsi') === ['A', 'B', 'C', 'D'], 'Label opsi bank tidak sesuai.');

        $opsi = array_column($awal, null, 'id_opsi');
        $kunciAwal = array_column(array_filter($awal, fn ($item) => $item['is_benar']), 'id_opsi');

        if (array_key_exists('id_opsi_benar', $perubahan)) {
            $kunci = $perubahan['id_opsi_benar'];
        } else {
            $this->wajib(count($kunciAwal) === 1, 'Kunci lama tidak tunggal.');
            $kunci = $kunciAwal[0];
        }

        $this->wajib(is_int($kunci) && isset($opsi[$kunci]), 'ID kunci bukan opsi soal ini.');

        if (array_key_exists('opsi', $perubahan)) {
            $usulanOpsi = $perubahan['opsi'];
            $this->wajib(is_array($usulanOpsi) && array_is_list($usulanOpsi) && count($usulanOpsi) > 0, 'Format revisi opsi tidak valid.');
            $sudah = [];

            foreach ($usulanOpsi as $item) {
                $this->wajib(
                    is_array($item)
                        && count($item) === 2
                        && is_int($item['id_opsi'] ?? null)
                        && array_key_exists('isi_opsi', $item),
                    'Revisi opsi hanya menerima ID dan isi opsi.'
                );

                $id = $item['id_opsi'];
                $this->wajib(isset($opsi[$id]) && ! isset($sudah[$id]), 'ID opsi tidak dimiliki soal atau berulang.');
                $opsi[$id]['isi_opsi'] = $this->teks($item['isi_opsi'], 'isi opsi');
                $sudah[$id] = true;
            }
        }

        foreach ($opsi as $id => &$item) {
            $this->teks($item['isi_opsi'], 'isi opsi');
            $item['is_benar'] = $id === $kunci;
        }
        unset($item);

        $teksOpsi = array_map(fn ($item) => $this->normalisasi($item['isi_opsi']), $opsi);
        $this->wajib(count(array_unique($teksOpsi)) === count($opsi), 'Opsi hasil revisi tidak boleh duplikat.');

        return array_values($opsi);
    }

    private function validasiRubrik(mixed $rubrik, array $awal): void
    {
        $this->wajib(is_array($rubrik) && array_is_list($rubrik) && count($rubrik) >= 2, 'Rubrik harus memiliki minimal dua kriteria.');

        $memakaiId = collect($awal)->contains(fn ($r) => is_array($r) && array_key_exists('criterion_id', $r));
        $nama = [];
        $total = 0;

        if ($memakaiId) {
            $this->wajib(count($rubrik) === count($awal), 'Jumlah kriteria ber-ID tidak boleh berubah.');
        }

        foreach ($rubrik as $i => $baris) {
            $field = ['criterion', 'weight', 'full', 'partial', 'zero'];

            if ($memakaiId) {
                $field[] = 'criterion_id';
            }

            $this->wajib(
                is_array($baris) && array_diff(array_keys($baris), $field) === []
                    && count($baris) === count($field),
                'Format kriteria rubrik tidak sesuai.'
            );

            foreach (['criterion', 'full', 'partial', 'zero'] as $kolom) {
                $this->teks($baris[$kolom] ?? null, $kolom);
            }

            $this->wajib(is_int($baris['weight'] ?? null) && $baris['weight'] > 0 && $baris['weight'] <= 100, 'Bobot rubrik harus bilangan bulat positif.');
            $total += $baris['weight'];
            $nama[] = $this->normalisasi($baris['criterion']);

            if ($memakaiId) {
                $id = sprintf('R%02d', $i + 1);
                $this->wajib(
                    ($baris['criterion_id'] ?? null) === $id
                        && ($awal[$i]['criterion_id'] ?? null) === $id
                        && $baris['criterion'] === $awal[$i]['criterion'],
                    'ID, nama atau urutan kriteria berubah.'
                );
            }
        }

        $this->wajib($total === 100 && count(array_unique($nama)) === count($nama), 'Rubrik harus unik dan total bobotnya 100.');
    }

    private function validasiReferensi(array $item, mixed $referensi): void
    {
        $evidence = $item['evidence'] ?? [];
        $target = $item['assessed_target_ids'] ?? [];
        $this->wajib(is_array($target) && count($target) > 0 && is_array($evidence), 'Target bukti soal tidak tersedia.');
        $refs = [];

        foreach ($target as $id) {
            $this->wajib(is_string($id) && is_array($evidence[$id] ?? null) && count($evidence[$id]) > 0, 'Bukti target tidak lengkap.');

            foreach ($evidence[$id] as $bukti) {
                $this->wajib(is_array($bukti) && is_string($bukti['chunk_id'] ?? null) && trim($bukti['chunk_id']) !== '', 'Referensi bukti tidak valid.');
                $refs[] = $bukti['chunk_id'];
            }
        }

        $this->wajib(is_array($referensi) && array_is_list($referensi) && $referensi !== [], 'Referensi revisi tidak tersedia.');

        foreach ($referensi as $ref) {
            $this->wajib(is_string($ref) && in_array($ref, $refs, true), 'Referensi revisi bukan bukti soal ini.');
        }

        $this->wajib(
            count(array_unique($referensi)) === count($referensi)
                && array_diff($refs, $referensi) === [],
            'Referensi revisi tidak mencakup bukti target soal.'
        );
    }

    private function metadataBaru(Soal $soal, array $data, array $opsi, PemeriksaanLaporanSoal $pemeriksaan): array
    {
        $meta = $soal->metadata_nlp_json;
        $dibungkus = isset($meta['private_item']);
        $item = $dibungkus ? $meta['private_item'] : $meta;
        $question = $item['question'];

        $question['stem'] = $data['pertanyaan'] ?? $soal->pertanyaan;
        $question['explanation'] = $data['penjelasan_jawaban'] ?? $soal->penjelasan_jawaban;

        if ($soal->tipe_soal === 'pilihan_ganda') {
            $question['options'] = array_column($opsi, 'isi_opsi');

            foreach ($opsi as $o) {
                if ($o['is_benar']) {
                    $question['key'] = $o['label_opsi'];
                }
            }

            // Metadata tampilan tidak boleh menyimpan kunci dari versi lama.
            foreach (['display_options' => $question['options'], 'display_key' => $question['key']] as $field => $nilai) {
                if (array_key_exists($field, $item)) {
                    $item[$field] = $nilai;
                }
                if (array_key_exists($field, $question)) {
                    $question[$field] = $nilai;
                }
                if ($dibungkus && array_key_exists($field, $meta)) {
                    $meta[$field] = $nilai;
                }
            }
        } else {
            $question['expected_answer'] = $data['jawaban_acuan'] ?? $soal->jawaban_acuan;
            $question['alternative_answers'] = $data['alternatif_jawaban'] ?? $soal->alternatif_jawaban;
            $question['rubric'] = $data['rubrik_json'] ?? $soal->rubrik_json;
            $this->teks($question['expected_answer'], 'jawaban acuan');
            $this->teks($question['alternative_answers'], 'alternatif jawaban');
        }

        $item['question'] = $question;
        // Review generasi lama tetap ada dalam data_sebelum pada riwayat perubahan.
        unset($item['review']);
        $item['review_revisi'] = [
            'id_pemeriksaan' => $pemeriksaan->getKey(),
            'versi_soal' => $soal->versi + 1,
            'sumber' => 'persetujuan_admin',
        ];

        if ($dibungkus) {
            unset($meta['review']);
            $meta['private_item'] = $item;

            return $meta;
        }

        return $item;
    }

    private function teks(mixed $nilai, string $field): string
    {
        $this->wajib(
            is_string($nilai) && trim($nilai) !== '' && mb_strlen($nilai) <= 10000,
            'Teks ' . $field . ' kosong atau terlalu panjang.'
        );

        return $nilai;
    }

    private function normalisasi(string $nilai): string
    {
        return mb_strtolower(trim(preg_replace('/\s+/u', ' ', $nilai)));
    }

    private function wajib(bool $valid, string $pesan): void
    {
        if (! $valid) {
            throw ValidationException::withMessages(['revisi' => $pesan]);
        }
    }
}
