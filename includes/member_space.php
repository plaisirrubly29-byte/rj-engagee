<?php
/** Espace membre : connexion par code reçu par courriel, annonces et documents réservés. */

declare(strict_types=1);

const MEMBER_COOKIE = 'rje_member';
const MEMBER_SESSION_DAYS = 60;
const MEMBER_FILE_TYPES = [
    'pdf' => ['application/pdf'],
    'jpg' => ['image/jpeg'],
    'png' => ['image/png'],
    'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip'],
    'xlsx' => ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/zip'],
    'pptx' => ['application/vnd.openxmlformats-officedocument.presentationml.presentation', 'application/zip'],
];

function member_space_install(): void
{
    $engine = ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';
    foreach (['lang' => "CHAR(2) NOT NULL DEFAULT 'fr'", 'invited_at' => 'DATETIME NULL', 'last_seen_at' => 'DATETIME NULL', 'posts_seen_at' => 'DATETIME NULL'] as $column => $type) {
        if (!db()->query("SHOW COLUMNS FROM members LIKE '$column'")->fetch()) {
            db()->exec("ALTER TABLE members ADD $column $type");
        }
    }
    db()->exec('UPDATE members m JOIN membership_requests r ON r.id = m.request_id SET m.lang = r.lang WHERE m.last_seen_at IS NULL');
    db()->exec("CREATE TABLE IF NOT EXISTS member_codes (
        email VARCHAR(190) NOT NULL,
        code_hash VARCHAR(255) NOT NULL,
        tries TINYINT UNSIGNED NOT NULL DEFAULT 0,
        expires_at DATETIME NOT NULL,
        sent_at DATETIME NOT NULL,
        hour_start DATETIME NOT NULL,
        hour_count TINYINT UNSIGNED NOT NULL DEFAULT 1,
        PRIMARY KEY (email)
    )$engine");
    db()->exec("CREATE TABLE IF NOT EXISTS member_sessions (
        token_hash CHAR(64) NOT NULL,
        member_id INT UNSIGNED NOT NULL,
        expires_at DATETIME NOT NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (token_hash), KEY idx_member_sessions (member_id)
    )$engine");
    db()->exec("CREATE TABLE IF NOT EXISTS member_posts (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT,
        title_fr VARCHAR(255) NOT NULL, title_ht VARCHAR(255) NULL, title_en VARCHAR(255) NULL,
        body_fr MEDIUMTEXT NULL, body_ht MEDIUMTEXT NULL, body_en MEDIUMTEXT NULL,
        pole VARCHAR(120) NULL,
        status ENUM('draft','published') NOT NULL DEFAULT 'draft',
        file VARCHAR(80) NULL,
        file_name VARCHAR(190) NULL,
        published_at DATETIME NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id), KEY idx_member_posts (status, published_at)
    )$engine");
}

/* ------------------------------------------------------------------ */
/* Connexion                                                           */
/* ------------------------------------------------------------------ */

/** Membres qui peuvent se connecter avec ce courriel (une famille peut partager une adresse). */
function members_by_email(string $email): array
{
    $stmt = db()->prepare("SELECT * FROM members WHERE email = ? AND status <> 'left' ORDER BY id");
    $stmt->execute([$email]);
    return $stmt->fetchAll();
}

