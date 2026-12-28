<?php

namespace App\Services;

use App\Models\Materi;
use Illuminate\Support\Facades\Cache;

class PantauEkstraksiOtomatis
{
    public function __construct(private EkstraksiNlp $nlp) {}

    public function pantau(int $id): array
    {
        return Cache::lock('ekstraksi-nlp:'.$id, 180)->block(5, function () use ($id) {
            $materi = Materi::findOrFail($id);
            $awal = $materi->created_at?->timestamp;
            $hasil = ['started_at' => $awal];

            if ($materi->status_pemrosesan === 'berhasil') {
                return $hasil + ['status' => 'completed', 'finished_at' => $materi->updated_at?->timestamp];
            }

            if (!$materi->nlp_job_id) {
                $this->nlp->ajukan($id);
                $materi->refresh();
            }

            $job = $this->nlp->ambil($materi->nlp_job_id);
            $status = $job['status'];

            if ($status === 'paused') {
                $error = $job['error'] ?? [];
                $interval = max(1, (int) config('nlp_resume.interval', 120));
                $batas = max(1, (int) config('nlp_resume.max_hours', 24)) * 3600;
                $boleh = config('nlp_resume.enabled', true)
                    && ($error['code'] ?? '') === 'api_paused'
                    && ($error['auto_retry'] ?? false) === true
                    && isset($job['ready'])
                    && (!$awal || time() < $awal + $batas);

                if (!$boleh) {
                    return $hasil + ['status' => 'attention'];
                }

                $berikutnya = (int) ceil($job['ready']) + max($interval, (int) ($error['retry_after'] ?? 0));

                if (time() >= $berikutnya) {
                    $this->nlp->lanjut($id);
                    return $hasil + ['status' => 'queued'];
                }

                return $hasil + ['status' => 'paused', 'retry_at' => $berikutnya];
            }

            if (in_array($status, ['completed', 'failed'], true)) {
                $this->nlp->sinkron($id);
                $materi->refresh();
            }

            return $hasil + ['status' => $status, 'finished_at' => $status === 'completed' ? $materi->updated_at?->timestamp : null];
        });
    }
}
