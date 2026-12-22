<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/admin_schemas.php';
require_permission('pages');

$menu = isset(CMS_MENUS[$_GET['menu'] ?? '']) ? $_GET['menu'] : 'header';
$adminTitle = 'Menus';
$adminActive = 'menus';
require __DIR__ . '/_layout_top.php';
?>
<nav class="adm-tabs" aria-label="Choisir un menu">
  <?php foreach (CMS_MENUS as $m => [$label]): ?><a href="?menu=<?= $m ?>"<?= $m === $menu ? ' class="active"' : '' ?>><?= e(str_replace('Pied de page — ', 'Pied de page : ', $label)) ?></a><?php endforeach; ?>
</nav>
<div class="adm-narrow" data-form="menus.save" data-extra='<?= e(cms_json(['menu' => $menu])) ?>'
     data-fields='<?= e(cms_json([menu_field($menu)])) ?>' data-value='<?= e(cms_json(['items' => cms_menu_raw($menu)])) ?>'></div>
<?php require __DIR__ . '/_layout_bottom.php'; ?>
