<?php
/**
 * eResources Manager — Core Storage, Image Upload & OPAC Resolver
 * Zero custom database tables (stored as JSON in SLiMS `setting` table).
 */

defined('INDEX_AUTH') or die('Direct access is not allowed!');

class EResourcesManagerHelper
{
    public const SETTING_KEY = 'poltek_eresources_config';
    public const UPLOAD_REL_DIR = 'images/eresources';

    /**
     * Default Poltek Nuklir eResources configuration.
     */
    public static function defaultConfig(): array
    {
        return [
            'enabled'   => true,
            'title'     => 'eResources',
            'subtitle'  => '',
            'cta_label' => 'Database Perpustakaan',
            'cta_url'   => 'index.php?keywords=&search=search',
            'items'     => [
                [
                    'id'           => 'er-1',
                    'name'         => 'Digilib BATAN',
                    'description'  => '',
                    'url'          => 'https://digilib.polteknuklir.ac.id/perpus/index.php?p=digilibbatan',
                    'image'        => 'template:images/eresources/digilib-batan.gif',
                    'open_new_tab' => true,
                    'active'       => true,
                ],
                [
                    'id'           => 'er-2',
                    'name'         => 'INIS Repository',
                    'description'  => '',
                    'url'          => 'https://digilib.polteknuklir.ac.id/perpus/index.php?p=inisweb',
                    'image'        => 'template:images/eresources/inis-repository.gif',
                    'open_new_tab' => true,
                    'active'       => true,
                ],
                [
                    'id'           => 'er-3',
                    'name'         => 'e-Resources Perpusnas',
                    'description'  => '',
                    'url'          => 'https://digilib.polteknuklir.ac.id/perpus/index.php?p=eperpusnas',
                    'image'        => 'template:images/eresources/eresources-perpusnas.gif',
                    'open_new_tab' => true,
                    'active'       => true,
                ],
                [
                    'id'           => 'er-4',
                    'name'         => 'DOAJ',
                    'description'  => '',
                    'url'          => 'https://digilib.polteknuklir.ac.id/perpus/index.php?p=doaj',
                    'image'        => 'template:images/eresources/doaj.gif',
                    'open_new_tab' => true,
                    'active'       => true,
                ],
                [
                    'id'           => 'er-5',
                    'name'         => 'Neliti',
                    'description'  => '',
                    'url'          => 'https://www.neliti.com/id/search?q=nuklir',
                    'image'        => 'template:images/eresources/neliti.gif',
                    'open_new_tab' => true,
                    'active'       => true,
                ],
            ],
        ];
    }

    /**
     * Load configuration from SLiMS `setting` table.
     */
    public static function loadConfig($dbs): array
    {
        if (!$dbs) {
            return self::defaultConfig();
        }
        $key = $dbs->escape_string(self::SETTING_KEY);
        $q = @$dbs->query("SELECT setting_value FROM setting WHERE setting_name = '{$key}' LIMIT 1");
        if ($q && $q->num_rows > 0) {
            $row = $q->fetch_assoc();
            $raw = (string) ($row['setting_value'] ?? '');
            $decoded = json_decode($raw, true);
            if (!is_array($decoded) && $raw !== '') {
                $decoded = json_decode(stripslashes($raw), true);
            }
            if (is_array($decoded)) {
                return self::sanitizeConfig($decoded);
            }
        }
        return self::defaultConfig();
    }

    /**
     * Save configuration to SLiMS `setting` table using Prepared Statements (simbio_dbop).
     */
    public static function saveConfig($dbs, array $config): array
    {
        if (!$dbs) {
            return ['ok' => false, 'message' => 'Koneksi database tidak tersedia.'];
        }
        $clean = self::sanitizeConfig($config);
        $json = json_encode($clean, JSON_UNESCAPED_UNICODE);
        if ($json === false) {
            return ['ok' => false, 'message' => 'Gagal menyusun data JSON.'];
        }

        if (!class_exists('simbio_dbop') && defined('SIMBIO')) {
            require_once SIMBIO . 'simbio_DB/simbio_dbop.inc.php';
        }
        $sqlOp = new simbio_dbop($dbs);
        $key = self::SETTING_KEY;
        $q = @$dbs->query("SELECT setting_name FROM setting WHERE setting_name = '" . $dbs->escape_string($key) . "' LIMIT 1");

        if ($q && $q->num_rows > 0) {
            $ok = $sqlOp->update('setting', ['setting_value' => $json], "setting_name='" . $dbs->escape_string($key) . "'");
        } else {
            $ok = $sqlOp->insert('setting', ['setting_name' => $key, 'setting_value' => $json]);
        }

        if (!$ok) {
            return ['ok' => false, 'message' => 'Gagal menyimpan ke database: ' . $sqlOp->error];
        }
        return ['ok' => true, 'message' => 'Pengaturan eResources berhasil disimpan.', 'config' => $clean];
    }

