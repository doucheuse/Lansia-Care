# Rencana Implementasi Sistem — Lansia Care

## 1. Ringkasan Arsitektur & Stack
- **Nama Sistem:** Lansia Care — Posyandu Lansia Kalurahan Bausasran
- **Lingkungan Target:** XAMPP (Apache + PHP 8.x PDO + MySQL/MariaDB), tanpa Composer/Node.
- **URL Lokal:** `http://localhost/posyandulansia/` (dengan deteksi `BASE_URL` otomatis agar portabel jika diakses dari subpath lain seperti `/projectlansia/`).

---

## 2. Konsep Sistem Desain UI (Design System)

### A. Palet Warna (CSS Custom Properties di `assets/css/app.css`)
Mengikuti palet netral hangat Stitch (*Warm Alabaster, Soft White, Deep Charcoal Slate, Muted Sage*) yang memenuhi kontras minimal WCAG AA ($\ge 4.5:1$):
- **Primary:** `--lc-primary: #4B6B5A`, `--lc-primary-hover: #3A5446`, `--lc-on-primary: #FCFBF8`
- **Secondary:** `--lc-secondary: #E4ECE7`, `--lc-on-secondary: #1E262B`
- **Surface & Text:** `--lc-surface: #F7F4EE`, `--lc-surface-container: #FCFBF8`, `--lc-on-surface: #1E262B`, `--lc-on-surface-variant: #4E5A62`, `--lc-outline: #DDD6C9`
- **Status:**
  - Sukses: `--lc-success: #2E6F4E` / `--lc-success-container: #E3F1EA`
  - Peringatan: `--lc-warning: #9A5B13` / `--lc-warning-container: #FDF3E3`
  - Bahaya/Error: `--lc-error: #A63232` / `--lc-error-container: #FCEAEA`
  - Info: `--lc-info: #1D4E89` / `--lc-info-container: #E8F0FA`
  - WhatsApp: `--lc-whatsapp: #1F6E43` / `--lc-on-whatsapp: #FCFBF8`
- **Mode Kontras Tinggi (`body.high-contrast`):** Latar `#0F1417`, kartu `#182024`, teks `#FFFFFF`, aksen fokus/muted `#FFE066`.

### B. Tipografi San Francisco & Keterbacaan Lansia
- **Font Stack Utama:** `-apple-system, BlinkMacSystemFont, "SF Pro Display", "SF Pro Text", "Segoe UI", Roboto, Helvetica, Arial, sans-serif` dengan `-webkit-font-smoothing: antialiased; -moz-osx-font-smoothing: grayscale;`.
- **Font Stack Monospace:** `ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace`.
- **Skala Tipografi:**
  - `display-lg`: `2.125rem` (`34px` desktop) / `1.75rem` (`28px` mobile), `font-weight: 700`, `line-height: 1.24`, `letter-spacing: -0.02em`
  - `headline-lg`: `1.5rem` (`24px`), `font-weight: 700`, `line-height: 1.3`
  - `headline-md`: `1.1875rem` (`19px`), `font-weight: 600`, `line-height: 1.37`
  - `body-lg`: `1.125rem` (`18px`), `font-weight: 400`, `line-height: 1.6`
  - `body-md`: `1rem` (`16px`), `font-weight: 400`, `line-height: 1.56`
  - `label-lg`: `1rem` (`16px`), `font-weight: 600`
  - `label-sm`: `0.9375rem` (`15px`), `font-weight: 500`
- Penggunaan satuan `rem` memungkinkan tombol **Perbesar Tulisan (A+)** (`100%` → `120%` → `140%` pada `html`) memperbesar seluruh tipografi secara proporsional tanpa merusak tata letak.

### C. Spacing, Radius, Shadow & Aksesibilitas
- **Skala Spacing:** Kelipatan `4px` / `8px` (`4px`, `8px`, `16px`, `24px`, `32px`, `48px`).
- **Radius:** `sm: 8px`, `md: 12px`, `lg: 16px`, `full: 9999px`.
- **Touch Target:** Seluruh tombol, tautan navigasi, tab, dan kontrol input memiliki `min-height: 44px–48px` (tab mobile `56px`).
- **Focus State:** `:focus-visible` dengan outline tegas `3px solid` + offset `2px`.
- **Asset Lokal 100%:** Tidak bergantung pada CDN Tailwind atau gambar eksternal sehingga konsol browser bersih dan berjalan stabil saat offline.

