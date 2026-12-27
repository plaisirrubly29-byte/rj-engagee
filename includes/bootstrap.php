<?php
/**
 * Bootstrap application — RJE
 */

declare(strict_types=1);

$config = require __DIR__ . '/../config/config.php';
$dbConfig = require __DIR__ . '/../config/database.php';

date_default_timezone_set($config['timezone']);

// Back-office sur son propre sous-domaine (ADMIN_URL) : l'ancienne adresse /admin/ y renvoie.
if (on_admin_host()) {
    header('X-Robots-Tag: noindex, nofollow');
} elseif ($config['admin_url'] !== '' && basename(dirname($_SERVER['SCRIPT_NAME'] ?? '')) === 'admin') {
    $target = basename($_SERVER['SCRIPT_NAME']);
    $query = (string) ($_SERVER['QUERY_STRING'] ?? '');
    header('Location: ' . $config['admin_url'] . '/' . ($target === 'index.php' ? '' : $target) . ($query !== '' ? '?' . $query : ''), true, 302);
    exit;
}

security_headers();
ini_set('display_errors', '0'); // une erreur va au journal, jamais à l'écran du visiteur
ini_set('log_errors', '1');

if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', '1');
    session_name($config['session_name']);
    session_set_cookie_params([
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => is_https(),
    ]);
    session_start();
}

require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/mailer.php';
require_once __DIR__ . '/mail_templates.php';
require_once __DIR__ . '/cms.php';
require_once __DIR__ . '/cms_blocks.php';
require_once __DIR__ . '/newsletter.php';
require_once __DIR__ . '/account.php';
require_once __DIR__ . '/members.php';
require_once __DIR__ . '/events.php';
require_once __DIR__ . '/campaigns.php';
require_once __DIR__ . '/member_space.php';
require_once __DIR__ . '/donations.php';
require_once __DIR__ . '/news.php';
require_once __DIR__ . '/people.php';

/**
 * Connexion PDO (lazy)
 */
function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    global $dbConfig;
    $dsn = sprintf(
        'mysql:host=%s;port=%d;dbname=%s;charset=%s',
        $dbConfig['host'],
        $dbConfig['port'],
        $dbConfig['dbname'],
        $dbConfig['charset']
    );

    $pdo = new PDO($dsn, $dbConfig['user'], $dbConfig['pass'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);

    return $pdo;
}

function app_config(?string $key = null, mixed $default = null): mixed
{
    global $config;
    if ($key === null) {
        return $config;
    }
    // Coordonnées et réseaux sociaux : modifiables dans Admin → Réglages.
    if (preg_match('/^(contact|social)\./', $key) && ($custom = cms_setting($key)) !== null) {
        return $custom;
    }
    $parts = explode('.', $key);
    $value = $config;
    foreach ($parts as $part) {
        if (!is_array($value) || !array_key_exists($part, $value)) {
            return $default;
        }
        $value = $value[$part];
    }
    return $value;
}

/**
 * Domaine du site. L'en-tête Host vient du visiteur : seul un domaine connu est repris,
 * sinon un lien envoyé par courriel pourrait mener ailleurs.
 */
function trusted_host(): string
{
    global $config;
    $host = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));
    $known = array_filter([parse_url($config['mail']['site_url'], PHP_URL_HOST), parse_url($config['admin_url'], PHP_URL_HOST)]);
    $name = (string) preg_replace('/:\d+$/', '', $host);
    if (in_array($name, $known, true) || preg_match('/^((www|bo)\.)?rj-engagee\.com$|^(.+\.)?localhost$|^127\.0\.0\.1$|^192\.168\.\d+\.\d+$/', $name)) {
        return $host;
    }
    return $known ? reset($known) : 'rj-engagee.com';
}

function is_https(): bool
{
    return ($_SERVER['HTTPS'] ?? 'off') !== 'off' || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
}

/** Jeton à usage unique des scripts écrits dans la page : tout autre script en ligne est refusé par le navigateur. */
function csp_nonce(): string
{
    static $nonce = null;
    return $nonce ??= bin2hex(random_bytes(16));
}

/** En plus des en-têtes de .htaccess. Le navigateur n'exécute que les scripts du site, même si du code étranger se glissait dans un texte. */
function security_headers(): void
{
    global $config;
    header('Content-Security-Policy: ' . implode('; ', [
        "default-src 'self'",
        "script-src 'self' 'nonce-" . csp_nonce() . "'",
        "style-src 'self' 'unsafe-inline'",
        "img-src 'self' data: blob: https:",
        "frame-src 'self' https://www.youtube-nocookie.com https://player.vimeo.com",
        trim("form-action 'self' " . rtrim((string) $config['admin_url'], '/')),
        "base-uri 'none'",
        "object-src 'none'",
        "frame-ancestors 'self'",
    ]));
    header_remove('X-Powered-By');
    if (is_https()) {
        header('Strict-Transport-Security: max-age=31536000');
    }
}

