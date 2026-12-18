@extends('layouts.index')

@section('title', 'Daftar Soal')

@section('ExtraCSS')
    <link rel="stylesheet" href="{{ asset('assets/css/admin/bank/topik.css') }}?v=2">
@endsection

@section('content')
    @php
        $materi = $topik->materi;
        $pertemuan = $materi->pertemuan;
        $nomorPertemuan = str_pad((string) $pertemuan->nomor_pertemuan, 2, '0', STR_PAD_LEFT);

        $pilihanStatus = [
            'draft' => 'Draf',
            'menunggu_validasi' => 'Menunggu validasi',
            'valid' => 'Siap pakai',
            'ditolak' => 'Ditolak',
            'nonaktif' => 'Nonaktif',
        ];

        $adaFilter = collect($filter)->filter(fn ($nilai) => filled($nilai))->isNotEmpty();
    @endphp

    <div class="bank-topik-page">
        <!-- Navigasi -->
        <div class="d-flex align-items-center gap-3 mb-3">
            <a class="bank-back" href="{{ route('bank.pertemuan', $pertemuan) }}"
                aria-label="Kembali ke daftar topik">
                <i class="ti ti-chevron-left" aria-hidden="true"></i>
            </a>
            <nav aria-label="Lokasi halaman">
                <ol class="breadcrumb small mb-0">
                    <li class="breadcrumb-item"><a href="{{ route('bank.index') }}">Bank Soal</a></li>
                    <li class="breadcrumb-item">
                        <a href="{{ route('bank.pertemuan', $pertemuan) }}">Pertemuan {{ $nomorPertemuan }}</a>
                    </li>
                    <li class="breadcrumb-item active" aria-current="page">Daftar soal</li>
                </ol>
            </nav>
        </div>

        <!-- Header Topik -->
        <header class="bank-topic-header mb-4">
            <div class="bank-topic-header-icon">
                <i class="ti ti-layers-subtract" aria-hidden="true"></i>
            </div>
            <div class="minw0">
                <div class="bank-topic-label mb-1">MANAJEMEN BANK SOAL</div>
                <h1 class="h3 fw-bold text-break mb-1">{{ $topik->nama_topik }}</h1>
                <p class="text-muted text-break mb-0">Materi: {{ $materi->judul_materi }}</p>
            </div>
        </header>

        <!-- Filter -->
        <section class="card bank-filter-card mb-4" aria-labelledby="judul-filter">
            <div class="card-body p-3 p-lg-4">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                    <h2 class="h6 fw-bold mb-0" id="judul-filter">
                        <i class="ti ti-filter me-1 text-primary" aria-hidden="true"></i> Filter soal
                    </h2>
                    @if ($adaFilter)
                        <a class="bank-reset" href="{{ route('bank.topik', $topik) }}">
                            <i class="ti ti-refresh me-1" aria-hidden="true"></i> Reset filter
                        </a>
                    @endif
                </div>

                <form class="bank-filter-grid" method="GET" action="{{ route('bank.topik', $topik) }}">
                    <div class="bank-filter-search">
                        <label class="form-label" for="q">Cari pertanyaan</label>
                        <div class="bank-search-input">
                            <i class="ti ti-search" aria-hidden="true"></i>
                            <input class="form-control" type="search" name="q" id="q"
                                placeholder="Cari pertanyaan atau konsep..."
                                value="{{ $filter['q'] ?? '' }}">
                        </div>
                    </div>

                    <div>
                        <label class="form-label" for="kesulitan">Kesulitan</label>
                        <select class="form-select" name="kesulitan" id="kesulitan">
                            <option value="">Semua tingkat</option>
                            @foreach (['mudah', 'sedang', 'sulit'] as $tingkat)
                                <option value="{{ $tingkat }}" @selected(($filter['kesulitan'] ?? '') === $tingkat)>
                                    {{ ucfirst($tingkat) }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="form-label" for="status">Status</label>
                        <select class="form-select" name="status" id="status">
                            <option value="">Semua status</option>
                            @foreach ($pilihanStatus as $id => $label)
                                <option value="{{ $id }}" @selected(($filter['status'] ?? '') === $id)>
                                    {{ $label }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="form-label" for="level">Level Bloom</label>
                        <select class="form-select" name="level" id="level">
                            <option value="">Semua</option>
                            @foreach (['C2', 'C3', 'C4'] as $level)
                                <option value="{{ $level }}" @selected(($filter['level'] ?? '') === $level)>
                                    {{ $level }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <button class="btn btn-primary bank-filter-submit" type="submit">Terapkan</button>
                </form>
            </div>
        </section>

        <!-- Tabel Soal -->
        <section class="card bank-question-card mb-0" aria-labelledby="judul-daftar-soal">
            <!-- <div class="bank-question-header">
                <div>
                    <h2 class="h5 fw-bold mb-1" id="judul-daftar-soal">Daftar soal</h2>
                    <p class="small text-muted mb-0">
                        {{ $daftar->total() }} {{ $adaFilter ? 'soal sesuai filter' : 'soal pada topik ini' }}
                    </p>
                </div>
            </div> -->

            <div class="table-responsive">
                <table class="table bank-question-table align-middle mb-0 {{ $daftar->isEmpty() ? 'is-empty' : '' }}" aria-labelledby="judul-daftar-soal">
                    <thead>
                        <tr>
                            <th scope="col" class="text-center">No.</th>
                            <th scope="col">Pertanyaan</th>
                            <th scope="col">Bloom</th>
                            <th scope="col">Kesulitan</th>
                            <th scope="col">Status</th>
                            <th scope="col" class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($daftar as $soal)
                            @php
                                $status = $soal->is_aktif ? $soal->status_validasi : 'nonaktif';
                                $warnaStatus = match ($status) {
                                    'valid' => 'is-ready',
                                    'menunggu_validasi' => 'is-waiting',
                                    'ditolak' => 'is-rejected',
                                    default => 'is-muted',
                                };
                                $kesulitan = $soal->tingkat_kesulitan;
                                $warnaKesulitan = match ($kesulitan) {
                                    'mudah' => 'is-easy',
                                    'sedang' => 'is-medium',
                                    'sulit' => 'is-hard',
                                    default => 'is-unknown',
                                };
                            @endphp
                            <tr>
                                <td class="text-center bank-question-number">
                                    {{ $daftar->firstItem() + $loop->index }}
                                </td>
                                <td class="bank-question-text">
                                    <a class="bank-question-link" href="{{ route('bank.show', $soal) }}">
                                        {{ \Illuminate\Support\Str::limit($soal->pertanyaan, 160) }}
                                    </a>
                                </td>
                                <td>
                                    <span class="bank-bloom">{{ $soal->level_kognitif ?? '—' }}</span>
                                </td>
                                <td>
                                    <span class="bank-difficulty {{ $warnaKesulitan }}">
                                        {{ $kesulitan ? ucfirst($kesulitan) : '—' }}
                                    </span>
                                </td>
                                <td>
                                    <span class="bank-status {{ $warnaStatus }}">
                                        {{ $pilihanStatus[$status] ?? ucfirst(str_replace('_', ' ', $status ?? '')) }}
                                    </span>
                                </td>
                                <td class="text-end">
                                    <div class="bank-question-actions">
                                        <a class="btn btn-sm btn-light" href="{{ route('bank.show', $soal) }}">
                                            <i class="ti ti-eye me-1" aria-hidden="true"></i> Detail
                                        </a>
                                        <a class="btn btn-sm btn-outline-primary" href="{{ route('bank.edit', $soal) }}">
                                            <i class="ti ti-edit me-1" aria-hidden="true"></i> Edit
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6">
                                    <div class="bank-question-empty">
                                        <div class="bank-empty-icon"><i class="ti ti-search" aria-hidden="true"></i></div>
                                        <h3 class="h6 fw-bold mb-1">{{ $adaFilter ? 'Soal tidak ditemukan' : 'Belum ada soal' }}</h3>
                                        <p class="small text-muted mb-0">
                                            {{ $adaFilter ? 'Coba ubah kata kunci atau filter pencarian.' : 'Bank soal untuk topik ini belum tersedia.' }}
                                        </p>
                                        @if ($adaFilter)
                                            <a class="btn btn-sm btn-outline-primary mt-3" href="{{ route('bank.topik', $topik) }}">
                                                Reset filter
                                            </a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($daftar->hasPages())
                <div class="bank-question-footer">
                    {{ $daftar->links('pagination::bootstrap-5') }}
                </div>
            @endif
        </section>
    </div>
@endsection
