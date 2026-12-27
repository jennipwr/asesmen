@php
  $nlpBloom = (bool) $materi->nlp_registry_version;
  $minimumBloom = (int) old('minimum_bloom', max(6, min(8, array_sum($topik->first()->blueprint_bloom_json ?? []) ?: 7)));
  $efektifBloom = max($minimumBloom, (int) ceil(20 / $topik->count()));
  $defaultBloom = app(\App\Services\DistribusiBloom::class)->awal($efektifBloom);
@endphp
<div data-blueprint @if($nlpBloom) data-nlp-url="{{ route('materi.bloom.rekomendasi', $materi) }}" @endif data-topik-count="{{ $topik->count() }}" class="mb-0">
    <div class="stage2-quota-grid">
        <div>
            <label class="form-label" for="minimum-bloom">Minimum soal per topik</label>
            <select class="form-select" id="minimum-bloom" name="minimum_bloom">
                @foreach ([6, 7, 8] as $n)
                    <option value="{{ $n }}" @selected($minimumBloom === $n)>{{ $n }} soal</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="form-label">Total soal latihan awal</label>
            <div class="stage2-total"><strong data-stage2-total>{{ $efektifBloom * $topik->count() }}</strong> soal</div>
        </div>
    </div>
    <span class="d-none" data-bloom-summary></span>
    <span class="d-none" data-bloom-status></span>
    <div class="d-flex justify-content-between align-items-center gap-2 border-top border-bottom py-3 mt-3">
        <div class="fw-semibold">Distribusi Taksonomi Bloom</div>
        <button type="button" class="btn btn-outline-primary btn-sm text-nowrap" data-bs-toggle="modal" data-bs-target="#modal-bloom">Atur distribusi</button>
    </div>
  @error('bloom') <p class="small text-danger">{{ $message }}</p> @enderror
  <div class="modal fade" id="modal-bloom" tabindex="-1" aria-labelledby="judul-bloom" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable"><div class="modal-content">
      <div class="modal-header"><h2 class="modal-title fs-5" id="judul-bloom">Atur distribusi Taksonomi Bloom</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
      <div class="modal-body">
        <p class="small text-muted">{{ $nlpBloom ? 'Kuota mengikuti kapasitas kandidat NLP. Stok soal valid belum diverifikasi.' : 'Atur kuota setiap level. Kelayakan materi dan stok belum diverifikasi.' }}</p>
        <div class="table-responsive"><table class="table align-middle">
          <thead><tr><th rowspan="2">Topik</th><th colspan="4" class="text-center text-primary">Pilihan ganda</th><th colspan="2" class="text-center">Uraian</th><th rowspan="2">Total</th></tr><tr>
            @foreach (['Mengingat','Memahami','Menerapkan','Menganalisis','Mengevaluasi','Mencipta'] as $i => $label)
              <th class="text-center" title="{{ $label }}">C{{ $i+1 }}</th>
            @endforeach
          </tr></thead><tbody>
          @foreach ($topik as $t)
            <tr data-bloom-row data-id="{{ $t->id_topik }}" @if($nlpBloom) data-capacity="{{ json_encode($t->kelayakan_bloom_json) }}" @endif><th scope="row" class="fw-normal">{{ $t->nama_topik }}</th>
              @foreach ($defaultBloom as $level => $n)
                <td><input type="number" step="any" class="form-control form-control-sm" style="min-width: 58px" data-bloom-input @disabled($nlpBloom && ($t->kelayakan_bloom_json[$level] ?? 0) === 0) aria-label="{{ $t->nama_topik }} {{ $level }}" value="{{ old('bloom.'.$t->id_topik.'.'.$level, $t->blueprint_bloom_json[$level] ?? $n) }}"><input type="hidden" data-bloom-saved name="bloom[{{ $t->id_topik }}][{{ $level }}]" value="{{ old('bloom.'.$t->id_topik.'.'.$level, $t->blueprint_bloom_json[$level] ?? $n) }}"></td>
              @endforeach
              <td class="text-nowrap" data-bloom-total></td></tr>
          @endforeach
          </tbody></table></div>
        <p class="small mb-0" data-bloom-count></p>
      </div>
      <div class="modal-footer"><button type="button" class="btn btn-light me-auto" data-bloom-reset>{{ $nlpBloom ? 'Reset rekomendasi' : 'Reset default' }}</button><button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button><button type="button" class="btn btn-primary" data-bloom-apply>Terapkan</button></div>
    </div></div>
  </div>
</div>
