<?php
declare(strict_types=1);

/* ============ Database ============ */
function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        try {
            $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4';
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
            ensure_schema($pdo);
        } catch (PDOException $e) {
            http_response_code(500);
            exit('<div style="font-family:system-ui;max-width:560px;margin:12vh auto;padding:28px;border-radius:14px;background:#0a1b3d;color:#fff">
                <h2 style="margin:0 0 8px">Database belum terhubung</h2>
                <p style="opacity:.8;line-height:1.6">Pastikan MySQL di Laragon sudah berjalan dan file <b>database/kegiatan_db.sql</b> sudah diimpor.<br>
                Cek juga pengaturan di <b>config/config.php</b>.</p>
                <code style="display:block;margin-top:12px;font-size:12px;opacity:.6">' . htmlspecialchars($e->getMessage()) . '</code></div>');
        }
    }
    return $pdo;
}

/* ============ Helper umum ============ */
function e(?string $v): string
{
    return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
}

function url(string $path = ''): string
{
    return BASE_URL . '/' . ltrim($path, '/');
}

function redirect(string $path): never
{
    header('Location: ' . url($path));
    exit;
}

function flash(?string $type = null, ?string $msg = null): ?array
{
    if ($type !== null && $msg !== null) {
        $_SESSION['flash'] = ['type' => $type, 'msg' => $msg];
        return null;
    }
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

function old(string $key, string $default = ''): string
{
    return e($_POST[$key] ?? $default);
}

function tgl_indo(?string $date, bool $short = false): string
{
    if (!$date) return '-';
    $bulan = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    $ts = strtotime($date);
    $b = $bulan[(int) date('n', $ts)];
    if ($short) $b = substr($b, 0, 3);
    return date('j', $ts) . ' ' . $b . ' ' . date('Y', $ts);
}

function kategori_list(): array
{
    return ['Sosial', 'Pendidikan', 'Olahraga', 'Seni & Budaya', 'Lingkungan', 'Lainnya'];
}

function foto_url(?string $file): string
{
    if ($file && is_file(UPLOAD_DIR . $file)) {
        return url('uploads/kegiatan/' . rawurlencode($file));
    }
    return url('assets/img/placeholder.svg');
}

function excerpt(string $text, int $len = 110): string
{
    $text = trim(preg_replace('/\s+/', ' ', $text));
    return mb_strlen($text) > $len ? mb_substr($text, 0, $len - 1) . '…' : $text;
}

/* ============ CSRF ============ */
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . csrf_token() . '">';
}

function csrf_check(): void
{
    $ok = isset($_POST['csrf']) && hash_equals($_SESSION['csrf'] ?? '', (string) $_POST['csrf']);
    if (!$ok) {
        http_response_code(419);
        exit('Sesi formulir tidak valid. Silakan kembali dan muat ulang halaman.');
    }
}

/* ============ Autentikasi ============ */
function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function is_admin(): bool
{
    return (current_user()['role'] ?? '') === 'admin';
}

function home_for(string $role): string
{
    return $role === 'admin' ? 'admin/index.php' : 'user/index.php';
}

function require_login(): array
{
    $u = current_user();
    if (!$u) {
        flash('error', 'Silakan masuk terlebih dahulu.');
        redirect('login.php');
    }
    return $u;
}

function require_role(string $role): array
{
    $u = require_login();
    if ($u['role'] !== $role) {
        flash('error', 'Anda tidak memiliki akses ke halaman tersebut.');
        redirect(home_for($u['role']));
    }
    return $u;
}

function guest_only(): void
{
    if ($u = current_user()) redirect(home_for($u['role']));
}

/* ============ Upload foto ============ */
function upload_foto(array $file, ?string &$error): ?string
{
    $error = null;
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return null;
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $error = 'Foto gagal diunggah. Coba lagi.';
        return null;
    }
    if ($file['size'] > MAX_UPLOAD_BYTES) {
        $error = 'Ukuran foto maksimal 3 MB.';
        return null;
    }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    if (!isset($allowed[$mime]) || !@getimagesize($file['tmp_name'])) {
        $error = 'Format foto harus JPG, PNG, atau WEBP.';
        return null;
    }
    if (!is_dir(UPLOAD_DIR)) mkdir(UPLOAD_DIR, 0775, true);
    $name = date('Ymd_His') . '_' . bin2hex(random_bytes(5)) . '.' . $allowed[$mime];
    if (!move_uploaded_file($file['tmp_name'], UPLOAD_DIR . $name)) {
        $error = 'Foto tidak dapat disimpan. Periksa izin folder uploads.';
        return null;
    }
    return $name;
}

