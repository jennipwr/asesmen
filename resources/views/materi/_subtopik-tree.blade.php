<ul class="detail-subtopik-tree">
  @foreach ($nodes as $label => $children)
    <li>
      @if (count($children))
        <details class="detail-subtopik-branch">
          <summary class="detail-subtopik-parent">
            <span>{{ $label }} <small class="detail-subtopik-count">{{ count($children) }} rincian</small></span>
          </summary>
          @include('materi._subtopik-tree', ['nodes' => $children])
        </details>
      @else
        <span class="detail-subtopik-leaf">{{ $label }}</span>
      @endif
    </li>
  @endforeach
</ul>
