<?php

namespace App\Jobs;

use App\Models\GenerasiBankMateri;
use App\Services\MateriDemo;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Throwable;

class BentukBankSoalDemo implements ShouldQueue
{
    use Queueable;

    public int $tries = 2;

    public function __construct(public int $idProses) {}

    public function handle(MateriDemo $demo): void
    {
        DB::transaction(function () use ($demo) {
            $proses = GenerasiBankMateri::whereKey($this->idProses)->lockForUpdate()->firstOrFail();
            if ($proses->status !== 'diproses') {
                return;
            }

            $demo->terbitkan($proses);
            $proses->update(['status' => 'berhasil', 'selesai_pada' => now()]);
        });
    }

    public function failed(?Throwable $exception): void
    {
        GenerasiBankMateri::whereKey($this->idProses)
            ->where('status', 'diproses')
            ->update(['status' => 'gagal', 'selesai_pada' => now()]);
    }
}
