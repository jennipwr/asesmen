@php
    $status = match (true) {
        $j['batal'] => ['Dibatalkan', 'muted'],
        $j['benar'] === true => ['Benar', 'success'],
        $j['benar'] === false => ['Salah', 'danger'],
        default => ['Belum dinilai', 'muted'],
    };
    $laporanSoal = $laporan->get($soal->getKey());
@endphp

<article class="riwayat-review">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div class="fw-semibold">
            Soal {{ str_pad((string) $soal->nomor_urut, 2, '0', STR_PAD_LEFT) }}
            <span class="small text-muted fw-normal">· {{ $soal->topik?->nama_topik ?? 'Topik' }}</span>
        </div>
        <span class="riwayat-pill riwayat-{{ $status[1] }}">{{ $status[0] }}</span>
    </div>
    <p class="fw-semibold prewrap mb-3">{{ $soal->pertanyaan_snapshot }}</p>

    <ul class="list-unstyled d-grid gap-2 mb-3">
        @foreach ($soal->opsi_snapshot ?? [] as $opsi)
            @php
                $label = $opsi['label_opsi'];
                $dipilih = $label === $j['dipilih'];
                $kunci = $label === $j['kunci'];
                $warna = $kunci ? 'review-benar' : ($dipilih && $j['kunci'] !== null ? 'review-salah' : '');
            @endphp
            <li class="riwayat-opsi {{ $warna }} d-flex flex-wrap justify-content-between align-items-center gap-2">
                <span class="text-break"><strong>{{ $label }}.</strong> {{ $opsi['isi_opsi'] ?? '[Opsi gambar]' }}</span>
                @if ($kunci || $dipilih)
                    <small class="fw-semibold">
                        @if ($kunci) <i class="ti ti-check"></i> Kunci @endif
                        @if ($kunci && $dipilih) · @endif
                        @if ($dipilih) Pilihan mahasiswa @endif
                    </small>
                @endif
            </li>
        @endforeach
    </ul>
    
    <div class="d-flex flex-wrap gap-3 small mb-3">
        <span>Keyakinan: <strong>{{ $labelKeyakinan[$j['level']] ?? '—' }}</strong></span>
        <span>CBM: <strong>{{ $formatPoin($j['poin']) }}</strong></span>
        @if ($soal->jawaban_benar_koreksi !== null && ! $j['batal'])
            <span class="riwayat-pill riwayat-biru">Kunci terkoreksi</span>
        @endif
    </div>

    <div class="riwayat-info">
        <h3 class="h6 mb-2">Pembahasan</h3>
        <p class="prewrap mb-0">{{ $soal->penjelasan_snapshot ?: 'Pembahasan belum tersedia.' }}</p>
        @if (! empty($soal->metadata_soal_snapshot['kutipan_sumber']))
            <p class="small text-muted prewrap mt-2 mb-0">Sumber: {{ $soal->metadata_soal_snapshot['kutipan_sumber'] }}</p>
        @endif
    </div>

    @if ($laporanSoal)
        <a class="d-inline-flex align-items-center gap-1 small fw-semibold mt-3" href="{{ route('laporan.show', $laporanSoal) }}">
            <i class="ti ti-flag"></i> {{ $labelLaporan[$laporanSoal->status_laporan] ?? 'Laporan tersimpan' }}
            <i class="ti ti-chevron-right"></i>
        </a>
    @endif
</article>
