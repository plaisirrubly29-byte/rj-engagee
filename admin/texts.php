<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/admin_schemas.php';
require_permission('pages');

$groups = [
    'home' => 'Accueil', 'about' => 'À propos', 'charter' => 'Charte', 'formations' => 'Formations', 'events' => 'Événements', 'projects' => 'Projets', 'news' => 'Actualités',
    'join' => 'Devenir membre', 'press' => 'RJE dans les médias', 'team' => 'Fiches de l’équipe', 'member' => 'Espace membre', 'donate' => 'Faire un don', 'partnerships' => 'Partenariats', 'contact' => 'Contact', 'privacy' => 'Confidentialité',
    'nav' => 'Menu', 'footer' => 'Pied de page', 'brand' => 'Nom et devise', 'common' => 'Boutons et messages', 'meta' => 'Référencement',
];
$group = isset($groups[$_GET['group'] ?? '']) ? $_GET['group'] : 'home';
$q = trim((string) ($_GET['q'] ?? ''));

// Tous les textes simples (hors listes) avec leur valeur actuelle dans les trois langues.
$texts = [];
$walk = static function (array $node, string $prefix) use (&$walk, &$texts): void {
    foreach ($node as $k => $v) {
        $key = $prefix . $k;
        if (is_string($v)) {
            $texts[] = $key;
        } elseif (is_array($v) && !array_is_list($v)) {
            $walk($v, $key . '.');
        }
    }
};
foreach (array_keys($groups) as $g) {
    if ($q !== '' || $g === $group) {
        $walk(cms_lang_base('fr')[$g], $g . '.');
    }
}
$saved = [];
foreach (db()->query('SELECT lang, text_key, value FROM cms_texts WHERE is_list = 0') as $r) {
    $saved[$r['text_key']][$r['lang']] = (string) $r['value'];
}
$items = [];
foreach ($texts as $key) {
    $values = [];
    foreach (CMS_LANGS as $lang) {
        $values[$lang] = $saved[$key][$lang] ?? (string) cms_path_get(cms_lang_base($lang), $key);
    }
    if ($q === '' || mb_stripos(implode("\n", $values), $q) !== false) {
        $items[$key] = $values;
    }
}

$adminTitle = 'Textes';
$adminActive = 'texts';
require __DIR__ . '/_layout_top.php';
?>
<div class="adm-toolbar">
  <form class="adm-search" role="search"><?= icon('search', 18) ?><input type="search" name="q" value="<?= e($q) ?>" placeholder="Chercher un mot dans tout le site…" aria-label="Chercher un texte"></form>
</div>
<?php if ($q === ''): ?>
<nav class="adm-tabs" aria-label="Partie du site">
  <?php foreach ($groups as $g => $label): ?><a href="?group=<?= $g ?>"<?= $g === $group ? ' class="active"' : '' ?>><?= e($label) ?></a><?php endforeach; ?>
</nav>
<?php endif; ?>
<?php if (!$items): ?><div class="adm-empty"><?= icon('search', 36) ?><p>Aucun texte ne contient « <?= e($q) ?> ».</p><a href="texts.php">Voir tous les textes</a></div><?php endif; ?>
<div class="adm-texts">
  <?php foreach ($items as $key => $values): ?>
  <form class="adm-text" data-text-key="<?= e($key) ?>">
    <?php if ($q !== ''): ?><p class="adm-text-where"><?= e($groups[explode('.', $key)[0]]) ?></p><?php endif; ?>
    <?php foreach (['fr' => 'Français', 'ht' => 'Kreyòl', 'en' => 'Anglais'] as $lang => $label): ?>
    <label><span><?= $label ?></span><textarea class="form-control" name="<?= $lang ?>" rows="<?= max(1, min(6, (int) ceil(mb_strlen($values['fr']) / 48))) ?>"><?= e($values[$lang]) ?></textarea></label>
    <?php endforeach; ?>
    <button class="btn btn-primary btn-sm" type="submit" hidden>Enregistrer</button>
  </form>
  <?php endforeach; ?>
</div>
<?php require __DIR__ . '/_layout_bottom.php'; ?>
