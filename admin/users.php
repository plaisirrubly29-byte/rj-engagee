<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';
require_permission('users');

if (is_post()) {
    if (!verify_csrf($_POST['_csrf'] ?? null)) {
        flash('danger', 'Session expirée. Réessayez.');
        redirect('admin/users.php');
    }
    $id = (int) post('id');
    $name = trim((string) post('name'));
    $email = mb_strtolower(trim((string) post('email')));
    $role = (string) post('role');
    $password = (string) post('password');
    $active = post('is_active') ? 1 : 0;
    $error = match (true) {
        $name === '' || !validate_email($email) => 'Indiquez un nom et un courriel valide.',
        !isset(ADMIN_ROLES[$role]) => 'Choisissez un rôle.',
        $id === 0 && $password === '' => 'Choisissez un mot de passe pour ce compte.',
        $password !== '' && mb_strlen($password) < 10 => 'Mot de passe trop court : 10 caractères minimum.',
        $id === (int) admin_user()['id'] && (!$active || $role !== 'super_admin') => 'Vous ne pouvez pas désactiver votre propre compte ni changer votre rôle.',
        default => null,
    };
    if (!$error) {
        $stmt = db()->prepare('SELECT COUNT(*) FROM admins WHERE email = ? AND id <> ?');
        $stmt->execute([$email, $id]);
        $error = (int) $stmt->fetchColumn() > 0 ? 'Un compte utilise déjà ce courriel.' : null;
    }
    if (!$error && ($id === 0 || $password !== '' || post('reset_2fa') || $role === 'super_admin')) {
        $stmt = db()->prepare('SELECT password_hash FROM admins WHERE id = ?');
        $stmt->execute([(int) admin_user()['id']]);
        $error = match (true) {
            !rate_limit('users_password', 8, 900) => 'Trop de tentatives. Réessayez plus tard.',
            !password_verify((string) post('my_password'), (string) $stmt->fetchColumn()) => 'Votre mot de passe est incorrect : rien n’a été modifié.',
            default => null,
        };
    }
    if ($error) {
        flash('danger', $error);
        redirect('admin/users.php' . ($id ? "?edit=$id" : '?edit=0'));
    }
    if ($id > 0) {
        db()->prepare('UPDATE admins SET name = ?, email = ?, role = ?, is_active = ? WHERE id = ?')->execute([$name, $email, $role, $active, $id]);
        if ($password !== '') {
            set_admin_password($id, $password);
        }
        if (post('reset_2fa')) {
            db()->prepare('UPDATE admins SET totp_secret = NULL, totp_last = 0, recovery_codes = NULL WHERE id = ?')->execute([$id]);
            audit('2fa_off', $email);
        }
    } else {
        db()->prepare('INSERT INTO admins (name, email, role, is_active, password_hash) VALUES (?, ?, ?, ?, ?)')->execute([$name, $email, $role, $active, password_hash($password, PASSWORD_DEFAULT)]);
    }
    audit($id ? 'user_update' : 'user_create', "$email ($role" . ($active ? '' : ', désactivé') . ')');
    flash('success', "Compte de $name enregistré.");
    redirect('admin/users.php');
}

