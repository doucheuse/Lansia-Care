# Product Requirements Document (PRD): Lansia Care — Posyandu Lansia Kalurahan Bausasran

**Versi:** 1.0 (Purwarupa / MVP — LK12 Kelompok 3)  
**Status:** Draft Final untuk Review & Eksekusi Desain/Purwarupa  
**Target Platform:** Web Responsif (*Mobile-first*, ringan untuk perangkat spek rendah & jaringan lambat)

---

## 1. Problem Statement

### Siapa yang Dirugikan
1. **Lansia Kalurahan Bausasran:** Kesulitan mengakses informasi jadwal posyandu, alur pemeriksaan, dan catatan kesehatan pribadi (KMS) karena informasi tersebar di grup WhatsApp, papan pengumuman fisik, atau buku KMS cetak yang rentan hilang/rusak. Tampilan digital konvensional juga sering tidak ramah lansia (huruf kecil, kontras rendah, navigasi rumit).
2. **Wali / Keluarga Lansia:** Kesulitan memantau riwayat pemeriksaan rutin orang tua/lansia (tensi, gula darah, berat badan, keluhan) secara berkala saat tidak bisa mendampingi langsung ke lokasi posyandu.
3. **Kader Posyandu Lansia:** Terbebani pekerjaan administratif manual (mencatat ulang KMS fisik, menjawab pertanyaan berulang dari warga lewat WhatsApp pribadi di luar jam layanan, dan menyebarkan pengumuman jadwal secara manual).

### Kenapa Masalah Ini Terjadi
Belum ada satu pintu layanan digital (*E-Service*) terpadu di tingkat kalurahan yang menggabungkan informasi publik posyandu, pencatatan KMS digital, manajemen operasional kader, serta asisten tanya-jawab otomatis yang tervalidasi dan mudah diakses oleh pengguna dengan literasi digital maupun kondisi fisik yang beragam.

---

## 2. Target User & Persona

### Segmen Target User (Prioritas Seimbang)
1. **Lansia (Mandiri):** Warga lanjut usia di Kalurahan Bausasran yang masih menggunakan smartphone atau didampingi secara minimal untuk mengecek jadwal dan melihat catatan kesehatan.
2. **Wali / Keluarga Lansia:** Anak, menantu, atau pendamping lansia yang membantu mengecek jadwal, membaca hasil KMS Digital, dan menanyakan persiapan pemeriksaan.
3. **Pengelola / Kader Posyandu:** Petugas kader aktif Posyandu Lansia Kalurahan Bausasran yang bertugas mencatat hasil pemeriksaan, memperbarui jadwal/pengumuman, dan menjaga akurasi materi edukasi (`KM-01` s.d. `KM-06`).

---

### Persona 1: Bu Ratna (Wali Lansia — 42 Tahun)
- **Profil:** Ibu rumah tangga sekaligus pekerja paruh waktu di Bausasran yang mengurus ibunya (71 tahun, riwayat hipertensi ringan). Menggunakan HP Android kelas menengah dengan kuota terbatas.
- **Kebutuhan Utama:** Melihat jadwal posyandu bulan ini dengan cepat, memantau tren tekanan darah ibunya di KMS Digital tanpa harus mencari buku fisik, dan menanyakan syarat/persiapan cek gula darah sebelum berangkat.
- **Hambatan:** Sering tertinggal info perubahan jadwal di grup WhatsApp warga karena tenggelam oleh chat lain; segan mengganggu kader lewat pesan pribadi di malam hari.

### Persona 2: Bu Hartini (Kader Posyandu Lansia — 54 Tahun)
- **Profil:** Koordinator kader posyandu RW di Kalurahan Bausasran yang bertugas setiap bulan saat hari layanan posyandu. Terbiasa memakai WhatsApp dan formulir sederhana di HP/laptop.
- **Kebutuhan Utama:** Memperbarui jadwal kegiatan dan pengumuman resmi di satu tempat, menginput hasil pemeriksaan lansia dengan cepat saat hari-H, dan mengurangi pertanyaan berulang tentang alur layanan serta syarat pemeriksaan.
- **Hambatan:** Pencatatan kertas sering menumpuk untuk direkap ulang; menjawab pertanyaan yang sama berulang kali di WhatsApp menguras waktu di luar jam posyandu.

