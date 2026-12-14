<?php
/**
 * SC-06: Catatan Sehatku (KMS Digital) — Portal Lansia / Wali (Role: user)
 * Sesuai PRD FR-07:
 * - Identitas ringkas lansia (Nama, Usia, RW, Kategori Kemandirian Barthel)
 * - Ringkasan pemeriksaan terakhir (Tekanan Darah, Berat Badan & IMT, Gula Darah, Tanggal Periksa)
 * - Tabel riwayat pemeriksaan historis dengan pencarian, filter, pagination & catatan kader
 * - Daftar konfirmasi kehadiran Posyandu milik akun
 */

require_once __DIR__ . '/../../includes/auth.php';
$user = require_role('user', 'pengelola');
$pdo = get_db();

// Batalkan konfirmasi hadir milik sendiri
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'batal_hadir') {
    verify_csrf_or_abort();
    $cid = (int) ($_POST['id'] ?? 0);
    $stmt = $pdo->prepare("UPDATE konfirmasi_kehadiran SET status_hadir = 'Batal' WHERE id = :id AND user_id = :uid");
    $stmt->execute([':id' => $cid, ':uid' => $user['id']]);
    set_flash('success', 'Konfirmasi kehadiran berhasil dibatalkan.');
    redirect('modules/warga/index.php');
}

// Tentukan profil lansia yang terhubung dengan akun (pengelola dapat pratinjau via ?lansia_id)
$lansiaId = $user['linked_lansia_id'] ?? null;
if ($user['role'] === 'pengelola' && isset($_GET['lansia_id'])) {
    $lansiaId = (int) $_GET['lansia_id'];
} elseif ($user['role'] === 'pengelola' && !$lansiaId) {
    $lansiaId = (int) $pdo->query('SELECT id FROM lansia_profiles WHERE is_active = 1 ORDER BY id ASC LIMIT 1')->fetchColumn();
}

$lansiaProfile = null;
$latestRecord = null;
$records = [];
$pager = paginate_params(0, 5, 1);

$search = trim((string) ($_GET['q'] ?? ''));
$filterRujukan = trim((string) ($_GET['rujukan'] ?? ''));
$page = max(1, (int) ($_GET['page'] ?? 1));

if ($lansiaId) {
    $stmtProfile = $pdo->prepare('SELECT * FROM lansia_profiles WHERE id = :id LIMIT 1');
    $stmtProfile->execute([':id' => $lansiaId]);
    $lansiaProfile = $stmtProfile->fetch();

    if ($lansiaProfile) {
        $stmtLatest = $pdo->prepare(
            'SELECT hr.*, u.nama_lengkap AS kader_nama
             FROM health_records hr
             LEFT JOIN users u ON u.id = hr.recorded_by
             WHERE hr.lansia_id = :lid
             ORDER BY hr.tanggal_periksa DESC, hr.id DESC
             LIMIT 1'
        );
        $stmtLatest->execute([':lid' => $lansiaProfile['id']]);
        $latestRecord = $stmtLatest->fetch();

        $where = ['hr.lansia_id = :lid'];
        $params = [':lid' => $lansiaProfile['id']];
        if ($search !== '') {
            $where[] = '(hr.catatan_kader LIKE :q1 OR hr.tanggal_periksa LIKE :q2)';
            $params[':q1'] = '%' . $search . '%';
            $params[':q2'] = '%' . $search . '%';
        }
        if (in_array($filterRujukan, ['Tidak Perlu', 'Pantau Kader', 'Rujuk Puskesmas'], true)) {
            $where[] = 'hr.status_rujukan = :rj';
            $params[':rj'] = $filterRujukan;
        }

        $whereSql = implode(' AND ', $where);
        $stmtCount = $pdo->prepare("SELECT COUNT(*) FROM health_records hr WHERE {$whereSql}");
        $stmtCount->execute($params);
        $pager = paginate_params((int) $stmtCount->fetchColumn(), 5, $page);

        $stmtList = $pdo->prepare(
            "SELECT hr.*, u.nama_lengkap AS kader_nama
             FROM health_records hr
             LEFT JOIN users u ON u.id = hr.recorded_by
             WHERE {$whereSql}
             ORDER BY hr.tanggal_periksa DESC, hr.id DESC
             LIMIT :lim OFFSET :off"
        );
        foreach ($params as $k => $v) {
            $stmtList->bindValue($k, $v);
        }
        $stmtList->bindValue(':lim', $pager['per_page'], PDO::PARAM_INT);
        $stmtList->bindValue(':off', $pager['offset'], PDO::PARAM_INT);
        $stmtList->execute();
        $records = $stmtList->fetchAll();
    }
}

