@extends('layouts.index')

@section('title', 'Laporan Soal')

@section('content')
<h1 class="h3 mb-1">Laporan Soal</h1>
<p class="text-muted">Lihat laporan mahasiswa dan hasil pemeriksaan yang telah dikirim oleh AI.</p>

<div class="row g-3 mb-4">
    @foreach($ringkasan as $label => $jumlah)
        <div class="col-md-4">
            <div class="card h-100 mb-0">
                <div class="card-body">
                    <div class="text-muted">{{ $label }}</div>
                    <div class="fs-7 fw-semibold">{{ $jumlah }}</div>
                </div>
            </div>
        </div>
    @endforeach
</div>

<div class="card">
    <div class="card-body">
        <form method="GET" class="d-flex gap-2 mb-3" role="search">
            <input
                class="form-control"
                name="q"
                value="{{ $q }}"
                placeholder="Cari soal, kategori, atau NRP"
                aria-label="Cari laporan"
            >
            <button class="btn btn-outline-primary">Cari</button>
        </form>

        <div class="table-responsive">
            <table class="table align-middle">
                <thead>
                    <tr>
                        <th>Soal</th>
                        <th>Pelapor</th>
                        <th>Kategori</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($daftar as $l)
                        <tr>
                            <td>
                                {{ \Illuminate\Support\Str::limit($l->soalPercobaan->pertanyaan_snapshot, 120) }}
                                <div class="small text-muted">{{ $l->created_at->format('d/m/Y H:i') }}</div>
                            </td>
                            <td>
                                {{ $l->pelapor->user->nama }}
                                <div class="small text-muted">{{ $l->nrp_pelapor }}</div>
                            </td>
                            <td>{{ ucfirst(str_replace('_', ' ', $l->kategori)) }}</td>
                            <td>
                                <span class="badge bg-light-primary text-primary">
                                    {{ $l->status_laporan === 'menunggu_admin' ? 'Hasil tersedia' : ucfirst(str_replace('_', ' ', $l->status_laporan)) }}
                                </span>
                            </td>
                            <td>
                                <a class="btn btn-sm btn-outline-primary text-nowrap" href="{{ route('laporan.show', $l) }}">
                                    Lihat detail
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-muted">Tidak ada laporan yang ditemukan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $daftar->links() }}
    </div>
</div>
@endsection