function hapus_foto(?string $file): void
{
    if ($file && !str_starts_with($file, 'sample-') && is_file(UPLOAD_DIR . $file)) {
        @unlink(UPLOAD_DIR . $file);
    }
}

/* ============ Skema otomatis (aman dijalankan berulang) ============ */
function ensure_schema(PDO $pdo): void
{
    if (!empty($_SESSION['schema_v3'])) return;
    try {
        if (!$pdo->query("SHOW COLUMNS FROM users LIKE 'foto'")->fetch()) {
            $pdo->exec('ALTER TABLE users ADD COLUMN foto VARCHAR(255) NULL AFTER role');
        }
        $pdo->exec("CREATE TABLE IF NOT EXISTS pengaturan (
            kunci VARCHAR(60) NOT NULL PRIMARY KEY,
            nilai TEXT NOT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $pdo->exec("CREATE TABLE IF NOT EXISTS postingan (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            judul VARCHAR(150) NOT NULL,
            platform ENUM('youtube','tiktok') NOT NULL,
            url VARCHAR(500) NOT NULL,
            video_id VARCHAR(64) DEFAULT NULL,
            deskripsi TEXT DEFAULT NULL,
            user_id INT UNSIGNED DEFAULT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            KEY idx_platform (platform)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $_SESSION['schema_v3'] = true;
    } catch (PDOException $e) {
        // diabaikan: aplikasi tetap berjalan dengan nilai bawaan
    }
}

/* ============ Pengaturan teks (bisa diubah admin) ============ */
function setting_defaults(): array
{
    return [
        'app_name'          => 'Jejak Hiroz',
        'login_headline'    => 'Setiap kegiatan punya cerita.',
        'login_desc'        => 'Simpan foto dan catatannya di satu tempat, rapi dan mudah dibuka kembali kapan saja.',
        'login_title'       => 'Masuk ke akun Anda',
        'login_subtitle'    => 'Lanjutkan untuk melihat dan mengelola kegiatan.',
        'register_title'    => 'Buat akun baru',
        'register_subtitle' => 'Daftar untuk mulai melihat galeri kegiatan.',
        'polaroid_1'        => 'Bakti sosial',
        'polaroid_2'        => 'Seminar',
        'polaroid_3'        => 'Turnamen',
        'polaroid_4'        => 'Tanam pohon',
        'polaroid_img_1'    => '',
        'polaroid_img_2'    => '',
        'polaroid_img_3'    => '',
        'polaroid_img_4'    => '',
        'music_on'          => '1',
        'music_title'       => 'About You',
        'music_file'        => '',
        'music_youtube'     => '',
    ];
}

function setting(string $key): string
{
    static $all = null;
    if ($all === null) {
        $all = setting_defaults();
        try {
            foreach (db()->query('SELECT kunci, nilai FROM pengaturan') as $r) {
                if (array_key_exists($r['kunci'], $all) && trim($r['nilai']) !== '') $all[$r['kunci']] = $r['nilai'];
            }
        } catch (PDOException $e) { /* tabel belum ada: pakai bawaan */ }
    }
    return $all[$key] ?? '';
}

function app_name(): string
{
    return setting('app_name');
}

/* ============ Foto profil ============ */
function avatar(array $u, string $cls = ''): string
{
    $nama = (string) ($u['nama'] ?? 'U');
    $foto = $u['foto'] ?? null;
    $inner = ($foto && is_file(PROFIL_DIR . $foto))
        ? '<img src="' . url('uploads/profil/' . rawurlencode($foto)) . '" alt="">'
        : '<b>' . e(mb_strtoupper(mb_substr($nama, 0, 1))) . '</b>';
    return '<span class="avatar ' . $cls . '">' . $inner . '</span>';
}

function simpan_persegi(array $file, ?string &$error, string $dir, int $size, int $maxBytes, string $prefix, string $label = 'Foto'): ?string
{
    $error = null;
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return null;
    if ($file['error'] !== UPLOAD_ERR_OK) { $error = "$label gagal diunggah. Coba lagi."; return null; }
    if ($file['size'] > $maxBytes) { $error = "Ukuran " . mb_strtolower($label) . " maksimal " . round($maxBytes / 1048576) . " MB."; return null; }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true) || !@getimagesize($file['tmp_name'])) {
        $error = "$label harus berformat JPG, PNG, atau WEBP.";
        return null;
    }
    if (!is_dir($dir)) mkdir($dir, 0775, true);
    $name = $prefix . bin2hex(random_bytes(6)) . '.jpg';

    if (function_exists('imagecreatefromstring')) {
        // Potong persegi di tengah lalu perkecil
        $src = @imagecreatefromstring((string) file_get_contents($file['tmp_name']));
        if (!$src) { $error = "$label tidak dapat dibaca."; return null; }
        $w = imagesx($src); $h = imagesy($src); $s = min($w, $h);
        $dst = imagecreatetruecolor($size, $size);
        imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255));
        imagecopyresampled($dst, $src, 0, 0, (int) (($w - $s) / 2), (int) (($h - $s) / 2), $size, $size, $s, $s);
        $ok = imagejpeg($dst, $dir . $name, 88);
    } else {
        $ok = move_uploaded_file($file['tmp_name'], $dir . $name);
    }
    if (!$ok) { $error = "$label tidak dapat disimpan. Periksa izin folder uploads."; return null; }
    return $name;
}

