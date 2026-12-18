@extends('layouts.index')

@section('title', 'Detail Soal')

@section('ExtraCSS')
    <link rel="stylesheet" href="{{ asset('assets/css/admin/bank/show.css') }}?v=1">
@endsection

@section('content')
    @php
        $topik = $soal->topik;
        $materi = $topik->materi;
        $pertemuan = $materi->pertemuan;
        $nomor = str_pad((string) $pertemuan->nomor_pertemuan, 2, '0', STR_PAD_LEFT);
        $kodeSoal = 'S-' . $nomor . '-' . str_pad((string) $soal->getKey(), 3, '0', STR_PAD_LEFT);
        $kunci = $soal->opsi->firstWhere('is_benar', true)?->label_opsi;

        $referensi = null;

        if ($soal->chunk) {
            $chunk = $soal->chunk;
            $lokasi = match (true) {
                $chunk->jenis_lokasi === 'slide' => 'Slide',
                strtolower((string) $materi->tipe_file) === 'pdf' => 'PDF hal.',
                default => 'Hal.',
            };

            $referensi = $lokasi . ' ' . $chunk->halaman_mulai;

            if ($chunk->halaman_selesai > $chunk->halaman_mulai) {
                $referensi .= '–' . $chunk->halaman_selesai;
            }
        }

        $status = match (true) {
            ! $soal->is_aktif => 'Nonaktif',
            $soal->status_validasi === 'valid' => 'Siap pakai',
            $soal->status_validasi === 'draft' => 'Draf',
            default => ucfirst(str_replace('_', ' ', $soal->status_validasi)),
        };

        $informasi = [
            'Topik' => $topik->nama_topik,
            'Subtopik' => $soal->subtopik,
            'Kesulitan' => ucfirst($soal->tingkat_kesulitan),
            'Level kognitif' => $soal->level_kognitif,
            'Sumber' => match ($soal->sumber_soal) {
                'nlp' => 'NLP',
                'manual' => 'Manual',
                default => null,
            },
            'Referensi' => $referensi,
            'Versi' => $soal->versi,
            'Status' => $status,
        ];

        if (filled($soal->konsep_target)) {
            $informasi['Konsep target'] = $soal->konsep_target;
        }
    @endphp

    <!-- Navigasi dan judul -->
    <div class="bank-show-heading mb-4">
        <div class="d-flex align-items-center gap-3 mb-3">
            <a class="bank-back" href="{{ route('bank.topik', $topik) }}"
                aria-label="Kembali ke daftar soal">
                <i class="ti ti-chevron-left" aria-hidden="true"></i>
            </a>

            <nav class="minw0" aria-label="Lokasi halaman">
                <ol class="breadcrumb small mb-0">
                    <li class="breadcrumb-item"><a href="{{ route('bank.index') }}">Bank Soal</a></li>
                    <li class="breadcrumb-item">
                        <a href="{{ route('bank.pertemuan', $pertemuan) }}">Pertemuan {{ $nomor }}</a>
                    </li>
                    <li class="breadcrumb-item">
                        <a href="{{ route('bank.topik', $topik) }}">{{ $topik->nama_topik }}</a>
                    </li>
                    <li class="breadcrumb-item active" aria-current="page">Detail Soal</li>
                </ol>
            </nav>
        </div>

        <h1 class="h3 fw-bold mb-1">Detail Soal · {{ $kodeSoal }}</h1>
        <p class="text-muted text-break mb-0">Materi: {{ $materi->judul_materi }}</p>
    </div>

    <div class="row g-3 g-lg-4">
        <div class="col-lg-8">
            <section class="card h-100 rounded-3 mb-0" aria-labelledby="judul-pertanyaan">
                <div class="card-body d-flex flex-column p-3 p-lg-4">
                    <h2 id="judul-pertanyaan" class="h5 fw-bold mb-3">Pertanyaan</h2>
                    <p class="h5 fw-semibold prewrap mb-3">{{ $soal->pertanyaan }}</p>

                    @if ($soal->path_gambar)
                        <p class="small text-muted text-break mb-3">
                            Referensi gambar: {{ $soal->path_gambar }}
                        </p>
                    @endif

                    <ul class="list-unstyled d-grid gap-2 mt-3 mb-4" aria-label="Pilihan jawaban">
                        @foreach ($soal->opsi as $o)
                            <li @class([
                                'd-flex align-items-start gap-3 rounded-2 border px-3 py-2',
                                'border-success bg-light-success' => $o->is_benar,
                                'bg-light' => ! $o->is_benar,
                            ])>
                                <span
                                    class="rounded-circle border bg-white d-inline-flex align-items-center justify-content-center flex-shrink-0 fw-bold"
                                    style="width: 2rem; height: 2rem;"
                                >
                                    {{ $o->label_opsi }}
                                </span>

                                <div class="minw0 flex-grow-1 align-self-center">
                                    <span class="prewrap">{{ $o->isi_opsi ?? '[Opsi gambar]' }}</span>

                                    @if ($o->path_gambar)
                                        <span class="d-block small text-muted text-break">{{ $o->path_gambar }}</span>
                                    @endif
                                </div>

                                @if ($o->is_benar)
                                    <i class="ti ti-check fs-5 text-success align-self-center" aria-hidden="true"></i>
                                    <span class="visually-hidden">Jawaban benar</span>
                                @endif
                            </li>
                        @endforeach
                    </ul>

                    <p class="fw-semibold mb-3">Kunci jawaban: {{ $kunci ?? 'Belum ditentukan' }}</p>

                    <h3 class="h6 fw-semibold text-muted mb-2">Pembahasan</h3>
                    <p class="prewrap mb-0">{{ $soal->penjelasan_jawaban ?? 'Belum ada pembahasan.' }}</p>

                    <div class="d-flex flex-wrap justify-content-between gap-2 mt-auto pt-4">
                        <a class="btn btn-outline-primary" href="{{ route('bank.topik', $soal->id_topik) }}">
                            <i class="ti ti-chevron-left me-1" aria-hidden="true"></i>
                            Daftar Soal
                        </a>

                        <a class="btn btn-primary px-4" href="{{ route('bank.edit', $soal) }}">
                            Edit Soal
                        </a>
                    </div>
                </div>
            </section>
        </div>

        <div class="col-lg-4">
            <aside class="card h-100 rounded-3 mb-0" aria-labelledby="judul-informasi-soal">
                <div class="card-body d-flex flex-column p-3 p-lg-4">
                    <h2 id="judul-informasi-soal" class="h5 fw-bold mb-3">Informasi soal</h2>

                    <dl class="mb-2">
                        @foreach ($informasi as $label => $nilai)
                            <div class="border-bottom py-2">
                                <dt class="small text-muted fw-normal">{{ $label }}</dt>
                                <dd class="fw-semibold text-break mb-0">{{ filled($nilai) ? $nilai : '—' }}</dd>
                            </div>
                        @endforeach
                    </dl>

                    <p class="small text-muted mb-0">{{ $soal->pemakaian_count }} kali dipakai</p>

                    <div class="d-grid gap-2 mt-auto pt-4">
                        @if ($soal->status_validasi === 'valid')
                            <form method="POST" action="{{ route('bank.status', $soal) }}">
                                @csrf
                                @method('PATCH')

                                <button class="btn btn-outline-primary w-100" type="submit">
                                    {{ $soal->is_aktif ? 'Nonaktifkan' : 'Aktifkan' }} Soal
                                </button>
                            </form>
                        @endif

                        @if (! $soal->pemakaian_count && ! $soal->riwayat_perubahan_count)
                            <form
                                method="POST"
                                action="{{ route('bank.destroy', $soal) }}"
                                onsubmit="return confirm('Hapus soal ini dari bank soal?')"
                            >
                                @csrf
                                @method('DELETE')

                                <button class="btn btn-outline-danger w-100" type="submit">Hapus soal</button>
                            </form>
                        @else
                            <p class="small text-muted mb-0">
                                Soal dengan riwayat pemakaian atau koreksi tidak dapat dihapus.
                            </p>
                        @endif
                    </div>
                </div>
            </aside>
        </div>
    </div>
@endsection
