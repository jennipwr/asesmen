                <div class="d-flex justify-content-between align-items-center gap-2 border-bottom pb-3 mb-3">
                  <div><div class="fw-semibold">Distribusi Taksonomi Bloom</div></div>
                  <button type="button" class="btn btn-outline-primary btn-sm text-nowrap" data-bs-toggle="modal" data-bs-target="#bloom-tersimpan">Lihat distribusi</button>
                </div>
                <div class="modal fade" id="bloom-tersimpan" tabindex="-1" aria-labelledby="judul-bloom-tersimpan" aria-hidden="true">
                  <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable"><div class="modal-content">
                    <div class="modal-header"><h2 class="modal-title fs-5" id="judul-bloom-tersimpan">Distribusi Taksonomi Bloom</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
                    <div class="modal-body"><div class="table-responsive"><table class="table align-middle">
                      <thead><tr><th>Topik</th>@foreach (range(1,6) as $level)<th>C{{ $level }}</th>@endforeach<th>Total</th></tr></thead>
                      <tbody>@foreach ($topik as $t)<tr><td>{{ $t->nama_topik }}</td>@foreach (range(1,6) as $level)<td>{{ $t->blueprint_bloom_json['C'.$level] ?? 0 }}</td>@endforeach<td>{{ array_sum($t->blueprint_bloom_json) }}</td></tr>@endforeach</tbody>
                    </table></div><p class="small text-muted mb-0">Blueprint tidak dapat diubah setelah pembentukan bank dimulai.</p></div>
                    <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Tutup</button></div>
                  </div></div>
                </div>
