<?php
/**
 * SC-02: Jadwal & Kegiatan Posyandu Lansia Kalurahan Bausasran
 * Fidelity tinggi desain Stitch `sc_02_jadwal_kegiatan`:
 * - Filter status interaktif (Semua / Akan Datang / Selesai) + filter RW & pencarian
 * - Kartu jadwal dinamis dari database + unduh .ics + Google Maps + modal konfirmasi hadir
 * - Daftar Pengumuman Resmi aktif
 */

require_once __DIR__ . '/includes/auth.php';

$pdo = get_db();

$filterStatus = trim((string) ($_GET['status'] ?? 'all'));
$filterRw = trim((string) ($_GET['rw'] ?? ''));
$search = trim((string) ($_GET['q'] ?? ''));

$where = ['1=1'];
$params = [];
if (in_array($filterStatus, ['Akan Datang', 'Selesai', 'Dibatalkan'], true)) {
    $where[] = 'status = :st';
    $params[':st'] = $filterStatus;
}
if ($filterRw !== '') {
    $where[] = 'wilayah_rw = :rw';
    $params[':rw'] = $filterRw;
}
if ($search !== '') {
    $where[] = '(judul_kegiatan LIKE :q1 OR nama_lokasi LIKE :q2 OR layanan_tersedia LIKE :q3)';
    $params[':q1'] = '%' . $search . '%';
    $params[':q2'] = '%' . $search . '%';
    $params[':q3'] = '%' . $search . '%';
}

$sql = 'SELECT * FROM jadwal_posyandu WHERE ' . implode(' AND ', $where) . ' ORDER BY CASE WHEN status = "Akan Datang" THEN 0 WHEN status = "Selesai" THEN 1 ELSE 2 END, tanggal_kegiatan ASC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$daftarJadwal = $stmt->fetchAll();

$rwOptions = $pdo->query('SELECT DISTINCT wilayah_rw FROM jadwal_posyandu ORDER BY wilayah_rw ASC')->fetchAll(PDO::FETCH_COLUMN);
$announcements = $pdo->query('SELECT * FROM announcements WHERE is_active = 1 ORDER BY is_pinned DESC, published_at DESC')->fetchAll();

$sessionUser = current_user();
$pageTitle = 'Jadwal & Kegiatan';
$activeTab = 'jadwal';
$compactMain = true;
require __DIR__ . '/includes/header.php';
?>

<section class="lc-row-between" style="align-items:flex-end;">
  <div class="lc-stack-xs">
    <h1 class="lc-display">Jadwal &amp; Kegiatan Posyandu</h1>
    <p class="lc-body-lg">Kalurahan Bausasran — Layanan Rutin RW 01 s/d RW 12</p>
  </div>

  <div role="group" aria-label="Filter status jadwal" class="lc-filter-group">
    <button type="button" data-filter="all" aria-pressed="true" class="lc-filter-pill lc-schedule-filter is-active">Semua</button>
    <button type="button" data-filter="upcoming" aria-pressed="false" class="lc-filter-pill lc-schedule-filter">Akan Datang</button>
    <button type="button" data-filter="completed" aria-pressed="false" class="lc-filter-pill lc-schedule-filter">Selesai</button>
  </div>
</section>

<!-- Pencarian & Filter Wilayah RW -->
<section aria-label="Pencarian jadwal posyandu" class="lc-card lc-card-sm">
  <form method="get" action="<?= e(app_url('jadwal.php')) ?>" class="lc-grid-3" style="align-items:end;">
    <div class="lc-field">
      <label for="jadwal-search" class="lc-label">Cari Kegiatan / Lokasi</label>
      <input id="jadwal-search" type="text" name="q" value="<?= e($search) ?>" placeholder="Contoh: Senam, Balai RW 03, Gula darah..." class="lc-input"/>
    </div>
    <div class="lc-field">
      <label for="jadwal-rw" class="lc-label">Wilayah RW</label>
      <select id="jadwal-rw" name="rw" class="lc-select">
        <option value="">Semua Wilayah RW</option>
        <?php foreach ($rwOptions as $rwOpt): ?>
          <option value="<?= e($rwOpt) ?>" <?= $filterRw === $rwOpt ? 'selected' : '' ?>><?= e($rwOpt) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="lc-row-wrap">
      <button type="submit" class="lc-btn lc-btn-primary lc-flex-1">
        <?= lc_icon('search', 'lc-icon') ?>
        <span>Terapkan Filter</span>
      </button>
      <?php if ($search !== '' || $filterRw !== '' || $filterStatus !== 'all'): ?>
        <a href="<?= e(app_url('jadwal.php')) ?>" class="lc-btn lc-btn-outline">Reset</a>
      <?php endif; ?>
    </div>
  </form>
