@extends('layouts.index')

@section('title', 'Riwayat Hasil Latihan')

@section('content')
    @php
        $formatNilai = fn ($nilai) => $nilai === null
            ? '—'
            : rtrim(rtrim(number_format((float) $nilai, 2, ',', '.'), '0'), ',') . '%';
    @endphp

    <div class="history-page">
        {{-- HEADER HALAMAN --}}
        <header class="mb-4">
            <h1 class="h2 fw-bold mb-2">Riwayat Hasil Latihan</h1>
            <p class="text-muted mb-2">Lihat semua percobaan atau filter berdasarkan pertemuan.</p>

            <nav aria-label="Lokasi halaman">
                <ol class="breadcrumb mb-0">
                    <li class="breadcrumb-item">
                        <a href="{{ route('mahasiswa.dashboard') }}">Beranda</a>
                    </li>
                    <li class="breadcrumb-item active" aria-current="page">Riwayat Hasil</li>
                </ol>
            </nav>
        </header>

        <section class="card history-card mb-0" aria-label="Riwayat latihan">
            <div class="card-body p-3 p-md-4 p-xl-5">
                {{-- FILTER RIWAYAT --}}
                <form method="GET" action="{{ route('latihan.riwayat') }}" class="row g-3 align-items-end mb-4">
                    <div class="col-md-5 col-xl-4">
                        <label for="filter-pertemuan" class="filter-label form-label">Pilih pertemuan</label>
                        <select class="form-select" name="pertemuan" id="filter-pertemuan">
                            <option value="semua" @selected($pertemuanId === 'semua')>Semua pertemuan</option>
                            @foreach ($daftarPertemuan as $item)
                                <option value="{{ $item->id_pertemuan }}" @selected((string) $item->id_pertemuan === (string) $pertemuanId)>
                                    Pertemuan {{ str_pad((string) $item->nomor_pertemuan, 2, '0', STR_PAD_LEFT) }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-5 col-xl-4">
                        <label for="filter-jenis" class="filter-label form-label">Jenis latihan</label>
                        <select class="form-select" name="jenis" id="filter-jenis">
                            <option value="semua" @selected($jenis === 'semua')>Semua</option>
                            <option value="awal" @selected($jenis === 'awal')>Awal</option>
                            <option value="remedial" @selected($jenis === 'remedial')>Remedial</option>
                            <option value="penguatan" @selected($jenis === 'penguatan')>Penguatan</option>
                        </select>
                    </div>

                    <div class="col-md-2 col-xl-4 d-grid d-xl-flex justify-content-xl-end">
                        <button type="submit" class="btn btn-primary filter-button">Tampilkan</button>
                    </div>
                </form>

                {{-- JUDUL TABEL --}}
                <div class="mb-3">
                    <h2 class="h5 fw-bold mb-1">
                        @if ($pertemuanAktif)
                            Riwayat Pertemuan {{ str_pad((string) $pertemuanAktif->nomor_pertemuan, 2, '0', STR_PAD_LEFT) }}
                        @else
                            Riwayat Semua Pertemuan
                        @endif
                    </h2>

                    <p class="text-muted small mb-0">
                        @if ($pertemuanAktif)
                            {{ $pertemuanAktif->judul_pertemuan }} &middot;
                        @endif
                        {{ $riwayat->total() }} percobaan tersimpan
                    </p>
                </div>

                {{-- TABEL RIWAYAT --}}
                <div class="table-responsive">
                    <table class="table table-hover align-middle history-table mb-0">
                        <thead>
                            <tr>
                                @if (! $pertemuanAktif)
                                    <th scope="col">Pertemuan</th>
                                @endif
                                <th scope="col">Percobaan</th>
                                <th scope="col">Tanggal</th>
                                <th scope="col">Nilai</th>
                                <th scope="col" class="text-center">Topik tuntas</th>
                                <th scope="col" class="text-center">Status hasil</th>
                                <th scope="col" class="text-center">Aksi</th>
                            </tr>
                        </thead>

                        <tbody>
                            @forelse ($riwayat as $percobaan)
                                @php
                                    $sumber = $percobaan->sumber;

                                    // Tentukan remedial/penguatan dari hasil percobaan sebelumnya.
                                    $sumberBelumTuntas = $sumber?->hasilTopik->contains(
                                        fn ($h) => $h->persentase === null || $h->persentase < $sumber->batas_penguasaan_snapshot
                                    ) ?? false;

                                    $jenisLatihan = match (true) {
                                        $percobaan->tipe_percobaan === 'awal' => 'Awal',
                                        $sumber === null || $sumber->hasilTopik->isEmpty() => 'Adaptif',
                                        $sumberBelumTuntas => 'Remedial',
                                        default => 'Penguatan',
                                    };

                                    $selesai = $percobaan->status_percobaan === 'selesai';
                                    $jumlahTopik = $percobaan->hasilTopik->count();
                                    $topikTuntas = $percobaan->hasilTopik
                                        ->filter(fn ($h) => $h->persentase !== null && $h->persentase >= $percobaan->batas_penguasaan_snapshot)
                                        ->count();
                                @endphp

                                <tr>
                                    @if (! $pertemuanAktif)
                                        <td class="text-nowrap">
                                            Pertemuan {{ str_pad((string) $percobaan->pertemuan?->nomor_pertemuan, 2, '0', STR_PAD_LEFT) }}
                                        </td>
                                    @endif

                                    <td class="fw-semibold text-dark text-nowrap">
                                        {{ $jenisLatihan }} &middot; #{{ $percobaan->percobaan_ke }}
                                    </td>

                                    <td class="text-muted text-nowrap">
                                        {{ ($percobaan->waktu_selesai ?? $percobaan->waktu_mulai)?->locale('id')->translatedFormat('d M Y') ?? '—' }}
                                    </td>

                                    <td class="fw-bold text-dark text-nowrap">
                                        {{ $selesai ? $formatNilai($percobaan->nilai_akhir) : '—' }}
                                    </td>

                                    <td class="text-center text-nowrap">
                                        {{ $selesai ? "$topikTuntas/$jumlahTopik" : '—' }}
                                    </td>

                                    <td class="text-center">
                                        @if ($selesai)
                                            @if ($percobaan->status_hasil === 'sementara')
                                                <span class="history-badge history-temporary">Sementara</span>
                                            @else
                                                <span class="history-badge history-final">Final</span>
                                            @endif
                                        @elseif ($percobaan->status_percobaan === 'dikerjakan')
                                            <span class="history-badge history-progress">Berjalan</span>
                                        @else
                                            <span class="history-badge history-canceled">Dibatalkan</span>
                                        @endif
                                    </td>

                                    <td class="text-center text-nowrap">
                                        @if ($selesai)
                                            <a class="fw-semibold text-primary" href="{{ route('latihan.hasil', $percobaan) }}">Lihat</a>
                                        @elseif ($percobaan->status_percobaan === 'dikerjakan')
                                            <a class="fw-semibold text-primary" href="{{ route('latihan.kerjakan', $percobaan) }}">Lanjutkan</a>
                                        @else
                                            <span class="text-muted">—</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="{{ $pertemuanAktif ? 6 : 7 }}" class="text-center text-muted py-5">
                                        Tidak ada riwayat yang sesuai dengan filter.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                {{-- PAGINATION --}}
                @if ($riwayat->hasPages())
                    <div class="mt-4">
                        {{ $riwayat->links() }}
                    </div>
                @endif

                {{-- CATATAN RIWAYAT --}}
                <div class="history-note small text-muted p-3 mt-4">
                    Riwayat menampilkan nilai, penguasaan per topik, serta rincian jawaban pada setiap percobaan.
                    Jika ada soal yang dilaporkan, hasil dapat ditinjau kembali tanpa menghapus riwayat latihan.
                </div>
            </div>
        </section>
    </div>
@endsection

@section('ExtraCSS')
<style>
    .history-page .history-card {
        border-radius: 16px;
    }

    .history-page .filter-label {
        font-size: .82rem;
        font-weight: 600;
        color: #5a6a85;
    }

    .history-page .form-select {
        min-height: 44px;
        border-radius: 9px;
    }

    .history-page .filter-button {
        min-height: 44px;
        min-width: 150px;
        border-radius: 9px;
    }

    .history-page .history-table {
        min-width: 730px;
    }

    .history-page .history-table thead th {
        padding: 14px 18px;
        font-size: .82rem;
        font-weight: 600;
        color: var(--bs-secondary-color, #6c757d);
        background: var(--bs-light, #f6f8fb);
        border-bottom: 0;
        white-space: nowrap;
    }

    .history-page .history-table thead th:first-child {
        border-radius: 9px 0 0 9px;
    }

    .history-page .history-table thead th:last-child {
        border-radius: 0 9px 9px 0;
    }

    .history-page .history-table tbody td {
        padding: 19px 18px;
        border-color: var(--bs-border-color, #e9eef6);
    }

    .history-page .history-badge {
        display: inline-block;
        min-width: 98px;
        padding: 6px 12px;
        border-radius: 99px;
        text-align: center;
        font-size: .78rem;
        font-weight: 600;
    }

    .history-page .history-final {
        color: var(--bs-success, #13deb9);
        background: rgba(var(--bs-success-rgb, 19, 222, 185), .12);
    }

    .history-page .history-temporary {
        color: #a56b12;
        background: #fff2d9;
    }

    .history-page .history-progress {
        color: var(--bs-primary, #5d87ff);
        background: rgba(var(--bs-primary-rgb, 93, 135, 255), .12);
    }

    .history-page .history-canceled {
        color: var(--bs-secondary-color, #6c757d);
        background: var(--bs-light, #f6f8fb);
    }

    .history-page .history-note {
        background: var(--bs-light, #f6f8fb);
        border-radius: 9px;
    }

    @media (max-width: 767.98px) {
        .history-page .filter-button {
            width: 100%;
        }

        .history-page .history-table tbody td {
            padding: 14px 12px;
        }
    }
</style>
@endsection