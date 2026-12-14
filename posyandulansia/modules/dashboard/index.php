<?php
/**
 * Dashboard Ringkasan Pengelola / Kader Posyandu Lansia (Role: pengelola).
 */

require_once __DIR__ . '/../../includes/auth.php';
$adminUser = require_role('pengelola');
$pdo = get_db();

$lansiaTotal = (int) $pdo->query('SELECT COUNT(*) FROM lansia_profiles WHERE is_active = 1')->fetchColumn();
$recordBulanIni = (int) $pdo->query("SELECT COUNT(*) FROM health_records WHERE DATE_FORMAT(tanggal_periksa, '%Y-%m') = DATE_FORMAT(CURDATE(), '%Y-%m')")->fetchColumn();
$recordRujuk = (int) $pdo->query("SELECT COUNT(*) FROM health_records WHERE status_rujukan = 'Rujuk Puskesmas'")->fetchColumn();

$jadwalAktif = (int) $pdo->query("SELECT COUNT(*) FROM jadwal_posyandu WHERE status = 'Akan Datang'")->fetchColumn();
$annAktif = (int) $pdo->query('SELECT COUNT(*) FROM announcements WHERE is_active = 1')->fetchColumn();

$kbTotal = (int) $pdo->query('SELECT COUNT(*) FROM posyandu_knowledge')->fetchColumn();
$kbApproved = (int) $pdo->query("SELECT COUNT(*) FROM posyandu_knowledge WHERE validation_status = 'Disetujui'")->fetchColumn();
$kbReview = (int) $pdo->query("SELECT COUNT(*) FROM posyandu_knowledge WHERE validation_status = 'Cek ulang'")->fetchColumn();

$logTotal = (int) $pdo->query('SELECT COUNT(*) FROM question_logs')->fetchColumn();
$logPending = (int) $pdo->query("SELECT COUNT(*) FROM question_logs WHERE follow_up_status = 'Perlu Tindak Lanjut'")->fetchColumn();
$logWa = (int) $pdo->query('SELECT COUNT(*) FROM question_logs WHERE escalated_to_wa = 1')->fetchColumn();

$recentRecords = $pdo->query(
    'SELECT hr.*, lp.nama_lengkap, lp.wilayah_rw
     FROM health_records hr
     JOIN lansia_profiles lp ON lp.id = hr.lansia_id
     ORDER BY hr.tanggal_periksa DESC, hr.id DESC
     LIMIT 5'
)->fetchAll();

$pendingLogs = $pdo->query(
    "SELECT * FROM question_logs
     WHERE follow_up_status = 'Perlu Tindak Lanjut'
     ORDER BY created_at DESC LIMIT 5"
)->fetchAll();

$pageTitle = 'Ringkasan Dashboard';
$activeMenu = 'dashboard';
require __DIR__ . '/../../includes/admin_sidebar.php';
?>

<header class="lc-row-between" style="align-items:flex-end;">
  <div class="lc-stack-xs">
    <h1 class="lc-display">Dashboard Kader Posyandu</h1>
    <p class="lc-body-lg">
      Kelola data pemeriksaan KMS lansia, jadwal kegiatan, pengumuman resmi, dan basis pengetahuan AI Posyandu Bausasran.
    </p>
  </div>
  <div class="lc-row-wrap">
    <a href="<?= e(app_url('modules/pemeriksaan/index.php?action=new')) ?>" class="lc-btn lc-btn-primary lc-btn-sm">
      <?= lc_icon('add', 'lc-icon') ?>
      <span>Input Pemeriksaan KMS</span>
    </a>
    <a href="<?= e(app_url('modules/jadwal/index.php?action=new')) ?>" class="lc-btn lc-btn-secondary lc-btn-sm">
      <?= lc_icon('calendar_month', 'lc-icon') ?>
      <span>Buat Jadwal / Pengumuman</span>
    </a>
  </div>
</header>

<!-- KPI Cards -->
<section aria-label="Ringkasan Statistik Posyandu" class="lc-grid-4">
  <article class="lc-card">
    <span class="lc-label-sm" style="color:var(--lc-primary);font-weight:700;">Lansia &amp; Pemeriksaan</span>
    <p class="lc-display tabular-nums"><?= $lansiaTotal ?> <span style="font-size:1rem;font-weight:500;">Warga</span></p>
    <p class="lc-label-sm" style="margin:0;">
      Pemeriksaan bulan ini: <strong><?= $recordBulanIni ?></strong> • Rujukan: <strong><?= $recordRujuk ?></strong>
    </p>
  </article>

  <article class="lc-card">
    <span class="lc-label-sm" style="color:var(--lc-primary);font-weight:700;">Jadwal &amp; Pengumuman</span>
    <p class="lc-display tabular-nums"><?= $jadwalAktif ?> <span style="font-size:1rem;font-weight:500;">Akan Datang</span></p>
    <p class="lc-label-sm" style="margin:0;">Pengumuman aktif tampil di Beranda: <strong><?= $annAktif ?></strong></p>
  </article>

  <article class="lc-card">
    <span class="lc-label-sm" style="color:var(--lc-primary);font-weight:700;">Basis Pengetahuan AI</span>
    <p class="lc-display tabular-nums"><?= $kbApproved ?> <span style="font-size:1rem;font-weight:500;">/ <?= $kbTotal ?> Disetujui</span></p>
    <p class="lc-label-sm" style="margin:0;">Draf / Cek ulang: <strong><?= $kbReview ?></strong></p>
  </article>

  <article class="lc-card">
    <span class="lc-label-sm" style="color:var(--lc-warning);font-weight:700;">Pertanyaan &amp; Eskalasi</span>
    <p class="lc-display tabular-nums"><?= $logPending ?> <span style="font-size:1rem;font-weight:500;">Perlu Tindak Lanjut</span></p>
    <p class="lc-label-sm" style="margin:0;">Total log: <strong><?= $logTotal ?></strong> • Eskalasi WA: <strong><?= $logWa ?></strong></p>
  </article>
