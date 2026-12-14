<?php
/**
 * SC-04: Tanya Kader AI (Asisten Teks & Suara + Sitasi KM-XX + Eskalasi WhatsApp)
 * Sesuai PRD FR-05 & KB:
 * - Jawaban tervalidasi hanya dari posyandu_knowledge berstatus 'Disetujui'
 * - Input teks & mikrofon (SpeechRecognition id-ID) + fallback jika browser tidak mendukung
 * - Output teks + pemutar suara (speechSynthesis id-ID) + sitasi KM-XX + disclaimer non-medis
 * - Tombol permanen Hubungi Kader via WhatsApp + eskalasi otomatis jika di luar cakupan
 */

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/chatbot_engine.php';

start_secure_session();
$pdo = get_db();

// Fallback non-JS POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['question'])) {
    verify_csrf_or_abort();
    $res = process_chatbot_question($pdo, (string) $_POST['question'], (string) ($_POST['input_mode'] ?? 'text'));
    if (!empty($res['ok'])) {
        $_SESSION['chat_history'] = $_SESSION['chat_history'] ?? [];
        $_SESSION['chat_history'][] = [
            'question' => $res['question_display'],
            'reply'    => $res,
        ];
    } else {
        set_flash('error', $res['message'] ?? 'Mohon ketik pertanyaan terlebih dahulu.');
    }
    redirect('chatbot.php#chat-stream');
}

if (isset($_GET['reset_chat']) && $_GET['reset_chat'] === '1') {
    unset($_SESSION['chat_history']);
    redirect('chatbot.php');
}

// Ambil Quick Prompts resmi (Disetujui)
$quickPrompts = $pdo->query(
    "SELECT km_code, quick_prompt_label, title
     FROM posyandu_knowledge
     WHERE validation_status = 'Disetujui' AND is_quick_prompt = 1
     ORDER BY km_code ASC
     LIMIT 4"
)->fetchAll();

// Ambil kontak WhatsApp koordinator kader untuk eskalasi
$kaderUtama = $pdo->query(
    "SELECT nama_kontak, whatsapp, telepon, pesan_wa_default
     FROM kontak_layanan
     WHERE kategori = 'kader' AND is_active = 1 AND whatsapp IS NOT NULL
     ORDER BY urutan ASC LIMIT 1"
)->fetch();

$waNumber = $kaderUtama ? format_wa_number($kaderUtama['whatsapp']) : '6281234567890';
$waNama = $kaderUtama['nama_kontak'] ?? 'Ibu Hartini (Koordinator Kader)';
$waDefaultMsg = $kaderUtama['pesan_wa_default'] ?? 'Halo Kader Posyandu Bausasran, saya ingin bertanya mengenai layanan Posyandu Lansia.';

$chatHistory = $_SESSION['chat_history'] ?? [];
$pageTitle = 'Chatbot Tanya Kader';
$activeTab = 'chatbot';
$compactMain = true;
require __DIR__ . '/includes/header.php';
?>

<section class="lc-row-between" style="align-items:flex-end;">
  <div class="lc-stack-xs">
    <span class="lc-badge lc-badge-pill lc-badge-secondary" style="align-self:flex-start;">
      Asisten Pengetahuan Resmi (KM-01 s.d. KM-09)
    </span>
    <h1 class="lc-display">Tanya Kader AI</h1>
    <p class="lc-body-lg" style="max-width:62ch;">
      Tanyakan jadwal, syarat pemeriksaan, alur 5 meja, atau panduan gizi/senam lansia menggunakan ketikan atau suara.
    </p>
  </div>
  <?php if (!empty($chatHistory)): ?>
    <a href="<?= e(app_url('chatbot.php?reset_chat=1')) ?>" class="lc-btn lc-btn-outline lc-btn-sm">Bersihkan Percakapan</a>
  <?php endif; ?>
</section>

<!-- Tombol Pertanyaan Cepat (Quick Prompts) -->
<?php if (!empty($quickPrompts)): ?>
<section aria-label="Pertanyaan Cepat Posyandu" class="lc-stack-sm">
  <h2 class="lc-label" style="margin:0;">Pilih Pertanyaan Cepat:</h2>
  <div class="lc-filter-group">
    <?php foreach ($quickPrompts as $qp):
        $label = $qp['quick_prompt_label'] ?: $qp['title'];
    ?>
      <button type="button" data-prompt="<?= e($label) ?>" class="lc-filter-pill quick-prompt-btn">
        <?= e($label) ?>
      </button>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>