    /**
     * Sanitize and normalize configuration structure.
     */
    public static function sanitizeConfig(array $cfg): array
    {
        $title = mb_substr(trim(strip_tags((string) ($cfg['title'] ?? 'eResources'))), 0, 80);
        $out = [
            'enabled'   => isset($cfg['enabled']) ? (bool) $cfg['enabled'] : true,
            'title'     => $title !== '' ? $title : 'eResources',
            'subtitle'  => mb_substr(trim(strip_tags((string) ($cfg['subtitle'] ?? ''))), 0, 220),
            'cta_label' => mb_substr(trim(strip_tags((string) ($cfg['cta_label'] ?? ''))), 0, 80),
            'cta_url'   => self::sanitizeUrl((string) ($cfg['cta_url'] ?? '')),
            'items'     => [],
        ];

        $rawItems = is_array($cfg['items'] ?? null) ? $cfg['items'] : [];
        foreach ($rawItems as $idx => $it) {
            if (!is_array($it)) {
                continue;
            }
            $id = preg_replace('/[^a-zA-Z0-9_-]/', '', (string) ($it['id'] ?? ('er-' . ($idx + 1))));
            $name = mb_substr(trim(strip_tags((string) ($it['name'] ?? ''))), 0, 100);
            if ($name === '') {
                continue;
            }
            $out['items'][] = [
                'id'           => $id !== '' ? $id : ('er-' . ($idx + 1)),
                'name'         => $name,
                'description'  => mb_substr(trim(strip_tags((string) ($it['description'] ?? ''))), 0, 180),
                'url'          => self::sanitizeUrl((string) ($it['url'] ?? '#')),
                'image'        => self::sanitizeImageRef((string) ($it['image'] ?? '')),
                'open_new_tab' => isset($it['open_new_tab']) ? (bool) $it['open_new_tab'] : true,
                'active'       => isset($it['active']) ? (bool) $it['active'] : true,
            ];
        }

        return $out;
    }

    /**
     * Sanitize URL to allow http(s), relative paths, or #.
     */
    public static function sanitizeUrl(string $url): string
    {
        $url = trim($url);
        if ($url === '') {
            return '';
        }
        if (preg_match('/^(javascript|data|vbscript):/i', $url)) {
            return '#';
        }
        return mb_substr($url, 0, 500);
    }

    /**
     * Sanitize image reference (template:..., uploaded relative path, or http(s) URL).
     */
    public static function sanitizeImageRef(string $img): string
    {
        $img = trim($img);
        if ($img === '' || preg_match('/^(javascript|data|vbscript):/i', $img)) {
            return '';
        }
        return mb_substr($img, 0, 500);
    }

    /**
     * Resolve stored image reference into a browser-ready URL for OPAC or Admin.
     */
    public static function resolveImageUrl(string $img): string
    {
        $img = trim($img);
        if ($img === '') {
            return '';
        }
        if (preg_match('#^https?://#i', $img)) {
            return $img;
        }
        $base = defined('SWB') ? rtrim((string) SWB, '/') . '/' : '/';
        if (strpos($img, 'template:') === 0) {
            $rel = ltrim(substr($img, 9), '/');
            return $base . 'template/poltek/assets/' . $rel;
        }
        return $base . ltrim($img, '/');
    }

    /**
     * Handle secure image upload into SLiMS `images/eresources/`.
     */
    public static function handleImageUpload(array $file): array
    {
        if (empty($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return ['ok' => false, 'message' => 'File gambar gagal diunggah.'];
        }
        $maxBytes = 2 * 1024 * 1024; // 2 MB
        if (($file['size'] ?? 0) > $maxBytes) {
            return ['ok' => false, 'message' => 'Ukuran gambar maksimal 2 MB.'];
        }

        $origName = (string) ($file['name'] ?? '');
        $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
        $allowedExt = ['png', 'jpg', 'jpeg', 'webp', 'gif', 'svg'];
        if (!in_array($ext, $allowedExt, true)) {
            return ['ok' => false, 'message' => 'Format harus PNG, JPG, WEBP, GIF, atau SVG.'];
        }

        $tmpPath = (string) ($file['tmp_name'] ?? '');
        if ($ext !== 'svg' && @getimagesize($tmpPath) === false) {
            return ['ok' => false, 'message' => 'File bukan gambar yang valid.'];
        }

        $targetDir = rtrim((string) SB, '/') . '/' . self::UPLOAD_REL_DIR;
        if (!is_dir($targetDir) && !@mkdir($targetDir, 0755, true)) {
            return ['ok' => false, 'message' => 'Gagal membuat folder upload images/eresources.'];
        }

        $slug = preg_replace('/[^a-zA-Z0-9_-]/', '-', pathinfo($origName, PATHINFO_FILENAME));
        $slug = trim((string) preg_replace('/-+/', '-', (string) $slug), '-');
        if ($slug === '') {
            $slug = 'eresource';
        }
        $filename = substr($slug, 0, 40) . '-' . substr(bin2hex(random_bytes(4)), 0, 8) . '.' . $ext;
        $destPath = $targetDir . '/' . $filename;

        if (!@move_uploaded_file($tmpPath, $destPath)) {
            return ['ok' => false, 'message' => 'Gagal menyimpan file gambar ke server.'];
        }

        $relPath = self::UPLOAD_REL_DIR . '/' . $filename;
        return [
            'ok'      => true,
            'path'    => $relPath,
            'url'     => self::resolveImageUrl($relPath),
            'message' => 'Gambar berhasil diunggah.',
        ];
    }
}
