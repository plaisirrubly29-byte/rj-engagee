<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';

if (is_admin_logged_in()) {
    redirect('admin/index.php');
}

$error = '';
if (is_post()) {
    if (!verify_csrf($_POST['_csrf'] ?? null)) {
        $error = 'Session expirée.';
    } elseif (!rate_limit('admin_login', 8, 900) || login_blocked()) {
        $error = 'Trop de tentatives. Réessayez plus tard.';
    } else {
        $email = mb_strtolower(trim((string) post('email')));
        $password = (string) post('password');
        if (attempt_login($email, $password)) {
            redirect('admin/index.php');
        }
        $error = 'Identifiants incorrects.';
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Admin — RJE</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="<?= e(asset('css/admin.css')) ?>?v=<?= filemtime(__DIR__ . '/../assets/css/admin.css') ?>" rel="stylesheet">
</head>
<body class="adm-login">
  <div class="login-card">
    <img src="<?= e(asset('img/logo-rje.png')) ?>" alt="Réseau Jeunesse Engagée" height="52" class="mb-4">
    <h1 class="h4 mb-1">Tableau de bord</h1>
    <p class="text-muted mb-4">Connexion administrateur</p>
    <?php if ($notice = get_flash()): ?><div class="alert alert-<?= e($notice['type']) ?>"><?= e($notice['message']) ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
    <form method="post">
      <?= csrf_field() ?>
      <div class="mb-3">
        <label class="form-label">Courriel</label>
        <input type="email" name="email" class="form-control" required autocomplete="username" autofocus>
      </div>
      <div class="mb-3">
        <label class="form-label">Mot de passe</label>
        <input type="password" name="password" class="form-control" required autocomplete="current-password">
      </div>
      <button class="btn btn-primary w-100" type="submit">Se connecter</button>
    </form>
    <p class="small mt-3 mb-0"><a href="<?= e(public_url('index.php')) ?>">Retour au site</a></p>
  </div>
</body>
</html>