---

## 3. Goals & Non-Goals

### Goals (Tujuan Produk)
1. **Satu Pintu Informasi & Layanan:** Menyediakan portal web dengan 4 menu utama yang natural (Beranda, Jadwal & Kegiatan, Info & Alur Layanan, Tanya Kader / Bantuan) plus akses Masuk Akun multi-role.
2. **Aksesibilitas Inklusif:** Memastikan lansia dan wali dapat membaca dan berinteraksi dengan nyaman melalui palet warna netral hangat (*Warm Alabaster, Soft White, Deep Charcoal Slate, Muted Sage*) dan tombol aksesibilitas mengambang (*Perbesar Tulisan A+*, *Kontras Tinggi*, *Bacakan Halaman/Suara*).
3. **Tanya-Jawab Tervalidasi + Eskalasi Manusia:** Menghadirkan asisten AI berbasis teks & suara (*voice-to-text* & *text-to-speech*) yang hanya merujuk pada basis pengetahuan tervalidasi (`KM-01` s.d. `KM-06`) dengan jalur eskalasi langsung ke WhatsApp kader.
4. **Digitalisasi KMS & Operasional Kader:** Memisahkan akses **User** (*Catatan Sehatku / KMS Digital*) dan **Pengelola** (*Dashboard Admin Kader* untuk jadwal, input pemeriksaan, pengumuman, dan pengelolaan `KM-01`–`KM-06`).

### Non-Goals (Di Luar Ruang Lingkup Purwarupa Ini)
1. **Bukan Sistem Rekam Medis Rumah Sakit / Puskesmas (EMR/SIMPUS):** Tidak terintegrasi langsung dengan database BPJS, SatuSehat, atau rekam medis dokter klinis.
2. **Bukan Alat Diagnosis Medis:** Asisten AI tidak boleh memberikan diagnosis penyakit, resep obat, atau menggantikan konsultasi tenaga medis profesional.
3. **Bukan Aplikasi Native iOS/Android:** Purwarupa hanya berupa aplikasi web responsif, bukan aplikasi yang diunduh melalui Play Store / App Store.
4. **Tidak Ada Transaksi Pembayaran / Pendaftaran BPJS:** Tidak menangani pembayaran iuran, donasi, atau antrean rujukan rumah sakit.

---

## 4. User Stories

### Lansia & Wali Lansia (Publik & User Terautentikasi)
1. **Sebagai** lansia dengan penglihatan terbatas, **saya ingin** menekan tombol *Perbesar Tulisan (A+)*, *Kontras Tinggi*, atau *Bacakan Halaman/Suara* di pojok kanan agak bawah layar, **supaya** saya tetap bisa membaca informasi jadwal dan hasil kesehatan tanpa kesulitan.
2. **Sebagai** wali lansia, **saya ingin** melihat jadwal posyandu terdekat beserta pengumuman terbaru di Beranda dan menu *Jadwal & Kegiatan*, **supaya** saya tidak melewatkan hari pemeriksaan orang tua saya.
3. **Sebagai** warga baru/pendamping lansia, **saya ingin** membaca panduan alur layanan langkah demi langkah di menu *Info & Alur Layanan*, **supaya** saya tahu dokumen atau persiapan apa yang harus dibawa sebelum datang.
4. **Sebagai** lansia yang sulit mengetik, **saya ingin** bertanya ke asisten AI menggunakan suara (*voice-to-text*) dan mendengarkan jawabannya dengan suara (*text-to-speech*), **supaya** saya bisa mendapat jawaban cepat tentang layanan posyandu.
5. **Sebagai** wali lansia, **saya ingin** menekan tombol eskalasi WhatsApp ke kader jika jawaban AI belum cukup atau ada kondisi khusus, **supaya** saya bisa langsung terhubung dengan kader manusia yang bertugas.
6. **Sebagai** lansia atau wali lansia yang sudah login, **saya ingin** membuka *Catatan Sehatku / KMS Digital*, **supaya** saya bisa memantau riwayat hasil pemeriksaan (tekanan darah, berat badan, gula darah/catatan kader) secara rapi.

