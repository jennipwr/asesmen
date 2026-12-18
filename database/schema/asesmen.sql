-- PROTOTIPE BARU - ASESMEN FORMATIF ADAPTIF
-- Jalankan seluruh file pada MySQL 8.0.16+ / MariaDB 10.6+ melalui Workbench.
-- Jalankan sekali pada nama database yang belum ada. Jika nama sudah dipakai,
-- ubah kedua baris CREATE DATABASE dan USE sebelum menjalankan.
-- Skema lama tidak diubah. Akun memakai users.role (ENUM admin/mahasiswa).
-- Isi: 21 tabel domain sesuai rancangan, 1 view, 8 tabel teknis Laravel.
-- Materi demo berbasis teks: nomor halaman pada chunk adalah lokasi simulasi.
-- path_file kosong: tidak ada lampiran PDF asli di SQL. Pakai isi chunk untuk demo.
-- Akun dan bank soal ini hanya untuk pengujian lokal.
CREATE DATABASE `asesmen_formatif_adaptif_prototipe_v2` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `asesmen_formatif_adaptif_prototipe_v2`;
SET NAMES utf8mb4;

CREATE TABLE `users` (
  `id_user` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nama` VARCHAR(100) NOT NULL,
  `email` VARCHAR(150) NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `status_akun` ENUM('aktif','nonaktif') NOT NULL DEFAULT 'aktif',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `role` ENUM('admin','mahasiswa') NOT NULL,
  PRIMARY KEY (`id_user`),
  UNIQUE KEY `uq_users_9` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- WEB: data operasional dan riwayat sistem.
CREATE TABLE `mahasiswa` (
  `nrp` VARCHAR(15) NOT NULL,
  `id_user` BIGINT UNSIGNED NOT NULL,
  `angkatan` SMALLINT NULL,
  `program_studi` VARCHAR(100) NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`nrp`),
  UNIQUE KEY `uq_mahasiswa_7` (`id_user`),
  CONSTRAINT `fk_mahasiswa_8` FOREIGN KEY (`id_user`) REFERENCES `users` (`id_user`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- WEB: sekaligus pengaturan latihan (jumlah awal/ulang, KKM), tanpa asesmen/UTS/UAS/mata kuliah/kelas.
CREATE TABLE `pertemuan` (
  `id_pertemuan` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nomor_pertemuan` TINYINT UNSIGNED NOT NULL,
  `judul_pertemuan` VARCHAR(200) NOT NULL,
  `batas_penguasaan` DECIMAL(5,2) NOT NULL DEFAULT 70.00,
  `status_pertemuan` ENUM('draft','published','archived') NOT NULL DEFAULT 'draft',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `jumlah_soal_awal` SMALLINT UNSIGNED NOT NULL DEFAULT 20,
  `jumlah_soal_ulang` SMALLINT UNSIGNED NOT NULL DEFAULT 20,
  PRIMARY KEY (`id_pertemuan`),
  UNIQUE KEY `uq_pertemuan_8` (`nomor_pertemuan`),
  CHECK (nomor_pertemuan BETWEEN 1 AND 16),
  CHECK (batas_penguasaan BETWEEN 0 AND 100),
  CHECK (jumlah_soal_awal > 0 AND jumlah_soal_ulang > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- WEB + NLP: web mengunggah file; NLP memperbarui status. Tidak ada id_uploader.
CREATE TABLE `materi` (
  `id_materi` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_pertemuan` BIGINT UNSIGNED NOT NULL,
  `judul_materi` VARCHAR(200) NOT NULL,
  `deskripsi` TEXT NULL,
  `nama_file_asli` VARCHAR(255) NOT NULL,
  `path_file` VARCHAR(500) NOT NULL,
  `tipe_file` ENUM('pdf','ppt','pptx') NOT NULL,
  `status_pemrosesan` ENUM('belum_diproses','diproses','berhasil','gagal') NOT NULL DEFAULT 'belum_diproses',
  `pesan_error` TEXT NULL,
  `status_materi` ENUM('draft','published','archived') NOT NULL DEFAULT 'draft',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_materi`),
  CONSTRAINT `fk_materi_13` FOREIGN KEY (`id_pertemuan`) REFERENCES `pertemuan` (`id_pertemuan`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- NLP: subtopik/konsep berupa array JSON; WEB: kuota_soal_awal adalah blueprint topik, bukan keluaran NLP.
CREATE TABLE `topik_materi` (
  `id_topik` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_materi` BIGINT UNSIGNED NOT NULL,
  `nama_topik` VARCHAR(150) NOT NULL,
  `deskripsi_topik` TEXT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `subtopik_json` JSON NULL,
  `konsep_json` JSON NULL,
  `urutan_topik` SMALLINT UNSIGNED NULL,
  `kuota_soal_awal` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (`id_topik`),
  UNIQUE KEY `uq_topik_materi_7` (`id_materi`, `nama_topik`),
  CONSTRAINT `fk_topik_materi_8` FOREIGN KEY (`id_materi`) REFERENCES `materi` (`id_materi`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CHECK (urutan_topik IS NULL OR urutan_topik > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- NLP: teks ekstraksi, lokasi halaman/slide, judul, hash dan status. Sumber untuk generasi dan rekomendasi.
CREATE TABLE `chunk_materi` (
  `id_chunk` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_topik` BIGINT UNSIGNED NOT NULL,
  `nomor_chunk` INT UNSIGNED NOT NULL,
  `halaman_mulai` SMALLINT UNSIGNED NOT NULL,
  `halaman_selesai` SMALLINT UNSIGNED NOT NULL,
  `isi_teks` LONGTEXT NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `judul_bagian` VARCHAR(200) NULL,
  `jenis_lokasi` ENUM('halaman','slide') NOT NULL,
  `hash_chunk` CHAR(64) NOT NULL,
  `status_chunk` ENUM('aktif','tidak_aktif') NOT NULL DEFAULT 'aktif',
  UNIQUE KEY `uq_chunk_hash` (`id_topik`,`hash_chunk`),
  PRIMARY KEY (`id_chunk`),
  UNIQUE KEY `uq_chunk_materi_9` (`id_topik`, `nomor_chunk`),
  CONSTRAINT `fk_chunk_materi_10` FOREIGN KEY (`id_topik`) REFERENCES `topik_materi` (`id_topik`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CHECK (nomor_chunk > 0),
  CHECK (halaman_mulai > 0 AND halaman_selesai >= halaman_mulai)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- NLP: visual/OCR/vision. Boleh kosong untuk pipeline text-only. Jenis lokasi diturunkan dari tipe file materi.
CREATE TABLE `visual_materi` (
  `id_visual` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_materi` BIGINT UNSIGNED NOT NULL,
  `id_chunk` BIGINT UNSIGNED NULL,
  `nomor_lokasi` SMALLINT UNSIGNED NOT NULL,
  `jenis_visual` ENUM('gambar','diagram','tabel','lainnya') NOT NULL,
  `path_visual` VARCHAR(500) NOT NULL,
  `teks_ocr` LONGTEXT NULL,
  `deskripsi_visual` TEXT NULL,
  `status_analisis` ENUM('belum','diproses','berhasil','gagal') NOT NULL DEFAULT 'belum',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_visual`),
  CONSTRAINT `fk_visual_materi` FOREIGN KEY (`id_materi`) REFERENCES `materi` (`id_materi`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_visual_chunk` FOREIGN KEY (`id_chunk`) REFERENCES `chunk_materi` (`id_chunk`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CHECK (nomor_lokasi > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- NLP: satu bank bersama untuk soal awal/adaptif, Bloom, konsep target, bukti sumber dan fingerprint. Tidak ada tabel metadata tambahan.
CREATE TABLE `soal` (
  `id_soal` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_topik` BIGINT UNSIGNED NOT NULL,
  `id_chunk` BIGINT UNSIGNED NULL,
  `pertanyaan` TEXT NOT NULL,
  `path_gambar` VARCHAR(500) NULL,
  `tingkat_kesulitan` ENUM('mudah','sedang','sulit') NOT NULL DEFAULT 'sedang',
  `sumber_soal` ENUM('manual','nlp') NOT NULL DEFAULT 'nlp',
  `penjelasan_jawaban` TEXT NULL,
  `status_validasi` ENUM('draft','menunggu_validasi','valid','ditolak') NOT NULL DEFAULT 'draft',
  `is_aktif` TINYINT(1) NOT NULL DEFAULT 1,
  `versi` INT UNSIGNED NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `subtopik` VARCHAR(150) NULL,
  `konsep_target` VARCHAR(200) NULL,
  `tujuan_soal` VARCHAR(255) NULL,
  `level_kognitif` ENUM('C2','C3','C4') NULL,
  `mode_generasi` ENUM('awal','adaptif') NULL,
  `kutipan_sumber` TEXT NULL,
  `alasan_adaptif` TEXT NULL,
  `fingerprint_soal` CHAR(64) NULL,
  UNIQUE KEY `uq_soal_fingerprint` (`fingerprint_soal`),
  PRIMARY KEY (`id_soal`),
  CONSTRAINT `fk_soal_14` FOREIGN KEY (`id_topik`) REFERENCES `topik_materi` (`id_topik`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_soal_15` FOREIGN KEY (`id_chunk`) REFERENCES `chunk_materi` (`id_chunk`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CHECK (is_aktif IN (0,1)),
  CHECK (versi > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- NLP: pilihan/kunci, tag miskonsepsi dan alasan opsi. Tidak ada urutan opsi duplikat label.
CREATE TABLE `opsi_soal` (
  `id_opsi` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_soal` BIGINT UNSIGNED NOT NULL,
  `label_opsi` CHAR(1) NOT NULL,
  `isi_opsi` TEXT NULL,
  `path_gambar` VARCHAR(500) NULL,
  `is_benar` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `tag_miskonsepsi` VARCHAR(100) NULL,
  `alasan_opsi` TEXT NULL,
  PRIMARY KEY (`id_opsi`),
  UNIQUE KEY `uq_opsi_soal_9` (`id_soal`, `label_opsi`),
  CONSTRAINT `fk_opsi_soal_10` FOREIGN KEY (`id_soal`) REFERENCES `soal` (`id_soal`) ON DELETE CASCADE ON UPDATE CASCADE,
  CHECK (label_opsi IN ('A','B','C','D','E')),
  CHECK (is_benar IN (0,1)),
  CHECK (NULLIF(TRIM(isi_opsi),'') IS NOT NULL OR NULLIF(TRIM(path_gambar),'') IS NOT NULL)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- WEB: satu baris tiap attempt per pertemuan. Ringkasan keseluruhan/perbandingan di ringkasan_hasil.
CREATE TABLE `percobaan_asesmen` (
  `id_percobaan` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_pertemuan` BIGINT UNSIGNED NOT NULL,
  `nrp_mahasiswa` VARCHAR(15) NOT NULL,
  `id_percobaan_sumber` BIGINT UNSIGNED NULL,
  `percobaan_ke` INT UNSIGNED NOT NULL,
  `tipe_percobaan` ENUM('awal','adaptif') NOT NULL,
  `waktu_mulai` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `waktu_selesai` DATETIME NULL,
  `status_percobaan` ENUM('dikerjakan','selesai','dibatalkan') NOT NULL DEFAULT 'dikerjakan',
  `status_hasil` ENUM('belum_dinilai','sementara','final') NOT NULL DEFAULT 'belum_dinilai',
  `jumlah_benar` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  `jumlah_salah` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  `jumlah_soal_dibatalkan` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  `nilai_akhir` DECIMAL(5,2) NULL,
  `batas_penguasaan_snapshot` DECIMAL(5,2) NOT NULL,
  `versi_hasil` INT UNSIGNED NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `ringkasan_hasil` TEXT NULL,
  PRIMARY KEY (`id_percobaan`),
  UNIQUE KEY `uq_percobaan_asesmen_19` (`id_pertemuan`, `nrp_mahasiswa`, `percobaan_ke`),
  CONSTRAINT `fk_percobaan_asesmen_20` FOREIGN KEY (`id_pertemuan`) REFERENCES `pertemuan` (`id_pertemuan`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_percobaan_asesmen_21` FOREIGN KEY (`nrp_mahasiswa`) REFERENCES `mahasiswa` (`nrp`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_percobaan_asesmen_22` FOREIGN KEY (`id_percobaan_sumber`) REFERENCES `percobaan_asesmen` (`id_percobaan`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CHECK (percobaan_ke > 0 AND versi_hasil > 0),
  CHECK (nilai_akhir IS NULL OR nilai_akhir BETWEEN 0 AND 100),
  CHECK (batas_penguasaan_snapshot BETWEEN 0 AND 100),
  CHECK (waktu_selesai IS NULL OR waktu_selesai >= waktu_mulai)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- WEB: seluruh soal yang diberikan sejak mulai, termasuk belum dijawab. Snapshot asli tidak diubah oleh revisi bank.
CREATE TABLE `soal_percobaan` (
  `id_soal_percobaan` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_percobaan` BIGINT UNSIGNED NOT NULL,
  `id_soal` BIGINT UNSIGNED NOT NULL,
  `id_topik` BIGINT UNSIGNED NOT NULL,
  `versi_soal_snapshot` INT UNSIGNED NOT NULL,
  `nomor_urut` SMALLINT UNSIGNED NOT NULL,
  `pertanyaan_snapshot` TEXT NOT NULL,
  `path_gambar_snapshot` VARCHAR(500) NULL,
  `opsi_snapshot` JSON NOT NULL,
  `jawaban_benar_snapshot` CHAR(1) NOT NULL,
  `penjelasan_snapshot` TEXT NULL,
  `jawaban_benar_koreksi` CHAR(1) NULL,
  `status_penilaian` ENUM('normal','dikoreksi','dibatalkan') NOT NULL DEFAULT 'normal',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `metadata_soal_snapshot` JSON NOT NULL,
  PRIMARY KEY (`id_soal_percobaan`),
  UNIQUE KEY `uq_soal_percobaan_16` (`id_percobaan`, `id_soal`),
  UNIQUE KEY `uq_soal_percobaan_17` (`id_percobaan`, `nomor_urut`),
  CONSTRAINT `fk_soal_percobaan_18` FOREIGN KEY (`id_percobaan`) REFERENCES `percobaan_asesmen` (`id_percobaan`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_soal_percobaan_19` FOREIGN KEY (`id_soal`) REFERENCES `soal` (`id_soal`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_soal_percobaan_20` FOREIGN KEY (`id_topik`) REFERENCES `topik_materi` (`id_topik`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CHECK (nomor_urut > 0 AND versi_soal_snapshot > 0),
  CHECK (jawaban_benar_snapshot IN ('A','B','C','D','E')),
  CHECK (jawaban_benar_koreksi IS NULL OR jawaban_benar_koreksi IN ('A','B','C','D','E'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- WEB: jawaban dan confidence disimpan bersama; NULL saat belum dijawab. is_benar memakai kunci efektif.
CREATE TABLE `jawaban_mahasiswa` (
  `id_jawaban` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_soal_percobaan` BIGINT UNSIGNED NOT NULL,
  `id_opsi_dipilih` BIGINT UNSIGNED NULL,
  `jawaban_dipilih_snapshot` CHAR(1) NULL,
  `is_benar` TINYINT(1) NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `tingkat_keyakinan` TINYINT UNSIGNED NULL,
  PRIMARY KEY (`id_jawaban`),
  UNIQUE KEY `uq_jawaban_mahasiswa_8` (`id_soal_percobaan`),
  CONSTRAINT `fk_jawaban_mahasiswa_9` FOREIGN KEY (`id_soal_percobaan`) REFERENCES `soal_percobaan` (`id_soal_percobaan`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_jawaban_mahasiswa_10` FOREIGN KEY (`id_opsi_dipilih`) REFERENCES `opsi_soal` (`id_opsi`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CHECK (tingkat_keyakinan IS NULL OR tingkat_keyakinan BETWEEN 1 AND 3),
  CHECK (is_benar IS NULL OR is_benar IN (0,1))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- WEB: hasil per topik + penjelasan + rencana kuota adaptif; termasuk topik blueprint yang mendapat 0 soal (persentase NULL).
CREATE TABLE `hasil_topik_percobaan` (
  `id_hasil_topik` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_percobaan` BIGINT UNSIGNED NOT NULL,
  `id_topik` BIGINT UNSIGNED NOT NULL,
  `jumlah_soal` SMALLINT UNSIGNED NOT NULL,
  `jumlah_benar` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  `jumlah_salah` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  `jumlah_soal_dibatalkan` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  `persentase` DECIMAL(5,2) NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `penjelasan_hasil` TEXT NULL,
  `skor_kelemahan` DECIMAL(5,2) NULL,
  `bobot_adaptif` DECIMAL(8,4) NULL,
  `jumlah_soal_disarankan` SMALLINT UNSIGNED NULL,
  `alasan_rekomendasi` TEXT NULL,
  PRIMARY KEY (`id_hasil_topik`),
  UNIQUE KEY `uq_hasil_topik_percobaan_11` (`id_percobaan`, `id_topik`),
  CONSTRAINT `fk_hasil_topik_percobaan_12` FOREIGN KEY (`id_percobaan`) REFERENCES `percobaan_asesmen` (`id_percobaan`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_hasil_topik_percobaan_13` FOREIGN KEY (`id_topik`) REFERENCES `topik_materi` (`id_topik`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CHECK (jumlah_benar + jumlah_salah + jumlah_soal_dibatalkan <= jumlah_soal),
  CHECK (persentase IS NULL OR persentase BETWEEN 0 AND 100),
  CHECK (skor_kelemahan IS NULL OR skor_kelemahan BETWEEN 0 AND 100),
  CHECK (bobot_adaptif IS NULL OR bobot_adaptif >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- WEB: beberapa chunk dapat direkomendasikan per attempt; lokasi ditelusuri lewat FK, bukan JSON tanpa relasi.
CREATE TABLE `rekomendasi_belajar` (
  `id_rekomendasi_belajar` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_percobaan` BIGINT UNSIGNED NOT NULL,
  `id_chunk` BIGINT UNSIGNED NOT NULL,
  `alasan_rekomendasi` TEXT NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_rekomendasi_belajar`),
  UNIQUE KEY `uq_rekomendasi_belajar_7` (`id_percobaan`, `id_chunk`),
  CONSTRAINT `fk_rekomendasi_belajar_8` FOREIGN KEY (`id_percobaan`) REFERENCES `percobaan_asesmen` (`id_percobaan`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_rekomendasi_belajar_9` FOREIGN KEY (`id_chunk`) REFERENCES `chunk_materi` (`id_chunk`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- WEB: data operasional dan riwayat sistem.
CREATE TABLE `laporan_soal` (
  `id_laporan` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nrp_pelapor` VARCHAR(15) NOT NULL,
  `id_soal_percobaan` BIGINT UNSIGNED NOT NULL,
  `kategori` ENUM('kunci_salah','soal_ambigu','opsi_bermasalah','tidak_sesuai_materi','gambar_bermasalah','lainnya') NOT NULL,
  `alasan_laporan` TEXT NOT NULL,
  `status_laporan` ENUM('menunggu','diproses','menunggu_admin','selesai','gagal') NOT NULL DEFAULT 'menunggu',
  `waktu_selesai` DATETIME NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_laporan`),
  UNIQUE KEY `uq_laporan_soal_10` (`nrp_pelapor`, `id_soal_percobaan`),
  CONSTRAINT `fk_laporan_soal_11` FOREIGN KEY (`nrp_pelapor`) REFERENCES `mahasiswa` (`nrp`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_laporan_soal_12` FOREIGN KEY (`id_soal_percobaan`) REFERENCES `soal_percobaan` (`id_soal_percobaan`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- NLP + WEB: setiap retry punya baris tersendiri; usulan AI terpisah dari keputusan dan penerapan sistem/admin.
CREATE TABLE `pemeriksaan_laporan_soal` (
  `id_pemeriksaan` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_laporan` BIGINT UNSIGNED NOT NULL,
  `pemeriksaan_ke` SMALLINT UNSIGNED NOT NULL,
  `status_pemeriksaan` ENUM('diproses','berhasil','gagal') NOT NULL DEFAULT 'diproses',
  `model_ai` VARCHAR(100) NULL,
  `versi_prompt` VARCHAR(50) NULL,
  `hasil_pemeriksaan` TEXT NULL,
  `confidence_ai` DECIMAL(5,4) NULL,
  `rekomendasi_ai` ENUM('keep','disable','revise','needs_review') NULL,
  `usulan_revisi` JSON NULL,
  `keputusan_akhir` ENUM('keep','disable','revise') NULL,
  `sumber_keputusan` ENUM('sistem','admin') NULL,
  `alasan_keputusan` TEXT NULL,
  `diputuskan_pada` DATETIME NULL,
  `diterapkan_pada` DATETIME NULL,
  `pesan_error` TEXT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_pemeriksaan`),
  UNIQUE KEY `uq_pemeriksaan_laporan_soal_20` (`id_laporan`, `pemeriksaan_ke`),
  CONSTRAINT `fk_pemeriksaan_laporan_soal_21` FOREIGN KEY (`id_laporan`) REFERENCES `laporan_soal` (`id_laporan`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CHECK (pemeriksaan_ke > 0),
  CHECK (confidence_ai IS NULL OR confidence_ai BETWEEN 0 AND 1)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- WEB: audit versi soal sebelum/sesudah termasuk seluruh opsi dengan ID stabil; append-only.
CREATE TABLE `riwayat_perubahan_soal` (
  `id_perubahan_soal` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_soal` BIGINT UNSIGNED NOT NULL,
  `id_pemeriksaan` BIGINT UNSIGNED NOT NULL,
  `versi_sebelum` INT UNSIGNED NOT NULL,
  `versi_sesudah` INT UNSIGNED NOT NULL,
  `data_sebelum` JSON NOT NULL,
  `data_sesudah` JSON NOT NULL,
  `alasan` TEXT NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_perubahan_soal`),
  UNIQUE KEY `uq_riwayat_perubahan_soal_10` (`id_soal`, `versi_sesudah`),
  CONSTRAINT `fk_riwayat_perubahan_soal_11` FOREIGN KEY (`id_soal`) REFERENCES `soal` (`id_soal`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_riwayat_perubahan_soal_12` FOREIGN KEY (`id_pemeriksaan`) REFERENCES `pemeriksaan_laporan_soal` (`id_pemeriksaan`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CHECK (versi_sebelum > 0 AND versi_sesudah > versi_sebelum)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- WEB: audit hasil dan efek koreksi per attempt, termasuk mahasiswa lain yang terdampak; append-only.
CREATE TABLE `riwayat_perubahan_hasil` (
  `id_perubahan_hasil` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_percobaan` BIGINT UNSIGNED NOT NULL,
  `id_perubahan_soal` BIGINT UNSIGNED NOT NULL,
  `versi_hasil_sebelum` INT UNSIGNED NOT NULL,
  `versi_hasil_sesudah` INT UNSIGNED NOT NULL,
  `hasil_sebelum` JSON NOT NULL,
  `hasil_sesudah` JSON NOT NULL,
  `alasan` TEXT NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_perubahan_hasil`),
  UNIQUE KEY `uq_riwayat_perubahan_hasil_10` (`id_percobaan`, `id_perubahan_soal`),
  UNIQUE KEY `uq_riwayat_perubahan_hasil_11` (`id_percobaan`, `versi_hasil_sesudah`),
  CONSTRAINT `fk_riwayat_perubahan_hasil_12` FOREIGN KEY (`id_percobaan`) REFERENCES `percobaan_asesmen` (`id_percobaan`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_riwayat_perubahan_hasil_13` FOREIGN KEY (`id_perubahan_soal`) REFERENCES `riwayat_perubahan_soal` (`id_perubahan_soal`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CHECK (versi_hasil_sebelum > 0 AND versi_hasil_sesudah > versi_hasil_sebelum)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- WEB: data operasional dan riwayat sistem.
CREATE TABLE `progres_pertemuan` (
  `id_progres` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nrp_mahasiswa` VARCHAR(15) NOT NULL,
  `id_pertemuan` BIGINT UNSIGNED NOT NULL,
  `id_percobaan_sumber` BIGINT UNSIGNED NULL,
  `akses_dibuka_pada` DATETIME NULL,
  `status_penguasaan` ENUM('belum_dinilai','belum_tuntas','tuntas_sementara','tuntas') NOT NULL DEFAULT 'belum_dinilai',
  `perlu_remedial` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_progres`),
  UNIQUE KEY `uq_progres_pertemuan_10` (`nrp_mahasiswa`, `id_pertemuan`),
  CONSTRAINT `fk_progres_pertemuan_11` FOREIGN KEY (`nrp_mahasiswa`) REFERENCES `mahasiswa` (`nrp`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_progres_pertemuan_12` FOREIGN KEY (`id_pertemuan`) REFERENCES `pertemuan` (`id_pertemuan`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_progres_pertemuan_13` FOREIGN KEY (`id_percobaan_sumber`) REFERENCES `percobaan_asesmen` (`id_percobaan`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CHECK (perlu_remedial IN (0,1))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- WEB: data operasional dan riwayat sistem.
CREATE TABLE `notifikasi` (
  `id_notifikasi` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_user` BIGINT UNSIGNED NOT NULL,
  `id_laporan` BIGINT UNSIGNED NOT NULL,
  `pesan` VARCHAR(500) NOT NULL,
  `dibaca_pada` DATETIME NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_notifikasi`),
  CONSTRAINT `fk_notifikasi_7` FOREIGN KEY (`id_user`) REFERENCES `users` (`id_user`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_notifikasi_8` FOREIGN KEY (`id_laporan`) REFERENCES `laporan_soal` (`id_laporan`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- INTEGRASI: model dan versi prompt tanpa prompt/payload lengkap. referensi_tipe/id polimorfik, bukan FK.
CREATE TABLE `log_nlp` (
  `id_log_nlp` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `jenis_proses` ENUM('ekstraksi_materi','generasi_topik','generasi_soal','pemeriksaan_soal','analisis_visual','analisis_hasil','generasi_penjelasan') NOT NULL,
  `referensi_tipe` ENUM('materi','soal','percobaan','pemeriksaan','visual') NOT NULL,
  `referensi_id` BIGINT UNSIGNED NOT NULL,
  `model_nlp` VARCHAR(100) NULL,
  `versi_prompt` VARCHAR(50) NULL,
  `status_request` ENUM('diproses','berhasil','gagal') NOT NULL DEFAULT 'diproses',
  `pesan_error` TEXT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_log_nlp`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- VIEW: ringkasan terkini dihitung dari hasil tersimpan, tidak ada tabel cache mastery duplikat.
CREATE VIEW `v_penguasaan_topik_terkini` AS
SELECT p.nrp_mahasiswa, p.id_pertemuan, h.id_topik,
       p.id_percobaan AS id_percobaan_sumber, p.percobaan_ke,
       h.persentase AS skor_penguasaan, p.status_hasil,
       p.batas_penguasaan_snapshot, h.updated_at AS terakhir_diperbarui
FROM hasil_topik_percobaan h
JOIN percobaan_asesmen p ON p.id_percobaan = h.id_percobaan
WHERE p.status_percobaan = 'selesai' AND h.jumlah_soal > 0
AND NOT EXISTS (
  SELECT 1 FROM hasil_topik_percobaan h2
  JOIN percobaan_asesmen p2 ON p2.id_percobaan = h2.id_percobaan
  WHERE p2.nrp_mahasiswa = p.nrp_mahasiswa AND p2.id_pertemuan = p.id_pertemuan
    AND h2.id_topik = h.id_topik AND h2.jumlah_soal > 0
    AND p2.status_percobaan = 'selesai' AND p2.percobaan_ke > p.percobaan_ke
);

-- Tabel teknis Laravel dari prototipe lama (kosong).
CREATE TABLE `cache` (
  `key` varchar(255) NOT NULL,
  `value` mediumtext NOT NULL,
  `expiration` bigint(20) NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `cache_locks` (
  `key` varchar(255) NOT NULL,
  `owner` varchar(255) NOT NULL,
  `expiration` bigint(20) NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_locks_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `failed_jobs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `uuid` varchar(255) NOT NULL,
  `connection` varchar(255) NOT NULL,
  `queue` varchar(255) NOT NULL,
  `payload` longtext NOT NULL,
  `exception` longtext NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`),
  KEY `failed_jobs_connection_queue_failed_at_index` (`connection`,`queue`,`failed_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `job_batches` (
  `id` varchar(255) NOT NULL,
  `name` varchar(255) NOT NULL,
  `total_jobs` int(11) NOT NULL,
  `pending_jobs` int(11) NOT NULL,
  `failed_jobs` int(11) NOT NULL,
  `failed_job_ids` longtext NOT NULL,
  `options` mediumtext DEFAULT NULL,
  `cancelled_at` int(11) DEFAULT NULL,
  `created_at` int(11) NOT NULL,
  `finished_at` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `jobs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `queue` varchar(255) NOT NULL,
  `payload` longtext NOT NULL,
  `attempts` smallint(5) unsigned NOT NULL,
  `reserved_at` int(10) unsigned DEFAULT NULL,
  `available_at` int(10) unsigned NOT NULL,
  `created_at` int(10) unsigned NOT NULL,
  PRIMARY KEY (`id`),
  KEY `jobs_queue_index` (`queue`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `migrations` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) NOT NULL,
  `batch` int(11) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `password_reset_tokens` (
  `email` varchar(150) NOT NULL,
  `token` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `sessions` (
  `id` varchar(255) NOT NULL,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `payload` longtext NOT NULL,
  `last_activity` int(11) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_sessions_user_id` (`user_id`),
  KEY `idx_sessions_last_activity` (`last_activity`),
  CONSTRAINT `fk_sessions_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id_user`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Data demo untuk satu pertemuan. Riwayat latihan belum terisi.
START TRANSACTION;

INSERT INTO `users` (`id_user`, `nama`, `email`, `password`, `status_akun`, `role`) VALUES
  (1, 'Admin Demo', 'admin@gmail.com', '$2y$12$4ws5sssLVn0qHEiKeOLf9u0umkBLjyionVAlDIydoP2o/6tRfWI9i', 'aktif', 'admin'),
  (2, 'Mahasiswa Demo', '2372010@maranatha.ac.id', '$2y$12$T3DZUoMx.slkhDZeCQLTqOpyqFu8vB6qCZqQtzF827WPnqXANYKN6', 'aktif', 'mahasiswa');

INSERT INTO `mahasiswa` (`nrp`, `id_user`, `angkatan`, `program_studi`) VALUES
  ('2372010', 2, 2023, 'Teknik Informatika');

INSERT INTO `pertemuan` (`id_pertemuan`, `nomor_pertemuan`, `judul_pertemuan`, `batas_penguasaan`, `status_pertemuan`, `jumlah_soal_awal`, `jumlah_soal_ulang`) VALUES
  (1, 1, 'Dasar Proses Bisnis', 70, 'published', 20, 20);

INSERT INTO `materi` (`id_materi`, `id_pertemuan`, `judul_materi`, `deskripsi`, `nama_file_asli`, `path_file`, `tipe_file`, `status_pemrosesan`, `status_materi`) VALUES
  (1, 1, 'Materi Demo — Dasar Proses Bisnis', 'Materi simulasi berbasis teks. Isi pembelajaran tersedia di chunk; tidak ada berkas PDF terlampir.', 'Materi Demo.pdf', '', 'pdf', 'berhasil', 'published');

INSERT INTO `topik_materi` (`id_topik`, `id_materi`, `nama_topik`, `deskripsi_topik`, `urutan_topik`, `kuota_soal_awal`) VALUES
  (1, 1, 'Pengantar Proses Bisnis', 'Topik contoh untuk demonstrasi.', 1, 5),
  (2, 1, 'Pemodelan Proses Bisnis', 'Topik contoh untuk demonstrasi.', 2, 5),
  (3, 1, 'Analisis Kinerja Proses', 'Topik contoh untuk demonstrasi.', 3, 5),
  (4, 1, 'Perbaikan Proses Bisnis', 'Topik contoh untuk demonstrasi.', 4, 5);

INSERT INTO `chunk_materi` (`id_chunk`, `id_topik`, `nomor_chunk`, `halaman_mulai`, `halaman_selesai`, `isi_teks`, `judul_bagian`, `jenis_lokasi`, `hash_chunk`) VALUES
  (1, 1, 1, 1, 1, 'Proses bisnis adalah aktivitas saling berhubungan yang mengubah input menjadi output bernilai. Proses memiliki pemicu, pelanggan, batas, tujuan, dan penanggung jawab. Proses inti menghasilkan nilai utama, proses pendukung menyediakan dukungan, dan proses manajemen mengarahkan organisasi.', 'Pengantar Proses Bisnis', 'halaman', '1ffd9a8c6840f162e805e3a2f84d562ee4bb663271b6f0f2be33daa945e48159'),
  (2, 2, 1, 2, 2, 'Model as-is menggambarkan kondisi sekarang, sedangkan to-be menggambarkan rancangan yang dituju. Model memuat aktivitas, urutan, kondisi keputusan, peran, handoff, output, serta alur pengecualian. Swimlane memperjelas tanggung jawab. Aktivitas independen dapat berjalan paralel.', 'Pemodelan Proses Bisnis', 'halaman', '9b7a96d926e9091de06d5a29dc6aa2f827d826057c9b25b66eba1d7c533a3846'),
  (3, 3, 1, 3, 3, 'Analisis memeriksa waktu, biaya, kualitas, dan throughput. Bottleneck membatasi kapasitas. Waktu total mencakup waktu kerja dan tunggu. Rework adalah pengerjaan ulang. Data waktu per tahap, variasi, persentase cacat, ketepatan waktu, dan analisis akar penyebab membantu menemukan peluang perbaikan.', 'Analisis Kinerja Proses', 'halaman', 'e8cad1631b986a3dfb4b60fcca7de9de56c04dc9a384afab541ee914f6d23102'),
  (4, 4, 1, 4, 4, 'Perbaikan dimulai dari masalah dan kondisi awal. Pilih pengurangan duplikasi, standardisasi, paralelisasi yang tepat, atau otomatisasi. PDCA meliputi Plan, Do, Check, Act. Uji coba terbatas, pelatihan, manajemen perubahan, dan pemantauan KPI diperlukan. Pertimbangkan waktu, kualitas, biaya, dan risiko bersama-sama.', 'Perbaikan Proses Bisnis', 'halaman', '4563babd66c0b190e8ac0305130e0030e572d94b867360bd6e036b16e088061c');

INSERT INTO `soal` (`id_soal`, `id_topik`, `pertanyaan`, `tingkat_kesulitan`, `sumber_soal`, `penjelasan_jawaban`, `status_validasi`) VALUES
  (1, 1, 'Apa yang dimaksud proses bisnis?', 'sedang', 'manual', 'Proses bisnis menghubungkan aktivitas, input, output, dan penerima nilai.', 'valid'),
  (2, 1, 'Manakah contoh input proses pemenuhan pesanan?', 'sedang', 'manual', 'Pesanan menjadi masukan yang memicu proses pemenuhan pesanan.', 'valid'),
  (3, 1, 'Manakah output utama proses pengiriman barang?', 'sedang', 'manual', 'Output adalah hasil proses; dalam pengiriman, hasil yang diharapkan adalah barang sampai kepada pelanggan.', 'valid'),
  (4, 1, 'Siapa yang disebut process owner?', 'sedang', 'manual', 'Process owner mengawasi dan bertanggung jawab atas pencapaian tujuan proses.', 'valid'),
  (5, 1, 'Manakah contoh proses inti perusahaan manufaktur?', 'sedang', 'manual', 'Proses inti menghasilkan nilai utama yang ditawarkan perusahaan kepada pelanggan.', 'valid'),
  (6, 1, 'Manakah contoh proses pendukung?', 'sedang', 'manual', 'Pemeliharaan TI mendukung proses inti agar dapat berjalan.', 'valid'),
  (7, 1, 'Manakah contoh proses manajemen?', 'sedang', 'manual', 'Proses manajemen mengarahkan, memantau, dan mengendalikan organisasi.', 'valid'),
  (8, 1, 'Apa manfaat melihat proses secara end-to-end?', 'sedang', 'manual', 'Sudut pandang end-to-end memperhatikan hubungan lintas fungsi sampai hasil akhir.', 'valid'),
  (9, 1, 'Apa yang membedakan proses dengan satu aktivitas?', 'sedang', 'manual', 'Aktivitas merupakan bagian dari proses yang lebih luas.', 'valid'),
  (10, 1, 'Dalam layanan pengajuan cuti, siapa pelanggan internalnya?', 'sedang', 'manual', 'Pelanggan internal menerima layanan dari unit lain di organisasi yang sama.', 'valid'),
  (11, 1, 'Mengapa tujuan proses perlu ditetapkan?', 'sedang', 'manual', 'Tujuan menjadi dasar untuk menilai apakah proses menghasilkan nilai yang diharapkan.', 'valid'),
  (12, 1, 'Apa makna batas proses?', 'sedang', 'manual', 'Batas proses menentukan ruang lingkup analisis agar tidak melebar tanpa arah.', 'valid'),
  (13, 1, 'Contoh pemicu proses penanganan keluhan adalah ...', 'mudah', 'manual', 'Pemicu merupakan kejadian yang memulai pelaksanaan proses.', 'valid'),
  (14, 1, 'Apa ciri proses lintas fungsi?', 'sedang', 'manual', 'Proses lintas fungsi menghubungkan pekerjaan dari beberapa unit untuk mencapai hasil bersama.', 'valid'),
  (15, 1, 'Mengapa dokumentasi proses diperlukan?', 'sedang', 'manual', 'Dokumentasi menyamakan pemahaman mengenai langkah, peran, dan aturan kerja.', 'valid'),
  (16, 2, 'Apa yang digambarkan model as-is?', 'sedang', 'manual', 'Model as-is merepresentasikan pelaksanaan proses saat ini.', 'valid'),
  (17, 2, 'Apa yang digambarkan model to-be?', 'sedang', 'manual', 'Model to-be menyatakan rancangan kondisi proses yang dituju.', 'valid'),
  (18, 2, 'Apa fungsi swimlane pada model proses?', 'sedang', 'manual', 'Swimlane memetakan aktivitas ke peran atau unit yang bertanggung jawab.', 'valid'),
  (19, 2, 'Dalam flowchart, simbol belah ketupat umumnya digunakan untuk ...', 'mudah', 'manual', 'Belah ketupat menandai percabangan keputusan berdasarkan suatu kondisi.', 'valid'),
  (20, 2, 'Apa fungsi panah alur pada flowchart?', 'sedang', 'manual', 'Panah menghubungkan langkah dan menunjukkan urutan alirannya.', 'valid'),
  (21, 2, 'Mengapa nama aktivitas sebaiknya menggunakan kata kerja dan objek?', 'sedang', 'manual', 'Nama seperti Memeriksa pesanan menyebutkan tindakan dan objek secara jelas.', 'valid'),
  (22, 2, 'Apa yang dimaksud handoff dalam alur proses?', 'sedang', 'manual', 'Handoff terjadi ketika pekerjaan atau informasi diserahkan ke pelaksana berikutnya.', 'valid'),
  (23, 2, 'Jika persetujuan bergantung pada nilai transaksi, model perlu memuat ...', 'sedang', 'manual', 'Kondisi keputusan menjelaskan kapan jalur persetujuan tertentu dipilih.', 'valid'),
  (24, 2, 'Dua aktivitas boleh dimodelkan paralel ketika ...', 'mudah', 'manual', 'Paralel sesuai jika aktivitas tidak memiliki ketergantungan urutan langsung.', 'valid'),
  (25, 2, 'Apa manfaat memecah proses besar menjadi subproses?', 'sedang', 'manual', 'Subproses membantu menyusun model secara bertingkat tanpa kehilangan hubungan dengan proses utama.', 'valid'),
  (26, 2, 'Mengapa model proses perlu dikonfirmasi kepada pelaksana?', 'sedang', 'manual', 'Pelaksana dapat memeriksa ketepatan langkah, pengecualian, dan tanggung jawab pada model.', 'valid'),
  (27, 2, 'Pada pemodelan proses, alur pengecualian menjelaskan ...', 'mudah', 'manual', 'Pengecualian seperti pembayaran gagal perlu jalur penanganan yang jelas.', 'valid'),
  (28, 2, 'Mengapa tingkat detail model perlu disesuaikan dengan tujuan?', 'sedang', 'manual', 'Tujuan dan audiens menentukan seberapa rinci model perlu dibuat.', 'valid'),
  (29, 2, 'Model hanya menulis Proses selesai tanpa menjelaskan hasilnya. Apa yang perlu diperjelas?', 'sedang', 'manual', 'Kondisi akhir dan output membantu pembaca memahami kapan tujuan proses tercapai.', 'valid'),
  (30, 2, 'Dalam alur pesanan ditolak karena stok kosong, apa yang perlu dimodelkan?', 'sedang', 'manual', 'Alur penolakan tetap memerlukan langkah dan komunikasi yang terdefinisi.', 'valid'),
  (31, 3, 'Apa yang dimaksud bottleneck?', 'sedang', 'manual', 'Bottleneck membatasi laju proses karena kapasitasnya lebih rendah daripada kebutuhan aliran.', 'valid'),
  (32, 3, 'Tiga tahap berurutan memiliki kapasitas 12, 5, dan 9 pesanan per jam. Berapa kapasitas maksimum alur tanpa perubahan?', 'sedang', 'manual', 'Kapasitas keseluruhan dibatasi tahap terendah, yaitu 5 pesanan per jam.', 'valid'),
  (33, 3, 'Jika waktu kerja 15 menit dan waktu tunggu 45 menit, berapa total waktu yang dilalui satu kasus?', 'sedang', 'manual', 'Total waktu mencakup waktu pengerjaan dan waktu tunggu, yaitu 15 + 45 menit.', 'valid'),
  (34, 3, 'Ukuran cycle time umumnya digunakan untuk melihat ...', 'mudah', 'manual', 'Cycle time mengukur durasi penyelesaian; batas awal dan akhirnya harus ditetapkan dengan jelas.', 'valid'),
  (35, 3, 'Apa yang dimaksud throughput?', 'sedang', 'manual', 'Throughput menyatakan laju keluaran proses, misalnya pesanan selesai per jam.', 'valid'),
  (36, 3, 'Dari 100 pesanan, 8 mengalami kesalahan. Berapa persentase kesalahan?', 'sedang', 'manual', 'Persentase kesalahan = 8 dibagi 100 dikali 100%.', 'valid'),
  (37, 3, 'Dari 50 pengiriman, 45 tepat waktu. Berapa persentase ketepatan waktu?', 'sedang', 'manual', 'Ketepatan waktu = 45/50 × 100% = 90%.', 'valid'),
  (38, 3, 'Apa manfaat analisis akar penyebab?', 'sedang', 'manual', 'Analisis akar penyebab mencari faktor yang menghasilkan masalah sehingga perbaikannya tepat sasaran.', 'valid'),
  (39, 3, 'Keluhan keterlambatan meningkat. Data mana yang paling langsung membantu menelusuri sumber waktunya?', 'sedang', 'manual', 'Timestamp tiap tahap membantu memisahkan waktu kerja dan waktu tunggu serta menemukan titik terlambat.', 'valid'),
  (40, 3, 'Apa yang dimaksud rework?', 'sedang', 'manual', 'Rework mengulang atau memperbaiki pekerjaan sehingga dapat menambah biaya dan waktu proses.', 'valid'),
  (41, 3, 'Mengapa rata-rata waktu saja kadang belum cukup untuk menilai proses?', 'sedang', 'manual', 'Penyebaran waktu dan kasus ekstrem perlu diperiksa agar masalah tidak tertutup oleh nilai rata-rata.', 'valid'),
  (42, 3, 'Apa tujuan menetapkan KPI proses?', 'sedang', 'manual', 'KPI menghubungkan tujuan proses dengan ukuran yang dapat dipantau.', 'valid'),
  (43, 3, 'Suatu unit menaikkan kecepatan kerja tetapi jumlah cacat ikut meningkat. Apa evaluasi yang tepat?', 'sedang', 'manual', 'Perbaikan satu indikator perlu dilihat bersama dampaknya terhadap kualitas dan tujuan proses lain.', 'valid'),
  (44, 3, 'Dalam analisis proses, aktivitas bernilai tambah terutama dinilai dari ...', 'mudah', 'manual', 'Nilai tambah dilihat dari kontribusi aktivitas pada hasil yang dibutuhkan pelanggan.', 'valid'),
  (45, 3, 'Tahap administrasi membutuhkan 2 menit kerja dan 3 jam menunggu persetujuan. Peluang perbaikan waktu terbesar ada pada ...', 'mudah', 'manual', 'Waktu tunggu mendominasi durasi sehingga layak menjadi prioritas analisis perbaikan.', 'valid'),
  (46, 4, 'Apa langkah awal sebelum merancang perbaikan proses?', 'sedang', 'manual', 'Pemahaman kondisi awal dan masalah menjadi dasar memilih perbaikan yang relevan.', 'valid'),
  (47, 4, 'Apa yang dimaksud otomatisasi proses?', 'sedang', 'manual', 'Otomatisasi memanfaatkan teknologi untuk menjalankan tugas yang dapat dirumuskan aturannya.', 'valid'),
  (48, 4, 'Mengapa proses yang buruk perlu ditinjau sebelum diotomatisasi?', 'sedang', 'manual', 'Otomatisasi sebaiknya diterapkan pada alur yang telah dipahami dan diperbaiki.', 'valid'),
  (49, 4, 'Apa manfaat standardisasi prosedur?', 'sedang', 'manual', 'Standar memberi acuan kerja yang konsisten sambil tetap memungkinkan penanganan pengecualian.', 'valid'),
  (50, 4, 'Pada siklus PDCA, tahap Plan berfokus pada ...', 'mudah', 'manual', 'Plan menetapkan masalah, tujuan, dan rencana tindakan perbaikan.', 'valid'),
  (51, 4, 'Pada siklus PDCA, tahap Do berfokus pada ...', 'mudah', 'manual', 'Do menjalankan rencana, sering dimulai pada skala uji coba.', 'valid'),
  (52, 4, 'Pada siklus PDCA, tahap Check berfokus pada ...', 'mudah', 'manual', 'Check mengevaluasi bukti hasil untuk mengetahui apakah tujuan perbaikan tercapai.', 'valid'),
  (53, 4, 'Pada siklus PDCA, tahap Act berfokus pada ...', 'mudah', 'manual', 'Act menindaklanjuti hasil evaluasi untuk mempertahankan perbaikan atau menyesuaikan langkah berikutnya.', 'valid'),
  (54, 4, 'Mengapa pilot project digunakan sebelum penerapan luas?', 'sedang', 'manual', 'Pilot membantu memvalidasi rancangan dan mengurangi ketidakpastian sebelum perluasan.', 'valid'),
  (55, 4, 'Apa tujuan membandingkan KPI sebelum dan sesudah perbaikan?', 'sedang', 'manual', 'Perbandingan dengan definisi indikator dan kondisi yang sebanding membantu menilai dampak perubahan.', 'valid'),
  (56, 4, 'Apa contoh menghilangkan duplikasi aktivitas?', 'sedang', 'manual', 'Pemakaian ulang data yang sama mengurangi input berulang dan peluang kesalahan.', 'valid'),
  (57, 4, 'Jika aturan mengizinkan dua pemeriksaan independen dilakukan bersamaan, perbaikannya adalah ...', 'sedang', 'manual', 'Paralelisasi dapat mempersingkat waktu bila tidak ada ketergantungan urutan dan pengendalian tetap terjaga.', 'valid'),
  (58, 4, 'Apa peran manajemen perubahan dalam perbaikan proses?', 'sedang', 'manual', 'Komunikasi, pelatihan, dan dukungan membantu penerapan perubahan pada pelaksana proses.', 'valid'),
  (59, 4, 'Mengapa pemantauan tetap diperlukan setelah perbaikan diterapkan?', 'sedang', 'manual', 'Pemantauan menunjukkan apakah perbaikan tetap efektif dalam kondisi operasional nyata.', 'valid'),
  (60, 4, 'Usulan menghapus verifikasi transaksi membuat proses lebih cepat tetapi meningkatkan risiko kesalahan. Apa tindakan yang tepat?', 'sedang', 'manual', 'Perbaikan perlu menyeimbangkan waktu, kualitas, biaya, dan pengendalian risiko.', 'valid');

INSERT INTO `opsi_soal` (`id_opsi`, `id_soal`, `label_opsi`, `isi_opsi`, `is_benar`) VALUES
  (1, 1, 'A', 'Daftar nama karyawan perusahaan', 0),
  (2, 1, 'B', 'Kumpulan perangkat keras kantor', 0),
  (3, 1, 'C', 'Catatan saldo kas saja', 0),
  (4, 1, 'D', 'Rangkaian aktivitas yang mengubah input menjadi output bernilai bagi pelanggan', 1),
  (5, 2, 'A', 'Laporan kepuasan akhir pelanggan', 0),
  (6, 2, 'B', 'Bukti penerimaan barang oleh pelanggan', 0),
  (7, 2, 'C', 'Pesanan yang diajukan pelanggan', 1),
  (8, 2, 'D', 'Barang yang sudah diterima pelanggan', 0),
  (9, 3, 'A', 'Jadwal rapat pemasaran', 0),
  (10, 3, 'B', 'Barang diterima pelanggan sesuai pesanan', 1),
  (11, 3, 'C', 'Permintaan barang baru dari pelanggan', 0),
  (12, 3, 'D', 'Daftar calon pemasok', 0),
  (13, 4, 'A', 'Pihak yang bertanggung jawab atas kinerja proses secara menyeluruh', 1),
  (14, 4, 'B', 'Semua pengunjung situs perusahaan', 0),
  (15, 4, 'C', 'Pemasok peralatan kantor saja', 0),
  (16, 4, 'D', 'Pelanggan yang memberi rating tertinggi', 0),
  (17, 5, 'A', 'Mengurus cuti pegawai', 0),
  (18, 5, 'B', 'Memperbaiki jaringan kantor', 0),
  (19, 5, 'C', 'Menghitung tunjangan pegawai', 0),
  (20, 5, 'D', 'Memproduksi barang untuk memenuhi kebutuhan pelanggan', 1),
  (21, 6, 'A', 'Produksi barang pesanan pelanggan', 0),
  (22, 6, 'B', 'Pelaksanaan jasa utama perusahaan', 0),
  (23, 6, 'C', 'Pemeliharaan infrastruktur teknologi informasi', 1),
  (24, 6, 'D', 'Penyerahan produk utama kepada pelanggan', 0),
  (25, 7, 'A', 'Mengantar paket ke alamat pelanggan', 0),
  (26, 7, 'B', 'Menetapkan sasaran dan mengevaluasi kinerja perusahaan', 1),
  (27, 7, 'C', 'Mengemas satu barang pesanan', 0),
  (28, 7, 'D', 'Memindai barcode barang di kasir', 0),
  (29, 8, 'A', 'Memahami alur dari kebutuhan awal sampai hasil yang diterima pelanggan', 1),
  (30, 8, 'B', 'Membatasi analisis pada satu meja kerja', 0),
  (31, 8, 'C', 'Menghilangkan semua kebutuhan koordinasi', 0),
  (32, 8, 'D', 'Menganggap setiap divisi bekerja tanpa hubungan', 0),
  (33, 9, 'A', 'Aktivitas selalu melibatkan seluruh perusahaan', 0),
  (34, 9, 'B', 'Proses tidak mempunyai tujuan', 0),
  (35, 9, 'C', 'Aktivitas tidak dapat memiliki pelaksana', 0),
  (36, 9, 'D', 'Proses terdiri dari aktivitas yang saling berhubungan untuk mencapai hasil', 1),
  (37, 10, 'A', 'Kurir eksternal', 0),
  (38, 10, 'B', 'Semua pesaing perusahaan', 0),
  (39, 10, 'C', 'Pegawai yang mengajukan cuti', 1),
  (40, 10, 'D', 'Pembeli produk di toko perusahaan', 0),
  (41, 11, 'A', 'Agar pelanggan tidak boleh memberi masukan', 0),
  (42, 11, 'B', 'Agar hasil dan ukuran keberhasilan proses dapat ditentukan', 1),
  (43, 11, 'C', 'Agar proses tidak perlu diukur lagi', 0),
  (44, 11, 'D', 'Agar semua aktivitas selalu otomatis', 0),
  (45, 12, 'A', 'Penentuan titik awal dan titik akhir proses yang dianalisis', 1),
  (46, 12, 'B', 'Daftar maksimum gaji pegawai', 0),
  (47, 12, 'C', 'Jumlah komputer dalam organisasi', 0),
  (48, 12, 'D', 'Larangan proses melibatkan pelanggan', 0),
  (49, 13, 'A', 'Petugas menutup tiket yang selesai', 0),
  (50, 13, 'B', 'Pelanggan menerima solusi akhir', 0),
  (51, 13, 'C', 'Manajer menerima laporan bulanan setelah penanganan', 0),
  (52, 13, 'D', 'Pelanggan mengirim keluhan', 1),
  (53, 14, 'A', 'Tidak memiliki perpindahan informasi', 0),
  (54, 14, 'B', 'Tidak memerlukan tanggung jawab pelaksana', 0),
  (55, 14, 'C', 'Aktivitasnya melibatkan lebih dari satu unit organisasi', 1),
  (56, 14, 'D', 'Hanya dilakukan satu orang di satu unit', 0),
  (57, 15, 'A', 'Menghapus kebutuhan pengukuran kinerja', 0),
  (58, 15, 'B', 'Menjadi acuan bersama untuk memahami dan menjalankan alur kerja', 1),
  (59, 15, 'C', 'Menjamin tidak akan pernah ada perubahan', 0),
  (60, 15, 'D', 'Menggantikan seluruh komunikasi organisasi', 0),
  (61, 16, 'A', 'Kondisi proses yang sedang berjalan', 1),
  (62, 16, 'B', 'Rancangan proses masa depan saja', 0),
  (63, 16, 'C', 'Target laba lima tahun ke depan', 0),
  (64, 16, 'D', 'Struktur gaji seluruh pegawai', 0),
  (65, 17, 'A', 'Riwayat transaksi tahun lalu', 0),
  (66, 17, 'B', 'Daftar aset tetap saja', 0),
  (67, 17, 'C', 'Alur lama tanpa perubahan apa pun', 0),
  (68, 17, 'D', 'Rancangan proses yang diharapkan setelah perbaikan', 1),
  (69, 18, 'A', 'Menunjukkan seluruh nilai stok', 0),
  (70, 18, 'B', 'Menghapus hubungan antaraktivitas', 0),
  (71, 18, 'C', 'Memperjelas pelaksana atau tanggung jawab setiap aktivitas', 1),
  (72, 18, 'D', 'Menghitung laba otomatis', 0),
  (73, 19, 'A', 'Aktivitas biasa tanpa kondisi', 0),
  (74, 19, 'B', 'Keputusan berdasarkan kondisi', 1),
  (75, 19, 'C', 'Penyimpanan fisik semua dokumen', 0),
  (76, 19, 'D', 'Awal proses saja', 0),
  (77, 20, 'A', 'Menunjukkan arah urutan pelaksanaan langkah', 1),
  (78, 20, 'B', 'Menghitung waktu kerja secara otomatis', 0),
  (79, 20, 'C', 'Menentukan gaji penanggung jawab', 0),
  (80, 20, 'D', 'Menyatakan seluruh langkah terjadi bersamaan', 0),
  (81, 21, 'A', 'Agar model tidak memerlukan pelaksana', 0),
  (82, 21, 'B', 'Agar semua aktivitas dianggap keputusan', 0),
  (83, 21, 'C', 'Agar nama aktivitas selalu satu huruf', 0),
  (84, 21, 'D', 'Agar tindakan yang dilakukan mudah dipahami', 1),
  (85, 22, 'A', 'Penggantian tujuan organisasi', 0),
  (86, 22, 'B', 'Penambahan saldo kas otomatis', 0),
  (87, 22, 'C', 'Perpindahan pekerjaan atau informasi antarperan', 1),
  (88, 22, 'D', 'Penghapusan seluruh dokumen proses', 0),
  (89, 23, 'A', 'Satu langkah tanpa aturan persetujuan', 0),
  (90, 23, 'B', 'Percabangan keputusan dengan kondisi yang jelas', 1),
  (91, 23, 'C', 'Dua akhir tanpa hubungan alur', 0),
  (92, 23, 'D', 'Hanya daftar pegawai', 0),
  (93, 24, 'A', 'Keduanya dapat berjalan tanpa menunggu hasil satu sama lain', 1),
  (94, 24, 'B', 'Aktivitas kedua selalu memerlukan hasil aktivitas pertama', 0),
  (95, 24, 'C', 'Keduanya harus dikerjakan orang yang sama secara berurutan', 0),
  (96, 24, 'D', 'Tidak ada informasi tentang hubungan aktivitas', 0),
  (97, 25, 'A', 'Menghilangkan tujuan proses utama', 0),
  (98, 25, 'B', 'Menganggap semua aktivitas tidak berhubungan', 0),
  (99, 25, 'C', 'Membuat alur tidak mempunyai awal', 0),
  (100, 25, 'D', 'Mengelola detail agar model lebih mudah dipahami', 1),
  (101, 26, 'A', 'Agar diagram tidak boleh diperbarui', 0),
  (102, 26, 'B', 'Agar pengukuran tidak lagi diperlukan', 0),
  (103, 26, 'C', 'Memastikan model sesuai praktik yang benar-benar dijalankan', 1),
  (104, 26, 'D', 'Agar seluruh masalah proses otomatis selesai', 0),
  (105, 27, 'A', 'Hanya jalur transaksi sukses', 0),
  (106, 27, 'B', 'Penanganan kondisi yang menyimpang dari alur normal', 1),
  (107, 27, 'C', 'Seluruh langkah yang pasti tidak terjadi', 0),
  (108, 27, 'D', 'Daftar hari libur nasional', 0),
  (109, 28, 'A', 'Agar model memuat informasi yang diperlukan pembacanya', 1),
  (110, 28, 'B', 'Agar semua model selalu sesingkat satu kotak', 0),
  (111, 28, 'C', 'Agar dokumen proses tidak boleh memiliki subproses', 0),
  (112, 28, 'D', 'Agar pengukuran waktu dilarang', 0),
  (113, 29, 'A', 'Warna meja pelaksana', 0),
  (114, 29, 'B', 'Nomor telepon semua pesaing', 0),
  (115, 29, 'C', 'Harga komputer pembuat model', 0),
  (116, 29, 'D', 'Kondisi akhir dan output yang dihasilkan', 1),
  (117, 30, 'A', 'Menghapus semua keputusan stok', 0),
  (118, 30, 'B', 'Menganggap pelanggan otomatis mengetahui penolakan', 0),
  (119, 30, 'C', 'Pemberitahuan penolakan atau alternatif penanganan kepada pelanggan', 1),
  (120, 30, 'D', 'Tetap mengirim barang yang tidak tersedia', 0),
  (121, 31, 'A', 'Tahap yang selalu pertama pada diagram', 0),
  (122, 31, 'B', 'Bagian proses dengan kapasitas yang membatasi keluaran keseluruhan', 1),
  (123, 31, 'C', 'Aktivitas dengan nama paling panjang', 0),
  (124, 31, 'D', 'Unit dengan jumlah kursi terbanyak', 0),
  (125, 32, 'A', '5 pesanan per jam', 1),
  (126, 32, 'B', '9 pesanan per jam', 0),
  (127, 32, 'C', '12 pesanan per jam', 0),
  (128, 32, 'D', '26 pesanan per jam', 0),
  (129, 33, 'A', '30 menit', 0),
  (130, 33, 'B', '45 menit', 0),
  (131, 33, 'C', '15 menit', 0),
  (132, 33, 'D', '60 menit', 1),
  (133, 34, 'A', 'Nilai pembelian semua komputer', 0),
  (134, 34, 'B', 'Banyaknya warna pada diagram', 0),
  (135, 34, 'C', 'Lama waktu penyelesaian satu siklus atau kasus sesuai batas pengukuran', 1),
  (136, 34, 'D', 'Jumlah departemen perusahaan', 0),
  (137, 35, 'A', 'Biaya satu mesin tanpa periode', 0),
  (138, 35, 'B', 'Jumlah kasus atau unit yang diselesaikan per satuan waktu', 1),
  (139, 35, 'C', 'Total waktu tunggu satu kasus saja', 0),
  (140, 35, 'D', 'Jumlah semua jabatan', 0),
  (141, 36, 'A', '8%', 1),
  (142, 36, 'B', '92%', 0),
  (143, 36, 'C', '0,8%', 0),
  (144, 36, 'D', '80%', 0),
  (145, 37, 'A', '45%', 0),
  (146, 37, 'B', '10%', 0),
  (147, 37, 'C', '95%', 0),
  (148, 37, 'D', '90%', 1),
  (149, 38, 'A', 'Menjamin semua masalah punya satu penyebab', 0),
  (150, 38, 'B', 'Menghapus pengumpulan bukti', 0),
  (151, 38, 'C', 'Menemukan penyebab mendasar agar solusi tidak hanya menangani gejala', 1),
  (152, 38, 'D', 'Mengganti semua pegawai tanpa analisis', 0),
  (153, 39, 'A', 'Nama semua kompetitor', 0),
  (154, 39, 'B', 'Waktu masuk dan selesai pada tiap tahap proses', 1),
  (155, 39, 'C', 'Warna seragam setiap pegawai', 0),
  (156, 39, 'D', 'Jumlah foto kantor di situs', 0),
  (157, 40, 'A', 'Pengerjaan ulang akibat hasil sebelumnya belum memenuhi kebutuhan', 1),
  (158, 40, 'B', 'Aktivitas pertama yang selalu benar', 0),
  (159, 40, 'C', 'Waktu istirahat resmi saja', 0),
  (160, 40, 'D', 'Penerimaan pesanan baru yang berbeda', 0),
  (161, 41, 'A', 'Rata-rata selalu sama dengan waktu terlama', 0),
  (162, 41, 'B', 'Rata-rata pasti menunjukkan semua penyebab masalah', 0),
  (163, 41, 'C', 'Rata-rata tidak memerlukan satuan waktu', 0),
  (164, 41, 'D', 'Rata-rata dapat menutupi variasi dan kasus yang sangat lambat', 1),
  (165, 42, 'A', 'Memastikan semua indikator harus naik', 0),
  (166, 42, 'B', 'Menghapus evaluasi berkala', 0),
  (167, 42, 'C', 'Mengukur pencapaian tujuan proses menggunakan indikator yang jelas', 1),
  (168, 42, 'D', 'Mengganti seluruh prosedur dengan angka', 0),
  (169, 43, 'A', 'Hentikan semua pengukuran', 0),
  (170, 43, 'B', 'Periksa waktu dan kualitas secara bersamaan', 1),
  (171, 43, 'C', 'Nyatakan proses pasti lebih baik karena lebih cepat', 0),
  (172, 43, 'D', 'Abaikan cacat karena bukan ukuran waktu', 0),
  (173, 44, 'A', 'Kontribusinya terhadap hasil yang dibutuhkan pelanggan', 1),
  (174, 44, 'B', 'Seberapa mahal kursi pelaksananya', 0),
  (175, 44, 'C', 'Banyaknya tanda tangan tanpa tujuan', 0),
  (176, 44, 'D', 'Lamanya aktivitas tanpa melihat manfaat', 0),
  (177, 45, 'A', 'Pengurangan satu detik mengetik', 0),
  (178, 45, 'B', 'Penggantian judul formulir saja', 0),
  (179, 45, 'C', 'Penambahan warna diagram', 0),
  (180, 45, 'D', 'Waktu tunggu persetujuan', 1),
  (181, 46, 'A', 'Menghapus seluruh aktivitas sekaligus', 0),
  (182, 46, 'B', 'Menetapkan solusi sebelum mengetahui masalah', 0),
  (183, 46, 'C', 'Memahami masalah dan kondisi proses saat ini', 1),
  (184, 46, 'D', 'Membeli aplikasi tanpa melihat kebutuhan', 0),
  (185, 47, 'A', 'Mengubah nama unit tanpa mengubah pekerjaan', 0),
  (186, 47, 'B', 'Menggunakan teknologi untuk menjalankan aktivitas yang sesuai secara otomatis', 1),
  (187, 47, 'C', 'Menghilangkan seluruh tujuan proses', 0),
  (188, 47, 'D', 'Menambah semua pemeriksaan manual', 0),
  (189, 48, 'A', 'Agar teknologi tidak mempercepat pemborosan atau kesalahan yang sama', 1),
  (190, 48, 'B', 'Karena semua teknologi pasti gagal', 0),
  (191, 48, 'C', 'Karena proses tidak boleh berubah', 0),
  (192, 48, 'D', 'Agar tidak perlu mengetahui kebutuhan pengguna', 0),
  (193, 49, 'A', 'Menjamin semua situasi tidak memerlukan pengecualian', 0),
  (194, 49, 'B', 'Meniadakan kebutuhan pelatihan', 0),
  (195, 49, 'C', 'Membuat indikator kinerja tidak relevan', 0),
  (196, 49, 'D', 'Mengurangi variasi pelaksanaan yang tidak diperlukan', 1),
  (197, 50, 'A', 'Menerapkan permanen semua usulan', 0),
  (198, 50, 'B', 'Menghapus hasil evaluasi sebelumnya', 0),
  (199, 50, 'C', 'Merencanakan perbaikan berdasarkan masalah dan target', 1),
  (200, 50, 'D', 'Menetapkan hasil tanpa data', 0),
  (201, 51, 'A', 'Menghentikan semua aktivitas pengukuran', 0),
  (202, 51, 'B', 'Melaksanakan rencana atau uji coba perbaikan', 1),
  (203, 51, 'C', 'Membandingkan hasil akhir saja', 0),
  (204, 51, 'D', 'Menentukan masalah tanpa tindakan', 0),
  (205, 52, 'A', 'Membandingkan hasil pelaksanaan dengan target', 1),
  (206, 52, 'B', 'Menyusun struktur organisasi baru tanpa evaluasi', 0),
  (207, 52, 'C', 'Menjalankan kegiatan tanpa mencatat hasil', 0),
  (208, 52, 'D', 'Menganggap seluruh rencana pasti berhasil', 0),
  (209, 53, 'A', 'Mengulangi masalah tanpa tindakan', 0),
  (210, 53, 'B', 'Menghapus target yang belum diperiksa', 0),
  (211, 53, 'C', 'Mengganti semua ukuran dengan opini', 0),
  (212, 53, 'D', 'Menindaklanjuti evaluasi dengan standardisasi atau penyesuaian', 1),
  (213, 54, 'A', 'Menghindari seluruh umpan balik pengguna', 0),
  (214, 54, 'B', 'Menghapus kebutuhan data awal', 0),
  (215, 54, 'C', 'Menguji manfaat dan menemukan kendala pada skala terbatas', 1),
  (216, 54, 'D', 'Menjamin tidak perlu evaluasi lagi', 0),
  (217, 55, 'A', 'Mengganti semua data dengan perkiraan', 0),
  (218, 55, 'B', 'Menilai dampak perubahan terhadap kinerja proses', 1),
  (219, 55, 'C', 'Membuktikan perubahan pasti berhasil tanpa konteks', 0),
  (220, 55, 'D', 'Memastikan kedua periode memakai satuan berbeda', 0),
  (221, 56, 'A', 'Mengisi data pelanggan sekali lalu menggunakannya pada tahap terkait', 1),
  (222, 56, 'B', 'Meminta pelanggan mengisi formulir sama tiga kali', 0),
  (223, 56, 'C', 'Menambahkan persetujuan identik pada semua tahap', 0),
  (224, 56, 'D', 'Menyalin data manual tanpa kebutuhan', 0),
  (225, 57, 'A', 'Menunggu keduanya selesai sebelum memulai pemeriksaan pertama', 0),
  (226, 57, 'B', 'Menghapus hasil pemeriksaan tanpa penilaian risiko', 0),
  (227, 57, 'C', 'Menambah antrean baru di antara keduanya', 0),
  (228, 57, 'D', 'Menjalankan keduanya paralel dengan koordinasi yang jelas', 1),
  (229, 58, 'A', 'Mengganti kebutuhan pelatihan dengan larangan bertanya', 0),
  (230, 58, 'B', 'Menganggap semua penolakan tidak memiliki alasan', 0),
  (231, 58, 'C', 'Membantu orang memahami dan menerapkan cara kerja baru', 1),
  (232, 58, 'D', 'Memastikan pengguna tidak memperoleh informasi', 0),
  (233, 59, 'A', 'Untuk menghindari seluruh evaluasi pelanggan', 0),
  (234, 59, 'B', 'Memastikan hasil bertahan dan mendeteksi masalah baru', 1),
  (235, 59, 'C', 'Karena semua perbaikan pasti gagal', 0),
  (236, 59, 'D', 'Agar proses tidak pernah boleh disesuaikan lagi', 0),
  (237, 60, 'A', 'Evaluasi manfaat waktu dan risiko sebelum menetapkan perubahan', 1),
  (238, 60, 'B', 'Langsung hapus verifikasi karena waktu satu-satunya tujuan', 0),
  (239, 60, 'C', 'Abaikan potensi kesalahan seluruhnya', 0),
  (240, 60, 'D', 'Jangan pernah mengubah proses apa pun', 0);

INSERT INTO `progres_pertemuan` (`nrp_mahasiswa`, `id_pertemuan`, `akses_dibuka_pada`) VALUES ('2372010', 1, CURRENT_TIMESTAMP);

COMMIT;
