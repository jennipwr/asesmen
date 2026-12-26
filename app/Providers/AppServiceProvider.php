<?php

namespace App\Providers;

use Illuminate\Pagination\Paginator;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        Paginator::useBootstrapFive();

        \App\Models\LaporanSoal::created(fn ($model) => app(\App\Services\PeristiwaNotifikasi::class)->laporanBaru($model));
        \App\Models\LaporanSoal::updated(fn ($model) => app(\App\Services\PeristiwaNotifikasi::class)->laporanBerubah($model));
        \App\Models\Materi::updated(fn ($model) => app(\App\Services\PeristiwaNotifikasi::class)->materiTerbit($model));
        \App\Models\PercobaanAsesmen::updated(fn ($model) => app(\App\Services\PeristiwaNotifikasi::class)->hasilFinal($model));
    }
}
