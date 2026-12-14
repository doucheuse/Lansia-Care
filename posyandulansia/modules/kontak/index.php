<?php
/**
 * Manajemen Kontak Kader Posyandu, Faskes, Darurat, & Kalurahan (Role: pengelola).
 */

require_once __DIR__ . '/../../includes/auth.php';
$adminUser = require_role('pengelola');
$pdo = get_db();

$allowedCategories = ['kader', 'faskes', 'darurat', 'kelurahan'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf_or_abort();
    $op = $_POST['op'] ?? '';

    if ($op === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        $stmt = $pdo->prepare('DELETE FROM kontak_layanan WHERE id = :id');
        $stmt->execute([':id' => $id]);
        set_flash('success', 'Kontak layanan berhasil dihapus.');
        redirect('modules/kontak/index.php');
    }

    if ($op === 'save') {
        $id = (int) ($_POST['id'] ?? 0);
        $kategori = in_array($_POST['kategori'] ?? '', $allowedCategories, true) ? $_POST['kategori'] : 'kader';
        $nama = trim((string) ($_POST['nama_kontak'] ?? ''));
        $peran = trim((string) ($_POST['peran_atau_subjudul'] ?? ''));
        $rw = trim((string) ($_POST['wilayah_rw'] ?? ''));
        $telepon = trim((string) ($_POST['telepon'] ?? ''));
        $wa = trim((string) ($_POST['whatsapp'] ?? ''));
        $pesanWa = trim((string) ($_POST['pesan_wa_default'] ?? ''));
        $alamat = trim((string) ($_POST['alamat'] ?? ''));
        $jam = trim((string) ($_POST['jam_layanan'] ?? ''));
        $maps = trim((string) ($_POST['maps_url'] ?? ''));
        $urutan = max(1, (int) ($_POST['urutan'] ?? 1));
        $isActive = isset($_POST['is_active']) ? 1 : 0;

        if ($nama === '' || $peran === '' || $telepon === '') {
            set_flash('error', 'Nama kontak, peran/subjudul, dan nomor telepon wajib diisi.');
            redirect($id > 0 ? 'modules/kontak/index.php?action=edit&id=' . $id : 'modules/kontak/index.php?action=new');
        }

        if ($id > 0) {
            $stmt = $pdo->prepare(
                'UPDATE kontak_layanan
                 SET kategori = :kat, nama_kontak = :nama, peran_atau_subjudul = :peran, wilayah_rw = :rw,
                     telepon = :telp, whatsapp = :wa, pesan_wa_default = :pwa, alamat = :alm,
                     jam_layanan = :jam, maps_url = :maps, is_active = :act, urutan = :ur
                 WHERE id = :id'
            );
            $stmt->execute([
                ':kat' => $kategori, ':nama' => $nama, ':peran' => $peran, ':rw' => $rw !== '' ? $rw : null,
                ':telp' => $telepon, ':wa' => $wa !== '' ? $wa : null, ':pwa' => $pesanWa !== '' ? $pesanWa : null,
                ':alm' => $alamat !== '' ? $alamat : null, ':jam' => $jam !== '' ? $jam : null,
                ':maps' => $maps !== '' ? $maps : null, ':act' => $isActive, ':ur' => $urutan, ':id' => $id,
            ]);
            set_flash('success', 'Data kontak layanan berhasil diperbarui.');
        } else {
            $stmt = $pdo->prepare(
                'INSERT INTO kontak_layanan
                 (kategori, nama_kontak, peran_atau_subjudul, wilayah_rw, telepon, whatsapp, pesan_wa_default, alamat, jam_layanan, maps_url, is_active, urutan)
                 VALUES
                 (:kat, :nama, :peran, :rw, :telp, :wa, :pwa, :alm, :jam, :maps, :act, :ur)'
            );
            $stmt->execute([
                ':kat' => $kategori, ':nama' => $nama, ':peran' => $peran, ':rw' => $rw !== '' ? $rw : null,
                ':telp' => $telepon, ':wa' => $wa !== '' ? $wa : null, ':pwa' => $pesanWa !== '' ? $pesanWa : null,
                ':alm' => $alamat !== '' ? $alamat : null, ':jam' => $jam !== '' ? $jam : null,
                ':maps' => $maps !== '' ? $maps : null, ':act' => $isActive, ':ur' => $urutan,
            ]);
            set_flash('success', 'Kontak layanan baru berhasil ditambahkan.');
        }
        redirect('modules/kontak/index.php');
    }
}

