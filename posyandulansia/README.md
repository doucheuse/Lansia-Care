# Lansia Care — Posyandu Lansia Kalurahan Bausasran

Sistem web **Lansia Care** membantu warga lansia dan wali di Kalurahan Bausasran mengakses informasi jadwal Posyandu, alur pemeriksaan 5 Meja, **Catatan Sehatku (KMS Digital)**, serta **Tanya Kader AI** (berbasis basis pengetahuan tervalidasi `KM-01` s.d. `KM-09` dengan dukungan suara & eskalasi WhatsApp), sekaligus memudahkan kader pengelola dalam mencatat pemeriksaan lansia, mengelola jadwal, pengumuman, dan basis pengetahuan.

## Fitur Utama
- **Portal Publik Ramah Lansia:**
  - **Beranda (`index.php`):** Salam kontekstual, pengumuman resmi terbaru, jadwal terdekat, dan pintasan layanan.
  - **Jadwal & Kegiatan (`jadwal.php`):** Daftar jadwal Posyandu dengan filter status (`Semua`, `Akan Datang`, `Selesai`), filter RW, pencarian, unduh kalender `.ics`, peta lokasi, konfirmasi hadir, dan pengumuman resmi.
  - **Info & Alur Layanan (`info-layanan.php`):** Panduan Alur 5 Meja, checklist persiapan persisten, panduan gizi CERDIK, latihan fisik aman BBTT, dan batas wewenang medis.
  - **Chatbot / Tanya Kader AI (`chatbot.php`) & Kontak Kader (`bantuan.php`):** Asisten teks & suara (*voice-to-text* dan *text-to-speech*) yang merujuk hanya pada dokumen `Disetujui`, sitasi kode `KM-XX`, guardrail medis & privasi UU PDP, serta tombol eskalasi ke WhatsApp Kader.
  - **Widget Aksesibilitas Mengambang:** Tombol persisten di pojok kanan bawah untuk *Perbesar Tulisan (A+)* (`100%`/`120%`/`140%`), *Kontras Tinggi*, dan *Bacakan Halaman*.
- **Autentikasi Multi-Role (`login.php`):**
  - **Lansia / Wali (`user`) → Catatan Sehatku / KMS Digital (`modules/warga/index.php`):** Identitas lansia, ringkasan tekanan darah, berat badan & IMT, gula darah, catatan kader, dan riwayat pemeriksaan.
  - **Pengelola Kader (`pengelola`) → Dashboard Admin Kader (`modules/dashboard/index.php`):** CRUD Pemeriksaan KMS & Profil Lansia, CRUD Jadwal & Pengumuman Resmi, CRUD Basis Pengetahuan AI (`KM-01` s.d. `KM-XX`), Pemantauan Log Pertanyaan Warga, dan CRUD Kontak Kader/Faskes.

## Struktur Proyek
```text
posyandulansia/
├── assets/ (css/app.css, js/app.js, img/)
├── config/ (env.php, database.php)
├── includes/ (auth.php, helper.php, icons.php, header.php, footer.php, a11y_widget.php, nav_bottom.php, admin_sidebar.php, admin_layout_end.php, chatbot_engine.php)
├── modules/ (chat/, dashboard/, pemeriksaan/, jadwal/, knowledge/, log_pertanyaan/, kontak/, warga/)
├── database/ (schema.sql, seed.sql)
├── docs/ (ringkasan-kb.md, inventaris-halaman.md, rencana.md, pertanyaan-terbuka.md, laporan-pengujian.md)
├── index.php
├── jadwal.php
├── info-layanan.php
├── chatbot.php
├── bantuan.php
├── login.php
├── logout.php
└── README.md
```

## Instalasi Lokal (XAMPP)
1. Aktifkan layanan **Apache** dan **MySQL** melalui XAMPP Control Panel.
2. Impor `database/schema.sql` lalu `database/seed.sql` ke MySQL (`lansia_care`).
3. Buka di browser: `http://localhost/posyandulansia/`

## Akun Demo Pengujian
| Peran | Identitas Login | Kata Sandi / PIN | Tujuan |
| :--- | :--- | :--- | :--- |
| **Lansia / Wali** (`user`) | `081234567899` atau `warga` | `123456` | Catatan Sehatku (KMS Digital) |
| **Pengelola Kader** (`pengelola`) | `kader` atau `081234567890` | `kader123` | Dashboard Admin Kader |
