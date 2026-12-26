<a
    class="detail-recommend-link"
    href="{{ route('latihan.pratinjau', [
        'materi' => $bagian['materi'],
        'highlight' => 1,
        'percobaan' => $hasil->getKey(),
    ]) }}#page={{ $bagian['halaman'][0] }}"
    target="_blank"
    rel="noopener noreferrer"
>
    <div class="detail-recommend-link-icon">
        <i class="ti ti-book" aria-hidden="true"></i>
    </div>

    <div class="detail-recommend-link-copy">
        <strong>{{ $bagian['judul'] }}</strong>

        <span>
            Halaman {{ implode(', ', $bagian['halaman']) }}
        </span>
    </div>

    <i
        class="ti ti-external-link detail-recommend-external"
        aria-hidden="true"
    ></i>
</a>