/** Vrai quand la page est demandée sur le sous-domaine du back-office. */
function on_admin_host(): bool
{
    global $config;
    $host = strtolower((string) preg_replace('/:\d+$/', '', (string) ($_SERVER['HTTP_HOST'] ?? '')));
    $configured = strtolower((string) parse_url($config['admin_url'], PHP_URL_HOST));
    return $configured !== '' ? $host === $configured : str_starts_with($host, 'bo.');
}

/** Adresse d'une page du site public, y compris depuis le sous-domaine du back-office. */
function public_url(string $path = ''): string
{
    if (!on_admin_host()) {
        return base_url($path);
    }
    $site = rtrim((string) app_config('mail.site_url', ''), '/');
    if ($site === '') {
        $site = (is_https() ? 'https://' : 'http://') . preg_replace('/^bo\./i', '', trusted_host());
    }
    return $site . '/' . ltrim($path, '/');
}

/** Comme public_url(), toujours avec le domaine (courriels, exports). */
function public_absolute_url(string $path): string
{
    $url = public_url($path);
    return preg_match('~^https?://~', $url) ? $url : absolute_url($path);
}

function base_url(string $path = ''): string
{
    if (on_admin_host() && preg_match('~^/?admin/(.*)$~s', $path, $m)) {
        return '/' . preg_replace('~^index\.php~', '', $m[1]);
    }
    $configured = trim((string) app_config('base_url', ''));
    if ($configured === '') {
        $script = $_SERVER['SCRIPT_NAME'] ?? '';
        // /dashboard/REJ/index.php -> /dashboard/REJ
        $dir = str_replace('\\', '/', dirname($script));
        if (str_ends_with($dir, '/admin') || str_ends_with($dir, '/handlers')) {
            $dir = dirname($dir);
        }
        $configured = rtrim($dir, '/');
        if ($configured === '' || $configured === '.') {
            $configured = '';
        }
    }
    $path = ltrim($path, '/');
    return $configured . ($path !== '' ? '/' . $path : '');
}

/** Adresse complète (avec domaine), pour les aperçus et boutons de partage. */
function share_url(string $url): string
{
    return (is_https() ? 'https://' : 'http://') . trusted_host() . '/' . ltrim($url, '/');
}

/** Le RJE décrit pour les moteurs de recherche (schema.org). */
function schema_organization(): array
{
    $social = array_filter(array_map(static fn (string $n): string => (string) app_config("social.$n", ''), ['facebook', 'x', 'instagram', 'linkedin']), static fn (string $u): bool => (bool) preg_match('~^https?://~i', $u));
    return array_filter([
        '@type' => 'NGO',
        'name' => 'Réseau Jeunesse Engagée',
        'alternateName' => 'RJE',
        'url' => share_url(base_url()),
        'logo' => share_url(asset('img/logo-rje.png')),
        'areaServed' => 'HT',
        'sameAs' => array_values($social),
    ]);
}

function asset(string $path): string
{
    $path = ltrim($path, '/');
    if (!str_starts_with($path, 'img/')) {
        return base_url('assets/' . $path);
    }
    // Images remplacées depuis l'éditeur visuel.
    $custom = cms_setting_json('images')[$path] ?? '';
    $url = base_url($custom !== '' ? $custom : 'assets/' . $path);
    return cms_edit_mode() ? $url . '?cms_img=' . rawurlencode($path) : $url;
}

function redirect(string $path): void
{
    if (preg_match('#^https?://#i', $path)) {
        header('Location: ' . $path);
        exit;
    }
    header('Location: ' . base_url(ltrim($path, '/')));
    exit;
}

function current_lang(): string
{
    $supported = app_config('supported_langs', ['fr']);
    if (isset($_GET['lang']) && in_array($_GET['lang'], $supported, true)) {
        $_SESSION['lang'] = $_GET['lang'];
    }
    $lang = $_SESSION['lang'] ?? app_config('default_lang', 'fr');
    return in_array($lang, $supported, true) ? $lang : 'fr';
}

function load_lang(string $lang): array
{
    static $cache = [];
    if (isset($cache[$lang])) {
        return $cache[$lang];
    }
    $dict = cms_dict($lang);
    return $cache[$lang] = cms_edit_mode() ? cms_mark_dict($dict) : $dict;
}

