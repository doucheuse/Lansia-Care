<?php
/**
 * Manajemen Jadwal Posyandu, Pengumuman Resmi (Announcements) & Konfirmasi Kehadiran (Role: pengelola).
 */

require_once __DIR__ . '/../../includes/auth.php';
$adminUser = require_role('pengelola');
$pdo = get_db();

$tab = in_array($_GET['tab'] ?? 'jadwal', ['jadwal', 'pengumuman', 'kehadiran'], true) ? $_GET['tab'] : 'jadwal';
$allowedStatuses = ['Akan Datang', 'Selesai', 'Dibatalkan'];
$allowedHadirStatuses = ['Terdaftar', 'Hadir', 'Batal'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf_or_abort();
    $op = $_POST['op'] ?? '';

    if ($op === 'delete_jadwal') {
        $id = (int) ($_POST['id'] ?? 0);
        $stmt = $pdo->prepare('DELETE FROM jadwal_posyandu WHERE id = :id');
        $stmt->execute([':id' => $id]);
        set_flash('success', 'Jadwal Posyandu berhasil dihapus.');
        redirect('modules/jadwal/index.php?tab=jadwal');
    }

    if ($op === 'save_jadwal') {
        $id = (int) ($_POST['id'] ?? 0);
        $judul = trim((string) ($_POST['judul_kegiatan'] ?? ''));
        $tanggal = trim((string) ($_POST['tanggal_kegiatan'] ?? ''));
        $jamMulai = trim((string) ($_POST['jam_mulai'] ?? '08:00'));
        $jamSelesai = trim((string) ($_POST['jam_selesai'] ?? '11:00'));
        $rw = trim((string) ($_POST['wilayah_rw'] ?? ''));
        $lokasi = trim((string) ($_POST['nama_lokasi'] ?? ''));
        $alamat = trim((string) ($_POST['alamat_detail'] ?? ''));
        $layanan = trim((string) ($_POST['layanan_tersedia'] ?? ''));
        $fasilitas = trim((string) ($_POST['fasilitas_akses'] ?? ''));
        $mapsUrl = trim((string) ($_POST['maps_url'] ?? ''));
        $tema = trim((string) ($_POST['tema_kegiatan'] ?? ''));
        $status = in_array($_POST['status'] ?? '', $allowedStatuses, true) ? $_POST['status'] : 'Akan Datang';

        if ($judul === '' || $tanggal === '' || $rw === '' || $lokasi === '' || $alamat === '') {
            set_flash('error', 'Judul kegiatan, tanggal, wilayah RW, lokasi, dan alamat wajib diisi.');
            redirect($id > 0 ? 'modules/jadwal/index.php?tab=jadwal&action=edit&id=' . $id : 'modules/jadwal/index.php?tab=jadwal&action=new');
        }
        if (strtotime($jamSelesai) <= strtotime($jamMulai)) {
            set_flash('error', 'Jam selesai harus lebih lambat daripada jam mulai.');
            redirect($id > 0 ? 'modules/jadwal/index.php?tab=jadwal&action=edit&id=' . $id : 'modules/jadwal/index.php?tab=jadwal&action=new');
        }
        if ($mapsUrl === '') {
            $mapsUrl = 'https://maps.google.com/?q=' . rawurlencode($lokasi . ' Bausasran Yogyakarta');
        }

        if ($id > 0) {
            $stmt = $pdo->prepare(
                'UPDATE jadwal_posyandu
                 SET judul_kegiatan = :judul, tanggal_kegiatan = :tgl, jam_mulai = :jm, jam_selesai = :js,
                     wilayah_rw = :rw, nama_lokasi = :lok, alamat_detail = :alm, layanan_tersedia = :lay,
                     fasilitas_akses = :fas, maps_url = :maps, tema_kegiatan = :tema, status = :st
                 WHERE id = :id'
            );
            $stmt->execute([
                ':judul' => $judul, ':tgl' => $tanggal, ':jm' => $jamMulai, ':js' => $jamSelesai,
                ':rw' => $rw, ':lok' => $lokasi, ':alm' => $alamat,
                ':lay' => $layanan ?: 'Cek tensi, timbang berat badan, gula darah, dan konseling gizi',
                ':fas' => $fasilitas ?: 'Lantai dasar rata, ramah kursi roda',
                ':maps' => $mapsUrl, ':tema' => $tema !== '' ? $tema : null, ':st' => $status, ':id' => $id,
            ]);
            set_flash('success', 'Jadwal Posyandu berhasil diperbarui.');
        } else {
            $stmt = $pdo->prepare(
                'INSERT INTO jadwal_posyandu
                 (judul_kegiatan, tanggal_kegiatan, jam_mulai, jam_selesai, wilayah_rw, nama_lokasi, alamat_detail, layanan_tersedia, fasilitas_akses, maps_url, tema_kegiatan, status, created_by)
                 VALUES
                 (:judul, :tgl, :jm, :js, :rw, :lok, :alm, :lay, :fas, :maps, :tema, :st, :cb)'
            );
            $stmt->execute([
                ':judul' => $judul, ':tgl' => $tanggal, ':jm' => $jamMulai, ':js' => $jamSelesai,
                ':rw' => $rw, ':lok' => $lokasi, ':alm' => $alamat,
                ':lay' => $layanan ?: 'Cek tensi, timbang berat badan, gula darah, dan konseling gizi',
                ':fas' => $fasilitas ?: 'Lantai dasar rata, ramah kursi roda',
                ':maps' => $mapsUrl, ':tema' => $tema !== '' ? $tema : null, ':st' => $status, ':cb' => $adminUser['id'],
            ]);
            set_flash('success', 'Jadwal Posyandu baru berhasil ditambahkan.');
        }
        redirect('modules/jadwal/index.php?tab=jadwal');
    }

    if ($op === 'save_announcement') {
        $id = (int) ($_POST['id'] ?? 0);
        $title = trim((string) ($_POST['title'] ?? ''));
        $content = trim((string) ($_POST['content'] ?? ''));
        $badge = trim((string) ($_POST['category_badge'] ?? 'Penting')) ?: 'Penting';
        $pubDate = trim((string) ($_POST['published_at'] ?? date('Y-m-d')));
        $isPinned = isset($_POST['is_pinned']) ? 1 : 0;
        $isActive = isset($_POST['is_active']) ? 1 : 0;

        if ($title === '' || $content === '') {
            set_flash('error', 'Judul dan isi pengumuman resmi wajib diisi.');
            redirect($id > 0 ? 'modules/jadwal/index.php?tab=pengumuman&action=edit_ann&id=' . $id : 'modules/jadwal/index.php?tab=pengumuman&action=new_ann');
        }

        if ($id > 0) {
            $stmt = $pdo->prepare(
                'UPDATE announcements
                 SET title = :t, content = :c, category_badge = :b, is_pinned = :p, is_active = :a, published_at = :pub
                 WHERE id = :id'
            );
            $stmt->execute([
                ':t' => $title, ':c' => $content, ':b' => $badge, ':p' => $isPinned, ':a' => $isActive, ':pub' => $pubDate, ':id' => $id,
            ]);
            set_flash('success', 'Pengumuman resmi berhasil diperbarui.');
        } else {
            $stmt = $pdo->prepare(
                'INSERT INTO announcements (title, content, category_badge, is_pinned, is_active, published_at, created_by)
                 VALUES (:t, :c, :b, :p, :a, :pub, :cb)'
            );
            $stmt->execute([
                ':t' => $title, ':c' => $content, ':b' => $badge, ':p' => $isPinned, ':a' => $isActive, ':pub' => $pubDate, ':cb' => $adminUser['id'],
            ]);
            set_flash('success', 'Pengumuman resmi baru berhasil diterbitkan.');
        }
        redirect('modules/jadwal/index.php?tab=pengumuman');
    }

    if ($op === 'delete_announcement') {
        $id = (int) ($_POST['id'] ?? 0);
        $stmt = $pdo->prepare('DELETE FROM announcements WHERE id = :id');
        $stmt->execute([':id' => $id]);
        set_flash('success', 'Pengumuman berhasil dihapus.');
        redirect('modules/jadwal/index.php?tab=pengumuman');
    }

    if ($op === 'update_hadir') {
        $id = (int) ($_POST['id'] ?? 0);
        $status = in_array($_POST['status_hadir'] ?? '', $allowedHadirStatuses, true) ? $_POST['status_hadir'] : 'Hadir';
        $stmt = $pdo->prepare('UPDATE konfirmasi_kehadiran SET status_hadir = :st WHERE id = :id');
        $stmt->execute([':st' => $status, ':id' => $id]);
        set_flash('success', 'Status kehadiran warga diperbarui.');
        redirect('modules/jadwal/index.php?tab=kehadiran');
    }
}

