@if (count($nodes))
    <ul class="bank-tree-children">
        @foreach ($nodes as $nama => $node)
            @php
                $selected = (int) ($filter['topik'] ?? 0) === $idTopik && ($filter['subtopik'] ?? '') === $node['path'];
                $expanded = (int) ($filter['topik'] ?? 0) === $idTopik && ($selected || str_starts_with($filter['subtopik'] ?? '', $node['path'] . ' > '));
                $url = $routeFilter(['topik' => $idTopik, 'subtopik' => $node['path']] + $navigasi);
            @endphp
            <li>
                @if (count($node['children']))
                    <details @if ($expanded) open @endif>
                        <summary>
                            <i class="ti ti-chevron-right bank-tree-chevron" aria-hidden="true"></i>
                            <a class="{{ $selected ? 'selected' : '' }}" href="{{ $url }}">{{ $nama }}</a>
                        </summary>
                        @include('admin.bank._tree-soal', ['nodes' => $node['children'], 'idTopik' => $idTopik])
                    </details>
                @else
                    <a class="bank-tree-leaf {{ $selected ? 'selected' : '' }}" href="{{ $url }}">{{ $nama }}</a>
                @endif
            </li>
        @endforeach
    </ul>
@endif
