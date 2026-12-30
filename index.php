<?php
/**
 * eResources Manager — Responsive Admin Control Panel
 * Manage section heading, CTA link, item list, ordering, and logo/image uploads for Poltek OPAC.
 */

defined('INDEX_AUTH') or die('Direct access is not allowed!');

require_once SB . 'admin/default/session.inc.php';
require_once SB . 'admin/default/session_check.inc.php';
require_once SIMBIO . 'simbio_DB/simbio_dbop.inc.php';
require_once __DIR__ . '/helper.php';

$can_read  = utility::havePrivilege('system', 'r');
$can_write = utility::havePrivilege('system', 'w');

if (!$can_read) {
    die('<div class="errorBox">' . __('You are not authorized to view this section') . '</div>');
}

if (empty($_SESSION['er_mgr_csrf'])) {
    $_SESSION['er_mgr_csrf'] = bin2hex(random_bytes(24));
}
$csrfToken = $_SESSION['er_mgr_csrf'];

// -------------------------------------------------------------------------
// AJAX API Endpoints (Save, Upload Image, Reset)
// -------------------------------------------------------------------------
$api = (string) ($_GET['er_api'] ?? '');
if ($api !== '') {
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    header('Content-Type: application/json; charset=utf-8');

    if (!$can_write) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'message' => 'Hak akses tulis modul System diperlukan.']);
        exit;
    }

    $sentCsrf = (string) ($_SERVER['HTTP_X_ER_CSRF'] ?? ($_POST['er_csrf'] ?? ''));
    if (!hash_equals($csrfToken, $sentCsrf)) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'message' => 'Token keamanan kedaluwarsa. Muat ulang halaman.']);
        exit;
    }

    if ($api === 'upload') {
        $res = EResourcesManagerHelper::handleImageUpload($_FILES['image'] ?? []);
        echo json_encode($res, JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($api === 'reset') {
        $def = EResourcesManagerHelper::defaultConfig();
        $res = EResourcesManagerHelper::saveConfig($dbs, $def);
        if (!empty($res['ok'])) {
            $res['message'] = 'Konfigurasi dikembalikan ke default.';
        }
        echo json_encode($res, JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($api === 'save') {
        $rawBody = file_get_contents('php://input');
        $decoded = json_decode((string) $rawBody, true);
        if (!is_array($decoded)) {
            http_response_code(400);
            echo json_encode(['ok' => false, 'message' => 'Payload JSON tidak valid.']);
            exit;
        }
        $res = EResourcesManagerHelper::saveConfig($dbs, $decoded);
        echo json_encode($res, JSON_UNESCAPED_UNICODE);
        exit;
    }

    http_response_code(400);
    echo json_encode(['ok' => false, 'message' => 'Endpoint tidak dikenal.']);
    exit;
}

$config = EResourcesManagerHelper::loadConfig($dbs);
$configJson = json_encode($config, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
$baseUrl = $_SERVER['PHP_SELF'] . '?mod=' . urlencode((string) ($_GET['mod'] ?? 'system')) . '&id=' . urlencode((string) ($_GET['id'] ?? ''));
$swbBase = rtrim((string) SWB, '/') . '/';
?>
<style>
/* hallmark: v2.0.0 | scope: app | theme: poltek-editorial-admin | genre: modern-minimal | signature: responsive eResources manager with live OPAC strip preview */
/* critique: clean 2-column management workspace with strict :root tokens, instant :focus-visible, zero transition:all, and mobile-first responsive grid */

:root {
  --er-bg: #F1F5F9;
  --er-surface: #FFFFFF;
  --er-surface-2: #F8FAFC;
  --er-ink: #0F172A;
  --er-ink-2: #334155;
  --er-muted: #64748B;
  --er-accent: #132347;
  --er-accent-hover: #1E3A6D;
  --er-accent-soft: #EFF6FF;
  --er-highlight: #D97706;
  --er-success: #047857;
  --er-danger: #B91C1C;
  --er-danger-soft: #FEF2F2;
  --er-border: #E2E8F0;
  --er-border-strong: #CBD5E1;
  --er-font-sans: "Plus Jakarta Sans", -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
  --er-radius-sm: 6px;
  --er-radius-md: 10px;
  --er-radius-lg: 14px;
}

.er-app {
  font-family: var(--er-font-sans);
  color: var(--er-ink);
  background: var(--er-bg);
  border: 1px solid var(--er-border);
  border-radius: var(--er-radius-lg);
  overflow: hidden;
  margin: 12px 16px 24px;
}
.er-app *, .er-app *::before, .er-app *::after {
  box-sizing: border-box;
}
.er-app button:focus-visible,
.er-app input:focus-visible,
.er-app textarea:focus-visible {
  outline: 2px solid var(--er-highlight);
  outline-offset: 2px;
  transition: none;
}

/* Header */
.er-topbar {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 14px;
  flex-wrap: wrap;
  padding: 16px 20px;
  background: var(--er-surface);
  border-bottom: 1px solid var(--er-border);
}
.er-title-wrap h2 {
  margin: 0;
  font-size: 18px;
  font-weight: 700;
  color: var(--er-ink);
  line-height: 1.25;
}
.er-title-wrap p {
  margin: 3px 0 0;
  font-size: 13px;
  color: var(--er-muted);
}
.er-top-actions {
  display: flex;
  align-items: center;
  gap: 8px;
  flex-wrap: wrap;
}

/* Buttons */
.er-btn {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 6px;
  padding: 8px 14px;
  border-radius: var(--er-radius-sm);
  border: 1px solid var(--er-border-strong);
  background: var(--er-surface);
  color: var(--er-ink);
  font-size: 13px;
  font-weight: 600;
  cursor: pointer;
  transition: background-color 0.15s ease, border-color 0.15s ease, color 0.15s ease;
}
.er-btn:hover {
  background: var(--er-surface-2);
  border-color: var(--er-muted);
}
.er-btn-primary {
  background: var(--er-accent);
  border-color: var(--er-accent);
  color: var(--er-surface);
}
.er-btn-primary:hover {
  background: var(--er-accent-hover);
  border-color: var(--er-accent-hover);
  color: var(--er-surface);
}
.er-btn-danger {
  color: var(--er-danger);
}
.er-btn-danger:hover {
  background: var(--er-danger-soft);
  border-color: var(--er-danger);
}
.er-btn-sm {
  padding: 5px 10px;
  font-size: 12px;
}
.er-btn-icon {
  width: 30px;
  height: 30px;
  padding: 0;
}

/* Main Responsive Layout */
.er-layout {
  display: grid;
  grid-template-columns: 310px minmax(0, 1fr);
  gap: 18px;
  padding: 18px 20px 22px;
  align-items: start;
}
.er-panel {
  background: var(--er-surface);
  border: 1px solid var(--er-border);
  border-radius: var(--er-radius-md);
  padding: 16px;
}
.er-panel-head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 10px;
  margin-bottom: 14px;
  padding-bottom: 10px;
  border-bottom: 1px solid var(--er-border);
}
.er-panel-head h3 {
  margin: 0;
  font-size: 15px;
  font-weight: 700;
  color: var(--er-ink);
}

/* Form Controls */
.er-form-stack {
  display: flex;
  flex-direction: column;
  gap: 12px;
}
.er-field {
  display: flex;
  flex-direction: column;
  gap: 4px;
}
.er-field label {
  font-size: 12px;
  font-weight: 600;
  color: var(--er-ink-2);
  margin: 0;
}
.er-field input[type="text"],
.er-field input[type="url"],
.er-field textarea {
  width: 100%;
  padding: 8px 10px;
  border-radius: var(--er-radius-sm);
  border: 1px solid var(--er-border-strong);
  background: var(--er-surface);
  color: var(--er-ink);
  font-size: 13px;
  font-family: inherit;
}
.er-check-row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 10px;
  padding: 9px 11px;
  border-radius: var(--er-radius-sm);
  border: 1px solid var(--er-border);
  background: var(--er-surface-2);
  font-size: 13px;
  font-weight: 600;
  color: var(--er-ink);
  cursor: pointer;
  margin: 0;
}
.er-check-row input {
  width: auto;
  margin: 0;
  cursor: pointer;
}

/* Items List */
.er-items-list {
  display: flex;
  flex-direction: column;
  gap: 12px;
}
.er-item-row {
  display: grid;
  grid-template-columns: 112px minmax(0, 1fr) auto;
  gap: 14px;
  align-items: start;
  padding: 14px;
  border-radius: var(--er-radius-md);
  border: 1px solid var(--er-border);
  background: var(--er-surface-2);
}
.er-item-row.is-inactive {
  opacity: 0.6;
}
.er-thumb-box {
  display: flex;
  flex-direction: column;
  gap: 6px;
}
.er-thumb-preview {
  width: 112px;
  height: 68px;
  border-radius: var(--er-radius-sm);
  border: 1px solid var(--er-border-strong);
  background: var(--er-surface);
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 6px;
  overflow: hidden;
}
.er-thumb-preview img {
  max-width: 100%;
  max-height: 100%;
  object-fit: contain;
  display: block;
}
.er-thumb-empty {
  font-size: 11px;
  color: var(--er-muted);
  text-align: center;
}
.er-upload-label {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  padding: 5px 8px;
  border-radius: var(--er-radius-sm);
  border: 1px solid var(--er-border-strong);
  background: var(--er-surface);
  color: var(--er-ink);
  font-size: 11.5px;
  font-weight: 600;
  cursor: pointer;
  margin: 0;
  transition: background-color 0.15s ease, border-color 0.15s ease;
}
.er-upload-label:hover {
  background: var(--er-accent-soft);
  border-color: var(--er-accent);
}
.er-upload-label input {
  display: none;
}
.er-item-fields {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 10px;
}
.er-span-2 {
  grid-column: 1 / -1;
}
.er-item-toggles {
  display: flex;
  align-items: center;
  gap: 16px;
  flex-wrap: wrap;
  font-size: 12px;
  color: var(--er-ink-2);
}
.er-item-toggles label {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  cursor: pointer;
  margin: 0;
  font-weight: 500;
}
.er-item-controls {
  display: flex;
  flex-direction: column;
  gap: 6px;
}

/* Live OPAC Preview */
.er-preview-wrap {
  margin-top: 16px;
  padding-top: 16px;
  border-top: 1px solid var(--er-border);
}
.er-preview-box {
  background: var(--er-surface);
  border: 1px dashed var(--er-border-strong);
  border-radius: var(--er-radius-md);
  padding: 20px 16px;
  text-align: center;
}
.er-preview-title {
  margin: 0 0 4px;
  font-size: 17px;
  font-weight: 700;
  color: var(--er-ink);
}
.er-preview-sub {
  margin: 0 0 14px;
  font-size: 13px;
  color: var(--er-muted);
}
.er-preview-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
  gap: 10px;
  max-width: 780px;
  margin: 0 auto;
}
.er-preview-card {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 6px;
  padding: 12px 10px;
  border-radius: var(--er-radius-md);
  border: 1px solid var(--er-border);
  background: var(--er-surface);
  text-decoration: none;
  color: var(--er-ink);
}
.er-preview-card img {
  max-height: 38px;
  max-width: 130px;
  width: auto;
  object-fit: contain;
}
.er-preview-card-name {
  font-size: 12.5px;
  font-weight: 600;
  color: var(--er-ink);
}
.er-preview-card-desc {
  font-size: 11px;
  color: var(--er-muted);
  line-height: 1.35;
}

.er-status-bar {
  padding: 10px 20px;
  background: var(--er-surface);
  border-top: 1px solid var(--er-border);
  font-size: 12.5px;
  color: var(--er-muted);
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 10px;
  flex-wrap: wrap;
}

@media (max-width: 960px) {
  .er-layout {
    grid-template-columns: 1fr;
  }
}
@media (max-width: 640px) {
  .er-app {
    margin: 8px;
  }
  .er-item-row {
    grid-template-columns: 1fr;
  }
  .er-thumb-box {
    flex-direction: row;
    align-items: center;
  }
  .er-item-fields {
    grid-template-columns: 1fr;
  }
  .er-item-controls {
    flex-direction: row;
    justify-content: flex-end;
  }
}
</style>

<div class="er-app">
  <header class="er-topbar">
    <div class="er-title-wrap">
      <h2>eResources Manager</h2>
      <p>Atur logo/gambar, judul, deskripsi, tautan, dan urutan section eResources pada tema OPAC Poltek.</p>
    </div>
    <div class="er-top-actions">
      <?php if ($can_write): ?>
        <button type="button" class="er-btn er-btn-sm" id="erResetBtn">Reset Default</button>
        <button type="button" class="er-btn er-btn-primary" id="erSaveBtn">Simpan Perubahan</button>
      <?php endif; ?>
    </div>
  </header>

  <div class="er-layout">
    <!-- Left Column: Section Settings -->
    <section class="er-panel" aria-label="Pengaturan Section">
      <div class="er-panel-head">
        <h3>Pengaturan Section</h3>
      </div>
      <div class="er-form-stack">
        <label class="er-check-row" for="erEnabled">
          <span>Tampilkan Section di OPAC</span>
          <input type="checkbox" id="erEnabled">
        </label>
        <div class="er-field">
          <label for="erTitle">Judul Section</label>
          <input type="text" id="erTitle" placeholder="eResources">
        </div>
        <div class="er-field">
          <label for="erSubtitle">Subjudul / Deskripsi Singkat (opsional)</label>
          <textarea id="erSubtitle" rows="2" placeholder="Akses portal jurnal dan repositori ilmiah mitra..."></textarea>
        </div>
        <div class="er-field">
          <label for="erCtaLabel">Label Tombol Bawah (opsional)</label>
          <input type="text" id="erCtaLabel" placeholder="Database Perpustakaan">
        </div>
        <div class="er-field">
          <label for="erCtaUrl">URL Tombol Bawah</label>
          <input type="text" id="erCtaUrl" placeholder="index.php?keywords=&search=search">
        </div>
      </div>
    </section>

    <!-- Right Column: Items Manager + Live Preview -->
    <section class="er-panel" aria-label="Daftar eResources">
      <div class="er-panel-head">
        <h3>Daftar eResources (<span id="erCount">0</span>)</h3>
        <?php if ($can_write): ?>
          <button type="button" class="er-btn er-btn-primary er-btn-sm" id="erAddBtn">+ Tambah eResource</button>
        <?php endif; ?>
      </div>

      <div class="er-items-list" id="erItemsList"></div>

      <div class="er-preview-wrap">
        <div class="er-panel-head" style="margin-bottom:10px;padding-bottom:8px;">
          <h3>Live Preview OPAC</h3>
        </div>
        <div class="er-preview-box" id="erPreviewBox"></div>
      </div>
    </section>
  </div>

  <footer class="er-status-bar">
    <span id="erStatus">Siap. Klik "Simpan Perubahan" untuk menerapkan ke OPAC Poltek.</span>
    <span>Format gambar: PNG, JPG, WEBP, GIF, SVG (maks. 2 MB)</span>
  </footer>
</div>

<script>
(function() {
  var BASE_URL = <?= json_encode($baseUrl) ?>;
  var SWB_BASE = <?= json_encode($swbBase) ?>;
  var CSRF = <?= json_encode($csrfToken) ?>;
  var CAN_WRITE = <?= $can_write ? 'true' : 'false' ?>;
  var state = <?= $configJson ?>;

  var elEnabled = document.getElementById('erEnabled');
  var elTitle = document.getElementById('erTitle');
  var elSubtitle = document.getElementById('erSubtitle');
  var elCtaLabel = document.getElementById('erCtaLabel');
  var elCtaUrl = document.getElementById('erCtaUrl');
  var listEl = document.getElementById('erItemsList');
  var countEl = document.getElementById('erCount');
  var previewEl = document.getElementById('erPreviewBox');
  var statusEl = document.getElementById('erStatus');

  function esc(s) {
    return String(s || '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
  }

  function resolveImg(ref) {
    var r = String(ref || '').trim();
    if (!r) return '';
    if (/^https?:\/\//i.test(r)) return r;
    if (r.indexOf('template:') === 0) return SWB_BASE + 'template/poltek/assets/' + r.slice(9).replace(/^\/+/, '');
    return SWB_BASE + r.replace(/^\/+/, '');
  }

  function syncSettingsInputs() {
    elEnabled.checked = state.enabled !== false;
    elTitle.value = state.title || 'eResources';
    elSubtitle.value = state.subtitle || '';
    elCtaLabel.value = state.cta_label || '';
    elCtaUrl.value = state.cta_url || '';
  }

  elEnabled.addEventListener('change', function() { state.enabled = elEnabled.checked; renderPreview(); });
  elTitle.addEventListener('input', function() { state.title = elTitle.value; renderPreview(); });
  elSubtitle.addEventListener('input', function() { state.subtitle = elSubtitle.value; renderPreview(); });
  elCtaLabel.addEventListener('input', function() { state.cta_label = elCtaLabel.value; renderPreview(); });
  elCtaUrl.addEventListener('input', function() { state.cta_url = elCtaUrl.value; renderPreview(); });

  function renderPreview() {
    var activeItems = (state.items || []).filter(function(it) { return it.active !== false && (it.name || '').trim() !== ''; });
    var html = '';
    if (state.enabled === false) {
      html += '<p style="margin:0 0 10px;font-size:12px;color:var(--er-danger);font-weight:600;">Section sedang disembunyikan di OPAC</p>';
    }
    html += '<h4 class="er-preview-title">' + esc(state.title || 'eResources') + '</h4>';
    if (state.subtitle) {
      html += '<p class="er-preview-sub">' + esc(state.subtitle) + '</p>';
    }
    if (!activeItems.length) {
      html += '<p style="font-size:13px;color:var(--er-muted);margin:12px 0 0;">Belum ada item eResources aktif.</p>';
    } else {
      html += '<div class="er-preview-grid">';
      activeItems.forEach(function(it) {
        var imgUrl = resolveImg(it.image);
        html += '<div class="er-preview-card">';
        if (imgUrl) {
          html += '<img src="' + esc(imgUrl) + '" alt="' + esc(it.name) + '">';
        }
        if (!imgUrl || (it.description || '').trim() !== '') {
          html += '<span class="er-preview-card-name">' + esc(it.name) + '</span>';
        }
        if ((it.description || '').trim() !== '') {
          html += '<span class="er-preview-card-desc">' + esc(it.description) + '</span>';
        }
        html += '</div>';
      });
      html += '</div>';
    }
    previewEl.innerHTML = html;
  }

  function renderItems() {
    var items = state.items || [];
    countEl.textContent = String(items.length);
    if (!items.length) {
      listEl.innerHTML = '<p style="margin:0;font-size:13px;color:var(--er-muted);">Belum ada item. Klik <strong>+ Tambah eResource</strong> untuk menambahkan.</p>';
      renderPreview();
      return;
    }

    listEl.innerHTML = '';
    items.forEach(function(it, idx) {
      var row = document.createElement('div');
      row.className = 'er-item-row' + (it.active === false ? ' is-inactive' : '');
      var imgUrl = resolveImg(it.image);

      row.innerHTML =
        '<div class="er-thumb-box">' +
          '<div class="er-thumb-preview">' +
            (imgUrl ? '<img src="' + esc(imgUrl) + '" alt="' + esc(it.name) + '">' : '<span class="er-thumb-empty">Tanpa gambar</span>') +
          '</div>' +
          (CAN_WRITE ? '<label class="er-upload-label">Upload Gambar<input type="file" accept="image/png,image/jpeg,image/webp,image/gif,image/svg+xml" data-upload-idx="' + idx + '"></label>' : '') +
        '</div>' +
        '<div class="er-item-fields">' +
          '<div class="er-field"><label>Nama / Judul</label><input type="text" data-idx="' + idx + '" data-prop="name" value="' + esc(it.name) + '" placeholder="Contoh: ScienceDirect"></div>' +
          '<div class="er-field"><label>URL Tautan</label><input type="url" data-idx="' + idx + '" data-prop="url" value="' + esc(it.url) + '" placeholder="https://..."></div>' +
          '<div class="er-field er-span-2"><label>Deskripsi Singkat (opsional)</label><input type="text" data-idx="' + idx + '" data-prop="description" value="' + esc(it.description || '') + '" placeholder="Kosongkan jika ingin tampil logo saja"></div>' +
          '<div class="er-field er-span-2"><label>Path / URL Gambar</label><input type="text" data-idx="' + idx + '" data-prop="image" value="' + esc(it.image || '') + '" placeholder="Upload di kiri atau tempel URL gambar"></div>' +
          '<div class="er-item-toggles er-span-2">' +
            '<label><input type="checkbox" data-idx="' + idx + '" data-bool="active"' + (it.active !== false ? ' checked' : '') + '> Aktif</label>' +
            '<label><input type="checkbox" data-idx="' + idx + '" data-bool="open_new_tab"' + (it.open_new_tab !== false ? ' checked' : '') + '> Buka di tab baru</label>' +
          '</div>' +
        '</div>' +
        '<div class="er-item-controls">' +
          '<button type="button" class="er-btn er-btn-sm er-btn-icon" data-move="up" data-idx="' + idx + '" title="Pindah ke atas"' + (idx === 0 ? ' disabled' : '') + '>&uarr;</button>' +
          '<button type="button" class="er-btn er-btn-sm er-btn-icon" data-move="down" data-idx="' + idx + '" title="Pindah ke bawah"' + (idx === items.length - 1 ? ' disabled' : '') + '>&darr;</button>' +
          '<button type="button" class="er-btn er-btn-sm er-btn-icon er-btn-danger" data-del="' + idx + '" title="Hapus">&times;</button>' +
        '</div>';

      listEl.appendChild(row);
    });

    // Bind text inputs
    listEl.querySelectorAll('input[data-prop]').forEach(function(inp) {
      inp.addEventListener('input', function() {
        var i = parseInt(inp.getAttribute('data-idx'), 10);
        var prop = inp.getAttribute('data-prop');
        if (!state.items[i]) return;
        state.items[i][prop] = inp.value;
        if (prop === 'image') {
          var box = inp.closest('.er-item-row').querySelector('.er-thumb-preview');
          var u = resolveImg(inp.value);
          box.innerHTML = u ? '<img src="' + esc(u) + '" alt="">' : '<span class="er-thumb-empty">Tanpa gambar</span>';
        }
        renderPreview();
      });
    });

    // Bind checkboxes
    listEl.querySelectorAll('input[data-bool]').forEach(function(chk) {
      chk.addEventListener('change', function() {
        var i = parseInt(chk.getAttribute('data-idx'), 10);
        var prop = chk.getAttribute('data-bool');
        if (!state.items[i]) return;
        state.items[i][prop] = chk.checked;
        renderItems();
      });
    });

    // Bind image upload
    listEl.querySelectorAll('input[data-upload-idx]').forEach(function(fileInp) {
      fileInp.addEventListener('change', function() {
        var i = parseInt(fileInp.getAttribute('data-upload-idx'), 10);
        var file = fileInp.files && fileInp.files[0];
        if (!file || !state.items[i]) return;
        statusEl.textContent = 'Mengunggah gambar...';
        var fd = new FormData();
        fd.append('image', file);
        fd.append('er_csrf', CSRF);
        fetch(BASE_URL + '&er_api=upload', {
          method: 'POST',
          headers: { 'X-ER-CSRF': CSRF },
          body: fd,
          credentials: 'same-origin'
        })
        .then(function(r) { return r.json(); })
        .then(function(res) {
          if (res && res.ok) {
            state.items[i].image = res.path;
            statusEl.textContent = 'Gambar berhasil diunggah. Jangan lupa klik "Simpan Perubahan".';
            renderItems();
          } else {
            var msg = (res && res.message) || 'Upload gagal.';
            statusEl.textContent = msg;
            if (typeof toastr !== 'undefined') toastr.error(msg, 'eResources Manager');
          }
        })
        .catch(function(err) {
          statusEl.textContent = 'Error upload: ' + err.message;
        });
      });
    });

    // Bind reorder
    listEl.querySelectorAll('[data-move]').forEach(function(btn) {
      btn.addEventListener('click', function() {
        var i = parseInt(btn.getAttribute('data-idx'), 10);
        var dir = btn.getAttribute('data-move');
        var target = dir === 'up' ? i - 1 : i + 1;
        if (target < 0 || target >= state.items.length) return;
        var tmp = state.items[i];
        state.items[i] = state.items[target];
        state.items[target] = tmp;
        renderItems();
      });
    });

    // Bind delete
    listEl.querySelectorAll('[data-del]').forEach(function(btn) {
      btn.addEventListener('click', function() {
        var i = parseInt(btn.getAttribute('data-del'), 10);
        if (!confirm('Hapus eResource "' + (state.items[i].name || 'ini') + '"?')) return;
        state.items.splice(i, 1);
        renderItems();
      });
    });

    renderPreview();
  }

  var addBtn = document.getElementById('erAddBtn');
  if (addBtn) {
    addBtn.addEventListener('click', function() {
      state.items = state.items || [];
      state.items.push({
        id: 'er-' + Math.random().toString(36).slice(2, 8),
        name: 'eResource Baru',
        description: '',
        url: 'https://',
        image: '',
        open_new_tab: true,
        active: true
      });
      renderItems();
    });
  }

  var saveBtn = document.getElementById('erSaveBtn');
  if (saveBtn) {
    saveBtn.addEventListener('click', function() {
      saveBtn.disabled = true;
      saveBtn.textContent = 'Menyimpan...';
      fetch(BASE_URL + '&er_api=save', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-ER-CSRF': CSRF },
        body: JSON.stringify(state),
        credentials: 'same-origin'
      })
      .then(function(r) { return r.json(); })
      .then(function(res) {
        if (res && res.ok) {
          if (res.config) state = res.config;
          statusEl.textContent = 'Tersimpan! Perubahan langsung aktif di OPAC Poltek.';
          if (typeof toastr !== 'undefined') toastr.success(res.message || 'Tersimpan', 'eResources Manager');
          syncSettingsInputs();
          renderItems();
        } else {
          var msg = (res && res.message) || 'Gagal menyimpan.';
          statusEl.textContent = msg;
          if (typeof toastr !== 'undefined') toastr.error(msg, 'eResources Manager');
        }
      })
      .catch(function(err) {
        statusEl.textContent = 'Error simpan: ' + err.message;
      })
      .finally(function() {
        saveBtn.disabled = false;
        saveBtn.textContent = 'Simpan Perubahan';
      });
    });
  }

  var resetBtn = document.getElementById('erResetBtn');
  if (resetBtn) {
    resetBtn.addEventListener('click', function() {
      if (!confirm('Kembalikan semua pengaturan eResources ke default Poltek?')) return;
      fetch(BASE_URL + '&er_api=reset', {
        method: 'POST',
        headers: { 'X-ER-CSRF': CSRF },
        credentials: 'same-origin'
      })
      .then(function(r) { return r.json(); })
      .then(function(res) {
        if (res && res.ok && res.config) {
          state = res.config;
          syncSettingsInputs();
          renderItems();
          statusEl.textContent = 'Dikembalikan ke default.';
          if (typeof toastr !== 'undefined') toastr.success(res.message || 'Reset berhasil', 'eResources Manager');
        }
      });
    });
  }

  syncSettingsInputs();
  renderItems();
})();
</script>
