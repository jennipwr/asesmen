@extends('layouts.index')
@section('title', 'Hasil Latihan')
@section('content')
    @php
        $uraian = $percobaan->soalPercobaan()->where('tipe_soal_snapshot', 'uraian')->with('jawaban')->get();
        $total = $uraian->count();
        $final = $uraian->filter(fn ($s) => $s->jawaban?->status_penilaian === 'final' && $s->jawaban->skor_normalisasi !== null)->count();
        $gagal = $uraian->filter(fn ($s) => $s->jawaban?->status_penilaian === 'gagal')->count();
        $persen = $total ? round(100 * $final / $total) : 0;
    @endphp
    <h1 class="h3 fw-bold mb-3">Hasil Latihan</h1>
    <section class="card rounded-3">
        <div class="card-body p-4">
            <h2 class="h5 fw-bold">Jawaban berhasil dikirim</h2>
            <p class="text-muted">Hasil akhir tersedia setelah seluruh jawaban selesai dinilai.</p>
            @if ($total)
                <div class="d-flex justify-content-between gap-2 mb-2">
                    <span>Progres penilaian uraian</span><strong>{{ $final }}/{{ $total }}</strong>
                </div>
                <div class="progress mb-3" role="progressbar" aria-label="Progres penilaian uraian" aria-valuenow="{{ $final }}" aria-valuemin="0" aria-valuemax="{{ $total }}">
                    <div class="progress-bar" style="width: {{ $persen }}%"></div>
                </div>
            @endif
            @if ($gagal || $percobaan->ringkasan_hasil)
                <div class="alert alert-warning" role="status">Penilaian belum berhasil. Jawaban tetap tersimpan; admin dapat mengantrekan ulang penilaian tanpa mengulang latihan.</div>
            @endif
            <p class="text-muted">Jawaban sudah tersimpan. Anda dapat meninggalkan halaman ini.</p>
            <div class="d-flex flex-wrap gap-2">
                <a class="btn btn-primary" href="{{ url()->current() }}">Periksa status</a>
                <a class="btn btn-outline-primary" href="{{ route('mahasiswa.dashboard') }}">Kembali ke Beranda</a>
            </div>
        </div>
    </section>
@endsection
