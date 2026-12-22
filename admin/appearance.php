<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/admin_schemas.php';
require_permission('settings');
$adminTitle = 'Apparence';
$adminActive = 'appearance';
require __DIR__ . '/_layout_top.php';
$logo = cms_setting_json('images')['img/logo-rje.png'] ?? '';
?>
<div class="adm-look">
  <div>
    <div data-form="theme.save" data-live="theme" data-fields='<?= e(cms_json(theme_fields())) ?>' data-value='<?= e(cms_json(cms_theme())) ?>' data-defaults='<?= e(cms_json(CMS_THEME_DEFAULTS)) ?>'></div>
    <section class="adm-card mt-3">
      <h2>Logo</h2>
      <p class="text-secondary">Remplacé partout : menu, pied de page et administration.</p>
      <img class="adm-logo-preview" src="<?= e(asset('img/logo-rje.png')) ?>" alt="Logo actuel">
      <div class="d-flex gap-2 flex-wrap mt-3">
        <button class="btn btn-outline-primary" type="button" data-site-image="img/logo-rje.png">Changer le logo</button>
        <?php if ($logo !== ''): ?><button class="btn btn-outline-secondary" type="button" data-act="image.save" data-reload data-body='<?= e(cms_json(['path' => 'img/logo-rje.png', 'value' => ''])) ?>'>Rétablir l’original</button><?php endif; ?>
      </div>
    </section>
  </div>
  <iframe class="adm-look-preview" title="Aperçu du site" src="<?= e(base_url('index.php?page=home&cms_edit=1&look=1')) ?>"></iframe>
</div>
<?php require __DIR__ . '/_layout_bottom.php'; ?>