function simpan_avatar(array $file, ?string &$error): ?string
{
    return simpan_persegi($file, $error, PROFIL_DIR, 320, 2 * 1024 * 1024, 'u', 'Foto profil');
}

function simpan_audio(array $file, ?string &$error): ?string
{
    $error = null;
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return null;
    if ($file['error'] !== UPLOAD_ERR_OK) { $error = 'File musik gagal diunggah. Cek batas upload_max_filesize di php.ini.'; return null; }
    if ($file['size'] > 20 * 1024 * 1024) { $error = 'Ukuran file musik maksimal 20 MB.'; return null; }
    $ext = strtolower(pathinfo((string) ($file['name'] ?? ''), PATHINFO_EXTENSION));
    if (!in_array($ext, ['mp3', 'm4a', 'ogg', 'wav'], true)) { $error = 'Format musik harus MP3, M4A, OGG, atau WAV.'; return null; }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $okMime = str_starts_with($mime, 'audio/') || in_array($mime, ['application/ogg', 'video/mp4', 'video/ogg', 'application/octet-stream'], true);
    if (!$okMime) { $error = 'Isi file tidak dikenali sebagai audio.'; return null; }
    if (!is_dir(MUSIK_DIR)) mkdir(MUSIK_DIR, 0775, true);
    $name = 'm' . bin2hex(random_bytes(6)) . '.' . $ext;
    if (!move_uploaded_file($file['tmp_name'], MUSIK_DIR . $name)) { $error = 'File musik tidak dapat disimpan. Periksa izin folder uploads.'; return null; }
    return $name;
}

function hapus_file(string $dir, ?string $file): void
{
    if ($file && is_file($dir . basename($file))) @unlink($dir . basename($file));
}

/** URL gambar login yang diunggah admin (atau null bila memakai gambar bawaan). */
function login_img(int $i): ?string
{
    $f = setting("polaroid_img_$i");
    return ($f && is_file(LOGIN_DIR . $f)) ? url('uploads/login/' . rawurlencode($f)) : null;
}

/* ============ Musik latar ============ */
function music_config(): ?array
{
    if (setting('music_on') === '0') return null;
    $title = setting('music_title');
    $f = setting('music_file');
    if ($f && is_file(MUSIK_DIR . $f)) {
        return ['type' => 'file', 'src' => url('uploads/musik/' . rawurlencode($f)), 'title' => $title];
    }
    if (($yt = setting('music_youtube')) !== '') {
        $p = parse_video_url($yt);
        if ($p && $p['platform'] === 'youtube' && $p['video_id']) return ['type' => 'youtube', 'vid' => $p['video_id'], 'title' => $title];
    }
    foreach (['mp3', 'm4a', 'ogg', 'wav'] as $ext) {
        $g = glob(ROOT_PATH . '/assets/music/*.' . $ext) ?: [];
        if ($g) return ['type' => 'file', 'src' => url('assets/music/' . rawurlencode(basename($g[0]))), 'title' => $title];
    }
    return null;
}

