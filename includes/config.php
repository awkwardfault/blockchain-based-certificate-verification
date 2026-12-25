<?php
// ─── Database Configuration ───────────────────────────────────────────────────
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'university_db');
define('DB_CHARSET', 'utf8mb4');

// ─── Site Configuration ───────────────────────────────────────────────────────
define('SITE_NAME', 'Varendra University');
define('SITE_TAGLINE', 'Shaping Minds. Building Futures.');
define('SITE_URL', 'http://localhost/university');
define('SITE_EMAIL', 'info@varendra.edu.bd');
define('SITE_PHONE', '+880 721-775577');
define('SITE_ADDRESS', 'Kazla, Motihar, Rajshahi 6204, Bangladesh');
define('FOUNDED_YEAR', '2010');

// ─── PDO Connection (Singleton) ───────────────────────────────────────────────
class Database
{
    private static ?PDO $instance = null;

    public static function get(): PDO
    {
        if (self::$instance === null) {
            $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ];
            try {
                self::$instance = new PDO($dsn, DB_USER, DB_PASS, $options);
            } catch (PDOException $e) {
                die(json_encode(['error' => 'Database connection failed: ' . $e->getMessage()]));
            }
        }
        return self::$instance;
    }
}

// ─── Helper: fetch one row ────────────────────────────────────────────────────
function db_one(string $sql, array $params = []): ?array
{
    try {
        $stmt = Database::get()->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch();
        return $row ?: null;
    } catch (PDOException $e) {
        error_log('db_one error: ' . $e->getMessage() . ' | SQL: ' . $sql);
        return null;
    }
}

// ─── Helper: fetch many rows ──────────────────────────────────────────────────
function db_all(string $sql, array $params = []): array
{
    try {
        $stmt = Database::get()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log('db_all error: ' . $e->getMessage() . ' | SQL: ' . $sql);
        return [];
    }
}

// ─── Helper: execute (INSERT/UPDATE/DELETE) ───────────────────────────────────
// Returns the last insert id on success (0 for UPDATE/DELETE with no auto-increment),
// or false on failure — callers must check for `false`, not just truthiness of 0.
function db_exec(string $sql, array $params = [])
{
    try {
        $stmt = Database::get()->prepare($sql);
        $stmt->execute($params);
        return (int) Database::get()->lastInsertId();
    } catch (PDOException $e) {
        error_log('db_exec error: ' . $e->getMessage() . ' | SQL: ' . $sql);
        return false;
    }
}

// ─── Session & Flash ──────────────────────────────────────────────────────────
if (session_status() === PHP_SESSION_NONE)
    session_start();

function flash(string $key, string $msg = '', string $type = 'success'): ?array
{
    if ($msg) {
        $_SESSION['flash'][$key] = ['msg' => $msg, 'type' => $type];
        return null;
    }
    if (isset($_SESSION['flash'][$key])) {
        $f = $_SESSION['flash'][$key];
        unset($_SESSION['flash'][$key]);
        return $f;
    }
    return null;
}

function isLoggedIn(): bool
{
    return isset($_SESSION['user_id']);
}
function isAdmin(): bool
{
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

function authRedirect(string $url = '/university/admin/'): void
{
    if (!isLoggedIn()) {
        header("Location: $url");
        exit;
    }
}

// ─── Site Settings (DB-backed, cached per-request) ──────────────────────────────
function getAllSettings(): array
{
    static $cache = null;
    if ($cache === null) {
        $defaults = [
            'site_logo' => '',
            'site_name' => SITE_NAME,
            'site_tagline' => SITE_TAGLINE,
            'color_primary' => '#4F46E5',
            'color_primary_dark' => '#1E1B4B',
            'color_accent' => '#0D9488',
            'color_highlight' => '#F59E0B',
            'font_body' => 'Inter',
            'font_display' => 'Playfair Display',
            'font_base_size' => '16',
        ];
        try {
            $rows = db_all("SELECT setting_key, setting_value FROM settings");
            $cache = array_merge($defaults, array_column($rows, 'setting_value', 'setting_key'));
        } catch (Exception $e) {
            // settings table may not exist yet (pre-migration) — fall back to defaults
            $cache = $defaults;
        }
    }
    return $cache;
}

function getSetting(string $key, string $default = ''): string
{
    $all = getAllSettings();
    return $all[$key] !== '' && $all[$key] !== null ? $all[$key] : $default;
}

// ─── Sanitize ─────────────────────────────────────────────────────────────────
function h(string $s): string
{
    return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
}
function slugify(string $s): string
{
    $s = strtolower(trim($s));
    $s = preg_replace('/[^a-z0-9\s-]/', '', $s);
    return preg_replace('/[\s-]+/', '-', $s);
}

// ─── Image URL Resolution ──────────────────────────────────────────────────────
/**
 * Resolve a stored image path into a full URL usable in <img src>.
 * Handles local uploads (/assets/uploads/...), legacy relative paths, and external URLs.
 */
function resolveImageUrl(?string $path): ?string
{
    if (!$path)
        return null;
    if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
        return $path;
    }
    return SITE_URL . $path;
}

/**
 * Append an Unsplash sizing query param safely (only for Unsplash URLs);
 * for local uploads or other hosts, returns the resolved URL unchanged.
 */
function imageThumb(?string $path, int $w = 600): ?string
{
    $resolved = resolveImageUrl($path);
    if (!$resolved)
        return null;
    if (str_contains($resolved, 'images.unsplash.com')) {
        $resolved .= (str_contains($resolved, '?') ? '&' : '?') . 'w=' . $w;
    }
    return $resolved;
}