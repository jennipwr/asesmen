@php
    $kolom = ['nrp', 'nama', 'email', 'angkatan', 'program_studi'];
    $contoh = [
        ['2372001', 'John Doe', 'john@example.com', '2023', 'Teknik Informatika'],
        ['2372002', 'Jane Doe', 'jane@example.com', '2023', 'Teknik Informatika'],
    ];
@endphp

<div class="modal fade" id="imporMahasiswaModal" tabindex="-1" aria-labelledby="imporJudul" aria-hidden="true"
     data-kolom="{{ json_encode($kolom) }}" data-url-cek="{{ route('akun.impor.cek') }}"
     data-url-impor="{{ route('akun.impor') }}" data-token="{{ csrf_token() }}">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-xl akun-impor-dialog">
        <div class="modal-content">
            <div class="modal-header px-4 py-3">
                <div class="d-flex align-items-center gap-3">
                    <div class="akun-section-icon"><i class="ti ti-file-spreadsheet"></i></div>
                    <div>
                        <h2 class="modal-title h5 mb-1" id="imporJudul">Impor Mahasiswa</h2>
                        <p class="small text-muted mb-0" id="imporLangkah">Unggah berkas CSV mahasiswa.</p>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>

            <div class="modal-body px-4 py-3">
                <label class="zona-unggah impor-upload-ringkas mb-3" for="berkas">
                    <span class="impor-upload-icon"><i class="ti ti-cloud-upload"></i></span>
                    <span class="impor-upload-text">
                        <span class="d-block fw-semibold">Pilih berkas CSV</span>
                        <span class="small text-muted">CSV UTF-8 · Maks. 1 MB · 500 akun</span>
                    </span>
                    <input type="file" class="form-control impor-file" id="berkas" accept=".csv,text/csv">
                </label>

                <div id="imporInfo" class="alert d-none" role="status" aria-live="polite"></div>
                <div id="imporContoh">
                    <div class="akun-info-box impor-panduan mb-3">
                        <i class="ti ti-info-circle text-primary fs-5" aria-hidden="true"></i>
                        <div>
                            <div class="fw-semibold mb-1">Format berkas</div>
                            <p class="small text-muted mb-0">
                                Simpan Excel sebagai CSV UTF-8. Gunakan 5 kolom berikut.
                                NRP, nama, dan email wajib diisi serta NRP dan email tidak boleh ganda.
                            </p>
                        </div>
                    </div>
                    <h3 class="h6 mb-2">Contoh format CSV</h3>
                    <div class="table-responsive border rounded-3">
                        <table class="table table-contoh mb-0">
                            <thead><tr>
                                @foreach ($kolom as $namaKolom)
                                    <th>{{ $namaKolom }}</th>
                                @endforeach
                            </tr></thead>
                            <tbody>
                                @foreach ($contoh as $baris)
                                    <tr>
                                        @foreach ($baris as $isi)
                                            <td>{{ $isi }}</td>
                                        @endforeach
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                <div id="imporPratinjau" class="d-none">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                        <div>
                            <h3 class="h6 mb-1">Pratinjau Data</h3>
                            <p class="small text-muted mb-0">Edit atau hapus baris jika diperlukan.</p>
                        </div>
                        <span class="pill pill-muted" id="imporJumlah">0 mahasiswa</span>
                    </div>
                    <div class="table-responsive border rounded-3 impor-tabel-scroll" tabindex="0"
                         aria-label="Tabel pratinjau mahasiswa">
                        <table class="table table-edit align-middle mb-0">
                            <thead><tr>
                                <th>NRP</th><th>Nama</th><th>Email</th><th>Angkatan</th>
                                <th>Program Studi</th><th>Aksi</th>
                            </tr></thead>
                            <tbody></tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="impor-password-panel d-none" id="imporPasswordPanel">
                <div class="impor-password-field">
                    <label for="imporPassword" class="form-label mb-1">
                        Password awal seluruh akun <span class="text-danger">*</span>
                    </label>
                    <div class="input-group">
                        <input type="password" class="form-control" id="imporPassword" name="password"
                               value="mahasiswa123" autocomplete="new-password" minlength="8" maxlength="72">
                        <button type="button" class="btn btn-outline-secondary" id="toggleImporPassword"
                                aria-label="Tampilkan password" aria-pressed="false">
                            <i class="ti ti-eye"></i>
                        </button>
                    </div>
                    <div class="form-text">Minimal 8 karakter. Bisa diubah.</div>
                    <div class="small text-danger" id="imporPasswordError" aria-live="polite"></div>
                </div>
            </div>
            <div class="modal-footer px-4 py-3">
                <button type="button" class="btn btn-light px-4" data-bs-dismiss="modal">Batal</button>
                <button type="button" class="btn btn-primary px-4 d-none" id="imporKirim" disabled>
                    <i class="ti ti-upload me-1"></i> Impor Mahasiswa
                </button>
            </div>
        </div>
    </div>
</div>