// Konfirmasi kehadiran Posyandu milik akun ini
$stmtHadir = $pdo->prepare(
    'SELECT kh.*, jp.judul_kegiatan, jp.tanggal_kegiatan, jp.jam_mulai, jp.jam_selesai, jp.nama_lokasi
     FROM konfirmasi_kehadiran kh
     JOIN jadwal_posyandu jp ON jp.id = kh.jadwal_id
     WHERE kh.user_id = :uid
     ORDER BY kh.created_at DESC
     LIMIT 10'
);
$stmtHadir->execute([':uid' => $user['id']]);
$riwayatHadir = $stmtHadir->fetchAll();

$pageTitle = 'Catatan Sehatku (KMS Digital)';
$activeTab = '';
$compactMain = true;
require __DIR__ . '/../../includes/header.php';
?>

<!-- Header Identitas Lansia -->
<section class="lc-card" style="gap:16px;">
  <div class="lc-row-between" style="align-items:flex-start;">
    <div class="lc-stack-xs">
      <span class="lc-badge lc-badge-pill lc-badge-secondary" style="align-self:flex-start;">
        Catatan Sehatku • KMS Digital
      </span>
      <?php if ($lansiaProfile):
          $usia = (int) date('Y') - (int) $lansiaProfile['tahun_lahir'];
      ?>
        <h1 class="lc-display"><?= e($lansiaProfile['nama_lengkap']) ?></h1>
        <p class="lc-body-lg">
          Kode Warga: <strong class="lc-mono"><?= e($lansiaProfile['kode_warga']) ?></strong> •
          Usia <strong><?= $usia ?> tahun</strong> (<?= $lansiaProfile['jenis_kelamin'] === 'L' ? 'Laki-laki' : 'Perempuan' ?>) •
          <strong><?= e($lansiaProfile['wilayah_rw']) ?></strong>
        </p>
        <div class="lc-row-wrap" style="padding-top:4px;">
          <span class="lc-badge lc-badge-info"><?= e($lansiaProfile['kategori_kemandirian']) ?></span>
          <?php if (!empty($lansiaProfile['kontak_darurat'])): ?>
            <span class="lc-badge lc-badge-neutral">Wali: <?= e($lansiaProfile['kontak_darurat']) ?></span>
          <?php endif; ?>
        </div>
      <?php else: ?>
        <h1 class="lc-display"><?= e($user['nama_lengkap']) ?></h1>
        <p class="lc-body">Akun Anda belum terhubung ke profil KMS Lansia. Silakan hubungi kader di Meja 1 atau melalui WhatsApp.</p>
      <?php endif; ?>
    </div>

    <div class="lc-row-wrap">
      <?php if ($user['role'] === 'pengelola'): ?>
        <a href="<?= e(app_url('modules/pemeriksaan/index.php')) ?>" class="lc-btn lc-btn-primary lc-btn-sm">
          <?= lc_icon('dashboard', 'lc-icon') ?>
          <span>Kembali ke Admin Kader</span>
        </a>
      <?php endif; ?>
      <a href="<?= e(app_url('chatbot.php')) ?>" class="lc-btn lc-btn-secondary lc-btn-sm">
        <?= lc_icon('smart_toy', 'lc-icon') ?>
        <span>Tanya Kader AI</span>
      </a>
      <a href="<?= e(app_url('logout.php')) ?>" class="lc-btn lc-btn-danger lc-btn-sm">
        <?= lc_icon('logout', 'lc-icon') ?>
        <span>Keluar</span>
      </a>
    </div>
  </div>
