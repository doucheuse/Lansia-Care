/**
 * Lansia Care — Script Interaktif & Aksesibilitas
 * 1. Floating Accessibility Widget (Perbesar Tulisan A+, Kontras Tinggi, Bacakan Halaman)
 * 2. Navigasi Drawer Admin Mobile
 * 3. Filter Status Jadwal (jadwal.php)
 * 4. Login Multi-Role Tab & Toggle Password (login.php)
 * 5. Checklist Perlengkapan Persisten (info-layanan.php)
 * 6. Chatbot AI Teks & Suara + Eskalasi WhatsApp (chatbot.php)
 */
(function () {
  'use strict';

  function getCsrfToken() {
    var meta = document.querySelector('meta[name="csrf-token"]');
    return meta ? meta.getAttribute('content') || '' : '';
  }

  function getBaseUrl() {
    var meta = document.querySelector('meta[name="base-url"]');
    return meta ? (meta.getAttribute('content') || '').replace(/\/+$/, '') : '';
  }

  function escapeHtml(str) {
    var div = document.createElement('div');
    div.textContent = str == null ? '' : String(str);
    return div.innerHTML;
  }

  function savePref(k, v) {
    try { localStorage.setItem(k, v); } catch (_) {}
  }

  function loadPref(k) {
    try { return localStorage.getItem(k); } catch (_) { return null; }
  }

  // 1. Floating Accessibility Widget
  function initAccessibilityWidget() {
    var panel = document.getElementById('a11y-panel');
    var toggle = document.getElementById('a11y-toggle');
    var closeBtn = document.getElementById('a11y-close');
    var fontBtn = document.getElementById('btn-font-scale');
    var fontBadge = document.getElementById('font-scale-badge');
    var hcBtn = document.getElementById('btn-high-contrast');
    var readBtn = document.getElementById('btn-read-page');
    var readLabel = document.getElementById('read-page-label');
    var live = document.getElementById('a11y-live');

    var scales = [100, 120, 140];
    var scaleIdx = 0;

    var savedScale = parseInt(loadPref('lc_font_scale') || '100', 10);
    if (scales.indexOf(savedScale) !== -1) {
      scaleIdx = scales.indexOf(savedScale);
      document.documentElement.style.fontSize = savedScale + '%';
      if (fontBadge) fontBadge.textContent = savedScale + '%';
    }

    if (loadPref('lc_hc') === '1') {
      document.body.classList.add('high-contrast');
      if (hcBtn) hcBtn.setAttribute('aria-pressed', 'true');
    }

    if (!panel || !toggle) return;

    toggle.addEventListener('click', function () {
      var isHidden = panel.hasAttribute('hidden');
      if (isHidden) {
        panel.removeAttribute('hidden');
        toggle.setAttribute('aria-expanded', 'true');
      } else {
        panel.setAttribute('hidden', '');
        toggle.setAttribute('aria-expanded', 'false');
      }
    });

    if (closeBtn) {
      closeBtn.addEventListener('click', function () {
        panel.setAttribute('hidden', '');
        toggle.setAttribute('aria-expanded', 'false');
        toggle.focus();
      });
    }

    if (fontBtn) {
      fontBtn.addEventListener('click', function () {
        scaleIdx = (scaleIdx + 1) % scales.length;
        var val = scales[scaleIdx];
        document.documentElement.style.fontSize = val + '%';
        if (fontBadge) fontBadge.textContent = val + '%';
        savePref('lc_font_scale', String(val));
        if (live) live.textContent = 'Ukuran tulisan diatur ke ' + val + ' persen';
      });
    }

    if (hcBtn) {
      hcBtn.addEventListener('click', function () {
        var active = document.body.classList.toggle('high-contrast');
        hcBtn.setAttribute('aria-pressed', active ? 'true' : 'false');
        savePref('lc_hc', active ? '1' : '0');
        if (live) live.textContent = active ? 'Mode kontras tinggi aktif' : 'Mode kontras tinggi nonaktif';
      });
    }

    if (readBtn) {
      readBtn.addEventListener('click', function () {
        if (!('speechSynthesis' in window)) {
          if (live) live.textContent = 'Pembacaan suara tidak tersedia di perangkat ini.';
          alert('Pembacaan suara tidak tersedia di browser atau perangkat ini.');
          return;
        }
        if (window.speechSynthesis.speaking) {
          window.speechSynthesis.cancel();
          readBtn.setAttribute('aria-pressed', 'false');
          if (readLabel) readLabel.textContent = 'Bacakan Halaman';
          return;
        }
        var mainEl = document.getElementById('main-content');
        var textToRead = mainEl ? mainEl.innerText : document.body.innerText;
        var utter = new SpeechSynthesisUtterance(textToRead);
        utter.lang = 'id-ID';
        utter.rate = 0.94;
        utter.onend = function () {
          readBtn.setAttribute('aria-pressed', 'false');
          if (readLabel) readLabel.textContent = 'Bacakan Halaman';
        };
        utter.onerror = function () {
          readBtn.setAttribute('aria-pressed', 'false');
          if (readLabel) readLabel.textContent = 'Bacakan Halaman';
          if (live) live.textContent = 'Pembacaan suara Bahasa Indonesia tidak tersedia di perangkat ini.';
        };
        readBtn.setAttribute('aria-pressed', 'true');
        if (readLabel) readLabel.textContent = 'Hentikan Suara';
        window.speechSynthesis.speak(utter);
      });
    }
  }

  // 2. Admin Mobile Sidebar Toggle
  function initAdminSidebar() {
    var toggle = document.getElementById('admin-menu-toggle');
    var sidebar = document.getElementById('admin-sidebar');
    if (!toggle || !sidebar) return;
    toggle.addEventListener('click', function () {
      var open = sidebar.classList.toggle('is-open');
      toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
  }

  // 3. Schedule Filter Pills (jadwal.php)
  function initScheduleFilters() {
    var filterBtns = document.querySelectorAll('.lc-schedule-filter');
    var cards = document.querySelectorAll('.schedule-card');
    var emptyNotice = document.getElementById('schedule-empty-filter');
    if (!filterBtns.length || !cards.length) return;

    filterBtns.forEach(function (btn) {
      btn.addEventListener('click', function () {
        var f = btn.getAttribute('data-filter');
        filterBtns.forEach(function (b) {
          var active = b === btn;
          b.setAttribute('aria-pressed', active ? 'true' : 'false');
          b.classList.toggle('is-active', active);
        });
        var visibleCount = 0;
        cards.forEach(function (card) {
          var match = (f === 'all' || card.getAttribute('data-status') === f);
          if (match) {
            card.removeAttribute('hidden');
            visibleCount++;
          } else {
            card.setAttribute('hidden', '');
          }
        });
        if (emptyNotice) {
          if (visibleCount === 0) emptyNotice.removeAttribute('hidden');
          else emptyNotice.setAttribute('hidden', '');
        }
      });
    });
  }

  // 4. Login Multi-Role Tabs & Visibility Toggle (login.php)
  function initLoginForm() {
    var btnUser = document.getElementById('role-user');
    var btnKader = document.getElementById('role-kader');
    var roleInput = document.getElementById('login-role');
    var idLabel = document.getElementById('id-label');
    var idInput = document.getElementById('login-id');
    var pinInput = document.getElementById('login-pin');
    var submitLabel = document.getElementById('submit-label');
    var togglePin = document.getElementById('toggle-pin');

    if (btnUser && btnKader && roleInput) {
      var applyRole = function (role) {
        var isUser = role === 'user';
        roleInput.value = isUser ? 'user' : 'pengelola';
        btnUser.setAttribute('aria-selected', isUser ? 'true' : 'false');
        btnKader.setAttribute('aria-selected', !isUser ? 'true' : 'false');
        if (idLabel) {
          idLabel.textContent = isUser ? 'Nomor HP atau ID Warga' : 'Username / ID Kader Posyandu';
        }
        if (idInput) {
          idInput.placeholder = isUser ? 'Contoh: 081234567899 atau warga' : 'Contoh: kader';
        }
        if (pinInput) {
          pinInput.placeholder = isUser ? 'Masukkan PIN / Kata Sandi' : 'Masukkan Kata Sandi Kader';
        }
        if (submitLabel) {
          submitLabel.textContent = isUser ? 'Masuk ke Catatan Sehatku' : 'Masuk ke Dashboard Kader';
        }
      };

      btnUser.addEventListener('click', function () { applyRole('user'); });
      btnKader.addEventListener('click', function () { applyRole('pengelola'); });
    }

    if (togglePin && pinInput) {
      togglePin.addEventListener('click', function () {
        var isHidden = pinInput.type === 'password';
        pinInput.type = isHidden ? 'text' : 'password';
        togglePin.setAttribute('aria-label', isHidden ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
        var iconShow = togglePin.querySelector('[data-icon-show]');
        var iconHide = togglePin.querySelector('[data-icon-hide]');
        if (iconShow && iconHide) {
          if (isHidden) {
            iconShow.setAttribute('hidden', '');
            iconHide.removeAttribute('hidden');
          } else {
            iconHide.setAttribute('hidden', '');
            iconShow.removeAttribute('hidden');
          }
        }
      });
    }
  }

  // 5. Checklist Perlengkapan Persisten (info-layanan.php)
  function initChecklistPersistence() {
    var checkboxes = document.querySelectorAll('.elder-checklist-item');
    if (!checkboxes.length) return;
    var STORAGE_KEY = 'lansia_care_checklist_v1';
    var state = {};
    try {
      state = JSON.parse(localStorage.getItem(STORAGE_KEY) || '{}');
    } catch (_) {
      state = {};
    }

    checkboxes.forEach(function (cb) {
      var key = cb.getAttribute('data-check-key');
      if (key && Object.prototype.hasOwnProperty.call(state, key)) {
        cb.checked = Boolean(state[key]);
      }
      cb.addEventListener('change', function () {
        if (key) {
          state[key] = cb.checked;
          savePref(STORAGE_KEY, JSON.stringify(state));
        }
      });
    });
  }

  // 6. Chatbot AI Teks & Suara + Eskalasi WhatsApp (chatbot.php)
  function speakAnswerText(text, btn) {
    if (!('speechSynthesis' in window)) {
      alert('Pembacaan suara tidak tersedia di perangkat ini.');
      return;
    }
    if (window.speechSynthesis.speaking) {
      window.speechSynthesis.cancel();
      if (btn) btn.setAttribute('aria-pressed', 'false');
      return;
    }
    var utter = new SpeechSynthesisUtterance(text);
    utter.lang = 'id-ID';
    utter.rate = 0.92;
    if (btn) btn.setAttribute('aria-pressed', 'true');
    utter.onend = function () {
      if (btn) btn.setAttribute('aria-pressed', 'false');
    };
    window.speechSynthesis.speak(utter);
  }

  function appendUserBubble(stream, text, timeLabel) {
    var row = document.createElement('div');
    row.className = 'lc-bubble-row is-user';
    row.innerHTML =
      '<div class="lc-bubble is-user">' +
      '  <p style="margin:0;font-size:1.0625rem;font-weight:500;">' + escapeHtml(text) + '</p>' +
      '  <span class="lc-label-sm" style="opacity:0.85;text-align:right;">' + escapeHtml(timeLabel) + ' • Terkirim</span>' +
      '</div>';
    stream.appendChild(row);
  }

  function appendBotBubble(stream, data, waNumber) {
    var row = document.createElement('div');
    row.className = 'lc-bubble-row';
    var waQuery = 'Halo Kader Posyandu Bausasran, saya ingin bertanya lebih lanjut mengenai: "' + (data.question_display || '') + '"';
    var waHref = 'https://wa.me/' + encodeURIComponent(waNumber) + '?text=' + encodeURIComponent(waQuery);

    if (data.type === 'medical_guardrail') {
      row.innerHTML =
        '<div class="lc-bubble is-bot is-guardrail" role="alert" style="max-width:100%;width:100%;">' +
        '  <div class="lc-row-between">' +
        '    <span class="lc-badge lc-badge-warning">Peringatan Keamanan Medis</span>' +
        '    <span class="lc-label-sm">' + escapeHtml(data.time_label || '') + '</span>' +
        '  </div>' +
        '  <h3 class="lc-h3">' + escapeHtml(data.title) + '</h3>' +
        '  <p class="lc-body-lg" style="color:var(--lc-on-surface);">' + escapeHtml(data.response_text) + '</p>' +
        '  <div class="lc-row-wrap">' +
        '    <a href="tel:119" class="lc-btn lc-btn-danger lc-btn-sm">Darurat PSC 119</a>' +
        '    <a href="' + escapeHtml(waHref) + '" target="_blank" rel="noopener noreferrer" data-log-id="' + escapeHtml(data.log_id || '') + '" class="lc-btn lc-btn-whatsapp lc-btn-sm lc-wa-escalate">Hubungi Kader via WhatsApp</a>' +
        '  </div>' +
        '</div>';
    } else if (data.type === 'matched') {
      var linesHtml = (data.content_lines || []).map(function (line) {
        return '<p class="lc-body" style="color:var(--lc-on-surface);">' + escapeHtml(line) + '</p>';
      }).join('');
      var extraHtml = data.extra_note
        ? '<div class="lc-alert lc-alert-info" style="padding:10px 14px;"><span>' + escapeHtml(data.extra_note) + '</span></div>'
        : '';
      var speakStr = (data.title || '') + '. ' + (data.content_lines || []).join(' ');

      row.innerHTML =
        '<div class="lc-bubble is-bot" style="max-width:100%;width:100%;">' +
        '  <div class="lc-row-between">' +
        '    <span class="lc-badge lc-badge-success">Sumber: ' + escapeHtml(data.km_code) + ' — ' + escapeHtml(data.category) + '</span>' +
        '    <span class="lc-label-sm">' + escapeHtml(data.time_label || '') + '</span>' +
        '  </div>' +
        '  <h3 class="lc-h3">' + escapeHtml(data.title) + '</h3>' +
        '  <div class="lc-stack-xs">' + linesHtml + '</div>' +
           extraHtml +
        '  <p class="lc-label-sm" style="color:var(--lc-on-surface-variant);">Catatan: Informasi bersifat edukasi layanan Posyandu, bukan pengganti konsultasi dokter.</p>' +
        '  <div class="lc-row-wrap">' +
        '    <button type="button" class="lc-btn lc-btn-secondary lc-btn-sm btn-speak-reply" data-speak="' + escapeHtml(speakStr) + '">Bacakan Jawaban</button>' +
        '    <a href="' + escapeHtml(waHref) + '" target="_blank" rel="noopener noreferrer" data-log-id="' + escapeHtml(data.log_id || '') + '" class="lc-btn lc-btn-whatsapp lc-btn-sm lc-wa-escalate">Tanya Kader via WhatsApp</a>' +
        '  </div>' +
        '</div>';
    } else {
      row.innerHTML =
        '<div class="lc-bubble is-bot" style="max-width:100%;width:100%;border-color:var(--lc-warning);">' +
        '  <div class="lc-row-between">' +
        '    <span class="lc-badge lc-badge-warning">Di Luar Cakupan Basis Pengetahuan</span>' +
        '    <span class="lc-label-sm">' + escapeHtml(data.time_label || '') + '</span>' +
        '  </div>' +
        '  <h3 class="lc-h3">' + escapeHtml(data.title) + '</h3>' +
        '  <p class="lc-body" style="color:var(--lc-on-surface);">' + escapeHtml(data.response_text) + '</p>' +
        '  <div class="lc-row-wrap">' +
        '    <a href="' + escapeHtml(waHref) + '" target="_blank" rel="noopener noreferrer" data-log-id="' + escapeHtml(data.log_id || '') + '" class="lc-btn lc-btn-whatsapp lc-btn-sm lc-wa-escalate">Hubungi Kader via WhatsApp</a>' +
        '  </div>' +
        '</div>';
    }

    stream.appendChild(row);
  }

  function initChatbot() {
    var form = document.getElementById('elder-chat-form');
    var input = document.getElementById('chat-question-input');
    var stream = document.getElementById('chat-stream');
    var micBtn = document.getElementById('mic-button');
    var voiceStatus = document.getElementById('voice-status-note');
    var privacyAlert = document.getElementById('privacy-warning-banner');
    var errorBox = document.getElementById('chat-network-error');
    var retryBtn = document.getElementById('chat-retry-btn');

    if (!form || !input || !stream) return;

    var waNumber = form.getAttribute('data-wa-kader') || '6281234567890';
    var currentMode = 'text';
    var lastFailedQuestion = '';

    var SpeechRecognition = window.SpeechRecognition || window.webkitSpeechRecognition;
    if (micBtn && !SpeechRecognition) {
      micBtn.setAttribute('hidden', '');
      if (voiceStatus) {
        voiceStatus.removeAttribute('hidden');
        voiceStatus.textContent = 'Fitur suara tidak didukung di browser ini. Silakan ketik pertanyaan Anda.';
      }
    }

    async function submitQuestion(rawText, mode) {
      var trimmed = rawText.trim();
      if (!trimmed) {
        input.focus();
        return;
      }

      if (errorBox) errorBox.setAttribute('hidden', '');
      var submitBtn = form.querySelector('button[type="submit"]');
      if (submitBtn) {
        submitBtn.disabled = true;
        submitBtn.setAttribute('data-orig-text', submitBtn.textContent);
        submitBtn.textContent = 'Mencari jawaban...';
      }

      try {
        var body = new URLSearchParams();
        body.append('question', trimmed);
        body.append('input_mode', mode || 'text');
        body.append('csrf_token', getCsrfToken());

        var res = await fetch(getBaseUrl() + '/modules/chat/ask.php', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
            'X-Requested-With': 'XMLHttpRequest'
          },
          body: body.toString()
        });

        if (!res.ok) throw new Error('HTTP ' + res.status);
        var data = await res.json();
        if (!data.ok) {
          alert(data.message || 'Mohon ketik pertanyaan Anda terlebih dahulu.');
          return;
        }

        if (privacyAlert) {
          if (data.privacy_warning) privacyAlert.removeAttribute('hidden');
          else privacyAlert.setAttribute('hidden', '');
        }

        appendUserBubble(stream, data.question_display || trimmed, data.time_label || 'Baru saja');
        appendBotBubble(stream, data, waNumber);
        input.value = '';
        currentMode = 'text';
        lastFailedQuestion = '';
        if (stream.lastElementChild) {
          stream.lastElementChild.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        }
      } catch (_) {
        lastFailedQuestion = trimmed;
        if (errorBox) errorBox.removeAttribute('hidden');
      } finally {
        if (submitBtn) {
          submitBtn.disabled = false;
          submitBtn.textContent = submitBtn.getAttribute('data-orig-text') || 'Kirim Pertanyaan';
        }
      }
    }

    form.addEventListener('submit', function (e) {
      e.preventDefault();
      submitQuestion(input.value, currentMode);
    });

    if (retryBtn) {
      retryBtn.addEventListener('click', function () {
        if (lastFailedQuestion) submitQuestion(lastFailedQuestion, currentMode);
      });
    }

    document.querySelectorAll('.quick-prompt-btn').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var promptText = btn.getAttribute('data-prompt') || '';
        if (promptText) {
          input.value = promptText;
          submitQuestion(promptText, 'text');
        }
      });
    });

    if (micBtn && SpeechRecognition) {
      micBtn.addEventListener('click', function () {
        try {
          var rec = new SpeechRecognition();
          rec.lang = 'id-ID';
          rec.interimResults = false;
          micBtn.setAttribute('aria-pressed', 'true');
          if (voiceStatus) {
            voiceStatus.removeAttribute('hidden');
            voiceStatus.textContent = 'Mendengarkan suara Anda... Silakan berbicara.';
          }
          rec.onresult = function (evt) {
            var transcript = evt.results[0][0].transcript;
            input.value = transcript;
            currentMode = 'voice';
            if (voiceStatus) voiceStatus.setAttribute('hidden', '');
            submitQuestion(transcript, 'voice');
          };
          rec.onerror = function () {
            if (voiceStatus) {
              voiceStatus.removeAttribute('hidden');
              voiceStatus.textContent = 'Fitur suara tidak tersedia atau izin mikrofon ditolak. Silakan ketik pertanyaan Anda.';
            }
          };
          rec.onend = function () {
            micBtn.setAttribute('aria-pressed', 'false');
          };
          rec.start();
        } catch (_) {
          if (voiceStatus) {
            voiceStatus.removeAttribute('hidden');
            voiceStatus.textContent = 'Fitur suara tidak didukung di perangkat ini. Silakan ketik pertanyaan Anda.';
          }
        }
      });
    }

    stream.addEventListener('click', function (e) {
      var speakBtn = e.target.closest('.btn-speak-reply');
      if (speakBtn) {
        var txt = speakBtn.getAttribute('data-speak') || '';
        if (txt) speakAnswerText(txt, speakBtn);
        return;
      }
      var waLink = e.target.closest('.lc-wa-escalate');
      if (waLink) {
        var logId = waLink.getAttribute('data-log-id');
        if (logId) {
          var payload = new URLSearchParams();
          payload.append('log_id', logId);
          payload.append('csrf_token', getCsrfToken());
          fetch(getBaseUrl() + '/modules/chat/log_escalation.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
            body: payload.toString(),
            keepalive: true
          }).catch(function () {});
        }
      }
    });
  }

  // 7. Modal Konfirmasi Kehadiran Posyandu
  function initAttendanceModal() {
    var modal = document.getElementById('modal-konfirmasi-hadir');
    var form = document.getElementById('form-konfirmasi-hadir');
    var feedback = document.getElementById('konfirmasi-feedback');
    if (!modal) return;

    document.querySelectorAll('[data-open-modal="modal-konfirmasi-hadir"]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var jadwalId = btn.getAttribute('data-jadwal-id');
        var select = form ? form.querySelector('select[name="jadwal_id"]') : null;
        if (jadwalId && select) select.value = jadwalId;
        modal.removeAttribute('hidden');
      });
    });

    document.querySelectorAll('[data-close-modal="modal-konfirmasi-hadir"]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        modal.setAttribute('hidden', '');
      });
    });

    if (form) {
      form.addEventListener('submit', async function (e) {
        e.preventDefault();
        var formData = new FormData(form);
        formData.append('csrf_token', getCsrfToken());
        try {
          var res = await fetch(getBaseUrl() + '/modules/chat/confirm_attendance.php', {
            method: 'POST',
            body: formData
          });
          var data = await res.json();
          if (feedback) {
            feedback.removeAttribute('hidden');
            feedback.className = 'lc-alert ' + (data.ok ? 'lc-alert-success' : 'lc-alert-error');
            feedback.textContent = data.message || 'Gagal memproses konfirmasi.';
            if (data.ok) form.reset();
          }
        } catch (_) {
          if (feedback) {
            feedback.removeAttribute('hidden');
            feedback.className = 'lc-alert lc-alert-error';
            feedback.textContent = 'Koneksi terganggu. Silakan coba lagi.';
          }
        }
      });
    }
  }

  document.addEventListener('DOMContentLoaded', function () {
    initAccessibilityWidget();
    initAdminSidebar();
    initScheduleFilters();
    initLoginForm();
    initChecklistPersistence();
    initChatbot();
    initAttendanceModal();
  });
})();