</section>

<!-- Daftar Jadwal (2 Kolom di Desktop) -->
<section aria-label="Daftar jadwal posyandu" class="lc-grid-2-tight">
  <?php if (empty($daftarJadwal)): ?>
    <div class="lc-card lc-empty-state" style="grid-column:1 / -1;">
      <?= lc_icon('calendar_month', 'lc-icon-lg') ?>
      <h2 class="lc-h3">Jadwal Tidak Ditemukan</h2>
      <p class="lc-body">Tidak ada kegiatan posyandu yang cocok dengan filter pencarian Anda.</p>
      <a href="<?= e(app_url('jadwal.php')) ?>" class="lc-btn lc-btn-secondary lc-btn-sm">Tampilkan Semua Jadwal</a>
    </div>
  <?php else: ?>
    <?php foreach ($daftarJadwal as $jd):
        $statusKey = $jd['status'] === 'Akan Datang' ? 'upcoming' : ($jd['status'] === 'Selesai' ? 'completed' : 'cancelled');
        $badgeClass = $jd['status'] === 'Akan Datang' ? 'lc-badge-success' : ($jd['status'] === 'Selesai' ? 'lc-badge-neutral' : 'lc-badge-error');
    ?>
      <article data-status="<?= e($statusKey) ?>" class="lc-card schedule-card" style="justify-content:space-between;">
        <div class="lc-stack-sm">
          <header class="lc-row-between" style="align-items:flex-start;">
            <div class="lc-stack-xs">
              <h2 class="lc-h3"><?= e($jd['judul_kegiatan']) ?></h2>
              <p class="lc-label-sm tabular-nums" style="margin:0;color:var(--lc-on-surface-variant);">
                <?= e(format_hari_tanggal_singkat_id($jd['tanggal_kegiatan'])) ?> • <?= e(format_waktu_wib($jd['jam_mulai'], $jd['jam_selesai'])) ?>
              </p>
            </div>
            <span role="status" class="lc-badge <?= $badgeClass ?>"><?= e($jd['status']) ?></span>
          </header>

          <p class="lc-body">
            <strong><?= e($jd['nama_lokasi']) ?></strong> (<?= e($jd['wilayah_rw']) ?>). <?= e($jd['layanan_tersedia']) ?>
          </p>
          <p class="lc-label-sm" style="margin:0;color:var(--lc-on-surface-variant);">
            Aksesibilitas: <?= e($jd['fasilitas_akses']) ?>
          </p>
        </div>

        <div class="lc-row-wrap" style="padding-top:8px;border-top:1px solid var(--lc-outline);">
          <a href="<?= e(app_url('modules/jadwal/ics.php?id=' . (int) $jd['id'])) ?>" class="lc-btn lc-btn-secondary lc-btn-sm">
            <?= lc_icon('download', 'lc-icon') ?>
            <span>Simpan Kalender</span>
          </a>
          <a href="<?= e($jd['maps_url']) ?>" target="_blank" rel="noopener noreferrer" class="lc-btn lc-btn-outline lc-btn-sm">
            <?= lc_icon('location_on', 'lc-icon') ?>
            <span>Peta Lokasi</span>
          </a>
          <?php if ($jd['status'] === 'Akan Datang'): ?>
            <button type="button" data-open-modal="modal-konfirmasi-hadir" data-jadwal-id="<?= (int) $jd['id'] ?>" class="lc-btn lc-btn-primary lc-btn-sm">
              <?= lc_icon('check_circle', 'lc-icon') ?>
              <span>Konfirmasi Hadir</span>
            </button>
          <?php endif; ?>
        </div>
      </article>
    <?php endforeach; ?>
  <?php endif; ?>

  <div id="schedule-empty-filter" hidden class="lc-card lc-empty-state" style="grid-column:1 / -1;">
    <h2 class="lc-h3">Belum Ada Jadwal untuk Status Ini</h2>
    <p class="lc-body">Silakan pilih filter "Semua" untuk melihat jadwal lainnya.</p>
  </div>
