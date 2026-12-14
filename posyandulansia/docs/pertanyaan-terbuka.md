# Pertanyaan Terbuka, Ketidaksesuaian, dan Asumsi

Dokumen ini mencatat ketidaksesuaian atau hal ambigu antara Knowledge Base ([KB](file:///d:/COLLEGE/xampp/htdocs/posyandulansia/KB/PANDUAN%20OPERASIONAL%20TRANSFORMASI%20DAN%20PENGELOLAAN%20PELAYANAN%20KESEHATAN%20LANSIA%20DI%20TINGKAT%20PUSKESMAS%20DAN%20POSYANDU.md)), PRD ([prd_asisten_ai...md](file:///d:/COLLEGE/xampp/htdocs/posyandulansia/prd_asisten_ai_dashboard_posyandu_lansia_bausasran.md)), Desain Stitch ([stitch_lansia_care_bausasran](file:///d:/COLLEGE/xampp/htdocs/posyandulansia/stitch%20lansia%20care%20bausasran/stitch_lansia_care_bausasran)), dan instruksi proyek, beserta keputusan asumsi rasionalnya.

---

## 1. Layar yang Belum Diekspor di Folder Stitch (`sc_04`, `sc_06`, `sc_07`)
- **Temuan:** Folder `stitch_lansia_care_bausasran` berisi 4 layar HTML (`sc_01_beranda_lansia_care`, `sc_02_jadwal_kegiatan`, `sc_03_info_alur_layanan`, `sc_05_masuk_akun_multi_role`), sementara PRD FR-05, FR-07, FR-08 serta tautan navigasi di `sc_01`–`sc_05` mengacu pada halaman **Chatbot / Tanya Kader AI**, **Catatan Sehatku (KMS Digital)**, dan **Dashboard Admin Kader**.
- **Asumsi:** Ketiga modul tersebut dibangun menggunakan token desain, palet warna (`#4B6B5A`, `#F7F4EE`, `#FCFBF8`, `#1E262B`), struktur kartu, navigasi, dan widget aksesibilitas yang identik dengan layar Stitch `sc_01`–`sc_05`.

## 2. Tipografi (`Inter` pada Stitch vs `San Francisco` pada Instruksi Fase 1)
- **Temuan:** File `code.html` Stitch menggunakan Google Fonts `Inter` dan `Spline Sans Mono`, sedangkan instruksi proyek Fase 1 secara eksplisit meminta font stack **San Francisco** (`-apple-system, BlinkMacSystemFont, "SF Pro Display", "SF Pro Text", "Segoe UI", Roboto, Helvetica, Arial, sans-serif`) sebagai tipografi utama di seluruh sistem.
- **Asumsi:** Sesuai instruksi arsitektural proyek dan keunggulan keandalan lokal (tanpa bergantung CDN Google Fonts), `assets/css/app.css` menetapkan font stack San Francisco sebagai tipografi utama di seluruh halaman dengan skala ukuran, ketebalan, dan `line-height` sesuai desain Stitch.

## 3. Penamaan Meja pada Alur 5 Langkah (KB vs Stitch `sc_03` vs PRD)
- **Temuan:**
  - KB menyebut: (1) Pendaftaran, (2) Penimbangan & Pengukuran, (3) Pencatatan/Plot KMS & IMT, (4) Pelayanan & Skrining Terpadu, (5) Penyuluhan, PMT & Rujukan.
  - Stitch `sc_03` menampilkan: (1) Meja 1 — Pendaftaran Warga, (2) Meja 2 — Timbang & Ukur Fisik, (3) Meja 3 — Cek Tensi & Gula Darah, (4) Meja 4 — Pencatatan KMS Digital, (5) Meja 5 — Konseling & PMT.
- **Asumsi:** Tampilan `info-layanan.php` mengikuti label dan urutan 5 Meja dari Stitch `sc_03` (desain sebagai sumber kebenaran tampilan), sambil menyertakan informasi skrining terpadu (IMT, MNA, Barthel, TBC, BBTT, dan rujukan Puskesmas) dari KB pada detail layanan dan basis pengetahuan AI.

## 4. Aset Eksternal pada File `code.html` Stitch
- **Temuan:** File `code.html` Stitch memakai `cdn.tailwindcss.com`, Google Fonts, Google Material Symbols CDN, dan gambar hero `lh3.googleusercontent.com/...`.
- **Asumsi:** Agar sistem bebas 404, bebas error konsol, dan berjalan penuh di XAMPP lokal walaupun tanpa internet, seluruh styling ditulis lengkap di `assets/css/app.css` dengan CSS Custom Properties (`:root`), ikon disediakan via helper SVG lokal (`includes/icons.php`), dan ilustrasi hero disimpan lokal sebagai `assets/img/hero-lansia-posyandu.svg`.

## 5. Kredensial Login Lansia / Wali vs Pengelola Kader
- **Temuan:** Stitch `sc_05` menampilkan placeholder `Nomor HP atau ID Warga` + `PIN 6 digit` untuk `Lansia / Wali` serta `Username / ID Kader Posyandu` untuk `Pengelola Kader`. PRD juga menanyakan format kredensial yang paling realistis.
- **Asumsi:** Kolom identitas pada `login.php` menerima **Nomor HP, Username, atau Email** (fleksibel untuk kedua peran) dengan verifikasi `password_hash`/`password_verify`. Akun demo yang disediakan pada `seed.sql` mendukung login dengan Nomor HP maupun Username (`081234567899` / `warga` dengan sandi `123456` untuk Lansia/Wali, dan `kader` / `081234567890` dengan sandi `kader123` untuk Pengelola Kader).

## 6. Cakupan Basis Pengetahuan (`KM-01` s.d. `KM-06` vs `KM-01` s.d. `KM-10`)
- **Temuan:** PRD menyebut contoh `KM-01` s.d. `KM-06`, sedangkan KB berisi materi lebih luas (gizi 2050/1600 Kal, senam BBTT, kesehatan gigi, kunjungan rumah, kriteria rujukan).
- **Asumsi:** Database `posyandu_knowledge` memuat `KM-01` s.d. `KM-06` sebagai topik inti resmi Posyandu Bausasran (status `Disetujui`) ditambah `KM-07` s.d. `KM-10` untuk mencakup panduan KB (BBTT, Home Care & Rujukan TBC, Gigi Tiruan, serta 1 entri draf `Cek ulang` untuk membuktikan guardrail hanya membaca status `Disetujui`).

## 7. Lokasi Folder Workspace vs Teks Prompt
- **Temuan:** Prompt menyebut `htdocs/projectlansia`, sedangkan workspace aktif adalah `d:\COLLEGE\xampp\htdocs\posyandulansia`.
- **Asumsi:** Seluruh file dikerjakan di workspace aktif (`d:\COLLEGE\xampp\htdocs\posyandulansia`), dan `config/env.php` mendeteksi `BASE_URL` secara dinamis dari `SCRIPT_NAME` agar aplikasi berjalan normal di `http://localhost/posyandulansia/` maupun jika disalin ke path lain.
