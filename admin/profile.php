<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';
require_admin();

if (is_post()) {
    $stmt = db()->prepare('SELECT password_hash FROM admins WHERE id = ?');
    $stmt->execute([(int) admin_user()['id']]);
    $hash = (string) $stmt->fetchColumn();
    $new = (string) post('new_password');
    $error = match (true) {
        !verify_csrf($_POST['_csrf'] ?? null) => 'Session expirée. Réessayez.',
        !rate_limit('password_change', 8, 900) => 'Trop de tentatives. Réessayez plus tard.',
        !password_verify((string) post('password'), $hash) => 'Le mot de passe actuel est incorrect.',
        mb_strlen($new) < 10 => 'Nouveau mot de passe trop court : 10 caractères minimum.',
        $new !== (string) post('confirm') => 'Les deux nouveaux mots de passe sont différents.',
        default => null,
    };
    if (!$error) {
        db()->prepare('UPDATE admins SET password_hash = ? WHERE id = ?')->execute([password_hash($new, PASSWORD_DEFAULT), (int) admin_user()['id']]);
        session_regenerate_id(true);
        audit('password_change');
    }
    flash($error ? 'danger' : 'success', $error ?? 'Mot de passe changé.');
    redirect('admin/profile.php');
}

$adminTitle = 'Mon compte';
$adminActive = 'profile';
require __DIR__ . '/_layout_top.php';
?>
<form method="post" class="adm-card adm-narrow">
  <h2>Changer mon mot de passe</h2>
  <p class="text-secondary"><?= e($user['email']) ?>, <?= e(ADMIN_ROLES[$user['role']][0]) ?></p>
  <?= csrf_field() ?>
  <input type="hidden" autocomplete="username" value="<?= e($user['email']) ?>">
  <div class="mb-3"><label class="form-label" for="p-old">Mot de passe actuel</label><input id="p-old" type="password" name="password" class="form-control" required autocomplete="current-password"></div>
  <div class="mb-3"><label class="form-label" for="p-new">Nouveau mot de passe</label><input id="p-new" type="password" name="new_password" class="form-control" required minlength="10" autocomplete="new-password"><div class="form-text">10 caractères minimum.</div></div>
  <div class="mb-3"><label class="form-label" for="p-conf">Confirmer</label><input id="p-conf" type="password" name="confirm" class="form-control" required minlength="10" autocomplete="new-password"></div>
  <button class="btn btn-primary">Changer le mot de passe</button>
</form>
<?php require __DIR__ . '/_layout_bottom.php'; ?>
