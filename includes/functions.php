<?php
/**
 * Fursketch — shared helpers.
 * Every page includes this file (via includes/bootstrap.php).
 */

/* ============================================================
   Output / formatting
   ============================================================ */

/** Escape for HTML output. Use this on EVERYTHING that came from a user. */
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * The address this site is actually being served from.
 *
 * Works it out from the request, so the CSS, images and links keep working
 * even if SITE_URL in config.php is wrong, has a trailing slash, is missing
 * the subfolder, or says http when the visitor is on https.
 *
 * SITE_URL is still used for command-line scripts. To pin it and switch this
 * detection off, add   define('FORCE_SITE_URL', true);   to config.php.
 */
function site_base(): string
{
    static $base = null;
    if ($base !== null) {
        return $base;
    }

    $configured = rtrim(defined('SITE_URL') ? SITE_URL : '', '/');

    if (PHP_SAPI === 'cli' || empty($_SERVER['HTTP_HOST'])
        || (defined('FORCE_SITE_URL') && FORCE_SITE_URL)) {
        return $base = $configured;
    }

    $https = (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off')
          || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')
          || ((int) ($_SERVER['SERVER_PORT'] ?? 0) === 443);

    $host = preg_replace('/[^A-Za-z0-9.\-:]/', '', (string) $_SERVER['HTTP_HOST']);
    if ($host === '') {
        return $base = $configured;
    }

    /* Which folder is the shop installed in? Compare the script's folder on
       disk with the project root, then strip that much off the URL path. */
    $urlDir = str_replace('\\', '/', dirname((string) ($_SERVER['SCRIPT_NAME'] ?? '/')));
    $fsDir  = @realpath(dirname((string) ($_SERVER['SCRIPT_FILENAME'] ?? '')));
    $fsRoot = @realpath(ROOT_PATH);

    if ($fsDir && $fsRoot && str_starts_with($fsDir, $fsRoot)) {
        $suffix = str_replace('\\', '/', substr($fsDir, strlen($fsRoot)));   // '' or '/admin' or '/api'
        if ($suffix !== '' && str_ends_with($urlDir, $suffix)) {
            $urlDir = substr($urlDir, 0, -strlen($suffix));
        }
    }

    return $base = ($https ? 'https' : 'http') . '://' . $host . rtrim($urlDir, '/');
}

/** Build a URL on this site. */
function url(string $path = ''): string
{
    return site_base() . '/' . ltrim($path, '/');
}

/** Format a price for display. */
function money($amount): string
{
    return CURRENCY_SIGN . number_format((float) $amount, 2);
}

/** Current date/time in the format the database stores. */
function now(): string
{
    return date('Y-m-d H:i:s');
}

/** Shorten text for cards and listings. */
function excerpt(?string $text, int $chars = 120): string
{
    $text = trim(strip_tags((string) $text));
    if (mb_strlen($text) <= $chars) {
        return $text;
    }
    return mb_substr($text, 0, $chars - 1) . '…';
}

/** Turn a title into a URL-friendly slug. */
function slugify(string $text): string
{
    $text = strtolower(trim($text));
    $text = preg_replace('/[^a-z0-9]+/', '-', $text);
    $text = trim((string) $text, '-');
    return $text !== '' ? $text : 'item-' . substr(bin2hex(random_bytes(4)), 0, 6);
}

/** A slug that is not already used in $table. */
function unique_slug(string $table, string $text, ?int $ignoreId = null): string
{
    $base = slugify($text);
    $slug = $base;
    $i    = 2;
    while (true) {
        $sql    = "SELECT id FROM {$table} WHERE slug = ?";
        $params = [$slug];
        if ($ignoreId) {
            $sql .= ' AND id <> ?';
            $params[] = $ignoreId;
        }
        if (!one($sql, $params)) {
            return $slug;
        }
        $slug = $base . '-' . $i++;
    }
}

/** Cryptographically strong random token. */
function random_token(int $bytes = 24): string
{
    return rtrim(strtr(base64_encode(random_bytes($bytes)), '+/', '-_'), '=');
}

/* ============================================================
   Navigation
   ============================================================ */

function redirect(string $path): void
{
    header('Location: ' . (str_starts_with($path, 'http') ? $path : url($path)));
    exit;
}

/** Is the visitor currently on this page? (for nav highlighting) */
function is_page(string $file): bool
{
    return basename($_SERVER['SCRIPT_NAME'] ?? '') === $file;
}

/* ============================================================
   Flash messages
   ============================================================ */

function flash(string $message, string $type = 'success'): void
{
    $_SESSION['flash'][] = ['message' => $message, 'type' => $type];
}

function flashes(): array
{
    $items = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $items;
}

/* ============================================================
   CSRF protection
   ============================================================ */

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = random_token(32);
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

/** Call at the top of every POST handler. Dies if the token is wrong. */
function csrf_check(): void
{
    $sent = $_POST['csrf'] ?? '';
    if (!is_string($sent) || !hash_equals(csrf_token(), $sent)) {
        http_response_code(419);
        die('Your session expired. Please go back, refresh the page and try again.');
    }
}

/* ============================================================
   Settings (editable from the admin panel)
   ============================================================ */

function setting(string $key, $default = null)
{
    static $cache = null;
    if ($cache === null) {
        $cache = [];
        foreach (all('SELECT setting_key, setting_value FROM settings') as $row) {
            $cache[$row['setting_key']] = $row['setting_value'];
        }
    }
    return array_key_exists($key, $cache) && $cache[$key] !== null ? $cache[$key] : $default;
}

function set_setting(string $key, $value): void
{
    if (one('SELECT id FROM settings WHERE setting_key = ?', [$key])) {
        update('settings', ['setting_value' => $value], 'setting_key = ?', [$key]);
    } else {
        insert('settings', ['setting_key' => $key, 'setting_value' => $value]);
    }
}

/* ============================================================
   File uploads & images
   ============================================================ */

/**
 * Validate and store an uploaded image.
 * Returns the path relative to the site root, or null on failure.
 */
function save_image(array $file, string $subdir, ?string &$error = null): ?string
{
    if (!isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        $error = 'No file was chosen.';
        return null;
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $error = 'Upload failed (error code ' . $file['error'] . '). The file may be too large.';
        return null;
    }
    if ($file['size'] > MAX_UPLOAD_MB * 1024 * 1024) {
        $error = 'That image is larger than ' . MAX_UPLOAD_MB . 'MB.';
        return null;
    }

    $info = @getimagesize($file['tmp_name']);
    if ($info === false) {
        $error = 'That file is not a valid image.';
        return null;
    }
    $allowed = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp', IMAGETYPE_GIF => 'gif'];
    if (!isset($allowed[$info[2]])) {
        $error = 'Please use a JPG, PNG, WEBP or GIF image.';
        return null;
    }

    $dir = rtrim(ROOT_PATH, '/') . '/uploads/' . trim($subdir, '/');
    if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) {
        $error = 'Could not create the upload folder. Check permissions on /uploads.';
        return null;
    }

    $name = date('Ymd') . '-' . random_token(8) . '.' . $allowed[$info[2]];
    if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $name)) {
        // fall back for CLI/test contexts
        if (!@rename($file['tmp_name'], $dir . '/' . $name)) {
            $error = 'Could not save the uploaded file.';
            return null;
        }
    }
    @chmod($dir . '/' . $name, 0644);

    return 'uploads/' . trim($subdir, '/') . '/' . $name;
}

