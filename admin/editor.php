<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/icons.php';
require_permission('pages');

$slug = (string) ($_GET['page'] ?? 'home');
if (!isset(CMS_PAGES[$slug]) && !cms_page($slug)) {
    $slug = 'home';
}
// Les modèles « article », « formation » et « événement » s'affichent avec un contenu publié.
$samples = [];
foreach (['article' => 'news', 'formation' => 'formations', 'event' => 'events'] as $tpl => $table) {
    $samples[$tpl] = (int) db()->query("SELECT id FROM $table WHERE status = 'published' ORDER BY id LIMIT 1")->fetchColumn();
}
$pagesList = [];
foreach (CMS_PAGES as $s => [$label]) {
    if (($samples[$s] ?? 1) > 0) {
        $pagesList[$s] = $label;
    }
}
$customPages = db()->query('SELECT slug, title_fr FROM cms_pages WHERE is_system = 0 ORDER BY title_fr')->fetchAll(PDO::FETCH_KEY_PAIR);
$blocks = [];
foreach (cms_block_types() as $type => $def) {
    $blocks[] = ['type' => $type, 'label' => $def['label'], 'help' => $def['help'], 'icon' => icon($def['icon'], 24)];
}
$adminTitle = 'Éditeur visuel';
$adminActive = 'editor';
$adminBare = true;
$adminScripts = ['editor.js'];
require __DIR__ . '/_layout_top.php';
?>
<script nonce="<?= csp_nonce() ?>">
window.RJE_EDITOR = <?= json_encode([
    'page' => $slug, 'site' => base_url('index.php'), 'samples' => $samples, 'blocks' => $blocks,
    'since' => (int) db()->query('SELECT COALESCE(MAX(id), 0) FROM cms_revisions')->fetchColumn(),
    'icons' => ['up' => icon('chevron', 18), 'eye' => icon('eye', 18), 'edit' => icon('edit', 18), 'trash' => icon('trash', 18), 'copy' => icon('copy', 18)],
], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;
</script>
<div class="ed">
  <header class="ed-top">
    <a class="adm-iconbtn" href="index.php" title="Retour au tableau de bord" aria-label="Retour au tableau de bord"><?= icon('back') ?></a>
    <select class="form-select ed-page" aria-label="Page à modifier">
      <optgroup label="Pages d’origine">
        <?php foreach ($pagesList as $s => $label): ?><option value="<?= e($s) ?>"<?= $s === $slug ? ' selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
      </optgroup>
      <?php if ($customPages): ?><optgroup label="Vos pages">
        <?php foreach ($customPages as $s => $label): ?><option value="<?= e($s) ?>"<?= $s === $slug ? ' selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
      </optgroup><?php endif; ?>
    </select>
    <div class="ed-seg" role="group" aria-label="Langue affichée">
      <?php foreach (['fr' => 'FR', 'ht' => 'HT', 'en' => 'EN'] as $l => $label): ?><button type="button" data-lang="<?= $l ?>" aria-pressed="<?= $l === current_lang() ? 'true' : 'false' ?>"><?= $label ?></button><?php endforeach; ?>
    </div>
    <div class="ed-seg ed-devices" role="group" aria-label="Taille d’écran">
      <button type="button" data-device="desktop" aria-pressed="true" title="Ordinateur" aria-label="Ordinateur"><?= icon('desktop', 18) ?></button>
      <button type="button" data-device="tablet" aria-pressed="false" title="Tablette" aria-label="Tablette"><?= icon('tablet', 18) ?></button>
      <button type="button" data-device="phone" aria-pressed="false" title="Téléphone" aria-label="Téléphone"><?= icon('phone', 18) ?></button>
    </div>
    <span class="ed-gap"></span>
    <button class="adm-iconbtn" type="button" data-ed="undo" title="Annuler la dernière modification" aria-label="Annuler la dernière modification"><?= icon('undo') ?></button>
    <a class="adm-iconbtn ed-settings" href="pages.php?edit=<?= e($slug) ?>" title="Réglages de la page" aria-label="Réglages de la page"><?= icon('settings') ?></a>
    <a class="adm-iconbtn ed-view" href="#" target="_blank" title="Voir la page" aria-label="Voir la page"><?= icon('external') ?></a>
    <button class="btn btn-primary ed-structure" type="button" data-ed="structure"><?= icon('layers', 18) ?> <span>Sections</span></button>
  </header>
  <div class="ed-body">
    <div class="ed-stage" data-device="desktop"><iframe title="Aperçu de la page"></iframe></div>
    <aside class="ed-panel" aria-label="Modifier">
      <div class="ed-panel-head"><h2></h2><button class="adm-iconbtn" type="button" data-ed="close" aria-label="Fermer"><?= icon('close') ?></button></div>
      <div class="ed-panel-body"></div>
    </aside>
  </div>
</div>
<?php require __DIR__ . '/_layout_bottom.php'; ?>
