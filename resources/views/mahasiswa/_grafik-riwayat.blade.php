    {{-- Grafik Perkembangan Hasil Latihan --}}
    <section class="card dash-panel student-chart-panel mb-0">
        <div class="dash-heading">
            <div>
                <h2>Perkembangan hasil latihan</h2>
                <p>Skor final terakhir dan KKM setiap pertemuan.</p>
            </div>
        </div>

        @if ($adaHasilFinal)
            @php
                $lebar = max(760, 90 + $grafik->count() * 62);
                $x = fn ($i) => 42 + ($lebar - 62) * ($i + 0.5) / $grafik->count();
                $y = fn ($n) => 180 - 1.5 * max(0, min(100, $n));
                $format = fn ($n) => rtrim(rtrim(number_format($n, 2, ',', '.'), '0'), ',');
            @endphp

            <div class="student-chart-scroll" tabindex="0" aria-label="Grafik hasil latihan">
                <svg
                    class="student-chart"
                    viewBox="0 0 {{ $lebar }} 208"
                    data-min-width="{{ max(320, 90 + $grafik->count() * 62) }}"
                    preserveAspectRatio="xMidYMid meet"
                    role="img"
                    aria-label="Skor final terakhir dan KKM per pertemuan"
                >
                    {{-- Garis Grid Y-Axis --}}
                    @foreach ([0, 25, 50, 75, 100] as $n)
                        <line
                            x1="40"
                            y1="{{ $y($n) }}"
                            x2="{{ $lebar - 15 }}"
                            y2="{{ $y($n) }}"
                            class="student-gridline"
                        />
                        <text x="30" y="{{ $y($n) + 4 }}" text-anchor="end">{{ $n }}</text>
                    @endforeach

                    {{-- Area Skor --}}
                    @foreach ($grafik as $i => $p)
                        @php $prev = $grafik->get($i - 1); @endphp
                        @if ($prev && $p['nilai'] !== null && $prev['nilai'] !== null)
                            <path
                                d="M{{ $x($i - 1) }} 180 L{{ $x($i - 1) }} {{ $y($prev['nilai']) }} L{{ $x($i) }} {{ $y($p['nilai']) }} L{{ $x($i) }} 180 Z"
                                class="student-score-area"
                            />
                        @endif
                    @endforeach

                    {{-- Garis KKM & Skor --}}
                    @foreach ($grafik as $i => $p)
                        @php $prev = $grafik->get($i - 1); @endphp
                        @if ($prev && $prev['kkm'] !== null && $p['kkm'] !== null)
                            <line
                                x1="{{ $x($i - 1) }}"
                                y1="{{ $y($prev['kkm']) }}"
                                x2="{{ $x($i) }}"
                                y2="{{ $y($p['kkm']) }}"
                                class="student-kkm-line"
                            />
                        @endif

                        @if ($prev && $p['nilai'] !== null && $prev['nilai'] !== null)
                            <line
                                x1="{{ $x($i - 1) }}"
                                y1="{{ $y($prev['nilai']) }}"
                                x2="{{ $x($i) }}"
                                y2="{{ $y($p['nilai']) }}"
                                class="student-score-line"
                            />
                        @endif
                    @endforeach

                    {{-- Label X-Axis & Titik Data --}}
                    @foreach ($grafik as $i => $p)
                        <text x="{{ $x($i) }}" y="200" text-anchor="middle">
                            P{{ str_pad($p['nomor'], 2, '0', STR_PAD_LEFT) }}
                        </text>

                        @if ($p['kkm'] !== null)
                            <circle
                                cx="{{ $x($i) }}"
                                cy="{{ $y($p['kkm']) }}"
                                r="3"
                                class="student-kkm-point"
                            >
                                <title>
                                    {{ $p['judul'] }}: KKM {{ $format($p['kkm']) }}
                                    ({{ $p['nilai'] === null ? 'berlaku saat ini' : 'saat latihan' }})
                                </title>
                            </circle>
                        @endif

                        @if ($p['nilai'] !== null)
                            <g>
                                <title>
                                    {{ $p['judul'] }} — {{ ucfirst($p['jenis'] ?? 'Latihan') }},
                                    percobaan {{ $p['percobaan'] }}: skor {{ $format($p['nilai']) }}
                                </title>
                                <circle
                                    cx="{{ $x($i) }}"
                                    cy="{{ $y($p['nilai']) }}"
                                    r="4.5"
                                    class="student-score-point"
                                />
                                <text
                                    x="{{ $x($i) }}"
                                    y="{{ $y($p['nilai']) - 10 }}"
                                    text-anchor="middle"
                                    class="student-score-label"
                                >
                                    {{ $format($p['nilai']) }}
                                </text>
                            </g>
                        @endif
                    @endforeach
                </svg>
            </div>

            <div class="dash-legend student-legend">
                <span><b class="student-score-key"></b>Skor latihan</span>
                <span><b class="student-kkm-key"></b>KKM pertemuan</span>
            </div>
        @else
            {{-- Empty State Grafik --}}
            <div class="text-center py-3 px-2">
                <svg
                    viewBox="0 0 220 145"
                    width="190"
                    height="125"
                    class="d-block mx-auto mb-3"
                    aria-hidden="true"
                >
                    <circle cx="110" cy="72" r="67" fill="#ecf2ff" />
                    <g transform="translate(32 22) rotate(-5 70 50)">
                        <rect x="3" y="5" width="142" height="98" rx="12" fill="#cbd9f1" opacity=".5" />
                        <rect width="142" height="98" rx="12" fill="white" stroke="#cbd9f1" />
                        <path d="M17 23H126M17 43H126M17 63H126" stroke="#e6ebf3" stroke-dasharray="4 4" />
                        <path d="M17 15V79H126" stroke="#c4d1e8" fill="none" />
                        <g fill="#e4ebfc">
                            <rect x="27" y="55" width="15" height="24" rx="4" />
                            <rect x="51" y="39" width="15" height="40" rx="4" />
                            <rect x="75" y="46" width="15" height="33" rx="4" />
                            <rect x="99" y="25" width="15" height="54" rx="4" />
                        </g>
                    </g>
                    <g transform="translate(137 75) rotate(9)">
                        <rect width="55" height="58" rx="9" fill="white" stroke="#cbd9f1" />
                        <rect x="15" y="-5" width="25" height="12" rx="4" fill="#5d87ff" />
                        <path
                            d="M10 19l3 3 5-6M10 31l3 3 5-6M10 43l3 3 5-6"
                            stroke="#19b99b"
                            stroke-width="2"
                            fill="none"
                            stroke-linecap="round"
                        />
                        <path
                            d="M25 19H44M25 31H44M25 43H44"
                            stroke="#b3c5e0"
                            stroke-width="3"
                            stroke-linecap="round"
                        />
                    </g>
                </svg>

                @if ($terbaru?->status_percobaan === 'dikerjakan')
                    <h3 class="h6 mb-2">Belum ada hasil latihan</h3>
                    <p class="text-muted small mb-3">
                        Selesaikan latihan untuk melihat perkembangan hasil belajar Anda.
                    </p>
                    <a class="btn btn-primary" href="{{ route('latihan.kerjakan', $terbaru) }}">
                        Lanjutkan latihan <i class="ti ti-chevron-right"></i>
                    </a>
                @elseif ($terbaru?->status_percobaan === 'selesai' && in_array($terbaru?->status_hasil, ['sementara', 'belum_dinilai'], true))
                    <h3 class="h6 mb-2">Hasil latihan masih sementara</h3>
                    <p class="text-muted small mb-3">
                        Grafik akan muncul setelah hasil latihan difinalisasi.
                    </p>
                    <a class="btn btn-primary" href="{{ route('latihan.hasil', $terbaru) }}">
                        Lihat hasil sementara <i class="ti ti-chevron-right"></i>
                    </a>
                @elseif ($grafik->isEmpty())
                    <h3 class="h6 mb-2">Belum ada pertemuan</h3>
                    <p class="text-muted small mb-0">Pertemuan belum diterbitkan.</p>
                @else
                    <h3 class="h6 mb-2">Belum ada hasil latihan</h3>
                    <p class="text-muted small mb-3">
                        Selesaikan latihan pertama untuk melihat perkembangan hasil belajar Anda.
                    </p>
                    <a class="btn btn-primary" href="{{ route('latihan.index') }}">
                        <i class="ti ti-books me-1"></i> Lihat pertemuan
                    </a>
                @endif
            </div>
        @endif
    </section>