/**
 * Store an uploaded high-resolution artwork file OUTSIDE the web-visible gallery.
 * Goes to /downloads which is blocked by .htaccess — it can only be served
 * through download.php after a paid order.
 */
function save_artwork(array $file, ?string &$error = null): ?array
{
    if (!isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        $error = 'No file was chosen.';
        return null;
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $error = 'Upload failed (error code ' . $file['error'] . ').';
        return null;
    }

    $ext     = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $allowed = ['jpg', 'jpeg', 'png', 'webp', 'pdf', 'svg', 'zip', 'ai', 'psd', 'eps'];
    if (!in_array($ext, $allowed, true)) {
        $error = 'Allowed file types: ' . implode(', ', $allowed) . '.';
        return null;
    }

    $dir = rtrim(ROOT_PATH, '/') . '/downloads';
    if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) {
        $error = 'Could not create the downloads folder.';
        return null;
    }

    $stored = date('Ymd') . '-' . random_token(12) . '.' . $ext;
    if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $stored)
        && !@rename($file['tmp_name'], $dir . '/' . $stored)) {
        $error = 'Could not save the artwork file.';
        return null;
    }
    @chmod($dir . '/' . $stored, 0640);

    return [
        'file_path' => $stored,                                 // name inside /downloads
        'file_name' => basename($file['name']),                  // what the buyer sees
        'file_size' => (int) ($file['size'] ?? 0),
    ];
}

/**
 * Make a web-sized, watermarked preview from an image already on disk.
 * Keeps the original too (used as the small thumbnail source).
 */
