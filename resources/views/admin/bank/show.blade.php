@extends('layouts.index')

@section('title', 'Detail Soal')

@section('ExtraCSS')
    <link
        rel="stylesheet"
        href="{{ asset('assets/css/admin/bank/show.css') }}?v=4"
    >
@endsection

@section('content')
    @php
        $topik = $soal->topik;
        $materi = $topik->materi;
        $pertemuan = $materi->pertemuan;

        $nomor = str_pad(
            (string) $pertemuan->nomor_pertemuan,
            2,
            '0',
            STR_PAD_LEFT
        );

        $kodeSoal = 'S-' . $nomor . '-' . str_pad(
            (string) $soal->getKey(),
            3,
            '0',
            STR_PAD_LEFT
        );

        $kunci = $soal->opsi
            ->firstWhere('is_benar', true)
            ?->label_opsi;

        $referensi = null;
        $urlReferensi = null;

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

            if (
                strtolower((string) $materi->tipe_file) === 'pdf'
                && \Illuminate\Support\Facades\Route::has('bank.referensi')
                && filled($soal->kutipan_sumber)
            ) {
                $urlReferensi = route('bank.referensi', $soal)
                    . '#page='
                    . max(1, (int) $chunk->halaman_mulai);
            }
        }

        $status = match (true) {
            ! $soal->is_aktif => 'Nonaktif',
            $soal->dikarantina => 'Karantina',
            $soal->status_validasi === 'valid' => 'Siap pakai',
            $soal->status_validasi === 'draft' => 'Draf',
            default => ucfirst(str_replace('_', ' ', $soal->status_validasi)),
        };

        $uraian = $soal->tipe_soal === 'uraian';
        $rubrik = $soal->rubrik_json ?? [];
        $subtopik = trim((string) $soal->subtopik);

        foreach ([$materi->judul_materi, $topik->nama_topik] as $awalan) {
            if (str_starts_with($subtopik, $awalan . ' > ')) {
                $subtopik = substr(
                    $subtopik,
                    strlen($awalan . ' > ')
                );
            }
        }

        $informasi = [
            'Tipe soal' => $uraian ? 'Uraian' : 'Pilihan ganda',
            'Level kognitif' => $soal->level_kognitif,
            'Sumber soal' => strtoupper((string) $soal->sumber_soal),
            'Versi soal' => $soal->versi,
            'Jumlah penggunaan' => $soal->pemakaian_count . ' kali',
        ];

        $tingkatRubrik = [
            'full' => 'Penuh',
            'partial' => 'Sebagian',
            'zero' => 'Nol',
        ];
    @endphp

    <div class="bank-detail">

        {{-- Judul halaman --}}
        <div class="bank-show-heading d-flex align-items-center gap-3 mb-4">
            <a
                class="bank-back"
                href="{{ route('bank.topik', $topik) }}"
                aria-label="Kembali ke daftar soal"
            >
                <i class="ti ti-chevron-left" aria-hidden="true"></i>
            </a>

            <div>
                <div class="detail-eyebrow">
                    MANAJEMEN BANK SOAL
                </div>

                <h1 class="detail-heading mb-0">
                    Detail Soal
                </h1>
            </div>
        </div>

        {{-- Identitas soal --}}
        <header class="detail-hero mb-4">
            <div class="d-flex align-items-center gap-3">
                <span class="detail-icon">
                    <i class="ti ti-file-text"></i>
                </span>

                <div>
                    <h2 class="detail-code">
                        {{ $kodeSoal }}
                    </h2>

                    <div class="text-muted">
                        Pertemuan {{ $nomor }} · {{ $materi->judul_materi }}
                    </div>
                </div>
            </div>

            <div class="d-flex align-items-center flex-wrap gap-3">
                <span
                    @class([
                        'detail-status',
                        'ready' => $status === 'Siap pakai',
                    ])
                >
                    {{ $status }}
                </span>

                <a
                    class="btn btn-primary"
                    href="{{ route('bank.edit', $soal) }}"
                >
                    <i class="ti ti-pencil me-1"></i>
                    Edit Soal
                </a>
            </div>
        </header>

        <div class="row g-4 align-items-start">

            {{-- Kolom utama --}}
            <div class="col-lg-8 d-grid gap-3">

                {{-- Pertanyaan --}}
                <section class="detail-panel detail-question">
                    <div class="detail-panel-heading d-flex align-items-center justify-content-between flex-wrap gap-2">
                        <h2 class="d-flex align-items-center gap-3">
                            <span class="detail-section-icon">
                                <i class="ti ti-help"></i>
                            </span>

                            Pertanyaan
                        </h2>

                        <div class="d-flex gap-2">
                            <span class="detail-tag">
                                {{ $uraian ? 'Uraian' : 'Pilihan ganda' }}
                            </span>

                            <span class="detail-tag">
                                {{ $soal->level_kognitif }}
                            </span>
                        </div>
                    </div>

                    <div class="detail-prose">{{ trim((string) $soal->pertanyaan) }}</div>

                    {{-- Pilihan jawaban --}}
                    @if (! $uraian)
                        <ul
                            class="list-unstyled d-grid gap-2 mt-4 mb-0"
                            aria-label="Pilihan jawaban"
                        >
                            @foreach ($soal->opsi as $opsi)
                                <li
                                    @class([
                                        'detail-option',
                                        'correct' => $opsi->is_benar,
                                    ])
                                >
                                    <span class="detail-letter">
                                        {{ $opsi->label_opsi }}
                                    </span>

                                    <span class="detail-prose flex-grow-1">{{ trim((string) $opsi->isi_opsi) }}</span>

                                    <!-- @if ($opsi->is_benar)
                                        <span class="text-success small">
                                            <i class="ti ti-check"></i>
                                            Kunci jawaban
                                        </span>
                                    @endif -->
                                </li>
                            @endforeach
                        </ul>

                        @if (! $kunci)
                            <p class="text-muted mt-3 mb-0">
                                Kunci jawaban belum ditentukan.
                            </p>
                        @endif
                    @endif
                </section>

                {{-- Rubrik penilaian uraian --}}
                @if ($uraian)
                    <details class="detail-panel detail-disclosure">
                        <summary>
                            <span class="detail-section-icon purple">
                                <i class="ti ti-list-check"></i>
                            </span>

                            <span class="flex-grow-1">
                                <strong>Rubrik Penilaian</strong>

                                <small>
                                    Kriteria, bobot, dan jawaban acuan
                                </small>
                            </span>

                            <i class="ti ti-chevron-down"></i>
                        </summary>

                        <div class="detail-disclosure-body">
                            @forelse ($rubrik as $kriteria)
                                <div class="detail-rubric">

                                    {{-- Judul dan bobot kriteria --}}
                                    <div class="d-flex align-items-start gap-3 mb-3">
                                        <span class="detail-rubric-number flex-shrink-0">
                                            {{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}
                                        </span>

                                        <strong class="flex-grow-1 pt-1">
                                            {{ $kriteria['criterion'] ?? 'Kriteria' }}
                                        </strong>

                                        <span class="detail-tag text-nowrap flex-shrink-0 align-self-start">
                                            {{ $kriteria['weight'] ?? '—' }}%
                                        </span>
                                    </div>

                                    {{-- Tingkatan penilaian --}}
                                    @foreach ($tingkatRubrik as $key => $label)
                                        <div
                                            @class([
                                                'mb-2' => ! $loop->last,
                                            ])
                                        >
                                            <span class="text-muted">
                                                {{ $label }}:
                                            </span>

                                            {{ $kriteria[$key] ?? '—' }}
                                        </div>
                                    @endforeach
                                </div>
                            @empty
                                <p class="text-muted mb-0">
                                    Rubrik belum tersedia.
                                </p>
                            @endforelse

                            {{-- Jawaban acuan --}}
                            @if (filled($soal->jawaban_acuan))
                                <div class="detail-answer">
                                    <h3 class="h6">
                                        Jawaban acuan
                                    </h3>

                                    <div class="detail-prose">{{ trim((string) $soal->jawaban_acuan) }}</div>
                                </div>
                            @endif
                        </div>
                    </details>
                @endif

                {{-- Pembahasan --}}
                <details class="detail-panel detail-disclosure" open>
                    <summary>
                        <span class="detail-section-icon green">
                            <i class="ti ti-bulb"></i>
                        </span>

                        <strong class="flex-grow-1">
                            Pembahasan
                        </strong>

                        <i class="ti ti-chevron-down"></i>
                    </summary>

                    <div class="detail-disclosure-body detail-prose">{{ trim((string) ($soal->penjelasan_jawaban ?? 'Belum ada pembahasan.')) }}</div>
                </details>
            </div>

            {{-- Kolom informasi --}}
            <div class="col-lg-4 d-grid gap-3">

                {{-- Cakupan materi --}}
                <section class="detail-panel">
                    <div class="detail-panel-heading">
                        <h2>Cakupan Materi</h2>
                    </div>

                    <div class="detail-label">
                        Topik
                    </div>

                    <div class="fw-semibold mb-3">
                        {{ $topik->nama_topik }}
                    </div>

                    <div class="detail-label">
                        Subtopik
                    </div>

                    @forelse (array_filter(explode(' > ', $subtopik)) as $bagian)
                        <div class="detail-branch">
                            {{ $bagian }}
                        </div>
                    @empty
                        <div>—</div>
                    @endforelse

                    {{-- Referensi materi --}}
                    <div class="detail-reference mt-3">
                        <span class="detail-section-icon red">
                            <i class="ti ti-file-text"></i>
                        </span>

                        <div class="minw0">
                            <div class="fw-semibold">
                                Referensi materi
                            </div>

                            @if ($urlReferensi)
                                <a
                                    href="{{ $urlReferensi }}"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                >
                                    Buka {{ $referensi }}
                                    <i class="ti ti-external-link"></i>
                                </a>
                            @else
                                <span class="text-muted">
                                    {{ $referensi ?? 'Belum tersedia' }}
                                </span>
                            @endif
                        </div>
                    </div>
                </section>

                {{-- Informasi soal --}}
                <section class="detail-panel">
                    <div class="detail-panel-heading">
                        <h2>Informasi Soal</h2>
                    </div>

                    <dl class="mb-0">
                        @foreach ($informasi as $label => $nilai)
                            <div class="detail-meta">
                                <dt>
                                    {{ $label }}
                                </dt>

                                <dd>
                                    {{ filled($nilai) ? $nilai : '—' }}
                                </dd>
                            </div>
                        @endforeach
                    </dl>
                </section>

                {{-- Kelola soal --}}
                <section class="detail-panel">
                    <div class="detail-panel-heading">
                        <h2>Kelola Soal</h2>
                    </div>

                    <div class="d-grid gap-2">
                        @if ($soal->status_validasi === 'valid' && ! $soal->dikarantina)
                            <form
                                method="POST"
                                action="{{ route('bank.status', $soal) }}"
                            >
                                @csrf
                                @method('PATCH')

                                <button
                                    class="btn btn-outline-primary w-100"
                                    type="submit"
                                >
                                    <i class="ti {{ $soal->is_aktif ? 'ti-ban' : 'ti-check' }} me-1"></i>

                                    {{ $soal->is_aktif ? 'Nonaktifkan' : 'Aktifkan' }} Soal
                                </button>
                            </form>
                        @endif

                        @if (! $soal->pemakaian_count && ! $soal->riwayat_perubahan_count)
                            <button
                                class="btn btn-outline-danger w-100"
                                type="button"
                                data-bs-toggle="modal"
                                data-bs-target="#hapusSoalModal"
                            >
                                <i class="ti ti-trash me-1"></i>
                                Hapus Soal
                            </button>
                        @else
                            <p class="small text-muted mb-0">
                                Soal dengan riwayat pemakaian atau koreksi
                                tidak dapat dihapus.
                            </p>
                        @endif
                    </div>
                </section>
            </div>
        </div>
    </div>

    {{-- Modal konfirmasi hapus soal --}}
    @if (! $soal->pemakaian_count && ! $soal->riwayat_perubahan_count)
        <div
            class="modal fade"
            id="hapusSoalModal"
            tabindex="-1"
            aria-labelledby="hapusSoalModalLabel"
            aria-hidden="true"
        >
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5
                            class="modal-title"
                            id="hapusSoalModalLabel"
                        >
                            Hapus Soal
                        </h5>

                        <button
                            type="button"
                            class="btn-close"
                            data-bs-dismiss="modal"
                            aria-label="Tutup"
                        ></button>
                    </div>

                    <div class="modal-body">
                        <div class="d-flex align-items-start gap-3">
                            <span class="detail-section-icon red flex-shrink-0">
                                <i class="ti ti-trash"></i>
                            </span>

                            <div>
                                <p class="mb-2">
                                    Apakah Anda yakin ingin menghapus soal
                                    <strong>{{ $kodeSoal }}</strong>?
                                </p>

                                <p class="text-muted small mb-0">
                                    Soal akan dihapus dari bank soal.
                                    Tindakan ini tidak dapat dibatalkan.
                                </p>
                            </div>
                        </div>
                    </div>

                    <div class="modal-footer">
                        <button
                            type="button"
                            class="btn btn-light"
                            data-bs-dismiss="modal"
                        >
                            Batal
                        </button>

                        <form
                            method="POST"
                            action="{{ route('bank.destroy', $soal) }}"
                        >
                            @csrf
                            @method('DELETE')

                            <button
                                type="submit"
                                class="btn btn-danger"
                            >
                                <i class="ti ti-trash me-1"></i>
                                Hapus Soal
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    @endif
@endsection