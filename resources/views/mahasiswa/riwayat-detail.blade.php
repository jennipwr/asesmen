@extends('layouts.index')
@section('title', 'Detail Riwayat')
@section('content')
@php
    $format = fn ($v) => $v === null ? '—' : rtrim(rtrim(number_format($v, 2, ',', '.'), '0'), ',') . '%';
    $jenis = fn ($p) => match ($p->jenis_latihan ?? $p->tipe_percobaan) {
        'awal' => 'Latihan awal', 'remedial' => 'Remedial', 'penguatan' => 'Penguatan', 'mandiri' => 'Latihan mandiri',
        'adaptif' => !$p->sumber || $p->sumber->hasilTopik->isEmpty() ? 'Adaptif' : ($p->sumber->hasilTopik->contains(fn ($h) => $h->persentase === null || $h->persentase < $p->sumber->batas_penguasaan_snapshot) ? 'Remedial' : 'Penguatan'),
        default => 'Latihan',
    };
    $width = max(720, $grafik->count() * 115 + 100);
    $points = $grafik->map(fn ($p, $i) => [ 'x' => $grafik->count() === 1 ? $width / 2 : 85 + $i * ($width - 170) / max(1, $grafik->count()-1), 'y' => 210 - max(0,min(100,$p->nilai_akhir))*1.7, 'p' => $p ]);
@endphp
<div class="rh-page">
    <a class="rh-back" href="{{ route('latihan.riwayat', ['tanggal'=>$tanggal]) }}"><i class="ti ti-arrow-left"></i> Kembali ke riwayat hasil</a>
    <header class="rh-hero"><div><small>PERTEMUAN {{ str_pad($pertemuan->nomor_pertemuan, 2, '0', STR_PAD_LEFT) }}</small><h1>{{ $pertemuan->judul_pertemuan }}</h1><p>Riwayat latihan dan perkembangan hasil belajarmu.</p></div><div class="rh-hero-score"><small>Nilai final terakhir</small><strong>{{ $format($hasil?->nilai_akhir) }}</strong><span class="rh-status rh-{{ $status[1] }}">{{ $status[0] }}</span></div></header>
    <section class="rh-panel"><div class="rh-toolbar"><div><h2>Perkembangan nilai</h2><p>Hasil setiap percobaan yang telah selesai dinilai.</p></div><form method="GET" class="rh-filters">@include('mahasiswa._riwayat-tanggal')<noscript><button class="btn btn-primary">Terapkan</button></noscript></form></div>
        @if ($grafik->isEmpty())<div class="rh-empty">Belum ada nilai final pada rentang tanggal ini.</div>
        @else
        <div class="rh-chart"><svg viewBox="0 0 {{ $width }} 260" style="min-width:{{ $width }}px" role="img" aria-label="Grafik nilai final per percobaan">
            @foreach ([0,25,50,75,100] as $v)<line x1="55" x2="{{ $width-25 }}" y1="{{ 210-$v*1.7 }}" y2="{{ 210-$v*1.7 }}" stroke="#dce2eb" stroke-dasharray="4 4"/><text x="43" y="{{ 214-$v*1.7 }}" text-anchor="end" fill="#66738a" font-size="11">{{ $v }}%</text>@endforeach
            @if ($points->count()>1)<polyline points="{{ $points->map(fn ($q)=>$q['x'].','.$q['y'])->implode(' ') }}" fill="none" stroke="#416be0" stroke-width="3" stroke-linejoin="round"/>@endif
            @foreach ($points as $q)<circle cx="{{ $q['x'] }}" cy="{{ $q['y'] }}" r="5" fill="#416be0" stroke="white" stroke-width="2"><title>{{ $jenis($q['p']) }}: {{ $format($q['p']->nilai_akhir) }}</title></circle><text x="{{ $q['x'] }}" y="{{ $q['y']-12 }}" text-anchor="middle" fill="#416be0" font-size="12" font-weight="700">{{ $format($q['p']->nilai_akhir) }}</text><text x="{{ $q['x'] }}" y="232" text-anchor="middle" fill="#475569" font-size="11">{{ $jenis($q['p']) }}</text><text x="{{ $q['x'] }}" y="248" text-anchor="middle" fill="#66738a" font-size="10">Percobaan {{ $q['p']->percobaan_ke }}</text>@endforeach
        </svg></div><p class="rh-note">Cakupan soal antarjenis latihan dapat berbeda.</p>
        @endif
    </section>
    <div class="rh-toolbar"><div><h2>Perjalanan belajar</h2><p>{{ $percobaan->count() }} percobaan latihan</p></div></div>
    <section class="rh-panel rh-timeline">
        @forelse ($percobaan as $p)
            @php
                $selesai = $p->status_percobaan === 'selesai';
                $aktif = $p->status_percobaan === 'dikerjakan';
                $tuntas = $p->hasilTopik->filter(fn ($h) => $h->persentase !== null && $h->persentase >= $p->batas_penguasaan_snapshot)->count();
                [$label,$warna] = match (true) {
                    $aktif => ['Belum selesai','progress'], !$selesai => ['Dibatalkan','neutral'], $p->status_hasil !== 'final' => ['Menunggu penilaian','progress'],
                    $p->hasilTopik->isEmpty() => ['Final','neutral'], $tuntas < $p->hasilTopik->count() => ['Belum semua topik memenuhi KKM','remedial'], default => ['Semua topik dinilai memenuhi KKM','success'],
                };
            @endphp
            <article class="rh-step"><div class="rh-dot rh-{{ $warna }}">{{ $p->percobaan_ke }}</div><div class="rh-step-info"><small>{{ ($p->waktu_selesai ?? $p->waktu_mulai)?->locale('id')->translatedFormat('d M Y · H.i') ?? '—' }}</small><h3>{{ $jenis($p) }}</h3><span class="rh-status rh-{{ $warna }}">{{ $label }}</span></div><div class="rh-step-score"><strong>{{ $selesai ? $format($p->nilai_akhir) : '—' }}</strong>@if ($selesai && $p->nilai_akhir !== null)<div class="rh-bar"><span class="rh-{{ $warna }}" style="width:{{ max(0,min(100,$p->nilai_akhir)) }}%"></span></div>@endif</div><div class="rh-step-action">@if ($selesai)<a class="btn btn-light-primary rh-action" href="{{ route('latihan.hasil',$p) }}">Lihat hasil <i class="ti ti-arrow-right"></i></a>@elseif ($aktif)<a class="btn btn-primary rh-action" href="{{ route('latihan.kerjakan',$p) }}">Lanjutkan <i class="ti ti-arrow-right"></i></a>@endif</div></article>
        @empty<div class="rh-empty">Tidak ada percobaan pada rentang tanggal ini.</div>@endforelse
    </section>
</div>
@endsection
@section('ExtraCSS')
<link rel="stylesheet" href="{{ asset('assets/css/mahasiswa-riwayat.css') }}">
@endsection
