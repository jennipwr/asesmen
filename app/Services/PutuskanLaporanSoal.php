<?php

namespace App\Services;

use App\Models\LaporanSoal;
use App\Models\Soal;
use Illuminate\Support\Facades\DB;

class PutuskanLaporanSoal
{
    public function putuskan(int $id, string $keputusan, string $alasan): array
    {
        $valid = in_array($keputusan, ['keep', 'disable', 'revise'], true)
            && trim($alasan) !== '';

        abort_unless($valid, 422);

        return DB::transaction(function () use ($id, $keputusan, $alasan) {
            $laporan = LaporanSoal::whereKey($id)
                ->lockForUpdate()
                ->firstOrFail();

            $pemeriksaan = $laporan->pemeriksaan()
                ->orderByDesc('pemeriksaan_ke')
                ->lockForUpdate()
                ->firstOrFail();

            if ($laporan->status_laporan === 'selesai' && $pemeriksaan->keputusan_akhir === $keputusan) {
                return [
                    'berubah' => false,
                    'id_materi' => null,
                ];
            }

            $menungguKeputusan = ($laporan->status_laporan === 'menunggu_admin'
                && $pemeriksaan->status_pemeriksaan === 'berhasil'
                && ($pemeriksaan->keputusan_akhir === null || ($pemeriksaan->keputusan_akhir === 'revise' && $keputusan !== 'revise')))
                || ($laporan->status_laporan === 'gagal' && $pemeriksaan->status_pemeriksaan === 'gagal' && $keputusan !== 'revise');

            abort_unless($menungguKeputusan, 409, 'Laporan tidak menunggu keputusan.');

            $snapshot = $laporan->soalPercobaan;
            $soal = Soal::whereKey($snapshot->id_soal)
                ->lockForUpdate()
                ->firstOrFail();

            $berubah = false;

            if ($keputusan === 'revise') {
                abort_unless($soal->is_aktif && (int) $soal->versi === (int) $snapshot->versi_soal_snapshot,
                    409, 'Soal atau versinya telah berubah.');
                abort_unless($soal->tipe_soal === 'pilihan_ganda', 409,
                    'Editor uraian belum tersedia. Pilih pertahankan atau nonaktifkan.');

                $pemeriksaan->update([
                    'keputusan_akhir' => 'revise',
                    'sumber_keputusan' => 'admin',
                    'alasan_keputusan' => $alasan,
                    'diputuskan_pada' => now(),
                    'diterapkan_pada' => null,
                ]);

                // Laporan tetap terbuka sehingga soal tetap dikarantina.
                return ['berubah' => false, 'id_materi' => null];
            }

            if ($keputusan === 'disable' && $soal->is_aktif) {
                // Lindungi versi aktif yang berbeda dari snapshot laporan.
                abort_unless(
                    (int) $soal->versi === (int) $snapshot->versi_soal_snapshot,
                    409,
                    'Versi soal telah berubah. Periksa kembali sebelum mengambil keputusan.'
                );

                $sebelum = $soal->toArray();
                $versi = $soal->versi;

                $soal->update([
                    'is_aktif' => false,
                    'versi' => $versi + 1,
                ]);

                $soal->riwayatPerubahan()->create([
                    'id_pemeriksaan' => $pemeriksaan->getKey(),
                    'versi_sebelum' => $versi,
                    'versi_sesudah' => $soal->versi,
                    'data_sebelum' => $sebelum,
                    'data_sesudah' => $soal->toArray(),
                    'alasan' => $alasan,
                ]);

                $berubah = true;
                $materi = $soal->topik->materi;

                if ($materi && $materi->nlp_job_id && $materi->status_materi === 'published') {
                    DB::table('permintaan_stok_nlp')->insert([
                        'id_laporan' => $id,
                        'id_materi' => $materi->getKey(),
                        'status' => 'pending',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }

            $pemeriksaan->update([
                'keputusan_akhir' => $keputusan,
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
                'id_laporan' => $id,
                'pesan' => "Keputusan akhir laporan soal #{$id} tersedia.",
            ]);

            return [
                'berubah' => $berubah,
                'id_materi' => $berubah ? $soal->topik->id_materi : null,
            ];
        }, 3);
    }
}