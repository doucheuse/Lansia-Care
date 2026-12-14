<?php
/**
 * Pemantauan Log Pertanyaan Warga (Anonim UU PDP) & Tindak Lanjut Kader (Role: pengelola).
 */

require_once __DIR__ . '/../../includes/auth.php';
$adminUser = require_role('pengelola');
$pdo = get_db();

$allowedStatuses = ['Terjawab', 'Perlu Tindak Lanjut', 'Selesai Ditindaklanjuti'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf_or_abort();
    $op = $_POST['op'] ?? '';

    if ($op === 'mark_status') {
        $id = (int) ($_POST['id'] ?? 0);
        $status = in_array($_POST['follow_up_status'] ?? '', $allowedStatuses, true) ? $_POST['follow_up_status'] : 'Selesai Ditindaklanjuti';
        $stmt = $pdo->prepare('UPDATE question_logs SET follow_up_status = :st WHERE id = :id');
        $stmt->execute([':st' => $status, ':id' => $id]);
        set_flash('success', 'Status tindak lanjut pertanyaan diperbarui.');
        redirect('modules/log_pertanyaan/index.php');
    }

    if ($op === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        $stmt = $pdo->prepare('DELETE FROM question_logs WHERE id = :id');
        $stmt->execute([':id' => $id]);
        set_flash('success', 'Log pertanyaan berhasil dihapus.');
        redirect('modules/log_pertanyaan/index.php');
    }
}

$search = trim((string) ($_GET['q'] ?? ''));
$filterStatus = trim((string) ($_GET['status'] ?? ''));
$page = max(1, (int) ($_GET['page'] ?? 1));

$where = ['1=1'];
$params = [];
if ($search !== '') {
    $where[] = '(question_text LIKE :q1 OR bot_response LIKE :q2 OR matched_km_code LIKE :q3)';
    $params[':q1'] = '%' . $search . '%';
    $params[':q2'] = '%' . $search . '%';
    $params[':q3'] = '%' . $search . '%';
}
if (in_array($filterStatus, $allowedStatuses, true)) {
    $where[] = 'follow_up_status = :st';
    $params[':st'] = $filterStatus;
}

$whereSql = implode(' AND ', $where);
$stmtCount = $pdo->prepare("SELECT COUNT(*) FROM question_logs WHERE {$whereSql}");
$stmtCount->execute($params);
$pager = paginate_params((int) $stmtCount->fetchColumn(), 8, $page);

$stmtList = $pdo->prepare("SELECT * FROM question_logs WHERE {$whereSql} ORDER BY created_at DESC LIMIT :lim OFFSET :off");
foreach ($params as $k => $v) $stmtList->bindValue($k, $v);
$stmtList->bindValue(':lim', $pager['per_page'], PDO::PARAM_INT);
$stmtList->bindValue(':off', $pager['offset'], PDO::PARAM_INT);
$stmtList->execute();
$logs = $stmtList->fetchAll();

$pageTitle = 'Log Pertanyaan Warga';
$activeMenu = 'logs';
require __DIR__ . '/../../includes/admin_sidebar.php';
?>

<header class="lc-stack-xs">
  <h1 class="lc-display">Log Pertanyaan Warga (Anonim UU PDP)</h1>
  <p class="lc-body-lg">Pantau pertanyaan masuk (teks/suara), rujukan KM, serta eskalasi WhatsApp tanpa menyimpan identitas pribadi.</p>
</header>

<section class="lc-card lc-card-sm">
  <form method="get" action="<?= e(app_url('modules/log_pertanyaan/index.php')) ?>" class="lc-grid-3" style="align-items:end;">
    <div class="lc-field">
      <label for="log-q" class="lc-label">Cari Isi Pertanyaan / Kode KM</label>
      <input id="log-q" type="text" name="q" value="<?= e($search) ?>" placeholder="Cari kata kunci..." class="lc-input"/>
    </div>
    <div class="lc-field">
      <label for="log-st" class="lc-label">Filter Tindak Lanjut</label>
      <select id="log-st" name="status" class="lc-select">
        <option value="">Semua Status</option>
        <?php foreach ($allowedStatuses as $st): ?>
          <option value="<?= e($st) ?>" <?= $filterStatus === $st ? 'selected' : '' ?>><?= e($st) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="lc-row-wrap">
      <button type="submit" class="lc-btn lc-btn-primary lc-flex-1">Cari / Filter</button>
      <?php if ($search !== '' || $filterStatus !== ''): ?>
        <a href="<?= e(app_url('modules/log_pertanyaan/index.php')) ?>" class="lc-btn lc-btn-outline">Reset</a>
      <?php endif; ?>
    </div>
  </form>
