<?php
/**
 * Floating Accessibility Widget (Pojok Kanan Agak Bawah).
 * Persisten di seluruh halaman publik, login, warga, dan admin kader.
 */
?>
<aside aria-label="Alat Bantu Aksesibilitas" class="lc-a11y-widget">
  <div id="a11y-panel" hidden class="lc-a11y-panel lc-card-panel">
    <div class="lc-row-between">
      <span class="lc-label">Bantuan Baca</span>
      <button id="a11y-close" type="button" aria-label="Tutup menu aksesibilitas" class="lc-btn lc-btn-secondary lc-btn-sm" style="min-width:44px;padding:6px 10px;">
        <?= lc_icon('close', 'lc-icon') ?>
      </button>
    </div>

    <button id="btn-font-scale" type="button" class="lc-btn lc-btn-secondary lc-btn-block" style="justify-content:space-between;">
      <span>Perbesar Tulisan (A+)</span>
      <span id="font-scale-badge" class="lc-mono">100%</span>
    </button>

    <button id="btn-high-contrast" type="button" aria-pressed="false" class="lc-btn lc-btn-secondary lc-btn-block" style="justify-content:space-between;">
      <span>Kontras Tinggi</span>
      <?= lc_icon('contrast', 'lc-icon') ?>
    </button>

    <button id="btn-read-page" type="button" aria-pressed="false" class="lc-btn lc-btn-primary lc-btn-block" style="justify-content:space-between;">
      <span id="read-page-label">Bacakan Halaman</span>
      <?= lc_icon('volume_up', 'lc-icon') ?>
    </button>

    <p id="a11y-live" aria-live="polite" class="lc-sr-only"></p>
  </div>

  <button id="a11y-toggle" type="button" aria-expanded="false" aria-controls="a11y-panel" class="lc-a11y-toggle">
    <?= lc_icon('accessibility_new', 'lc-icon') ?>
    <span>Aksesibilitas</span>
  </button>
</aside>
