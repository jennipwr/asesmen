@extends('layouts.index')

@section('title', 'Edit Soal')

@section('ExtraCSS')
    <link rel="stylesheet" href="{{ asset('assets/css/admin/bank/edit.css') }}?v=1">
@endsection

@section('content')
    @php
        $soal->loadMissing('topik.materi.pertemuan');

        $topik = $soal->topik;
        $materi = $topik->materi;
        $pertemuan = $materi->pertemuan;
        $nomor = str_pad((string) $pertemuan->nomor_pertemuan, 2, '0', STR_PAD_LEFT);
        $kodeSoal = 'S-' . $nomor . '-' . str_pad((string) $soal->getKey(), 3, '0', STR_PAD_LEFT);
        $idKunci = $soal->opsi->firstWhere('is_benar', true)?->id_opsi;
        $kunciTerpilih = (string) old('kunci', $idKunci);
    @endphp

    <div class="edit-soal">
        <!-- Navigasi dan judul -->
        <div class="mb-4">
            <div class="d-flex align-items-center gap-3 mb-3">
                <a class="bank-back" href="{{ route('bank.show', $soal) }}" aria-label="Kembali ke detail soal">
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
                        <li class="breadcrumb-item"><a href="{{ route('bank.show', $soal) }}">Detail Soal</a></li>
                        <li class="breadcrumb-item active" aria-current="page">Edit</li>
                    </ol>
                </nav>
            </div>

            <h1 class="h3 fw-bold mb-1">Edit Soal · {{ $kodeSoal }}</h1>
            <p class="text-muted mb-0">Materi: {{ $materi->judul_materi }}</p>
        </div>

        <form method="POST" action="{{ route('bank.update', $soal) }}">
            @csrf
            @method('PUT')

            <div class="row g-3 g-lg-4">
                <div class="col-lg-8">
                    <section class="card mb-0">
                        <div class="card-body p-3 p-lg-4">
                            <!-- Pertanyaan -->
                            <div class="edit-section">
                                <label class="h5 fw-bold mb-2 d-block" for="pertanyaan">Pertanyaan</label>
                                <textarea class="form-control @error('pertanyaan') is-invalid @enderror"
                                    id="pertanyaan" name="pertanyaan" rows="3" maxlength="10000"
                                    required>{{ old('pertanyaan', $soal->pertanyaan) }}</textarea>
                                @error('pertanyaan')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- Pilihan dan kunci jawaban -->
                            <fieldset class="edit-section">
                                <legend class="h5 fw-bold mb-1">Pilihan jawaban</legend>
                                <div class="d-flex justify-content-between align-items-center gap-2 mb-3">
                                    <p class="small text-muted mb-0">Pilih satu opsi sebagai kunci jawaban.</p>
                                    <span class="edit-key-heading small fw-semibold">Kunci</span>
                                </div>

                                <div class="d-grid gap-2">
                                    @foreach ($soal->opsi as $o)
                                        <div class="edit-option-row">
                                            <label class="edit-option-letter" for="opsi-{{ $o->id_opsi }}">
                                                {{ $o->label_opsi }}
                                            </label>

                                            <div class="edit-option-field">
                                                <textarea class="form-control edit-soal-option @error('opsi.' . $o->id_opsi) is-invalid @enderror"
                                                    id="opsi-{{ $o->id_opsi }}" name="opsi[{{ $o->id_opsi }}]"
                                                    rows="2" maxlength="10000" aria-label="Opsi {{ $o->label_opsi }}"
                                                    @if (! $o->path_gambar) required @endif>{{ old('opsi.' . $o->id_opsi, $o->isi_opsi) }}</textarea>
                                                @if ($o->path_gambar)
                                                    <div class="small text-muted mt-1">Opsi memiliki gambar tersimpan.</div>
                                                @endif
                                                @error('opsi.' . $o->id_opsi)
                                                    <div class="invalid-feedback">{{ $message }}</div>
                                                @enderror
                                            </div>

                                            <label class="edit-soal-key" title="Jadikan opsi {{ $o->label_opsi }} sebagai kunci jawaban">
                                                <input class="form-check-input m-0" type="radio" name="kunci"
                                                    value="{{ $o->id_opsi }}"
                                                    @checked($kunciTerpilih === (string) $o->id_opsi) required>
                                                <span class="visually-hidden">
                                                    Jadikan opsi {{ $o->label_opsi }} sebagai kunci jawaban
                                                </span>
                                            </label>
                                        </div>
                                    @endforeach
                                </div>

                                @error('opsi')
                                    <p class="small text-danger mt-2 mb-0">{{ $message }}</p>
                                @enderror
                                @error('kunci')
                                    <p class="small text-danger mt-2 mb-0">{{ $message }}</p>
                                @enderror
                            </fieldset>

                            <!-- Pembahasan -->
                            <div class="edit-section">
                                <label class="h5 fw-bold mb-2 d-block" for="penjelasan_jawaban">Pembahasan</label>
                                <textarea class="form-control @error('penjelasan_jawaban') is-invalid @enderror"
                                    id="penjelasan_jawaban" name="penjelasan_jawaban" rows="4"
                                    maxlength="10000">{{ old('penjelasan_jawaban', $soal->penjelasan_jawaban) }}</textarea>
                                @error('penjelasan_jawaban')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </section>
                </div>

                <div class="col-lg-4">
                    <!-- Pengaturan soal -->
                    <section class="card mb-0">
                        <div class="card-body p-3 p-lg-4">
                            <div class="edit-section-heading mb-3">
                                <div class="edit-section-icon">
                                    <i class="ti ti-adjustments-horizontal" aria-hidden="true"></i>
                                </div>
                                <h2 class="h5 fw-bold mb-0">Pengaturan soal</h2>
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-semibold" for="kesulitan">Kesulitan</label>
                                <select class="form-select @error('tingkat_kesulitan') is-invalid @enderror"
                                    id="kesulitan" name="tingkat_kesulitan" required>
                                    @foreach (['mudah', 'sedang', 'sulit'] as $tingkat)
                                        <option value="{{ $tingkat }}"
                                            @selected(old('tingkat_kesulitan', $soal->tingkat_kesulitan) === $tingkat)>
                                            {{ ucfirst($tingkat) }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('tingkat_kesulitan')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div>
                                <label class="form-label fw-semibold" for="level">Level Bloom</label>
                                <select class="form-select @error('level_kognitif') is-invalid @enderror"
                                    id="level" name="level_kognitif">
                                    <option value="">Tidak ditentukan</option>
                                    @foreach (['C2', 'C3', 'C4'] as $level)
                                        <option value="{{ $level }}"
                                            @selected(old('level_kognitif', $soal->level_kognitif) === $level)>
                                            {{ $level }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('level_kognitif')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="d-grid gap-2 mt-4 pt-3 border-top">
                                <button class="btn btn-primary" type="submit">
                                    <i class="ti ti-device-floppy me-1" aria-hidden="true"></i> Simpan Perubahan
                                </button>
                                <a class="btn btn-light" href="{{ route('bank.show', $soal) }}">Batal</a>
                            </div>
                        </div>
                    </section>
                </div>
            </div>
        </form>
    </div>
@endsection