### Pengelola (Admin Kader Posyandu)
7. **Sebagai** kader posyandu, **saya ingin** masuk melalui form login khusus *Pengelola*, **supaya** data operasional dan catatan warga hanya dapat diubah oleh petugas berwenang.
8. **Sebagai** kader posyandu, **saya ingin** menambah, mengubah, atau menghapus jadwal kegiatan dan pengumuman resmi, **supaya** warga selalu melihat informasi yang paling mutakhir.
9. **Sebagai** kader posyandu, **saya ingin** menginput data hasil pemeriksaan lansia ke dalam sistem, **supaya** riwayat KMS Digital lansia/wali langsung terbarui tanpa rekap manual ganda.
10. **Sebagai** kader posyandu, **saya ingin** mengelola dan memperbarui isi dokumen basis pengetahuan AI (`KM-01` s.d. `KM-06`), **supaya** jawaban asisten AI selalu sesuai dengan kebijakan dan panduan resmi Posyandu Bausasran.

---

## 5. Daftar Fitur (MVP / v2 / Nanti)

### MVP (Purwarupa Awal — Wajib Berfungsi Penuh di Alur Utama)
1. **Navigasi Utama & Beranda:** Header/navigasi natural 4 menu utama (*Beranda*; *Menu 1: Jadwal & Kegiatan*; *Menu 2: Info & Alur Layanan*; *Menu 3: Tanya Kader / Bantuan*; *Menu 4: Masuk Akun multi-role*) + ringkasan pengumuman & akses cepat di Beranda.
2. **Floating Accessibility Widget:** Tombol mengambang di pojok kanan agak bawah layar (*Perbesar Tulisan A+*, *Kontras Tinggi*, *Bacakan Halaman/Suara*) persisten di seluruh halaman.
3. **Jadwal & Kegiatan + Pengumuman Publik:** Daftar jadwal posyandu (tanggal, waktu, lokasi RW/balai, jenis layanan) dan pengumuman aktif.
4. **Info & Alur Layanan:** Panduan visual langkah layanan posyandu (Meja 1–5 / alur pendaftaran hingga konseling) dan persyaratan bawaan.
5. **Tanya Kader / Bantuan (Asisten AI Teks & Suara + Eskalasi WA):** Chat tanya-jawab dengan input teks & mikrofon (*voice-to-text*), output teks + pemutar suara (*text-to-speech*), sitasi sumber topik (`KM-01` s.d. `KM-06`), dan tombol eskalasi ke WhatsApp Kader.
6. **Autentikasi Multi-Role (User vs Pengelola):** Pemilihan peran saat login dengan sesi terpisah untuk *User (Lansia/Wali)* dan *Pengelola (Admin Kader)*.
7. **Catatan Sehatku / KMS Digital (User Dashboard):** Tampilan riwayat pemeriksaan lansia (tanggal, berat badan, tekanan darah, gula darah/kolesterol bila ada, catatan kader, dan status indikator sederhana).
8. **Admin Kader Dashboard (Pengelola):** CRUD Jadwal & Pengumuman, Form Input Pemeriksaan Lansia, dan CRUD/Editor Basis Pengetahuan AI (`KM-01` s.d. `KM-06`).

### v2 (Pengembangan Lanjutan Pasca-Purwarupa)
1. **Notifikasi Pengingat Otomatis:** Pengingat jadwal H-1 via WhatsApp Broadcast / Web Push untuk wali dan lansia terdaftar.
2. **Grafik Tren Kesehatan Interaktif & Ekspor PDF KMS:** Visualisasi grafik tekanan darah/berat badan 6–12 bulan dan unduh ringkasan KMS.
3. **Multi-Lansia per Akun Wali:** Satu akun wali dapat memantau lebih dari 1 lansia (misal ayah dan ibu sekaligus).
4. **Analitik Pertanyaan AI & Log Eskalasi:** Laporan topik yang paling sering ditanyakan warga dan rasio pertanyaan yang dieskalasi ke WhatsApp.

