<?php
$currentPage = 'privacy';
$pageTitle = t('privacy.title') . ' — ' . t('brand.short');
$sections = load_lang(current_lang())['privacy']['sections'];
require __DIR__ . '/../includes/header.php';
?>

<section data-cms-section="hero" class="page-hero">
  <div class="container">
    <p class="eyebrow"><?= e(t('privacy.kicker')) ?></p>
    <h1><?= e(t('privacy.title')) ?></h1>
    <p class="lead"><?= e(t('privacy.lead')) ?></p>
  </div>
</section>

<section data-cms-section="content" class="section">
  <div class="container narrow">
    <?php foreach ($sections as $s): ?>
    <article class="info-block mb-4">
      <h2><?= e($s['t']) ?></h2>
      <p class="mb-0"><?= e($s['d']) ?></p>
    </article>
    <?php endforeach; ?>
  </div>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
