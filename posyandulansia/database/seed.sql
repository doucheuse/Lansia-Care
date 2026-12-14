-- Seed Data Awal Lansia Care (Posyandu Lansia Kalurahan Bausasran)
USE `lansia_care`;

SET FOREIGN_KEY_CHECKS = 0;
TRUNCATE TABLE `konfirmasi_kehadiran`;
TRUNCATE TABLE `question_logs`;
TRUNCATE TABLE `health_records`;
TRUNCATE TABLE `announcements`;
TRUNCATE TABLE `jadwal_posyandu`;
TRUNCATE TABLE `posyandu_knowledge`;
TRUNCATE TABLE `kontak_layanan`;
TRUNCATE TABLE `layanan_meja`;
TRUNCATE TABLE `users`;
TRUNCATE TABLE `lansia_profiles`;
SET FOREIGN_KEY_CHECKS = 1;

-- 1. Profil Warga Lansia (untuk Catatan Sehatku / KMS Digital)
INSERT INTO `lansia_profiles`
(`id`, `kode_warga`, `nama_lengkap`, `tahun_lahir`, `jenis_kelamin`, `wilayah_rw`, `alamat_ringkas`, `kontak_darurat`, `kategori_kemandirian`, `catatan_kondisi`, `is_active`)
VALUES
(1, 'LNS-001', 'Ibu Wagiyem', 1955, 'P', 'RW 03', 'Jl. Tukangan No. 18, Bausasran', 'Bu Ratna (Anak) — 081234567899', 'Kategori A - Mandiri', 'Riwayat hipertensi ringan terkontrol, rutin senam pagi.', 1),
(2, 'LNS-002', 'Bapak Karto Sudarmo', 1951, 'L', 'RW 08', 'Jl. Bausasran Wetan Gang II', 'Mas Budi (Anak) — 081299887766', 'Kategori A - Mandiri', 'Pemantauan gula darah berkala, memakai kacamata baca.', 1),
(3, 'LNS-003', 'Ibu Poniyem', 1948, 'P', 'RW 05', 'Jl. Bausasran Tengah No. 7', 'Mbak Sari (Wali) — 085611223344', 'Kategori B - Ketergantungan Ringan', 'Menggunakan tongkat bantu jalan, membutuhkan kursi tunggu dekat pintu.', 1),
(4, 'LNS-004', 'Bapak Sutrisno', 1957, 'L', 'RW 01', 'Jl. Suryatmajan Selatan No. 12', 'Ibu Tini (Istri) — 081344556677', 'Kategori A - Mandiri', 'Kondisi stabil, aktif mengikuti Posyandu bulanan.', 1);

-- 2. Akun Demo Pengguna
-- Pengelola Kader : username `kader` atau HP `081234567890` | sandi: `kader123`
-- User Lansia/Wali: username `warga` atau HP `081234567899` | PIN/sandi: `123456`
-- User Wali 2     : username `ratna` atau HP `081299887766` | sandi: `lansia123`
INSERT INTO `users`
(`id`, `username`, `phone`, `nama_lengkap`, `email`, `password_hash`, `role`, `wilayah_rw`, `linked_lansia_id`, `is_active`)
VALUES
(1, 'kader', '081234567890', 'Ibu Hartini (Kader Koordinator)', 'kader@bausasran.id', '$2y$10$01q.jEydptD9Xs8yEkw/hOqffW/3FfFVeyLo9bgi4jAvnKzPMPZFS', 'pengelola', 'RW 01 - RW 12', NULL, 1),
(2, 'warga', '081234567899', 'Bu Ratna (Wali Ibu Wagiyem)', 'warga@bausasran.id', '$2y$10$jl8WX7zi/p/iNlP3egsl8umWQVSbbm2S0s7teUDwljgCooABl4dWS', 'user', 'RW 03', 1, 1),
(3, 'ratna', '081299887766', 'Mas Budi (Wali Bp. Karto)', 'budi@bausasran.id', '$2y$10$Zzw.t0a4orOUAB8obL7NDuGQrxL4T8SBygUBqbnzAJ5J8cgLWunjK', 'user', 'RW 08', 2, 1);