$action = $_GET['action'] ?? 'list';
$editRow = null;
if ($action === 'edit') {
    $stmt = $pdo->prepare('SELECT * FROM kontak_layanan WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => (int) ($_GET['id'] ?? 0)]);
    $editRow = $stmt->fetch();
}

$search = trim((string) ($_GET['q'] ?? ''));
$filterKat = trim((string) ($_GET['kat'] ?? ''));
$page = max(1, (int) ($_GET['page'] ?? 1));

$where = ['1=1'];
$params = [];
if ($search !== '') {
    $where[] = '(nama_kontak LIKE :q1 OR wilayah_rw LIKE :q2 OR telepon LIKE :q3)';
    $params[':q1'] = '%' . $search . '%';
    $params[':q2'] = '%' . $search . '%';
    $params[':q3'] = '%' . $search . '%';
}
if (in_array($filterKat, $allowedCategories, true)) {
    $where[] = 'kategori = :kat';
    $params[':kat'] = $filterKat;
}

$whereSql = implode(' AND ', $where);
$stmtC = $pdo->prepare("SELECT COUNT(*) FROM kontak_layanan WHERE {$whereSql}");
$stmtC->execute($params);
$pager = paginate_params((int) $stmtC->fetchColumn(), 10, $page);

$stmtList = $pdo->prepare("SELECT * FROM kontak_layanan WHERE {$whereSql} ORDER BY urutan ASC, id ASC LIMIT :lim OFFSET :off");
foreach ($params as $k => $v) $stmtList->bindValue($k, $v);
$stmtList->bindValue(':lim', $pager['per_page'], PDO::PARAM_INT);
$stmtList->bindValue(':off', $pager['offset'], PDO::PARAM_INT);
$stmtList->execute();
$contacts = $stmtList->fetchAll();

$pageTitle = 'Kontak Kader & Faskes';
$activeMenu = 'kontak';
require __DIR__ . '/../../includes/admin_sidebar.php';
?>

<header class="lc-row-between" style="align-items:flex-end;">
  <div class="lc-stack-xs">
    <h1 class="lc-display">Kontak Kader, Faskes &amp; Darurat</h1>
    <p class="lc-body-lg">Nomor WhatsApp kader urutan pertama menjadi tujuan utama tombol eskalasi Asisten AI.</p>
  </div>
  <a href="<?= e(app_url('modules/kontak/index.php?action=new')) ?>" class="lc-btn lc-btn-primary lc-btn-sm">
    <?= lc_icon('add', 'lc-icon') ?>
    <span>Tambah Kontak</span>
  </a>
</header>

<?php if ($action === 'new' || $editRow): ?>
  <section class="lc-card">
    <div class="lc-row-between">
      <h2 class="lc-h2"><?= $editRow ? 'Ubah Kontak Layanan' : 'Tambah Kontak Layanan Baru' ?></h2>
      <a href="<?= e(app_url('modules/kontak/index.php')) ?>" class="lc-btn lc-btn-outline lc-btn-sm">Batal</a>
    </div>
    <form method="post" action="<?= e(app_url('modules/kontak/index.php')) ?>" class="lc-stack-md">
      <?= csrf_field() ?>
      <input type="hidden" name="op" value="save"/>
      <input type="hidden" name="id" value="<?= (int) ($editRow['id'] ?? 0) ?>"/>

      <div class="lc-grid-3">
        <div class="lc-field">
          <label for="kt-kat" class="lc-label">Kategori</label>
          <select id="kt-kat" name="kategori" class="lc-select">
            <?php foreach ($allowedCategories as $kat): ?>
              <option value="<?= e($kat) ?>" <?= ($editRow['kategori'] ?? 'kader') === $kat ? 'selected' : '' ?>><?= e(strtoupper($kat)) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="lc-field">
          <label for="kt-nama" class="lc-label">Nama Kontak *</label>
          <input id="kt-nama" type="text" name="nama_kontak" required value="<?= e($editRow['nama_kontak'] ?? '') ?>" class="lc-input"/>
        </div>
        <div class="lc-field">
          <label for="kt-peran" class="lc-label">Peran / Subjudul *</label>
          <input id="kt-peran" type="text" name="peran_atau_subjudul" required value="<?= e($editRow['peran_atau_subjudul'] ?? '') ?>" class="lc-input"/>
        </div>
      </div>

      <div class="lc-grid-4">
        <div class="lc-field">
          <label for="kt-rw" class="lc-label">Wilayah RW</label>
          <input id="kt-rw" type="text" name="wilayah_rw" value="<?= e($editRow['wilayah_rw'] ?? '') ?>" class="lc-input"/>
        </div>
        <div class="lc-field">
          <label for="kt-telp" class="lc-label">Nomor Telepon *</label>
          <input id="kt-telp" type="text" name="telepon" required value="<?= e($editRow['telepon'] ?? '') ?>" class="lc-input"/>
        </div>
        <div class="lc-field">
          <label for="kt-wa" class="lc-label">WhatsApp (628xxx)</label>
          <input id="kt-wa" type="text" name="whatsapp" value="<?= e($editRow['whatsapp'] ?? '') ?>" class="lc-input"/>
        </div>
        <div class="lc-field">
          <label for="kt-ur" class="lc-label">Urutan Tampil</label>
          <input id="kt-ur" type="number" min="1" name="urutan" value="<?= e((string) ($editRow['urutan'] ?? '1')) ?>" class="lc-input"/>
        </div>
      </div>

      <div class="lc-grid-2-tight">
        <div class="lc-field">
          <label for="kt-pwa" class="lc-label">Pesan Pembuka WhatsApp</label>
          <input id="kt-pwa" type="text" name="pesan_wa_default" value="<?= e($editRow['pesan_wa_default'] ?? '') ?>" class="lc-input"/>
        </div>
        <div class="lc-field">
          <label for="kt-jam" class="lc-label">Jam Layanan</label>
          <input id="kt-jam" type="text" name="jam_layanan" value="<?= e($editRow['jam_layanan'] ?? '08.00 – 16.00 WIB') ?>" class="lc-input"/>
        </div>
      </div>

      <div class="lc-grid-2-tight" style="align-items:center;">
        <div class="lc-field">
          <label for="kt-alm" class="lc-label">Alamat</label>
          <input id="kt-alm" type="text" name="alamat" value="<?= e($editRow['alamat'] ?? '') ?>" class="lc-input"/>
        </div>
        <label class="lc-checklist-item">
          <input type="checkbox" name="is_active" value="1" <?= (!isset($editRow) || !empty($editRow['is_active'])) ? 'checked' : '' ?>/>
          <span class="lc-label">Kontak Aktif Ditampilkan</span>
        </label>
      </div>

      <div class="lc-row-wrap">
        <button type="submit" class="lc-btn lc-btn-primary">Simpan Kontak</button>
        <a href="<?= e(app_url('modules/kontak/index.php')) ?>" class="lc-btn lc-btn-outline">Batal</a>
      </div>
    </form>
  </section>
<?php endif; ?>

<section class="lc-card lc-card-sm">
  <form method="get" action="<?= e(app_url('modules/kontak/index.php')) ?>" class="lc-grid-3" style="align-items:end;">
    <div class="lc-field">
      <label for="kt-q" class="lc-label">Cari Nama / RW / Nomor</label>
      <input id="kt-q" type="text" name="q" value="<?= e($search) ?>" class="lc-input"/>
    </div>
    <div class="lc-field">
      <label for="kt-fkat" class="lc-label">Kategori</label>
      <select id="kt-fkat" name="kat" class="lc-select">
        <option value="">Semua Kategori</option>
        <?php foreach ($allowedCategories as $kat): ?>
          <option value="<?= e($kat) ?>" <?= $filterKat === $kat ? 'selected' : '' ?>><?= e(strtoupper($kat)) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="lc-row-wrap">
      <button type="submit" class="lc-btn lc-btn-primary lc-flex-1">Filter</button>
      <?php if ($search !== '' || $filterKat !== ''): ?>
        <a href="<?= e(app_url('modules/kontak/index.php')) ?>" class="lc-btn lc-btn-outline">Reset</a>
      <?php endif; ?>
    </div>
  </form>
</section>

<section class="lc-table-card">
  <?php if (empty($contacts)): ?>
    <div class="lc-empty-state"><p class="lc-body">Tidak ada kontak layanan.</p></div>
  <?php else: ?>
    <div class="lc-table-wrap">
      <table class="lc-table">
        <thead>
          <tr>
            <th>Kategori</th>
            <th>Nama &amp; Peran</th>
            <th>Telepon / WhatsApp</th>
            <th>Status</th>
            <th>Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($contacts as $ct): ?>
            <tr>
              <td><span class="lc-badge lc-badge-info"><?= e(strtoupper($ct['kategori'])) ?></span></td>
              <td>
                <strong><?= e($ct['nama_kontak']) ?></strong><br/>
                <span class="lc-label-sm"><?= e($ct['peran_atau_subjudul']) ?> (<?= e($ct['wilayah_rw'] ?? '-') ?>)</span>
              </td>
              <td class="tabular-nums">
                Telp: <strong><?= e($ct['telepon']) ?></strong>
                <?= !empty($ct['whatsapp']) ? '<br/><span class="lc-label-sm">WA: ' . e($ct['whatsapp']) . '</span>' : '' ?>
              </td>
              <td><span class="lc-badge <?= $ct['is_active'] ? 'lc-badge-success' : 'lc-badge-neutral' ?>"><?= $ct['is_active'] ? 'Aktif' : 'Nonaktif' ?></span></td>
              <td>
                <div class="lc-row-wrap">
                  <a href="<?= e(app_url('modules/kontak/index.php?action=edit&id=' . (int) $ct['id'])) ?>" class="lc-btn lc-btn-secondary lc-btn-sm">Ubah</a>
                  <form method="post" action="<?= e(app_url('modules/kontak/index.php')) ?>" onsubmit="return confirm('Hapus kontak ini?');">
                    <?= csrf_field() ?>
                    <input type="hidden" name="op" value="delete"/>
                    <input type="hidden" name="id" value="<?= (int) $ct['id'] ?>"/>
                    <button type="submit" class="lc-btn lc-btn-danger lc-btn-sm">Hapus</button>
                  </form>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?= render_pagination($pager, 'modules/kontak/index.php', array_filter(['q' => $search, 'kat' => $filterKat])) ?>
  <?php endif; ?>
</section>

<?php require __DIR__ . '/../../includes/admin_layout_end.php'; ?>
