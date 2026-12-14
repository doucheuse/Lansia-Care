<?php
/**
 * Manajemen Basis Pengetahuan AI (KM-01 s.d. KM-XX) — CRUD, Search, Filter, Pagination (Role: pengelola).
 * Aturan PRD FR-08: Hanya entri berstatus 'Disetujui' yang menjadi rujukan Asisten AI publik.
 */

require_once __DIR__ . '/../../includes/auth.php';
$adminUser = require_role('pengelola');
$pdo = get_db();

$allowedTypes = ['Explicit', 'Tacit', 'Campuran'];
$allowedStatuses = ['Disetujui', 'Cek ulang'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf_or_abort();
    $op = $_POST['op'] ?? '';

    if ($op === 'toggle_status') {
        $id = (int) ($_POST['id'] ?? 0);
        $newStatus = in_array($_POST['new_status'] ?? '', $allowedStatuses, true) ? $_POST['new_status'] : 'Cek ulang';
        $stmt = $pdo->prepare('UPDATE posyandu_knowledge SET validation_status = :st, updated_by = :ub, updated_at = CURDATE() WHERE id = :id');
        $stmt->execute([':st' => $newStatus, ':ub' => $adminUser['id'], ':id' => $id]);
        set_flash('success', 'Status basis pengetahuan diubah menjadi "' . $newStatus . '".');
        redirect('modules/knowledge/index.php');
    }

    if ($op === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        $stmt = $pdo->prepare('DELETE FROM posyandu_knowledge WHERE id = :id');
        $stmt->execute([':id' => $id]);
        set_flash('success', 'Entri basis pengetahuan berhasil dihapus.');
        redirect('modules/knowledge/index.php');
    }

    if ($op === 'save') {
        $id = (int) ($_POST['id'] ?? 0);
        $kmCode = strtoupper(trim((string) ($_POST['km_code'] ?? '')));
        $title = trim((string) ($_POST['title'] ?? ''));
        $category = trim((string) ($_POST['category'] ?? ''));
        $subcategory = trim((string) ($_POST['subcategory'] ?? ''));
        $keywords = trim((string) ($_POST['keywords'] ?? ''));
        $content = trim((string) ($_POST['content'] ?? ''));
        $extraNote = trim((string) ($_POST['extra_note'] ?? ''));
        $knowledgeType = in_array($_POST['knowledge_type'] ?? '', $allowedTypes, true) ? $_POST['knowledge_type'] : 'Explicit';
        $ownerSource = trim((string) ($_POST['owner_source'] ?? ''));
        $targetAudience = trim((string) ($_POST['target_audience'] ?? 'Lansia,Wali'));
        $validationStatus = in_array($_POST['validation_status'] ?? '', $allowedStatuses, true) ? $_POST['validation_status'] : 'Cek ulang';
        $isQuickPrompt = isset($_POST['is_quick_prompt']) ? 1 : 0;
        $quickPromptLabel = trim((string) ($_POST['quick_prompt_label'] ?? ''));
        $fromLogId = (int) ($_POST['from_log_id'] ?? 0);

        $errors = [];
        if ($kmCode === '' || !preg_match('/^KM-[A-Z0-9]{1,10}$/', $kmCode)) {
            $errors[] = 'Kode KM wajib diisi dengan format seperti KM-01 atau KM-11.';
        }
        if ($title === '' || $category === '' || $keywords === '' || $content === '' || $ownerSource === '') {
            $errors[] = 'Judul, Kategori, Kata Kunci, Isi Informasi, dan Sumber wajib diisi.';
        }

        $stmtDup = $pdo->prepare('SELECT id FROM posyandu_knowledge WHERE km_code = :code AND id != :id LIMIT 1');
        $stmtDup->execute([':code' => $kmCode, ':id' => $id]);
        if ($stmtDup->fetch()) {
            $errors[] = 'Kode ' . $kmCode . ' sudah digunakan oleh entri lain.';
        }

        if (!empty($errors)) {
            set_flash('error', implode(' ', $errors));
            redirect($id > 0 ? 'modules/knowledge/index.php?action=edit&id=' . $id : 'modules/knowledge/index.php?action=new');
        }

        if ($id > 0) {
            $stmt = $pdo->prepare(
                'UPDATE posyandu_knowledge
                 SET km_code = :code, title = :title, category = :cat, subcategory = :sub,
                     keywords = :kw, content = :content, extra_note = :note,
                     knowledge_type = :ktype, owner_source = :owner, target_audience = :aud,
                     validation_status = :status, is_quick_prompt = :qp, quick_prompt_label = :qpl,
                     updated_by = :ub, updated_at = CURDATE()
                 WHERE id = :id'
            );
            $stmt->execute([
                ':code' => $kmCode, ':title' => $title, ':cat' => $category, ':sub' => $subcategory,
                ':kw' => $keywords, ':content' => $content, ':note' => $extraNote !== '' ? $extraNote : null,
                ':ktype' => $knowledgeType, ':owner' => $ownerSource, ':aud' => $targetAudience ?: 'Lansia,Wali',
                ':status' => $validationStatus, ':qp' => $isQuickPrompt,
                ':qpl' => $quickPromptLabel !== '' ? $quickPromptLabel : null,
                ':ub' => $adminUser['id'], ':id' => $id,
            ]);
            set_flash('success', 'Dokumen ' . $kmCode . ' berhasil diperbarui.');
        } else {
            $stmt = $pdo->prepare(
                'INSERT INTO posyandu_knowledge
                 (km_code, title, category, subcategory, keywords, content, extra_note, knowledge_type, owner_source, target_audience, validation_status, is_quick_prompt, quick_prompt_label, updated_by, updated_at)
                 VALUES
                 (:code, :title, :cat, :sub, :kw, :content, :note, :ktype, :owner, :aud, :status, :qp, :qpl, :ub, CURDATE())'
            );
            $stmt->execute([
                ':code' => $kmCode, ':title' => $title, ':cat' => $category, ':sub' => $subcategory,
                ':kw' => $keywords, ':content' => $content, ':note' => $extraNote !== '' ? $extraNote : null,
                ':ktype' => $knowledgeType, ':owner' => $ownerSource, ':aud' => $targetAudience ?: 'Lansia,Wali',
                ':status' => $validationStatus, ':qp' => $isQuickPrompt,
                ':qpl' => $quickPromptLabel !== '' ? $quickPromptLabel : null,
                ':ub' => $adminUser['id'],
            ]);
            if ($fromLogId > 0) {
                $stmtLog = $pdo->prepare("UPDATE question_logs SET follow_up_status = 'Selesai Ditindaklanjuti', matched_km_code = :km WHERE id = :lid");
                $stmtLog->execute([':km' => $kmCode, ':lid' => $fromLogId]);
            }
            set_flash('success', 'Dokumen ' . $kmCode . ' berhasil ditambahkan.');
        }
        redirect('modules/knowledge/index.php');
    }
}