-- 3. Riwayat Pemeriksaan KMS Digital (HealthRecord)
INSERT INTO `health_records`
(`lansia_id`, `recorded_by`, `tanggal_periksa`, `berat_badan_kg`, `tinggi_badan_cm`, `lingkar_pinggang_cm`, `imt`, `tekanan_sistolik`, `tekanan_diastolik`, `gula_darah_mgdl`, `kolesterol_mgdl`, `asam_urat_mgdl`, `skor_mna`, `kategori_barthel`, `gejala_tbc_count`, `status_rujukan`, `catatan_kader`)
VALUES
(1, 1, '2026-12-07', 54.5, 152.0, 82.0, 23.6, 134, 84, 118, 185, 5.4, 13, 'Kategori A - Mandiri', 0, 'Tidak Perlu', 'Tekanan darah terkontrol. Pertahankan konsumsi sayur, ikan laut, dan minum air putih minimal 1,8 liter/hari.'),
(1, 1, '2026-11-09', 55.0, 152.0, 83.0, 23.8, 142, 88, 126, NULL, NULL, 12, 'Kategori A - Mandiri', 0, 'Pantau Kader', 'Tensi sedikit naik (142/88). Kurangi makanan asin dan lanjutkan senam BBTT 3x seminggu.'),
(1, 1, '2026-10-12', 55.2, 152.0, 83.0, 23.9, 138, 86, 122, 192, 5.8, 13, 'Kategori A - Mandiri', 0, 'Tidak Perlu', 'Kondisi baik dan bugar. Rutin minum obat tensi sesuai anjuran Puskesmas.'),
(2, 1, '2026-12-07', 63.0, 165.0, 88.0, 23.1, 128, 80, 146, 198, 6.2, 13, 'Kategori A - Mandiri', 0, 'Pantau Kader', 'Gula darah sewaktu 146 mg/dL, dianjurkan ikut cek gula darah puasa bulan depan.'),
(2, 1, '2026-11-09', 63.8, 165.0, 89.0, 23.4, 130, 82, 138, NULL, NULL, 13, 'Kategori A - Mandiri', 0, 'Tidak Perlu', 'Kondisi stabil. Kurangi teh manis di pagi hari.'),
(3, 1, '2026-12-07', 46.0, 148.0, 76.0, 21.0, 164, 96, 132, NULL, NULL, 10, 'Kategori B - Ketergantungan Ringan', 0, 'Rujuk Puskesmas', 'Tensi tinggi (164/96 mmHg). Diberikan surat rujukan ke Puskesmas Danurejan I untuk evaluasi lanjutan.'),
(4, 1, '2026-12-07', 66.0, 168.0, 87.0, 23.4, 122, 78, 108, 175, 5.5, 14, 'Kategori A - Mandiri', 0, 'Tidak Perlu', 'Hasil pemeriksaan sangat baik. Aktif sebagai promotor CERDIK di lingkungan RW 01.');

-- 4. Jadwal Kegiatan Posyandu Lansia
INSERT INTO `jadwal_posyandu`
(`id`, `judul_kegiatan`, `tanggal_kegiatan`, `jam_mulai`, `jam_selesai`, `wilayah_rw`, `nama_lokasi`, `alamat_detail`, `layanan_tersedia`, `fasilitas_akses`, `maps_url`, `tema_kegiatan`, `status`, `created_by`)
VALUES
(1, 'Posyandu Lansia RW 03', '2026-12-14', '08:00:00', '11:00:00', 'RW 03',
 'Balai RW 03 Bausasran',
 'Jl. Tukangan, Bausasran, Danurejan, Kota Yogyakarta',
 'Cek tensi, timbang berat badan, gula darah puasa, dan senam lansia ringan.',
 'Lantai dasar rata, tersedia pegangan handrail dan kursi tunggu.',
 'https://maps.google.com/?q=Balai+RW+03+Bausasran+Danurejan+Yogyakarta',
 'Persiapan Cek Gula Darah Puasa & Senam BBTT', 'Akan Datang', 1),

