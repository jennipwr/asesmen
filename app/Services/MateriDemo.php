<?php

namespace App\Services;

use App\Models\GenerasiBankMateri;
use Illuminate\Support\Facades\Storage;
use LogicException;

class MateriDemo
{
    public const SEMENTARA = 'materi-demo-sementara';

    public const ANTREAN = 'materi-demo';

    public const DURASI_EKSTRAKSI = 10;

    public const DURASI_BANK = 60;

    public const MASA_DRAF = 1800;

    public function topikPublik(): array
    {
        return [
            ['nama' => 'Elemen BPMN', 'subtopik' => ['Event', 'Activity', 'Gateway']],
            ['nama' => 'Jenis Diagram BPMN', 'subtopik' => ['Process', 'Collaboration', 'Choreography']],
            ['nama' => 'Alur Proses Bisnis', 'subtopik' => ['Sequence flow', 'Message flow', 'Pemodelan alur']],
        ];
    }

    public function kuota(int $minimum, int $jumlahTopik): int
    {
        if ($jumlahTopik < 1) {
            throw new LogicException('Minimal satu topik diperlukan.');
        }

        return max($minimum, (int) ceil(20 / $jumlahTopik));
    }

    public function bersihkanSementara(): void
    {
        $disk = Storage::disk('local');
        $batas = now()->timestamp - self::MASA_DRAF;
        foreach ($disk->files(self::SEMENTARA) as $path) {
            if ($disk->exists($path) && $disk->lastModified($path) < $batas) {
                $disk->delete($path);
            }
        }
    }

    public function terbitkan(GenerasiBankMateri $proses): void
    {
        $materi = $proses->materi;
        $topik = $materi->topik()->orderBy('urutan_topik')->get();
        $bank = $this->bank();
        $perTopik = $proses->kuota_per_topik;
        if ($topik->count() !== count($bank) || $perTopik !== $this->kuota($proses->minimum_per_topik, $topik->count())) {
            throw new LogicException('Konfigurasi bank demo tidak sesuai dengan jumlah topik.');
        }

        foreach ($topik as $i => $topikMateri) {
            if ($topikMateri->blueprint_bloom_json !== null) {
                $blueprint = $topikMateri->blueprint_bloom_json;
                if (!(new DistribusiBloom())->validasi($blueprint, $perTopik) || $topikMateri->soal()->exists()) {
                    throw new LogicException('Blueprint demo tidak valid atau topik sudah terisi.');
                }
                $daftarBloom = (new BankBloomDemo())->daftar($i);
                $stok = array_count_values(array_column($daftarBloom, 'level'));
                foreach ($blueprint as $level => $n) {
                    if (($stok[$level] ?? 0) < $n) throw new LogicException("Stok demo {$level} kurang.");
                }
                foreach ($daftarBloom as $nomor => $item) {
                    $uraian = !$item['opsi'];
                    $soal = $topikMateri->soal()->create([
                        'pertanyaan' => $item['stem'], 'sumber_soal' => 'manual',
                        'penjelasan_jawaban' => $item['acuan'], 'status_validasi' => 'valid',
                        'is_aktif' => true, 'versi' => 1, 'subtopik' => $item['sub'],
                        'konsep_target' => $item['konsep'], 'level_kognitif' => $item['level'],
                        'tipe_soal' => $uraian ? 'uraian' : 'pilihan_ganda',
                        'rubrik_json' => $item['rubrik'] ?? null,
                        'jawaban_acuan' => $uraian ? $item['acuan'] : null,
                    ]);
                    if (!$uraian) {
                        $pilihan = $item['opsi'];
                        $geser = ($nomor + $i) % count($pilihan);
                        foreach ($pilihan as $label => $_) {
                            $indeks = ($label - $geser + count($pilihan)) % count($pilihan);
                            $soal->opsi()->create(['label_opsi' => chr(65 + $label), 'isi_opsi' => $pilihan[$indeks], 'is_benar' => $indeks === 0]);
                        }
                    }
                }
                $topikMateri->update(['kuota_soal_awal' => $perTopik]);
                continue;
            }
            $daftar = $bank[$i];
            if (count($daftar) < $perTopik || $topikMateri->soal()->exists()) {
                throw new LogicException('Topik demo sudah terisi atau stok soal kurang.');
            }

            foreach (array_slice($daftar, 0, $perTopik) as $nomor => [$subtopik, $pertanyaan, $pilihan, $pembahasan]) {
                $soal = $topikMateri->soal()->create([
                    'pertanyaan' => $pertanyaan,
                    'sumber_soal' => 'manual',
                    'penjelasan_jawaban' => $pembahasan,
                    'status_validasi' => 'valid',
                    'is_aktif' => true,
                    'versi' => 1,
                    'subtopik' => $subtopik,
                    'level_kognitif' => $nomor < 3 ? 'C2' : 'C3',
                ]);

                // Dataset menyimpan jawaban benar di posisi awal; rotasi meratakan label kunci.
                $geser = ($nomor + $i) % count($pilihan);
                for ($label = 0; $label < count($pilihan); $label++) {
                    $indeks = ($label - $geser + count($pilihan)) % count($pilihan);
                    $soal->opsi()->create([
                        'label_opsi' => chr(65 + $label),
                        'isi_opsi' => $pilihan[$indeks],
                        'is_benar' => $indeks === 0,
                    ]);
                }
            }

            $topikMateri->update(['kuota_soal_awal' => $perTopik]);
        }

        $total = $perTopik * $topik->count();
        $materi->pertemuan()->update([
            'batas_penguasaan' => $proses->kkm,
            'jumlah_soal_awal' => $total,
            'status_pertemuan' => 'published',
        ]);
        $materi->update(['status_materi' => 'published']);
    }

