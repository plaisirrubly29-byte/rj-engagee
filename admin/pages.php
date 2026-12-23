<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/admin_schemas.php';
require_permission('pages');
$adminActive = 'pages';

$slug = (string) ($_GET['edit'] ?? '');
$isNew = isset($_GET['new']);
if ($isNew || $slug !== '') {
    $row = $isNew ? null : cms_page($slug);
    if (!$isNew && !$row && !isset(CMS_PAGES[$slug])) {
        flash('warning', 'Cette page n’existe plus.');
        redirect('admin/pages.php');
    }
    $fields = page_fields();
    $value = ['status' => $isNew ? 'draft' : 'published', 'in_menu' => false];
    foreach (['title', 'description'] as $f) {
        foreach (CMS_LANGS as $lang) {
            $value[$f][$lang] = (string) ($row["{$f}_$lang"] ?? '');
        }
    }
    if ($row) {
        $value['status'] = $row['status'];
    }
    if ($isNew) {
        $fields = [
            $fields[0],
            cms_field('template', 'Modèle de départ', 'select', false, ['options' => array_map(static fn (array $t): string => $t['label'], PAGE_TEMPLATES)]),
            cms_field('slug', 'Adresse', 'text', false, ['help' => 'Facultatif, et définitif : créée à partir du titre si vous laissez vide.', 'max' => 90]),
            $fields[2],
            cms_field('in_menu', 'Ajouter au menu principal', 'toggle'),
            $fields[1],
        ];
    } elseif (isset(CMS_PAGES[$slug])) {
        $fields[0]['label'] = 'Titre dans l’onglet et sur Google';
        $fields[0]['help'] = 'Laissez vide pour garder le titre d’origine. Le grand titre de la page se change dans l’éditeur visuel.';
        if ($slug === 'home') {
            unset($fields[2]);
        }
    }
    $adminTitle = $isNew ? 'Nouvelle page' : 'Réglages : ' . (CMS_PAGES[$slug][0] ?? $row['title_fr']);
    $adminActions = '<a class="btn btn-link px-0" href="pages.php">← Pages</a>' . ($isNew ? '' : '<a class="btn btn-primary ms-auto" href="editor.php?page=' . e($slug) . '">Ouvrir dans l’éditeur</a>');
    require __DIR__ . '/_layout_top.php';
    ?>
    <div class="adm-narrow" data-form="page.save" data-submit="<?= $isNew ? 'Créer et ouvrir l’éditeur' : 'Enregistrer' ?>"
         data-extra='<?= e(cms_json($isNew ? ['new' => true] : ['page' => $slug])) ?>' data-fields='<?= e(cms_json(array_values($fields))) ?>' data-value='<?= e(cms_json($value)) ?>'></div>
    <?php
    require __DIR__ . '/_layout_bottom.php';
    return;
}

$custom = db()->query('SELECT * FROM cms_pages WHERE is_system = 0 ORDER BY title_fr')->fetchAll();
$adminTitle = 'Pages';
require __DIR__ . '/_layout_top.php';

$line = static function (string $slug, string $title, bool $visible, bool $custom): void { ?>
  <li>
    <span class="adm-thumb"><?= icon('pages') ?></span>
    <a class="adm-row-main" href="editor.php?page=<?= e($slug) ?>"><strong><?= e($title) ?></strong><small><?= e('index.php?page=' . $slug) ?></small></a>
    <span class="adm-row-tags"><?= status_badge($visible ? 'published' : 'draft') ?></span>
    <span class="adm-row-acts">
      <a class="btn btn-sm btn-outline-primary" href="editor.php?page=<?= e($slug) ?>">Modifier</a>
      <a class="adm-iconbtn" href="?edit=<?= e($slug) ?>" title="Réglages et référencement" aria-label="Réglages de la page <?= e($title) ?>"><?= icon('settings', 18) ?></a>
      <?php if ($custom): ?>
      <button class="adm-iconbtn" type="button" title="Supprimer" aria-label="Supprimer la page <?= e($title) ?>" data-act="page.delete" data-confirm="Supprimer la page « <?= e($title) ?> » ?" data-body='<?= e(cms_json(['page' => $slug])) ?>'><?= icon('trash', 18) ?></button>
      <?php endif; ?>
    </span>
  </li>
<?php };
?>
<div class="adm-toolbar"><a class="btn btn-primary ms-auto" href="?new=1"><?= icon('plus', 18) ?> Nouvelle page</a></div>
<h2 class="adm-h2">Vos pages</h2>
<?php if (!$custom): ?><p class="text-secondary">Aucune page ajoutée. Créez par exemple une page « Événement », « Équipe » ou « Dons » à partir d’un modèle.</p><?php endif; ?>
<ul class="adm-rows"><?php foreach ($custom as $p) { $line($p['slug'], (string) $p['title_fr'], $p['status'] === 'published', true); } ?></ul>
<h2 class="adm-h2">Pages d’origine</h2>
<ul class="adm-rows"><?php foreach (CMS_PAGES as $s => [$title]) { if (!in_array($s, ['article', 'formation', 'event'], true)) { $line($s, $title, cms_page_visible($s), false); } } ?></ul>
<?php require __DIR__ . '/_layout_bottom.php'; ?>