---

## 3. Daftar Fitur Sistem
1. **Portal Publik Ramah Lansia:**
   - **Beranda (`index.php`):** Hero salam kontekstual, Pengumuman Resmi dinamis, Jadwal Terdekat dinamis, pintasan ke Tanya Kader AI, Jadwal, Catatan Sehatku, dan Info & Alur Layanan.
   - **Jadwal & Kegiatan (`jadwal.php`):** Daftar jadwal Posyandu, filter status (`Semua`, `Akan Datang`, `Selesai`), filter wilayah RW & pencarian, ekspor kalender `.ics`, tautan peta, dan daftar pengumuman resmi.
   - **Info & Alur Layanan (`info-layanan.php`):** Alur 5 Meja Posyandu dari database, checklist perlengkapan persisten di `localStorage`, panduan BBTT, gizi seimbang, perawatan gigi tiruan, serta batas wewenang medis.
   - **Chatbot / Tanya Kader AI (`chatbot.php`) & Pusat Bantuan (`bantuan.php`):**
     - Pencocokan pertanyaan terhadap `posyandu_knowledge` **hanya** yang berstatus `Disetujui`.
     - Input teks & suara (*SpeechRecognition* `id-ID` dengan deteksi dukungan browser), output teks + *Text-to-Speech* (`speechSynthesis` `id-ID`), sitasi kode `KM-XX`.
     - Guardrail medis, guardrail anti-halusinasi, guardrail privasi UU PDP, serta tombol **Eskalasi ke WhatsApp Kader** dengan pra-isi pertanyaan.
     - Direktori kontak kader RW, Puskesmas Danurejan I, PSC 119, dan Kalurahan Bausasran di `bantuan.php`.
   - **Widget Aksesibilitas Mengambang:** Tersedia di semua halaman (`A+`, `Kontras Tinggi`, `Bacakan Halaman`).
2. **Autentikasi Multi-Role (`login.php`, `logout.php`):**
   - Pemilih peran `Lansia / Wali` (`user`) vs `Pengelola Kader` (`pengelola`), login via username/no. HP/email + kata sandi/PIN (`password_hash`/`password_verify`), regenerasi session ID, token CSRF.
3. **Catatan Sehatku / KMS Digital (`modules/warga/index.php` — Role `user`):**
   - Identitas lansia tertaut, ringkasan hasil periksa terakhir (Tensi, Berat Badan & IMT, Gula Darah, Status Kemandirian), tabel riwayat pemeriksaan dengan pencarian/filter/pagination, dan konfirmasi kehadiran Posyandu.
4. **Dashboard Admin Kader (`modules/dashboard/`, `modules/pemeriksaan/`, `modules/jadwal/`, `modules/knowledge/`, `modules/log_pertanyaan/`, `modules/kontak/` — Role `pengelola`):**
   - Ringkasan KPI, CRUD Profil Lansia & Input Pemeriksaan KMS (`health_records`), CRUD Jadwal & Pengumuman Resmi, CRUD Basis Pengetahuan AI (`KM-01` s.d. `KM-XX`), Log Pertanyaan & Follow-up, dan CRUD Kontak Layanan/WA Eskalasi.

---

## 4. Skema Database (ERD Teks)
Database: `lansia_care` (`utf8mb4_unicode_ci`)

