<?php

namespace App\Jobs;

use App\Models\GenerasiBankMateri;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

class BentukBankSoalDemo implements ShouldQueue
{
    use Queueable;

    public int $tries = 2;

    public function __construct(public int $idProses) {}

    public function handle(): void
    {
        // Job lama tidak boleh membuat soal dummy lagi.
        GenerasiBankMateri::whereKey($this->idProses)
            ->where('status', 'diproses')
            ->update(['status' => 'gagal', 'selesai_pada' => now()]);
    }

    public function failed(?Throwable $exception): void
    {
        GenerasiBankMateri::whereKey($this->idProses)
            ->where('status', 'diproses')
            ->update(['status' => 'gagal', 'selesai_pada' => now()]);
    }
}
