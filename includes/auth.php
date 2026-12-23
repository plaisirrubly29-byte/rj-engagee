<?php
/**
 * Authentification administrateur
 */

declare(strict_types=1);

function admin_user(): ?array
{
    return $_SESSION['admin'] ?? null;
}

function is_admin_logged_in(): bool
{
    return admin_user() !== null;
}

/** Relit le compte en base : un compte désactivé ou un rôle modifié prend effet aussitôt. */
function refresh_admin(): bool
{
    if (!is_admin_logged_in()) {
        return false;
    }
    cms_migrate();
    $stmt = db()->prepare('SELECT id, name, email, role, auth_version AS v FROM admins WHERE id = ? AND is_active = 1');
    $stmt->execute([(int) admin_user()['id']]);
    $admin = $stmt->fetch();
    // Mot de passe changé depuis : cette session n'est plus valable.
    if (!$admin || (int) $admin['v'] !== (int) (admin_user()['v'] ?? 0)) {
        unset($_SESSION['admin']);
        return false;
    }
    $_SESSION['admin'] = ['id' => (int) $admin['id']] + $admin;
    return true;
}

function require_admin(): void
{
    if (!refresh_admin()) {
        flash('warning', 'Veuillez vous connecter.');
        redirect('admin/login.php');
    }
}

const ADMIN_ROLES = [
    'super_admin' => ['Super administrateur', 'Accès complet : comptes, réglages, permissions'],
    'communication' => ['Communication', 'Pages, actualités, événements, médias, messages et partenariats'],
    'memberships' => ['Responsable des adhésions', 'Demandes d’adhésion et registre des membres'],
    'projects' => ['Responsable des projets', 'Formations, événements, projets et demandes de formation'],
];

function admin_can(string $permission): bool
{
    $user = admin_user();
    if (!$user) {
        return false;
    }
    $role = $user['role'] ?? '';
    if ($role === 'super_admin') {
        return true;
    }
    $matrix = [
        'communication' => ['dashboard', 'news', 'pages', 'events', 'member_posts', 'media', 'history', 'contacts', 'newsletter', 'partnerships', 'notifications'],
        'memberships' => ['dashboard', 'memberships', 'member_posts', 'notifications'],
        'projects' => ['dashboard', 'formations', 'events', 'projects', 'formation_requests', 'media', 'history', 'notifications'],
    ];
    return in_array($permission, $matrix[$role] ?? [], true);
}

function require_permission(string $permission): void
{
    require_admin();
    if (!admin_can($permission)) {
        flash('danger', 'Accès non autorisé.');
        redirect('admin/index.php');
    }
}

/** Limite par adresse IP, en plus de la limite par session (qu'un robot contourne facilement). */
function login_blocked(): bool
{
    $stmt = db()->prepare("SELECT COUNT(*) FROM audit_log WHERE action = 'login_failed' AND ip_address = ? AND created_at > DATE_SUB(NOW(), INTERVAL 15 MINUTE)");
    $stmt->execute([client_ip()]);
    return (int) $stmt->fetchColumn() >= 10;
}

/** Vérifie le mot de passe. Avec la double authentification, la connexion attend encore le code. */
function attempt_login(string $email, string $password): bool
{
    $stmt = db()->prepare('SELECT * FROM admins WHERE email = ? AND is_active = 1 LIMIT 1');
    $stmt->execute([mb_strtolower(trim($email))]);
    $admin = $stmt->fetch();
    if (!$admin || !password_verify($password, $admin['password_hash'])) {
        audit('login_failed', mb_substr($email, 0, 190));
        return false;
    }

    if ($admin['totp_secret']) {
        session_regenerate_id(true);
        $_SESSION['login_2fa'] = ['id' => (int) $admin['id'], 'v' => (int) $admin['auth_version'], 'until' => time() + 600];
        return true;
    }
    complete_login($admin);
    return true;
}

function complete_login(array $admin): void
{
    session_regenerate_id(true);
    unset($_SESSION['login_2fa']);
    $_SESSION['admin'] = [
        'id' => (int) $admin['id'],
        'name' => $admin['name'],
        'email' => $admin['email'],
        'role' => $admin['role'],
        'v' => (int) $admin['auth_version'],
    ];

    db()->prepare('UPDATE admins SET last_login_at = NOW() WHERE id = ?')->execute([(int) $admin['id']]);
    audit('login', 'Connexion administrateur');
}

function logout_admin(): void
{
    if (is_admin_logged_in()) {
        audit('logout', 'Déconnexion');
    }
    unset($_SESSION['admin']);
    session_regenerate_id(true);
}