</section>

<!-- Ringkasan Pemeriksaan Terakhir -->
<?php if ($lansiaProfile): ?>
<section aria-labelledby="heading-latest-kms" class="lc-stack-sm">
  <div class="lc-row-between">
    <h2 id="heading-latest-kms" class="lc-h2">Hasil Pemeriksaan Terakhir</h2>
    <?php if ($latestRecord): ?>
      <span class="lc-label-sm">Diperiksa pada: <strong><?= e(format_tanggal_id($latestRecord['tanggal_periksa'])) ?></strong></span>
    <?php endif; ?>
  </div>

  <?php if ($latestRecord):
      $bpStatus = status_tekanan_darah((int) $latestRecord['tekanan_sistolik'], (int) $latestRecord['tekanan_diastolik']);
      $imtVal = $latestRecord['imt'] !== null ? (float) $latestRecord['imt'] : hitung_imt((float) $latestRecord['berat_badan_kg'], $latestRecord['tinggi_badan_cm'] !== null ? (float) $latestRecord['tinggi_badan_cm'] : null);
      $imtStatus = status_imt($imtVal);
      $gulaVal = $latestRecord['gula_darah_mgdl'] !== null ? (int) $latestRecord['gula_darah_mgdl'] : null;
      $gulaStatus = status_gula_darah($gulaVal);
      $rujukBadge = $latestRecord['status_rujukan'] === 'Rujuk Puskesmas' ? 'lc-badge-error' : ($latestRecord['status_rujukan'] === 'Pantau Kader' ? 'lc-badge-warning' : 'lc-badge-success');
  ?>
    <div class="lc-grid-4">
      <article class="lc-card">
        <span class="lc-label-sm" style="color:var(--lc-on-surface-variant);">Tekanan Darah</span>
        <p class="lc-display tabular-nums" style="font-size:1.75rem;"><?= (int) $latestRecord['tekanan_sistolik'] ?>/<?= (int) $latestRecord['tekanan_diastolik'] ?> <span style="font-size:1rem;font-weight:500;">mmHg</span></p>
        <span class="lc-badge lc-badge-<?= e($bpStatus['badge']) ?>" style="align-self:flex-start;"><?= e($bpStatus['label']) ?></span>
      </article>

      <article class="lc-card">
        <span class="lc-label-sm" style="color:var(--lc-on-surface-variant);">Berat Badan &amp; IMT</span>
        <p class="lc-display tabular-nums" style="font-size:1.75rem;"><?= number_format((float) $latestRecord['berat_badan_kg'], 1) ?> <span style="font-size:1rem;font-weight:500;">kg</span></p>
        <span class="lc-badge lc-badge-<?= e($imtStatus['badge']) ?>" style="align-self:flex-start;">
          <?= $imtVal !== null ? 'IMT ' . number_format($imtVal, 1) . ' • ' : '' ?><?= e($imtStatus['label']) ?>
        </span>
      </article>

      <article class="lc-card">
        <span class="lc-label-sm" style="color:var(--lc-on-surface-variant);">Gula Darah Sewaktu</span>
        <p class="lc-display tabular-nums" style="font-size:1.75rem;">
          <?= $gulaVal !== null ? $gulaVal . ' <span style="font-size:1rem;font-weight:500;">mg/dL</span>' : '-' ?>
        </p>
        <span class="lc-badge lc-badge-<?= e($gulaStatus['badge']) ?>" style="align-self:flex-start;"><?= e($gulaStatus['label']) ?></span>
      </article>

      <article class="lc-card">
        <span class="lc-label-sm" style="color:var(--lc-on-surface-variant);">Status Pemantauan</span>
        <p class="lc-h3"><?= e($latestRecord['kategori_barthel']) ?></p>
        <span class="lc-badge <?= $rujukBadge ?>" style="align-self:flex-start;">Rujukan: <?= e($latestRecord['status_rujukan']) ?></span>
      </article>
    </div>

    <?php if (!empty($latestRecord['catatan_kader'])): ?>
      <article class="lc-card lc-card-secondary">
        <h3 class="lc-h3">Catatan &amp; Saran Kader</h3>
        <p class="lc-body-lg" style="color:var(--lc-on-surface);"><?= e($latestRecord['catatan_kader']) ?></p>
        <p class="lc-label-sm" style="margin:0;">Dicatat oleh: <?= e($latestRecord['kader_nama'] ?? 'Kader Posyandu Bausasran') ?></p>
      </article>
    <?php endif; ?>
  <?php else: ?>
    <div class="lc-card lc-empty-state">
      <?= lc_icon('monitor_heart', 'lc-icon-lg') ?>
      <h3 class="lc-h3">Belum Ada Catatan Pemeriksaan</h3>
      <p class="lc-body">Hasil pemeriksaan pertama akan muncul di sini setelah kader menginput data pada hari buka Posyandu.</p>
    </div>
  <?php endif; ?>