(2, 'Senam Bugar & Tensi RW 05', '2026-12-18', '07:30:00', '10:30:00', 'RW 05',
 'Halaman Pendopo Kalurahan',
 'Jl. Bausasran Tengah, Danurejan, Kota Yogyakarta',
 'Senam sendi ringan, ukur tekanan darah, dan pembagian PMT hangat.',
 'Akses masuk lebar ramah kursi roda, halaman datar anti-selip.',
 'https://maps.google.com/?q=Kalurahan+Bausasran+Danurejan+Yogyakarta',
 'Minggu Senam Bahagia & Pencegahan Osteoporosis', 'Akan Datang', 1),

(3, 'Posyandu Lansia RW 08 & Konseling Gizi', '2026-12-26', '08:00:00', '11:00:00', 'RW 08',
 'Balai RW 08 Bausasran',
 'Jl. Bausasran Wetan, Danurejan, Kota Yogyakarta (50m barat Masjid Al-Ikhlas)',
 'Cek tekanan darah, ukur IMT, skrining MNA/Barthel, konseling gigi tiruan & PMT.',
 'Lantai dasar rata, parkir luas, ventilasi terang dan sejuk.',
 'https://maps.google.com/?q=Balai+RW+08+Bausasran+Danurejan+Yogyakarta',
 'Lansia Mandiri & Sehat (CERDIK)', 'Akan Datang', 1),

(4, 'Posyandu Lansia RW 01', '2026-12-07', '08:00:00', '11:00:00', 'RW 01',
 'Balai RW 01 Bausasran',
 'Jl. Suryatmajan Selatan, Bausasran, Danurejan, Kota Yogyakarta',
 '48 warga lansia tercatat hadir dan hasil KMS sudah diperbarui kader.',
 'Lantai dasar ramah lansia.',
 'https://maps.google.com/?q=Bausasran+Danurejan+Yogyakarta',
 'Skrining PTM & Evaluasi KMS Akhir Tahun', 'Selesai', 1);

-- 5. Pengumuman Resmi Posyandu
INSERT INTO `announcements`
(`title`, `content`, `category_badge`, `is_pinned`, `is_active`, `published_at`, `created_by`)
VALUES
('Persiapan Cek Gula Darah Puasa Desember',
 'Bagi peserta cek gula darah puasa di RW 03, mohon berpuasa 8–10 jam sebelum hadir pukul 08.00 WIB. Minum air putih tetap diperbolehkan.',
 'Penting', 1, 1, '2026-12-12', 1),
('Layanan Kunjungan Rumah (Home Care) Lansia Tirah Baring',
 'Warga atau wali yang memiliki anggota keluarga lansia tirah baring dan belum bisa hadir ke Balai RW dapat menghubungi kader via WhatsApp untuk penjadwalan kunjungan rumah bersama Nakes Pustu.',
 'Info Layanan', 0, 1, '2026-12-10', 1);

