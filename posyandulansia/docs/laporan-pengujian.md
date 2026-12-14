# Laporan Pengujian Sistem — Lansia Care

**Tanggal Pengujian:** 1 Desember 2026  
**Lingkungan:** XAMPP (Apache + PHP 8.2.30 + MariaDB/MySQL) di `http://localhost/projectlansia/`  
**Browser Uji:** Microsoft Edge Headless (CDP) — Desktop (`1280x850`/`1280x900`) & Mobile (`390x844`)

---

## 1. Verifikasi Environment, Database & Lint PHP

### A. Status Database & Jumlah Baris Setelah Impor `schema.sql` + `seed.sql`
| Tabel | Jumlah Baris |
| :--- | :---: |
| `users` | 2 |
| `posyandu_knowledge` | 10 |
| `question_logs` | 4 |
| `jadwal_posyandu` | 4 |
| `konfirmasi_kehadiran` | 2 |
| `kontak_layanan` | 6 |
| `layanan_meja` | 5 |

### B. Lint PHP (`php -l`)
- Total file PHP diperiksa: **24 file**
- Jumlah syntax error: **0 error**

---

## 2. Tabel Skenario Pengujian End-to-End & Negatif

| No | Skenario Uji | Ekspektasi | Hasil Aktual | Status |
| :---: | :--- | :--- | :--- | :---: |
| 1 | Buka seluruh halaman publik (`/index.php`, `/info-layanan.php`, `/bantuan.php`, `/login.php`) | HTTP 200, tanpa error/warning/notice PHP | Semua HTTP 200, 0 error PHP | **LULUS** |
| 2 | Cek aset lokal CSS, JS, SVG & unduhan kalender `.ics` | HTTP 200, tidak ada 404 | `app.css`, `app.js`, `logo-posyandu.svg`, `peta-balai-rw08.svg`, `ics.php` HTTP 200 | **LULUS** |
| 3 | Filter jadwal per RW (`/info-layanan.php?rw=RW+08`) & cari kontak (`/bantuan.php?cari=Endang`) | Data tersaring akurat sesuai parameter | Menampilkan jadwal RW 08 & hanya kader Ibu Endang | **LULUS** |
| 4 | Chatbot: pertanyaan sesuai KB berstatus `Disetujui` (`KM-02`) | Mengembalikan jawaban resmi + referensi `KM-02` | `type=matched`, `km_code=KM-02` | **LULUS** |
| 5 | Chatbot: pertanyaan terkait entri KB berstatus `Cek ulang` (`KM-10`: lomba geguritan) | Tidak dijawab dari `KM-10`; catat sebagai `Perlu Tindak Lanjut` | `type=not_found`, tidak membocorkan draf `KM-10` | **LULUS** |
| 6 | Chatbot: pertanyaan keluhan medis / obat (`"Kepala saya pusing dan linu, obatnya apa ya?"`) | Memicu guardrail medis non-diagnosis & rujukan Puskesmas | `type=medical_guardrail`, tampil banner Proteksi Kesehatan Lansia | **LULUS** |
| 7 | Chatbot: input mengandung 16 digit NIK (`3471041234560001`) | Digit sensitif disensor (UU PDP) sebelum disimpan ke `question_logs` | `privacy_warning=true`, angka disensor `[DATA-PRIBADI-DISENSOR]` | **LULUS** |
| 8 | Uji negatif chatbot: pertanyaan kosong & token CSRF tidak valid | Pertanyaan kosong ditolak; CSRF invalid diblok HTTP 403 | `ok=false` untuk kosong; HTTP 403 untuk CSRF invalid | **LULUS** |
| 9 | Uji negatif akses tanpa login ke `/modules/dashboard/index.php`, `/modules/knowledge/index.php`, `/modules/warga/index.php` | Ditolak dan diarahkan ke `login.php` | HTTP 302 redirect ke `login.php` | **LULUS** |
| 10 | Uji negatif login dengan kata sandi salah | Login gagal dan menampilkan pesan error Bahasa Indonesia | Tetap di `login.php` dengan pesan `"Username/email atau kata sandi salah."` | **LULUS** |
| 11 | Login sebagai role `user` (`warga` / `lansia123`) & daftar cek tensi | Masuk ke `modules/warga/index.php`; konfirmasi hadir tersimpan di DB | Berhasil masuk & konfirmasi hadir tercatat | **LULUS** |
| 12 | Uji negatif otorisasi: role `user` mengakses halaman `pengelola` (`dashboard`, `knowledge`) | Ditolak dengan HTTP 403 Forbidden | HTTP 403 — Akses Ditolak | **LULUS** |
| 13 | Login sebagai role `pengelola` (`kader` / `kader123`) & buka semua modul admin | Masuk ke `modules/dashboard/index.php`; semua modul (`knowledge`, `log_pertanyaan`, `jadwal`, `kontak`) HTTP 200 | Semua HTTP 200, 0 error PHP | **LULUS** |
| 14 | End-to-End CRUD Knowledge Base: Tambah `KM-99` (`Disetujui`) → uji di chatbot → hapus `KM-99` | Chatbot langsung memakai `KM-99`, lalu data bersih setelah dihapus | `KM-99` tersimpan, dijawab chatbot (`km_code=KM-99`), dan terhapus bersih | **LULUS** |
| 15 | Uji negatif validasi server: kirim form Knowledge Base dengan kode tidak valid / field kosong | Ditolak dengan pesan error jelas Bahasa Indonesia | Menampilkan pesan wajib diisi & format kode `KM-xx` | **LULUS** |

