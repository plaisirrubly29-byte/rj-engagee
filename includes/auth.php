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

function require_admin(): void
{
    if (!is_admin_logged_in()) {
        flash('warning', 'Veuillez vous connecter.');
        redirect('admin/login.php');
    }
}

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
        'communication' => ['dashboard', 'news', 'pages', 'notifications'],
        'memberships' => ['dashboard', 'memberships', 'notifications'],
        'projects' => ['dashboard', 'formations', 'projects', 'formation_requests', 'notifications'],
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

function attempt_login(string $email, string $password): bool
{
    $stmt = db()->prepare('SELECT * FROM admins WHERE email = ? AND is_active = 1 LIMIT 1');
    $stmt->execute([mb_strtolower(trim($email))]);
    $admin = $stmt->fetch();
    if (!$admin || !password_verify($password, $admin['password_hash'])) {
        return false;
    }

    session_regenerate_id(true);
    $_SESSION['admin'] = [
        'id' => (int) $admin['id'],
        'name' => $admin['name'],
        'email' => $admin['email'],
        'role' => $admin['role'],
    ];

    db()->prepare('UPDATE admins SET last_login_at = NOW() WHERE id = ?')->execute([(int) $admin['id']]);
    audit('login', 'Connexion administrateur');
    return true;
}

function logout_admin(): void
{
    if (is_admin_logged_in()) {
        audit('logout', 'Déconnexion');
    }
    unset($_SESSION['admin']);
    session_regenerate_id(true);
}
