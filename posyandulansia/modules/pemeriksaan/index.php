<?php
/**
 * Manajemen Pemeriksaan Kesehatan Lansia (KMS Digital) & Profil Warga Lansia (Role: pengelola).
 * PRD FR-08 & KB:
 * - Tab `records`: CRUD Input Pemeriksaan (tanggal, BB, TB, LP, hitung IMT otomatis, tensi, gula darah, MNA, Barthel, gejala TBC, status rujukan, catatan kader)
 * - Tab `profiles`: CRUD Profil Warga Lansia (kode warga, nama, tahun lahir, JK, RW, kontak darurat, kemandirian)
 */

require_once __DIR__ . '/../../includes/auth.php';
$adminUser = require_role('pengelola');
$pdo = get_db();

$tab = ($_GET['tab'] ?? 'records') === 'profiles' ? 'profiles' : 'records';
$allowedBarthel = ['Kategori A - Mandiri', 'Kategori B - Ketergantungan Ringan', 'Perlu Pendampingan'];
$allowedRujukan = ['Tidak Perlu', 'Pantau Kader', 'Rujuk Puskesmas'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf_or_abort();
    $op = $_POST['op'] ?? '';

    if ($op === 'delete_record') {
        $id = (int) ($_POST['id'] ?? 0);
        $stmt = $pdo->prepare('DELETE FROM health_records WHERE id = :id');
        $stmt->execute([':id' => $id]);
        set_flash('success', 'Data pemeriksaan KMS berhasil dihapus.');
        redirect('modules/pemeriksaan/index.php?tab=records');
    }

    if ($op === 'save_record') {
        $id = (int) ($_POST['id'] ?? 0);
        $lansiaId = (int) ($_POST['lansia_id'] ?? 0);
        $tgl = trim((string) ($_POST['tanggal_periksa'] ?? ''));
        $bb = (float) ($_POST['berat_badan_kg'] ?? 0);
        $tbRaw = trim((string) ($_POST['tinggi_badan_cm'] ?? ''));
        $tb = $tbRaw !== '' ? (float) $tbRaw : null;
        $lpRaw = trim((string) ($_POST['lingkar_pinggang_cm'] ?? ''));
        $lp = $lpRaw !== '' ? (float) $lpRaw : null;
        $sys = (int) ($_POST['tekanan_sistolik'] ?? 0);
        $dia = (int) ($_POST['tekanan_diastolik'] ?? 0);
        $gulaRaw = trim((string) ($_POST['gula_darah_mgdl'] ?? ''));
        $gula = $gulaRaw !== '' ? (int) $gulaRaw : null;
        $mnaRaw = trim((string) ($_POST['skor_mna'] ?? ''));
        $mna = $mnaRaw !== '' ? (int) $mnaRaw : null;
        $barthel = in_array($_POST['kategori_barthel'] ?? '', $allowedBarthel, true) ? $_POST['kategori_barthel'] : 'Kategori A - Mandiri';
        $tbcCount = max(0, min(4, (int) ($_POST['gejala_tbc_count'] ?? 0)));
        $rujukan = in_array($_POST['status_rujukan'] ?? '', $allowedRujukan, true) ? $_POST['status_rujukan'] : 'Tidak Perlu';
        $catatan = trim((string) ($_POST['catatan_kader'] ?? ''));

        $errors = [];
        if ($lansiaId <= 0 || $tgl === '') {
            $errors[] = 'Nama warga lansia dan tanggal pemeriksaan wajib diisi.';
        }
        if ($bb < 20 || $bb > 200) {
            $errors[] = 'Berat badan harus berada di rentang wajar 20 – 200 kg.';
        }
        if ($tb !== null && ($tb < 100 || $tb > 220)) {
            $errors[] = 'Tinggi badan harus berada di rentang 100 – 220 cm.';
        }
        if ($sys < 60 || $sys > 260 || $dia < 40 || $dia > 160 || $dia >= $sys) {
            $errors[] = 'Tekanan darah tidak valid (contoh normal: Sistolik 120, Diastolik 80).';
        }
        if ($gula !== null && ($gula < 30 || $gula > 700)) {
            $errors[] = 'Kadar gula darah harus berada di rentang 30 – 700 mg/dL.';
        }

        if (!empty($errors)) {
            set_flash('error', implode(' ', $errors));
            redirect($id > 0 ? 'modules/pemeriksaan/index.php?tab=records&action=edit&id=' . $id : 'modules/pemeriksaan/index.php?tab=records&action=new');
        }

        // Aturan bisnis KB: hitung IMT & evaluasi kriteria rujukan wajib (>=2 gejala TBC atau tensi >=160/100)
        $imt = hitung_imt($bb, $tb);
        if ($tbcCount >= 2 || $sys >= 160 || $dia >= 100) {
            $rujukan = 'Rujuk Puskesmas';
        } elseif (($sys >= 140 || $dia >= 90 || ($gula !== null && $gula >= 200)) && $rujukan === 'Tidak Perlu') {
            $rujukan = 'Pantau Kader';
        }

        if ($id > 0) {
            $stmt = $pdo->prepare(
                'UPDATE health_records
                 SET lansia_id = :lid, tanggal_periksa = :tgl, berat_badan_kg = :bb, tinggi_badan_cm = :tb,
                     lingkar_pinggang_cm = :lp, imt = :imt, tekanan_sistolik = :sys, tekanan_diastolik = :dia,
                     gula_darah_mgdl = :gula, skor_mna = :mna, kategori_barthel = :barthel,
                     gejala_tbc_count = :tbc, status_rujukan = :rj, catatan_kader = :cat
                 WHERE id = :id'
            );
            $stmt->execute([
                ':lid' => $lansiaId, ':tgl' => $tgl, ':bb' => $bb, ':tb' => $tb, ':lp' => $lp, ':imt' => $imt,
                ':sys' => $sys, ':dia' => $dia, ':gula' => $gula, ':mna' => $mna, ':barthel' => $barthel,
                ':tbc' => $tbcCount, ':rj' => $rujukan, ':cat' => $catatan !== '' ? $catatan : null, ':id' => $id,
            ]);
            set_flash('success', 'Data pemeriksaan KMS berhasil diperbarui.');
        } else {
            $stmt = $pdo->prepare(
                'INSERT INTO health_records
                 (lansia_id, recorded_by, tanggal_periksa, berat_badan_kg, tinggi_badan_cm, lingkar_pinggang_cm, imt,
                  tekanan_sistolik, tekanan_diastolik, gula_darah_mgdl, skor_mna, kategori_barthel, gejala_tbc_count, status_rujukan, catatan_kader)
                 VALUES
                 (:lid, :recby, :tgl, :bb, :tb, :lp, :imt, :sys, :dia, :gula, :mna, :barthel, :tbc, :rj, :cat)'
            );
            $stmt->execute([
                ':lid' => $lansiaId, ':recby' => $adminUser['id'], ':tgl' => $tgl, ':bb' => $bb, ':tb' => $tb,
                ':lp' => $lp, ':imt' => $imt, ':sys' => $sys, ':dia' => $dia, ':gula' => $gula, ':mna' => $mna,
                ':barthel' => $barthel, ':tbc' => $tbcCount, ':rj' => $rujukan, ':cat' => $catatan !== '' ? $catatan : null,
            ]);
            set_flash('success', 'Hasil pemeriksaan baru berhasil disimpan ke KMS Digital.');
        }
        redirect('modules/pemeriksaan/index.php?tab=records');
    }

    if ($op === 'delete_profile') {
        $id = (int) ($_POST['id'] ?? 0);
        $stmt = $pdo->prepare('DELETE FROM lansia_profiles WHERE id = :id');
        $stmt->execute([':id' => $id]);
        set_flash('success', 'Profil warga lansia berhasil dihapus.');
        redirect('modules/pemeriksaan/index.php?tab=profiles');
    }

    if ($op === 'save_profile') {
        $id = (int) ($_POST['id'] ?? 0);
        $kode = strtoupper(trim((string) ($_POST['kode_warga'] ?? '')));
        $nama = trim((string) ($_POST['nama_lengkap'] ?? ''));
        $tahun = (int) ($_POST['tahun_lahir'] ?? 0);
        $jk = ($_POST['jenis_kelamin'] ?? 'P') === 'L' ? 'L' : 'P';
        $rw = trim((string) ($_POST['wilayah_rw'] ?? ''));
        $alamat = trim((string) ($_POST['alamat_ringkas'] ?? ''));
        $darurat = trim((string) ($_POST['kontak_darurat'] ?? ''));
        $mandiri = in_array($_POST['kategori_kemandirian'] ?? '', $allowedBarthel, true) ? $_POST['kategori_kemandirian'] : 'Kategori A - Mandiri';
        $kondisi = trim((string) ($_POST['catatan_kondisi'] ?? ''));

        $errors = [];
        if ($kode === '' || $nama === '' || $rw === '') {
            $errors[] = 'Kode warga, nama lengkap, dan wilayah RW wajib diisi.';
        }
        if ($tahun < 1915 || $tahun > (int) date('Y') - 45) {
            $errors[] = 'Tahun lahir tidak valid untuk sasaran pra-lansia/lansia.';
        }
        $stmtDup = $pdo->prepare('SELECT id FROM lansia_profiles WHERE kode_warga = :k AND id != :id LIMIT 1');
        $stmtDup->execute([':k' => $kode, ':id' => $id]);
        if ($stmtDup->fetch()) {
            $errors[] = 'Kode warga ' . $kode . ' sudah terdaftar.';
        }

        if (!empty($errors)) {
            set_flash('error', implode(' ', $errors));
            redirect($id > 0 ? 'modules/pemeriksaan/index.php?tab=profiles&action=edit_profile&id=' . $id : 'modules/pemeriksaan/index.php?tab=profiles&action=new_profile');
        }

        if ($id > 0) {
            $stmt = $pdo->prepare(
                'UPDATE lansia_profiles
                 SET kode_warga = :kode, nama_lengkap = :nama, tahun_lahir = :th, jenis_kelamin = :jk,
                     wilayah_rw = :rw, alamat_ringkas = :alm, kontak_darurat = :kd,
                     kategori_kemandirian = :km, catatan_kondisi = :ck
                 WHERE id = :id'
            );
            $stmt->execute([
                ':kode' => $kode, ':nama' => $nama, ':th' => $tahun, ':jk' => $jk, ':rw' => $rw,
                ':alm' => $alamat !== '' ? $alamat : null, ':kd' => $darurat !== '' ? $darurat : null,
                ':km' => $mandiri, ':ck' => $kondisi !== '' ? $kondisi : null, ':id' => $id,
            ]);
            set_flash('success', 'Profil warga lansia berhasil diperbarui.');
        } else {
            $stmt = $pdo->prepare(
                'INSERT INTO lansia_profiles
                 (kode_warga, nama_lengkap, tahun_lahir, jenis_kelamin, wilayah_rw, alamat_ringkas, kontak_darurat, kategori_kemandirian, catatan_kondisi)
                 VALUES (:kode, :nama, :th, :jk, :rw, :alm, :kd, :km, :ck)'
            );
            $stmt->execute([
                ':kode' => $kode, ':nama' => $nama, ':th' => $tahun, ':jk' => $jk, ':rw' => $rw,
                ':alm' => $alamat !== '' ? $alamat : null, ':kd' => $darurat !== '' ? $darurat : null,
                ':km' => $mandiri, ':ck' => $kondisi !== '' ? $kondisi : null,
            ]);
            set_flash('success', 'Profil warga lansia baru berhasil ditambahkan.');
        }
        redirect('modules/pemeriksaan/index.php?tab=profiles');
    }
}

