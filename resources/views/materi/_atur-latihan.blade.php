@php
    $bisaAtur = !$proses && !$adaJobBank && $topik->count() >= 3
        && $pertemuan->status_pertemuan === 'draft'
        && !$pertemuan->percobaan()->exists()
        && $pertemuan->materi()->count() === 1
        && $topik->every(fn ($t) => !$t->soal()->exists());
    $pilihanPertemuan = \App\Models\Pertemuan::where('status_pertemuan', '!=', 'archived')
        ->get()
        ->keyBy('nomor_pertemuan');
    $nomorSaatIni = (int) $pertemuan->nomor_pertemuan;
    $nomorDipilih = (int) old('nomor_pertemuan', $nomorSaatIni);
    $jumlahTersedia = collect(range(1, 16))->filter(
        fn ($nomor) => $nomor === $nomorSaatIni || !$pilihanPertemuan->has($nomor)
    )->count();
    $pohonTopik = [];
    foreach ($topik as $t) {
        $pohon = [];
        foreach (collect($t->subtopik_json)->filter(fn ($s) => is_string($s)) as $path) {
            $bagian = array_filter(array_map('trim', explode(' > ', $path)));
            $cabang = &$pohon;
            foreach ($bagian as $nama) {
                $cabang[$nama] ??= [];
                $cabang = &$cabang[$nama];
            }
            unset($cabang);
        }
        $pohonTopik[$t->getKey()] = $pohon;
    }
    $jumlahSubtopik = array_sum(array_map('count', $pohonTopik));
@endphp

