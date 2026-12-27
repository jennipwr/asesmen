    <header class="upload-hero mb-4">
        <div class="upload-hero-copy">
            <div class="upload-eyebrow">PERSIAPAN PEMBELAJARAN</div>
            <h2>Siapkan Materi Pertemuan</h2>
            <p>Unggah dokumen, atur latihan, dan bentuk bank soal pertemuan.</p>
            <div class="upload-current-step" aria-live="polite">
                @if (isset($langkahMateri))
                    Langkah {{ $langkahMateri }} dari 3
                @else
                    <span data-upload-step="1">Langkah 1 dari 3</span>
                    <span data-upload-step="2">Langkah 2 dari 3</span>
                    <span data-upload-step="3">Langkah 3 dari 3</span>
                @endif
            </div>
        </div>
        <svg class="upload-hero-art" viewBox="0 0 235 160" aria-hidden="true" focusable="false">
            <g transform="translate(28 13) rotate(-9 57 65)">
                <rect x="1" y="3" width="112" height="130" rx="15" fill="#dce4f3" opacity=".45" />
                <rect width="112" height="130" rx="15" fill="white" stroke="#dbe2ee" />
                <rect x="25" y="23" width="29" height="37" rx="5" fill="#4169d8" />
                <path d="M39.5 51 V32 M32 39 L39.5 32 L47 39" fill="none" stroke="white" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" />
                <path d="M25 80 H86 M25 94 H72 M25 108 H58" stroke="#dce3f4" stroke-width="6" stroke-linecap="round" />
            </g>
            <g transform="translate(130 74) rotate(7 43 35)">
                <rect x="1" y="3" width="88" height="69" rx="12" fill="#dce4f3" opacity=".45" />
                <rect width="88" height="69" rx="12" fill="white" stroke="#dbe2ee" />
                <path d="M17 22 Q17 18 21 18 H36 L43 25 H68 Q72 25 72 29 V49 Q72 53 68 53 H21 Q17 53 17 49 Z" fill="#4169d8" />
                <path d="M17 33 H72 V49 Q72 53 68 53 H21 Q17 53 17 49 Z" fill="#6384ed" />
            </g>
        </svg>
    </header>
