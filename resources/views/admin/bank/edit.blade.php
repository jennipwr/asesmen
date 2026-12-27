@extends('layouts.index')

@section('title', 'Edit Soal')

@section('ExtraCSS')
    <link rel="stylesheet" href="{{ asset('assets/css/admin/bank/edit.css') }}?v=3">
@endsection

@section('content')
    @php
        $soal->loadMissing('topik.materi.pertemuan');

        $topik = $soal->topik;
        $materi = $topik->materi;
        $pertemuan = $materi->pertemuan;
        $nomor = str_pad((string) $pertemuan->nomor_pertemuan, 2, '0', STR_PAD_LEFT);
        $kodeSoal = 'S-' . $nomor . '-' . str_pad((string) $soal->getKey(), 3, '0', STR_PAD_LEFT);
        $uraian = $soal->tipe_soal === 'uraian';
        $rubrik = old('rubrik_json', $soal->rubrik_json ?? []);
        $idKunci = $soal->opsi->firstWhere('is_benar', true)?->id_opsi;
        $kunciTerpilih = (string) old('kunci', $idKunci);
    @endphp

    <div class="edit-soal">
        <div class="d-flex align-items-center gap-3 mb-4">
            <a class="bank-back" href="{{ route('bank.show', $soal) }}" aria-label="Kembali ke detail soal">
                <i class="ti ti-chevron-left" aria-hidden="true"></i>
            </a>
            <div>
                <div class="edit-eyebrow">MANAJEMEN BANK SOAL</div>
                <h1 class="edit-title mb-0">Edit Soal</h1>
            </div>
        </div>

        <div class="edit-banner mb-4">
            <div class="edit-section-icon edit-banner-icon">
                <i class="ti ti-pencil" aria-hidden="true"></i>
            </div>
            <div class="flex-grow-1">
                <h2 class="h4 fw-bold mb-1">{{ $kodeSoal }}</h2>
                <p class="text-muted mb-0">Pertemuan {{ $nomor }} · {{ $materi->judul_materi }}</p>
            </div>
            <div class="edit-actions">
                <a class="btn btn-light" href="{{ route('bank.show', $soal) }}">Batal</a>
                <button class="btn btn-primary" type="submit" form="edit-soal-form">
                    <i class="ti ti-device-floppy me-1" aria-hidden="true"></i> Simpan Perubahan
                </button>
            </div>
        </div>

        @if ($errors->any())
            <div class="alert alert-danger" role="alert">
                @foreach ($errors->all() as $pesan)
                    <div>{{ $pesan }}</div>
                @endforeach
            </div>
        @endif

        @if ($soal->dikarantina)
            <div class="alert alert-warning">
                Soal dikarantina. Simpan perbaikan setelah seluruh laporan aktif disetujui untuk revisi.
                Penyimpanan membuat versi baru dan menyelesaikan laporan terkait.
            </div>
        @endif

        <form id="edit-soal-form" method="POST" action="{{ route('bank.update', $soal) }}">
            @csrf
            @method('PUT')

            <div class="row g-3 g-lg-4">
                <div class="col-lg-8 edit-column">
                    <!-- Pertanyaan -->
                            <section class="edit-panel edit-question">
                                <div class="edit-panel-header">
                                    <h2 class="edit-heading"><span class="edit-question-icon" aria-hidden="true">?</span> Pertanyaan</h2>
                                    <div class="edit-tags">
                                        <span class="edit-type">{{ $uraian ? 'Uraian' : 'Pilihan Ganda' }}</span>
                                        <span class="edit-type" id="edit-level-tag">{{ old('level_kognitif', $soal->level_kognitif) }}</span>
                                    </div>
                                </div>
                                <div class="edit-panel-body">
                                <label class="form-label" for="pertanyaan">Teks pertanyaan</label>
                                <textarea class="form-control @error('pertanyaan') is-invalid @enderror"
                                    id="pertanyaan" name="pertanyaan" rows="3" maxlength="10000"
                                    required>{{ old('pertanyaan', $soal->pertanyaan) }}</textarea>
                                @error('pertanyaan')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                                <p class="edit-hint">Gunakan baris baru untuk memisahkan paragraf atau poin pertanyaan.</p>
                                </div>
                            </section>

                            @unless ($uraian)
                            <!-- Pilihan dan kunci jawaban -->
                            <section class="edit-panel edit-panel-body">
                                <h2 class="edit-heading"><i class="ti ti-list-check" aria-hidden="true"></i> Pilihan jawaban</h2>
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
                                                    required>{{ old('opsi.' . $o->id_opsi, $o->isi_opsi) }}</textarea>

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
                            </section>

                            @else
                                <details class="edit-panel edit-panel-body" @if ($errors->any()) open @endif>
                                    <summary class="edit-summary">
                                        <span class="edit-heading"><i class="ti ti-list-check edit-purple" aria-hidden="true"></i> <span>Rubrik Penilaian<small>Atur kriteria dan bobot penilaian jawaban uraian.</small></span></span>
                                        <span class="edit-total">Total bobot <strong id="edit-weight-total">{{ array_sum(array_column($rubrik, 'weight')) }}%</strong></span>
                                        <span class="edit-chevron"></span>
                                    </summary>
                                    <div class="edit-rubric-list">
                                    @foreach ($rubrik as $index => $kriteria)
                                        <details class="edit-rubric" @if ($errors->any()) open @endif>
                                            <summary class="edit-summary edit-rubric-summary">
                                                <span class="edit-rubric-number">{{ sprintf('%02d', $loop->iteration) }}</span>
                                                <span class="edit-rubric-caption">{{ $kriteria['criterion'] ?? '' }}</span>
                                                <span class="edit-rubric-weight">{{ $kriteria['weight'] ?? 0 }}%</span>
                                                <span class="edit-chevron"></span>
                                            </summary>
                                            <div class="edit-rubric-body">
                                            <div class="edit-rubric-head mb-3">
                                                <span class="edit-rubric-number">{{ sprintf('%02d', $loop->iteration) }}</span>
                                                <div>
                                                    <label class="form-label" for="criterion-{{ $index }}">Kriteria</label>
                                                    <textarea class="form-control" id="criterion-{{ $index }}" name="rubrik_json[{{ $index }}][criterion]" rows="2" required>{{ $kriteria['criterion'] ?? '' }}</textarea>
                                                </div>
                                                <div>
                                                    <label class="form-label" for="weight-{{ $index }}">Bobot (%)</label>
                                                    <input class="form-control edit-weight" id="weight-{{ $index }}" name="rubrik_json[{{ $index }}][weight]" type="number" min="1" max="100" value="{{ $kriteria['weight'] ?? '' }}" required>
                                                </div>
                                            </div>
                                            @foreach (['full' => 'Penuh', 'partial' => 'Sebagian', 'zero' => 'Nol'] as $key => $label)
                                                <div class="edit-descriptor">
                                                <label class="form-label" for="{{ $key }}-{{ $index }}">{{ $label }}</label>
                                                <textarea class="form-control mb-3" id="{{ $key }}-{{ $index }}" name="rubrik_json[{{ $index }}][{{ $key }}]" rows="2" required>{{ $kriteria[$key] ?? '' }}</textarea>
                                                </div>
                                            @endforeach
                                            </div>
                                        </details>
                                    @endforeach
                                    </div>
                                </details>
                                @foreach (['jawaban_acuan' => 'Jawaban acuan', 'alternatif_jawaban' => 'Alternatif jawaban'] as $field => $label)
                                    <details class="edit-panel edit-panel-body" @if ($errors->any()) open @endif>
                                        <summary class="edit-summary">
                                            <span class="edit-heading"><i class="ti ti-file-text" aria-hidden="true"></i> {{ $label }}</span>
                                            <span class="edit-chevron"></span>
                                        </summary>
                                        <label class="visually-hidden" for="{{ $field }}">{{ $label }}</label>
                                        <textarea class="form-control" id="{{ $field }}" name="{{ $field }}" rows="4" maxlength="10000" required>{{ old($field, $soal->{$field}) }}</textarea>
                                    </details>
                                @endforeach
                            @endunless

                            <!-- Pembahasan -->
                            <section class="edit-panel edit-panel-body">
                                <label class="edit-heading" for="penjelasan_jawaban"><i class="ti ti-bulb" aria-hidden="true"></i> Pembahasan</label>
                                <textarea class="form-control @error('penjelasan_jawaban') is-invalid @enderror"
                                    id="penjelasan_jawaban" name="penjelasan_jawaban" rows="4"
                                    maxlength="10000">{{ old('penjelasan_jawaban', $soal->penjelasan_jawaban) }}</textarea>
                                @error('penjelasan_jawaban')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </section>
                </div>

                <div class="col-lg-4 edit-column">
                    <!-- Pengaturan soal -->
                    <section class="card mb-0">
                        <div class="card-body p-3 p-lg-4">
                            <div class="edit-section-heading mb-3">
                                <div class="edit-section-icon">
                                    <i class="ti ti-adjustments-horizontal" aria-hidden="true"></i>
                                </div>
                                <div><h2 class="h5 fw-bold mb-0">Pengaturan Soal</h2><small class="text-muted">Identitas dan level kognitif.</small></div>
                            </div>


                            <label class="form-label">Tipe soal</label>
                            <div class="edit-locked mb-3">{{ $uraian ? 'Uraian' : 'Pilihan Ganda' }} <i class="ti ti-lock" aria-hidden="true"></i></div>
                            <div>
                                <label class="form-label fw-semibold" for="level">Level Taksonomi Bloom</label>
                                <select class="form-select @error('level_kognitif') is-invalid @enderror"
                                    id="level" name="level_kognitif">
                                    @unless ($uraian)
                                        <option value="">Tidak ditentukan</option>
                                    @endunless
                                    @foreach ($uraian ? ['C5', 'C6'] : ['C1', 'C2', 'C3', 'C4'] as $level)
                                        <option value="{{ $level }}"
                                            @selected(old('level_kognitif', $soal->level_kognitif) === $level)>
                                            {{ $level }} — {{ ['C1' => 'Mengingat', 'C2' => 'Memahami', 'C3' => 'Menerapkan', 'C4' => 'Menganalisis', 'C5' => 'Mengevaluasi', 'C6' => 'Menciptakan'][$level] }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('level_kognitif')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <p class="edit-hint">Level kognitif soal yang digunakan saat ini.</p>
                        </div>
                    </section>
                    <section class="edit-panel edit-panel-body">
                        <h2 class="edit-heading">Cakupan Materi</h2>
                            <div class="edit-coverage">
                                <span class="text-muted small">Topik</span>
                                <p class="mb-2">{{ $topik->nama_topik }}</p>
                                <span class="text-muted small">Subtopik</span>
                                <p class="edit-subtopic">{{ $soal->subtopik ?: '—' }}</p>
                                @if ($soal->chunk && filled($soal->kutipan_sumber) && \Illuminate\Support\Facades\Route::has('bank.referensi'))
                                    <a class="edit-reference" href="{{ route('bank.referensi', $soal) }}#page={{ max(1, (int) $soal->chunk->halaman_mulai) }}" target="_blank" rel="noopener">
                                        <i class="ti ti-file-text" aria-hidden="true"></i><span><strong>Referensi materi</strong><br>Buka PDF hal. {{ max(1, (int) $soal->chunk->halaman_mulai) }} <i class="ti ti-external-link" aria-hidden="true"></i></span>
                                    </a>
                                @endif
                            </div>
                    </section>
                    <section class="edit-panel edit-panel-body">
                        <h2 class="edit-heading edit-info"><i class="ti ti-info-circle" aria-hidden="true"></i> Informasi perubahan</h2>
                        <p class="small text-muted mb-0">Perubahan soal berlaku untuk latihan berikutnya. Riwayat pengerjaan sebelumnya tetap dipertahankan.</p>
                    </section>
                </div>
            </div>
        </form>
    </div>
    <script>
        (() => {
            const form = document.getElementById('edit-soal-form');
            const resize = (field) => {
                if (!field.getClientRects().length) return;
                field.style.height = 'auto';
                field.style.height = `${field.scrollHeight + 2}px`;
            };
            form.querySelectorAll('textarea').forEach((field) => {
                field.addEventListener('input', () => resize(field));
                resize(field);
            });
            form.querySelectorAll('details').forEach((panel) => {
                panel.addEventListener('toggle', () => {
                    if (panel.open) panel.querySelectorAll('textarea').forEach(resize);
                });
            });
            form.addEventListener('invalid', (event) => {
                let parent = event.target.parentElement;
                while (parent && parent !== form) {
                    if (parent.tagName === 'DETAILS') parent.open = true;
                    parent = parent.parentElement;
                }
            }, true);
            const weights = [...form.querySelectorAll('.edit-weight')];
            const total = document.getElementById('edit-weight-total');
            weights.forEach((field) => field.addEventListener('input', () => {
                const sum = weights.reduce((value, item) => value + Number(item.value), 0);
                total.textContent = `${sum}%`;
                total.parentElement.classList.toggle('edit-total-invalid', sum !== 100);
                field.closest('details').querySelector('.edit-rubric-weight').textContent = `${field.value}%`;
            }));
            form.querySelectorAll('[name$="[criterion]"]').forEach((field) => {
                field.addEventListener('input', () => {
                    field.closest('details').querySelector('.edit-rubric-caption').textContent = field.value;
                });
            });
            document.getElementById('level').addEventListener('change', (event) => {
                document.getElementById('edit-level-tag').textContent = event.target.value;
            });
        })();
    </script>
@endsection
