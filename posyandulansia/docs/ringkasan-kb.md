# Ringkasan Knowledge Base & Aturan Bisnis — Lansia Care

Dokumen ini merangkum seluruh aturan bisnis, entitas data, alur proses, istilah, validasi, dan hak akses dari:
1. [PANDUAN OPERASIONAL TRANSFORMASI DAN PENGELOLAAN PELAYANAN KESEHATAN LANSIA DI TINGKAT PUSKESMAS DAN POSYANDU.md](file:///d:/COLLEGE/xampp/htdocs/posyandulansia/KB/PANDUAN%20OPERASIONAL%20TRANSFORMASI%20DAN%20PENGELOLAAN%20PELAYANAN%20KESEHATAN%20LANSIA%20DI%20TINGKAT%20PUSKESMAS%20DAN%20POSYANDU.md)
2. [prd_asisten_ai_dashboard_posyandu_lansia_bausasran.md](file:///d:/COLLEGE/xampp/htdocs/posyandulansia/prd_asisten_ai_dashboard_posyandu_lansia_bausasran.md)

---

## 1. Tujuan & Landasan Regulasi
- **Nama Sistem:** Lansia Care — Posyandu Lansia Kalurahan Bausasran.
- **Tujuan:** Mempermudah lansia dan wali memperoleh informasi Posyandu (jadwal, alur pemeriksaan, edukasi, catatan KMS Digital, asisten tanya-jawab tervalidasi) dan meringankan beban administratif kader pengelola dalam satu pintu layanan digital (*E-Service*).
- **Landasan Hukum:** **Permenkes RI No. 67 Tahun 2015** tentang Penyelenggaraan Pelayanan Kesehatan Lanjut Usia di Puskesmas, dengan paradigma **Integrasi Pelayanan Primer (ILP)** dan pendekatan **Siklus Hidup (*Life-Cycle Approach*)**.
- **8 Prinsip Pemberdayaan Masyarakat:** Partisipatif, Egaliter, Demokrasi, Keterbukaan, Kebersamaan, Akuntabilitas, Desentralisasi, dan Kesatuan Unit Sosial Keluarga.

---

## 2. Istilah & Konsep Kunci
- **Posyandu Lansia Integratif (ILP):** Layanan kesehatan terpadu bagi sasaran lansia ($\ge 60$ tahun) dan lintas siklus hidup di tingkat kalurahan/RW bersama Pustu/Puskesmas.
- **Sistem 5 Langkah / Alur 5 Meja:** Alur berurutan saat hari buka Posyandu:
  1. **Langkah/Meja 1 — Pendaftaran:** Pencatatan identitas sasaran (Nama, RW, verifikasi KMS/KTP) ke Register Posyandu.
  2. **Langkah/Meja 2 — Penimbangan & Pengukuran Fisik:** Berat Badan (timbangan digital), Tinggi Badan (stadiometer), Lingkar Pinggang (pita ukur non-elastis).
  3. **Langkah/Meja 3 — Pencatatan (Plot KMS & IMT) / Cek Tensi & Lab Sederhana:** Plot grafik KMS Lansia, hitung Indeks Massa Tubuh ($\text{IMT} = \text{BB (kg)} / \text{TB (m)}^2$), pemeriksaan tekanan darah, gula darah kapiler, hemoglobin (Hb), kolesterol/asam urat.
  4. **Langkah/Meja 4 — Pelayanan & Skrining Kesehatan Terpadu / Pencatatan KMS Digital:** Skrining PTM (Hipertensi, DM, Anemia), PPOK (kuesioner PUMA $\ge 40$ tahun perokok/terpapar polusi), gejala TBC, indera (penglihatan & pendengaran), status gizi (MNA 6 komponen), status fungsional (Indeks Barthel / ADL 10 fungsi: **Kategori A Mandiri** atau **Kategori B Ketergantungan Ringan**), serta kesehatan jiwa/kognitif.
  5. **Langkah/Meja 5 — Penyuluhan, Konseling, PMT & Rujukan:** Edukasi gizi seimbang, aktivitas fisik BBTT, konseling psikologis, pemberian Makanan Tambahan (PMT) pangan lokal, dan penerbitan surat rujukan ke Pustu/Puskesmas bila ada tanda bahaya.
- **Standar Gizi Lansia (WNPG 2004 / Permenkes 67/2015):** Penurunan kebutuhan energi 3% per dekade; patokan energi harian **2050 Kalori (laki-laki)** dan **1600 Kalori (perempuan)**; asupan air putih minimal **1,8 liter/hari**; sumber kalsium & protein hewani lokal (**ikan teri, susu, ikan laut, telur**).
- **Gaya Hidup CERDIK:** **C**ek kesehatan berkala, **E**nyahkan asap rokok, **R**ajin olahraga, **D**iet seimbang, **I**stirahat cukup, **K**elola stres.
- **Latihan Fisik BBTT:** Prinsip **Baik, Benar, Terukur, Teratur** untuk lansia sehat atau ketergantungan ringan (Barthel). Frekuensi 3–5 kali/minggu selang 1 hari istirahat; pemanasan 10–15 menit, latihan inti maks **30 menit**, pendinginan 10 menit; intensitas 60%–70% dari Denyut Nadi Maksimal ($\text{DNM} = 220 - \text{Umur}$), dipantau dengan **Talk Test**.
- **Kontraindikasi Mutlak Latihan Fisik:** Latihan inti $>30$ menit, gerakan memantul/melompat/hentakan, beban berat, berdiri 1 kaki tanpa pegangan/medan licin, hiperekstensi/rotasi leher 360°, fleksi lumbal ekstrem.
- **Kesehatan Gigi & Mulut:** Sikat gigi 2x sehari dengan pasta berfluorida, kontrol 6 bulan sekali; **gigi tiruan wajib dilepas saat tidur malam** dan direndam di gelas air bersih tertutup.
- **Aksesibilitas Fisik Ruangan Posyandu:** Lantai dasar (lantai 1), pencahayaan & ventilasi optimal, pintu lebar untuk kursi roda, lantai rata anti-selip (kontras warna di undakan), *ramp* dengan *handrail* di selasar.
- **Kunjungan Rumah (*Outreach*):** Dibagi menjadi **Kunjungan Rutin** (min 1x/bulan), **Kunjungan Khusus** (absen Posyandu, PTM tak terkontrol, putus obat 24 jam terakhir, terduga TBC), dan **Kunjungan Bersama Nakes Pustu** (kasus klinis kompleks/tanda bahaya). Kader melapor ke Nakes Pustu min 1x/minggu untuk dibahas di **Mini Lokakarya Bulanan Puskesmas**.

---

## 3. Entitas Data Utama
1. **`users` (`UserAccount`):** Akun autentikasi multi-role (`user` = Lansia/Wali, `pengelola` = Kader Posyandu). Memuat `username`, `phone`, `nama_lengkap`, `email`, `password_hash`, `role`, `wilayah_rw`, `linked_lansia_id`, `is_active`.
2. **`lansia_profiles` (`LansiaProfile`):** Profil warga lansia penerima layanan (`kode_warga`, `nama_lengkap`, `tahun_lahir`, `jenis_kelamin`, `wilayah_rw`, `alamat_ringkas`, `kontak_darurat`, `kategori_kemandirian` Kategori A/B, `catatan_kondisi`).
3. **`health_records` (`HealthRecord` / KMS Digital):** Riwayat pemeriksaan per kunjungan (`lansia_id`, `recorded_by`, `tanggal_periksa`, `berat_badan_kg`, `tinggi_badan_cm`, `lingkar_pinggang_cm`, `imt`, `tekanan_sistolik`, `tekanan_diastolik`, `gula_darah_mgdl`, `kolesterol_mgdl`, `asam_urat_mgdl`, `skor_mna`, `kategori_barthel`, `gejala_tbc_count`, `status_rujukan`, `catatan_kader`).
4. **`jadwal_posyandu` (`ScheduleEvent`):** Jadwal kegiatan Posyandu (`judul_kegiatan`, `tanggal_kegiatan`, `jam_mulai`, `jam_selesai`, `wilayah_rw`, `nama_lokasi`, `alamat_detail`, `fasilitas_akses`, `maps_url`, `tema_kegiatan`, `status`: `Akan Datang` | `Selesai` | `Dibatalkan`).
5. **`announcements` (`Announcement`):** Pengumuman resmi kader yang tampil di Beranda dan Jadwal (`title`, `content`, `category_badge`, `is_pinned`, `is_active`, `published_at`).
6. **`posyandu_knowledge` (`KnowledgeDocument`):** Basis pengetahuan resmi (`km_code` seperti `KM-01` s.d. `KM-10`, `title`, `category`, `subcategory`, `keywords`, `content`, `extra_note`, `knowledge_type`, `owner_source`, `target_audience`, `validation_status`: `Disetujui` | `Cek ulang`, `is_quick_prompt`, `quick_prompt_label`, `updated_at`).
7. **`question_logs` (`AIChatLog`):** Riwayat tanya-jawab anonim (`question_text` disensor jika mengandung angka sensitif NIK/HP, `input_mode`: `text` | `voice`, `matched_km_code`, `bot_response`, `is_answered`, `is_medical_guardrail`, `escalated_to_wa`, `follow_up_status`).
8. **`layanan_meja`:** Data 5 Meja alur layanan Posyandu untuk halaman Info & Alur Layanan.
9. **`kontak_layanan`:** Daftar kontak kader per RW (beserta nomor WhatsApp eskalasi), Puskesmas, PSC 119, dan Kalurahan.
10. **`konfirmasi_kehadiran`:** Pencatatan minat/kehadiran warga pada jadwal tertentu (tanpa data medis sensitif).

---

## 4. Aturan Bisnis, Validasi, & Guardrails
1. **Validasi Knowledge Base (Grounding):** Asisten AI **hanya** boleh menggunakan entri `posyandu_knowledge` yang berstatus `Disetujui` (*Published*). Entri berstatus `Cek ulang` (*Draft*) tidak boleh muncul ke publik.
2. **Guardrail Non-Medis & Darurat (PRD Non-Goals & FR-05):**
   - Asisten AI dilarang memberikan diagnosis penyakit, resep obat, atau menggantikan dokter.
   - Setiap jawaban terkait kesehatan wajib memuat catatan bahwa informasi bersifat edukasi layanan Posyandu.
   - Jika pertanyaan menyebut gejala darurat/akut (nyeri dada hebat, pingsan, sesak berat) atau meminta resep obat/diagnosis, tampilkan peringatan keselamatan, anjurkan ke Puskesmas/IGD/PSC 119, dan tonjolkan tombol **Eskalasi ke WhatsApp Kader**.
3. **Guardrail Anti-Halusinasi:** Jika tidak ada dokumen `Disetujui` yang cocok di atas ambang skor, AI tidak mengarang jawaban; tampilkan pesan batas cakupan, log ke `question_logs` sebagai `Perlu Tindak Lanjut`, dan tampilkan tombol **Eskalasi ke WhatsApp Kader**.
4. **Guardrail Privasi (UU PDP):** Pada input chat publik, sistem mendeteksi dan menyensor deretan angka 11–16 digit (potensi NIK/KK) dan nomor HP sebelum menyimpan ke `question_logs`.
5. **Aturan Klinis Posyandu (KB):**
   - **IMT:** $\text{BB (kg)} / (\text{TB (m)})^2$. Skor MNA komponen IMT: $<19$ (0), $19\text{–}<21$ (1), $21\text{–}23$ (2), $>23$ (3).
   - **Tensi Darah:** Sistolik $\ge 140$ atau Diastolik $\ge 90$ mmHg ditandai waspada/tinggi; $>160/100$ mmHg direkomendasikan rujukan ke Puskesmas.
   - **Gejala TBC:** Lansia dengan $\ge 2$ gejala (batuk terus-menerus, demam $\ge 2$ minggu, BB turun/tidak naik 2 bulan, kontak erat) **wajib dirujuk** ke Pustu/Puskesmas.
   - **Kesehatan Mental:** Gangguan cemas/depresi $>3$ bulan atau agitasi tidak terkendali **wajib dirujuk** ke fasilitas kesehatan rujukan.
6. **Validasi Input Server-Side:** Seluruh form wajib divalidasi di sisi server dengan pesan error Bahasa Indonesia yang jelas (rentang wajar BB 20–200 kg, TB 100–220 cm, Sistolik 60–260 mmHg, Diastolik 40–160 mmHg, Gula darah 30–700 mg/dL, kode `KM-XX` unik, jam selesai > jam mulai).

---

## 5. Matriks Hak Akses per Role
| Fitur / Modul | Publik (Tanpa Login) | `user` (Lansia / Wali) | `pengelola` (Kader) |
| :--- | :---: | :---: | :---: |
| Beranda, Jadwal & Kegiatan, Info & Alur Layanan | Ya | Ya | Ya |
| Tanya Kader / Chatbot AI + Eskalasi WA | Ya | Ya | Ya |
| Widget Aksesibilitas (A+, Kontras Tinggi, Suara) | Ya | Ya | Ya |
| Catatan Sehatku / KMS Digital (profil lansia terkait) | Tidak (redirect login) | Ya (milik sendiri) | Ya (pratinjau) |
| Konfirmasi Kehadiran Posyandu | Ya | Ya | Ya |
| Dashboard Admin Kader (KPI & Ringkasan) | Tidak (403/redirect) | Ditolak (403) | Ya (Penuh) |
| CRUD Pemeriksaan KMS & Profil Lansia | Tidak | Ditolak (403) | Ya (Penuh) |
| CRUD Jadwal & Pengumuman Resmi | Tidak | Ditolak (403) | Ya (Penuh) |
| CRUD Basis Pengetahuan (`KM-01` s.d. `KM-XX`) | Tidak | Ditolak (403) | Ya (Penuh) |
| Manajemen Log Pertanyaan & Kontak Kader/Faskes | Tidak | Ditolak (403) | Ya (Penuh) |
