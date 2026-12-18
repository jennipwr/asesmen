@extends('layouts.index')
@section('title', 'Riwayat Mahasiswa')

@section('content')
    @php
        $nama = $mahasiswa->user?->nama ?? 'Mahasiswa';
        $formatNilai = fn ($nilai) => $nilai === null ? '—' : rtrim(rtrim(number_format($nilai, 2, ',', '.'), '0'), ',') . '%';
        $kartuStatistik = [
            ['books', 'Pertemuan tuntas', $statistik['tuntas'] . '/' . $statistik['pertemuan'], 'Berdasarkan progres pertemuan terbit'],
            ['clipboard-check', 'Latihan selesai', $statistik['selesai'], 'Termasuk latihan ulang'],
            ['chart-bar', 'Rata-rata nilai terakhir', $formatNilai($statistik['rata_rata']),
                'Dari ' . $statistik['jumlah_nilai'] . ' hasil terakhir yang final (per pertemuan terbit)'],
        ];

        $statusPertemuan = [
            'terkunci' => ['Terkunci', 'muted'],
            'belum_mulai' => ['Belum mulai', 'muted'],
            'berjalan' => ['Berjalan', 'biru'],
            'remedial' => ['Perlu remedial', 'warning'],
            'sementara' => ['Hasil sementara', 'warning'],
            'tuntas' => ['Tuntas', 'success'],
            'selesai' => ['Belum tuntas', 'warning'],
            'tidak_terbit' => ['Tidak terbit', 'muted'],
        ];

        $buka = $daftar->firstWhere('status', 'berjalan')
            ?? $daftar->filter(fn ($item) => $item['terakhir'])->sortByDesc('terakhir.waktu_selesai')->first();
        $idBuka = request('pertemuan') ?? ($buka['pertemuan']->id_pertemuan ?? null);
    @endphp

    <div class="riwayat-page">
        <div class="d-flex align-items-center gap-3 mb-3">
            <a class="riwayat-back" href="{{ route('riwayat.index') }}" aria-label="Kembali ke riwayat pengerjaan">
                <i class="ti ti-chevron-left"></i>
            </a>
            <nav aria-label="Lokasi halaman">
                <ol class="breadcrumb small mb-0">
                    <li class="breadcrumb-item"><a href="{{ route('riwayat.index') }}">Riwayat Pengerjaan</a></li>
                    <li class="breadcrumb-item active" aria-current="page">{{ $nama }}</li>
                </ol>
            </nav>
        </div>

        <div class="d-flex align-items-center gap-3 mb-4">
            <span class="avatar-inisial riwayat-profile">{{ mb_strtoupper(mb_substr($nama, 0, 1)) }}</span>
            <div class="minw0">
                <h1 class="h3 mb-1 text-break">{{ $nama }}</h1>
                <p class="text-muted mb-0">{{ $mahasiswa->nrp }} @if ($mahasiswa->angkatan) · Angkatan {{ $mahasiswa->angkatan }} @endif</p>
            </div>
        </div>

        @include('admin.riwayat._statistik')

        <div class="mb-3">
            <h2 class="h5 mb-1">Perkembangan per Pertemuan</h2>
            <p class="text-muted small mb-0">Buka pertemuan untuk melihat seluruh percobaan latihan.</p>
        </div>

        <div class="d-grid gap-3">
            @forelse ($daftar as $item)
                @php
                    $pertemuan = $item['pertemuan'];
                    $status = $statusPertemuan[$item['status']] ?? ['Belum mulai', 'muted'];
                    $terakhir = $item['terakhir'];
                @endphp

                <details class="card riwayat-pertemuan mb-0" id="pertemuan-{{ $pertemuan->getKey() }}"
                    @if ((string) $idBuka === (string) $pertemuan->getKey()) open @endif>
                    <summary class="riwayat-pertemuan-head">
                        <span class="riwayat-nomor">{{ str_pad((string) $item['nomor'], 2, '0', STR_PAD_LEFT) }}</span>
                        <span class="riwayat-pertemuan-nama minw0">
                            <span class="fw-semibold d-block text-break">{{ $pertemuan->judul_pertemuan }}</span>
                            <small class="text-muted">{{ $item['selesai'] }} latihan selesai · {{ $item['percobaan']->count() }} percobaan</small>
                        </span>
                        <span class="riwayat-pertemuan-nilai">
                            <small class="text-muted d-block">Nilai terakhir</small>
                            <strong>{{ $formatNilai($terakhir?->nilai_akhir) }}</strong>
                        </span>
                        <span class="riwayat-pill riwayat-{{ $status[1] }}">{{ $status[0] }}</span>
                        <i class="ti ti-chevron-down riwayat-chevron" aria-hidden="true"></i>
                    </summary>

                    <div class="riwayat-pertemuan-body">
                        @if ($item['percobaan']->isNotEmpty())
                            <div class="table-responsive">
                                <table class="table table-hover table-stack align-middle mb-0" aria-label="Percobaan pertemuan {{ $item['nomor'] }}">
                                    <thead>
                                        <tr>
                                            <th>No.</th>
                                            <th>Jenis latihan</th>
                                            <th>Tanggal</th>
                                            <th>Nilai</th>
                                            <th>Topik tuntas</th>
                                            <th>Hasil</th>
                                            <th class="text-end">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($item['percobaan'] as $baris)
                                            @php $p = $baris['percobaan']; @endphp
                                            <tr>
                                                <td data-label="Percobaan">#{{ $p->percobaan_ke }}</td>
                                                <td class="fw-semibold" data-label="Jenis">{{ $baris['jenis'] }}</td>
                                                <td class="text-nowrap" data-label="Tanggal">
                                                    {{ ($p->waktu_selesai ?? $p->waktu_mulai)?->locale('id')->translatedFormat('d M Y') ?? '—' }}
                                                </td>
                                                <td class="fw-semibold" data-label="Nilai">{{ $baris['selesai'] ? $formatNilai($p->nilai_akhir) : '—' }}</td>
                                                <td data-label="Topik tuntas">
                                                    {{ $baris['selesai'] && $baris['total_topik'] ? $baris['topik_tuntas'] . '/' . $baris['total_topik'] : '—' }}
                                                </td>
                                                <td data-label="Hasil">
                                                    <span class="riwayat-pill riwayat-{{ $baris['warna'] }}">{{ $baris['status'] }}</span>
                                                </td>
                                                <td class="text-end">
                                                    @if ($baris['selesai'])
                                                        <a class="btn btn-sm btn-outline-primary" href="{{ route('riwayat.hasil', [$mahasiswa, $p]) }}">Detail</a>
                                                    @else
                                                        <span class="text-muted">—</span>
                                                    @endif
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @else
                            <p class="text-muted small mb-0">Belum ada percobaan pada pertemuan ini.</p>
                        @endif
                    </div>
                </details>
            @empty
                <div class="card mb-0">
                    <div class="card-body riwayat-empty">
                        <i class="ti ti-books"></i>
                        <h3 class="h6 mb-1">Belum ada pertemuan</h3>
                        <p class="text-muted mb-0">Pertemuan yang terbit dan riwayat latihan akan muncul di sini.</p>
                    </div>
                </div>
            @endforelse
        </div>
    </div>
@endsection

@section('ExtraCSS')
    <link rel="stylesheet" href="{{ asset('assets/css/admin/riwayat.css') }}">
@endsection