<!-- Peringatan Privasi UU PDP -->
<div id="privacy-warning-banner" hidden role="alert" class="lc-alert lc-alert-warning">
  <?= lc_icon('warning', 'lc-icon') ?>
  <span>Demi keamanan data pribadi (UU PDP), deretan angka menyerupai NIK/KK atau nomor HP telah disensor otomatis sebelum dicatat. Mohon tidak menulis NIK pada kolom chat.</span>
</div>

<!-- Stream Percakapan -->
<section aria-label="Riwayat Tanya Jawab Asisten" class="lc-card" style="gap:20px;">
  <div id="chat-stream" class="lc-chat-stream">
    <!-- Salam Pembuka Asisten -->
    <div class="lc-bubble-row">
      <div class="lc-bubble is-bot" style="max-width:100%;width:100%;">
        <div class="lc-row-between">
          <span class="lc-badge lc-badge-secondary">Asisten Resmi Posyandu Bausasran</span>
          <span class="lc-label-sm">Siap Membantu</span>
        </div>
        <p class="lc-body-lg" style="color:var(--lc-on-surface);">
          Sugeng rawuh Bapak/Ibu. Silakan tekan tombol pertanyaan cepat di atas, ketik pertanyaan Anda, atau gunakan tombol <strong>Bicara (Mikrofon)</strong> di bawah ini.
        </p>
        <p class="lc-label-sm" style="margin:0;color:var(--lc-on-surface-variant);">
          Catatan: Jawaban hanya merujuk pada dokumen tervalidasi kader dan bersifat edukasi layanan Posyandu (bukan diagnosis medis).
        </p>
      </div>
    </div>

    <?php foreach ($chatHistory as $item):
        $q = $item['question'];
        $r = $item['reply'];
        $waText = rawurlencode('Halo Kader Posyandu Bausasran, saya ingin bertanya lebih lanjut mengenai: "' . $q . '"');
        $waItemHref = 'https://wa.me/' . rawurlencode($waNumber) . '?text=' . $waText;
    ?>
      <div class="lc-bubble-row is-user">
        <div class="lc-bubble is-user">
          <p style="margin:0;font-size:1.0625rem;font-weight:500;"><?= e($q) ?></p>
          <span class="lc-label-sm" style="opacity:0.85;text-align:right;"><?= e($r['time_label'] ?? '') ?> • Terkirim</span>
        </div>
      </div>

      <div class="lc-bubble-row">
        <?php if (($r['type'] ?? '') === 'medical_guardrail'): ?>
          <div class="lc-bubble is-bot is-guardrail" role="alert" style="max-width:100%;width:100%;">
            <span class="lc-badge lc-badge-warning" style="align-self:flex-start;">Peringatan Keamanan Medis</span>
            <h3 class="lc-h3"><?= e($r['title']) ?></h3>
            <p class="lc-body-lg" style="color:var(--lc-on-surface);"><?= e($r['response_text']) ?></p>
            <div class="lc-row-wrap">
              <a href="tel:119" class="lc-btn lc-btn-danger lc-btn-sm">Darurat PSC 119</a>
              <a href="<?= e($waItemHref) ?>" target="_blank" rel="noopener noreferrer" class="lc-btn lc-btn-whatsapp lc-btn-sm">Hubungi Kader via WhatsApp</a>
            </div>
          </div>
        <?php elseif (($r['type'] ?? '') === 'matched'):
            $speakTxt = ($r['title'] ?? '') . '. ' . implode(' ', $r['content_lines'] ?? []);
        ?>
          <div class="lc-bubble is-bot" style="max-width:100%;width:100%;">
            <div class="lc-row-between">
              <span class="lc-badge lc-badge-success">Sumber: <?= e($r['km_code']) ?> — <?= e($r['category']) ?></span>
              <span class="lc-label-sm"><?= e($r['time_label'] ?? '') ?></span>
            </div>
            <h3 class="lc-h3"><?= e($r['title']) ?></h3>
            <div class="lc-stack-xs">
              <?php foreach (($r['content_lines'] ?? []) as $line): ?>
                <p class="lc-body" style="color:var(--lc-on-surface);"><?= e($line) ?></p>
              <?php endforeach; ?>
            </div>
            <?php if (!empty($r['extra_note'])): ?>
              <div class="lc-alert lc-alert-info" style="padding:10px 14px;">
                <span><?= e($r['extra_note']) ?></span>
              </div>
            <?php endif; ?>
            <p class="lc-label-sm" style="margin:0;color:var(--lc-on-surface-variant);">
              Catatan: Informasi bersifat edukasi layanan Posyandu, bukan pengganti konsultasi dokter.
            </p>
            <div class="lc-row-wrap">
              <button type="button" class="lc-btn lc-btn-secondary lc-btn-sm btn-speak-reply" data-speak="<?= e($speakTxt) ?>">Bacakan Jawaban</button>
              <a href="<?= e($waItemHref) ?>" target="_blank" rel="noopener noreferrer" class="lc-btn lc-btn-whatsapp lc-btn-sm">Tanya Kader via WhatsApp</a>
            </div>
          </div>
        <?php else: ?>
          <div class="lc-bubble is-bot" style="max-width:100%;width:100%;border-color:var(--lc-warning);">
            <span class="lc-badge lc-badge-warning" style="align-self:flex-start;">Di Luar Cakupan Basis Pengetahuan</span>
            <h3 class="lc-h3"><?= e($r['title']) ?></h3>
            <p class="lc-body" style="color:var(--lc-on-surface);"><?= e($r['response_text']) ?></p>
            <div class="lc-row-wrap">
              <a href="<?= e($waItemHref) ?>" target="_blank" rel="noopener noreferrer" class="lc-btn lc-btn-whatsapp lc-btn-sm">Hubungi Kader via WhatsApp</a>
            </div>
          </div>
        <?php endif; ?>
      </div>
    <?php endforeach; ?>
  </div>

  <!-- Error Jaringan & Tombol Coba Lagi -->
  <div id="chat-network-error" hidden role="alert" class="lc-alert lc-alert-error" style="justify-content:space-between;align-items:center;flex-wrap:wrap;">
    <span>Koneksi terganggu saat mengirim pertanyaan. Silakan coba muat ulang atau kirim ulang.</span>
    <button id="chat-retry-btn" type="button" class="lc-btn lc-btn-outline lc-btn-sm">Coba Lagi</button>
  </div>

  <!-- Form Tanya Kader -->
  <form id="elder-chat-form" method="post" action="<?= e(app_url('chatbot.php')) ?>" data-wa-kader="<?= e($waNumber) ?>" class="lc-stack-sm" style="padding-top:12px;border-top:1px solid var(--lc-outline);">
    <?= csrf_field() ?>
    <div class="lc-field">
      <label for="chat-question-input" class="lc-label">Tulis atau Ucapkan Pertanyaan Anda</label>
      <input
        id="chat-question-input"
        name="question"
        type="text"
        required
        maxlength="500"
        placeholder="Contoh: Apa syarat cek gula darah puasa atau kapan jadwal RW 03?"
        class="lc-input"
      />
    </div>

    <p id="voice-status-note" hidden role="status" class="lc-label-sm" style="margin:0;color:var(--lc-warning);"></p>

    <div class="lc-row-wrap">
      <button type="submit" class="lc-btn lc-btn-primary lc-flex-1">
        <?= lc_icon('send', 'lc-icon') ?>
        <span>Kirim Pertanyaan</span>
      </button>
      <button id="mic-button" type="button" aria-pressed="false" class="lc-btn lc-btn-secondary">
        <?= lc_icon('mic', 'lc-icon') ?>
        <span>Bicara (Suara)</span>
      </button>
    </div>
  </form>
