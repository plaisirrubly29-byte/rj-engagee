<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/admin_schemas.php';
require_permission('settings');
$adminTitle = 'Réglages';
$adminActive = 'settings';
$value = [];
foreach (settings_fields() as $field) {
    $value[$field['name']] = (string) app_config(preg_replace('/_/', '.', $field['name'], 1), '');
}
require __DIR__ . '/_layout_top.php';
?>
<div class="adm-narrow">
  <h2 class="adm-h2 mt-0">Coordonnées et réseaux sociaux</h2>
  <p class="text-secondary">Affichés dans le pied de page et sur la page Contact. Un réseau laissé vide renvoie vers la page Contact.</p>
  <div data-form="settings.save" data-fields='<?= e(cms_json(settings_fields())) ?>' data-value='<?= e(cms_json($value)) ?>'></div>
  <p class="text-secondary mt-4">L’envoi des courriels se configure dans le fichier <code>.env</code> du serveur. <a href="mail_test.php">Vérifier et tester l’envoi</a></p>
</div>
<?php require __DIR__ . '/_layout_bottom.php'; ?>