/** Envoie un code valable 15 minutes. Sans effet si l'adresse est inconnue ou si un code vient de partir. */
function member_send_code(string $email): void
{
    $members = members_by_email($email);
    if (!$members) {
        return;
    }
    $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    $hash = password_hash($code, PASSWORD_DEFAULT);
    // Au plus un code par minute et cinq par heure : 25 essais par heure sur un million.
    $stmt = db()->prepare('UPDATE member_codes SET
            hour_count = IF(hour_start < DATE_SUB(NOW(), INTERVAL 1 HOUR), 1, hour_count + 1),
            hour_start = IF(hour_start < DATE_SUB(NOW(), INTERVAL 1 HOUR), NOW(), hour_start),
            code_hash = ?, tries = 0, expires_at = DATE_ADD(NOW(), INTERVAL 15 MINUTE), sent_at = NOW()
        WHERE email = ? AND sent_at < DATE_SUB(NOW(), INTERVAL 1 MINUTE) AND (hour_count < 5 OR hour_start < DATE_SUB(NOW(), INTERVAL 1 HOUR))');
    $stmt->execute([$hash, $email]);
    if (!$stmt->rowCount()) {
        $stmt = db()->prepare('INSERT IGNORE INTO member_codes (email, code_hash, expires_at, sent_at, hour_start) VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 15 MINUTE), NOW(), NOW())');
        $stmt->execute([$email, $hash]);
        if (!$stmt->rowCount()) {
            return;
        }
    }
    $tx = load_lang(current_lang())['member'];
    $html = mail_paragraphs_html([$tx['code_mail']]) . '<p style="margin:20px 0;font-size:30px;font-weight:bold;letter-spacing:6px;color:#3C1168;">' . $code . '</p>';
    $sent = send_mail([$email], $code . ' : ' . $tx['code_subject'], mail_layout($tx['code_subject'], $html, $tx['code_ignore']), "{$tx['code_mail']}\n\n$code\n\n{$tx['code_ignore']}");
    if (!$sent['ok']) {
        error_log('[RJE] Code membre : ' . $sent['error']);
    }
}

/** @return array[] Les membres de cette adresse si le code est bon, sinon []. */
function member_check_code(string $email, string $code): array
{
    // L'essai est compté avant la vérification : des requêtes simultanées ne donnent pas d'essais en plus.
    $stmt = db()->prepare('UPDATE member_codes SET tries = tries + 1 WHERE email = ? AND expires_at > NOW() AND tries < 5');
    $stmt->execute([$email]);
    if (!$stmt->rowCount()) {
        return [];
    }
    $stmt = db()->prepare('SELECT code_hash FROM member_codes WHERE email = ?');
    $stmt->execute([$email]);
    $hash = (string) $stmt->fetchColumn();
    if (!password_verify($code, $hash)) {
        return [];
    }
    $stmt = db()->prepare('UPDATE member_codes SET expires_at = NOW() WHERE email = ? AND code_hash = ? AND expires_at > NOW()');
    $stmt->execute([$email, $hash]);
    return $stmt->rowCount() ? members_by_email($email) : [];
}

function member_cookie(string $value, int $expires): void
{
    setcookie(MEMBER_COOKIE, $value, [
        'expires' => $expires, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax',
        'secure' => ($_SERVER['HTTPS'] ?? 'off') !== 'off' || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https',
    ]);
}

function member_login(array $member): void
{
    $token = bin2hex(random_bytes(32));
    db()->exec('DELETE FROM member_sessions WHERE expires_at < NOW()');
    db()->exec('DELETE FROM member_codes WHERE sent_at < DATE_SUB(NOW(), INTERVAL 1 DAY)');
    db()->prepare('INSERT INTO member_sessions (token_hash, member_id, expires_at) VALUES (?, ?, DATE_ADD(NOW(), INTERVAL ' . MEMBER_SESSION_DAYS . ' DAY))')->execute([hash('sha256', $token), $member['id']]);
    db()->prepare('UPDATE members SET last_seen_at = NOW(), lang = ? WHERE id = ?')->execute([current_lang(), $member['id']]);
    session_regenerate_id(true);
    member_cookie($token, time() + MEMBER_SESSION_DAYS * 86400);
}

/** Membre connecté, relu en base : une fiche supprimée ou un départ coupe l'accès aussitôt. */
function member_user(): ?array
{
    static $member = false;
    if ($member !== false) {
        return $member;
    }
    $token = (string) ($_COOKIE[MEMBER_COOKIE] ?? '');
    if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
        return $member = null;
    }
    try {
        $stmt = db()->prepare("SELECT m.* FROM member_sessions s JOIN members m ON m.id = s.member_id WHERE s.token_hash = ? AND s.expires_at > NOW() AND m.status <> 'left'");
        $stmt->execute([hash('sha256', $token)]);
        return $member = $stmt->fetch() ?: null;
    } catch (Throwable $e) {
        return $member = null;
    }
}

