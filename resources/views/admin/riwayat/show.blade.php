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

        $persen = $statistik['pertemuan'] ? 100 * $statistik['tuntas'] / $statistik['pertemuan'] : 0;
    @endphp

    <div class="riwayat-page riwayat-mahasiswa">
        <div class="d-flex align-items-center gap-3 mb-4">
            <a class="riwayat-back" href="{{ route('riwayat.index') }}" aria-label="Kembali">
                <i class="ti ti-chevron-left"></i>
            </a>
            <div>
                <div class="rm-label">MONITORING PEMBELAJARAN</div>
                <h1 class="rm-title mb-0">Riwayat Mahasiswa</h1>
            </div>
        </div>

        <section class="rm-profile mb-4">
            <div class="rm-identity">
                <span class="avatar-inisial rm-avatar">{{ mb_strtoupper(mb_substr($nama, 0, 1)) }}</span>
                <div>
                    <div class="rm-label">PROFIL MAHASISWA</div>
                    <h2>{{ $nama }}</h2>
                    <span class="text-muted">{{ $mahasiswa->nrp }} @if ($mahasiswa->angkatan) · Angkatan {{ $mahasiswa->angkatan }} @endif</span>
                </div>
            </div>
            <div class="rm-completion">
                <div class="text-muted">Ketuntasan pembelajaran</div>
                <div class="d-flex align-items-center justify-content-between gap-2 my-2">
                    <strong>{{ number_format($persen, 1, ',', '.') }}%</strong>
                    <small>{{ $statistik['tuntas'] }} dari {{ $statistik['pertemuan'] }} pertemuan</small>
                </div>
                <progress class="riwayat-meter" max="100" value="{{ $persen }}" aria-label="Ketuntasan pembelajaran"></progress>
            </div>
        </section>

        <div class="row g-3 mb-4">
            @foreach ($kartuStatistik as $kartu)
                <div class="col-md-4">
                    <div class="rm-stat h-100">
                        <span class="rm-stat-icon rm-color-{{ $loop->index }}"><i class="ti ti-{{ $kartu[0] }}"></i></span>
                        <div>
                            <div class="text-muted">{{ $kartu[1] }}</div>
                            <strong>{{ $kartu[2] }}</strong>
                            <small class="text-muted d-block">{{ $kartu[3] }}</small>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <section class="card rm-table-card">
            <div class="card-body">
                <div class="d-flex align-items-center gap-3 mb-4">
                    <span class="rm-stat-icon rm-color-0"><i class="ti ti-chart-line"></i></span>
                    <div>
                        <h2 class="h5 mb-1">Perkembangan per Pertemuan</h2>
                        <p class="text-muted small mb-0">Pantau penguasaan topik dan aktivitas belajar mahasiswa.</p>
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table align-middle rm-table mb-0">
                        <thead><tr>
                            <th>Pertemuan</th>
                            <th>Penguasaan topik</th>
                            <th>Latihan selesai</th>
                            <th>Nilai terakhir</th>
                            <th>Status</th>
                            <th>Aktivitas latihan terakhir</th>
                            <th>Aksi</th>
                        </tr></thead>
                        <tbody>
                            @forelse ($daftar as $item)
                                @php
                                    $pertemuan = $item['pertemuan'];
                                    $status = $statusPertemuan[$item['status']] ?? ['Belum mulai', 'muted'];
                                    $terakhir = $item['terakhir'];
                                    $progres = $item['total_topik'] ? 100 * $item['topik_tuntas'] / $item['total_topik'] : 0;
                                    $aktivitas = $item['aktivitas_terakhir'];
                                @endphp
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <span class="riwayat-nomor">{{ str_pad((string) $item['nomor'], 2, '0', STR_PAD_LEFT) }}</span>
                                            <span class="fw-semibold">{{ $pertemuan->judul_pertemuan }}</span>
                                        </div>
                                    </td>
                                    <td class="rm-progress-cell">
                                        <div class="d-flex justify-content-between gap-2 small mb-2">
                                            <span>{{ $item['topik_tuntas'] }}/{{ $item['total_topik'] }} topik</span>
                                            <span class="text-muted">{{ round($progres) }}%</span>
                                        </div>
                                        <progress class="riwayat-meter {{ $progres === 100.0 ? 'meter-success' : '' }}" max="100" value="{{ $progres }}" aria-label="Penguasaan topik"></progress>
                                    </td>
                                    <td class="text-center">{{ $item['selesai'] }}</td>
                                    <td class="text-nowrap fw-semibold">{{ $formatNilai($terakhir?->nilai_akhir) }}</td>
                                    <td><span class="riwayat-pill riwayat-{{ $status[1] }}">{{ $status[0] }}</span></td>
                                    <td class="text-nowrap">
                                        @if ($aktivitas)
                                            {{ $aktivitas->copy()->timezone('Asia/Jakarta')->locale('id')->translatedFormat('d M Y') }}
                                            <small class="d-block text-muted">{{ $aktivitas->copy()->timezone('Asia/Jakarta')->format('H.i') }} WIB</small>
                                        @else
                                            <span class="text-muted">Belum ada latihan</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if ($item['percobaan']->isNotEmpty())
                                            <a class="btn btn-sm btn-outline-primary text-nowrap" href="{{ route('riwayat.pertemuan', [$mahasiswa, $pertemuan]) }}">Lihat riwayat <i class="ti ti-chevron-right"></i></a>
                                        @else
                                            <span class="text-muted">—</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="7" class="text-center text-muted py-4">Belum ada pertemuan.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </section>

    </div>
@endsection

@section('ExtraCSS')
    <link rel="stylesheet" href="{{ asset('assets/css/admin/riwayat.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/admin/riwayat-mahasiswa.css') }}">
@endsection