### Nanti (Future / Long-Term)
1. **Mode Offline Penuh (PWA Sync):** Kader dapat menginput pemeriksaan tanpa sinyal internet dan melakukan sinkronisasi otomatis saat online.
2. **Integrasi Data Kalurahan / Puskesmas:** Sinkronisasi rekap bulanan posyandu ke format laporan Puskesmas atau sistem Kalurahan Bausasran.
3. **Dukungan Bahasa Daerah (Bahasa Jawa Krama/Ngoko):** Input suara dan respons TTS asisten AI dalam Bahasa Jawa untuk lansia yang lebih nyaman berbahasa daerah.

---

## 6. Functional Requirement Detail per Fitur MVP

### FR-01: Navigasi Utama & Palet Visual
- **Navigasi:** Menampilkan 4 menu utama yang jelas dan mudah disentuh (*tap target* minimal `44x44px`): `Beranda`, `Jadwal & Kegiatan`, `Info & Alur Layanan`, `Tanya Kader / Bantuan`, serta tombol/akses `Masuk Akun` (Menu 4).
- **Palet Warna:** Menggunakan palet netral hangat (*Warm Alabaster*, *Soft White*, *Deep Charcoal Slate*, *Muted Sage*) dengan rasio kontras standar minimal WCAG AA (`4.5:1` untuk teks normal).
- **Beranda:** Menampilkan salam pembuka, pengumuman terbaru (maks. 2–3 item teratas), kartu jadwal terdekat, dan pintasan ke *Tanya Kader (AI)* serta *Masuk Akun*.

### FR-02: Tombol Aksesibilitas Mengambang (Floating Accessibility)
- **Posisi:** Mengambang tetap (*fixed*) di pojok kanan agak bawah layar agar mudah dijangkau ibu jari tanpa menutupi tombol kirim chat atau navigasi utama.
- **Kontrol:**
  1. **Perbesar Tulisan (`A+`):** Mengubah skala ukuran font global secara bertahap (misal Normal 100% -> Besar 120% -> Ekstra Besar 140% atau siklus toggle) tanpa merusak tata letak (*no horizontal overflow*).
  2. **Kontras Tinggi:** Mengaktifkan mode kontras tinggi (latar gelap/putih pekat dengan teks kontras maksimal dan border tegas pada elemen interaktif).
  3. **Bacakan Halaman / Suara:** Menggunakan Web Speech API (`speechSynthesis`, bahasa `id-ID`) untuk membacakan konten utama halaman yang sedang aktif, disertai tombol *Stop/Jeda* saat sedang membacakan.
- **Persistensi:** Preferensi aksesibilitas (`fontScale`, `highContrast`) tersimpan di `localStorage` selama sesi pengguna.

### FR-03: Jadwal & Kegiatan
- Menampilkan daftar jadwal kegiatan Posyandu Lansia Kalurahan Bausasran yang diurutkan dari tanggal terdekat.
- Setiap kartu jadwal memuat: Nama kegiatan, tanggal & jam, lokasi (Balai/RW), jenis pemeriksaan yang tersedia, dan status (`Akan Datang` / `Selesai` / `Dibatalkan`).
- Menyediakan filter sederhana berdasarkan status atau bulan berjalan.

### FR-04: Info & Alur Layanan
- Menampilkan alur layanan Posyandu Lansia secara berurutan (Langkah 1 sampai selesai, misal: Pendaftaran -> Pengukuran BB/TB/Lingkar Perut -> Cek Tensi & Lab Sederhana -> Pencatatan KMS -> Konseling & PMT).
- Menampilkan daftar persiapan/syarat yang perlu dibawa (KTP/KK, Buku KMS fisik jika ada, catatan obat rutin, puasa jika cek gula darah puasa).

