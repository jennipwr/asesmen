@extends('layouts.index')

@section('title', 'Riwayat Hasil')

@section('ExtraCSS')
  <link rel="stylesheet" href="{{ asset('assets/css/mahasiswa-riwayat.css') }}">
@endsection

@section('content')
<div class="rh-page">
  {{-- Hero Header --}}
  <header class="rh-hero">
    <div>
      <small>EVALUASI PEMBELAJARAN</small>
      <h1>Riwayat Hasil</h1>
      <p>Lihat kembali hasil latihan dan perkembangan belajarmu.</p>
    </div>
    <i class="ti ti-history rh-hero-icon"></i>
  </header>

  {{-- Toolbar & Filter --}}
  <section class="rh-toolbar">
    <div>
      <h2>Riwayat pertemuan</h2>
      <p>{{ $riwayat->count() }} pertemuan ditampilkan</p>
    </div>

    <form method="GET" action="{{ route('latihan.riwayat') }}" class="rh-filters">
      <select
        name="pertemuan"
        class="form-select"
        aria-label="Pertemuan"
        onchange="this.form.submit()"
      >
        <option value="">Semua pertemuan</option>
        @foreach ($daftarPertemuan as $p)
          <option
            value="{{ $p->getKey() }}"
            @selected(($filter['pertemuan'] ?? '') == $p->getKey())
          >
            Pertemuan {{ $p->nomor_pertemuan }}
          </option>
        @endforeach
      </select>

      @include('mahasiswa._riwayat-tanggal')

      <select
        name="urut"
        class="form-select"
        aria-label="Urutan"
        onchange="this.form.submit()"
      >
        <option value="terbaru">Terbaru</option>
        <option value="nomor" @selected(($filter['urut'] ?? '') === 'nomor')>
          Nomor pertemuan
        </option>
      </select>

      <noscript>
        <button class="btn btn-primary">Terapkan</button>
      </noscript>
    </form>
  </section>

  {{-- Daftar Riwayat Pertemuan --}}
  @forelse ($riwayat as $r)
    @php
      $nomor = str_pad($r['pertemuan']->nomor_pertemuan, 2, '0', STR_PAD_LEFT);
      $tanggalTerakhir = $r['terakhir']?->locale('id')->translatedFormat('d F Y') ?? '—';
      $nilaiAkhir = $r['hasil']
        ? number_format($r['hasil']->nilai_akhir, 2, ',', '.') . '%'
        : '—';
      $detailUrl = route('latihan.riwayat.detail', [
        'pertemuan' => $r['pertemuan'],
        'tanggal' => $tanggal,
      ]);
    @endphp

    <article class="rh-meeting">
      <div class="rh-number rh-{{ $r['status'][1] }}">
        <small>PERTEMUAN</small>
        <strong>{{ $nomor }}</strong>
      </div>

      <div class="rh-info">
        <h3>{{ $r['pertemuan']->judul_pertemuan }}</h3>
        <span class="rh-status rh-{{ $r['status'][1] }}">{{ $r['status'][0] }}</span>
        <p>{{ $r['jumlah'] }} percobaan · Terakhir dikerjakan {{ $tanggalTerakhir }}</p>
      </div>

      <div class="rh-score">
        <small>Nilai final terakhir</small>
        <strong>{{ $nilaiAkhir }}</strong>
      </div>

      <a class="btn btn-light-primary rh-action" href="{{ $detailUrl }}">
        Lihat riwayat <i class="ti ti-arrow-right"></i>
      </a>
    </article>
  @empty
    <div class="rh-empty">
      <i class="ti ti-history"></i>
      <h3>Belum ada riwayat yang sesuai</h3>
      <p>Coba ubah filter atau mulai latihan pada pertemuan yang tersedia.</p>
      <a href="{{ route('latihan.riwayat') }}">Reset filter</a>
    </div>
  @endforelse
</div>
@endsection