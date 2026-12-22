<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';
require_permission('settings');

$adminTitle = 'Test courriel';
$adminActive = 'mail_test';

$cfg = app_config('mail', []);
$result = null;
$to = (string) ($cfg['admin_cc'] ?? '');

if (is_post() && verify_csrf($_POST['_csrf'] ?? null)) {
    $to = mb_strtolower(trim((string) post('to')));
    $subject = '[RJE] Test d’envoi de courriel';
    $text = "Ceci est un courriel de test envoyé depuis l’administration du site RJE le " . date('d/m/Y H:i') . ".\nSi vous le recevez, l’envoi fonctionne.";
    $result = send_mail([$to], $subject, mail_layout($subject, nl2br(e($text))), $text);
    audit('mail_test', $to . ' : ' . ($result['ok'] ? 'ok' : $result['error']));
}

$recent = db()->query(
    "SELECT created_at, title, email_sent, email_error FROM notifications ORDER BY created_at DESC LIMIT 5"
)->fetchAll();

$checks = [
    'Envoi activé (MAIL_ENABLED)' => !empty($cfg['enabled']) ? 'Oui' : 'Non — mettre MAIL_ENABLED=1',
    'Pilote (MAIL_DRIVER)' => (string) ($cfg['driver'] ?? ''),
    'Serveur (MAIL_HOST:MAIL_PORT)' => ($cfg['host'] ?? '') . ':' . ($cfg['port'] ?? '') . ' (' . ($cfg['encryption'] ?? '') . ')',
    'Compte (MAIL_USERNAME)' => (string) ($cfg['username'] ?? ''),
    'Mot de passe (MAIL_PASSWORD)' => ($cfg['password'] ?? '') === ''
        ? 'Vide'
        : (($cfg['password'] ?? '') === 'le_mot_de_passe_de_no-reply' || ($cfg['username'] ?? '') === 'no-reply@rj-engagee.com'
            ? 'Texte d’exemple ou compte no-reply — à remplacer'
            : 'Défini — ' . mb_strlen((string) $cfg['password']) . ' caractères'
              . (preg_match('/^["\']|["\']$|^\s|\s$/', (string) $cfg['password']) ? ' (attention : guillemet ou espace en début/fin)' : '')),
    'Expéditeur (MAIL_FROM)' => (string) ($cfg['from'] ?? ''),
    'Demandes d’adhésion vers' => (string) ($cfg['membership_to'] ?? ''),
    'Copie administration' => (string) ($cfg['admin_cc'] ?? ''),
    'Fichier .env trouvé' => is_file(dirname(__DIR__) . '/.env') ? 'Oui' : 'Non',
    'Extension OpenSSL' => extension_loaded('openssl') ? 'Oui' : 'Non',
];

require __DIR__ . '/_layout_top.php';
?>

<h2 class="h5">Configuration lue par le site</h2>
<div class="table-responsive"><table class="table table-sm mb-4">
  <?php foreach ($checks as $label => $value): ?>
  <tr><th class="fw-normal text-muted pe-4"><?= e($label) ?></th><td><?= e($value) ?></td></tr>
  <?php endforeach; ?>
</table></div>

<h2 class="h5">Envoyer un courriel de test</h2>
<?php if ($result !== null): ?>
  <div class="alert alert-<?= $result['ok'] ? 'success' : 'danger' ?>">
    <?= $result['ok']
        ? 'Courriel accepté par le serveur pour ' . e($to) . '. Vérifiez la boîte de réception (et les indésirables).'
        : 'Échec : ' . e((string) $result['error']) ?>
  </div>
<?php endif; ?>
<form method="post" class="row g-2 mb-4" style="max-width:520px">
  <?= csrf_field() ?>
  <div class="col-8"><input type="email" name="to" class="form-control" required value="<?= e($to) ?>"></div>
  <div class="col-4"><button class="btn btn-primary w-100" type="submit">Envoyer le test</button></div>
</form>

<h2 class="h5">Dernières notifications</h2>
<div class="table-responsive"><table class="table table-sm">
  <thead><tr><th>Date</th><th>Notification</th><th>Courriel</th></tr></thead>
  <?php foreach ($recent as $n): ?>
  <tr>
    <td><small><?= e($n['created_at']) ?></small></td>
    <td><?= e($n['title']) ?></td>
    <td><?= $n['email_sent'] ? 'Envoyé' : '<span class="text-danger">' . e((string) ($n['email_error'] ?: 'Non envoyé')) . '</span>' ?></td>
  </tr>
  <?php endforeach; ?>
</table></div>

<?php require __DIR__ . '/_layout_bottom.php'; ?>
