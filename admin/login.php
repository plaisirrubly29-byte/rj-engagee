<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';

if (is_admin_logged_in()) {
    redirect('admin/index.php');
}
cms_migrate();

// Étape 2 : mot de passe déjà vérifié, code attendu pendant 10 minutes.
$pending = $_SESSION['login_2fa'] ?? null;
if ($pending && ($pending['until'] < time() || isset($_GET['cancel']))) {
    unset($_SESSION['login_2fa']);
    $pending = null;
}

$error = '';
if (is_post()) {
    if (!verify_csrf($_POST['_csrf'] ?? null)) {
        $error = 'Session expirée.';
    } elseif (login_blocked()) {
        $error = 'Trop de tentatives. Réessayez dans 15 minutes.';
    } elseif ($pending && isset($_POST['code'])) {
        $stmt = db()->prepare('SELECT * FROM admins WHERE id = ? AND is_active = 1 AND auth_version = ?');
        $stmt->execute([$pending['id'], $pending['v']]);
        $admin = $stmt->fetch();
        if (!$admin) {
            unset($_SESSION['login_2fa']);
            redirect('admin/login.php');
        }
        if (second_factor_blocked($admin['email'])) {
            $error = 'Trop de codes incorrects. Réessayez dans 15 minutes.';
        } elseif (!$admin['totp_secret'] || second_factor_ok($admin, (string) post('code'))) {
            complete_login($admin);
            redirect('admin/index.php');
        } else {
            audit('login_failed', 'Code : ' . $admin['email']);
            $error = 'Code incorrect ou déjà utilisé.';
        }
    } elseif (!$pending) {
        if (!rate_limit('admin_login', 8, 900)) {
            $error = 'Trop de tentatives. Réessayez dans 15 minutes.';
        } elseif (attempt_login((string) post('email'), (string) post('password'))) {
            redirect(is_admin_logged_in() ? 'admin/index.php' : 'admin/login.php');
        } else {
            $error = 'Identifiants incorrects.';
        }
    }
}
$loginTitle = $pending ? 'Vérification' : 'Tableau de bord';
$loginLead = $pending ? 'Saisissez le code à 6 chiffres de votre application, ou un code de secours.' : 'Connexion administrateur';
require __DIR__ . '/_login_top.php';
?>
    <form method="post">
      <?= csrf_field() ?>
      <?php if ($pending): ?>
      <div class="mb-3">
        <label class="form-label" for="l-code">Code</label>
        <input id="l-code" name="code" class="form-control form-control-lg" required autocomplete="one-time-code" autocapitalize="characters" spellcheck="false" maxlength="14" autofocus>
      </div>
      <button class="btn btn-primary w-100" type="submit">Continuer</button>
      <p class="small mt-3 mb-0"><a href="?cancel=1">Utiliser un autre compte</a></p>
      <p class="small mt-2 mb-0 text-secondary">Téléphone perdu et plus de code de secours ? Un autre super administrateur peut désactiver la vérification depuis « Comptes ».</p>
      <?php else: ?>
      <div class="mb-3">
        <label class="form-label" for="l-email">Courriel</label>
        <input id="l-email" type="email" name="email" class="form-control" required autocomplete="username" autofocus>
      </div>
      <div class="mb-3">
        <label class="form-label" for="l-pass">Mot de passe</label>
        <input id="l-pass" type="password" name="password" class="form-control" required autocomplete="current-password">
      </div>
      <button class="btn btn-primary w-100" type="submit">Se connecter</button>
      <p class="small mt-3 mb-0 d-flex justify-content-between"><a href="<?= e(base_url('admin/forgot.php')) ?>">Mot de passe oublié ?</a><a href="<?= e(public_url('index.php')) ?>">Retour au site</a></p>
      <?php endif; ?>
    </form>
  </main>
</body>
</html>
