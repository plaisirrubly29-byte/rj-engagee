<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';
require_admin();

$stmt = db()->prepare('SELECT * FROM admins WHERE id = ?');
$stmt->execute([(int) admin_user()['id']]);
$me = $stmt->fetch();
$has2fa = (bool) $me['totp_secret'];

if (is_post()) {
    $do = (string) post('do');
    $new = (string) post('new_password');
    $setup = (string) ($_SESSION['totp_setup'] ?? '');
    $error = match (true) {
        !verify_csrf($_POST['_csrf'] ?? null) => 'Session expirée. Réessayez.',
        !rate_limit('password_change', 8, 900) => 'Trop de tentatives. Réessayez plus tard.',
        !password_verify((string) post('password'), $me['password_hash']) => 'Le mot de passe actuel est incorrect.',
        $do === 'password' && mb_strlen($new) < 10 => 'Nouveau mot de passe trop court : 10 caractères minimum.',
        $do === 'password' && in_array($new, PUBLIC_PASSWORDS, true) => 'Ce mot de passe est écrit dans la documentation du site. Choisissez-en un autre.',
        $do === 'password' && $new !== (string) post('confirm') => 'Les deux nouveaux mots de passe sont différents.',
        $do === '2fa_on' && ($has2fa || $setup === '') => 'Recommencez l’activation.',
        default => null,
    };
    if (!$error && $do === 'password') {
        set_admin_password((int) $me['id'], $new);
        session_regenerate_id(true);
        audit('password_change');
        flash('success', 'Mot de passe changé. Les autres appareils sont déconnectés.');
    } elseif (!$error && $do === '2fa_on') {
        $step = totp_check($setup, (string) preg_replace('/\s/', '', (string) post('code')));
        if ($step === null) {
            $error = 'Code incorrect. Vérifiez que l’heure du téléphone est réglée automatiquement.';
        } else {
            [$codes, $hashes] = recovery_codes();
            db()->prepare('UPDATE admins SET totp_secret = ?, totp_last = ?, recovery_codes = ? WHERE id = ?')->execute([$setup, $step, $hashes, $me['id']]);
            unset($_SESSION['totp_setup']);
            $_SESSION['recovery_show'] = $codes;
            audit('2fa_on');
            flash('success', 'Double authentification activée.');
        }
    } elseif (!$error && $do === '2fa_off' && $has2fa) {
        db()->prepare('UPDATE admins SET totp_secret = NULL, totp_last = 0, recovery_codes = NULL WHERE id = ?')->execute([$me['id']]);
        audit('2fa_off');
        flash('success', 'Double authentification désactivée.');
    }
    if ($error) {
        flash('danger', $error);
    }
    redirect('admin/profile.php');
}

$codes = $_SESSION['recovery_show'] ?? null; // montrés une seule fois
unset($_SESSION['recovery_show']);
if (!$has2fa) {
    $secret = $_SESSION['totp_setup'] ??= totp_secret();
    $uri = 'otpauth://totp/' . rawurlencode('RJE:' . $me['email']) . '?' . http_build_query(['secret' => $secret, 'issuer' => 'RJE']);
}
$adminTitle = 'Mon compte';
$adminActive = 'profile';
require __DIR__ . '/_layout_top.php';
?>
<?php if ($codes): ?>
<section class="adm-card adm-narrow mb-4">
  <h2>Vos codes de secours</h2>
  <p>Notez-les maintenant et gardez-les hors de votre téléphone : ils ne seront plus affichés. Chacun permet une seule connexion si vous perdez votre téléphone.</p>
  <ul class="adm-codes"><?php foreach ($codes as $c): ?><li><?= e($c) ?></li><?php endforeach; ?></ul>
</section>
<?php endif; ?>

<section class="adm-card adm-narrow mb-4">
  <h2>Double authentification</h2>
  <?php if ($has2fa): ?>
  <p>Active. Un code de votre téléphone est demandé à chaque connexion. Il vous reste <strong><?= count(json_decode((string) $me['recovery_codes'], true) ?: []) ?></strong> code(s) de secours.</p>
  <details><summary>Désactiver, ou changer de téléphone</summary>
    <form method="post" class="mt-3">
      <?= csrf_field() ?><input type="hidden" name="do" value="2fa_off">
      <p class="text-secondary">Pour changer de téléphone ou obtenir de nouveaux codes de secours, désactivez puis réactivez.</p>
      <label class="form-label" for="d-pass">Mot de passe actuel</label><input id="d-pass" type="password" name="password" class="form-control mb-3" required autocomplete="current-password">
      <button class="btn btn-outline-danger">Désactiver</button>
    </form>
  </details>
  <?php else: ?>
  <p>Un mot de passe volé ne suffit plus : un code de votre téléphone est aussi demandé. Recommandé pour tous, surtout les super administrateurs.</p>
  <details><summary>Activer</summary>
    <form method="post" class="mt-3">
      <?= csrf_field() ?><input type="hidden" name="do" value="2fa_on">
      <ol class="ps-3">
        <li class="mb-3">Installez une application comme Google Authenticator ou Microsoft Authenticator.</li>
        <li class="mb-3">Scannez ce code avec l’application.
          <div class="adm-qr" id="qr" data-uri="<?= e($uri) ?>"></div>
          <a href="<?= e($uri) ?>">Sur ce téléphone, ouvrir l’application</a>
          <div class="small text-secondary mt-1">Ou saisissez cette clé : <code class="user-select-all"><?= e(chunk_split($secret, 4, ' ')) ?></code></div>
        </li>
        <li class="mb-3"><label class="form-label" for="a-code">Saisissez le code à 6 chiffres affiché</label><input id="a-code" name="code" class="form-control" required inputmode="numeric" autocomplete="one-time-code" maxlength="7"></li>
        <li class="mb-3"><label class="form-label" for="a-pass">Confirmez votre mot de passe</label><input id="a-pass" type="password" name="password" class="form-control" required autocomplete="current-password"></li>
      </ol>
      <button class="btn btn-primary">Activer</button>
    </form>
  </details>
  <script src="<?= $assetV('js/vendor/qrcode.js') ?>"></script>
  <script nonce="<?= csp_nonce() ?>">(() => { const el = document.getElementById('qr'); const q = qrcode(0, 'M'); q.addData(el.dataset.uri); q.make(); el.innerHTML = q.createSvgTag({ cellSize: 4, margin: 12, scalable: true, alt: 'Code QR à scanner' }); })();</script>
  <?php endif; ?>
</section>

<form method="post" class="adm-card adm-narrow">
  <h2>Changer mon mot de passe</h2>
  <p class="text-secondary"><?= e($user['email']) ?>, <?= e(ADMIN_ROLES[$user['role']][0]) ?></p>
  <?= csrf_field() ?><input type="hidden" name="do" value="password">
  <input type="hidden" autocomplete="username" value="<?= e($user['email']) ?>">
  <div class="mb-3"><label class="form-label" for="p-old">Mot de passe actuel</label><input id="p-old" type="password" name="password" class="form-control" required autocomplete="current-password"></div>
  <div class="mb-3"><label class="form-label" for="p-new">Nouveau mot de passe</label><input id="p-new" type="password" name="new_password" class="form-control" required minlength="10" autocomplete="new-password"><div class="form-text">10 caractères minimum.</div></div>
  <div class="mb-3"><label class="form-label" for="p-conf">Confirmer</label><input id="p-conf" type="password" name="confirm" class="form-control" required minlength="10" autocomplete="new-password"></div>
  <button class="btn btn-primary">Changer le mot de passe</button>
</form>
<?php require __DIR__ . '/_layout_bottom.php'; ?>