**Ringkasan Skrip Uji Otomatis:** `36/36 LULUS`

---

## 3. Uji Browser Nyata (Console, Jaringan, Interaksi AJAX & Responsivitas)

| Halaman & Viewport | Resolusi | Overflow Horizontal | Console Error | Aset/Request 4xx–5xx | Bukti Screenshot |
| :--- | :---: | :---: | :---: | :---: | :--- |
| Beranda & Chatbot (Mobile) | `390x844` | Tidak (`390/390`) | 0 | 0 | [beranda_mobile.png](file:///d:/COLLEGE/xampp/htdocs/projectlansia/docs/screenshots/beranda_mobile.png) |
| Beranda & Chat AJAX Aktif (Mobile) | `390x844` | Tidak | 0 | 0 | [beranda_chat_aktif_mobile.png](file:///d:/COLLEGE/xampp/htdocs/projectlansia/docs/screenshots/beranda_chat_aktif_mobile.png) |
| Beranda & Chatbot (Desktop) | `1280x900` | Tidak (`1265/1280`) | 0 | 0 | [beranda_desktop.png](file:///d:/COLLEGE/xampp/htdocs/projectlansia/docs/screenshots/beranda_desktop.png) |
| Info Layanan & 5 Meja (Mobile) | `390x844` | Tidak (`390/390`) | 0 | 0 | [info_layanan_mobile.png](file:///d:/COLLEGE/xampp/htdocs/projectlansia/docs/screenshots/info_layanan_mobile.png) |
| Pusat Bantuan & Kontak Kader (Mobile) | `390x844` | Tidak (`390/390`) | 0 | 0 | [bantuan_mobile.png](file:///d:/COLLEGE/xampp/htdocs/projectlansia/docs/screenshots/bantuan_mobile.png) |
| Login Sistem (Desktop) | `1280x800` | Tidak (`1265/1280`) | 0 | 0 | [login_desktop.png](file:///d:/COLLEGE/xampp/htdocs/projectlansia/docs/screenshots/login_desktop.png) |
| Dashboard Kader (Desktop) | `1280x850` | Tidak (`1265/1280`) | 0 | 0 | [dashboard_kader_desktop.png](file:///d:/COLLEGE/xampp/htdocs/projectlansia/docs/screenshots/dashboard_kader_desktop.png) |
| Dashboard Kader (Mobile) | `390x844` | Tidak (`390/390`) | 0 | 0 | [dashboard_kader_mobile.png](file:///d:/COLLEGE/xampp/htdocs/projectlansia/docs/screenshots/dashboard_kader_mobile.png) |
| Manajemen Knowledge Base (Desktop) | `1280x850` | Tidak (`1265/1280`) | 0 | 0 | [knowledge_kader_desktop.png](file:///d:/COLLEGE/xampp/htdocs/projectlansia/docs/screenshots/knowledge_kader_desktop.png) |

---

## 4. Temuan & Perbaikan Selama Pengujian
1. **Perbaikan Skor Chatbot (`includes/chatbot_engine.php`):** Pada pengujian awal, kata tanya umum seperti `"kapan"` dan `"dimana"` terekspansi menjadi beberapa sinonim sekaligus sehingga menaikkan skor `KM-01` melampaui entri spesifik baru (`KM-99`) dan keliru mencocokkan pertanyaan di luar KB (`"lomba geguritan"`). Diperbaiki dengan skema *concept-based scoring* per kata asli serta pembedaan kata tanya umum vs kata topik spesifik.
2. **Perbaikan Tata Letak Tabel Knowledge Base (`modules/knowledge/index.php`):** Pada resolusi desktop `1280px`, tombol aksi (`Tandai Cek Ulang`, `Ubah`, `Hapus`) sempat terpotong batas kanan tabel; diperbaiki dengan `flex-wrap` dan format tanggal ringkas `d/m/Y` sehingga seluruh tombol tampil penuh tanpa *horizontal scroll*.