$action = $_GET['action'] ?? 'list';
$editJadwal = null;
$editAnn = null;
if ($action === 'edit') {
    $stmt = $pdo->prepare('SELECT * FROM jadwal_posyandu WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => (int) ($_GET['id'] ?? 0)]);
    $editJadwal = $stmt->fetch();
}
if ($action === 'edit_ann') {
    $stmt = $pdo->prepare('SELECT * FROM announcements WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => (int) ($_GET['id'] ?? 0)]);
    $editAnn = $stmt->fetch();
}

$search = trim((string) ($_GET['q'] ?? ''));
$filterStatus = trim((string) ($_GET['status'] ?? ''));
$page = max(1, (int) ($_GET['page'] ?? 1));

$jadwalList = [];
$annList = [];
$hadirList = [];
$pager = paginate_params(0, 8, 1);

if ($tab === 'jadwal') {
    $where = ['1=1'];
    $params = [];
    if ($search !== '') {
        $where[] = '(judul_kegiatan LIKE :q1 OR nama_lokasi LIKE :q2 OR wilayah_rw LIKE :q3)';
        $params[':q1'] = '%' . $search . '%';
        $params[':q2'] = '%' . $search . '%';
        $params[':q3'] = '%' . $search . '%';
    }
    if (in_array($filterStatus, $allowedStatuses, true)) {
        $where[] = 'status = :st';
        $params[':st'] = $filterStatus;
    }
    $whereSql = implode(' AND ', $where);
    $stmtC = $pdo->prepare("SELECT COUNT(*) FROM jadwal_posyandu WHERE {$whereSql}");
    $stmtC->execute($params);
    $pager = paginate_params((int) $stmtC->fetchColumn(), 8, $page);

    $stmtL = $pdo->prepare("SELECT * FROM jadwal_posyandu WHERE {$whereSql} ORDER BY tanggal_kegiatan DESC LIMIT :lim OFFSET :off");
    foreach ($params as $k => $v) $stmtL->bindValue($k, $v);
    $stmtL->bindValue(':lim', $pager['per_page'], PDO::PARAM_INT);
    $stmtL->bindValue(':off', $pager['offset'], PDO::PARAM_INT);
    $stmtL->execute();
    $jadwalList = $stmtL->fetchAll();
} elseif ($tab === 'pengumuman') {
    $where = ['1=1'];
    $params = [];
    if ($search !== '') {
        $where[] = '(title LIKE :q1 OR content LIKE :q2)';
        $params[':q1'] = '%' . $search . '%';
        $params[':q2'] = '%' . $search . '%';
    }
    $whereSql = implode(' AND ', $where);
    $stmtC = $pdo->prepare("SELECT COUNT(*) FROM announcements WHERE {$whereSql}");
    $stmtC->execute($params);
    $pager = paginate_params((int) $stmtC->fetchColumn(), 8, $page);

    $stmtL = $pdo->prepare("SELECT * FROM announcements WHERE {$whereSql} ORDER BY is_pinned DESC, published_at DESC LIMIT :lim OFFSET :off");
    foreach ($params as $k => $v) $stmtL->bindValue($k, $v);
    $stmtL->bindValue(':lim', $pager['per_page'], PDO::PARAM_INT);
    $stmtL->bindValue(':off', $pager['offset'], PDO::PARAM_INT);
    $stmtL->execute();
    $annList = $stmtL->fetchAll();
} else {
    $where = ['1=1'];
    $params = [];
    if ($search !== '') {
        $where[] = '(kh.nama_panggilan LIKE :q1 OR kh.wilayah_rw LIKE :q2 OR jp.judul_kegiatan LIKE :q3)';
        $params[':q1'] = '%' . $search . '%';
        $params[':q2'] = '%' . $search . '%';
        $params[':q3'] = '%' . $search . '%';
    }
    $whereSql = implode(' AND ', $where);
    $stmtC = $pdo->prepare("SELECT COUNT(*) FROM konfirmasi_kehadiran kh JOIN jadwal_posyandu jp ON jp.id = kh.jadwal_id WHERE {$whereSql}");
    $stmtC->execute($params);
    $pager = paginate_params((int) $stmtC->fetchColumn(), 10, $page);

    $stmtL = $pdo->prepare(
        "SELECT kh.*, jp.judul_kegiatan, jp.tanggal_kegiatan
         FROM konfirmasi_kehadiran kh
         JOIN jadwal_posyandu jp ON jp.id = kh.jadwal_id
         WHERE {$whereSql}
         ORDER BY kh.created_at DESC
         LIMIT :lim OFFSET :off"
    );
    foreach ($params as $k => $v) $stmtL->bindValue($k, $v);
    $stmtL->bindValue(':lim', $pager['per_page'], PDO::PARAM_INT);
    $stmtL->bindValue(':off', $pager['offset'], PDO::PARAM_INT);
    $stmtL->execute();
    $hadirList = $stmtL->fetchAll();
}

$pageTitle = 'Jadwal & Pengumuman';
$activeMenu = 'jadwal';
require __DIR__ . '/../../includes/admin_sidebar.php';
?>

<header class="lc-row-between" style="align-items:flex-end;">
  <div class="lc-stack-xs">
    <h1 class="lc-display">Jadwal &amp; Pengumuman Resmi</h1>
    <p class="lc-body-lg">Kelola jadwal kegiatan Posyandu, pengumuman Beranda, dan daftar kehadiran awal warga.</p>
  </div>
  <div class="lc-row-wrap">
    <a href="<?= e(app_url('modules/jadwal/index.php?tab=jadwal&action=new')) ?>" class="lc-btn lc-btn-primary lc-btn-sm">
      <?= lc_icon('add', 'lc-icon') ?>
      <span>Buat Jadwal</span>
    </a>
    <a href="<?= e(app_url('modules/jadwal/index.php?tab=pengumuman&action=new_ann')) ?>" class="lc-btn lc-btn-secondary lc-btn-sm">
      <?= lc_icon('campaign', 'lc-icon') ?>
      <span>Buat Pengumuman</span>
    </a>
  </div>
</header>

<!-- Tab Sub-Modul -->
<div class="lc-filter-group">
  <a href="<?= e(app_url('modules/jadwal/index.php?tab=jadwal')) ?>" class="lc-filter-pill <?= $tab === 'jadwal' ? 'is-active' : '' ?>">Jadwal Posyandu</a>
  <a href="<?= e(app_url('modules/jadwal/index.php?tab=pengumuman')) ?>" class="lc-filter-pill <?= $tab === 'pengumuman' ? 'is-active' : '' ?>">Pengumuman Resmi</a>
  <a href="<?= e(app_url('modules/jadwal/index.php?tab=kehadiran')) ?>" class="lc-filter-pill <?= $tab === 'kehadiran' ? 'is-active' : '' ?>">Konfirmasi Kehadiran</a>
</div>

<?php if ($action === 'new' || $editJadwal): ?>
  <section class="lc-card">
    <div class="lc-row-between">
      <h2 class="lc-h2"><?= $editJadwal ? 'Ubah Jadwal Posyandu' : 'Tambah Jadwal Posyandu Baru' ?></h2>
      <a href="<?= e(app_url('modules/jadwal/index.php?tab=jadwal')) ?>" class="lc-btn lc-btn-outline lc-btn-sm">Batal</a>
    </div>
    <form method="post" action="<?= e(app_url('modules/jadwal/index.php?tab=jadwal')) ?>" class="lc-stack-md">
      <?= csrf_field() ?>
      <input type="hidden" name="op" value="save_jadwal"/>
      <input type="hidden" name="id" value="<?= (int) ($editJadwal['id'] ?? 0) ?>"/>

      <div class="lc-grid-2-tight">
        <div class="lc-field">
          <label for="jd-judul" class="lc-label">Judul Kegiatan *</label>
          <input id="jd-judul" type="text" name="judul_kegiatan" required value="<?= e($editJadwal['judul_kegiatan'] ?? '') ?>" placeholder="Contoh: Posyandu Lansia RW 03" class="lc-input"/>
        </div>
        <div class="lc-field">
          <label for="jd-rw" class="lc-label">Wilayah RW *</label>
          <input id="jd-rw" type="text" name="wilayah_rw" required value="<?= e($editJadwal['wilayah_rw'] ?? '') ?>" placeholder="Contoh: RW 03" class="lc-input"/>
        </div>
      </div>

      <div class="lc-grid-4">
        <div class="lc-field">
          <label for="jd-tgl" class="lc-label">Tanggal *</label>
          <input id="jd-tgl" type="date" name="tanggal_kegiatan" required value="<?= e($editJadwal['tanggal_kegiatan'] ?? date('Y-m-d')) ?>" class="lc-input"/>
        </div>
        <div class="lc-field">
          <label for="jd-jm" class="lc-label">Jam Mulai *</label>
          <input id="jd-jm" type="time" name="jam_mulai" required value="<?= e(substr((string) ($editJadwal['jam_mulai'] ?? '08:00'), 0, 5)) ?>" class="lc-input"/>
        </div>
        <div class="lc-field">
          <label for="jd-js" class="lc-label">Jam Selesai *</label>
          <input id="jd-js" type="time" name="jam_selesai" required value="<?= e(substr((string) ($editJadwal['jam_selesai'] ?? '11:00'), 0, 5)) ?>" class="lc-input"/>
        </div>
        <div class="lc-field">
          <label for="jd-st" class="lc-label">Status</label>
          <select id="jd-st" name="status" class="lc-select">
            <?php foreach ($allowedStatuses as $st): ?>
              <option value="<?= e($st) ?>" <?= ($editJadwal['status'] ?? 'Akan Datang') === $st ? 'selected' : '' ?>><?= e($st) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <div class="lc-grid-2-tight">
        <div class="lc-field">
          <label for="jd-lok" class="lc-label">Nama Lokasi *</label>
          <input id="jd-lok" type="text" name="nama_lokasi" required value="<?= e($editJadwal['nama_lokasi'] ?? '') ?>" placeholder="Contoh: Balai RW 03 Bausasran" class="lc-input"/>
        </div>
        <div class="lc-field">
          <label for="jd-alm" class="lc-label">Alamat Lengkap / Patokan *</label>
          <input id="jd-alm" type="text" name="alamat_detail" required value="<?= e($editJadwal['alamat_detail'] ?? '') ?>" placeholder="Contoh: Jl. Tukangan, Bausasran" class="lc-input"/>
        </div>
      </div>

      <div class="lc-grid-2-tight">
        <div class="lc-field">
          <label for="jd-lay" class="lc-label">Layanan yang Tersedia</label>
          <input id="jd-lay" type="text" name="layanan_tersedia" value="<?= e($editJadwal['layanan_tersedia'] ?? '') ?>" placeholder="Cek tensi, timbang berat badan, gula darah, senam ringan" class="lc-input"/>
        </div>
        <div class="lc-field">
          <label for="jd-fas" class="lc-label">Aksesibilitas Lokasi</label>
          <input id="jd-fas" type="text" name="fasilitas_akses" value="<?= e($editJadwal['fasilitas_akses'] ?? 'Lantai dasar rata, ramah kursi roda, tersedia kursi tunggu') ?>" class="lc-input"/>
        </div>
      </div>

      <div class="lc-grid-2-tight">
        <div class="lc-field">
          <label for="jd-tema" class="lc-label">Tema Kegiatan (Opsional)</label>
          <input id="jd-tema" type="text" name="tema_kegiatan" value="<?= e($editJadwal['tema_kegiatan'] ?? '') ?>" class="lc-input"/>
        </div>
        <div class="lc-field">
          <label for="jd-maps" class="lc-label">Tautan Google Maps (Opsional)</label>
          <input id="jd-maps" type="url" name="maps_url" value="<?= e($editJadwal['maps_url'] ?? '') ?>" placeholder="Otomatis dibuat jika dikosongkan" class="lc-input"/>
        </div>
      </div>

      <div class="lc-row-wrap">
        <button type="submit" class="lc-btn lc-btn-primary">Simpan Jadwal</button>
        <a href="<?= e(app_url('modules/jadwal/index.php?tab=jadwal')) ?>" class="lc-btn lc-btn-outline">Batal</a>
      </div>
    </form>
  </section>
<?php elseif ($action === 'new_ann' || $editAnn): ?>
  <section class="lc-card">
    <div class="lc-row-between">
      <h2 class="lc-h2"><?= $editAnn ? 'Ubah Pengumuman Resmi' : 'Terbitkan Pengumuman Resmi' ?></h2>
      <a href="<?= e(app_url('modules/jadwal/index.php?tab=pengumuman')) ?>" class="lc-btn lc-btn-outline lc-btn-sm">Batal</a>
    </div>
    <form method="post" action="<?= e(app_url('modules/jadwal/index.php?tab=pengumuman')) ?>" class="lc-stack-md">
      <?= csrf_field() ?>
      <input type="hidden" name="op" value="save_announcement"/>
      <input type="hidden" name="id" value="<?= (int) ($editAnn['id'] ?? 0) ?>"/>

      <div class="lc-grid-3">
        <div class="lc-field" style="grid-column:span 2;">
          <label for="ann-title" class="lc-label">Judul Pengumuman *</label>
          <input id="ann-title" type="text" name="title" required value="<?= e($editAnn['title'] ?? '') ?>" placeholder="Contoh: Persiapan Cek Gula Darah Puasa" class="lc-input"/>
        </div>
        <div class="lc-field">
          <label for="ann-badge" class="lc-label">Label Kategori</label>
          <input id="ann-badge" type="text" name="category_badge" value="<?= e($editAnn['category_badge'] ?? 'Penting') ?>" placeholder="Penting / Info Layanan" class="lc-input"/>
        </div>
      </div>

      <div class="lc-field">
        <label for="ann-content" class="lc-label">Isi Pengumuman *</label>
        <textarea id="ann-content" name="content" required class="lc-textarea"><?= e($editAnn['content'] ?? '') ?></textarea>
      </div>

      <div class="lc-grid-3" style="align-items:center;">
        <div class="lc-field">
          <label for="ann-pub" class="lc-label">Tanggal Terbit</label>
          <input id="ann-pub" type="date" name="published_at" value="<?= e($editAnn['published_at'] ?? date('Y-m-d')) ?>" class="lc-input"/>
        </div>
        <label class="lc-checklist-item">
          <input type="checkbox" name="is_pinned" value="1" <?= !empty($editAnn['is_pinned']) ? 'checked' : '' ?>/>
          <span class="lc-label">Tampilkan Utama di Beranda</span>
        </label>
        <label class="lc-checklist-item">
          <input type="checkbox" name="is_active" value="1" <?= (!isset($editAnn) || !empty($editAnn['is_active'])) ? 'checked' : '' ?>/>
          <span class="lc-label">Status Aktif (Publik)</span>
        </label>
      </div>

      <div class="lc-row-wrap">
        <button type="submit" class="lc-btn lc-btn-primary">Simpan Pengumuman</button>
        <a href="<?= e(app_url('modules/jadwal/index.php?tab=pengumuman')) ?>" class="lc-btn lc-btn-outline">Batal</a>
      </div>
    </form>
  </section>
<?php endif; ?>

<!-- Filter Bar -->
<section class="lc-card lc-card-sm">
  <form method="get" action="<?= e(app_url('modules/jadwal/index.php')) ?>" class="lc-grid-3" style="align-items:end;">
    <input type="hidden" name="tab" value="<?= e($tab) ?>"/>
    <div class="lc-field">
      <label for="jd-search" class="lc-label">Pencarian</label>
      <input id="jd-search" type="text" name="q" value="<?= e($search) ?>" placeholder="Cari judul, lokasi, RW, atau isi..." class="lc-input"/>
    </div>
    <?php if ($tab === 'jadwal'): ?>
      <div class="lc-field">
        <label for="jd-filter-st" class="lc-label">Filter Status</label>
        <select id="jd-filter-st" name="status" class="lc-select">
          <option value="">Semua Status</option>
          <?php foreach ($allowedStatuses as $st): ?>
            <option value="<?= e($st) ?>" <?= $filterStatus === $st ? 'selected' : '' ?>><?= e($st) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
    <?php endif; ?>
    <div class="lc-row-wrap">
      <button type="submit" class="lc-btn lc-btn-primary lc-flex-1">Cari / Filter</button>
      <?php if ($search !== '' || $filterStatus !== ''): ?>
        <a href="<?= e(app_url('modules/jadwal/index.php?tab=' . $tab)) ?>" class="lc-btn lc-btn-outline">Reset</a>
      <?php endif; ?>
    </div>
  </form>
</section>

<?php if ($tab === 'jadwal'): ?>
  <section class="lc-table-card">
    <?php if (empty($jadwalList)): ?>
      <div class="lc-empty-state"><p class="lc-body">Belum ada jadwal kegiatan.</p></div>
    <?php else: ?>
      <div class="lc-table-wrap">
        <table class="lc-table">
          <thead>
            <tr>
              <th>Tanggal &amp; Jam</th>
              <th>Kegiatan &amp; RW</th>
              <th>Lokasi &amp; Layanan</th>
              <th>Status</th>
              <th>Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($jadwalList as $jd):
                $badgeCls = $jd['status'] === 'Akan Datang' ? 'lc-badge-success' : ($jd['status'] === 'Selesai' ? 'lc-badge-neutral' : 'lc-badge-error');
            ?>
              <tr>
                <td class="tabular-nums">
                  <strong><?= e(format_tanggal_singkat_id($jd['tanggal_kegiatan'])) ?></strong><br/>
                  <span class="lc-label-sm"><?= e(format_waktu_wib($jd['jam_mulai'], $jd['jam_selesai'])) ?></span>
                </td>
                <td>
                  <strong><?= e($jd['judul_kegiatan']) ?></strong><br/>
                  <span class="lc-badge lc-badge-secondary"><?= e($jd['wilayah_rw']) ?></span>
                </td>
                <td>
                  <strong><?= e($jd['nama_lokasi']) ?></strong><br/>
                  <span class="lc-label-sm"><?= e($jd['layanan_tersedia']) ?></span>
                </td>
                <td><span class="lc-badge <?= $badgeCls ?>"><?= e($jd['status']) ?></span></td>
                <td>
                  <div class="lc-row-wrap">
                    <a href="<?= e(app_url('modules/jadwal/index.php?tab=jadwal&action=edit&id=' . (int) $jd['id'])) ?>" class="lc-btn lc-btn-secondary lc-btn-sm">Ubah</a>
                    <form method="post" action="<?= e(app_url('modules/jadwal/index.php?tab=jadwal')) ?>" onsubmit="return confirm('Hapus jadwal ini?');">
                      <?= csrf_field() ?>
                      <input type="hidden" name="op" value="delete_jadwal"/>
                      <input type="hidden" name="id" value="<?= (int) $jd['id'] ?>"/>
                      <button type="submit" class="lc-btn lc-btn-danger lc-btn-sm">Hapus</button>
                    </form>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <?= render_pagination($pager, 'modules/jadwal/index.php', array_filter(['tab' => 'jadwal', 'q' => $search, 'status' => $filterStatus])) ?>
    <?php endif; ?>
  </section>
<?php elseif ($tab === 'pengumuman'): ?>
  <section class="lc-table-card">
    <?php if (empty($annList)): ?>
      <div class="lc-empty-state"><p class="lc-body">Belum ada pengumuman resmi.</p></div>
    <?php else: ?>
      <div class="lc-table-wrap">
        <table class="lc-table">
          <thead>
            <tr>
              <th>Tanggal</th>
              <th>Pengumuman</th>
              <th>Status</th>
              <th>Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($annList as $ann): ?>
              <tr>
                <td class="tabular-nums"><?= e(format_tanggal_singkat_id($ann['published_at'])) ?></td>
                <td>
                  <span class="lc-badge lc-badge-warning"><?= e($ann['category_badge']) ?></span>
                  <?php if ($ann['is_pinned']): ?><span class="lc-badge lc-badge-info">Utama Beranda</span><?php endif; ?>
                  <br/><strong><?= e($ann['title']) ?></strong><br/>
                  <span class="lc-label-sm"><?= e($ann['content']) ?></span>
                </td>
                <td>
                  <span class="lc-badge <?= $ann['is_active'] ? 'lc-badge-success' : 'lc-badge-neutral' ?>">
                    <?= $ann['is_active'] ? 'Aktif' : 'Nonaktif' ?>
                  </span>
                </td>
                <td>
                  <div class="lc-row-wrap">
                    <a href="<?= e(app_url('modules/jadwal/index.php?tab=pengumuman&action=edit_ann&id=' . (int) $ann['id'])) ?>" class="lc-btn lc-btn-secondary lc-btn-sm">Ubah</a>
                    <form method="post" action="<?= e(app_url('modules/jadwal/index.php?tab=pengumuman')) ?>" onsubmit="return confirm('Hapus pengumuman ini?');">
                      <?= csrf_field() ?>
                      <input type="hidden" name="op" value="delete_announcement"/>
                      <input type="hidden" name="id" value="<?= (int) $ann['id'] ?>"/>
                      <button type="submit" class="lc-btn lc-btn-danger lc-btn-sm">Hapus</button>
                    </form>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <?= render_pagination($pager, 'modules/jadwal/index.php', array_filter(['tab' => 'pengumuman', 'q' => $search])) ?>
    <?php endif; ?>
  </section>
<?php else: ?>
  <section class="lc-table-card">
    <?php if (empty($hadirList)): ?>
      <div class="lc-empty-state"><p class="lc-body">Belum ada konfirmasi kehadiran warga.</p></div>
    <?php else: ?>
      <div class="lc-table-wrap">
        <table class="lc-table">
          <thead>
            <tr>
              <th>Warga</th>
              <th>Jadwal Posyandu</th>
              <th>Catatan</th>
              <th>Status</th>
              <th>Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($hadirList as $h): ?>
              <tr>
                <td><strong><?= e($h['nama_panggilan']) ?></strong><br/><span class="lc-label-sm"><?= e($h['wilayah_rw']) ?></span></td>
                <td><?= e($h['judul_kegiatan']) ?><br/><span class="lc-label-sm"><?= e(format_tanggal_singkat_id($h['tanggal_kegiatan'])) ?></span></td>
                <td><?= e($h['catatan_non_medis'] ?: '-') ?></td>
                <td><span class="lc-badge <?= $h['status_hadir'] === 'Batal' ? 'lc-badge-error' : 'lc-badge-success' ?>"><?= e($h['status_hadir']) ?></span></td>
                <td>
                  <form method="post" action="<?= e(app_url('modules/jadwal/index.php?tab=kehadiran')) ?>" class="lc-row-wrap">
                    <?= csrf_field() ?>
                    <input type="hidden" name="op" value="update_hadir"/>
                    <input type="hidden" name="id" value="<?= (int) $h['id'] ?>"/>
                    <select name="status_hadir" aria-label="Status hadir" class="lc-select" style="width:auto;min-height:44px;">
                      <?php foreach ($allowedHadirStatuses as $hs): ?>
                        <option value="<?= e($hs) ?>" <?= $h['status_hadir'] === $hs ? 'selected' : '' ?>><?= e($hs) ?></option>
                      <?php endforeach; ?>
                    </select>
                    <button type="submit" class="lc-btn lc-btn-primary lc-btn-sm">Simpan</button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <?= render_pagination($pager, 'modules/jadwal/index.php', array_filter(['tab' => 'kehadiran', 'q' => $search])) ?>
    <?php endif; ?>
  </section>
<?php endif; ?>

<?php require __DIR__ . '/../../includes/admin_layout_end.php'; ?>
