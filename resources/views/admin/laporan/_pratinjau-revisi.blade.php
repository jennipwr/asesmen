@php
    $namaField = [
        'pertanyaan' => 'Pertanyaan',
        'penjelasan_jawaban' => 'Penjelasan jawaban',
        'jawaban_acuan' => 'Jawaban acuan',
        'alternatif_jawaban' => 'Alternatif jawaban',
        'opsi' => 'Pilihan dan kunci jawaban',
        'rubrik_json' => 'Rubrik penilaian',
    ];
@endphp

<div class="border rounded-3 p-3 mb-3">
    <h3 class="h6 fw-semibold mb-1">Usulan perubahan soal</h3>
    <p class="small text-muted mb-3">
        Perbandingan menggunakan versi bank soal saat ini, bukan urutan opsi mahasiswa.
        Bagian lain tidak diubah. Soal tetap dikarantina sampai revisi disetujui.
    </p>

    @foreach ($beda as $field => $nilai)
        <section class="mb-3">
            <h4 class="h6 mb-2">{{ $namaField[$field] }}</h4>

            <div class="row g-2">
                @foreach (['sebelum' => 'Sebelum', 'sesudah' => 'Sesudah'] as $sisi => $judul)
                    <div class="col-12 col-md-6">
                        <div class="border rounded p-2 h-100 {{ $sisi === 'sesudah' ? 'border-success' : '' }}">
                            <div class="small fw-semibold mb-2 {{ $sisi === 'sesudah' ? 'text-success' : 'text-muted' }}">
                                {{ $judul }}
                            </div>

                            @if ($field === 'opsi')
                                @foreach ($nilai[$sisi] as $opsi)
                                    <div class="border-bottom pb-2 mb-2">
                                        <div class="laporan-text small">
                                            <strong>{{ $opsi['label_opsi'] }}.</strong>
                                            {{ $opsi['isi_opsi'] }}
                                        </div>

                                        @if ($opsi['is_benar'])
                                            <span class="badge bg-success">Kunci jawaban</span>
                                        @endif
                                    </div>
                                @endforeach
                            @elseif ($field === 'rubrik_json')
                                @foreach ($nilai[$sisi] ?? [] as $rubrik)
                                    <div class="small border-bottom pb-2 mb-2">
                                        <strong class="laporan-text">{{ $rubrik['criterion'] ?? '—' }}</strong>
                                        <div class="text-muted">Bobot {{ $rubrik['weight'] ?? '—' }}</div>
                                        <div class="laporan-text">Penuh: {{ $rubrik['full'] ?? '—' }}</div>
                                        <div class="laporan-text">Sebagian: {{ $rubrik['partial'] ?? '—' }}</div>
                                        <div class="laporan-text">Nol: {{ $rubrik['zero'] ?? '—' }}</div>
                                    </div>
                                @endforeach
                            @else
                                <div class="laporan-text small">{{ $nilai[$sisi] ?? '—' }}</div>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </section>
    @endforeach
</div>
