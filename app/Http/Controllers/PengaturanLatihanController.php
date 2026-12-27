<?php

namespace App\Http\Controllers;

use App\Models\Materi;
use App\Models\Pertemuan;
use App\Models\PengaturanPembelajaran;
use App\Services\DistribusiBloom;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PengaturanLatihanController extends Controller
{
    public function simpanAksesGlobal(Request $request)
    {
        $data = $request->validate([
            'kunci_pertemuan_berikutnya' => ['required', 'boolean'],
        ]);

        PengaturanPembelajaran::updateOrCreate(
            ['id' => 1],
            ['kunci_pertemuan_berikutnya' => (bool) $data['kunci_pertemuan_berikutnya']]
        );

        return redirect()->route('materi.index')
            ->with('success', 'Pengaturan akses pertemuan berhasil disimpan.');
    }

    public function rekomendasi(Request $request, Materi $materi, \App\Services\BlueprintBloomNlp $bloom)
    {
        $data = $request->validate(['jumlah' => 'required|integer|between:6,8']);
        abort_unless($materi->nlp_registry_version && $materi->status_materi === 'draft' && $materi->status_pemrosesan === 'berhasil' && !$materi->generasiBank()->exists(), 409);
        $topik = $materi->topik()->get();
        try {
            $q = max((int) $data['jumlah'], $bloom->jumlahMinimum($topik->count()));
            return response()->json(['rows' => $topik->mapWithKeys(fn ($t) => [$t->getKey() => $bloom->rekomendasi($t->kelayakan_bloom_json, $q)])]);
        } catch (\InvalidArgumentException $e) {
            throw ValidationException::withMessages(['bloom' => $e->getMessage()]);
        }
    }

    public function __invoke(Request $request, Materi $materi, DistribusiBloom $bloom)
    {
        $data = $request->validate([
            'tampilkan_tinjauan_jawaban' => ['required', 'boolean'],
            'nomor_pertemuan' => ['sometimes', 'required', 'integer', 'between:1,16'],
            'judul_pertemuan' => ['sometimes', 'required', 'string', 'max:200'],
            'kkm' => ['nullable', 'integer', 'between:0,100'],
            'minimum_bloom' => ['nullable', 'integer', 'between:6,8'],
            'bloom' => ['nullable', 'array'],
            'bloom.*' => ['array:C1,C2,C3,C4,C5,C6'],
            'bloom.*.*' => ['required', 'integer', 'between:0,8'],
        ]);

        DB::transaction(function () use ($materi, $data, $bloom) {
            $pertemuan = Pertemuan::whereKey($materi->id_pertemuan)
                ->lockForUpdate()
                ->firstOrFail();

            $materi = Materi::whereKey($materi->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless($materi->status_pemrosesan === 'berhasil', 409);

            if (isset($data['minimum_bloom']) && $materi->nlp_registry_version) {
                try {
                    app(\App\Services\SimpanBlueprintNlp::class)->simpan($materi->getKey(), (int) $data['minimum_bloom'], isset($data['bloom']) ? array_map(fn ($r) => array_map('intval', $r), $data['bloom']) : null);
                } catch (\RuntimeException|\InvalidArgumentException $e) {
                    throw ValidationException::withMessages(['bloom' => $e->getMessage()]);
                }
            } elseif (isset($data['minimum_bloom'])) {
                $bisaDiubah = $materi->status_materi === 'draft'
                    && ! $materi->generasiBank()->exists();

                abort_unless($bisaDiubah, 409);

                $topik = $materi->topik()->lockForUpdate()->get();
                $jumlah = $topik->count();

                abort_if($jumlah < 3, 422, 'Minimal tiga topik.');

                $q = max((int) $data['minimum_bloom'], (int) ceil(20 / $jumlah));
                $input = $data['bloom'] ?? [];

                $inputTidakValid = $q * $jumlah > 200
                    || ! empty(array_diff(array_keys($input), $topik->modelKeys()));

                if ($inputTidakValid) {
                    throw ValidationException::withMessages([
                        'bloom' => 'Kuota atau topik tidak valid.',
                    ]);
                }

                foreach ($topik as $t) {
                    $r = array_map('intval', $input[$t->id_topik] ?? $bloom->awal($q));

                    if (! $bloom->validasi($r, $q)) {
                        throw ValidationException::withMessages([
                            'bloom' => "Setiap topik harus mencakup C1–C6 dan berjumlah {$q} soal.",
                        ]);
                    }

                    $t->update(['blueprint_bloom_json' => $r]);
                }
            } elseif (! empty($data['bloom'])) {
                throw ValidationException::withMessages([
                    'bloom' => 'Minimum soal wajib diisi.',
                ]);
            }

            $pengaturanPertemuan = array_intersect_key(
                $data,
                array_flip(['tampilkan_tinjauan_jawaban'])
            );

            if (isset($data['kkm'])) {
                abort_unless(
                    ($materi->status_materi === 'published' && $pertemuan->status_pertemuan === 'published')
                    || ($materi->status_materi === 'draft'
                        && $pertemuan->status_pertemuan === 'draft'
                        && ! $pertemuan->percobaan()->exists()
                        && $pertemuan->materi()->count() === 1
                        && ! $materi->generasiBank()->exists()
                        && ! DB::table('job_bank_nlp')->where('id_materi', $materi->getKey())->exists()),
                    409
                );

                $pengaturanPertemuan['batas_penguasaan'] = $data['kkm'];
            }

            if (isset($data['nomor_pertemuan']) || isset($data['judul_pertemuan'])) {
                abort_if($materi->status_materi === 'published' && isset($data['nomor_pertemuan']), 409);
                abort_unless(
                    ($materi->status_materi === 'published' && $pertemuan->status_pertemuan === 'published')
                    || ($materi->status_materi === 'draft'
                        && $pertemuan->status_pertemuan === 'draft'
                        && !$pertemuan->percobaan()->exists()
                        && $pertemuan->materi()->count() === 1
                        && !$materi->generasiBank()->exists()
                        && !DB::table('job_bank_nlp')->where('id_materi', $materi->getKey())->exists()),
                    409
                );

                if (isset($data['nomor_pertemuan']) && Pertemuan::query()
                    ->where('nomor_pertemuan', $data['nomor_pertemuan'])
                    ->where('status_pertemuan', '!=', 'archived')
                    ->where('id_pertemuan', '!=', $pertemuan->getKey())
                    ->exists()) {
                    throw ValidationException::withMessages([
                        'nomor_pertemuan' => 'Nomor pertemuan sudah digunakan.',
                    ]);
                }

                $pengaturanPertemuan = array_merge(
                    $pengaturanPertemuan,
                    array_intersect_key($data, array_flip(['nomor_pertemuan', 'judul_pertemuan']))
                );
            }

            $pertemuan->update($pengaturanPertemuan);
        });

        return redirect()
            ->route('materi.show', $request->boolean('lanjut_bank') ? ['materi' => $materi, 'tahap' => 3] : ['materi' => $materi])
            ->with('success', 'Pengaturan latihan berhasil disimpan.');
    }
}