<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';
cms_migrate();

$token = (string) ($_POST['t'] ?? $_GET['t'] ?? '');
$admin = reset_token_admin($token);
if (!$admin) {
    flash('danger', 'Ce lien a expiré ou a déjà servi. Demandez-en un nouveau.');
    redirect(is_admin_logged_in() ? 'admin/profile.php' : 'admin/forgot.php');
}
$error = '';
if (is_post()) {
    $new = (string) post('new_password');
    $error = match (true) {
        !verify_csrf($_POST['_csrf'] ?? null) => 'Session expirée. Réessayez.',
        mb_strlen($new) < 10 => 'Mot de passe trop court : 10 caractères minimum.',
        $new !== (string) post('confirm') => 'Les deux mots de passe sont différents.',
        default => '',
    };
    if ($error === '') {
        set_admin_password((int) $admin['id'], $new);
        unset($_SESSION['admin'], $_SESSION['login_2fa']);
        session_regenerate_id(true);
        audit('password_reset', $admin['email']);
        flash('success', 'Mot de passe changé. Vous pouvez vous connecter.');
        redirect('admin/login.php');
    }
}
$loginTitle = 'Nouveau mot de passe';
$loginLead = $admin['email'];
require __DIR__ . '/_login_top.php';
?>
    <form method="post">
      <?= csrf_field() ?><input type="hidden" name="t" value="<?= e($token) ?>">
      <input type="hidden" autocomplete="username" value="<?= e($admin['email']) ?>">
      <div class="mb-3"><label class="form-label" for="r-new">Nouveau mot de passe</label><input id="r-new" type="password" name="new_password" class="form-control" required minlength="10" autocomplete="new-password" autofocus><div class="form-text">10 caractères minimum.</div></div>
      <div class="mb-3"><label class="form-label" for="r-conf">Confirmer</label><input id="r-conf" type="password" name="confirm" class="form-control" required minlength="10" autocomplete="new-password"></div>
      <button class="btn btn-primary w-100" type="submit">Enregistrer</button>
    </form>
  </main>
</body>
</html>