-- 6. Knowledge Base Resmi Posyandu Lansia Bausasran (KM-01 s/d KM-10)
INSERT INTO `posyandu_knowledge`
(`km_code`, `title`, `category`, `subcategory`, `keywords`, `content`, `extra_note`, `knowledge_type`, `owner_source`, `target_audience`, `validation_status`, `is_quick_prompt`, `quick_prompt_label`, `quick_prompt_icon`, `updated_by`, `updated_at`)
VALUES
('KM-01', 'Jadwal & Lokasi Hari Buka Posyandu Lansia Bausasran', 'Jadwal & Waktu Layanan', 'Hari Buka Bulanan',
 'jadwal,kapan,tanggal,lokasi,dimana,tempat,balai rw,hari buka,posyandu bulan ini,sabtu,jam buka',
 'Kegiatan Posyandu Lansia Kalurahan Bausasran dilaksanakan rutin setiap bulan secara bergilir di Balai RW 01 s/d RW 12 mulai pukul 08.00 WIB (atau 07.30 WIB saat agenda senam bersama).\nJadwal terdekat yang aktif dapat dilihat langsung di menu Jadwal & Kegiatan.',
 'Mohon hadir 15 menit lebih awal agar pendaftaran di Meja 1 berjalan nyaman dan tidak berdesakan.',
 'Explicit', 'Kader Posyandu Lansia Bausasran (Ibu Hartini)', 'Lansia,Wali', 'Disetujui', 1, 'Kapan jadwal posyandu bulan ini?', 'calendar_month', 1, '2026-12-10'),

('KM-02', 'Alur & Syarat Pemeriksaan Posyandu (Yang Perlu Dibawa)', 'Syarat & Pendaftaran', 'Kelengkapan Peserta',
 'syarat,bawa,dibawa,perlengkapan,berkas,dokumen,kms,ktp,kk,puasa,gula darah,botol minum,obat',
 'Persiapan dan syarat yang perlu dibawa saat hadir ke Posyandu Lansia:\n1. KTP atau fotokopi KK Kalurahan Bausasran (terutama untuk warga baru).\n2. Buku KMS fisik (jika masih menyimpan) atau catatan/bungkus obat rutin yang sedang diminum.\n3. Puasa 8–10 jam khusus jika mengikuti jadwal cek gula darah puasa (tetap boleh minum air putih).\n4. Botol air minum pribadi untuk menjaga hidrasi.',
 'Bagi warga yang baru pertama kali hadir, kader di Meja 1 akan membantu membuatkan catatan KMS Digital dan buku KMS baru secara gratis.',
 'Explicit', 'Panduan Operasional Posyandu & Kader Bausasran', 'Lansia,Wali', 'Disetujui', 1, 'Apa syarat yang harus dibawa?', 'checklist', 1, '2026-12-10'),

('KM-03', 'Cakupan Layanan Pemeriksaan Gratis & Pemberian PMT', 'Layanan Pemeriksaan', 'Gratis & Skrining PTM',
 'gratis,biaya,bayar,tensi,tekanan darah,gula darah,asam urat,kolesterol,hb,pmt,makanan tambahan,cek kesehatan',
 'Seluruh pelayanan di hari buka Posyandu Lansia Bausasran 100% GRATIS tanpa dipungut biaya, meliputi:\n1. Pengukuran tekanan darah (tensimeter digital terkalibrasi).\n2. Penimbangan berat badan, tinggi badan, lingkar pinggang, serta perhitungan Indeks Massa Tubuh (IMT).\n3. Cek gula darah kapiler, hemoglobin (Hb), serta skrining PTM, status gizi MNA, dan tingkat kemandirian (Barthel Kategori A/B).\n4. Konseling kesehatan, edukasi gizi, dan pembagian Makanan Tambahan (PMT) pangan lokal.',
 'Kader tidak meresepkan obat keras; jika ditemukan tensi >=160/100 mmHg atau gejala perlu tindak lanjut, akan diberikan surat rujukan resmi ke Pustu/Puskesmas Danurejan I.',
 'Explicit', 'Permenkes 67/2015 & Kader Bausasran', 'Lansia,Wali', 'Disetujui', 1, 'Cek tensi & gula gratis?', 'monitor_heart', 1, '2026-12-10'),

