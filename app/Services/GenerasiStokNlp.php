<?php

namespace App\Services;

use App\Models\Materi;
use App\Models\Soal;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

class GenerasiStokNlp
{
    public const MAKSIMAL_TAMBAHAN = 3;
    public const JEDA_TAMBAHAN = 120;

    public function __construct(
        private StokBankNlp $stok,
        private EkstraksiNlp $api,
        private SimpanBankNlp $simpan
    ) {
    }

    private function http()
    {
        return Http::baseUrl(config('nlp.base_url'))
            ->acceptJson()
            ->connectTimeout(5)
            ->timeout(config('nlp.timeout', 30));
    }

    public function ajukan(int $id, int $faktor, ?string $jobSumber = null): ?string
    {
        // Simpan request ID sebelum memanggil Flask, agar pengiriman ulang idempotent.
        $job = DB::transaction(function () use ($id, $faktor, $jobSumber) {
            $materi = Materi::query()->lockForUpdate()->findOrFail($id);
            if ($jobSumber !== null && $materi->status_materi !== 'draft') {
                return null;
            }

            $this->stok->pastikanSiap($materi);

            $menunggu = $this->jobTambahan($id);

            // Hanya scheduler yang boleh mengambil jadwal lanjutan yang masih berlaku.
            if ($jobSumber !== null && (
                ! $menunggu || $menunggu->id !== $jobSumber
                || Carbon::parse($menunggu->lanjut_otomatis_pada)->isFuture()
                || (int) $menunggu->tambahan_ke >= self::MAKSIMAL_TAMBAHAN
            )) {
                return null;
            }

            $aktif = DB::table('job_bank_nlp')
                ->where('id_materi', $id)
                ->whereIn('status', ['baru', 'queued', 'processing', 'paused'])
                ->first();

            if ($aktif) {
                if ($jobSumber !== null) {
                    return null;
                }

                if ($aktif->status === 'baru' && $materi->status_materi === 'published'
                    && array_sum(array_column($this->stok->materi($materi, $faktor, true), 'kurang')) === 0) {
                    return null;
                }

                return $aktif;
            }

            if ($menunggu && $jobSumber === null) {
                return null;
            }

            // Job pertama tetap memakai faktor yang diminta. Tambahan mengejar target bank 2x.
            if ($jobSumber !== null) {
                $faktor = 2;
            }

            $kurangAwal = $materi->status_materi === 'draft'
                ? array_sum(array_column($this->stok->materi($materi, 2, true), 'kurang'))
                : null;

            $kuota = array_filter(array_map(
                fn ($item) => $item['kurang'],
                $this->stok->materi($materi, $faktor, true)
            ));

            if (! $kuota) {
                if ($menunggu) {
                    DB::table('job_bank_nlp')->where('id', $menunggu->id)
                        ->update(['lanjut_otomatis_pada' => null, 'updated_at' => now()]);
                    $this->notifikasiAkhirDraft($materi, $menunggu->id);
                }

                return null;
            }

            $uuid = (string) Str::uuid();
            $payload = [
                'request_id' => $uuid,
                'extraction_job_id' => $materi->nlp_job_id,
                'quota' => $kuota,
                'existing_stems' => Soal::whereIn(
                    'id_topik',
                    $materi->topik()->pluck('id_topik')
                )->pluck('pertanyaan')->all(),
            ];

            DB::table('job_bank_nlp')->insert([
                'id' => $uuid,
                'id_materi' => $id,
                'payload' => json_encode($payload, JSON_THROW_ON_ERROR),
                'status' => 'baru',
                'id_job_induk' => $jobSumber,
                'tambahan_ke' => $menunggu ? (int) $menunggu->tambahan_ke + 1 : 0,
                'kurang_awal' => $kurangAwal,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            if ($menunggu) {
                DB::table('job_bank_nlp')->where('id', $menunggu->id)
                    ->update(['lanjut_otomatis_pada' => null, 'updated_at' => now()]);
            }

            return DB::table('job_bank_nlp')->where('id', $uuid)->first();
        });

        if (! $job) {
            return null;
        }

        if ($job->status === 'baru') {
            $materi = Materi::findOrFail($id);
            if ($materi->status_materi === 'published'
                && array_sum(array_column($this->stok->materi($materi, $faktor, true), 'kurang')) === 0) {
                return null;
            }

            try {
                $respons = $this->http()->post(
                    config('nlp.generate_path', '/generate'),
                    json_decode($job->payload, true, 512, JSON_THROW_ON_ERROR)
                )->throw()->json();

                if (($respons['job_id'] ?? null) !== $job->id) {
                    throw new RuntimeException('ID job generasi tidak sesuai.');
                }
            } catch (RequestException $e) {
                // Input permanen gagal tidak dikirim ulang setiap menit.
                if ($e->response->status() >= 400 && $e->response->status() < 500
                    && ! in_array($e->response->status(), [408, 429], true)) {
                    DB::table('job_bank_nlp')->where('id', $job->id)
                        ->where('status', 'baru')
                        ->update(['status' => 'failed', 'updated_at' => now()]);
                    app(PeristiwaNotifikasi::class)->bank($id, $job->id, 'failed');
                }

                throw $e;
            }

            DB::table('job_bank_nlp')->where('id', $job->id)
                ->where('status', 'baru')
                ->update(['status' => 'queued', 'updated_at' => now()]);
        }

        return $job->id;
    }

    public function sinkron(int $id, string $uuid): array
    {
        $job = DB::table('job_bank_nlp')->where('id_materi', $id)->where('id', $uuid)->first();

        if (! $job) {
            throw new RuntimeException('Job bukan milik materi ini.');
        }

        if (in_array($job->status, ['completed', 'failed'], true)) {
            return ['status' => $job->status, 'error' => null];
        }

        $payload = json_decode($job->payload, true, 512, JSON_THROW_ON_ERROR);

        return DB::transaction(function () use ($id, $uuid, $payload) {
            $materi = Materi::query()->lockForUpdate()->findOrFail($id);
            $job = DB::table('job_bank_nlp')->where('id', $uuid)->first();

            // Polling lain mungkin telah mengimpor job ini; jangan impor dua kali.
            if (in_array($job->status, ['completed', 'failed'], true)) {
                return ['status' => $job->status, 'error' => null];
            }

            $respons = $this->api->ambil($uuid);

            $hasil = [
                'status' => $respons['status'],
                'error' => $respons['error'] ?? null,
                'attempts' => $respons['attempts'] ?? 0,
                'progress' => $respons['progress'] ?? null,
            ];

            if ($respons['status'] === 'completed') {
                $hasil += $this->simpan->simpan(
                    $id,
                    $respons,
                    $payload['extraction_job_id'],
                    $payload['quota']
                );
            }

            if ($job->status !== $respons['status']) {
                DB::table('job_bank_nlp')->where('id', $uuid)->update([
                    'status' => $respons['status'],
                    'updated_at' => now(),
                ]);

                if ($respons['status'] === 'completed' && $materi->status_materi === 'draft') {
                    $kurang = array_sum(array_column($this->stok->materi($materi, 2, true), 'kurang'));

                    if ($job->kurang_awal !== null
                        && $kurang > 0
                        && $kurang < (int) $job->kurang_awal
                        && (int) ($hasil['tersimpan'] ?? 0) > 0
                        && (int) $job->tambahan_ke < self::MAKSIMAL_TAMBAHAN) {
                        DB::table('job_bank_nlp')->where('id', $uuid)->update([
                            'lanjut_otomatis_pada' => now()->addSeconds(self::JEDA_TAMBAHAN),
                        ]);
                    } else {
                        $this->notifikasiAkhirDraft($materi, $uuid);
                    }
                } elseif ($respons['status'] !== 'paused') {
                    app(PeristiwaNotifikasi::class)->bank($id, $uuid, $respons['status']);
                }
            }

            if ($respons['status'] === 'paused') {
                $hasil['retry'] = $this->infoRetry($uuid, $hasil['error']);
            }

            return $hasil;
        });
    }

    private function jobTambahan(int $id): ?object
    {
        return DB::table('job_bank_nlp')
            ->where('id_materi', $id)
            ->where('status', 'completed')
            ->whereNotNull('lanjut_otomatis_pada')
            ->latest('created_at')
            ->first();
    }

    public function infoTambahan(int $id): ?array
    {
        $job = $this->jobTambahan($id);

        if (! $job) {
            return null;
        }

        $waktu = Carbon::parse($job->lanjut_otomatis_pada);

        return [
            'automatic' => true,
            'next_at' => $waktu->toIso8601String(),
            'due' => $waktu->lte(now()),
            'tambahan_ke' => (int) $job->tambahan_ke + 1,
            'maksimal' => self::MAKSIMAL_TAMBAHAN,
        ];
    }

    private function notifikasiAkhirDraft(Materi $materi, string $uuid): void
    {
        $kurang = array_sum(array_column($this->stok->materi($materi, 2), 'kurang'));

        app(PeristiwaNotifikasi::class)->bankDraftSelesai(
            $materi->getKey(),
            $uuid,
            $kurang
        );
    }

    public function infoRetry(string $uuid, ?array $error): array
    {
        $job = DB::table('job_bank_nlp')->where('id', $uuid)->first();
        $interval = max(60, (int) config('nlp_resume.interval', 120));
        $aktif = $job && $job->status === 'paused'
            && config('nlp_resume.enabled', true)
            && ($error['code'] ?? null) === 'api_paused'
            && ($error['auto_retry'] ?? true)
            && Carbon::parse($job->created_at)->addHours(
                max(1, (int) config('nlp_resume.max_hours', 24))
            )->isFuture();

        $waktu = $aktif ? Carbon::parse($job->updated_at)->addSeconds(
            max($interval, (int) ($error['retry_after'] ?? 0))
        ) : null;

        return [
            'automatic' => (bool) $aktif,
            'next_at' => $waktu?->toIso8601String(),
            'due' => $waktu !== null && $waktu->lte(now()),
        ];
    }

    public function lanjutOtomatis(int $id, string $uuid, array $hasil): bool
    {
        $retry = $this->infoRetry($uuid, $hasil['error'] ?? null);

        if (! $retry['automatic']) {
            app(PeristiwaNotifikasi::class)->stokPerluPerhatian($id, $uuid);
            return false;
        }

        if (! $retry['due']) {
            return false;
        }

        // Batasi pengiriman ulang jika HTTP gagal sebelum status berubah.
        if (! Cache::add('bank-auto-resume:' . $uuid, true,
            max(60, (int) config('nlp_resume.interval', 120)))) {
            return false;
        }

        $this->lanjut($id, $uuid);
        return true;
    }

    public function lanjut(int $id, string $uuid): void
    {
        $lock = Cache::lock('bank-resume:' . $uuid, 120);
        if (! $lock->get()) {
            return;
        }

        try {
            DB::transaction(function () use ($id, $uuid) {
                Materi::query()->lockForUpdate()->findOrFail($id);
                $this->kirimResume($id, $uuid);
            });
        } finally {
            $lock->release();
        }
    }

    private function kirimResume(int $id, string $uuid): void
    {
        $job = DB::table('job_bank_nlp')->where('id_materi', $id)->where('id', $uuid)->first();
        $materi = Materi::findOrFail($id);
        $this->stok->pastikanSiap($materi);

        if ($materi->status_materi === 'published'
            && array_sum(array_column($this->stok->materi(
                $materi, (int) config('nlp.auto_stock_factor', 2), true
            ), 'kurang')) === 0) {
            throw new RuntimeException('Stok sudah terpenuhi. Job tidak perlu dilanjutkan.');
        }

        if (! $job || ! in_array($job->status, ['queued', 'processing', 'paused'], true) || $this->api->ambil($uuid)['status'] !== 'paused') {
            throw new RuntimeException('Job tidak sedang dijeda.');
        }

        DB::table('job_bank_nlp')->where('id', $uuid)->where('status', 'paused')->update([
            'updated_at' => now(),
        ]);

        $this->http()->post('/jobs/' . $uuid . '/resume')->throw();

        DB::table('job_bank_nlp')->where('id', $uuid)->whereIn('status', ['queued', 'processing', 'paused'])->update([
            'status' => 'queued',
            'updated_at' => now(),
        ]);
    }
}