</section>

<!-- Panel Permanen Eskalasi WhatsApp Kader & Direktori Darurat -->
<section aria-label="Eskalasi Langsung ke Kader Posyandu" class="lc-card lc-card-secondary" style="flex-direction:row;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:16px;">
  <div class="lc-stack-xs" style="max-width:600px;">
    <h2 class="lc-h3">Butuh Penjelasan Lebih Lanjut dari Kader?</h2>
    <p class="lc-body">
      Hubungi langsung <strong><?= e($waNama) ?></strong> melalui WhatsApp atau lihat daftar kontak kader per RW dan nomor darurat medis.
    </p>
  </div>
  <div class="lc-row-wrap">
    <a href="https://wa.me/<?= e($waNumber) ?>?text=<?= rawurlencode($waDefaultMsg) ?>" target="_blank" rel="noopener noreferrer" class="lc-btn lc-btn-whatsapp">
      <?= lc_icon('chat', 'lc-icon') ?>
      <span>Hubungi Kader via WhatsApp</span>
    </a>
    <a href="<?= e(app_url('bantuan.php')) ?>" class="lc-btn lc-btn-outline">
      <?= lc_icon('contact_phone', 'lc-icon') ?>
      <span>Kontak Kader &amp; Darurat</span>
    </a>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