('KM-04', 'Alur Pelayanan 5 Meja Posyandu Lansia Bausasran', 'Alur Pelayanan', 'Sistem 5 Langkah / 5 Meja',
 'alur,meja,langkah,urutan,pendaftaran,timbang,tensi,kms digital,konseling,pmt,antre',
 'Alur layanan Posyandu Lansia Bausasran terdiri dari 5 Meja berurutan:\n1. Meja 1 — Pendaftaran Warga: menyebutkan nama/RW atau menunjukkan KTP/KMS.\n2. Meja 2 — Timbang & Ukur Fisik: ukur berat badan, tinggi badan, dan lingkar pinggang.\n3. Meja 3 — Cek Tensi & Gula Darah: cek tekanan darah dan lab kapiler sesuai jadwal.\n4. Meja 4 — Pencatatan KMS Digital: hasil pemeriksaan dicatat ke KMS Digital agar bisa dipantau wali di menu Catatan Sehatku.\n5. Meja 5 — Konseling & PMT: penyuluhan personal, pemberian PMT sehat, serta surat rujukan Puskesmas bila diperlukan.',
 'Tersedia kursi tunggu dan ruangan di lantai dasar yang ramah kursi roda serta berpegangan dinding.',
 'Explicit', 'Panduan Operasional Posyandu (Permenkes 67/2015)', 'Lansia,Wali', 'Disetujui', 1, 'Bagaimana alur 5 meja posyandu?', 'info', 1, '2026-12-10'),

('KM-05', 'Cara Melihat Catatan Sehatku (KMS Digital) & Buku KMS Hilang', 'Layanan Digital & KMS', 'KMS Digital',
 'kms,catatan sehatku,login,masuk akun,buku hilang,rusak,baru,riwayat tensi,wali',
 'Lansia atau wali keluarga dapat memantau riwayat tekanan darah, berat badan, IMT, gula darah, dan saran kader secara langsung melalui menu Masuk Akun -> pilih peran Lansia / Wali.\nJika buku KMS cetak hilang, rusak, atau baru pertama kali hadir, cukup bawa fotokopi KTP/KK ke Meja 1 untuk dibuatkan akun & catatan KMS baru gratis.',
 'Hubungi kader melalui WhatsApp jika lupa ID warga atau belum memiliki akses akun Catatan Sehatku.',
 'Tacit', 'Kader Posyandu Bausasran (Ibu Hartini)', 'Lansia,Wali', 'Disetujui', 0, NULL, 'menu_book', 1, '2026-12-10'),

('KM-06', 'Panduan Gizi Seimbang, Kalsium, & Minum Air Putih Lansia (CERDIK)', 'Edukasi Kesehatan', 'Gizi Lansia',
 'gizi,makan,makanan,kalori,minum,air putih,kalsium,protein,tulang,susu,teri,telur,cerdik',
 'Acuan gizi seimbang harian lansia sesuai standar Kemenkes (Permenkes 67/2015):\n1. Kebutuhan energi harian: sekitar 2050 Kalori untuk laki-laki dan 1600 Kalori untuk perempuan.\n2. Minum air putih minimal 1,8 liter per hari.\n3. Konsumsi pangan lokal kaya kalsium dan protein hewani seperti ikan teri, susu, ikan laut, dan telur untuk menjaga kekuatan tulang.\n4. Terapkan perilaku CERDIK: Cek kesehatan berkala, Enyahkan asap rokok, Rajin olahraga, Diet seimbang, Istirahat cukup, Kelola stres.',
 'Informasi ini bersifat edukasi umum Posyandu; pola makan khusus penyakit tertentu dikonsultasikan dengan petugas gizi Puskesmas.',
 'Explicit', 'Panduan Operasional Posyandu (WNPG / Permenkes 67/2015)', 'Lansia,Wali', 'Disetujui', 0, NULL, 'volunteer_activism', 1, '2026-12-10'),

