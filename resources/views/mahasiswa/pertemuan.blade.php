@extends('layouts.index')

@section('title', 'Detail Pertemuan')

@section('content')
    @php
        $nomor = str_pad((string) $pertemuan->nomor_pertemuan, 2, '0', STR_PAD_LEFT);

        [$label, $warna, $tindakLanjut] = match ($status) {
            'berjalan' => [
                'Belum selesai', 'bg-light-primary text-primary',
                'Lanjutkan latihan yang sedang kamu kerjakan.',
            ],
            'tuntas' => [
                'Tuntas', 'bg-light-success text-dark',
                'Kamu sudah memenuhi KKM. Lanjutkan ke pertemuan berikutnya jika tersedia.',
            ],
            'remedial' => [
                'Perlu remedial', 'bg-light-warning text-dark',
                'Pelajari kembali topik yang belum mencapai KKM, lalu mulai remedial.',
            ],
            'sementara' => [
                'Hasil sementara', 'bg-light-warning text-dark',
                'Hasil terakhir belum final. Buka hasil latihan untuk melihat rinciannya.',
            ],
            'selesai' => [
                'Selesai', 'bg-light-success text-dark',
                'Buka hasil sebelumnya untuk meninjau jawaban dan penguasaan topik.',
            ],
            default => [
                'Belum dikerjakan', 'bg-light-primary text-primary',
                'Pelajari materi terlebih dahulu, lalu mulai latihan.',
            ],
        };
    @endphp

    <header class="mb-4">
        <h1 class="h2 fw-bold mb-2">
            Pertemuan {{ $nomor }} · {{ $pertemuan->judul_pertemuan }}
        </h1>
        <p class="text-muted mb-2">Pelajari materi terlebih dahulu, lalu kerjakan latihan yang tersedia.</p>

        <nav aria-label="Lokasi halaman">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item">
                    <a href="{{ route('mahasiswa.dashboard') }}">Beranda</a>
                </li>
                <li class="breadcrumb-item">
                    <a href="{{ route('latihan.index') }}">Pertemuan</a>
                </li>
                <li class="breadcrumb-item active" aria-current="page">P{{ $nomor }}</li>
            </ol>
        </nav>
    </header>

    <div class="row g-4 align-items-start">
        <div class="col-xl-8">
            <section class="card rounded-3 mb-0" aria-labelledby="judul-materi">
                <div class="card-body p-3 p-lg-4">
                    <h2 class="h5 fw-bold mb-3" id="judul-materi">Materi pembelajaran</h2>

                    <div class="d-grid gap-3">
                        @forelse ($pertemuan->materi as $m)
                            @php
                                $punyaFile = in_array($m->getKey(), $berkasTersedia, true);
                                $pdf = $punyaFile && strtolower((string) $m->tipe_file) === 'pdf';
                            @endphp

                            <div class="border rounded-3 bg-light p-3">
                                <div class="d-flex flex-wrap align-items-start gap-3">
                                    <span class="badge bg-white border text-dark px-3 py-2">
                                        {{ $punyaFile ? strtoupper((string) $m->tipe_file) : 'MATERI' }}
                                    </span>
                                    <div class="flex-grow-1 minw0">
                                        <h3 class="h6 fw-bold text-break mb-1">{{ $m->judul_materi }}</h3>
                                        <p class="text-muted mb-0">
                                            {{ $m->topik->count() }} topik pembahasan
                                            @if ($punyaFile && $m->nama_file_asli)
                                                · {{ $m->nama_file_asli }}
                                            @endif
                                        </p>
                                    </div>
                                </div>

                                @if ($m->deskripsi)
                                    <p class="text-muted mt-3 mb-0">{{ $m->deskripsi }}</p>
                                @endif

                                @if ($pdf)
                                    <iframe
                                        class="d-block w-100 border rounded-2 bg-white mt-3"
                                        style="height: clamp(18rem, 50vh, 34rem)"
                                        src="{{ route('latihan.pratinjau', $m) }}"
                                        title="Pratinjau PDF {{ $m->judul_materi }}"
                                        loading="lazy"
                                    ></iframe>
                                @endif

                                @if ($punyaFile)
                                    <div class="d-flex flex-wrap justify-content-end gap-2 mt-3">
                                        @if ($pdf)
                                            <a class="btn btn-outline-primary"
                                               href="{{ route('latihan.pratinjau', $m) }}"
                                               target="_blank" rel="noopener">
                                                Buka PDF di tab baru
                                            </a>
                                        @endif

                                        <a class="btn btn-light border" href="{{ route('latihan.unduh', $m) }}">
                                            Unduh materi
                                        </a>
                                    </div>
                                @else
                                    <p class="text-muted mt-3 mb-0">Tidak ada berkas materi terlampir.</p>
                                @endif
                            </div>
                        @empty
                            <p class="text-muted mb-0">Belum ada materi yang diterbitkan.</p>
                        @endforelse
                    </div>

                    <h2 class="h5 fw-bold mt-4 mb-3">Topik yang dipelajari</h2>

                    <ul class="list-unstyled d-grid gap-2 mb-0">
                        @forelse ($topik as $item)
                            @php
                                $nilai = $nilaiTopik->get($item->getKey())?->persentase;
                                [$statusTopik, $warnaTopik] = match (true) {
                                    $nilai === null => ['Belum dinilai', 'bg-white text-dark border'],
                                    $hasil?->status_hasil === 'sementara' => ['Sementara', 'bg-light-warning text-dark'],
                                    $nilai >= $hasil?->batas_penguasaan_snapshot => ['Tuntas', 'bg-light-success text-dark'],
                                    default => ['Remedial', 'bg-light-warning text-dark'],
                                };
                            @endphp

                            <li class="d-flex flex-wrap align-items-center justify-content-between gap-2 bg-light border rounded-3 p-3">
                                <div class="minw0">
                                    <p class="fw-semibold text-break mb-1">{{ $item->nama_topik }}</p>
                                    <p class="text-muted mb-0">
                                        {{ $nilai !== null ? 'Nilai topik: ' . $nilai . '%' : 'Belum ada hasil untuk topik ini.' }}
                                    </p>
                                </div>
                                <span class="badge rounded-pill px-3 py-2 {{ $warnaTopik }}">
                                    {{ $statusTopik }}
                                </span>
                            </li>
                        @empty
                            <li class="text-muted">Belum ada topik yang diterbitkan.</li>
                        @endforelse
                    </ul>
                </div>
            </section>
        </div>

        <div class="col-xl-4">
            <aside class="card rounded-3 mb-0" aria-labelledby="judul-status">
                <div class="card-body p-3 p-lg-4">
                    <h2 class="h5 fw-bold mb-3" id="judul-status">Status latihan</h2>
                    <span class="badge rounded-pill px-3 py-2 {{ $warna }}">{{ $label }}</span>

                    <div class="mt-4 pb-3 border-bottom">
                        <p class="text-muted mb-1">
                            {{ $hasil?->status_hasil === 'sementara' ? 'Hasil terakhir · sementara' : 'Hasil terakhir' }}
                        </p>
                        <p class="h2 fw-bold mb-2">{{ $hasil?->nilai_akhir !== null ? $hasil->nilai_akhir . '%' : '—' }}</p>

                        @if ($hasil && $topik->isNotEmpty() && $hasil->status_hasil !== 'sementara')
                            <p class="text-muted mb-0">
                                {{ $topikTuntas }} dari {{ $topik->count() }} topik memenuhi KKM.
                            </p>
                        @else
                            <p class="text-muted mb-0">KKM per topik: {{ $pertemuan->batas_penguasaan }}%</p>
                        @endif
                    </div>

                    <div class="mt-3">
                        <h3 class="h6 fw-bold mb-2">Tindak lanjut</h3>
                        <p class="text-muted mb-0">{{ $tindakLanjut }}</p>
                    </div>

                    <div class="d-grid gap-2 mt-4">
                        @if ($aktif)
                            <a class="btn btn-primary" href="{{ route('latihan.kerjakan', $aktif) }}">
                                Lanjutkan latihan
                            </a>
                        @elseif (in_array($status, ['belum_mulai', 'remedial'], true))
                            <form method="POST" action="{{ route('latihan.mulai', $pertemuan) }}">
                                @csrf
                                <button class="btn btn-primary w-100" type="submit">
                                    {{ $status === 'remedial' ? 'Mulai remedial' : 'Mulai latihan' }}
                                </button>
                            </form>
                        @endif

                        @if (! $aktif && in_array($status, ['tuntas', 'selesai'], true))
                            <form method="POST" action="{{ route('latihan.mulai', $pertemuan) }}">
                                @csrf
                                <button class="btn btn-light border w-100" type="submit">Latihan ulang</button>
                            </form>
                        @endif

                        @if ($hasil)
                            <a class="btn btn-outline-primary" href="{{ route('latihan.hasil', $hasil) }}">
                                Lihat hasil sebelumnya
                            </a>
                        @endif
                    </div>

                    <div class="mt-4 pt-3 border-top">
                        @if ($bisaLanjut)
                            <a class="btn btn-outline-primary w-100"
                               href="{{ route('latihan.detail', $berikutnya) }}">
                                Lanjut ke Pertemuan {{ $berikutnya->nomor_pertemuan }}
                                <i class="ti ti-chevron-right" aria-hidden="true"></i>
                            </a>
                        @else
                            <button class="btn btn-outline-secondary w-100" type="button" disabled>
                                <i class="ti ti-lock me-1" aria-hidden="true"></i>
                                Pertemuan berikutnya
                            </button>
                            <p class="text-muted mt-2 mb-0">
                                {{ $berikutnya ? 'Pertemuan berikutnya masih terkunci.' : 'Belum ada pertemuan lanjutan yang diterbitkan.' }}
                            </p>
                        @endif
                    </div>
                </div>
            </aside>
        </div>
    </div>
@endsection