function member_logout(bool $everywhere): void
{
    if ($everywhere && ($m = member_user())) {
        member_revoke((int) $m['id']);
    }
    db()->prepare('DELETE FROM member_sessions WHERE token_hash = ?')->execute([hash('sha256', (string) ($_COOKIE[MEMBER_COOKIE] ?? ''))]);
    member_cookie('', time() - 3600);
}

function member_revoke(int $memberId): void
{
    db()->prepare('DELETE FROM member_sessions WHERE member_id = ?')->execute([$memberId]);
}

/* ------------------------------------------------------------------ */
/* Contenu                                                             */
/* ------------------------------------------------------------------ */

/** Annonces pour tous, et celles du pôle du membre. */
function member_posts(array $member, ?int $id = null): array
{
    $stmt = db()->prepare("SELECT * FROM member_posts WHERE status = 'published' AND (pole IS NULL OR pole = ?)" . ($id !== null ? ' AND id = ?' : '') . ' ORDER BY published_at DESC, id DESC LIMIT 50');
    $stmt->execute($id !== null ? [(string) $member['pole'], $id] : [(string) $member['pole']]);
    return $stmt->fetchAll();
}

/** Annonce publiée depuis la dernière visite de la page Annonces. */
function member_post_is_new(array $member, array $post): bool
{
    return array_key_exists('posts_seen_at', $member) && ($member['posts_seen_at'] === null || $post['published_at'] > $member['posts_seen_at']);
}

/** « Aujourd'hui », « Demain », « Dans 9 jours ». */
function member_countdown(?string $date): string
{
    if (!$date) {
        return '';
    }
    $days = (int) (new DateTime('today'))->diff(new DateTime($date))->format('%r%a');
    return $days <= 0 ? t('member.today') : ($days === 1 ? t('member.tomorrow') : str_replace(':n', (string) $days, t('member.in_days')));
}

function member_registrations(array $member): array
{
    $stmt = db()->prepare('SELECT r.id AS registration_id, r.status AS state, r.attended, r.created_at AS registered_at, e.* FROM event_registrations r JOIN events e ON e.id = r.event_id WHERE r.email = ? ORDER BY e.event_date IS NULL DESC, e.event_date DESC');
    $stmt->execute([(string) $member['email']]);
    return $stmt->fetchAll();
}

function member_formation_requests(array $member): array
{
    $stmt = db()->prepare('SELECT formation_title, request_type, status, created_at FROM formation_requests WHERE email = ? ORDER BY id DESC LIMIT 50');
    $stmt->execute([(string) $member['email']]);
    return $stmt->fetchAll();
}

function member_donations(array $member): array
{
    $stmt = db()->prepare('SELECT * FROM donations WHERE email = ? ORDER BY id DESC LIMIT 50');
    $stmt->execute([(string) $member['email']]);
    return $stmt->fetchAll();
}

/** Tout ce que le site garde sur la personne, sans les notes internes de l'équipe. */
function member_export(array $member): array
{
    $keep = static fn (array $row, array $keys): array => array_intersect_key($row, array_flip($keys));
    $request = db()->prepare('SELECT first_name, last_name, email, phone, commune, interest_domain, skills, motivation, status, lang, ip_address, created_at FROM membership_requests WHERE id = ?');
    $request->execute([(int) $member['request_id']]);
    $newsletter = db()->prepare('SELECT status, lang, created_at FROM newsletter_subscribers WHERE email = ?');
    $newsletter->execute([(string) $member['email']]);
    return [
        'fiche' => $keep($member, ['number', 'first_name', 'last_name', 'email', 'phone', 'commune', 'pole', 'role_title', 'status', 'joined_at', 'lang', 'last_seen_at']),
        'demande_adhesion' => $request->fetch() ?: null,
        'evenements' => array_map(static fn (array $r): array => $keep($r, ['title_fr', 'event_date', 'state', 'attended', 'registered_at']), member_registrations($member)),
        'formations' => member_formation_requests($member),
        'dons' => array_map(static fn (array $r): array => $keep($r, ['receipt_number', 'full_name', 'phone', 'amount', 'currency', 'method', 'reference', 'message', 'status', 'received_at', 'created_at', 'ip_address']), member_donations($member)),
        'infolettre' => $newsletter->fetch() ?: null,
    ];
}

