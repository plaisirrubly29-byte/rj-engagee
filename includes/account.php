<?php
/** Sécurité des comptes : mot de passe oublié et double authentification (TOTP, RFC 6238). */

declare(strict_types=1);

const TOTP_ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

function totp_secret(): string
{
    $secret = '';
    for ($i = 0; $i < 32; $i++) {
        $secret .= TOTP_ALPHABET[random_int(0, 31)];
    }
    return $secret;
}

function totp_code(string $secret, int $step): string
{
    $bits = '';
    foreach (str_split($secret) as $char) {
        $bits .= str_pad(decbin((int) strpos(TOTP_ALPHABET, $char)), 5, '0', STR_PAD_LEFT);
    }
    $key = '';
    foreach (str_split($bits, 8) as $byte) {
        $key .= strlen($byte) === 8 ? chr((int) bindec($byte)) : '';
    }
    $hash = hash_hmac('sha1', pack('J', $step), $key, true);
    $value = unpack('N', substr($hash, ord($hash[19]) & 15, 4))[1] & 0x7fffffff;
    return str_pad((string) ($value % 1000000), 6, '0', STR_PAD_LEFT);
}

/** Période du code s'il est bon (30 s de décalage admises), sinon null. */
function totp_check(string $secret, string $code, int $lastStep = 0): ?int
{
    $now = intdiv(time(), 30);
    foreach ([$now, $now - 1, $now + 1] as $step) {
        if ($step > $lastStep && hash_equals(totp_code($secret, $step), $code)) {
            return $step;
        }
    }
    return null;
}

/** Vérifie un code de l'application ou un code de secours ; chacun ne sert qu'une fois. */
function second_factor_ok(array $admin, string $input): bool
{
    $input = strtoupper((string) preg_replace('/[\s-]/', '', $input));
    if (preg_match('/^\d{6}$/', $input)) {
        $step = totp_check((string) $admin['totp_secret'], $input, (int) $admin['totp_last']);
        if ($step === null) {
            return false;
        }
        $stmt = db()->prepare('UPDATE admins SET totp_last = ? WHERE id = ? AND totp_last < ?');
        $stmt->execute([$step, $admin['id'], $step]);
        return $stmt->rowCount() === 1;
    }
    $codes = json_decode((string) $admin['recovery_codes'], true) ?: [];
    $left = array_values(array_diff($codes, [hash('sha256', $input)]));
    if (count($left) === count($codes)) {
        return false;
    }
    $stmt = db()->prepare('UPDATE admins SET recovery_codes = ? WHERE id = ? AND recovery_codes = ?');
    $stmt->execute([cms_json($left), $admin['id'], $admin['recovery_codes']]);
    return $stmt->rowCount() === 1;
}

/** @return array{0: string[], 1: string} Codes à montrer une seule fois, et leur empreinte à enregistrer. */
function recovery_codes(): array
{
    $codes = [];
    for ($i = 0; $i < 8; $i++) {
        $codes[] = substr(totp_secret(), 0, 5) . '-' . substr(totp_secret(), 0, 5);
    }
    return [$codes, cms_json(array_map(static fn (string $c): string => hash('sha256', str_replace('-', '', $c)), $codes))];
}

/** Trop de codes faux pour ce compte, quelle que soit l'adresse IP. */
function second_factor_blocked(string $email): bool
{
    $stmt = db()->prepare("SELECT COUNT(*) FROM audit_log WHERE action = '2fa_failed' AND details = ? AND created_at > DATE_SUB(NOW(), INTERVAL 15 MINUTE)");
    $stmt->execute([$email]);
    return (int) $stmt->fetchColumn() >= 10;
}

/** Enregistre un mot de passe : les autres sessions et les liens de réinitialisation cessent de fonctionner. */
function set_admin_password(int $id, string $password): void
{
    db()->prepare('UPDATE admins SET password_hash = ?, auth_version = auth_version + 1, reset_token = NULL, reset_expires = NULL WHERE id = ?')
        ->execute([password_hash($password, PASSWORD_DEFAULT), $id]);
    if ((int) (admin_user()['id'] ?? 0) === $id) {
        unset($_SESSION['weak_password']);
        $_SESSION['admin']['v'] = (int) ($_SESSION['admin']['v'] ?? 0) + 1;
    }
}

/** Adresse du back-office pour les courriels. Jamais déduite de la requête : elle pourrait être falsifiée. */
function admin_mail_url(string $path): ?string
{
    global $config;
    $base = rtrim((string) $config['admin_url'], '/');
    if ($base === '') {
        $site = rtrim((string) app_config('mail.site_url', ''), '/');
        $base = $site === '' ? '' : $site . '/admin';
    }
    return $base === '' ? null : "$base/$path";
}

function send_reset_link(string $email): void
{
    $stmt = db()->prepare('SELECT * FROM admins WHERE email = ? AND is_active = 1 AND (reset_expires IS NULL OR reset_expires < DATE_ADD(NOW(), INTERVAL 55 MINUTE))');
    $stmt->execute([$email]);
    $admin = $stmt->fetch();
    if (!$admin) {
        return; // compte inconnu, ou lien envoyé il y a moins de 5 minutes
    }
    $token = bin2hex(random_bytes(32));
    $link = admin_mail_url('reset.php?t=' . $token);
    if (!$link) {
        error_log('[RJE] Mot de passe oublié : indiquez SITE_URL dans le fichier .env.');
        return;
    }
    db()->prepare('UPDATE admins SET reset_token = ?, reset_expires = DATE_ADD(NOW(), INTERVAL 1 HOUR) WHERE id = ?')->execute([hash('sha256', $token), $admin['id']]);
    $lines = ['Bonjour ' . $admin['name'] . ',', 'Vous avez demandé un nouveau mot de passe pour le tableau de bord du RJE. Ce lien fonctionne une seule fois, pendant une heure.'];
    $end = 'Si vous n’avez rien demandé, ignorez ce message : votre mot de passe ne change pas.';
    $html = mail_paragraphs_html($lines) . '<p style="margin:20px 0;"><a href="' . e($link) . '" style="background:#3C1168;color:#ffffff;padding:12px 20px;border-radius:6px;text-decoration:none;">Choisir un nouveau mot de passe</a></p>';
    $sent = send_mail([$email], 'Nouveau mot de passe — RJE', mail_layout('Nouveau mot de passe', $html, $end), implode("\n\n", [...$lines, $link, $end]));
    if (!$sent['ok']) {
        error_log('[RJE] Mot de passe oublié : ' . $sent['error']);
    }
}

function reset_token_admin(string $token): ?array
{
    if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
        return null;
    }
    $stmt = db()->prepare('SELECT * FROM admins WHERE reset_token = ? AND reset_expires > NOW() AND is_active = 1');
    $stmt->execute([hash('sha256', $token)]);
    return $stmt->fetch() ?: null;
}
