<?php
define('DB_PATH', __DIR__ . '/../data/bivouac.db');
define('ADMIN_PASSWORD_HASH', password_hash('changeme2024', PASSWORD_DEFAULT)); // Change this!
define('ADMIN_SESSION_KEY', 'bivouac_admin_auth');

function get_db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $pdo = new PDO('sqlite:' . DB_PATH);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        init_db($pdo);
    }
    return $pdo;
}

function init_db(PDO $pdo): void {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS bivouacs (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL,
            slug TEXT NOT NULL UNIQUE,
            date TEXT NOT NULL,
            km REAL,
            elevation INTEGER,
            max_participants INTEGER DEFAULT 10,
            description TEXT,
            status TEXT DEFAULT 'open', -- open | done | cancelled
            gps_lat REAL,
            gps_lng REAL,
            meeting_point TEXT,
            meeting_time TEXT,
            gpx_file TEXT,
            cover_image TEXT,
            created_at TEXT DEFAULT (datetime('now'))
        );

        CREATE TABLE IF NOT EXISTS registrations (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            bivouac_id INTEGER NOT NULL,
            firstname TEXT NOT NULL,
            email_hash TEXT NOT NULL,   -- SHA-256 of lowercased email
            email_masked TEXT NOT NULL, -- e.g. j***@gmail.com
            experience TEXT NOT NULL,   -- debutant | intermediaire | experimente
            message TEXT,
            confirmed INTEGER DEFAULT 0,
            registered_at TEXT DEFAULT (datetime('now')),
            FOREIGN KEY (bivouac_id) REFERENCES bivouacs(id)
        );

        CREATE TABLE IF NOT EXISTS photos (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            bivouac_id INTEGER NOT NULL,
            filename TEXT NOT NULL,
            caption TEXT,
            uploaded_at TEXT DEFAULT (datetime('now')),
            FOREIGN KEY (bivouac_id) REFERENCES bivouacs(id)
        );
    ");
}

function slugify(string $text): string {
    $text = transliterator_transliterate('Any-Latin; Latin-ASCII; Lower()', $text);
    $text = preg_replace('/[^a-z0-9]+/', '-', $text);
    return trim($text, '-');
}

function mask_email(string $email): string {
    [$local, $domain] = explode('@', strtolower(trim($email)));
    $masked = substr($local, 0, 1) . str_repeat('*', max(2, strlen($local) - 1));
    return $masked . '@' . $domain;
}

function hash_email(string $email): string {
    return hash('sha256', strtolower(trim($email)));
}

function is_admin(): bool {
    if (session_status() === PHP_SESSION_NONE) session_start();
    return !empty($_SESSION[ADMIN_SESSION_KEY]);
}

function require_admin(): void {
    if (!is_admin()) {
        header('Location: /admin/login.php');
        exit;
    }
}

function get_bivouac_count(int $bivouac_id): int {
    $db = get_db();
    $stmt = $db->prepare("SELECT COUNT(*) FROM registrations WHERE bivouac_id = ?");
    $stmt->execute([$bivouac_id]);
    return (int)$stmt->fetchColumn();
}

function is_registered(int $bivouac_id, string $email): bool {
    $db = get_db();
    $hash = hash_email($email);
    $stmt = $db->prepare("SELECT COUNT(*) FROM registrations WHERE bivouac_id = ? AND email_hash = ?");
    $stmt->execute([$bivouac_id, $hash]);
    return (int)$stmt->fetchColumn() > 0;
}

function format_date_fr(string $date): string {
    $months = ['janvier','février','mars','avril','mai','juin','juillet','août','septembre','octobre','novembre','décembre'];
    $ts = strtotime($date);
    return date('d', $ts) . ' ' . $months[(int)date('n', $ts) - 1] . ' ' . date('Y', $ts);
}