</section>

<!-- Pemeriksaan KMS Terbaru -->
<section class="lc-table-card">
  <div class="lc-row-between" style="padding:18px 20px;border-bottom:1px solid var(--lc-outline);">
    <div class="lc-stack-xs">
      <h2 class="lc-h3">Catatan Pemeriksaan KMS Terbaru</h2>
      <p class="lc-label-sm" style="margin:0;">Data pemeriksaan lansia terakhir yang tersinkron langsung ke Catatan Sehatku.</p>
    </div>
    <a href="<?= e(app_url('modules/pemeriksaan/index.php')) ?>" class="lc-btn lc-btn-secondary lc-btn-sm">Kelola Pemeriksaan</a>
  </div>

  <?php if (empty($recentRecords)): ?>
    <div class="lc-empty-state"><p class="lc-body">Belum ada catatan pemeriksaan.</p></div>
  <?php else: ?>
    <div class="lc-table-wrap">
      <table class="lc-table">
        <thead>
          <tr>
            <th>Tanggal</th>
            <th>Nama Lansia</th>
            <th>Tensi</th>
            <th>BB / IMT</th>
            <th>Gula Darah</th>
            <th>Rujukan</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($recentRecords as $rec):
              $rjClass = $rec['status_rujukan'] === 'Rujuk Puskesmas' ? 'lc-badge-error' : ($rec['status_rujukan'] === 'Pantau Kader' ? 'lc-badge-warning' : 'lc-badge-success');
          ?>
            <tr>
              <td class="tabular-nums"><?= e(format_tanggal_singkat_id($rec['tanggal_periksa'])) ?></td>
              <td><strong><?= e($rec['nama_lengkap']) ?></strong> <span class="lc-label-sm">(<?= e($rec['wilayah_rw']) ?>)</span></td>
              <td class="tabular-nums"><?= (int) $rec['tekanan_sistolik'] ?>/<?= (int) $rec['tekanan_diastolik'] ?> mmHg</td>
              <td class="tabular-nums"><?= number_format((float) $rec['berat_badan_kg'], 1) ?> kg <?= $rec['imt'] !== null ? '(IMT ' . number_format((float) $rec['imt'], 1) . ')' : '' ?></td>
              <td class="tabular-nums"><?= $rec['gula_darah_mgdl'] !== null ? (int) $rec['gula_darah_mgdl'] . ' mg/dL' : '-' ?></td>
              <td><span class="lc-badge <?= $rjClass ?>"><?= e($rec['status_rujukan']) ?></span></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>

<!-- Pertanyaan Warga Perlu Tindak Lanjut -->
<section class="lc-table-card">
  <div class="lc-row-between" style="padding:18px 20px;border-bottom:1px solid var(--lc-outline);">
    <div class="lc-stack-xs">
      <h2 class="lc-h3">Pertanyaan Warga yang Perlu Tindak Lanjut</h2>
      <p class="lc-label-sm" style="margin:0;">Pertanyaan di luar basis pengetahuan AI agar kader melengkapi dokumen KM.</p>
    </div>
    <a href="<?= e(app_url('modules/log_pertanyaan/index.php')) ?>" class="lc-btn lc-btn-outline lc-btn-sm">Semua Log</a>
  </div>

  <?php if (empty($pendingLogs)): ?>
    <div class="lc-empty-state"><p class="lc-body">Semua pertanyaan warga sudah tertangani.</p></div>
  <?php else: ?>
    <div class="lc-table-wrap">
      <table class="lc-table">
        <thead>
          <tr>
            <th>Waktu</th>
            <th>Pertanyaan (Anonim)</th>
            <th>Mode</th>
            <th>Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($pendingLogs as $lg): ?>
            <tr>
              <td class="tabular-nums"><?= e(date('d M Y H:i', strtotime($lg['created_at']))) ?></td>
              <td><?= e($lg['question_text']) ?></td>
              <td><span class="lc-badge lc-badge-neutral"><?= e($lg['input_mode']) ?></span></td>
              <td>
                <a href="<?= e(app_url('modules/knowledge/index.php?action=new&from_log=' . (int) $lg['id'])) ?>" class="lc-btn lc-btn-primary lc-btn-sm">
                  Buat Topik KM
                </a>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>

<?php require __DIR__ . '/../../includes/admin_layout_end.php'; ?>