('KM-07', 'Panduan Senam & Latihan Fisik Aman Lansia (Prinsip BBTT)', 'Edukasi Kesehatan', 'Aktivitas Fisik BBTT',
 'senam,olahraga,latihan,fisik,bbtt,jalan sehat,gerak,dilarang,aman,keseimbangan,dnm',
 'Latihan fisik lansia wajib menerapkan prinsip BBTT (Baik, Benar, Terukur, Teratur) bagi lansia sehat atau ketergantungan ringan:\n1. Frekuensi 3–5 kali seminggu dengan selang 1 hari istirahat.\n2. Pemanasan 10–15 menit, latihan inti maksimal 30 menit, pendinginan 10 menit (target 60–70% DNM = 220 - Umur).\n3. Gunakan Talk Test: jika bicara mulai terengah-engah, segera turunkan intensitas.\n4. Gerakan DILARANG: melompat/memantul, angkat beban berat, berdiri 1 kaki tanpa pegangan, memutar leher 360 derajat, atau membungkuk ekstrem.',
 'Ikuti sesi senam lansia ringan bersama kader di halaman Balai RW sesuai jadwal kegiatan.',
 'Explicit', 'Panduan Operasional Posyandu (Subbagian BBTT)', 'Lansia,Wali', 'Disetujui', 0, NULL, 'directions_walk', 1, '2026-12-10'),

('KM-08', 'Layanan Kunjungan Rumah (Home Care) & Kriteria Rujukan Puskesmas', 'Layanan Khusus', 'Home Care & Rujukan',
 'kunjungan rumah,home care,tirah baring,tidak bisa jalan,datang ke rumah,rujukan,puskesmas,tbc,batuk',
 'Kader Posyandu Bausasran melayani Kunjungan Rumah (08.00 – 16.00 WIB) meliputi Kunjungan Rutin bulanan, Kunjungan Khusus (absen Posyandu, PTM tak terkontrol, atau putus obat 24 jam), serta Kunjungan Bersama Nakes Pustu untuk kondisi berisiko.\nRujukan ke Puskesmas Danurejan I segera diberikan bila ditemukan >=2 gejala TBC (batuk terus-menerus, demam >=2 minggu, BB turun, kontak erat TBC), tensi >160/100 mmHg, atau gangguan cemas/depresi >3 bulan.',
 'Silakan gunakan tombol Hubungi Kader via WhatsApp untuk mengajukan jadwal kunjungan rumah.',
 'Campuran', 'SOP Kunjungan Rumah & Kader Bausasran', 'Lansia,Wali,Pengurus', 'Disetujui', 0, NULL, 'support_agent', 1, '2026-12-10'),

('KM-09', 'Perawatan Kesehatan Gigi & Gigi Tiruan Lansia', 'Edukasi Kesehatan', 'Kesehatan Gigi & Mulut',
 'gigi,mulut,gigi palsu,gigi tiruan,sikat gigi,tidur,ompong',
 'Cara menjaga kesehatan gigi dan gigi tiruan lansia:\n1. Sikat gigi 2 kali sehari memakai pasta gigi berfluorida (pagi sesudah makan dan malam sebelum tidur).\n2. Periksa berkala ke fasilitas kesehatan gigi minimal setiap 6 bulan sekali.\n3. Untuk pemakai gigi tiruan: bersihkan di luar mulut, dan WAJIB dilepas saat tidur malam lalu direndam dalam gelas berisi air bersih tertutup.',
 'Kurangi makanan manis dan lengket agar terhindar dari sariawan serta gangguan pengunyahan.',
 'Explicit', 'Panduan Operasional Posyandu (Gigi & Mulut)', 'Lansia', 'Disetujui', 0, NULL, 'info', 1, '2026-12-10'),

('KM-10', 'Draf Agenda Lomba Geguritan & Pasar UMKM Lansia', 'Kegiatan Komunitas', 'Acara Rekreatif',
 'lomba,geguritan,umkm,acara,rekreatif,seni',
 'Draf agenda kegiatan rekreatif meliputi lomba pembacaan puisi Jawa (Geguritan) dan bazar UMKM produk olahan sehat lansia Bausasran. Tanggal pelaksanaan masih menunggu rapat koordinasi RW.',
 'Entri ini masih berstatus Cek ulang (Draft) sehingga belum ditampilkan oleh Asisten AI publik.',
 'Tacit', 'Draf Rencana Kader Bausasran', 'Pengurus', 'Cek ulang', 0, NULL, 'campaign', 1, '2026-12-10');