$action = $_GET['action'] ?? 'list';
$editRecord = null;
$editProfile = null;
if ($action === 'edit') {
    $stmt = $pdo->prepare('SELECT * FROM health_records WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => (int) ($_GET['id'] ?? 0)]);
    $editRecord = $stmt->fetch();
}
if ($action === 'edit_profile') {
    $stmt = $pdo->prepare('SELECT * FROM lansia_profiles WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => (int) ($_GET['id'] ?? 0)]);
    $editProfile = $stmt->fetch();
}

$lansiaOptions = $pdo->query('SELECT id, kode_warga, nama_lengkap, wilayah_rw FROM lansia_profiles WHERE is_active = 1 ORDER BY nama_lengkap ASC')->fetchAll();

// Query list sesuai tab aktif
$search = trim((string) ($_GET['q'] ?? ''));
$filterRw = trim((string) ($_GET['rw'] ?? ''));
$filterRujukan = trim((string) ($_GET['rujukan'] ?? ''));
$page = max(1, (int) ($_GET['page'] ?? 1));

$recordsList = [];
$profilesList = [];
$pager = paginate_params(0, 8, 1);

if ($tab === 'records') {
    $where = ['1=1'];
    $params = [];
    if ($search !== '') {
        $where[] = '(lp.nama_lengkap LIKE :q1 OR lp.kode_warga LIKE :q2 OR hr.catatan_kader LIKE :q3)';
        $params[':q1'] = '%' . $search . '%';
        $params[':q2'] = '%' . $search . '%';
        $params[':q3'] = '%' . $search . '%';
    }
    if ($filterRw !== '') {
        $where[] = 'lp.wilayah_rw = :rw';
        $params[':rw'] = $filterRw;
    }
    if (in_array($filterRujukan, $allowedRujukan, true)) {
        $where[] = 'hr.status_rujukan = :rj';
        $params[':rj'] = $filterRujukan;
    }
    $whereSql = implode(' AND ', $where);
    $stmtCount = $pdo->prepare("SELECT COUNT(*) FROM health_records hr JOIN lansia_profiles lp ON lp.id = hr.lansia_id WHERE {$whereSql}");
    $stmtCount->execute($params);
    $pager = paginate_params((int) $stmtCount->fetchColumn(), 8, $page);

    $stmtList = $pdo->prepare(
        "SELECT hr.*, lp.kode_warga, lp.nama_lengkap, lp.wilayah_rw
         FROM health_records hr
         JOIN lansia_profiles lp ON lp.id = hr.lansia_id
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
    $recordsList = $stmtList->fetchAll();
} else {
    $where = ['1=1'];
    $params = [];
    if ($search !== '') {
        $where[] = '(nama_lengkap LIKE :q1 OR kode_warga LIKE :q2 OR alamat_ringkas LIKE :q3)';
        $params[':q1'] = '%' . $search . '%';
        $params[':q2'] = '%' . $search . '%';
        $params[':q3'] = '%' . $search . '%';
    }
    if ($filterRw !== '') {
        $where[] = 'wilayah_rw = :rw';
        $params[':rw'] = $filterRw;
    }
    $whereSql = implode(' AND ', $where);
    $stmtCount = $pdo->prepare("SELECT COUNT(*) FROM lansia_profiles WHERE {$whereSql}");
    $stmtCount->execute($params);
    $pager = paginate_params((int) $stmtCount->fetchColumn(), 8, $page);

    $stmtList = $pdo->prepare(
        "SELECT * FROM lansia_profiles WHERE {$whereSql} ORDER BY kode_warga ASC LIMIT :lim OFFSET :off"
    );
    foreach ($params as $k => $v) {
        $stmtList->bindValue($k, $v);
    }
    $stmtList->bindValue(':lim', $pager['per_page'], PDO::PARAM_INT);
    $stmtList->bindValue(':off', $pager['offset'], PDO::PARAM_INT);
    $stmtList->execute();
    $profilesList = $stmtList->fetchAll();
}

$rwOptions = $pdo->query('SELECT DISTINCT wilayah_rw FROM lansia_profiles ORDER BY wilayah_rw ASC')->fetchAll(PDO::FETCH_COLUMN);

$pageTitle = 'Pemeriksaan & KMS Lansia';
$activeMenu = 'pemeriksaan';
require __DIR__ . '/../../includes/admin_sidebar.php';
?>

<header class="lc-row-between" style="align-items:flex-end;">
  <div class="lc-stack-xs">
    <h1 class="lc-display">Pemeriksaan &amp; KMS Digital</h1>
    <p class="lc-body-lg">Input hasil cek kesehatan lansia (Meja 2–4) agar langsung tampil pada Catatan Sehatku warga/wali.</p>
  </div>
  <div class="lc-row-wrap">
    <a href="<?= e(app_url('modules/pemeriksaan/index.php?tab=records&action=new')) ?>" class="lc-btn lc-btn-primary lc-btn-sm">
      <?= lc_icon('add', 'lc-icon') ?>
      <span>Input Pemeriksaan</span>
    </a>
    <a href="<?= e(app_url('modules/pemeriksaan/index.php?tab=profiles&action=new_profile')) ?>" class="lc-btn lc-btn-secondary lc-btn-sm">
      <?= lc_icon('person', 'lc-icon') ?>
      <span>Tambah Warga Lansia</span>
    </a>
  </div>
</header>

<!-- Tab Navigasi Sub-Modul -->
<div class="lc-filter-group">
  <a href="<?= e(app_url('modules/pemeriksaan/index.php?tab=records')) ?>" class="lc-filter-pill <?= $tab === 'records' ? 'is-active' : '' ?>">
    Riwayat Pemeriksaan KMS
  </a>
  <a href="<?= e(app_url('modules/pemeriksaan/index.php?tab=profiles')) ?>" class="lc-filter-pill <?= $tab === 'profiles' ? 'is-active' : '' ?>">
    Data Profil Lansia (<?= count($lansiaOptions) ?>)
  </a>
</div>

<?php if ($action === 'new' || $editRecord): ?>
  <!-- Form Input / Edit Pemeriksaan KMS -->
  <section class="lc-card">
    <div class="lc-row-between">
      <h2 class="lc-h2"><?= $editRecord ? 'Ubah Catatan Pemeriksaan KMS' : 'Input Pemeriksaan Lansia Baru' ?></h2>
      <a href="<?= e(app_url('modules/pemeriksaan/index.php?tab=records')) ?>" class="lc-btn lc-btn-outline lc-btn-sm">Batal</a>
    </div>

    <form method="post" action="<?= e(app_url('modules/pemeriksaan/index.php?tab=records')) ?>" class="lc-stack-md">
      <?= csrf_field() ?>
      <input type="hidden" name="op" value="save_record"/>
      <input type="hidden" name="id" value="<?= (int) ($editRecord['id'] ?? 0) ?>"/>

      <div class="lc-grid-2-tight">
        <div class="lc-field">
          <label for="rec-lansia" class="lc-label">Pilih Warga Lansia *</label>
          <select id="rec-lansia" name="lansia_id" required class="lc-select">
            <option value="">-- Pilih Lansia --</option>
            <?php foreach ($lansiaOptions as $opt): ?>
              <option value="<?= (int) $opt['id'] ?>" <?= (int) ($editRecord['lansia_id'] ?? 0) === (int) $opt['id'] ? 'selected' : '' ?>>
                <?= e($opt['kode_warga'] . ' — ' . $opt['nama_lengkap'] . ' (' . $opt['wilayah_rw'] . ')') ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="lc-field">
          <label for="rec-tgl" class="lc-label">Tanggal Pemeriksaan *</label>
          <input id="rec-tgl" type="date" name="tanggal_periksa" required value="<?= e($editRecord['tanggal_periksa'] ?? date('Y-m-d')) ?>" class="lc-input"/>
        </div>
      </div>

      <div class="lc-grid-3">
        <div class="lc-field">
          <label for="rec-bb" class="lc-label">Berat Badan (kg) *</label>
          <input id="rec-bb" type="number" step="0.1" min="20" max="200" name="berat_badan_kg" required value="<?= e((string) ($editRecord['berat_badan_kg'] ?? '')) ?>" placeholder="Contoh: 54.5" class="lc-input"/>
        </div>
        <div class="lc-field">
          <label for="rec-tb" class="lc-label">Tinggi Badan (cm)</label>
          <input id="rec-tb" type="number" step="0.1" min="100" max="220" name="tinggi_badan_cm" value="<?= e((string) ($editRecord['tinggi_badan_cm'] ?? '')) ?>" placeholder="Contoh: 152" class="lc-input"/>
        </div>
        <div class="lc-field">
          <label for="rec-lp" class="lc-label">Lingkar Pinggang (cm)</label>
          <input id="rec-lp" type="number" step="0.1" min="40" max="180" name="lingkar_pinggang_cm" value="<?= e((string) ($editRecord['lingkar_pinggang_cm'] ?? '')) ?>" placeholder="Contoh: 82" class="lc-input"/>
        </div>
      </div>

      <div class="lc-grid-3">
        <div class="lc-field">
          <label for="rec-sys" class="lc-label">Tensi Sistolik (mmHg) *</label>
          <input id="rec-sys" type="number" min="60" max="260" name="tekanan_sistolik" required value="<?= e((string) ($editRecord['tekanan_sistolik'] ?? '')) ?>" placeholder="Contoh: 130" class="lc-input"/>
        </div>
        <div class="lc-field">
          <label for="rec-dia" class="lc-label">Tensi Diastolik (mmHg) *</label>
          <input id="rec-dia" type="number" min="40" max="160" name="tekanan_diastolik" required value="<?= e((string) ($editRecord['tekanan_diastolik'] ?? '')) ?>" placeholder="Contoh: 80" class="lc-input"/>
        </div>
        <div class="lc-field">
          <label for="rec-gula" class="lc-label">Gula Darah Sewaktu (mg/dL)</label>
          <input id="rec-gula" type="number" min="30" max="700" name="gula_darah_mgdl" value="<?= e((string) ($editRecord['gula_darah_mgdl'] ?? '')) ?>" placeholder="Opsional, mis: 120" class="lc-input"/>
        </div>
      </div>

      <div class="lc-grid-4">
        <div class="lc-field">
          <label for="rec-mna" class="lc-label">Skor Gizi MNA (0–14)</label>
          <input id="rec-mna" type="number" min="0" max="14" name="skor_mna" value="<?= e((string) ($editRecord['skor_mna'] ?? '13')) ?>" class="lc-input"/>
        </div>
        <div class="lc-field">
          <label for="rec-barthel" class="lc-label">Kemandirian (Barthel)</label>
          <select id="rec-barthel" name="kategori_barthel" class="lc-select">
            <?php foreach ($allowedBarthel as $b): ?>
              <option value="<?= e($b) ?>" <?= ($editRecord['kategori_barthel'] ?? 'Kategori A - Mandiri') === $b ? 'selected' : '' ?>><?= e($b) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="lc-field">
          <label for="rec-tbc" class="lc-label">Jumlah Gejala TBC (0–4)</label>
          <input id="rec-tbc" type="number" min="0" max="4" name="gejala_tbc_count" value="<?= e((string) ($editRecord['gejala_tbc_count'] ?? '0')) ?>" class="lc-input"/>
        </div>
        <div class="lc-field">
          <label for="rec-rujuk" class="lc-label">Status Rujukan</label>
          <select id="rec-rujuk" name="status_rujukan" class="lc-select">
            <?php foreach ($allowedRujukan as $rj): ?>
              <option value="<?= e($rj) ?>" <?= ($editRecord['status_rujukan'] ?? 'Tidak Perlu') === $rj ? 'selected' : '' ?>><?= e($rj) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <div class="lc-field">
        <label for="rec-catatan" class="lc-label">Catatan &amp; Edukasi Kader</label>
        <textarea id="rec-catatan" name="catatan_kader" placeholder="Contoh: Tensi terkontrol, lanjutkan minum air 1,8L/hari dan senam BBTT." class="lc-textarea"><?= e($editRecord['catatan_kader'] ?? '') ?></textarea>
      </div>

      <p class="lc-label-sm" style="margin:0;">
        Aturan otomatis Posyandu: IMT dihitung otomatis dari BB &amp; TB; jika gejala TBC &ge; 2 atau tensi &ge; 160/100 mmHg, status rujukan otomatis ditandai <strong>Rujuk Puskesmas</strong>.
      </p>

      <div class="lc-row-wrap">
        <button type="submit" class="lc-btn lc-btn-primary">Simpan Pemeriksaan KMS</button>
        <a href="<?= e(app_url('modules/pemeriksaan/index.php?tab=records')) ?>" class="lc-btn lc-btn-outline">Batal</a>
      </div>
    </form>
  </section>
<?php elseif ($action === 'new_profile' || $editProfile): ?>
  <!-- Form Tambah / Edit Profil Lansia -->
  <section class="lc-card">
    <div class="lc-row-between">
      <h2 class="lc-h2"><?= $editProfile ? 'Ubah Profil Lansia' : 'Tambah Profil Warga Lansia' ?></h2>
      <a href="<?= e(app_url('modules/pemeriksaan/index.php?tab=profiles')) ?>" class="lc-btn lc-btn-outline lc-btn-sm">Batal</a>
    </div>

    <form method="post" action="<?= e(app_url('modules/pemeriksaan/index.php?tab=profiles')) ?>" class="lc-stack-md">
      <?= csrf_field() ?>
      <input type="hidden" name="op" value="save_profile"/>
      <input type="hidden" name="id" value="<?= (int) ($editProfile['id'] ?? 0) ?>"/>

      <div class="lc-grid-3">
        <div class="lc-field">
          <label for="prof-kode" class="lc-label">Kode Warga *</label>
          <input id="prof-kode" type="text" name="kode_warga" required value="<?= e($editProfile['kode_warga'] ?? '') ?>" placeholder="Contoh: LNS-005" class="lc-input"/>
        </div>
        <div class="lc-field">
          <label for="prof-nama" class="lc-label">Nama Lengkap *</label>
          <input id="prof-nama" type="text" name="nama_lengkap" required value="<?= e($editProfile['nama_lengkap'] ?? '') ?>" placeholder="Contoh: Ibu Sumarsih" class="lc-input"/>
        </div>
        <div class="lc-field">
          <label for="prof-tahun" class="lc-label">Tahun Lahir *</label>
          <input id="prof-tahun" type="number" min="1915" max="<?= (int) date('Y') - 45 ?>" name="tahun_lahir" required value="<?= e((string) ($editProfile['tahun_lahir'] ?? '1956')) ?>" class="lc-input"/>
        </div>
      </div>

      <div class="lc-grid-3">
        <div class="lc-field">
          <label for="prof-jk" class="lc-label">Jenis Kelamin</label>
          <select id="prof-jk" name="jenis_kelamin" class="lc-select">
            <option value="P" <?= ($editProfile['jenis_kelamin'] ?? 'P') === 'P' ? 'selected' : '' ?>>Perempuan</option>
            <option value="L" <?= ($editProfile['jenis_kelamin'] ?? '') === 'L' ? 'selected' : '' ?>>Laki-laki</option>
          </select>
        </div>
        <div class="lc-field">
          <label for="prof-rw" class="lc-label">Wilayah RW *</label>
          <input id="prof-rw" type="text" name="wilayah_rw" required value="<?= e($editProfile['wilayah_rw'] ?? '') ?>" placeholder="Contoh: RW 03" class="lc-input"/>
        </div>
        <div class="lc-field">
          <label for="prof-mandiri" class="lc-label">Tingkat Kemandirian</label>
          <select id="prof-mandiri" name="kategori_kemandirian" class="lc-select">
            <?php foreach ($allowedBarthel as $b): ?>
              <option value="<?= e($b) ?>" <?= ($editProfile['kategori_kemandirian'] ?? 'Kategori A - Mandiri') === $b ? 'selected' : '' ?>><?= e($b) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <div class="lc-grid-2-tight">
        <div class="lc-field">
          <label for="prof-alamat" class="lc-label">Alamat Ringkas</label>
          <input id="prof-alamat" type="text" name="alamat_ringkas" value="<?= e($editProfile['alamat_ringkas'] ?? '') ?>" placeholder="Contoh: Jl. Tukangan No. 20" class="lc-input"/>
        </div>
        <div class="lc-field">
          <label for="prof-darurat" class="lc-label">Kontak Wali / Darurat</label>
          <input id="prof-darurat" type="text" name="kontak_darurat" value="<?= e($editProfile['kontak_darurat'] ?? '') ?>" placeholder="Contoh: Mbak Ani — 0812xxxx" class="lc-input"/>
        </div>
      </div>

      <div class="lc-field">
        <label for="prof-kondisi" class="lc-label">Catatan Kondisi Awal</label>
        <input id="prof-kondisi" type="text" name="catatan_kondisi" value="<?= e($editProfile['catatan_kondisi'] ?? '') ?>" placeholder="Contoh: Memakai kacamata baca, tensi rutin dipantau" class="lc-input"/>
      </div>

      <div class="lc-row-wrap">
        <button type="submit" class="lc-btn lc-btn-primary">Simpan Profil Lansia</button>
        <a href="<?= e(app_url('modules/pemeriksaan/index.php?tab=profiles')) ?>" class="lc-btn lc-btn-outline">Batal</a>
      </div>
    </form>
  </section>
<?php endif; ?>

<!-- Filter Pencarian -->
<section class="lc-card lc-card-sm">
  <form method="get" action="<?= e(app_url('modules/pemeriksaan/index.php')) ?>" class="lc-grid-4" style="align-items:end;">
    <input type="hidden" name="tab" value="<?= e($tab) ?>"/>
    <div class="lc-field">
      <label for="search-q" class="lc-label">Pencarian</label>
      <input id="search-q" type="text" name="q" value="<?= e($search) ?>" placeholder="Nama warga / kode / catatan..." class="lc-input"/>
    </div>
    <div class="lc-field">
      <label for="search-rw" class="lc-label">Wilayah RW</label>
      <select id="search-rw" name="rw" class="lc-select">
        <option value="">Semua RW</option>
        <?php foreach ($rwOptions as $rwOpt): ?>
          <option value="<?= e($rwOpt) ?>" <?= $filterRw === $rwOpt ? 'selected' : '' ?>><?= e($rwOpt) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <?php if ($tab === 'records'): ?>
      <div class="lc-field">
        <label for="search-rj" class="lc-label">Status Rujukan</label>
        <select id="search-rj" name="rujukan" class="lc-select">
          <option value="">Semua Status</option>
          <?php foreach ($allowedRujukan as $rj): ?>
            <option value="<?= e($rj) ?>" <?= $filterRujukan === $rj ? 'selected' : '' ?>><?= e($rj) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
    <?php endif; ?>
    <div class="lc-row-wrap">
      <button type="submit" class="lc-btn lc-btn-primary lc-flex-1">Filter</button>
      <?php if ($search !== '' || $filterRw !== '' || $filterRujukan !== ''): ?>
        <a href="<?= e(app_url('modules/pemeriksaan/index.php?tab=' . $tab)) ?>" class="lc-btn lc-btn-outline">Reset</a>
      <?php endif; ?>
    </div>
  </form>
</section>

<!-- Tabel Data -->
<?php if ($tab === 'records'): ?>
  <section class="lc-table-card">
    <?php if (empty($recordsList)): ?>
      <div class="lc-empty-state"><p class="lc-body">Belum ada data pemeriksaan yang sesuai filter.</p></div>
    <?php else: ?>
      <div class="lc-table-wrap">
        <table class="lc-table">
          <thead>
            <tr>
              <th>Tanggal</th>
              <th>Warga Lansia</th>
              <th>BB / TB / IMT</th>
              <th>Tensi &amp; Gula</th>
              <th>Rujukan</th>
              <th>Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($recordsList as $rec):
                $rjBadge = $rec['status_rujukan'] === 'Rujuk Puskesmas' ? 'lc-badge-error' : ($rec['status_rujukan'] === 'Pantau Kader' ? 'lc-badge-warning' : 'lc-badge-success');
            ?>
              <tr>
                <td class="tabular-nums"><?= e(format_tanggal_singkat_id($rec['tanggal_periksa'])) ?></td>
                <td>
                  <strong><?= e($rec['nama_lengkap']) ?></strong><br/>
                  <span class="lc-label-sm lc-mono"><?= e($rec['kode_warga']) ?></span> • <?= e($rec['wilayah_rw']) ?>
                </td>
                <td class="tabular-nums">
                  <?= number_format((float) $rec['berat_badan_kg'], 1) ?> kg
                  <?= $rec['tinggi_badan_cm'] !== null ? ' / ' . number_format((float) $rec['tinggi_badan_cm'], 0) . ' cm' : '' ?>
                  <?= $rec['imt'] !== null ? '<br/><span class="lc-label-sm">IMT ' . number_format((float) $rec['imt'], 1) . '</span>' : '' ?>
                </td>
                <td class="tabular-nums">
                  <strong><?= (int) $rec['tekanan_sistolik'] ?>/<?= (int) $rec['tekanan_diastolik'] ?></strong> mmHg<br/>
                  <span class="lc-label-sm">Gula: <?= $rec['gula_darah_mgdl'] !== null ? (int) $rec['gula_darah_mgdl'] . ' mg/dL' : '-' ?></span>
                </td>
                <td><span class="lc-badge <?= $rjBadge ?>"><?= e($rec['status_rujukan']) ?></span></td>
                <td>
                  <div class="lc-row-wrap">
                    <a href="<?= e(app_url('modules/warga/index.php?lansia_id=' . (int) $rec['lansia_id'])) ?>" class="lc-btn lc-btn-outline lc-btn-sm">KMS</a>
                    <a href="<?= e(app_url('modules/pemeriksaan/index.php?tab=records&action=edit&id=' . (int) $rec['id'])) ?>" class="lc-btn lc-btn-secondary lc-btn-sm">Ubah</a>
                    <form method="post" action="<?= e(app_url('modules/pemeriksaan/index.php?tab=records')) ?>" onsubmit="return confirm('Hapus catatan pemeriksaan ini?');">
                      <?= csrf_field() ?>
                      <input type="hidden" name="op" value="delete_record"/>
                      <input type="hidden" name="id" value="<?= (int) $rec['id'] ?>"/>
                      <button type="submit" class="lc-btn lc-btn-danger lc-btn-sm">Hapus</button>
                    </form>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <?= render_pagination($pager, 'modules/pemeriksaan/index.php', array_filter(['tab' => 'records', 'q' => $search, 'rw' => $filterRw, 'rujukan' => $filterRujukan])) ?>
    <?php endif; ?>
  </section>
<?php else: ?>
  <section class="lc-table-card">
    <?php if (empty($profilesList)): ?>
      <div class="lc-empty-state"><p class="lc-body">Belum ada profil lansia yang sesuai filter.</p></div>
    <?php else: ?>
      <div class="lc-table-wrap">
        <table class="lc-table">
          <thead>
            <tr>
              <th>Kode</th>
              <th>Nama Lansia</th>
              <th>Usia / JK</th>
              <th>RW &amp; Wali</th>
              <th>Kemandirian</th>
              <th>Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($profilesList as $p):
                $usia = (int) date('Y') - (int) $p['tahun_lahir'];
            ?>
              <tr>
                <td class="lc-mono"><?= e($p['kode_warga']) ?></td>
                <td><strong><?= e($p['nama_lengkap']) ?></strong><br/><span class="lc-label-sm"><?= e($p['alamat_ringkas'] ?: '-') ?></span></td>
                <td><?= $usia ?> th (<?= e($p['jenis_kelamin']) ?>)</td>
                <td><strong><?= e($p['wilayah_rw']) ?></strong><br/><span class="lc-label-sm"><?= e($p['kontak_darurat'] ?: '-') ?></span></td>
                <td><span class="lc-badge lc-badge-info"><?= e($p['kategori_kemandirian']) ?></span></td>
                <td>
                  <div class="lc-row-wrap">
                    <a href="<?= e(app_url('modules/warga/index.php?lansia_id=' . (int) $p['id'])) ?>" class="lc-btn lc-btn-outline lc-btn-sm">Lihat KMS</a>
                    <a href="<?= e(app_url('modules/pemeriksaan/index.php?tab=profiles&action=edit_profile&id=' . (int) $p['id'])) ?>" class="lc-btn lc-btn-secondary lc-btn-sm">Ubah</a>
                    <form method="post" action="<?= e(app_url('modules/pemeriksaan/index.php?tab=profiles')) ?>" onsubmit="return confirm('Hapus profil warga ini beserta riwayat pemeriksaannya?');">
                      <?= csrf_field() ?>
                      <input type="hidden" name="op" value="delete_profile"/>
                      <input type="hidden" name="id" value="<?= (int) $p['id'] ?>"/>
                      <button type="submit" class="lc-btn lc-btn-danger lc-btn-sm">Hapus</button>
                    </form>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <?= render_pagination($pager, 'modules/pemeriksaan/index.php', array_filter(['tab' => 'profiles', 'q' => $search, 'rw' => $filterRw])) ?>
    <?php endif; ?>
  </section>
<?php endif; ?>

<?php require __DIR__ . '/../../includes/admin_layout_end.php'; ?>
