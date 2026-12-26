@php
    $rekomendasiEvidence = app(\App\Services\RekomendasiMateriEvidence::class)
        ->susun($percobaan, $reviewEnabled);
@endphp

@if ($rekomendasiEvidence)
    <p class="ar-muted">Pelajari kembali bagian materi sesuai hasil asesmen ini.</p>

    @foreach ($rekomendasiEvidence as $grup)
        @php
            $h = $grup['hasil'];
            $materi = $grup['materi'];
        @endphp

        <div class="ar-recommend">
            <div class="ar-between">
                <strong>Topik: {{ $namaBersih($h->topik?->nama_topik) }}</strong>
                <strong class="{{ $h->persentase < $kkm ? 'text-warning' : 'text-primary' }}">
                    {{ $formatNilai($h->persentase) }}
                </strong>
            </div>
            <p class="ar-muted mb-2">
                {{ $h->persentase < $kkm ? 'Prioritas remedial' : 'Penguatan pemahaman' }}
            </p>

            @forelse ($grup['bagian'] as $bagian)
                @if ($loop->iteration === 2)
                    <details class="ar-essay-details"><summary>Lihat {{ count($grup['bagian']) - 1 }} bagian lainnya</summary>
                @endif
                <div class="border rounded-3 p-3 mb-2">
                    <strong>{{ $bagian['judul'] }}</strong>
                    <p class="ar-muted mb-2">
                        {{ $bagian['prioritas'] >= 3 ? 'Pelajari kembali konsep terkait.' : 'Perkuat pemahaman dan keyakinan pada konsep ini.' }}
                    </p>
                    <div class="ar-between ar-wrap">
                        <small class="ar-muted">Halaman {{ implode(', ', $bagian['halaman']) }}</small>
                        <a
                            href="{{ route('latihan.pratinjau', ['materi' => $materi, 'highlight' => 1, 'percobaan' => $percobaan->getKey()]) }}#page={{ $bagian['halaman'][0] }}"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="ar-link"
                        >
                            Lihat materi <i class="ti ti-external-link"></i>
                        </a>
                    </div>
                </div>
                @if ($loop->last && $loop->iteration > 1)
                    </details>
                @endif
            @empty
                <p class="ar-muted mb-2">Pelajari kembali konsep pada topik ini. Rujukan halaman spesifik belum tersedia.</p>
                <a href="{{ route('latihan.detail', $pertemuan) }}" class="ar-link">
                    Buka materi pertemuan <i class="ti ti-arrow-right"></i>
                </a>
            @endforelse
        </div>
    @endforeach
@else
    <p class="ar-muted">Belum ada bagian materi yang dapat direkomendasikan dari jawaban ini.</p>
@endif