-- 7. Alur 5 Meja Posyandu Lansia (Info & Alur Layanan — SC-03)
INSERT INTO `layanan_meja` (`nomor_meja`, `label_meja`, `judul_meja`, `deskripsi`, `catatan_ramah_lansia`, `ikon_material`) VALUES
(1, 'Meja 1', 'Meja 1 — Pendaftaran Warga',
 'Lansia atau wali menyebutkan nama/RW kepada kader untuk pencatatan kehadiran ke Register Posyandu.',
 'Bagi warga baru dibuatkan catatan KMS Digital & buku KMS gratis.', 'person'),

(2, 'Meja 2', 'Meja 2 — Timbang & Ukur Fisik',
 'Pengukuran berat badan dengan timbangan digital anti-selip, tinggi badan dengan stadiometer, serta lingkar pinggang oleh kader bertugas.',
 'Tersedia pegangan pengaman di samping timbangan.', 'monitor_heart'),

(3, 'Meja 3', 'Meja 3 — Cek Tensi & Gula Darah',
 'Pemeriksaan tekanan darah rutin (tensimeter digital terkalibrasi) serta cek gula darah kapiler/Hb sesuai jadwal bulan berjalan.',
 'Menggunakan jarum steril sekali pakai.', 'medical_services'),

(4, 'Meja 4', 'Meja 4 — Pencatatan KMS Digital',
 'Hasil pemeriksaan dan hitungan IMT dimasukkan ke KMS Digital sehingga dapat langsung dipantau wali di menu Catatan Sehatku (Masuk Akun).',
 'Riwayat tensi, berat badan, dan saran kader tersimpan rapi.', 'menu_book'),

(5, 'Meja 5', 'Meja 5 — Konseling & PMT',
 'Penyuluhan pola makan gizi seimbang (CERDIK), aktivitas fisik aman BBTT, pemberian Makanan Tambahan (PMT) sehat, dan surat rujukan Puskesmas bila perlu.',
 'Menu PMT rendah gula dan rendah garam dari pangan lokal.', 'volunteer_activism');

-- 8. Kontak Kader Posyandu, Faskes & Darurat
INSERT INTO `kontak_layanan`
(`kategori`, `nama_kontak`, `peran_atau_subjudul`, `wilayah_rw`, `telepon`, `whatsapp`, `pesan_wa_default`, `alamat`, `jam_layanan`, `maps_url`, `is_active`, `urutan`)
VALUES
('kader', 'Ibu Hartini', 'Koordinator Kader Posyandu Lansia', 'Wilayah RW 01 s/d RW 04', '081234567890', '6281234567890',
 'Halo Bu Hartini, saya warga/wali lansia Bausasran ingin bertanya mengenai layanan Posyandu Lansia.',
 'Posyandu Lansia Bausasran Barat', '08.00 – 16.00 WIB', NULL, 1, 1),

('kader', 'Ibu Sri Wahyuni', 'Kader Wilayah Tengah & Pendamping Gizi', 'Wilayah RW 05 s/d RW 08', '081398765432', '6281398765432',
 'Halo Bu Sri, saya warga Bausasran ingin menanyakan jadwal Posyandu Lansia.',
 'Posyandu Lansia Bausasran Tengah', '08.00 – 16.00 WIB', NULL, 1, 2),

('kader', 'Ibu Endang', 'Kader Kunjungan Rumah (Home Care)', 'Wilayah RW 09 s/d RW 12', '085712345678', '6285712345678',
 'Halo Bu Endang, saya ingin mengajukan jadwal kunjungan rumah (Home Care) untuk lansia.',
 'Posyandu Lansia Bausasran Timur', '08.00 – 16.00 WIB', NULL, 1, 3),