$action = $_GET['action'] ?? 'list';
$editRow = null;
$prefillQuestion = '';
$fromLogId = (int) ($_GET['from_log'] ?? 0);

if ($action === 'edit') {
    $stmt = $pdo->prepare('SELECT * FROM posyandu_knowledge WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => (int) ($_GET['id'] ?? 0)]);
    $editRow = $stmt->fetch();
} elseif ($action === 'new' && $fromLogId > 0) {
    $stmt = $pdo->prepare('SELECT question_text FROM question_logs WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => $fromLogId]);
    $prefillQuestion = (string) ($stmt->fetchColumn() ?: '');
}

$search = trim((string) ($_GET['q'] ?? ''));
$filterStatus = trim((string) ($_GET['status'] ?? ''));
$filterCat = trim((string) ($_GET['cat'] ?? ''));
$page = max(1, (int) ($_GET['page'] ?? 1));

$where = ['1=1'];
$params = [];
if ($search !== '') {
    $where[] = '(km_code LIKE :q1 OR title LIKE :q2 OR keywords LIKE :q3 OR content LIKE :q4)';
    $params[':q1'] = '%' . $search . '%';
    $params[':q2'] = '%' . $search . '%';
    $params[':q3'] = '%' . $search . '%';
    $params[':q4'] = '%' . $search . '%';
}
if (in_array($filterStatus, $allowedStatuses, true)) {
    $where[] = 'validation_status = :st';
    $params[':st'] = $filterStatus;
}
if ($filterCat !== '') {
    $where[] = 'category = :cat';
    $params[':cat'] = $filterCat;
}

$whereSql = implode(' AND ', $where);
$stmtC = $pdo->prepare("SELECT COUNT(*) FROM posyandu_knowledge WHERE {$whereSql}");
$stmtC->execute($params);
$pager = paginate_params((int) $stmtC->fetchColumn(), 8, $page);

$stmtList = $pdo->prepare("SELECT * FROM posyandu_knowledge WHERE {$whereSql} ORDER BY km_code ASC LIMIT :lim OFFSET :off");
foreach ($params as $k => $v) $stmtList->bindValue($k, $v);
$stmtList->bindValue(':lim', $pager['per_page'], PDO::PARAM_INT);
$stmtList->bindValue(':off', $pager['offset'], PDO::PARAM_INT);
$stmtList->execute();
$rows = $stmtList->fetchAll();

$categories = $pdo->query('SELECT DISTINCT category FROM posyandu_knowledge ORDER BY category ASC')->fetchAll(PDO::FETCH_COLUMN);

$pageTitle = 'Basis Pengetahuan AI (KM)';
$activeMenu = 'knowledge';
require __DIR__ . '/../../includes/admin_sidebar.php';
?>

<header class="lc-row-between" style="align-items:flex-end;">
  <div class="lc-stack-xs">
    <h1 class="lc-display">Basis Pengetahuan AI (KM)</h1>
    <p class="lc-body-lg">Hanya topik berstatus <strong>Disetujui</strong> yang dirujuk oleh Asisten AI Tanya Kader.</p>
  </div>
  <a href="<?= e(app_url('modules/knowledge/index.php?action=new')) ?>" class="lc-btn lc-btn-primary lc-btn-sm">
    <?= lc_icon('add', 'lc-icon') ?>
    <span>Tambah Topik KM</span>
  </a>
</header>

<?php if ($action === 'new' || $editRow): ?>
  <section class="lc-card">
    <div class="lc-row-between">
      <h2 class="lc-h2"><?= $editRow ? 'Ubah Topik ' . e($editRow['km_code']) : 'Tambah Topik Pengetahuan Baru' ?></h2>
      <a href="<?= e(app_url('modules/knowledge/index.php')) ?>" class="lc-btn lc-btn-outline lc-btn-sm">Batal</a>
    </div>

    <form method="post" action="<?= e(app_url('modules/knowledge/index.php')) ?>" class="lc-stack-md">
      <?= csrf_field() ?>
      <input type="hidden" name="op" value="save"/>
      <input type="hidden" name="id" value="<?= (int) ($editRow['id'] ?? 0) ?>"/>
      <input type="hidden" name="from_log_id" value="<?= (int) $fromLogId ?>"/>

      <div class="lc-grid-3">
        <div class="lc-field">
          <label for="km-code" class="lc-label">Kode KM *</label>
          <input id="km-code" type="text" name="km_code" required value="<?= e($editRow['km_code'] ?? '') ?>" placeholder="Contoh: KM-11" class="lc-input"/>
        </div>
        <div class="lc-field" style="grid-column:span 2;">
          <label for="km-title" class="lc-label">Judul Topik *</label>
          <input id="km-title" type="text" name="title" required value="<?= e($editRow['title'] ?? $prefillQuestion) ?>" class="lc-input"/>
        </div>
      </div>

      <div class="lc-grid-3">
        <div class="lc-field">
          <label for="km-cat" class="lc-label">Kategori *</label>
          <input id="km-cat" type="text" name="category" required value="<?= e($editRow['category'] ?? '') ?>" placeholder="Contoh: Layanan Pemeriksaan" class="lc-input"/>
        </div>
        <div class="lc-field">
          <label for="km-sub" class="lc-label">Subkategori</label>
          <input id="km-sub" type="text" name="subcategory" value="<?= e($editRow['subcategory'] ?? '') ?>" class="lc-input"/>
        </div>
        <div class="lc-field">
          <label for="km-status" class="lc-label">Status Publikasi</label>
          <select id="km-status" name="validation_status" class="lc-select">
            <?php foreach ($allowedStatuses as $st): ?>
              <option value="<?= e($st) ?>" <?= ($editRow['validation_status'] ?? 'Disetujui') === $st ? 'selected' : '' ?>>
                <?= $st === 'Disetujui' ? 'Disetujui (Published)' : 'Cek ulang (Draft)' ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <div class="lc-field">
        <label for="km-kw" class="lc-label">Kata Kunci Pencocokan (pisahkan koma) *</label>
        <input id="km-kw" type="text" name="keywords" required value="<?= e($editRow['keywords'] ?? '') ?>" placeholder="Contoh: jadwal,kapan,balai rw,gula darah" class="lc-input"/>
      </div>

      <div class="lc-field">
        <label for="km-content" class="lc-label">Isi Pengetahuan Resmi *</label>
        <textarea id="km-content" name="content" required class="lc-textarea" style="min-height:130px;"><?= e($editRow['content'] ?? '') ?></textarea>
      </div>

      <div class="lc-grid-2-tight">
        <div class="lc-field">
          <label for="km-note" class="lc-label">Catatan Tambahan (Opsional)</label>
          <input id="km-note" type="text" name="extra_note" value="<?= e($editRow['extra_note'] ?? '') ?>" class="lc-input"/>
        </div>
        <div class="lc-field">
          <label for="km-owner" class="lc-label">Sumber / Penanggung Jawab *</label>
          <input id="km-owner" type="text" name="owner_source" required value="<?= e($editRow['owner_source'] ?? 'Kader Posyandu Bausasran') ?>" class="lc-input"/>
        </div>
      </div>

      <div class="lc-grid-3" style="align-items:center;">
        <div class="lc-field">
          <label for="km-type" class="lc-label">Jenis Pengetahuan</label>
          <select id="km-type" name="knowledge_type" class="lc-select">
            <?php foreach ($allowedTypes as $kt): ?>
              <option value="<?= e($kt) ?>" <?= ($editRow['knowledge_type'] ?? 'Explicit') === $kt ? 'selected' : '' ?>><?= e($kt) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <label class="lc-checklist-item">
          <input type="checkbox" name="is_quick_prompt" value="1" <?= !empty($editRow['is_quick_prompt']) ? 'checked' : '' ?>/>
          <span class="lc-label">Tampilkan di Pertanyaan Cepat</span>
        </label>
        <div class="lc-field">
          <label for="km-qpl" class="lc-label">Label Pertanyaan Cepat</label>
          <input id="km-qpl" type="text" name="quick_prompt_label" value="<?= e($editRow['quick_prompt_label'] ?? '') ?>" placeholder="Contoh: Kapan jadwal bulan ini?" class="lc-input"/>
        </div>
      </div>

      <div class="lc-row-wrap">
        <button type="submit" class="lc-btn lc-btn-primary">Simpan Topik Pengetahuan</button>
        <a href="<?= e(app_url('modules/knowledge/index.php')) ?>" class="lc-btn lc-btn-outline">Batal</a>
      </div>
    </form>
  </section>
<?php endif; ?>

<section class="lc-card lc-card-sm">
  <form method="get" action="<?= e(app_url('modules/knowledge/index.php')) ?>" class="lc-grid-4" style="align-items:end;">
    <div class="lc-field">
      <label for="kb-q" class="lc-label">Cari Kode / Judul / Kata Kunci</label>
      <input id="kb-q" type="text" name="q" value="<?= e($search) ?>" placeholder="Contoh: KM-02, puasa, gizi..." class="lc-input"/>
    </div>
    <div class="lc-field">
      <label for="kb-st" class="lc-label">Status Validasi</label>
      <select id="kb-st" name="status" class="lc-select">
        <option value="">Semua Status</option>
        <option value="Disetujui" <?= $filterStatus === 'Disetujui' ? 'selected' : '' ?>>Disetujui (Published)</option>
        <option value="Cek ulang" <?= $filterStatus === 'Cek ulang' ? 'selected' : '' ?>>Cek ulang (Draft)</option>
      </select>
    </div>
    <div class="lc-field">
      <label for="kb-cat" class="lc-label">Kategori</label>
      <select id="kb-cat" name="cat" class="lc-select">
        <option value="">Semua Kategori</option>
        <?php foreach ($categories as $cat): ?>
          <option value="<?= e($cat) ?>" <?= $filterCat === $cat ? 'selected' : '' ?>><?= e($cat) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="lc-row-wrap">
      <button type="submit" class="lc-btn lc-btn-primary lc-flex-1">Filter</button>
      <?php if ($search !== '' || $filterStatus !== '' || $filterCat !== ''): ?>
        <a href="<?= e(app_url('modules/knowledge/index.php')) ?>" class="lc-btn lc-btn-outline">Reset</a>
      <?php endif; ?>
    </div>
  </form>
</section>

<section class="lc-table-card">
  <?php if (empty($rows)): ?>
    <div class="lc-empty-state"><p class="lc-body">Tidak ada topik basis pengetahuan yang sesuai filter.</p></div>
  <?php else: ?>
    <div class="lc-table-wrap">
      <table class="lc-table">
        <thead>
          <tr>
            <th>Kode</th>
            <th>Judul &amp; Kategori</th>
            <th>Status AI</th>
            <th>Diperbarui</th>
            <th>Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($rows as $row):
              $isApproved = $row['validation_status'] === 'Disetujui';
              $nextSt = $isApproved ? 'Cek ulang' : 'Disetujui';
          ?>
            <tr>
              <td class="lc-mono"><strong><?= e($row['km_code']) ?></strong></td>
              <td>
                <strong><?= e($row['title']) ?></strong><br/>
                <span class="lc-label-sm"><?= e($row['category']) ?> • <?= e($row['knowledge_type']) ?></span>
              </td>
              <td>
                <span class="lc-badge <?= $isApproved ? 'lc-badge-success' : 'lc-badge-warning' ?>">
                  <?= $isApproved ? 'Disetujui (Published)' : 'Cek ulang (Draft)' ?>
                </span>
              </td>
              <td class="tabular-nums"><?= e(format_tanggal_singkat_id($row['updated_at'])) ?></td>
              <td>
                <div class="lc-row-wrap">
                  <form method="post" action="<?= e(app_url('modules/knowledge/index.php')) ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="op" value="toggle_status"/>
                    <input type="hidden" name="id" value="<?= (int) $row['id'] ?>"/>
                    <input type="hidden" name="new_status" value="<?= e($nextSt) ?>"/>
                    <button type="submit" class="lc-btn lc-btn-outline lc-btn-sm">
                      <?= $isApproved ? 'Jadikan Draf' : 'Setujui' ?>
                    </button>
                  </form>
                  <a href="<?= e(app_url('modules/knowledge/index.php?action=edit&id=' . (int) $row['id'])) ?>" class="lc-btn lc-btn-secondary lc-btn-sm">Ubah</a>
                  <form method="post" action="<?= e(app_url('modules/knowledge/index.php')) ?>" onsubmit="return confirm('Hapus topik <?= e($row['km_code']) ?>?');">
                    <?= csrf_field() ?>
                    <input type="hidden" name="op" value="delete"/>
                    <input type="hidden" name="id" value="<?= (int) $row['id'] ?>"/>
                    <button type="submit" class="lc-btn lc-btn-danger lc-btn-sm">Hapus</button>
                  </form>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?= render_pagination($pager, 'modules/knowledge/index.php', array_filter(['q' => $search, 'status' => $filterStatus, 'cat' => $filterCat])) ?>
  <?php endif; ?>
</section>

<?php require __DIR__ . '/../../includes/admin_layout_end.php'; ?>
