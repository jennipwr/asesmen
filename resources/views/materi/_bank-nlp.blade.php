<section class="card detail-card mb-3" data-bank-nlp="{{ route('materi.bank-nlp', $materi) }}" data-csrf="{{ csrf_token() }}">
  <div class="card-body p-3 p-lg-4">
    <h2 class="h5 mb-2">Pembentukan bank soal NLP</h2>
    <p class="small text-muted" data-nlp-status role="status">Memeriksa stok dan status generasi…</p>
    <div class="d-flex flex-wrap gap-2">
      <button class="btn btn-primary" data-nlp-action="ajukan" data-faktor="1" disabled>Bentuk Bank Soal</button>
      <button class="btn btn-outline-primary" data-nlp-action="ajukan" data-faktor="2" disabled>Tambah stok cadangan</button>
      <button class="btn btn-outline-primary" data-nlp-action="lanjut" disabled>Lanjutkan job</button>
      <button class="btn btn-outline-secondary" data-nlp-action="pantau">Periksa status</button>
      <button class="btn btn-success" data-nlp-action="terbit" disabled>Publikasikan</button>
    </div>
    <p class="small text-muted mt-3 mb-0">Publikasi tersedia setelah seluruh kuota minimum terpenuhi. Stok cadangan bersifat opsional.</p>
  </div>
</section>
@push('scripts')
<script src="{{ asset('assets/js/materi-bank-nlp.js') }}"></script>
@endpush
