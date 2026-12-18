<div class="row g-3 mb-4">
    @foreach ($kartuStatistik as [$ikon, $label, $nilai, $catatan])
        <div class="col-md-4">
            <div class="card h-100 mb-0">
                <div class="card-body p-3 p-lg-4">
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <span class="riwayat-stat-icon"><i class="ti ti-{{ $ikon }}" aria-hidden="true"></i></span>
                        <span class="fw-semibold text-muted">{{ $label }}</span>
                    </div>
                    <div class="riwayat-stat-nilai fw-bold mb-1">{{ $nilai }}</div>
                    <p class="small text-muted mb-0">{{ $catatan }}</p>
                </div>
            </div>
        </div>
    @endforeach
</div>