function member_file_dir(): string
{
    return dirname(__DIR__) . '/storage/members';
}

/** @return array{0: string, 1: string} Nom sur le serveur (aléatoire) et nom d'origine. */
function member_file_store(array $file): array
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        throw new RuntimeException(($file['error'] ?? null) === UPLOAD_ERR_INI_SIZE ? 'Fichier trop lourd pour le serveur (limite : ' . ini_get('upload_max_filesize') . ').' : 'Aucun fichier reçu. Réessayez.');
    }
    if ($file['size'] > 12 * 1024 * 1024) {
        throw new RuntimeException('Fichier trop lourd : 12 Mo maximum.');
    }
    $ext = strtolower(pathinfo((string) $file['name'], PATHINFO_EXTENSION));
    $ext = $ext === 'jpeg' ? 'jpg' : $ext;
    if (!in_array((string) (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']), MEMBER_FILE_TYPES[$ext] ?? [], true)) {
        throw new RuntimeException('Format non accepté. Utilisez PDF, Word, Excel, PowerPoint, JPG ou PNG.');
    }
    $dir = member_file_dir();
    if (!is_dir($dir) && !@mkdir($dir, 0750, true) || !is_writable($dir)) {
        throw new RuntimeException('Le dossier storage/ n’est pas accessible en écriture sur le serveur.');
    }
    // Deuxième protection, si le .htaccess principal n'était pas lu.
    if (!is_file("$dir/.htaccess")) {
        file_put_contents("$dir/.htaccess", "Require all denied\n");
    }
    $name = bin2hex(random_bytes(16)) . '.' . $ext;
    if (!move_uploaded_file($file['tmp_name'], "$dir/$name")) {
        throw new RuntimeException('Le fichier n’a pas pu être enregistré.');
    }
    return [$name, mb_substr((string) preg_replace('/[\x00-\x1f"\\\\\/]+/u', ' ', (string) $file['name']), -180)];
}

function member_file_delete(?string $name): void
{
    if ($name && is_file($path = member_file_dir() . '/' . basename($name))) {
        unlink($path);
    }
}

/** Invite un membre. La date est posée avant l'envoi : deux clics n'envoient pas deux courriels. */
function member_invite(array $member, bool $again = false): array
{
    if (!$member['email'] || $member['status'] === 'left') {
        return ['ok' => false, 'error' => 'Ce membre n’a pas de courriel ou a quitté le RJE.'];
    }
    $stmt = db()->prepare('UPDATE members SET invited_at = NOW() WHERE id = ?' . ($again ? '' : ' AND invited_at IS NULL'));
    $stmt->execute([$member['id']]);
    if (!$stmt->rowCount()) {
        return ['ok' => true];
    }
    $tx = load_lang($member['lang'])['member'];
    $link = public_absolute_url('index.php?page=member&lang=' . $member['lang']);
    $lines = [str_replace(':name', $member['first_name'], $tx['mail_hello']), str_replace(':number', $member['number'], $tx['invite_text']), str_replace(':email', $member['email'], $tx['invite_how'])];
    $html = mail_paragraphs_html($lines) . '<p style="margin:20px 0;"><a href="' . e($link) . '" style="background:#3C1168;color:#ffffff;padding:12px 20px;border-radius:6px;text-decoration:none;">' . e($tx['open']) . '</a></p>';
    $sent = send_mail([$member['email']], $tx['invite_subject'], mail_layout($tx['invite_subject'], $html), implode("\n\n", [...$lines, $link]));
    if (!$sent['ok']) {
        db()->prepare('UPDATE members SET invited_at = ? WHERE id = ?')->execute([$member['invited_at'], $member['id']]);
    }
    return $sent;
}