/* ============ Link video YouTube / TikTok ============ */
function parse_video_url(string $raw): ?array
{
    $raw = trim($raw);
    if ($raw === '' || mb_strlen($raw) > 500) return null;
    if (!preg_match('#^https?://#i', $raw)) $raw = 'https://' . $raw;
    $p = parse_url($raw);
    if (!$p || empty($p['host'])) return null;
    $host = strtolower(preg_replace('/^(www\.|m\.|music\.)/', '', $p['host']));
    $path = $p['path'] ?? '';
    parse_str($p['query'] ?? '', $q);

    if (in_array($host, ['youtube.com', 'youtube-nocookie.com', 'youtu.be'], true)) {
        $id = null;
        if ($host === 'youtu.be') $id = explode('/', trim($path, '/'))[0];
        elseif (preg_match('#^/(shorts|embed|live|v)/([A-Za-z0-9_-]{11})#', $path, $m)) $id = $m[2];
        elseif (isset($q['v']) && is_string($q['v'])) $id = $q['v'];
        if (!$id || !preg_match('/^[A-Za-z0-9_-]{11}$/', $id)) return null;
        return ['platform' => 'youtube', 'video_id' => $id, 'url' => 'https://www.youtube.com/watch?v=' . $id];
    }
    if (in_array($host, ['tiktok.com', 'vm.tiktok.com', 'vt.tiktok.com'], true)) {
        if (preg_match('#^/(@[\w.\-]+)/video/(\d{8,25})#', $path, $m)) {
            return ['platform' => 'tiktok', 'video_id' => $m[2], 'url' => 'https://www.tiktok.com/' . $m[1] . '/video/' . $m[2]];
        }
        if (preg_match('#^/embed/v2/(\d{8,25})#', $path, $m)) {
            return ['platform' => 'tiktok', 'video_id' => $m[1], 'url' => 'https://www.tiktok.com/embed/v2/' . $m[1]];
        }
        if (preg_match('#^/(?:t/)?([A-Za-z0-9]{6,20})/?$#', $path, $m) && ($host !== 'tiktok.com' || str_starts_with($path, '/t/'))) {
            // tautan pendek: tidak bisa disematkan, hanya ditampilkan sebagai tautan
            return ['platform' => 'tiktok', 'video_id' => null, 'url' => 'https://' . $host . '/' . (str_starts_with($path, '/t/') ? 't/' : '') . $m[1] . '/'];
        }
    }
    return null;
}

function video_thumb(array $v): ?string
{
    return ($v['platform'] === 'youtube' && $v['video_id']) ? 'https://i.ytimg.com/vi/' . rawurlencode($v['video_id']) . '/hqdefault.jpg' : null;
}

function embed_url(array $v): ?string
{
    if (!$v['video_id']) return null;
    return $v['platform'] === 'youtube'
        ? 'https://www.youtube-nocookie.com/embed/' . rawurlencode($v['video_id']) . '?autoplay=1&rel=0'
        : 'https://www.tiktok.com/embed/v2/' . rawurlencode($v['video_id']);
}

function platform_badge(string $platform): string
{
    $yt = $platform === 'youtube';
    return '<span class="plat plat-' . ($yt ? 'yt' : 'tt') . '">' . icon($yt ? 'youtube' : 'tiktok', 14) . ($yt ? 'YouTube' : 'TikTok') . '</span>';
}

function hapus_avatar(?string $file): void
{
    if ($file && is_file(PROFIL_DIR . $file)) @unlink(PROFIL_DIR . $file);
}

/* ============ Pagination ============ */
function paginate(int $total, int $page, int $perPage = PER_PAGE): array
{
    $pages = max(1, (int) ceil($total / $perPage));
    $page = min(max(1, $page), $pages);
    return ['page' => $page, 'pages' => $pages, 'offset' => ($page - 1) * $perPage, 'limit' => $perPage];
}

