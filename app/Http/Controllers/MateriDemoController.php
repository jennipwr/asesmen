<?php

namespace App\Http\Controllers;

use App\Jobs\BentukBankSoalDemo;
use App\Models\GenerasiBankMateri;
use App\Models\Materi;
use App\Models\Pertemuan;
use App\Services\MateriDemo;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class MateriDemoController extends Controller
{
    public function ekstraksi(Request $request, MateriDemo $demo)
    {
        $data = $request->validate([
            'nomor_pertemuan' => ['required', 'integer', 'between:1,16'],
            'judul_pertemuan' => ['required', 'string', 'max:200'],
            'file' => ['required', 'file', 'extensions:pdf,pptx', 'mimes:pdf,pptx', 'max:20480'],
        ], [
            'file.extensions' => 'Format berkas harus PDF atau PPTX.',
            'file.mimes' => 'Isi berkas tidak terdeteksi sebagai PDF atau PPTX yang valid.',
            'file.max' => 'Ukuran berkas maksimal 20 MB.',
        ]);
        $nomor = (int) $data['nomor_pertemuan'];
        if (Pertemuan::where('nomor_pertemuan', $nomor)->whereHas('materi')->exists()) {
            $this->pertemuanTerpakai();
        }

        $demo->bersihkanSementara();
        $file = $request->file('file');
        $tipe = strtolower($file->getClientOriginalExtension());
        $namaPenyimpanan = Str::uuid().'.'.$tipe;
        $sementara = $file->storeAs(MateriDemo::SEMENTARA, $namaPenyimpanan, 'local');
        if ($sementara === false) {
            throw ValidationException::withMessages(['file' => 'Dokumen tidak dapat disimpan sementara.']);
        }

        $draft = [
            'admin' => (string) $request->user()->getAuthIdentifier(),
            'nama_penyimpanan' => $namaPenyimpanan,
            'nama_file' => mb_substr($file->getClientOriginalName(), 0, 255),
            'tipe' => $tipe,
            'nomor' => $nomor,
            'judul' => $data['judul_pertemuan'],
            'selesai_ekstraksi' => now()->timestamp + MateriDemo::DURASI_EKSTRAKSI,
            'kedaluwarsa' => now()->timestamp + MateriDemo::MASA_DRAF,
        ];

        return response()->json([
            'token' => Crypt::encrypt($draft),
            'durasi' => MateriDemo::DURASI_EKSTRAKSI,
            'nama_file' => $draft['nama_file'],
            'nomor' => $nomor,
            'judul' => $draft['judul'],
            'topik' => $demo->topikPublik(),
        ], 201);
    }

    public function buang(Request $request)
    {
        $draft = $this->bacaDraft($request);
        Storage::disk('local')->delete(MateriDemo::SEMENTARA.'/'.$draft['nama_penyimpanan']);

        return response()->noContent();
    }

    public function mulai(Request $request, MateriDemo $demo)
    {
        $data = $request->validate([
            'minimum_per_topik' => ['required', 'integer', 'between:5,7'],
            'kkm' => ['required', 'integer', 'between:0,100'],
            'kunci_pertemuan_berikutnya' => ['required', 'boolean'],
            'tampilkan_tinjauan_jawaban' => ['required', 'boolean'],
        ]);
        $draft = $this->bacaDraft($request);
        abort_if(now()->timestamp < $draft['selesai_ekstraksi'], 409, 'Tunggu sampai ekstraksi selesai.');

        $disk = Storage::disk('local');
        $sementara = MateriDemo::SEMENTARA.'/'.$draft['nama_penyimpanan'];
        $tujuan = 'materi/'.$draft['nama_penyimpanan'];
        $tersalin = false;

        try {
            $materi = DB::transaction(function () use ($data, $draft, $demo, $disk, $sementara, $tujuan, &$tersalin) {
                $pertemuan = Pertemuan::firstOrCreate(
                    ['nomor_pertemuan' => $draft['nomor']],
                    ['judul_pertemuan' => $draft['judul']],
                );
                $pertemuan = Pertemuan::whereKey($pertemuan->getKey())->lockForUpdate()->firstOrFail();
                if ($materiSama = $pertemuan->materi()->where('path_file', $tujuan)->first()) {
                    return $materiSama;
                }
                if ($pertemuan->materi()->exists()) {
                    $this->pertemuanTerpakai();
                }
                if (! $disk->exists($sementara)) {
                    throw ValidationException::withMessages(['file' => 'Berkas sementara tidak tersedia. Unggah ulang dokumen.']);
                }
                $tersalin = $disk->copy($sementara, $tujuan);
                if (! $tersalin) {
                    throw ValidationException::withMessages(['file' => 'Berkas tidak bisa dipindahkan ke penyimpanan materi.']);
                }

                $pertemuan->update([
                    'judul_pertemuan' => $draft['judul'],
                    'kunci_pertemuan_berikutnya' => $data['kunci_pertemuan_berikutnya'],
                    'tampilkan_tinjauan_jawaban' => $data['tampilkan_tinjauan_jawaban'],
                ]);
                $materi = $pertemuan->materi()->create([
                    'judul_materi' => $draft['judul'],
                    'nama_file_asli' => $draft['nama_file'],
                    'path_file' => $tujuan,
                    'tipe_file' => $draft['tipe'],
                    'status_pemrosesan' => 'berhasil',
                    'status_materi' => 'draft',
                ]);

                foreach ($demo->topikPublik() as $urutan => $topik) {
                    $materi->topik()->create([
                        'nama_topik' => $topik['nama'],
                        'subtopik_json' => $topik['subtopik'],
                        'urutan_topik' => $urutan + 1,
                    ]);
                }

                $minimum = (int) $data['minimum_per_topik'];
                $proses = $materi->generasiBank()->make([
                    'minimum_per_topik' => $minimum,
                    'kuota_per_topik' => $demo->kuota($minimum, $materi->topik()->count()),
                    'kkm' => $data['kkm'],
                ]);
                $this->antrekan($proses);

                return $materi;
            });
        } catch (Throwable $e) {
            if ($tersalin) {
                $disk->delete($tujuan);
            }
            throw $e;
        }

        $disk->delete($sementara);

        return response()->json(['url' => route('materi.show', $materi)], 202);
    }

    public function status(Materi $materi)
    {
        $proses = $materi->generasiBank()->firstOrFail();

        return response()->json([
            'status' => $proses->status,
            'persentase' => $proses->persentase(),
        ])->header('Cache-Control', 'no-store');
    }

    public function ulang(Materi $materi)
    {
        DB::transaction(function () use ($materi) {
            $proses = $materi->generasiBank()->lockForUpdate()->firstOrFail();
            abort_unless($proses->status === 'gagal', 409);
            $this->antrekan($proses);
        });

        return redirect()->route('materi.show', $materi);
    }

    private function antrekan(GenerasiBankMateri $proses): void
    {
        $proses->fill([
            'status' => 'diproses',
            'mulai_pada' => now(),
            'jadwal_pada' => now()->addSeconds(MateriDemo::DURASI_BANK),
            'selesai_pada' => null,
        ])->save();

        Queue::connection('database')->later(
            $proses->jadwal_pada,
            new BentukBankSoalDemo($proses->getKey()),
            '',
            MateriDemo::ANTREAN,
        );
    }

    private function bacaDraft(Request $request): array
    {
        $request->validate(['token' => ['required', 'string', 'max:5000']]);
        try {
            $draft = Crypt::decrypt($request->input('token'));
        } catch (DecryptException) {
            abort(422, 'Pratinjau materi tidak valid. Unggah ulang berkas.');
        }

        abort_unless(
            is_array($draft) && ($draft['admin'] ?? null) === (string) $request->user()->getAuthIdentifier(),
            403,
        );
        abort_if(now()->timestamp >= $draft['kedaluwarsa'], 410, 'Pratinjau kedaluwarsa. Unggah ulang berkas.');

        return $draft;
    }

    private function pertemuanTerpakai(): never
    {
        throw ValidationException::withMessages([
            'nomor_pertemuan' => 'Pertemuan ini sudah mempunyai materi. Pilih nomor lain untuk demo.',
        ]);
    }
}