</section>

<!-- Pengumuman Resmi Aktif -->
<section id="pengumuman" aria-labelledby="heading-pengumuman" class="lc-stack-sm" style="padding-top:8px;">
  <h2 id="heading-pengumuman" class="lc-h2">Pengumuman Resmi Posyandu</h2>
  <?php if (empty($announcements)): ?>
    <div class="lc-card lc-empty-state">
      <p class="lc-body">Belum ada pengumuman aktif saat ini.</p>
    </div>
  <?php else: ?>
    <div class="lc-grid-2-tight">
      <?php foreach ($announcements as $ann): ?>
        <article class="lc-card">
          <div class="lc-row-between">
            <span class="lc-badge <?= $ann['is_pinned'] ? 'lc-badge-warning' : 'lc-badge-info' ?>">
              <?= e($ann['category_badge']) ?> • <?= e(format_tanggal_singkat_id($ann['published_at'])) ?>
            </span>
          </div>
          <h3 class="lc-h3"><?= e($ann['title']) ?></h3>
          <p class="lc-body"><?= e($ann['content']) ?></p>
        </article>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>

<!-- Modal Konfirmasi Kehadiran -->
<div id="modal-konfirmasi-hadir" hidden class="lc-modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="modal-hadir-title">
  <div class="lc-modal-dialog">
    <div class="lc-row-between">
      <h2 id="modal-hadir-title" class="lc-h2">Konfirmasi Kehadiran Posyandu</h2>
      <button type="button" data-close-modal="modal-konfirmasi-hadir" aria-label="Tutup formulir" class="lc-btn lc-btn-secondary lc-btn-sm" style="min-width:44px;padding:6px 10px;">
        <?= lc_icon('close', 'lc-icon') ?>
      </button>
    </div>
    <p class="lc-body">Beri tahu kader agar tempat duduk dan antrean lebih siap. Jangan masukkan NIK/No. KK.</p>

    <form id="form-konfirmasi-hadir" class="lc-stack-md">
      <div class="lc-field">
        <label for="hadir-jadwal" class="lc-label">Pilih Jadwal</label>
        <select id="hadir-jadwal" name="jadwal_id" required class="lc-select">
          <?php foreach ($daftarJadwal as $jd): ?>
            <?php if ($jd['status'] === 'Akan Datang'): ?>
              <option value="<?= (int) $jd['id'] ?>"><?= e($jd['judul_kegiatan']) ?> (<?= e(format_tanggal_singkat_id($jd['tanggal_kegiatan'])) ?>)</option>
            <?php endif; ?>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="lc-field">
        <label for="hadir-nama" class="lc-label">Nama Panggilan Lansia</label>
        <input id="hadir-nama" type="text" name="nama_panggilan" required value="<?= e($sessionUser['nama_lengkap'] ?? '') ?>" placeholder="Contoh: Ibu Wagiyem" class="lc-input"/>
      </div>
      <div class="lc-field">
        <label for="hadir-rw" class="lc-label">Wilayah RW</label>
        <input id="hadir-rw" type="text" name="wilayah_rw" required value="<?= e($sessionUser['wilayah_rw'] ?? 'RW 03') ?>" placeholder="Contoh: RW 03" class="lc-input"/>
      </div>
      <div class="lc-field">
        <label for="hadir-catatan" class="lc-label">Catatan Kebutuhan (Opsional)</label>
        <input id="hadir-catatan" type="text" name="catatan_non_medis" placeholder="Contoh: Butuh kursi dekat pintu masuk" class="lc-input"/>
      </div>
      <div id="konfirmasi-feedback" hidden role="status"></div>
      <div class="lc-row-wrap">
        <button type="submit" class="lc-btn lc-btn-primary lc-flex-1">Kirim Konfirmasi Hadir</button>
        <button type="button" data-close-modal="modal-konfirmasi-hadir" class="lc-btn lc-btn-outline">Batal</button>
      </div>
    </form>
  </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
