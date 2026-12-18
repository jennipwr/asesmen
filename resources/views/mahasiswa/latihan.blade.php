@extends('layouts.index')

@section('title', 'Daftar Pertemuan')

@section('content')
    <header class="mb-4">
        <h1 class="h2 fw-bold mb-3">Daftar Pertemuan</h1>

        <nav aria-label="Lokasi halaman">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item">
                    <a href="{{ route('mahasiswa.dashboard') }}">Beranda</a>
                </li>
                <li class="breadcrumb-item active" aria-current="page">Pertemuan</li>
            </ol>
        </nav>
    </header>

    <div class="row row-cols-1 row-cols-md-2 row-cols-xl-3 g-3 g-xl-4">
        @forelse ($kartu as $item)
            @php
                $p = $item['pertemuan'];
                $nomor = str_pad((string) $item['nomor'], 2, '0', STR_PAD_LEFT);
                [$label, $warna, $keterangan] = match ($item['status']) {
                    'terkunci' => ['Terkunci', 'bg-light text-dark', 'Pertemuan belum terbuka.'],
                    'berjalan' => ['Belum selesai', 'bg-light-primary text-primary', 'Latihan masih dikerjakan.'],
                    'tuntas' => ['Tuntas', 'bg-light-success text-dark', 'Sudah memenuhi KKM.'],
                    'remedial' => ['Perlu remedial', 'bg-light-warning text-dark', 'Ada topik yang belum mencapai KKM.'],
                    'sementara' => ['Hasil sementara', 'bg-light-warning text-dark', 'Hasil latihan belum final.'],
                    'selesai' => ['Selesai', 'bg-light-success text-dark', 'Latihan sudah selesai.'],
                    default => ['Belum dikerjakan', 'bg-light-primary text-primary', 'Latihan bisa dimulai.'],
                };
            @endphp

            <div class="col" id="pertemuan-{{ $p->getKey() }}" style="scroll-margin-top: 5rem">
                <article class="card rounded-3 h-100 mb-0" style="min-height: 16rem">
                    <div class="card-body d-flex flex-column p-4 pb-0">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                            <span class="small text-uppercase text-muted fw-semibold">
                                Pertemuan {{ $nomor }}
                            </span>
                            <span class="badge rounded-pill px-3 py-2 {{ $warna }}">{{ $label }}</span>
                        </div>

                        <h2 class="h5 fw-bold text-break mb-4">{{ $p->judul_pertemuan }}</h2>

                        <div class="mt-auto pb-3">
                            <p class="text-muted mb-0">{{ $keterangan }}</p>
                            @if ($item['nilai'] !== null)
                                <p class="text-muted mb-0">Nilai terakhir: <strong>{{ $item['nilai'] }}%</strong></p>
                            @endif
                        </div>

                        @if ($item['terbuka'])
                            <a
                                class="d-flex justify-content-between align-items-center gap-2 border-top py-3 fw-semibold"
                                href="{{ route('latihan.detail', $p) }}"
                                aria-label="Lihat detail pertemuan {{ $nomor }}: {{ $p->judul_pertemuan }}"
                            >
                                Lihat detail
                                <i class="ti ti-chevron-right" aria-hidden="true"></i>
                            </a>
                        @else
                            <div class="d-flex justify-content-between align-items-center gap-2 border-top py-3 text-muted">
                                <span class="fw-semibold">Belum dapat diakses</span>
                                <i class="ti ti-lock" aria-hidden="true"></i>
                            </div>
                        @endif
                    </div>
                </article>
            </div>
        @empty
            <div class="col-12">
                <div class="alert alert-info mb-0">Belum ada pertemuan yang diterbitkan.</div>
            </div>
        @endforelse
    </div>
@endsection
