@extends('layouts.index')
@section('title', 'Detail Hasil Pengerjaan')

@section('content')
    @php
        $nama = $mahasiswa->user?->nama ?? 'Mahasiswa';
        $pertemuan = $percobaan->pertemuan;
        $nomor = str_pad((string) $pertemuan->nomor_pertemuan, 2, '0', STR_PAD_LEFT);
        $formatNilai = fn ($nilai) => $nilai === null ? '—' : rtrim(rtrim(number_format($nilai, 2, ',', '.'), '0'), ',') . '%';
        $formatPoin = fn ($nilai) => $nilai === null ? '—' : ($nilai > 0 ? '+' : '') . $nilai;
        $dinilai = $percobaan->jumlah_benar + $percobaan->jumlah_salah;
        $kartuStatistik = [
            ['chart-bar', 'Nilai keseluruhan', $formatNilai($percobaan->nilai_akhir),
                $percobaan->jumlah_benar . ' dari ' . $dinilai . ' PG benar · ' . $percobaan->soalPercobaan->where('tipe_soal_snapshot', 'uraian')->count() . ' uraian'],
            ['target', 'Topik memenuhi KKM', $ringkasan['topik_tuntas'] . '/' . $ringkasan['total_topik'],
                'KKM saat latihan ' . $formatNilai($percobaan->batas_penguasaan_snapshot)],
            ['bulb', 'Skor CBM total', $formatPoin($skorCbm), 'Skor ketepatan dan keyakinan'],
        ];

        $labelLaporan = [
            'menunggu' => 'Menunggu pemeriksaan',
            'diproses' => 'Sedang diperiksa',
            'menunggu_admin' => 'Menunggu admin',
            'selesai' => 'Selesai diperiksa',
            'gagal' => 'Pemeriksaan gagal',
        ];
    @endphp

    <div class="riwayat-page">
        <div class="d-flex align-items-center gap-3 mb-3">
            <a class="riwayat-back" href="{{ route('riwayat.show', [$mahasiswa, 'pertemuan' => $pertemuan->getKey()]) }}#pertemuan-{{ $pertemuan->getKey() }}"
                aria-label="Kembali ke riwayat mahasiswa"><i class="ti ti-chevron-left"></i></a>
            <nav aria-label="Lokasi halaman">
                <ol class="breadcrumb small mb-0">
                    <li class="breadcrumb-item"><a href="{{ route('riwayat.index') }}">Riwayat Pengerjaan</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('riwayat.show', $mahasiswa) }}">{{ $nama }}</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Pertemuan {{ $nomor }}</li>
                </ol>
            </nav>
        </div>

        <header class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
            <div>
                <h1 class="h3 mb-1">Detail Hasil Pengerjaan</h1>
                <p class="fw-semibold mb-1">{{ $pertemuan->judul_pertemuan }} · {{ $ringkasan['jenis'] }} #{{ $percobaan->percobaan_ke }}</p>
                <p class="text-muted small mb-0">{{ $nama }} · {{ $mahasiswa->nrp }}
                    · {{ $percobaan->waktu_selesai?->locale('id')->translatedFormat('d M Y, H:i') ?? '—' }}</p>
            </div>
            <span class="riwayat-pill riwayat-{{ $ringkasan['warna'] }}">{{ $ringkasan['status'] }}</span>
        </header>

        @if (session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif

        @if ($errors->any())
            <div class="alert alert-danger">{{ $errors->first() }}</div>
        @endif

        @if ($percobaan->status_hasil === 'belum_dinilai')
            <div class="alert alert-warning">
                <p class="mb-2">{{ $percobaan->ringkasan_hasil ?? 'Penilaian uraian belum final.' }}</p>
                <form method="POST" action="{{ route('riwayat.ulang-uraian', [$mahasiswa, $percobaan]) }}">
                    @csrf
                    <button type="submit" class="btn btn-outline-primary">Antrekan ulang penilaian</button>
                </form>
            </div>
        @endif

        @if ($percobaan->status_hasil !== 'final')
            <div class="alert alert-warning">Penilaian belum selesai. Nilai final dan rekomendasi tersedia setelah penilaian selesai.</div>
        @endif

        @include('admin.riwayat._statistik')

        <div class="row g-3 mb-4">
            <div class="col-xl-7">
                <section class="card h-100 mb-0">
                    <div class="card-body p-3 p-lg-4">
                        <h2 class="h5 mb-1">Penguasaan per Topik</h2>
                        <p class="text-muted small mb-4">Mastery dibandingkan dengan KKM saat pengerjaan.</p>

                        <div class="d-grid gap-3">
                            @forelse ($topik as $item)
                                @php $h = $item['hasil']; @endphp
                                <div class="riwayat-mastery">
                                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                                        <span class="fw-semibold text-break">{{ $h->topik?->nama_topik ?? 'Topik ' . $h->id_topik }}</span>
                                        <strong>{{ $formatNilai($h->persentase) }}</strong>
                                    </div>
                                    @if ($h->persentase !== null)
                                        <progress class="riwayat-meter {{ $item['warna'] === 'warning' ? 'meter-warning' : 'meter-success' }}"
                                            value="{{ min(100, max(0, $h->persentase)) }}" max="100" aria-label="Mastery topik"></progress>
                                    @endif
                                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-2">
                                        <small class="text-muted">{{ $h->jumlah_benar }}/{{ $h->jumlah_benar + $h->jumlah_salah }} PG benar · CBM {{ $formatPoin($item['cbm']) }}</small>
                                        <span class="riwayat-pill riwayat-{{ $item['warna'] }}">{{ $item['keterangan'] }}</span>
                                    </div>
                                </div>
                            @empty
                                <p class="text-muted mb-0">Belum ada hasil per topik.</p>
                            @endforelse
                        </div>
                    </div>
                </section>
            </div>

            <div class="col-xl-5">
                <section class="card h-100 mb-0">
                    <div class="card-body p-3 p-lg-4">
                        <h2 class="h5 mb-1">Analisis Tingkat Keyakinan</h2>
                        <p class="text-muted small mb-3">Jumlah jawaban berdasarkan tiga tingkat keyakinan CBM.</p>
                        <div class="table-responsive">
                            <table class="table align-middle riwayat-cbm-table mb-3">
                                <thead>
                                    <tr>
                                        <th>Keyakinan</th>
                                        <th class="text-center">Benar</th>
                                        <th class="text-center">Salah</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach (array_reverse($keyakinan, true) as $level => $item)
                                        <tr>
                                            <th class="fw-semibold">{{ $item['label'] }}</th>
                                            <td class="text-center"><span class="riwayat-cbm-count riwayat-success">{{ $item['benar'] }}</span></td>
                                            <td class="text-center"><span class="riwayat-cbm-count riwayat-{{ $level === 3 ? 'danger' : 'warning' }}">{{ $item['salah'] }}</span></td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        <div class="riwayat-info small">
                            Benar: +3 / +2 / +1 &nbsp;·&nbsp; Salah: −6 / −2 / 0
                            <div class="mt-1">CBM bukan penentu KKM. Uraian dan jawaban tanpa keyakinan tidak ikut dihitung.</div>
                        </div>

                    </div>
                </section>
            </div>
        </div>

        @if ($tindakLanjut || $percobaan->rekomendasi->isNotEmpty())
            <section class="card mb-4">
                <div class="card-body p-3 p-lg-4">
                    <h2 class="h5 mb-3">Tindak Lanjut Pembelajaran</h2>
                    @if ($tindakLanjut)
                        <p class="fw-semibold mb-2"><i class="ti ti-book me-1 text-primary"></i> {{ $tindakLanjut }}</p>
                    @endif
                    @if ($sasaran->isNotEmpty())
                        <p class="text-muted small mb-3">Topik sasaran: {{ $sasaran->map(fn ($item) => $item['hasil']->topik?->nama_topik ?? 'Topik ' . $item['hasil']->id_topik)->implode(', ') }}</p>
                    @endif

                    @if ($percobaan->status_hasil === 'final' && $percobaan->rekomendasi->isNotEmpty())
                        <div class="d-grid gap-2">
                            @foreach ($percobaan->rekomendasi as $r)
                                @php $chunk = $r->chunk; @endphp
                                <div class="riwayat-info">
                                    <strong>{{ $chunk?->topik?->nama_topik ?? 'Materi terkait' }}</strong>
                                    @if ($chunk)
                                        <span class="small text-muted d-block mt-1">
                                            {{ $chunk->judul_bagian ?? 'Bagian materi' }}
                                            @if ($chunk->halaman_mulai !== null)
                                                · {{ $chunk->jenis_lokasi === 'slide' ? 'Slide' : 'Hal.' }} {{ $chunk->halaman_mulai }}@if ($chunk->halaman_selesai > $chunk->halaman_mulai)–{{ $chunk->halaman_selesai }}@endif
                                            @endif
                                        </span>
                                    @endif
                                    <p class="small mb-0 mt-1">{{ $r->alasan_rekomendasi }}</p>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </section>
        @endif

        <details class="card riwayat-pertemuan mb-0">
            <summary class="riwayat-pertemuan-head">
                <span class="riwayat-stat-icon"><i class="ti ti-list-check"></i></span>
                <span class="riwayat-pertemuan-nama">
                    <span class="h5 d-block mb-1">Tinjauan Jawaban</span>
                    <small class="text-muted">{{ $percobaan->soalPercobaan->count() }} soal · Jawaban, kunci, keyakinan dan pembahasan</small>
                </span>
                <i class="ti ti-chevron-down riwayat-chevron"></i>
            </summary>

            <div class="riwayat-pertemuan-body d-grid gap-3">
                @forelse ($percobaan->soalPercobaan as $soal)
                    @include('admin.riwayat._jawaban', ['j' => $jawaban[$soal->getKey()]])
                @empty
                    <p class="text-muted mb-0">Tidak ada soal untuk ditinjau.</p>
                @endforelse
            </div>
        </details>
    </div>
@endsection

@section('ExtraCSS')
    <link rel="stylesheet" href="{{ asset('assets/css/admin/riwayat.css') }}">
@endsection
