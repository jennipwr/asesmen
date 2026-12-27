@php
    $jawabanUraian = $itemSoal->jawaban;
    $rubrik = $itemSoal->rubrik_snapshot ?? [];
    $finalUraian = $jawabanUraian?->status_penilaian === 'final' && $jawabanUraian->skor_normalisasi !== null;
@endphp
<div class="ar-essay-answer">
    <div class="d-flex justify-content-between gap-2 mb-2">
        <strong>Jawaban mahasiswa</strong>
        <strong>{{ $finalUraian ? number_format($jawabanUraian->skor_normalisasi * 100, 2, ',', '.') . '%' : 'Belum dinilai' }}</strong>
    </div>
    
        <p class="prewrap text-break mb-0">{{ $jawabanUraian?->jawaban_teks ?? '—' }}</p>
    </div>
<section class="ar-essay-evaluation">
    <h3>Hasil penilaian</h3>

@if ($finalUraian)
    <div class="ar-essay-score">
        
        <h4 class="h6 fw-semibold mt-3">Rincian penilaian</h4>
        @forelse ($jawabanUraian->detail_rubrik_json ?? [] as $detail)
            @if (is_array($detail))
                <div class="border-top py-2 small">
                    @if (isset($detail['criterion_id'], $detail['score'], $detail['max_score']) && is_string($detail['criterion_id']) && preg_match('/^R[0-9]+$/D', $detail['criterion_id']) && is_numeric($detail['score']) && is_numeric($detail['max_score']) && $detail['max_score'] > 0)
                        @php
                            $index = (int) substr($detail['criterion_id'], 1) - 1;
                            $persen = max(0, min(100, 100 * $detail['score'] / $detail['max_score']));
                        @endphp
                        <div class="d-flex justify-content-between gap-2 mb-2">
                            <strong>{{ $rubrik[$index]['criterion'] ?? $detail['criterion_id'] }}</strong>
                            <strong>{{ $detail['score'] }}/{{ $detail['max_score'] }}</strong>
                        </div>
                        <div class="progress mb-2" role="progressbar" aria-label="Skor kriteria" aria-valuenow="{{ $persen }}" aria-valuemin="0" aria-valuemax="100">
                            <div class="progress-bar" style="width: {{ $persen }}%"></div>
                        </div>
                        <p class="prewrap text-break mb-0">{{ $detail['feedback'] ?? '—' }}</p>
                    @else
                    @foreach (['criterion'=>'Kriteria','kriteria'=>'Kriteria','index'=>'Indeks kriteria','level'=>'Capaian','score'=>'Skor','skor'=>'Skor','reason'=>'Alasan','alasan'=>'Alasan','quote'=>'Kutipan jawaban'] as $key => $label)
                        @if (isset($detail[$key]) && is_scalar($detail[$key]))<div class="text-break"><strong>{{ $label }}:</strong> {{ $detail[$key] }}</div>@endif
                    @endforeach
                    @endif
                </div>
            @endif
        @empty
            <p class="prewrap text-break">{{ $jawabanUraian->umpan_balik ?: 'Rincian penilaian belum tersedia.' }}</p>
        @endforelse

    </div>
@endif

        @unless ($finalUraian)
            <p class="ar-muted">Jawaban uraian belum selesai dinilai.</p>
        @endunless
    <details class="ar-essay-details">
        <summary>Pembahasan &amp; contoh jawaban acuan</summary>
        <div class="ar-explanation">
            <h4><i class="ti ti-bulb"></i> Pembahasan</h4>
            <p class="prewrap mb-0">{{ trim($itemSoal->penjelasan_snapshot ?? '') ?: 'Pembahasan belum tersedia.' }}</p>
            @if ($kutipan)
                <div class="ar-source">
                    <div class="ar-source-heading">
                        <small>Kutipan sumber materi</small>
                        @if ($sumberUrl)
                            <a class="ar-link" href="{{ $sumberUrl }}" target="_blank" rel="noopener noreferrer">Lihat sumber PDF <i class="ti ti-external-link"></i></a>
                        @endif
                    </div>
                    <p class="prewrap mb-0">{{ $kutipan }}</p>
                </div>
            @endif
        </div>
        @if ($finalUraian)
        @if ($itemSoal->jawaban_acuan_snapshot)
            <details class="ar-essay-details">
    <summary>Contoh jawaban acuan</summary>
            <p class="prewrap text-break mb-0">{{ $itemSoal->jawaban_acuan_snapshot }}</p>
</details>
        @endif
        @endif
    </details>
</section>