</section>

<!-- Tabel Riwayat Pemeriksaan KMS Digital -->
<section aria-labelledby="heading-history-kms" class="lc-stack-sm">
  <h2 id="heading-history-kms" class="lc-h2">Riwayat Pemeriksaan KMS Digital</h2>

  <form method="get" action="<?= e(app_url('modules/warga/index.php')) ?>" class="lc-card lc-card-sm">
    <?php if ($user['role'] === 'pengelola' && $lansiaProfile): ?>
      <input type="hidden" name="lansia_id" value="<?= (int) $lansiaProfile['id'] ?>"/>
    <?php endif; ?>
    <div class="lc-grid-3" style="align-items:end;">
      <div class="lc-field">
        <label for="kms-q" class="lc-label">Cari Catatan / Tanggal</label>
        <input id="kms-q" type="text" name="q" value="<?= e($search) ?>" placeholder="Contoh: senam, 2026-12, rujukan..." class="lc-input"/>
      </div>
      <div class="lc-field">
        <label for="kms-rujukan" class="lc-label">Filter Status Rujukan</label>
        <select id="kms-rujukan" name="rujukan" class="lc-select">
          <option value="">Semua Status</option>
          <?php foreach (['Tidak Perlu', 'Pantau Kader', 'Rujuk Puskesmas'] as $opt): ?>
            <option value="<?= e($opt) ?>" <?= $filterRujukan === $opt ? 'selected' : '' ?>><?= e($opt) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="lc-row-wrap">
        <button type="submit" class="lc-btn lc-btn-primary lc-flex-1">Cari / Filter</button>
        <?php if ($search !== '' || $filterRujukan !== ''): ?>
          <a href="<?= e(app_url('modules/warga/index.php')) ?>" class="lc-btn lc-btn-outline">Reset</a>
        <?php endif; ?>
      </div>
    </div>
  </form>

  <div class="lc-table-card">
    <?php if (empty($records)): ?>
      <div class="lc-empty-state">
        <p class="lc-body">Belum ada riwayat pemeriksaan yang sesuai filter pencarian.</p>
      </div>
    <?php else: ?>
      <div class="lc-table-wrap">
        <table class="lc-table">
          <thead>
            <tr>
              <th>Tanggal</th>
              <th>Berat / IMT</th>
              <th>Tekanan Darah</th>
              <th>Gula Darah</th>
              <th>Status Rujukan</th>
              <th>Catatan Kader</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($records as $rec):
                $bpSt = status_tekanan_darah((int) $rec['tekanan_sistolik'], (int) $rec['tekanan_diastolik']);
                $rjBadge = $rec['status_rujukan'] === 'Rujuk Puskesmas' ? 'lc-badge-error' : ($rec['status_rujukan'] === 'Pantau Kader' ? 'lc-badge-warning' : 'lc-badge-success');
            ?>
              <tr>
                <td class="tabular-nums"><strong><?= e(format_tanggal_singkat_id($rec['tanggal_periksa'])) ?></strong></td>
                <td class="tabular-nums">
                  <?= number_format((float) $rec['berat_badan_kg'], 1) ?> kg
                  <?= $rec['imt'] !== null ? '<br/><span class="lc-label-sm">IMT: ' . number_format((float) $rec['imt'], 1) . '</span>' : '' ?>
                </td>
                <td class="tabular-nums">
                  <strong><?= (int) $rec['tekanan_sistolik'] ?>/<?= (int) $rec['tekanan_diastolik'] ?></strong> mmHg
                  <br/><span class="lc-badge lc-badge-<?= e($bpSt['badge']) ?>"><?= e($bpSt['label']) ?></span>
                </td>
                <td class="tabular-nums"><?= $rec['gula_darah_mgdl'] !== null ? (int) $rec['gula_darah_mgdl'] . ' mg/dL' : '-' ?></td>
                <td><span class="lc-badge <?= $rjBadge ?>"><?= e($rec['status_rujukan']) ?></span></td>
                <td><?= e($rec['catatan_kader'] ?: '-') ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <?= render_pagination($pager, 'modules/warga/index.php', array_filter([
          'q'         => $search,
          'rujukan'   => $filterRujukan,
          'lansia_id' => $user['role'] === 'pengelola' ? (string) $lansiaProfile['id'] : '',
      ])) ?>
    <?php endif; ?>
  </div>
