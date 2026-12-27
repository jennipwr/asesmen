@extends('layouts.index')

@section('title', 'Daftar Soal')

@section('ExtraCSS')
    <link rel="stylesheet" href="{{ asset('assets/css/admin/bank/header.css') }}?v=1">
    <link rel="stylesheet" href="{{ asset('assets/css/admin/bank/daftar-soal.css') }}?v=2">
@endsection

@section('content')
    @php
        $nomor = str_pad((string) $pertemuan->nomor_pertemuan, 2, '0', STR_PAD_LEFT);
        $url = route('bank.pertemuan', $pertemuan);
        $statusLabels = ['draft' => 'Draf', 'menunggu_validasi' => 'Menunggu validasi', 'valid' => 'Siap pakai', 'ditolak' => 'Ditolak', 'karantina' => 'Karantina', 'nonaktif' => 'Nonaktif'];
        $trees = [];
        $jumlahSubtopik = 0;
        foreach ($topik as $item) {
            $nodes = [];
            foreach (collect($item->subtopik_json)->filter(fn ($path) => is_string($path)) as $path) {
                $branch = &$nodes;
                foreach (array_filter(array_map('trim', explode(' > ', $path))) as $part) {
                    $branch[$part] ??= [];
                    $branch = &$branch[$part];
                }
                unset($branch);
            }
            $trees[$item->id_topik] = $nodes;
            $jumlahSubtopik += count($nodes);
        }
        $filterNavigasi = collect($filter)->except(['topik', 'subtopik'])->filter(fn ($value) => filled($value))->all();
    @endphp

    <div class="bank-unified">
        <div class="bu-heading mb-4">
            <a class="bu-back" href="{{ route('bank.index') }}" aria-label="Kembali ke Bank Soal">
                <i class="ti ti-chevron-left" aria-hidden="true"></i>
            </a>
            <div>
                <div class="bank-list-eyebrow mb-2">MANAJEMEN PEMBELAJARAN</div>
                <h1 class="bu-title">Daftar Soal</h1>
            </div>
        </div>
        <header class="bank-list-hero mb-4">
            <div class="bank-list-hero-copy">
                <div class="bank-list-eyebrow">BANK SOAL · PERTEMUAN {{ $nomor }}</div>
                <h1>{{ $pertemuan->judul_pertemuan }}</h1>
                <p>Telusuri dan kelola soal berdasarkan topik dan subtopik pembelajaran.</p>
            </div>
        <svg class="bank-list-art" viewBox="0 0 235 160" fill="none" aria-hidden="true" focusable="false">
            <g transform="rotate(-9 94 78)">
                <rect x="37" y="13" width="112" height="134" rx="14" fill="white" stroke="#D5E0F4" />
                <rect x="53" y="30" width="43" height="43" rx="10" fill="#E8EFFD" />
                <rect x="63" y="36" width="25" height="31" rx="4" fill="#416BE0" />
                <path d="M69 44H71 M75 44H82 M69 51H71 M75 51H82 M69 58H71 M75 58H82" stroke="white" stroke-width="2" stroke-linecap="round" />
                <rect x="53" y="85" width="78" height="6" rx="3" fill="#DCE5F7" />
                <rect x="53" y="99" width="62" height="6" rx="3" fill="#E5EBF8" />
                <rect x="53" y="113" width="72" height="6" rx="3" fill="#E5EBF8" />
            </g>
            <g transform="rotate(8 160 105)">
                <rect x="105" y="72" width="108" height="70" rx="12" fill="white" stroke="#D5E0F4" />
                <rect x="120" y="84" width="12" height="12" rx="3" fill="#DCE5F7" />
                <rect x="120" y="101" width="12" height="12" rx="3" fill="#416BE0" />
                <rect x="120" y="118" width="12" height="12" rx="3" fill="#DCE5F7" />
                <path d="M123 107L126 110L130 104" stroke="white" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                <rect x="141" y="88" width="55" height="5" rx="2.5" fill="#C5D1EC" />
                <rect x="141" y="105" width="48" height="5" rx="2.5" fill="#C5D1EC" />
                <rect x="141" y="122" width="40" height="5" rx="2.5" fill="#C5D1EC" />
            </g>
        </svg>
        </header>
        <div class="row row-cols-1 row-cols-sm-3 g-3 mb-4">
            @foreach ([['Total topik', $topik->count(), 'ti-layers-subtract', 'blue'], ['Total subtopik', $jumlahSubtopik, 'ti-list-details', 'purple'], ['Soal siap pakai', $topik->sum('siap_count'), 'ti-clipboard-check', 'green']] as [$label, $jumlah, $icon, $warna])
                <div class="col">
                    <div class="bu-stat">
                        <span class="bu-stat-icon {{ $warna }}"><i class="ti {{ $icon }}" aria-hidden="true"></i></span>
                        <div><div class="text-muted small">{{ $label }}</div><strong>{{ $jumlah }}</strong></div>
                    </div>
                </div>
            @endforeach
        </div>
        <section class="bu-panel">
            <div class="bu-panel-head">
                <div>
                    <h2>Daftar soal</h2>
                    <p>{{ $topik->sum('soal_count') }} soal dalam pertemuan ini</p>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    @foreach ($pertemuan->materi as $materi)
                        <a class="btn btn-outline-primary btn-sm" href="{{ route('materi.show', $materi) }}" title="{{ $materi->judul_materi }}">Lihat materi <i class="ti ti-external-link"></i></a>
                    @endforeach
                </div>
            </div>
            <div class="bu-layout">
                <aside class="bu-tree">
                    <h3>Topik pembelajaran</h3>
                    <a class="bu-all {{ empty($filter['topik']) ? 'selected' : '' }}" href="{{ route('bank.pertemuan', array_merge(['pertemuan' => $pertemuan], $filterNavigasi)) }}">
                        Semua soal <span>{{ $topik->sum('soal_count') }}</span>
                    </a>
                    @foreach ($topik as $item)
                        <details class="bu-topic" @if ((int) ($filter['topik'] ?? 0) === $item->id_topik || ($loop->first && empty($filter['topik']))) open @endif>
                            <summary><i class="ti ti-chevron-right"></i><span>{{ $item->nama_topik }}</span><small>{{ $item->soal_count }}</small></summary>
                            <a class="bu-node {{ (int) ($filter['topik'] ?? 0) === $item->id_topik && empty($filter['subtopik']) ? 'selected' : '' }}" href="{{ route('bank.pertemuan', array_merge(['pertemuan' => $pertemuan, 'topik' => $item->id_topik], $filterNavigasi)) }}">Semua soal topik ini</a>
                            @include('admin.bank._daftar-tree', ['nodes' => $trees[$item->id_topik], 'prefix' => '', 'item' => $item])
                        </details>
                    @endforeach
                </aside>
                <div class="bu-results">
                    <form method="GET" action="{{ $url }}" class="bu-filter">
                        <input type="hidden" name="topik" value="{{ $filter['topik'] ?? '' }}">
                        <input type="hidden" name="subtopik" value="{{ $filter['subtopik'] ?? '' }}">
                        <div class="bu-search"><i class="ti ti-search"></i><input class="form-control" name="q" type="search" maxlength="200" placeholder="Cari teks soal atau kode soal..." aria-label="Cari soal" value="{{ $filter['q'] ?? '' }}"></div>
                        <select class="form-select" name="level" aria-label="Level Bloom">
                            <option value="">Semua level Bloom</option>
                            @foreach (['C1', 'C2', 'C3', 'C4', 'C5', 'C6'] as $level)
                                <option value="{{ $level }}" @selected(($filter['level'] ?? '') === $level)>{{ $level }}</option>
                            @endforeach
                        </select>
                        <select class="form-select" name="status" aria-label="Status soal">
                            <option value="">Semua status</option>
                            @foreach ($statusLabels as $key => $label)
                                <option value="{{ $key }}" @selected(($filter['status'] ?? '') === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                        <div class="bu-filter-actions">
                            <button class="btn btn-primary" type="submit">Cari</button>
                            <a class="btn bu-reset" href="{{ $url }}" title="Reset filter" aria-label="Reset filter">
                                <i class="ti ti-refresh" aria-hidden="true"></i>
                            </a>
                        </div>
                    </form>
                    <div class="table-responsive">
                        <table class="table bu-table align-middle mb-0">
                            <thead><tr><th>Soal dan cakupan materi</th><th>Bloom</th><th>Status</th><th>Aksi</th></tr></thead>
                            <tbody>
                                @forelse ($daftar as $soal)
                                    @php
                                        $status = $soal->dikarantina ? 'karantina' : ($soal->is_aktif ? $soal->status_validasi : 'nonaktif');
                                        $kode = 'S-' . $nomor . '-' . str_pad((string) $soal->getKey(), 3, '0', STR_PAD_LEFT);
                                    @endphp
                                    <tr>
                                        <td>
                                            <div class="bu-code">{{ $kode }} · {{ ucfirst(str_replace('_', ' ', $soal->tipe_soal ?? '')) }}</div>
                                            <a class="bu-question" href="{{ route('bank.show', $soal) }}">{{ \Illuminate\Support\Str::limit($soal->pertanyaan, 220) }}</a>
                                            <div class="bu-scope">{{ $soal->topik->nama_topik }}</div>
                                            <div class="bu-sub">{{ $soal->subtopik ?: '—' }}</div>
                                        </td>
                                        <td><span class="bu-bloom">{{ $soal->level_kognitif ?? '—' }}</span></td>
                                        <td><span class="bu-status {{ $status }}">{{ $statusLabels[$status] ?? $status }}</span></td>
                                        <td><a class="bu-eye" href="{{ route('bank.show', $soal) }}" aria-label="Lihat soal {{ $kode }}" title="Lihat soal"><i class="ti ti-eye"></i></a></td>
                                    </tr>
                                @empty
                                    <tr><td colspan="4" class="text-center text-muted py-5">Tidak ada soal yang sesuai.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    <div class="bu-pagination">{{ $daftar->links() }}</div>
                </div>
            </div>
        </section>
    </div>
@endsection