    private function bank(): array
    {
        return [
            [
                ['Event', 'Elemen apa yang menandai dimulainya proses dalam BPMN?',
                    ['Start Event', 'End Event', 'Task', 'Exclusive Gateway'],
                    'Start Event menandai titik dimulainya sebuah proses.'],
                ['Activity', 'Apa fungsi Task dalam diagram BPMN?',
                    ['Menunjukkan pekerjaan yang dilakukan', 'Mengakhiri proses', 'Menentukan peserta eksternal', 'Menunjukkan pesan antarpeserta'],
                    'Task adalah aktivitas pada tingkat rincian yang ditampilkan sebagai satu unit pekerjaan.'],
                ['Gateway', 'Simbol berbentuk belah ketupat pada BPMN biasanya mewakili apa?',
                    ['Gateway', 'Event', 'Data Store', 'Lane'],
                    'Gateway mengatur percabangan atau penggabungan aliran proses.'],
                ['Gateway', 'Jika pengajuan hanya bisa disetujui atau ditolak, gateway mana yang cocok?',
                    ['Exclusive Gateway', 'Parallel Gateway', 'Start Event', 'Message Event'],
                    'Exclusive Gateway memilih satu jalur dari beberapa kondisi yang tersedia.'],
                ['Gateway', 'Pengecekan stok dan persiapan faktur dimulai bersamaan. Elemen apa yang membagi alurnya?',
                    ['Parallel Gateway', 'End Event', 'Exclusive Gateway', 'Data Object'],
                    'Parallel Gateway dapat memulai beberapa cabang tanpa memilih salah satunya.'],
                ['Event', 'Proses perlu menunggu dua hari sebelum mengirim pengingat. Elemen apa yang cocok?',
                    ['Intermediate Timer Event', 'Message End Event', 'User Task', 'Exclusive Gateway'],
                    'Intermediate Timer Event menahan aliran sampai waktu atau durasi yang ditentukan.'],
                ['Activity', 'Petugas memeriksa formulir lewat aplikasi. Jenis aktivitas mana yang paling sesuai?',
                    ['User Task', 'Service Task', 'Timer Event', 'Message Flow'],
                    'User Task dilakukan manusia dengan bantuan aplikasi.'],
            ],
            [
                ['Process', 'Diagram apa yang memperlihatkan urutan aktivitas internal satu peserta?',
                    ['Process diagram', 'Collaboration diagram', 'Choreography diagram', 'Diagram relasi entitas'],
                    'Process diagram menampilkan alur kerja dari sudut pandang satu peserta.'],
                ['Collaboration', 'Dalam BPMN, apa yang biasanya diwakili oleh pool?',
                    ['Peserta dalam proses', 'Satu keputusan', 'Satu dokumen', 'Satu langkah waktu'],
                    'Pool adalah representasi grafis dari peserta, seperti organisasi atau pihak eksternal.'],
                ['Choreography', 'Apa fokus utama Choreography diagram?',
                    ['Pertukaran pesan antarpartisipan', 'Urutan kerja internal satu petugas', 'Struktur tabel database', 'Anggaran setiap aktivitas'],
                    'Choreography menekankan interaksi dan pesan antarpartisipan.'],
                ['Collaboration', 'Toko perlu menunjukkan prosesnya sendiri dan pesan yang diterima pelanggan. Diagram mana yang paling sesuai?',
                    ['Collaboration diagram', 'Process diagram satu peserta tanpa pesan', 'Class diagram', 'State diagram'],
                    'Collaboration menggabungkan beberapa peserta dan menunjukkan pesan di antara mereka.'],
                ['Collaboration', 'Bagaimana cara menampilkan pelanggan yang proses internalnya tidak diketahui?',
                    ['Gunakan black-box pool untuk pelanggan', 'Buat gateway pengganti pelanggan', 'Masukkan pelanggan sebagai Task', 'Hapus seluruh pertukaran pesan'],
                    'Black-box pool mewakili peserta tanpa memperlihatkan detail proses internalnya.'],
                ['Process', 'Penjualan dan gudang adalah dua peran dalam satu proses internal. Elemen apa yang membedakan tanggung jawabnya?',
                    ['Lane dalam satu pool', 'Dua End Event', 'Dua Data Store', 'Message Flow dalam satu lane'],
                    'Lane membagi tanggung jawab di dalam pool tanpa menjadikannya dua peserta terpisah.'],
                ['Choreography', 'Jika hanya urutan kirim pesanan dan terima konfirmasi yang penting, diagram apa yang paling ringkas?',
                    ['Choreography diagram', 'Process diagram gudang', 'Diagram komponen server', 'Diagram struktur organisasi'],
                    'Choreography cocok untuk menunjukkan urutan interaksi tanpa aktivitas internal.'],
            ],
            [
                ['Sequence flow', 'Apa yang ditunjukkan oleh Sequence Flow?',
                    ['Urutan perpindahan antar-elemen dalam satu proses', 'Pertukaran pesan antar-pool', 'Lokasi data dalam penyimpanan', 'Identitas peserta eksternal'],
                    'Sequence Flow menentukan urutan eksekusi elemen dalam satu proses.'],
                ['Message flow', 'Apa yang ditunjukkan oleh Message Flow?',
                    ['Pertukaran pesan antara dua peserta', 'Urutan pekerjaan dalam satu pool', 'Batas satu lane', 'Hubungan antara dua kolom tabel'],
                    'Message Flow menghubungkan peserta yang berbeda, bukan langkah internal satu proses.'],
                ['Pemodelan alur', 'Untuk apa default flow pada percabangan bersyarat?',
                    ['Menjadi jalur jika tidak ada kondisi lain yang terpenuhi', 'Menjalankan semua cabang sekaligus', 'Mengakhiri seluruh proses', 'Mengubah pool menjadi lane'],
                    'Default flow menyediakan jalur ketika kondisi cabang lain tidak terpenuhi.'],
                ['Sequence flow', 'Pembayaran diverifikasi sebelum faktur dibuat, keduanya di pool yang sama. Hubungan apa yang tepat?',
                    ['Sequence Flow dari verifikasi ke pembuatan faktur', 'Message Flow dari faktur ke verifikasi', 'Data Association antara dua pool', 'Tidak perlu hubungan'],
                    'Kedua aktivitas internal dihubungkan dengan Sequence Flow sesuai urutan pengerjaan.'],
                ['Message flow', 'Perusahaan mengirim permintaan penawaran ke pemasok di pool berbeda. Alur apa yang tepat?',
                    ['Message Flow ke pool pemasok', 'Sequence Flow menyeberang ke pemasok', 'Default Flow ke lane perusahaan', 'Parallel Gateway tanpa alur keluar'],
                    'Permintaan antara perusahaan dan pemasok adalah pesan antarpeserta.'],
                ['Pemodelan alur', 'Pesanan diproses setelah validasi stok dan pembayaran sama-sama selesai. Bagaimana menyatukan alurnya?',
                    ['Gabungkan kedua cabang dengan Parallel Gateway', 'Gunakan Exclusive Gateway untuk menunggu dua cabang', 'Akhiri setiap cabang sebelum pemrosesan', 'Hubungkan dua cabang dengan Message Flow'],
                    'Parallel Gateway pada titik gabung menunggu kedua alur masuk.'],
                ['Pemodelan alur', 'Pelanggan dibatalkan jika pembayaran tidak masuk dalam 24 jam. Bagaimana memodelkan batas waktu pada aktivitas menunggu pembayaran?',
                    ['Pasang interrupting boundary timer pada aktivitas', 'Ganti seluruh aktivitas dengan Data Store', 'Tambahkan Message Flow ke lane yang sama', 'Pasang Start Event setelah End Event'],
                    'Boundary timer yang menginterupsi menghentikan aktivitas dan mengalihkan proses saat batas waktu tercapai.'],
            ],
        ];
    }
}
