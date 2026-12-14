# Inventaris Halaman & Layar Desain Stitch

Sumber desain: [stitch_lansia_care_bausasran](file:///d:/COLLEGE/xampp/htdocs/posyandulansia/stitch%20lansia%20care%20bausasran/stitch_lansia_care_bausasran)  
Sumber pelengkap alur & fitur: [prd_asisten_ai_dashboard_posyandu_lansia_bausasran.md](file:///d:/COLLEGE/xampp/htdocs/posyandulansia/prd_asisten_ai_dashboard_posyandu_lansia_bausasran.md)

---

## 1. Struktur Layout & Komponen Global (Shared Shell)
Berdasarkan seluruh layar desain Stitch (`sc_01`, `sc_02`, `sc_03`, `sc_05`):
1. **Top Header (`sticky top-0 z-20`, latar `#FCFBF8`, border bawah `#DDD6C9`):**
   - **Kiri (Brand):** Ikon kotak membulat `#4B6B5A` (`volunteer_activism`), judul `Lansia Care`, subjudul `Posyandu Bausasran`.
   - **Tengah (Navigasi Utama Desktop, `hidden md:flex`, min-height `48px`):**
     1. `Beranda` (`index.php`)
     2. `Jadwal & Kegiatan` (`jadwal.php`)
     3. `Info & Alur Layanan` (`info-layanan.php`)
     4. `Chatbot` (`chatbot.php`)
   - **Kanan:** Tombol sekunder `#E4ECE7` (`Masuk Akun` + ikon `person`, atau saat login: pintasan `Catatan Sehatku` / `Dashboard Kader` + tombol `Keluar`).
2. **Mobile Bottom Navigation Bar (`md:hidden fixed bottom-0`, `grid-cols-4`, min-height `56px` per tab):**
   - Tab 1: `Beranda` (`home`)
   - Tab 2: `Jadwal` (`calendar_month`)
   - Tab 3: `Alur` (`info`)
   - Tab 4: `Chatbot` (`support_agent`)
3. **Floating Accessibility Widget (`fixed`, pojok kanan agak bawah):**
   - Tombol pemicu pil gelap `#1E262B` (`accessibility_new` + `Aksesibilitas`, `min-h-[48px]`).
   - Panel mengambang (`w-[260px]`, `#FCFBF8`, border `#4E5A62`):
     - `Perbesar Tulisan (A+)` dengan badge skala (`100%` → `120%` → `140%`), tersimpan di `localStorage`.
     - `Kontras Tinggi` (`aria-pressed`), mengaktifkan mode gelap kontras tinggi (`#0F1417` / `#182024` / `#FFFFFF` / aksen `#FFE066`), tersimpan di `localStorage`.
     - `Bacakan Halaman` (`speechSynthesis` bahasa `id-ID` untuk membacakan `#main-content` dengan toggle `Hentikan Suara`).
     - Live region `aria-live="polite"` untuk umpan balik pembaca layar.

---

## 2. Daftar Layar pada Folder Desain Stitch

### 1. `sc_01_beranda_lansia_care` → `index.php`
- **File sumber:** [code.html](file:///d:/COLLEGE/xampp/htdocs/posyandulansia/stitch%20lansia%20care%20bausasran/stitch_lansia_care_bausasran/sc_01_beranda_lansia_care/code.html)
- **Fungsi:** Portal utama satu pintu Kalurahan Bausasran untuk salam pembuka, pintasan utama, ringkasan pengumuman resmi, jadwal terdekat, dan akses layanan lanjutan.
- **Hierarki & Komponen:**
  1. **Hero Editorial 2 Kolom (7:5 di Desktop, 1 Kolom di Mobile):**
     - Badge pil `Layanan Terpadu Kalurahan Bausasran`.
     - Display heading `Selamat Pagi/Siang/Sore, Ibu/Bapak.` + paragraf pengantar (`body-lg`).
     - 2 tombol CTA sejajar (`Tanya Kader AI` primary + `Lihat Jadwal` secondary).
     - Kartu ilustrasi Posyandu Bausasran (`assets/img/hero-lansia-posyandu.svg` sebagai aset lokal andal).
  2. **Pengumuman Resmi & Jadwal Terdekat (Grid 2 Kolom):**
     - Kiri: Kartu **Pengumuman Resmi** (`badge-warning` + tanggal, judul, isi pengumuman) dari tabel `announcements`.
     - Kanan: Kartu **Jadwal Terdekat** + tautan `Semua Jadwal`, `badge-success` (`Akan Datang`), judul kegiatan, waktu, lokasi & layanan dari tabel `jadwal_posyandu`.
  3. **Akses Layanan Lainnya (Grid 2 Kolom):**
     - Kartu interaktif `Catatan Sehatku (KMS Digital)` → mengarah ke KMS Digital / Login User.
     - Kartu interaktif `Info & Alur Layanan` → mengarah ke `info-layanan.php`.

### 2. `sc_02_jadwal_kegiatan` → `jadwal.php`
- **File sumber:** [code.html](file:///d:/COLLEGE/xampp/htdocs/posyandulansia/stitch%20lansia%20care%20bausasran/stitch_lansia_care_bausasran/sc_02_jadwal_kegiatan/code.html)
- **Fungsi:** Menampilkan seluruh jadwal kegiatan Posyandu Lansia Kalurahan Bausasran dengan filter status dan pencarian/filter RW.
- **Komponen & Data:**
  1. Header halaman + grup tombol filter pil (`Semua`, `Akan Datang`, `Selesai`, plus filter RW & pencarian).
  2. Grid 2 kolom kartu jadwal (`schedule-card`) dari tabel `jadwal_posyandu`: nama kegiatan, tanggal & jam (`tabular-nums`), badge status (`Akan Datang` hijau / `Selesai` netral / `Dibatalkan` merah), lokasi & rincian layanan, tombol unduh kalender `.ics`, tautan peta, serta daftar pengumuman resmi aktif.

### 3. `sc_03_info_alur_layanan` → `info-layanan.php`
- **File sumber:** [code.html](file:///d:/COLLEGE/xampp/htdocs/posyandulansia/stitch%20lansia%20care%20bausasran/stitch_lansia_care_bausasran/sc_03_info_alur_layanan/code.html)
- **Fungsi:** Panduan langkah layanan Posyandu Lansia (Meja 1–5), daftar persyaratan yang perlu dibawa, serta ringkasan panduan sehat lansia dari KB.
- **Komponen & Data:**
  1. Layout 2 kolom (`8:4` di desktop):
     - Kiri: 5 kartu langkah bernomor (`1` s.d. `5`) dari tabel `layanan_meja` (`Meja 1 — Pendaftaran Warga` s.d. `Meja 5 — Konseling & PMT`).
     - Kanan: Panel checklist `Yang Perlu Dibawa Saat Hadir` (`bg-secondary`, KTP/KK, Buku KMS/catatan obat rutin, puasa 8–10 jam bila cek gula darah puasa, botol air minum) dengan penyimpanan lokal + kartu batas wewenang medis.
  2. Seksi ringkasan edukasi operasional KB (latihan fisik BBTT & kontraindikasi, gizi seimbang 2050/1600 Kal & 1,8 L air, kesehatan gigi tiruan).

### 4. `sc_05_masuk_akun_multi_role` → `login.php`
- **File sumber:** [code.html](file:///d:/COLLEGE/xampp/htdocs/posyandulansia/stitch%20lansia%20care%20bausasran/stitch_lansia_care_bausasran/sc_05_masuk_akun_multi_role/code.html)
- **Fungsi:** Halaman autentikasi terpadu multi-role untuk **Lansia / Wali (`user`)** dan **Pengelola Kader (`pengelola`)**.
- **Komponen & Data:**
  1. Contextual Header (`Kembali ke Beranda` + label `Lansia Care • Kalurahan Bausasran`).
  2. Kartu form terpusat (`max-w-md`):
     - Tab pemilih peran (`role="tablist"`): `Lansia / Wali` vs `Pengelola Kader`.
     - Input identitas dinamis (`Nomor HP atau ID Warga` / `Username / ID Kader Posyandu`).
     - Input kata sandi / PIN dengan tombol lihat/sembunyikan (`visibility`).
     - Kotak umpan balik validasi/error (`role="alert"`), tombol submit kontekstual, dan kotak akun demo pengujian lokal.

---

## 3. Halaman Lanjutan dari PRD (Menggunakan Sistem Desain Stitch yang Sama)

### 5. Halaman Chatbot / Tanya Kader AI → `chatbot.php` (dan `bantuan.php` untuk Direktori Kontak Kader & Darurat)
- **Fungsi (PRD FR-05):** Asisten tanya-jawab berbasis teks & suara (*voice-to-text* + *text-to-speech*) yang merujuk **hanya** pada topik tervalidasi (`posyandu_knowledge` status `Disetujui`), menampilkan sitasi sumber `KM-XX`, guardrail medis & privasi UU PDP, serta tombol eskalasi ke **WhatsApp Kader**.
- **Komponen:** Pintasan pertanyaan cepat (*Quick Prompts*), stream percakapan, tombol dengarkan suara per jawaban, tombol mikrofon (*SpeechRecognition* `id-ID` dengan fallback aman), dan panel permanen **Hubungi Kader via WhatsApp** + tautan direktori darurat (`bantuan.php`).

### 6. Halaman Catatan Sehatku / KMS Digital → `modules/warga/index.php` (Role `user`)
- **Fungsi (PRD FR-07):** Portal personal lansia/wali untuk melihat profil lansia tertaut, kartu metrik pemeriksaan terakhir (Tekanan Darah, Berat Badan & IMT, Gula Darah, Tanggal Periksa), riwayat pemeriksaan historis beserta catatan kader, serta konfirmasi hadir Posyandu.

### 7. Dashboard Admin Kader → `modules/dashboard/index.php` + Modul CRUD Kader (Role `pengelola`)
- **Fungsi (PRD FR-08):**
  - `modules/dashboard/index.php`: Ringkasan KPI & pintasan operasional kader.
  - `modules/pemeriksaan/index.php`: Profil Lansia (`lansia_profiles`) + Input & Riwayat Pemeriksaan KMS (`health_records`).
  - `modules/jadwal/index.php`: CRUD Jadwal Posyandu + CRUD Pengumuman Resmi + Daftar Kehadiran Warga.
  - `modules/knowledge/index.php`: CRUD Basis Pengetahuan AI (`KM-01` s.d. `KM-XX`) dengan status `Disetujui` / `Cek ulang`.
  - `modules/log_pertanyaan/index.php`: Pemantauan log pertanyaan warga anonim & tindak lanjut.
  - `modules/kontak/index.php`: CRUD Kontak Kader (termasuk nomor WA eskalasi), Faskes & Darurat.