function make_preview(string $sourceRelPath, string $watermarkText = 'FURSKETCH', int $maxWidth = 1400): ?string
{
    if (!function_exists('imagecreatetruecolor')) {
        return null; // GD not installed — skip watermarking rather than break the upload
    }

    $src = rtrim(ROOT_PATH, '/') . '/' . ltrim($sourceRelPath, '/');
    if (!is_file($src)) {
        return null;
    }
    $info = @getimagesize($src);
    if ($info === false) {
        return null;
    }

    switch ($info[2]) {
        case IMAGETYPE_JPEG: $img = @imagecreatefromjpeg($src); break;
        case IMAGETYPE_PNG:  $img = @imagecreatefrompng($src);  break;
        case IMAGETYPE_WEBP: $img = function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($src) : null; break;
        case IMAGETYPE_GIF:  $img = @imagecreatefromgif($src);  break;
        default: $img = null;
    }
    if (!$img) {
        return null;
    }

    $w = imagesx($img);
    $h = imagesy($img);
    if ($w > $maxWidth) {
        $nh     = (int) round($h * ($maxWidth / $w));
        $resize = imagecreatetruecolor($maxWidth, $nh);
        imagefill($resize, 0, 0, imagecolorallocate($resize, 255, 255, 255));
        imagecopyresampled($resize, $img, 0, 0, 0, 0, $maxWidth, $nh, $w, $h);
        imagedestroy($img);
        $img = $resize;
        $w   = $maxWidth;
        $h   = $nh;
    }

    // Diagonal repeating watermark, kept subtle so the art still sells itself.
    $ink = imagecolorallocatealpha($img, 0, 0, 0, 105);
    $step = max(140, (int) ($w / 5));
    for ($x = -$h; $x < $w; $x += $step) {
        for ($y = $step; $y < $h + $step; $y += $step) {
            imagestring($img, 4, $x + $y, $y, $watermarkText, $ink);
        }
    }

    $outRel = 'uploads/previews/' . pathinfo($sourceRelPath, PATHINFO_FILENAME) . '-preview.jpg';
    $outAbs = rtrim(ROOT_PATH, '/') . '/' . $outRel;
    if (!is_dir(dirname($outAbs))) {
        @mkdir(dirname($outAbs), 0775, true);
    }
    imagejpeg($img, $outAbs, 82);
    imagedestroy($img);

    return is_file($outAbs) ? $outRel : null;
}

/** Human readable file size. */
function filesize_human($bytes): string
{
    $bytes = (float) $bytes;
    if ($bytes <= 0) {
        return '—';
    }
    $units = ['B', 'KB', 'MB', 'GB'];
    $i     = (int) floor(log($bytes, 1024));
    $i     = min($i, count($units) - 1);
    return round($bytes / (1024 ** $i), $i ? 1 : 0) . ' ' . $units[$i];
}

/* ============================================================
   Email
   ============================================================ */

/**
 * Send a simple HTML email. Uses PHP mail(), which works on most cPanel hosts.
 * If your host blocks it, swap this one function for SMTP (see SETUP-GUIDE.md).
 */
function send_mail(string $to, string $subject, string $htmlBody): bool
{
    $from    = setting('contact_email', SITE_EMAIL);
    $headers = [
        'MIME-Version: 1.0',
        'Content-type: text/html; charset=UTF-8',
        'From: ' . SITE_NAME . ' <' . $from . '>',
        'Reply-To: ' . $from,
    ];

    $html = '<div style="font-family:Helvetica,Arial,sans-serif;font-size:15px;line-height:1.6;color:#14110F;max-width:560px">'
          . '<p style="font-size:20px;letter-spacing:.14em;text-transform:uppercase;margin:0 0 24px">' . e(SITE_NAME) . '</p>'
          . $htmlBody
          . '<hr style="border:none;border-top:1px solid #E8E4DF;margin:32px 0 16px">'
          . '<p style="color:#7A736D;font-size:13px;margin:0">' . e(SITE_NAME) . ' · <a href="' . url() . '" style="color:#7A736D">' . e(SITE_URL) . '</a></p>'
          . '</div>';

    return @mail($to, $subject, $html, implode("\r\n", $headers));
}

/* ============================================================
   Misc
   ============================================================ */

/** Product image with a graceful fallback when none has been uploaded. */
function product_image(?array $product): string
{
    $path = $product['preview_image'] ?? '';
    if ($path && is_file(rtrim(ROOT_PATH, '/') . '/' . ltrim($path, '/'))) {
        return url($path);
    }
    return url('assets/img/placeholder.svg');
}

/** Order reference like FS-2408-3F9A */
function make_reference(string $prefix = 'FS'): string
{
    return $prefix . '-' . date('ym') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 4));
}
