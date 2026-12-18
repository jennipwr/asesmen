@extends('layouts.index')

@section('title', 'Detail Laporan Soal')

@section('content')
<a href="{{ route('laporan.index') }}">
    ← Laporan Soal
</a>

<h1 class="h3 mt-3">Detail Laporan #{{ $laporan->id_laporan }}</h1>

@php($snapshot = $laporan->soalPercobaan)

<div class="row g-3">
    <div class="col-xl-7">
        <div class="card">
            <div class="card-body">
                <h2 class="h5">Soal yang dilaporkan</h2>
                <p class="text-muted">
                    {{ $snapshot->percobaan->pertemuan->judul_pertemuan }} · {{ $snapshot->topik->nama_topik }} · Versi {{ $snapshot->versi_soal_snapshot }}
                </p>
                <p class="fw-semibold prewrap">{{ $snapshot->pertanyaan_snapshot }}</p>

                @if($snapshot->path_gambar_snapshot)
                    <p class="small text-muted">Referensi gambar: {{ $snapshot->path_gambar_snapshot }}</p>
                @endif

                <ul class="list-group mb-3">
                    @foreach($snapshot->opsi_snapshot as $key => $opsi)
                        @php($label = is_array($opsi) ? ($opsi['label_opsi'] ?? $opsi['label'] ?? $key) : $key)
                        <li class="list-group-item">
                            <strong>{{ $label }}.</strong> {{ is_array($opsi) ? ($opsi['isi_opsi'] ?? $opsi['isi'] ?? '[Opsi gambar]') : $opsi }}
                        </li>
                    @endforeach
                </ul>

                <p class="mb-1">
                    Kunci saat latihan: <strong>{{ $snapshot->jawaban_benar_snapshot }}</strong>
                    @if($snapshot->jawaban_benar_koreksi)
                        · Kunci koreksi: <strong>{{ $snapshot->jawaban_benar_koreksi }}</strong>
                    @endif
                </p>

                @if($snapshot->penjelasan_snapshot)
                    <p class="prewrap mb-0">{{ $snapshot->penjelasan_snapshot }}</p>
                @endif
            </div>
        </div>

        <div class="card">
            <div class="card-body">
                <h2 class="h5">Hasil pemeriksaan AI</h2>

                @forelse($laporan->pemeriksaan as $p)
                    <section class="border rounded p-3 mb-3">
                        <h3 class="h6">
                            Pemeriksaan {{ $p->pemeriksaan_ke }} · {{ ucfirst(str_replace('_', ' ', $p->status_pemeriksaan)) }}
                        </h3>

                        @if($p->hasil_pemeriksaan)
                            <p class="prewrap">{{ $p->hasil_pemeriksaan }}</p>
                        @else
                            <p class="text-muted">Hasil belum tersedia.</p>
                        @endif

                        @if($p->rekomendasi_ai)
                            <p class="prewrap"><strong>Rekomendasi AI:</strong> {{ $p->rekomendasi_ai }}</p>
                        @endif

                        @if($p->confidence_ai !== null)
                            <p class="small text-muted">Skor keyakinan AI: {{ $p->confidence_ai }}</p>
                        @endif

                        @if($p->usulan_revisi)
                            <details class="mb-2">
                                <summary>Usulan revisi soal</summary>
                                <pre class="prewrap bg-light p-2 rounded">{{ json_encode($p->usulan_revisi, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</pre>
                            </details>
                        @endif

                        @foreach($p->perubahan as $ubah)
                            <details class="mb-2">
                                <summary>Perubahan diterapkan: versi {{ $ubah->versi_sebelum }} → {{ $ubah->versi_sesudah }}</summary>
                                <p>{{ $ubah->alasan }}</p>
                                <pre class="prewrap bg-light p-2 rounded">{{ json_encode($ubah->data_sesudah, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</pre>
                            </details>
                        @endforeach

                        @if($p->diterapkan_pada)
                            <p class="small text-muted mb-0">Diterapkan {{ $p->diterapkan_pada->format('d/m/Y H:i') }}</p>
                        @endif
                    </section>
                @empty
                    <p class="text-muted mb-0">Belum ada hasil pemeriksaan yang tersimpan.</p>
                @endforelse
            </div>
        </div>
    </div>

    <div class="col-xl-5">
        <div class="card">
            <div class="card-body">
                <h2 class="h5">Informasi laporan</h2>
                <dl>
                    <dt>Pelapor</dt>
                    <dd>{{ $laporan->pelapor->user->nama }} · {{ $laporan->nrp_pelapor }}</dd>

                    <dt>Kategori</dt>
                    <dd>{{ ucfirst(str_replace('_', ' ', $laporan->kategori)) }}</dd>

                    <dt>Waktu laporan</dt>
                    <dd>{{ $laporan->created_at->format('d/m/Y H:i') }}</dd>

                    <dt>Alasan</dt>
                    <dd class="prewrap">{{ $laporan->alasan_laporan }}</dd>
                </dl>
            </div>
        </div>
    </div>
</div>
@endsection