### FR-05: Tanya Kader / Bantuan (Asisten AI Teks & Suara + Eskalasi WA)
- **Input Teks & Suara:** Pengguna dapat mengetik pertanyaan atau menekan tombol Mikrofon (*voice-to-text* via Web Speech API `SpeechRecognition` `id-ID`) untuk mengubah ucapan menjadi teks di kolom input.
- **Respons Tervalidasi (RAG / Knowledge-Grounded):** Sistem mencocokkan pertanyaan dengan dokumen/topik tervalidasi `KM-01` s.d. `KM-06`. Setiap jawaban AI wajib menyertakan label rujukan sumber topik (contoh: `Sumber: KM-02 — Alur & Syarat Pemeriksaan`).
- **Pembacaan Suara (TTS):** Setiap balasan AI memiliki tombol putar suara (*text-to-speech*) atau opsi baca otomatis.
- **Guardrail & Disclaimer:** AI dilarang memberikan diagnosis medis; setiap jawaban terkait kesehatan menyertakan catatan singkat bahwa informasi bersifat edukasi layanan posyandu.
- **Eskalasi WhatsApp:** Tersedia tombol permanen **"Hubungi Kader via WhatsApp"** dan tombol eskalasi otomatis pada jawaban saat skor kecocokan AI rendah / di luar cakupan `KM-01`–`KM-06`. Menekan tombol membuka tautan `https://wa.me/<nomor_kader>?text=...` dengan ringkasan pertanyaan pengguna.

### FR-06: Masuk Akun Multi-Role
- Halaman/modal login menyediakan pemilih peran yang jelas: **Masuk sebagai Lansia / Wali** dan **Masuk sebagai Pengelola (Kader)**.
- Validasi input wajib (tidak boleh kosong) dan pesan error yang ramah serta jelas.
- Setelah login berhasil:
  - Role `User` diarahkan ke **Catatan Sehatku / KMS Digital**.
  - Role `Pengelola` diarahkan ke **Dashboard Admin Kader**.
- Tersedia tombol **Keluar (Logout)** yang mengembalikan pengguna ke Beranda dan membersihkan sesi aktif.

### FR-07: Catatan Sehatku / KMS Digital (Role: User)
- Menampilkan identitas ringkas lansia (Nama, Usia, RW/Padukuhan, Status Pemantauan).
- Menampilkan ringkasan pemeriksaan terakhir dalam kartu besar yang mudah dibaca (Tekanan Darah, Berat Badan, Gula Darah/catatan tambahan, Tanggal Periksa).
- Menampilkan tabel/daftar riwayat pemeriksaan historis beserta catatan/saran dari kader.

### FR-08: Dashboard Admin Kader (Role: Pengelola)
- **Kelola Jadwal & Pengumuman:** Form tambah/edit/hapus jadwal kegiatan dan pengumuman yang langsung tercermin di halaman publik.
- **Input Pemeriksaan Lansia:** Form memilih/mencari data lansia, mengisi tanggal periksa, berat badan, tekanan darah (sistolik/diastolik), gula darah (opsional), dan catatan kader, lalu menyimpannya ke riwayat KMS Digital.
- **Kelola Basis Pengetahuan AI (`KM-01` s.d. `KM-06`):** Daftar 6 topik tervalidasi (`KM-01` s.d. `KM-06`) dengan form edit judul, isi/ringkasan pengetahuan, kata kunci, dan status aktif (*Published* / *Draft*) yang digunakan oleh Asisten AI.

---

## 7. Sketsa Data Model (Entitas & Field Kunci)