('faskes', 'Puskesmas Danurejan I', 'Fasilitas Kesehatan Tingkat Pertama (FKTP)', 'Seluruh Bausasran', '0274512345', NULL, NULL,
 'Jl. Danurejan, Bausasran, Yogyakarta', 'Senin – Sabtu (07.30 – 14.00 WIB)', 'https://maps.google.com/?q=Puskesmas+Danurejan+I+Yogyakarta', 1, 4),

('darurat', 'Ambulans PSC 119 Yogyakarta', 'Bebas Pulsa 24 Jam — Gawat Darurat Lansia', 'Kota Yogyakarta', '119', NULL, NULL,
 'Layanan Tanggap Darurat Medis Kota Yogyakarta', '24 Jam Setiap Hari', NULL, 1, 5),

('kelurahan', 'Kantor Kalurahan Bausasran', 'Pamong & Layanan Masyarakat Kalurahan', 'RW 01 – RW 12', '0274587210', NULL, NULL,
 'Jl. Bausasran No. 34, Danurejan, Yogyakarta', 'Senin – Jumat (08.00 – 15.00 WIB)', 'https://maps.google.com/?q=Kelurahan+Bausasran+Yogyakarta', 1, 6);

-- 9. Log Pertanyaan Warga Awal (Anonim UU PDP)
INSERT INTO `question_logs`
(`question_text`, `input_mode`, `matched_km_code`, `matched_category`, `bot_response`, `is_answered`, `is_medical_guardrail`, `escalated_to_wa`, `follow_up_status`, `created_at`)
VALUES
('Apa saja syarat yang harus dibawa ke posyandu besok?', 'text', 'KM-02', 'Syarat & Pendaftaran',
 'Persiapan dan syarat: KTP/fotokopi KK Bausasran, buku KMS fisik (jika ada), catatan obat rutin, serta puasa 8–10 jam jika cek gula darah puasa.',
 1, 0, 0, 'Terjawab', '2026-12-10 08:15:00'),

('Ibu saya pusing dan dada terasa nyeri hebat, obatnya apa ya?', 'voice', NULL, 'Guardrail Medis',
 'Asisten Posyandu & Kader tidak memiliki wewenang memberikan diagnosis penyakit atau resep obat. Bila mengalami nyeri dada hebat, sesak, atau pingsan, segera hubungi PSC 119 atau IGD/Puskesmas terdekat.',
 1, 1, 1, 'Terjawab', '2026-12-10 09:20:00'),

('Apakah cek tensi dan gula darah di posyandu bayar?', 'text', 'KM-03', 'Layanan Pemeriksaan',
 'Seluruh pelayanan di hari buka Posyandu Lansia Bausasran 100% GRATIS tanpa dipungut biaya.',
 1, 0, 0, 'Terjawab', '2026-12-11 10:05:00'),

('Apakah ada pembagian kacamata baca gratis bulan ini?', 'text', NULL, NULL,
 'Mohon maaf Bapak/Ibu, informasi tersebut belum tersedia dalam basis pengetahuan resmi Posyandu Bausasran. Silakan hubungi kader melalui tombol WhatsApp.',
 0, 0, 1, 'Perlu Tindak Lanjut', '2026-12-11 14:30:00');

-- 10. Contoh Konfirmasi Kehadiran Posyandu
INSERT INTO `konfirmasi_kehadiran` (`jadwal_id`, `user_id`, `nama_panggilan`, `wilayah_rw`, `catatan_non_medis`, `status_hadir`) VALUES
(1, 2, 'Ibu Wagiyem', 'RW 03', 'Didampingi Bu Ratna, mohon kursi dekat meja pendaftaran', 'Terdaftar'),
(1, 3, 'Bapak Karto Sudarmo', 'RW 08', 'Ikut cek gula darah puasa', 'Terdaftar');