</section>
<?php endif; ?>

<!-- Daftar Konfirmasi Kehadiran Posyandu -->
<section aria-labelledby="heading-hadir-warga" class="lc-card">
  <div class="lc-row-between">
    <h2 id="heading-hadir-warga" class="lc-h3">Konfirmasi Kehadiran Posyandu Saya</h2>
    <a href="<?= e(app_url('jadwal.php')) ?>" class="lc-link-inline">Lihat Jadwal</a>
  </div>
  <?php if (empty($riwayatHadir)): ?>
    <p class="lc-body">Belum ada konfirmasi hadir yang tercatat pada akun ini. Anda dapat mengonfirmasi kehadiran dari halaman Jadwal &amp; Kegiatan.</p>
  <?php else: ?>
    <div class="lc-stack-sm">
      <?php foreach ($riwayatHadir as $row): ?>
        <div class="lc-card lc-card-sm" style="flex-direction:row;flex-wrap:wrap;align-items:center;justify-content:space-between;background-color:var(--lc-surface);">
          <div class="lc-stack-xs">
            <strong><?= e($row['judul_kegiatan']) ?></strong>
            <span class="lc-label-sm"><?= e(format_tanggal_singkat_id($row['tanggal_kegiatan'])) ?> • <?= e(format_waktu_wib($row['jam_mulai'], $row['jam_selesai'])) ?> • <?= e($row['nama_lokasi']) ?></span>
            <?php if (!empty($row['catatan_non_medis'])): ?>
              <span class="lc-label-sm">Catatan: <?= e($row['catatan_non_medis']) ?></span>
            <?php endif; ?>
          </div>
          <div class="lc-row-wrap">
            <span class="lc-badge <?= $row['status_hadir'] === 'Batal' ? 'lc-badge-error' : 'lc-badge-success' ?>"><?= e($row['status_hadir']) ?></span>
            <?php if ($row['status_hadir'] === 'Terdaftar'): ?>
              <form method="post" action="<?= e(app_url('modules/warga/index.php')) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="batal_hadir"/>
                <input type="hidden" name="id" value="<?= (int) $row['id'] ?>"/>
                <button type="submit" class="lc-btn lc-btn-danger lc-btn-sm">Batalkan</button>
              </form>
            <?php endif; ?>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>

<?php require __DIR__ . '/../../includes/footer.php'; ?>
