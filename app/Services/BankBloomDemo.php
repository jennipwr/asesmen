<?php

namespace App\Services;

// Fixture untuk pengujian UI, bukan soal hasil ekstraksi dokumen.
class BankBloomDemo
{
    public function daftar(int $topik): array
    {
        $kasus = [
            [
                ['Event', 'Start Event', 'memulai proses', 'pesanan diterima', 'proses tidak memiliki titik mulai', 'End Event'],
                ['Activity', 'User Task', 'pekerjaan manusia dengan aplikasi', 'petugas memeriksa formulir', 'pemeriksaan manusia dimodelkan sebagai timer', 'Timer Event'],
                ['Gateway', 'Exclusive Gateway', 'memilih satu cabang bersyarat', 'permohonan disetujui atau ditolak', 'kedua keputusan dijalankan sekaligus', 'Parallel Gateway'],
            ],
            [
                ['Process', 'Process diagram', 'menampilkan alur internal peserta', 'alur kerja internal gudang', 'alur internal diganti dengan pertukaran pesan saja', 'Choreography diagram'],
                ['Collaboration', 'Collaboration diagram', 'menampilkan peserta dan pertukaran pesan', 'toko berkomunikasi dengan pemasok', 'peserta eksternal dihilangkan', 'Process diagram satu peserta'],
                ['Choreography', 'Choreography diagram', 'menampilkan urutan interaksi peserta', 'pesanan dikirim lalu konfirmasi diterima', 'rincian pekerjaan internal mendominasi diagram', 'Class diagram'],
            ],
            [
                ['Sequence flow', 'Sequence Flow', 'menghubungkan langkah dalam satu proses', 'verifikasi pembayaran sebelum membuat faktur dalam satu pool', 'langkah internal dihubungkan dengan pesan', 'Message Flow'],
                ['Message flow', 'Message Flow', 'menghubungkan pesan antarpeserta', 'perusahaan mengirim penawaran ke pemasok di pool lain', 'alur urutan melintasi batas pool', 'Sequence Flow'],
                ['Pemodelan alur', 'Parallel Gateway', 'menjalankan atau menyatukan cabang paralel', 'validasi stok dan pembayaran harus sama-sama selesai', 'proses lanjut setelah hanya satu pemeriksaan selesai', 'Exclusive Gateway'],
            ],
        ][$topik];
        $hasil = [];
        foreach ($kasus as [$sub, $konsep, $fungsi, $situasi, $cacat, $salah]) {
            $acuan = "$konsep: $fungsi. Pada kasus $situasi, hindari kondisi $cacat.";
            $pg = [
                'C1' => ["Apa nama elemen atau diagram BPMN untuk fungsi $fungsi?", [$konsep, $salah, 'Data Store', 'Text Annotation']],
                'C2' => ["Apa fungsi utama $konsep?", [$fungsi, 'menyimpan seluruh data transaksi', 'menentukan biaya proses', 'menghapus semua aktivitas']],
                'C3' => ["Pada kasus $situasi, pilihan pemodelan mana yang sesuai?", [$konsep, $salah, 'Data Store', 'Text Annotation']],
                'C4' => ["Pada kasus $situasi, ditemukan bahwa $cacat. Analisis perbaikan mana yang tepat?", ["Gunakan $konsep untuk $fungsi", "Pertahankan kesalahan dan gunakan $salah", 'Hilangkan seluruh hubungan proses', 'Abaikan kebutuhan kasus']],
            ];
            foreach ($pg as $level => [$stem, $opsi]) {
                $hasil[] = ['level' => $level, 'sub' => $sub, 'konsep' => $konsep, 'stem' => $stem, 'opsi' => $opsi, 'acuan' => $acuan];
            }
            foreach (['C5' => "Evaluasi rancangan BPMN untuk kasus $situasi yang memiliki kelemahan berikut: $cacat. Jelaskan dampak, pilihan perbaikan, dan alasan pilihanmu.", 'C6' => "Rancang alur BPMN secara tekstual untuk kasus $situasi. Tentukan elemen, hubungan, dan kondisi yang relevan serta jelaskan bagaimana rancangan mencegah masalah: $cacat."] as $level => $stem) {
                $hasil[] = ['level' => $level, 'sub' => $sub, 'konsep' => $konsep, 'stem' => $stem, 'opsi' => [], 'acuan' => $acuan, 'rubrik' => [
                    ['criterion' => 'Ketepatan konsep BPMN', 'weight' => 40, 'full' => "Memilih $konsep dan menjelaskan fungsi $fungsi dengan tepat.", 'partial' => 'Konsep tepat tetapi fungsi kurang lengkap.', 'zero' => 'Konsep salah atau tidak disebutkan.'],
                    ['criterion' => $level === 'C5' ? 'Evaluasi dampak dan perbaikan' : 'Rancangan alur dan hubungan', 'weight' => 40, 'full' => "Jawaban sesuai kasus dan menangani masalah $cacat secara logis.", 'partial' => 'Solusi relevan tetapi belum lengkap.', 'zero' => 'Tidak ada solusi yang relevan.'],
                    ['criterion' => 'Alasan', 'weight' => 20, 'full' => 'Alasan jelas dan konsisten dengan kebutuhan kasus.', 'partial' => 'Alasan sebagian tepat.', 'zero' => 'Alasan tidak tepat atau tidak ada.'],
                ]];
            }
        }
        return $hasil;
    }
}