function t(string $key, ?array $replace = null): string
{
    $dict = load_lang(current_lang());
    $parts = explode('.', $key);
    $value = $dict;
    foreach ($parts as $part) {
        if (!is_array($value) || !array_key_exists($part, $value)) {
            return $key;
        }
        $value = $value[$part];
    }
    if (!is_string($value)) {
        return $key;
    }
    if ($replace) {
        foreach ($replace as $k => $v) {
            $value = str_replace(':' . $k, (string) $v, $value);
        }
    }
    return $value;
}

function localized(array $row, string $field): string
{
    $lang = current_lang();
    $key = $field . '_' . $lang;
    // Titres et résumés sont éditables directement ; le contenu long l'est dans sa fiche.
    $table = cms_edit_mode() && $field !== 'content' ? cms_row_table($row) : null;
    $mark = static fn (string $value): string => $table ? cms_mark("@$table:" . (int) $row['id'] . ":$field", $value) : $value;
    if (!empty($row[$key])) {
        return $mark((string) $row[$key]);
    }
    if (!empty($row[$field . '_fr'])) {
        // Le public lit le français ; seule la personne qui modifie la page voit qu'il manque une traduction.
        return $mark((string) $row[$field . '_fr']) . ($lang !== 'fr' && cms_edit_mode() ? ' [' . t('common.translation_missing') . ']' : '');
    }
    return '';
}

/** Le contenu n'existe qu'en français dans la langue affichée. */
function only_french(array $row): bool
{
    return current_lang() !== 'fr' && empty($row['title_' . current_lang()]) && !empty($row['title_fr']);
}

/** Texte court pour Google et les partages : balises retirées, coupé entre deux mots. */
function meta_text(string $html): string
{
    $text = trim((string) preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags(str_replace('<', ' <', $html)), ENT_QUOTES, 'UTF-8')));
    return mb_strlen($text) <= 160 ? $text : preg_replace('/\s+\S*$/u', '', mb_substr($text, 0, 157)) . '…';
}

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function csrf_token(): string
{
    $key = app_config('csrf_key', 'rje_csrf_token');
    if (empty($_SESSION[$key])) {
        $_SESSION[$key] = bin2hex(random_bytes(32));
    }
    return $_SESSION[$key];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function verify_csrf(mixed $token): bool
{
    $key = app_config('csrf_key', 'rje_csrf_token');
    $session = $_SESSION[$key] ?? '';
    return is_string($token) && $session !== '' && hash_equals($session, $token);
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function get_flash(): ?array
{
    if (empty($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

function client_ip(): string
{
    return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
}

/**
 * Enregistre une notification admin.
 * $mailResult : résultat d'un envoi déjà fait par l'appelant (ex. adhésion) ;
 * null = envoi d'un courriel simple à mail.notify_to.
 */
function create_notification(string $type, string $title, string $body, ?string $table = null, ?int $id = null, ?array $mailResult = null): void
{
    $emailSent = 0;
    $emailError = null;

    if ($mailResult === null && app_config('mail.enabled')) {
        $subject = '[RJE] ' . $title;
        $mailResult = send_mail([(string) app_config('mail.notify_to', '')], $subject, mail_layout($subject, nl2br(e($body))), $body);
    }
    if ($mailResult !== null) {
        $emailSent = !empty($mailResult['ok']) ? 1 : 0;
        $emailError = $emailSent ? null : mb_substr((string) ($mailResult['error'] ?? 'Échec envoi courriel'), 0, 255);
    }

    $stmt = db()->prepare(
        'INSERT INTO notifications (type, title, body, related_table, related_id, email_sent, email_error)
         VALUES (?, ?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([$type, $title, $body, $table, $id, $emailSent, $emailError]);
}

function audit(string $action, ?string $details = null): void
{
    $adminId = $_SESSION['admin']['id'] ?? null;
    $stmt = db()->prepare(
        'INSERT INTO audit_log (admin_id, action, details, ip_address) VALUES (?, ?, ?, ?)'
    );
    $stmt->execute([$adminId, $action, $details, client_ip()]);
}

function page_url(string $page, array $query = []): string
{
    $query = array_merge(['page' => $page], $query);
    return base_url('index.php?' . http_build_query($query));
}

function lang_url(string $lang): string
{
    $params = $_GET;
    $params['lang'] = $lang;
    $script = basename($_SERVER['SCRIPT_NAME'] ?? 'index.php');
    if (str_contains(($_SERVER['SCRIPT_NAME'] ?? ''), '/admin/')) {
        return base_url('admin/' . $script . '?' . http_build_query($params));
    }
    return base_url('index.php?' . http_build_query($params));
}
