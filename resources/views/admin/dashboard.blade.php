@extends('layouts.index')
@section('title', 'Dashboard Admin')
@section('ExtraCSS')
    <link rel="stylesheet" href="{{ asset('assets/css/dashboard-admin.css') }}">
@endsection

@section('content')
@php
    $namaAdmin = trim((string) auth()->user()?->nama);
@endphp
<div class="dash-admin">
    <header class="dash-hero mb-4">
        <div class="dash-hero-copy">
            <div class="dash-eyebrow">
                <i class="ti ti-user me-2"></i>
                {{ $namaAdmin !== '' ? "Halo, {$namaAdmin}!" : 'Halo! Selamat bekerja.' }}
            </div>
            <h1>Dashboard Admin</h1>
            <p>Kelola materi, bank soal, dan pantau penguasaan mahasiswa.</p>
            <a class="btn btn-primary" href="{{ route('materi.create') }}"><i class="ti ti-plus me-1"></i> Unggah materi</a>
        </div>
        <div class="dash-hero-art" aria-hidden="true">
            <div class="dash-art-card"><i class="ti ti-books"></i><span></span><span></span></div>
            <div class="dash-art-check"><i class="ti ti-check"></i></div>
            <div class="dash-art-chart"><b></b><b></b><b></b><b></b></div>
        </div>
    </header>

    <section class="dash-metrics mb-4" aria-label="Ringkasan sistem">
        @foreach ($ringkasan as [$label, $nilai, $ikon, $tujuan])
            <article class="card dash-metric mb-0">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <span class="dash-icon dash-tone-{{ $loop->index }}"><i class="ti ti-{{ $ikon }}"></i></span>
                    @if (\Illuminate\Support\Facades\Route::has($tujuan))
                        <a class="dash-arrow" href="{{ route($tujuan) }}" aria-label="Lihat {{ $label }}"><i class="ti ti-arrow-up-right"></i></a>
                    @endif
                </div>
                <div class="dash-number">{{ is_numeric($nilai) ? number_format($nilai, 0, ',', '.') : $nilai }}</div>
                <h2>{{ $label }}</h2>
            </article>
        @endforeach
    </section>

    <div class="dash-grid mb-4">
        <section class="card dash-panel mb-0">
            <div class="dash-heading">
                <div><h2>Penguasaan per pertemuan</h2><p>Mahasiswa yang sudah mengerjakan dan tuntas.</p></div>
                @if (\Illuminate\Support\Facades\Route::has('riwayat.index'))
                    <a href="{{ route('riwayat.index') }}" class="dash-link">Riwayat <i class="ti ti-chevron-right"></i></a>
                @endif
            </div>
            @if ($pertemuan->isNotEmpty())
                <div class="dash-legend"><span><b class="dash-dot is-blue"></b> Sudah mengerjakan</span><span><b class="dash-dot is-green"></b> Tuntas</span></div>
                <div class="dash-chart">
                    @foreach ($pertemuan as $p)
                        @php
                            $jumlah = (int) $peserta->get($p->getKey(), 0);
                            $lulus = (int) $tuntas->get($p->getKey(), 0);
                            $maksimum = max(1, $jumlahMahasiswa, $jumlah, $lulus);
                        @endphp
                        <div class="dash-chart-row">
                            <a href="{{ route('bank.pertemuan', $p) }}" title="{{ $p->judul_pertemuan }}">P{{ str_pad($p->nomor_pertemuan, 2, '0', STR_PAD_LEFT) }}</a>
                            <div class="dash-bars">
                                <div class="dash-bar-line"><div class="dash-track"><span class="is-blue" style="width: {{ 100 * $jumlah / $maksimum }}%"></span></div><strong>{{ $jumlah }}</strong></div>
                                <div class="dash-bar-line"><div class="dash-track"><span class="is-green" style="width: {{ 100 * $lulus / $maksimum }}%"></span></div><strong>{{ $lulus }}</strong></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="dash-empty"><i class="ti ti-chart-bar"></i><p>Belum ada pertemuan terbit.</p></div>
            @endif
        </section>

        <section class="card dash-panel mb-0">
            <div class="dash-heading"><div><h2>Laporan soal</h2><p>Pantau pemeriksaan soal bermasalah.</p></div><span class="dash-icon dash-tone-3"><i class="ti ti-flag"></i></span></div>
            <div class="dash-report-focus">
                <span>Perlu perhatian</span><strong>{{ $perluPerhatian }}</strong>
                <a href="{{ route('laporan.index') }}" class="btn btn-outline-primary">Lihat laporan <i class="ti ti-chevron-right ms-1"></i></a>
            </div>
            <div class="dash-report-list">
                @foreach (['menunggu_admin' => ['Menunggu admin', 'is-orange'], 'gagal' => ['Pemeriksaan gagal', 'is-red'], 'menunggu' => ['Dalam antrean', 'is-gray'], 'diproses' => ['Sedang diperiksa', 'is-blue'], 'selesai' => ['Selesai', 'is-green']] as $status => [$label, $warna])
                    <div><span><b class="dash-dot {{ $warna }}"></b>{{ $label }}</span><strong>{{ $laporan->get($status, 0) }}</strong></div>
                @endforeach
            </div>
        </section>
    </div>

    <section class="card dash-panel mb-0">
        <div class="dash-heading"><div><h2>Materi terakhir diperbarui</h2></div><a class="dash-link" href="{{ route('materi.index') }}">Semua materi <i class="ti ti-chevron-right"></i></a></div>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead><tr><th>Pertemuan &amp; materi</th><th>Status pemrosesan</th><th>Publikasi</th><th class="text-end">Aksi</th></tr></thead>
                <tbody>
                    @forelse ($materi as $m)
                        @php
                            [$status, $warna] = match ($m->generasiBank?->status ?? $m->status_pemrosesan) {
                                'berhasil' => ['Selesai', 'pill-success'],
                                'diproses' => ['Diproses', 'dash-pill-blue'],
                                'gagal' => ['Gagal', 'pill-danger'],
                                default => ['Belum diproses', 'pill-muted'],
                            };
                        @endphp
                        <tr>
                            <td><div class="d-flex align-items-center gap-3"><span class="dash-file"><i class="ti ti-file-text"></i></span><div><strong class="d-block">{{ $m->judul_materi }}</strong><span class="text-muted">Pertemuan {{ $m->pertemuan->nomor_pertemuan }}</span></div></div></td>
                            <td><span class="pill {{ $warna }}">{{ $status }}</span></td>
                            <td><span class="pill {{ $m->status_materi === 'published' ? 'pill-success' : 'pill-muted' }}">{{ match ($m->status_materi) { 'published' => 'Terbit', 'archived' => 'Diarsipkan', default => 'Draf' } }}</span></td>
                            <td class="text-end"><a class="btn btn-sm btn-outline-primary" href="{{ route('materi.show', $m) }}">Detail <i class="ti ti-chevron-right"></i></a></td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center text-muted py-4">Belum ada materi yang diunggah.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection
