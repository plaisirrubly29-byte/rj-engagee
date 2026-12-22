<?php
/** Page créée depuis l'administration : uniquement des blocs (voir includes/cms_blocks.php). */
/** @var array $cmsPage */
$pageTitle = cms_row_text($cmsPage, 'title') . ' — ' . t('brand.short');
$hasBanner = (bool) array_filter(cms_layout($cmsPage['slug']), static fn (array $r): bool => $r['ref'] === 'banner' && $r['is_visible']);
require __DIR__ . '/../includes/header.php';
if (!$hasBanner): ?>
<div class="page-hero">
  <div class="container"><h1><?= e(cms_row_text($cmsPage, 'title')) ?></h1></div>
</div>
<?php endif; ?>
<!--cms-blocks-->
<?php require __DIR__ . '/../includes/footer.php'; ?>
