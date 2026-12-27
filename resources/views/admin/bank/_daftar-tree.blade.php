<div class="bu-branch">
    @foreach ($nodes as $nama => $children)
        @php
            $path = $prefix === '' ? $nama : $prefix . ' > ' . $nama;
            $selected = (int) ($filter['topik'] ?? 0) === $item->id_topik && ($filter['subtopik'] ?? '') === $path;
            $href = route('bank.pertemuan', array_merge(['pertemuan' => $pertemuan, 'topik' => $item->id_topik, 'subtopik' => $path], $filterNavigasi));
        @endphp
        @if ($children)
            <details @if ($selected || str_starts_with($filter['subtopik'] ?? '', $path . ' > ')) open @endif>
                <summary><i class="ti ti-chevron-right"></i><span>{{ $nama }}</span></summary>
                <a class="bu-node {{ $selected ? 'selected' : '' }}" href="{{ $href }}">Semua soal bagian ini</a>
                @include('admin.bank._daftar-tree', ['nodes' => $children, 'prefix' => $path, 'item' => $item])
            </details>
        @else
            <a class="bu-node {{ $selected ? 'selected' : '' }}" href="{{ $href }}">{{ $nama }}</a>
        @endif
    @endforeach
</div>
