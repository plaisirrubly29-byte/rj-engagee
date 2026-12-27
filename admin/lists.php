<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/admin_schemas.php';
require_permission('pages');

$key = isset(CMS_LISTS[$_GET['key'] ?? '']) ? $_GET['key'] : 'home.team.members';
$adminTitle = 'Équipe et listes';
$adminActive = 'lists';
require __DIR__ . '/_layout_top.php';
?>
<div class="adm-toolbar">
  <label class="adm-pick">Liste
    <select class="form-select" data-goto="lists.php?key="><?php foreach (CMS_LISTS as $k => $label): ?><option value="<?= e($k) ?>"<?= $k === $key ? ' selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select>
  </label>
</div>
<div class="adm-narrow" data-form="list.save" data-extra='<?= e(cms_json(['key' => $key])) ?>'
     data-fields='<?= e(cms_json([cms_field('items', CMS_LISTS[$key], 'repeater', false, ['item' => match ($key) { 'home.team.members' => 'Membre', 'home.slides' => 'Photo', 'home.press' => 'Reportage', default => 'Élément' }, 'fields' => cms_list_fields($key)])])) ?>'
     data-value='<?= e(cms_json(['items' => cms_list_items($key)])) ?>'></div>
<?php require __DIR__ . '/_layout_bottom.php'; ?>