| Entitas | Field Kunci | Relasi / Keterangan |
| :--- | :--- | :--- |
| **`UserAccount`** | `id`, `role` (`user` \| `kader`), `fullName`, `identifier` (no HP / username / NIK-ID), `credentialHash` (atau PIN), `linkedLansiaId` (nullable) | Menghubungkan akun wali/lansia ke profil `LansiaProfile`. |
| **`LansiaProfile`** | `id`, `fullName`, `birthYear` / `age`, `gender`, `addressRW`, `emergencyContact` | Profil warga lansia penerima layanan. |
| **`HealthRecord` (KMS)** | `id`, `lansiaId` (FK), `recordedByKaderId` (FK), `visitDate`, `weightKg`, `bloodPressureSys`, `bloodPressureDia`, `bloodSugarMgDl` (nullable), `kaderNotes`, `createdAt` | Riwayat pemeriksaan rutin untuk *Catatan Sehatku*. |
| **`ScheduleEvent`** | `id`, `title`, `eventDate`, `startTime`, `endTime`, `location`, `servicesIncluded`, `status` (`upcoming` \| `completed` \| `cancelled`) | Ditampilkan di *Jadwal & Kegiatan*. |
| **`Announcement`** | `id`, `title`, `content`, `isPinned`, `publishedAt`, `createdByKaderId` (FK) | Pengumuman resmi di *Beranda* & *Jadwal*. |
| **`KnowledgeDocument`** | `docCode` (`KM-01` s.d. `KM-06`), `title`, `category`, `content`, `keywords`, `isActive`, `updatedAt`, `updatedByKaderId` (FK) | Sumber rujukan tunggal untuk *Tanya Kader (AI)*. |
| **`AIChatLog`** *(opsional untuk v2/audit)* | `id`, `sessionId`, `userQuery`, `inputMode` (`text` \| `voice`), `matchedDocCodes`, `aiResponse`, `escalatedToWA` (boolean), `timestamp` | Mencatat riwayat tanya-jawab & eskalasi. |

---

## 8. Edge Case & Failure State

1. **Perangkat / Browser Tidak Mendukung Voice-to-Text (`SpeechRecognition`):**
   - *Kondisi:* Browser tertentu (mis. sebagian iOS Safari versi lama atau browser in-app) tidak mendukung Web Speech Recognition, atau izin mikrofon ditolak pengguna.
   - *Penanganan:* Sembunyikan/nonaktifkan tombol mikrofon dengan keterangan jelas *"Fitur suara tidak didukung/izin mikrofon ditolak. Silakan ketik pertanyaan Anda."* tanpa menghalangi input teks.
2. **Text-to-Speech (`speechSynthesis`) Gagal atau Suara Bahasa Indonesia Tidak Tersedia:**
   - *Kondisi:* Perangkat tidak memiliki paket suara `id-ID`.
   - *Penanganan:* Sistem tetap menampilkan teks jawaban secara penuh dan memberi info singkat bahwa pembacaan suara tidak tersedia di perangkat ini.
3. **Pertanyaan di Luar Cakupan `KM-01` s.d. `KM-06` atau Pertanyaan Darurat Medis:**
   - *Kondisi:* Pengguna bertanya soal gejala akut (mis. *"dada terasa nyeri hebat/pingsan"*) atau topik di luar dokumen kader.
   - *Penanganan:* AI tidak mengarang jawaban; sistem menampilkan pesan batas kemampuan, menyarankan segera menghubungi fasilitas kesehatan/IGD jika darurat, dan menonjolkan tombol **Eskalasi ke WhatsApp Kader**.
4. **Koneksi Internet Lambat / Terputus Saat Akses Data:**
   - *Kondisi:* Jaringan warga tidak stabil saat memuat jadwal, KMS, atau mengirim chat AI.
   - *Penanganan:* Tampilkan *loading state* ringan dan pesan error yang jelas (*"Koneksi terganggu, silakan coba muat ulang"*) dengan tombol *Coba Lagi*, bukan layar kosong (*blank screen*).
5. **Konflik/Kesalahan Input Pemeriksaan oleh Kader:**
   - *Kondisi:* Kader salah memasukkan angka tekanan darah (misal teks atau angka tidak wajar) atau lupa mengisi field wajib.
   - *Penanganan:* Validasi form *inline* sebelum simpan dengan pesan spesifik di kolom terkait agar kader tidak kehilangan seluruh isian form.