</section>

<section class="lc-table-card">
  <?php if (empty($logs)): ?>
    <div class="lc-empty-state"><p class="lc-body">Belum ada log pertanyaan yang sesuai filter.</p></div>
  <?php else: ?>
    <div class="lc-table-wrap">
      <table class="lc-table">
        <thead>
          <tr>
            <th>Waktu</th>
            <th>Pertanyaan Warga</th>
            <th>Rujukan &amp; Eskalasi</th>
            <th>Status</th>
            <th>Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($logs as $lg):
              $stCls = $lg['follow_up_status'] === 'Perlu Tindak Lanjut' ? 'lc-badge-warning' : 'lc-badge-success';
          ?>
            <tr>
              <td class="tabular-nums"><?= e(date('d M Y H:i', strtotime($lg['created_at']))) ?></td>
              <td>
                <strong><?= e($lg['question_text']) ?></strong><br/>
                <span class="lc-label-sm">Mode: <?= e($lg['input_mode']) ?></span>
              </td>
              <td>
                <?php if ($lg['matched_km_code']): ?>
                  <span class="lc-badge lc-badge-success"><?= e($lg['matched_km_code']) ?></span>
                <?php elseif ($lg['is_medical_guardrail']): ?>
                  <span class="lc-badge lc-badge-warning">Guardrail Medis</span>
                <?php else: ?>
                  <span class="lc-badge lc-badge-error">Belum Cocok KB</span>
                <?php endif; ?>
                <?php if ($lg['escalated_to_wa']): ?>
                  <span class="lc-badge lc-badge-info">Eskalasi WA</span>
                <?php endif; ?>
              </td>
              <td><span class="lc-badge <?= $stCls ?>"><?= e($lg['follow_up_status']) ?></span></td>
              <td>
                <div class="lc-row-wrap">
                  <?php if ($lg['follow_up_status'] === 'Perlu Tindak Lanjut'): ?>
                    <a href="<?= e(app_url('modules/knowledge/index.php?action=new&from_log=' . (int) $lg['id'])) ?>" class="lc-btn lc-btn-primary lc-btn-sm">Buat KM</a>
                  <?php endif; ?>
                  <form method="post" action="<?= e(app_url('modules/log_pertanyaan/index.php')) ?>" class="lc-row-wrap">
                    <?= csrf_field() ?>
                    <input type="hidden" name="op" value="mark_status"/>
                    <input type="hidden" name="id" value="<?= (int) $lg['id'] ?>"/>
                    <select name="follow_up_status" aria-label="Ubah status" class="lc-select" style="width:auto;min-height:44px;">
                      <?php foreach ($allowedStatuses as $st): ?>
                        <option value="<?= e($st) ?>" <?= $lg['follow_up_status'] === $st ? 'selected' : '' ?>><?= e($st) ?></option>
                      <?php endforeach; ?>
                    </select>
                    <button type="submit" class="lc-btn lc-btn-secondary lc-btn-sm">Simpan</button>
                  </form>
                  <form method="post" action="<?= e(app_url('modules/log_pertanyaan/index.php')) ?>" onsubmit="return confirm('Hapus log pertanyaan ini?');">
                    <?= csrf_field() ?>
                    <input type="hidden" name="op" value="delete"/>
                    <input type="hidden" name="id" value="<?= (int) $lg['id'] ?>"/>
                    <button type="submit" class="lc-btn lc-btn-danger lc-btn-sm">Hapus</button>
                  </form>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?= render_pagination($pager, 'modules/log_pertanyaan/index.php', array_filter(['q' => $search, 'status' => $filterStatus])) ?>
  <?php endif; ?>
</section>

<?php require __DIR__ . '/../../includes/admin_layout_end.php'; ?>
