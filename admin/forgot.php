<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';

if (is_admin_logged_in()) {
    redirect('admin/profile.php');
}
cms_migrate();

$error = '';
if (is_post()) {
    $email = mb_strtolower(trim((string) post('email')));
    $stmt = db()->prepare("SELECT COUNT(*) FROM audit_log WHERE action = 'reset_request' AND ip_address = ? AND created_at > DATE_SUB(NOW(), INTERVAL 1 HOUR)");
    $stmt->execute([client_ip()]);
    $error = match (true) {
        !verify_csrf($_POST['_csrf'] ?? null) => 'Session expirée. Réessayez.',
        !validate_email($email) => 'Indiquez un courriel valide.',
        !rate_limit('reset_request', 5, 3600) || (int) $stmt->fetchColumn() >= 10 => 'Trop de demandes. Réessayez dans une heure.',
        default => '',
    };
    if ($error === '') {
        audit('reset_request', mb_substr($email, 0, 190));
        // Même réponse, et même délai, que le compte existe ou non.
        flash('success', 'Si un compte utilise ce courriel, un lien vient d’être envoyé. Regardez aussi dans les indésirables.');
        header('Location: ' . base_url('admin/login.php'));
        session_write_close();
        foreach (['litespeed_finish_request', 'fastcgi_finish_request'] as $finish) {
            if (function_exists($finish)) {
                $finish();
                break;
            }
        }
        send_reset_link($email);
        exit;
    }
}
$loginTitle = 'Mot de passe oublié';
$loginLead = 'Nous vous envoyons un lien pour en choisir un nouveau.';
require __DIR__ . '/_login_top.php';
?>
    <form method="post">
      <?= csrf_field() ?>
      <div class="mb-3">
        <label class="form-label" for="f-email">Courriel de connexion</label>
        <input id="f-email" type="email" name="email" class="form-control" required autocomplete="username" autofocus>
      </div>
      <button class="btn btn-primary w-100" type="submit">Envoyer le lien</button>
      <p class="small mt-3 mb-0"><a href="<?= e(base_url('admin/login.php')) ?>">Retour à la connexion</a></p>
    </form>
  </main>
</body>
</html>