```text
+--------------------+        +-------------------------+        +----------------------+
|  lansia_profiles   |1      *|     health_records      |*      1|        users         |
+--------------------+------->+-------------------------+<-------+----------------------+
| id (PK)            |        | id (PK)                 |        | id (PK)              |
| kode_warga (UQ)    |        | lansia_id (FK)          |        | username (UQ)        |
| nama_lengkap       |        | recorded_by (FK->users) |        | phone (UQ NULL)      |
| tahun_lahir        |        | tanggal_periksa         |        | email (UQ)           |
| jenis_kelamin      |        | berat_badan_kg          |        | password_hash        |
| wilayah_rw         |        | tinggi_badan_cm         |        | role (pengelola|user)|
| alamat_ringkas     |        | lingkar_pinggang_cm     |        | linked_lansia_id(FK) |
| kontak_darurat     |        | imt                     |        | wilayah_rw           |
| kategori_kemand..  |        | tekanan_sistolik        |        | is_active            |
| catatan_kondisi    |        | tekanan_diastolik       |        +----------+-----------+
+--------------------+        | gula_darah_mgdl         |                   |
         ^                    | kolesterol_mgdl         |                   | 1
         |                    | asam_urat_mgdl          |                   |
         +--------------------| skor_mna, barthel, tbc  |                   |
          (users.linked_      | status_rujukan          |                   |
           lansia_id)         | catatan_kader           |                   |
                              +-------------------------+                   |
                                                                            |
+--------------------+        +-------------------------+                   |
| jadwal_posyandu    |<-------+  konfirmasi_kehadiran   |                   |
+--------------------+1      *|-------------------------|                   |
| id (PK)            |        | id (PK), jadwal_id (FK) |                   |
| judul_kegiatan     |        | user_id (FK NULL)       |                   |
| tanggal_kegiatan   |        | nama_panggilan          |                   |
| jam_mulai/selesai  |        | wilayah_rw              |                   |
| wilayah_rw         |        | status_hadir            |                   |
| nama_lokasi        |        +-------------------------+                   |
| layanan_tersedia   |                                                      |
| status             |        +-------------------------+                   |
| created_by (FK)    |<-------|     announcements       |<------------------+
+--------------------+        +-------------------------+
                              | id (PK), title, content |
                              | category_badge          |
                              | is_pinned, is_active    |
                              | published_at            |
                              | created_by (FK)         |
                              +-------------------------+

+------------------------+    +-------------------------+    +--------------------+
|  posyandu_knowledge    |1  *|     question_logs       |    |   kontak_layanan   |
+------------------------+--->+-------------------------+    +--------------------+
| id (PK), km_code (UQ)  |    | id (PK)                 |    | id (PK), kategori  |
| title, category, sub   |    | question_text           |    | nama_kontak        |
| keywords, content      |    | input_mode (text|voice) |    | wilayah_rw         |
| validation_status      |    | matched_km_code (FK)    |    | telepon, whatsapp  |
| is_quick_prompt        |    | bot_response            |    | pesan_wa_default   |
| updated_by (FK->users) |    | is_answered             |    | is_active, urutan  |
+------------------------+    | is_medical_guardrail    |    +--------------------+
                              | escalated_to_wa         |
+------------------------+    | follow_up_status        |    
|     layanan_meja       |    +-------------------------+
+------------------------+
| id (PK), nomor_meja    |
| label_meja, judul_meja |
| deskripsi, catatan     |
+------------------------+
```

---

## 5. Struktur Folder & Routing
```text
posyandulansia/
├── assets/ (css/app.css, js/app.js, img/hero-lansia-posyandu.svg, img/logo-posyandu.svg)
├── config/ (env.php, database.php)
├── includes/ (auth.php, helper.php, icons.php, header.php, footer.php, a11y_widget.php, admin_sidebar.php, admin_layout_end.php, chatbot_engine.php)
├── modules/
│   ├── chat/ (ask.php, confirm_attendance.php, log_escalation.php)
│   ├── dashboard/ (index.php)
│   ├── pemeriksaan/ (index.php)
│   ├── jadwal/ (index.php, ics.php)
│   ├── knowledge/ (index.php)
│   ├── log_pertanyaan/ (index.php)
│   ├── kontak/ (index.php)
│   └── warga/ (index.php)
├── database/ (schema.sql, seed.sql)
├── docs/ (ringkasan-kb.md, inventaris-halaman.md, rencana.md, pertanyaan-terbuka.md, laporan-pengujian.md)
├── index.php         (Beranda)
├── jadwal.php        (Jadwal & Kegiatan)
├── info-layanan.php  (Info & Alur Layanan)
├── chatbot.php       (Tanya Kader AI)
├── bantuan.php       (Kontak Kader & Darurat)
├── login.php         (Masuk Akun Multi-Role)
├── logout.php
└── README.md
```
