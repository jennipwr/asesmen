# Kontrak Laravel–Flask

Ini kontrak yang dipakai adapter Laravel. Jalur endpoint dapat diatur di `.env`. Respons JSON dapat memuat `"status": "berhasil"`; status lain dianggap gagal. Batas waktu diatur dengan `NLP_TIMEOUT`. Data mahasiswa seperti nama, email, NRP, dan kata sandi tidak dikirim ke Flask.

| Endpoint bawaan | Laravel mengirim | Laravel menyimpan |
|---|---|---|
| POST /extract | Multipart: `file`, `id_materi`, `id_pertemuan`, `tipe_file` | `topik_materi`, `chunk_materi`, `visual_materi` jika ada, status pada `materi`, dan `log_nlp` |
| POST /generate | JSON: `id_materi`, `id_pertemuan`, `mode_generasi`, `kebutuhan_per_topik` (topik, konsep, jumlah kurang, chunks, visual, dan pertanyaan yang sudah tersedia) | `soal` berstatus draf, `opsi_soal`, dan `log_nlp` |
| POST /review | JSON: `id_laporan`, kategori, alasan, snapshot soal saat latihan, soal versi terkini beserta opsi, dan konteks sumber | `pemeriksaan_laporan_soal`, status `laporan_soal`, `notifikasi`, dan `log_nlp` |

Contoh respons ekstraksi:

```json
{
  "status": "berhasil",
  "topik": [{"ref_topik":"bpmn","nama_topik":"Gateway BPMN","subtopik_json":["Exclusive Gateway"],"konsep_json":["Pemilihan jalur"]}],
  "chunks": [{"ref_topik":"bpmn","ref_chunk":"s1","nomor_chunk":1,"halaman_mulai":4,"halaman_selesai":4,"isi_teks":"Exclusive gateway memilih satu jalur berdasarkan kondisi."}],
  "visual": []
}
```

`ref_topik` dan `ref_chunk` berlaku hanya dalam respons tersebut. Laravel membuat PK sendiri dan menghubungkan relasi berdasarkan referensi itu. Visual opsional: `ref_chunk` (boleh null), `nomor_lokasi`, `jenis_visual`, `path_visual`, `teks_ocr`, `deskripsi_visual`, `status_analisis`. Jalur visual dan gambar disimpan sebagai referensi; kontrak penyajian berkas gambar dari Flask perlu disepakati sebelum gambar dapat ditayangkan.

Contoh respons generasi:

```json
{
  "status": "berhasil",
  "soal": [{
    "id_topik": 11,
    "id_chunk": 31,
    "pertanyaan": "Gateway apa yang memilih satu jalur berdasarkan kondisi?",
    "penjelasan_jawaban": "Exclusive Gateway hanya memilih satu jalur.",
    "metadata": {"subtopik":"Exclusive Gateway","konsep_target":"Pemilihan satu jalur","level_kognitif":"C3","tingkat_kesulitan":"sedang"},
    "opsi": [
      {"label_opsi":"A","isi_opsi":"Exclusive Gateway","is_benar":true},
      {"label_opsi":"B","isi_opsi":"Parallel Gateway","is_benar":false,"tag_miskonsepsi":"eksklusif_vs_paralel"}
    ]
  }]
}
```

`id_topik` dan `id_chunk` berasal dari permintaan Laravel. Setiap soal punya dua sampai lima opsi berlabel unik dan tepat satu kunci. Metadata soal dipetakan ke kolom V2; `level_bloom` juga diterima sebagai alias `level_kognitif`. `tag_miskonsepsi` dipetakan dari tiap opsi, dan halaman ditelusuri melalui `id_chunk`. Respons pemeriksaan memakai `hasil_pemeriksaan`, `rekomendasi_ai` (`keep`, `disable`, `revise`, atau `needs_review`), serta `confidence_ai`, `usulan_revisi`, `model_ai` dan `versi_prompt` yang opsional.
