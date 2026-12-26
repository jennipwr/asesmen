@extends('layouts.index')

@section('title', 'Pertemuan & Materi')

@section('content')
    @php
        $statusPublikasi = ['' => 'Semua materi', 'published' => 'Terbit', 'draft' => 'Draf', 'archived' => 'Diarsipkan'];
        $total = $statistik->sum();
    @endphp

    <div class="materi-index">
        <header class="materi-header mb-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
                <div class="d-flex align-items-center gap-3">
                    <div class="materi-header-icon"><i class="ti ti-folder" aria-hidden="true"></i></div>
                    <div>
                        <div class="materi-header-label mb-1">MANAJEMEN PEMBELAJARAN</div>
                        <h1 class="h3 fw-bold mb-1">Pertemuan &amp; Materi</h1>
                        <p class="text-muted mb-0">Unggah dan kelola materi pembelajaran Proses Bisnis.</p>
                    </div>
                </div>
                <a class="btn btn-primary" href="{{ route('materi.create') }}">
                    <i class="ti ti-upload me-1" aria-hidden="true"></i> Unggah Materi
                </a>
            </div>
        </header>

        <div class="row row-cols-1 row-cols-sm-3 g-3 mb-4">
            @foreach ([['Total Materi', $total, 'ti-files', ''], ['Materi Terbit', $statistik->get('published', 0), 'ti-circle-check', 'materi-green'], ['Materi Draf', $statistik->get('draft', 0), 'ti-file-text', 'materi-orange']] as [$label, $jumlah, $ikon, $warna])
                <div class="col">
                    <div class="card h-100 mb-0">
                        <div class="card-body materi-stat d-flex align-items-center gap-3">
                            <div class="materi-stat-icon {{ $warna }}"><i class="ti {{ $ikon }}" aria-hidden="true"></i></div>
                            <div>
                                <p class="small text-muted mb-1">{{ $label }}</p>
                                <div class="h4 fw-bold mb-0">{{ $jumlah }}</div>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <section class="card mb-4" aria-labelledby="judul-akses-global">
            <div class="card-body p-3 p-lg-4">
                <form id="formAksesGlobal" method="POST" action="{{ route('materi.akses-global') }}">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" id="nilaiAksesGlobal" name="kunci_pertemuan_berikutnya" value="{{ $kunciGlobal ? 1 : 0 }}">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
                        <div class="d-flex align-items-start gap-3 flex-grow-1">
                            <div class="materi-stat-icon">
                                <i class="ti ti-lock" aria-hidden="true"></i>
                            </div>
                            <div>
                                <h2 class="h5 mb-1" id="judul-akses-global">Pengaturan Akses Pertemuan</h2>
                                <p class="small text-muted mb-1">
                                    Wajibkan ketuntasan materi sebelum melanjutkan ke pertemuan berikutnya.
                                </p>
                                <small class="text-muted">
                                    {{ $kunciGlobal ? 'Penguncian aktif untuk seluruh pertemuan.' : 'Seluruh pertemuan terbit dapat diakses.' }}
                                </small>
                            </div>
                        </div>
                        <div class="d-flex align-items-center gap-3">
                            <div class="form-check form-switch mb-0">
                                <input class="form-check-input" type="checkbox" role="switch"
                                    id="kunci-global"
                                    @checked($kunciGlobal)>
                                <label class="form-check-label" for="kunci-global">Kunci akses</label>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </section>

        <section class="card mb-0" aria-labelledby="judul-daftar-materi">
            <div class="card-body p-3 p-lg-4">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
                    <div>
                        <h2 class="h5 mb-1" id="judul-daftar-materi">Daftar Materi</h2>
                        <p class="small text-muted mb-0">Pantau pemrosesan dan publikasi materi.</p>
                    </div>
                    <form class="materi-search d-flex gap-2" method="GET" action="{{ route('materi.index') }}">
                        @if ($status !== '')
                            <input type="hidden" name="status" value="{{ $status }}">
                        @endif
                        <div class="materi-search-input flex-grow-1">
                            <i class="ti ti-search" aria-hidden="true"></i>
                            <input type="search" class="form-control" name="q" value="{{ $q }}" placeholder="Cari materi atau pertemuan..." maxlength="200" aria-label="Cari materi atau pertemuan">
                        </div>
                        <button type="submit" class="btn btn-primary">Cari</button>
                        @if ($q !== '')
                            <a class="btn btn-light" href="{{ route('materi.index', array_filter(['status' => $status], fn ($v) => $v !== '')) }}" aria-label="Hapus pencarian"><i class="ti ti-x"></i></a>
                        @endif
                    </form>
                </div>

                <nav class="materi-tabs mb-3" aria-label="Filter publikasi materi">
                    @foreach ($statusPublikasi as $nilai => $label)
                        <a class="materi-tab {{ $status === $nilai ? 'active' : '' }}" href="{{ route('materi.index', array_filter(['q' => $q, 'status' => $nilai], fn ($v) => $v !== '')) }}" @if ($status === $nilai) aria-current="page" @endif>
                            {{ $label }} <span>{{ $nilai === '' ? $total : $statistik->get($nilai, 0) }}</span>
                        </a>
                    @endforeach
                </nav>

                <div class="table-responsive">
                    <table class="table table-hover table-stack align-middle materi-table mb-0" aria-label="Daftar materi">
                        <thead>
                            <tr>
                                <th scope="col">Pertemuan</th>
                                <th scope="col">Materi</th>
                                <th scope="col" class="text-center">Topik</th>
                                <th scope="col">Pemrosesan</th>
                                <th scope="col">Publikasi</th>
                                <th scope="col" class="text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($daftar as $m)
                                @php
                                    $proses = $m->generasiBank;
                                    $nomor = str_pad((string) $m->pertemuan->nomor_pertemuan, 2, '0', STR_PAD_LEFT);
                                    [$labelProses, $warnaProses, $ikonProses] = match ($proses?->status) {
                                        'diproses' => ['Membentuk bank soal', 'materi-processing', 'ti-loader'],
                                        'gagal' => ['Pembentukan gagal', 'materi-failed', 'ti-circle-x'],
                                        'berhasil' => ['Berhasil', 'materi-done', 'ti-circle-check'],
                                        default => match ($m->status_pemrosesan) {
                                            'diproses' => ['Diproses', 'materi-processing', 'ti-loader'],
                                            'berhasil' => ['Berhasil', 'materi-done', 'ti-circle-check'],
                                            'gagal' => ['Gagal', 'materi-failed', 'ti-circle-x'],
                                            default => ['Belum diproses', 'materi-pending', 'ti-clock'],
                                        },
                                    };
                                    $sedangDiproses = $proses?->status === 'diproses' || $m->status_pemrosesan === 'diproses';
                                    $persen = $proses?->status === 'diproses' ? $proses->persentase() : null;
                                    $warnaPublikasi = match ($m->status_materi) {
                                        'published' => 'pill-success',
                                        'draft' => 'materi-pill-draft',
                                        default => 'pill-muted',
                                    };
                                @endphp
                                <tr @if ($persen !== null) data-bank-progress="{{ route('materi.bank-lama.status', $m) }}" @endif>
                                    <td data-label="Pertemuan">
                                        <div class="materi-cell">
                                            <div class="materi-meeting-label mb-1">PERTEMUAN {{ $nomor }}</div>
                                            <div class="fw-semibold text-break">{{ $m->pertemuan->judul_pertemuan }}</div>
                                        </div>
                                    </td>
                                    <td data-label="Materi">
                                        <div class="materi-document">
                                            <div class="materi-file-icon"><i class="ti ti-file-text" aria-hidden="true"></i></div>
                                            <div class="minw0">
                                                <div class="fw-semibold text-break">{{ $m->judul_materi }}</div>
                                                <div class="small text-muted text-break">{{ strtoupper($m->tipe_file) }} · {{ $m->nama_file_asli }}</div>
                                            </div>
                                        </div>
                                    </td>
                                    <td data-label="Topik" class="text-center"><span class="materi-topic-count">{{ $m->topik_count }}</span></td>
                                    <td data-label="Pemrosesan">
                                        <div class="materi-process-cell">
                                            <div class="materi-process-label {{ $warnaProses }}"><i class="ti {{ $ikonProses }}" aria-hidden="true"></i> {{ $labelProses }}</div>
                                            @if ($persen !== null)
                                                <div class="d-flex align-items-center gap-2 mt-2">
                                                    <div class="progress materi-progress flex-grow-1" role="progressbar" aria-label="Progres pembentukan bank soal" aria-valuenow="{{ $persen }}" aria-valuemin="0" aria-valuemax="100">
                                                        <div class="progress-bar" style="width: {{ $persen }}%"></div>
                                                    </div>
                                                    <span class="small text-muted" data-bank-persen>{{ $persen }}%</span>
                                                </div>
                                                <small class="text-muted" data-bank-pesan></small>
                                            @endif
                                        </div>
                                    </td>
                                    <td data-label="Publikasi"><span class="pill {{ $warnaPublikasi }}">{{ $statusPublikasi[$m->status_materi] ?? '—' }}</span></td>
                                    <td data-label="Aksi" class="text-end">
                                        <div class="materi-actions">
                                            <a class="materi-action materi-action-view" href="{{ route('materi.show', $m) }}" title="Lihat detail" aria-label="Lihat detail {{ $m->judul_materi }}"><i class="ti ti-eye" aria-hidden="true"></i></a>
                                            <button type="button" class="materi-action materi-action-delete" data-bs-toggle="modal" data-bs-target="#hapusMateriModal" data-url="{{ route('materi.destroy', $m) }}" data-nama="{{ $m->judul_materi }}" data-pertemuan="Pertemuan {{ $nomor }} · {{ $m->pertemuan->judul_pertemuan }}" title="{{ $sedangDiproses ? 'Materi sedang diproses' : 'Hapus materi' }}" aria-label="Hapus {{ $m->judul_materi }}" @disabled($sedangDiproses)><i class="ti ti-trash" aria-hidden="true"></i></button>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="materi-empty-cell">
                                        <div class="materi-empty-icon"><i class="ti ti-file-off" aria-hidden="true"></i></div>
                                        <h3 class="h6 mb-1">{{ $q !== '' || $status !== '' ? 'Materi tidak ditemukan' : 'Belum ada materi' }}</h3>
                                        <p class="small text-muted mb-3">{{ $q !== '' || $status !== '' ? 'Coba kata kunci atau filter lainnya.' : 'Unggah materi untuk memulai.' }}</p>
                                        <a class="btn btn-outline-primary btn-sm" href="{{ $q !== '' || $status !== '' ? route('materi.index') : route('materi.create') }}">{{ $q !== '' || $status !== '' ? 'Reset Filter' : 'Unggah Materi' }}</a>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($daftar->total() > 0)
                    <div class="materi-pagination d-flex flex-wrap justify-content-between align-items-center gap-3 mt-3">
                        <span class="small text-muted">Menampilkan {{ $daftar->firstItem() ?? 0 }}–{{ $daftar->lastItem() ?? 0 }} dari {{ $daftar->total() }} materi</span>
                        @if ($daftar->hasPages())
                            {{ $daftar->links('pagination::bootstrap-5') }}
                        @endif
                    </div>
                @endif
            </div>
        </section>
    </div>

    @include('materi._hapus')

    <div class="modal fade materi-modal" id="aksesGlobalModal" tabindex="-1"
        aria-labelledby="judulKonfirmasiAkses" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-body p-4">
                    <div class="d-flex justify-content-end">
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="text-center mb-3">
                        <div class="materi-modal-icon bg-primary-subtle text-primary">
                            <i class="ti ti-lock" id="ikonKonfirmasiAkses" aria-hidden="true"></i>
                        </div>
                        <h2 class="h4 mb-2" id="judulKonfirmasiAkses"></h2>
                        <p class="text-muted mb-0" id="pesanKonfirmasiAkses"></p>
                    </div>
                    <p class="small text-muted mb-0 text-center">
                        Perubahan berlaku untuk seluruh mahasiswa. Nilai dan riwayat asesmen tidak berubah.
                    </p>
                </div>
                <div class="modal-footer border-0 px-4 pb-4 pt-0">
                    <button type="button" class="btn btn-light flex-fill" data-bs-dismiss="modal">Batal</button>
                    <button type="button" class="btn btn-primary flex-fill" id="simpanAksesGlobal">Simpan</button>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('ExtraCSS')
    <link rel="stylesheet" href="{{ asset('assets/css/materi/index.css') }}">
@endsection

@section('ExtraJS')
    <script src="{{ asset('assets/js/materi/index.js') }}"></script>
    <script src="{{ asset('assets/js/materi/akses-global.js') }}"></script>
@endsection