function pagination_html(array $p): string
{
    if ($p['pages'] <= 1) return '';
    $q = $_GET;
    $link = function (int $n, string $label, bool $active = false, bool $disabled = false) use ($q) {
        $q['page'] = $n;
        $cls = 'page-link' . ($active ? ' is-active' : '') . ($disabled ? ' is-disabled' : '');
        $href = $disabled ? '#' : '?' . http_build_query($q);
        return '<a class="' . $cls . '" href="' . e($href) . '">' . $label . '</a>';
    };
    $h = '<nav class="pagination" aria-label="Halaman">';
    $h .= $link($p['page'] - 1, icon('arrow-left', 16), false, $p['page'] <= 1);
    for ($i = 1; $i <= $p['pages']; $i++) {
        if ($i === 1 || $i === $p['pages'] || abs($i - $p['page']) <= 1) {
            $h .= $link($i, (string) $i, $i === $p['page']);
        } elseif (abs($i - $p['page']) === 2) {
            $h .= '<span class="page-dots">…</span>';
        }
    }
    $h .= $link($p['page'] + 1, '<span style="display:inline-block;transform:rotate(180deg);line-height:0">' . icon('arrow-left', 16) . '</span>', false, $p['page'] >= $p['pages']);
    return $h . '</nav>';
}

/* ============ Ikon (SVG inline, tanpa internet) ============ */
function icon(string $name, int $size = 20): string
{
    static $paths = [
        'home'     => '<path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/>',
        'image'    => '<rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/>',
        'users'    => '<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
        'user'     => '<path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
        'plus'     => '<line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/>',
        'edit'     => '<path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.12 2.12 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/>',
        'trash'    => '<polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6"/><path d="M14 11v6"/><path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"/>',
        'logout'   => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/>',
        'search'   => '<circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>',
        'calendar' => '<rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/>',
        'pin'      => '<path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/>',
        'lock'     => '<rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>',
        'eye'      => '<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/>',
        'grid'     => '<rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/>',
        'menu'     => '<line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="18" x2="21" y2="18"/>',
        'arrow-left' => '<line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/>',
        'check'    => '<polyline points="20 6 9 17 4 12"/>',
        'shield'   => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>',
        'x'        => '<line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>',
        'camera'   => '<path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/><circle cx="12" cy="13" r="4"/>',
        'upload'   => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/>',
        'video'    => '<circle cx="12" cy="12" r="10"/><polygon points="10 8 16 12 10 16 10 8"/>',
        'music'    => '<path d="M9 18V5l12-2v13"/><circle cx="6" cy="18" r="3"/><circle cx="18" cy="16" r="3"/>',
        'link'     => '<path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/>',
        'play'     => '<polygon points="6 3 20 12 6 21 6 3" fill="currentColor"/>',
        'pause'    => '<rect x="6" y="4" width="4" height="16" fill="currentColor"/><rect x="14" y="4" width="4" height="16" fill="currentColor"/>',
        'volume'   => '<polygon points="11 5 6 9 2 9 2 15 6 15 11 19 11 5"/><path d="M19.07 4.93a10 10 0 0 1 0 14.14M15.54 8.46a5 5 0 0 1 0 7.07"/>',
        'volume-x' => '<polygon points="11 5 6 9 2 9 2 15 6 15 11 19 11 5"/><line x1="23" y1="9" x2="17" y2="15"/><line x1="17" y1="9" x2="23" y2="15"/>',
        'youtube'  => '<path d="M22.54 6.42a2.78 2.78 0 0 0-1.94-2C18.88 4 12 4 12 4s-6.88 0-8.6.46a2.78 2.78 0 0 0-1.94 2A29 29 0 0 0 1 11.75a29 29 0 0 0 .46 5.33A2.78 2.78 0 0 0 3.4 19c1.72.46 8.6.46 8.6.46s6.88 0 8.6-.46a2.78 2.78 0 0 0 1.94-2 29 29 0 0 0 .46-5.25 29 29 0 0 0-.46-5.33z"/><polygon points="9.75 15.02 15.5 11.75 9.75 8.48 9.75 15.02"/>',
        'tiktok'   => '<path d="M16 3v9.5a4.5 4.5 0 1 1-4.5-4.5"/><path d="M16 3c.3 2.4 2 4.2 4.5 4.5"/>',
        'settings' => '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/>',
        'alert'    => '<circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/>',
    ];
    $p = $paths[$name] ?? '';
    return '<svg class="ico" width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $p . '</svg>';
}