<div id="stage2-materi">
    <section class="card detail-card mb-3">
        <div class="card-body p-3 p-lg-4">
            <div class="d-flex justify-content-between mb-2">
                <h2 class="h6 mb-0">Ekstraksi materi selesai</h2>
                <strong class="text-success">100%</strong>
            </div>
            <div class="progress detail-progress" role="progressbar" aria-label="Ekstraksi selesai" aria-valuenow="100" aria-valuemin="0" aria-valuemax="100">
                <div class="progress-bar bg-success w-100"></div>
            </div>
        </div>
    </section>

    <div class="stage2-grid mb-3">
        <section class="card detail-card mb-0" id="informasi-materi">
            <div class="card-body stage2-body">
                <div class="detail-section-heading mb-3">
                    <div class="detail-icon"><i class="ti ti-calendar-event"></i></div>
                    <div>
                        <h2 class="h5 mb-1">Informasi pertemuan</h2>
                        <p class="small text-muted mb-0">Identitas dan dokumen sumber pembelajaran.</p>
                    </div>
                </div>
                <div class="stage2-identity mb-3">
                    <div>
                    <label class="form-label" for="nomor-pertemuan">Pertemuan ke- <span class="text-danger">*</span></label>
                    <div class="materi-picker" data-pertemuan-picker>
                        <select class="form-select" id="nomor-pertemuan" name="nomor_pertemuan"  required form="form-pengaturan-latihan" @disabled(!$bisaAtur)>
                            <option value="" disabled>Pilih pertemuan</option>
                            @for ($nomor = 1; $nomor <= 16; $nomor++)
                                @php
                                    $item = $pilihanPertemuan->get($nomor);
                                    $terisi = $nomor !== $nomorSaatIni && $pilihanPertemuan->has($nomor);
                                @endphp
                                <option value="{{ $nomor }}" data-judul="{{ $item?->judul_pertemuan }}" data-status="{{ $terisi ? 'terisi' : 'baru' }}" @disabled($terisi) @selected($nomor === $nomorDipilih)>
                                    Pertemuan {{ str_pad((string) $nomor, 2, '0', STR_PAD_LEFT) }}{{ $terisi ? ' — Sudah terisi' : ($item ? ' — Belum ada materi' : '') }}
                                </option>
                            @endfor
                        </select>
                        <button type="button" class="materi-picker-trigger" id="pilih-pertemuan" data-picker-trigger aria-expanded="false" aria-controls="daftar-pilihan-pertemuan" aria-label="Pilih pertemuan"  hidden>
                            <i class="ti ti-calendar-event materi-picker-icon" aria-hidden="true"></i>
                            <span class="materi-picker-value" data-picker-value>Pilih pertemuan</span>
                            <i class="ti ti-chevron-down materi-picker-chevron" aria-hidden="true"></i>
                        </button>
                        <div class="materi-picker-panel" id="daftar-pilihan-pertemuan" data-picker-panel role="group" aria-label="Daftar pilihan pertemuan" hidden>
                            <div class="materi-picker-head">
                                <strong>Pilih pertemuan</strong>
                                <span>{{ $jumlahTersedia }} dapat dipilih</span>
                            </div>
                            <div class="materi-picker-list">
                                @for ($nomor = 1; $nomor <= 16; $nomor++)
                                    @php
                                        $item = $pilihanPertemuan->get($nomor);
                                        $terisi = $nomor !== $nomorSaatIni && $pilihanPertemuan->has($nomor);
                                    @endphp
                                    <button type="button" class="materi-picker-option" data-picker-option="{{ $nomor }}" @disabled($terisi)>
                                        <span class="materi-picker-number">{{ str_pad((string) $nomor, 2, '0', STR_PAD_LEFT) }}</span>
                                        <span class="materi-picker-description">
                                            <span class="materi-picker-name">{{ $item?->judul_pertemuan ?: 'Pertemuan '.str_pad((string) $nomor, 2, '0', STR_PAD_LEFT) }}</span>
                                            <span class="materi-picker-status {{ $terisi ? 'status-terisi' : ($item ? 'status-kosong' : 'status-baru') }}">{{ $nomor === $nomorSaatIni ? 'Pertemuan saat ini' : ($terisi ? 'Nomor sudah digunakan' : 'Belum dibuat') }}</span>
                                        </span>
                                        <i class="ti {{ $terisi ? 'ti-lock' : 'ti-check' }} materi-picker-mark" aria-hidden="true"></i>
                                    </button>
                                @endfor
                            </div>
                        </div>
                    </div>
                    <div class="small text-danger mt-1" data-picker-error hidden>Pilih nomor pertemuan terlebih dahulu.</div>
                        @error('nomor_pertemuan')
                            <p class="small text-danger mb-0">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label class="form-label" for="judul-pertemuan">Nama pertemuan <span class="text-danger">*</span></label>
                        <input class="form-control materi-judul-input" id="judul-pertemuan" type="text" name="judul_pertemuan" maxlength="200" value="{{ old('judul_pertemuan', $pertemuan->judul_pertemuan) }}" form="form-pengaturan-latihan" aria-label="Nama pertemuan" @disabled(!$bisaAtur) required>
                        @error('judul_pertemuan')
                            <p class="small text-danger mb-0">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
                <h3 class="h6 mb-2">Materi pembelajaran</h3>
                <div class="detail-file">
                    <div class="detail-file-icon"><i class="ti ti-file-text" aria-hidden="true"></i></div>
                    <div class="flex-grow-1 minw0">
                        <div class="fw-semibold text-break">{{ $materi->nama_file_asli }}</div>
                        <span class="small text-muted">Dokumen {{ strtoupper($tipe) }}</span>
                    </div>
                    @if ($tipe === 'pdf')
                        <a class="btn btn-outline-primary btn-sm text-nowrap" href="{{ route('materi.berkas', $materi) }}" target="_blank" rel="noopener noreferrer">
                            Buka PDF <i class="ti ti-external-link ms-1"></i>
                        </a>
                    @endif
                </div>
                <div class="stage2-counts mt-3">
                    <div><i class="ti ti-layers-subtract" aria-hidden="true"></i><strong>{{ $topik->count() }}</strong><span>Topik pembelajaran</span></div>
                    <div><i class="ti ti-list-details" aria-hidden="true"></i><strong>{{ $jumlahSubtopik }}</strong><span>Subtopik</span></div>
                </div>
            </div>
        </section>

        <section class="card detail-card mb-0" id="pengaturan-latihan">
            <div class="card-body stage2-body">
                <div class="detail-section-heading mb-3">
                    <div class="detail-icon"><i class="ti ti-adjustments"></i></div>
                    <div>
                        <h2 class="h5 mb-1">Pengaturan latihan</h2>
                        <p class="small text-muted mb-0">Atur kuota soal dan batas penguasaan.</p>
                    </div>
                </div>
                <form id="form-pengaturan-latihan" method="POST" action="{{ route('materi.pengaturan', $materi) }}">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="lanjut_bank" value="1">
                    <div class="detail-kkm mb-3">
                        <div class="d-flex justify-content-between align-items-center gap-2">
                            <div>
                                <label class="fw-semibold" for="stage2-kkm">Batas KKM per topik</label>
                                <div class="small text-muted">Batas penguasaan minimum</div>
                            </div>
                            <strong class="stage2-kkm-number" data-kkm-value>{{ old('kkm', $kkm) }}%</strong>
                        </div>
                        <input class="form-range stage2-range" id="stage2-kkm" type="range" name="kkm" min="0" max="100" step="1" value="{{ old('kkm', $kkm) }}" @disabled(!$bisaAtur)>
                        <div class="d-flex justify-content-between small text-muted">
                            @foreach ([0, 25, 50, 75, 100] as $tick)
                                <span>{{ $tick }}%</span>
                            @endforeach
                        </div>
                        @error('kkm')
                            <p class="text-danger small mb-0">{{ $message }}</p>
                        @enderror
                    </div>
                    @if ($bisaAtur)
                        @include('materi._blueprint-tahap-dua')
                    @else
                        <div class="stage2-quota-grid mb-3">
                            <div><label class="form-label">Minimum soal per topik</label><div class="detail-value">{{ $topik->first()?->kuota_soal_awal ?? 0 }} soal</div></div>
                            <div><label class="form-label">Total soal latihan awal</label><div class="stage2-total">{{ $kuota }} soal</div></div>
                        </div>
                        @if ($topik->isNotEmpty() && $topik->every(fn ($t) => is_array($t->blueprint_bloom_json)))
                            @include('materi._bloom-terkunci')
                        @endif
                    @endif
                    <input type="hidden" name="tampilkan_tinjauan_jawaban" value="0">
                    <div class="form-check form-switch d-flex justify-content-between align-items-center gap-2 ps-0 pt-3 mb-0">
                        <label class="form-check-label" for="detail-tinjauan-jawaban">Tampilkan tinjauan jawaban mahasiswa</label>
                        <input class="form-check-input flex-shrink-0 m-0" type="checkbox" role="switch" id="detail-tinjauan-jawaban" name="tampilkan_tinjauan_jawaban" value="1" @checked(old('tampilkan_tinjauan_jawaban', $pertemuan->tampilkan_tinjauan_jawaban))>
                    </div>
                </form>
            </div>
        </section>
    </div>

    <section class="card detail-card mb-3" id="kesiapan-bank">
        <div class="card-body stage2-body">
            <div class="d-flex justify-content-between align-items-center gap-2 mb-3">
                <div class="detail-section-heading">
                    <div class="detail-icon"><i class="ti ti-list-details"></i></div>
                    <div>
                        <h2 class="h5 mb-1">Hasil ekstraksi materi</h2>
                        <p class="small text-muted mb-0">Topik dan subtopik yang diidentifikasi dari dokumen pembelajaran.</p>
                    </div>
                </div>
            </div>
            <div class="stage2-tree" data-stage2-tree>
                <div class="stage2-tree-header"><span>Topik dan subtopik</span><span>Kuota awal</span></div>
                @foreach ($topik as $t)
                    <details class="stage2-topic">
                        <summary>
                            <i class="ti ti-chevron-right" aria-hidden="true"></i>
                            <strong>{{ $t->nama_topik }}</strong>
                            <span data-stage2-quota>{{ $t->kuota_soal_awal }} soal</span>
                        </summary>
                        <div class="stage2-children">
                            @include('materi._subtopik-tree', ['nodes' => $pohonTopik[$t->getKey()]])
                        </div>
                    </details>
                @endforeach
            </div>
        </div>
    </section>
    <section class="card detail-card mb-3">
        <div class="card-body stage2-footer">
            <span class="small text-muted">Pastikan pengaturan latihan sudah sesuai sebelum melanjutkan.</span>
            <button class="btn btn-primary" type="submit" form="form-pengaturan-latihan">Simpan &amp; lanjutkan <i class="ti ti-arrow-right ms-3"></i></button>
        </div>
    </section>
</div>