6. **Sesi Login Berakhir / Akses Halaman Terproteksi Tanpa Login:**
   - *Kondisi:* Pengguna mengakses URL *Catatan Sehatku* atau *Dashboard Kader* secara langsung tanpa sesi aktif atau dengan role yang salah.
   - *Penanganan:* Arahkan otomatis ke halaman *Masuk Akun* dengan pesan informatif sesuai role yang dibutuhkan.

---

## 9. Success Metrics (Metrik Keberhasilan Purwarupa / MVP)

1. **Task Completion Rate (Uji Coba Pengguna):** >= 85% partisipan uji coba (lansia/wali & kader) berhasil menyelesaikan alur inti tanpa bantuan teknis fasilitator (cek jadwal, pakai tombol aksesibilitas, tanya AI, login & buka KMS/Dashboard Kader).
2. **Aksesibilitas & Keterbacaan:** 100% halaman lolos pengecekan kontras dasar (WCAG AA) dan tidak mengalami *horizontal scroll* saat mode *Perbesar Tulisan (A+)* diaktifkan pada layar mobile (`360px`–`390px`).
3. **Akurasi Rujukan AI (Knowledge Grounding):** 100% jawaban AI pada skenario uji topik `KM-01`–`KM-06` menyertakan rujukan dokumen yang benar dan tidak melakukan halusinasi diagnosis medis pada skenario di luar cakupan.
4. **Performa Ringan:** Waktu muat awal halaman utama (*First Contentful Paint*) <= 2,5 detik pada simulasi jaringan 3G lambat (*throttled*).
5. **Kesiapan Demo LK12:** Seluruh alur *end-to-end* untuk kedua role (*User* dan *Pengelola*) berjalan tanpa *console error* fatal saat demonstrasi purwarupa.

---

## 10. Open Questions (Ambiguitas yang Harus Diputuskan Sebelum Implementasi Final)

1. **Konflik Arsitektur Teknis (Statis Mock vs Full-Stack DB & API AI):** Pada klarifikasi, opsi *frontend statis dengan data simulasi* dan *web full-stack dengan database & API AI* dipilih bersamaan. Untuk tahap purwarupa LK12 ini, apakah disepakati **menggunakan frontend dengan data simulasi (`localStorage`/JSON) agar ringan dan pasti jalan saat demo**, atau **wajib memakai backend database + API LLM sungguhan** (yang membutuhkan API key, hosting server, dan biaya/latensi tambahan)?
2. **Definisi Isi Dokumen `KM-01` s.d. `KM-06`:** Apa judul dan isi materi resmi untuk masing-masing kode dokumen `KM-01` sampai dengan `KM-06` dari Posyandu Lansia Kalurahan Bausasran? (Belum ada dokumen lampiran; tidak boleh dikarang tanpa materi resmi kelompok/kader).
3. **Metode Login untuk Lansia & Wali:** Apa kredensial yang paling realistis untuk lansia/wali di purwarupa? Apakah menggunakan **Nomor HP + PIN 4–6 digit**, **NIK + Tanggal Lahir**, atau **Username/Password standar**? Dan apakah akun lansia dan wali memakai satu login bersama atau terpisah?
4. **Nomor WhatsApp Resmi Eskalasi Kader:** Nomor WhatsApp mana yang akan dituju oleh tombol eskalasi (nomor koordinator kader tetap, atau berbeda per RW/jadwal piket)?
5. **Cakupan Data KMS Digital:** Selain tekanan darah, berat badan, dan gula darah, parameter pemeriksaan apa saja yang wajib ada pada formulir input kader Posyandu Bausasran (mis. tinggi badan, lingkar perut, kolesterol, asam urat, indeks kemandirian/ADL)?
6. **Kriteria "Selesai" (*Definition of Done*) Resmi dari Tim/Dosen:** Karena pertanyaan definisi selesai dilewatkan saat klarifikasi, perlu dikonfirmasi apakah purwarupa dianggap selesai cukup dalam bentuk *clickable prototype* terhubung (simulasi) untuk presentasi LK12, atau harus diuji langsung (*usability testing*) ke kader dan lansia di Kalurahan Bausasran.