$edit = null;
if (isset($_GET['edit'])) {
    $stmt = db()->prepare('SELECT * FROM admins WHERE id = ?');
    $stmt->execute([(int) $_GET['edit']]);
    $edit = $stmt->fetch() ?: ['id' => 0, 'name' => '', 'email' => '', 'role' => 'communication', 'is_active' => 1];
}
$rows = db()->query('SELECT * FROM admins ORDER BY is_active DESC, name')->fetchAll();
$adminTitle = $edit ? ($edit['id'] ? 'Modifier le compte' : 'Nouveau compte') : 'Comptes';
$adminActive = 'users';
$adminActions = $edit ? '<a class="btn btn-link px-0" href="users.php">← Comptes</a>' : null;
require __DIR__ . '/_layout_top.php';
if ($edit): ?>
<form method="post" class="adm-card adm-narrow">
  <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $edit['id'] ?>">
  <div class="mb-3"><label class="form-label" for="u-name">Nom</label><input id="u-name" name="name" class="form-control" required maxlength="120" value="<?= e($edit['name']) ?>"></div>
  <div class="mb-3"><label class="form-label" for="u-email">Courriel de connexion</label><input id="u-email" type="email" name="email" class="form-control" required maxlength="190" value="<?= e($edit['email']) ?>" autocomplete="off"></div>
  <fieldset class="mb-3"><legend class="form-label">Rôle</legend>
    <?php foreach (ADMIN_ROLES as $r => [$label, $help]): ?>
    <label class="adm-radio"><input type="radio" name="role" value="<?= $r ?>"<?= $edit['role'] === $r ? ' checked' : '' ?>><span><strong><?= e($label) ?></strong><small><?= e($help) ?></small></span></label>
    <?php endforeach; ?>
  </fieldset>
  <div class="mb-3"><label class="form-label" for="u-pass"><?= $edit['id'] ? 'Nouveau mot de passe' : 'Mot de passe' ?></label><input id="u-pass" type="password" name="password" class="form-control" minlength="10" autocomplete="new-password"<?= $edit['id'] ? '' : ' required' ?>>
    <div class="form-text"><?= $edit['id'] ? 'Laissez vide pour ne pas le changer. ' : '' ?>10 caractères minimum.</div></div>
  <div class="form-check form-switch mb-3"><input class="form-check-input" type="checkbox" role="switch" id="u-on" name="is_active" value="1"<?= $edit['is_active'] ? ' checked' : '' ?>><label class="form-check-label" for="u-on">Compte actif</label></div>
  <?php if (!empty($edit['totp_secret'])): ?>
  <div class="form-check mb-3"><input class="form-check-input" type="checkbox" id="u-2fa" name="reset_2fa" value="1"><label class="form-check-label" for="u-2fa">Désactiver la double authentification (téléphone perdu)</label></div>
  <?php endif; ?>
  <div class="mb-3"><label class="form-label" for="u-mine">Votre mot de passe</label><input id="u-mine" type="password" name="my_password" class="form-control" autocomplete="current-password" aria-describedby="u-mine-help"<?= $edit['id'] && $edit['role'] !== 'super_admin' ? '' : ' required' ?>>
    <div class="form-text" id="u-mine-help">Le vôtre, pour confirmer. Demandé pour créer un compte, changer un mot de passe, retirer la double authentification ou enregistrer un super administrateur.</div></div>
  <button class="btn btn-primary">Enregistrer</button>
</form>
<?php else: ?>
<div class="adm-toolbar"><a class="btn btn-primary ms-auto" href="?edit=0"><?= icon('plus', 18) ?> Nouveau compte</a></div>
<ul class="adm-rows">
  <?php foreach ($rows as $r): ?>
  <li>
    <span class="adm-thumb"><strong><?= e(mb_strtoupper(mb_substr($r['name'], 0, 1))) ?></strong></span>
    <a class="adm-row-main" href="?edit=<?= (int) $r['id'] ?>"><strong><?= e($r['name']) ?></strong><small><?= e($r['email']) ?></small></a>
    <span class="adm-row-tags"><span class="badge badge-soft badge-soft-primary"><?= e(ADMIN_ROLES[$r['role']][0]) ?></span><?php if ($r['totp_secret']): ?><span class="badge badge-soft badge-soft-success">2 étapes</span><?php endif; ?><?php if (!$r['is_active']): ?><span class="badge badge-soft badge-soft-secondary">Désactivé</span><?php endif; ?></span>
    <span class="adm-row-acts text-secondary small">Vu <?= $r['last_login_at'] ? e(time_ago($r['last_login_at'])) : 'jamais' ?></span>
  </li>
  <?php endforeach; ?>
</ul>
<?php endif;
require __DIR__ . '/_layout_bottom.php'; ?>
