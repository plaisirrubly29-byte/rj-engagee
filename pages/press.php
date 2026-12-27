<?php
$currentPage = 'press';
$pageTitle = t('home.press_title') . ' — ' . t('brand.short');
$press = load_lang(current_lang())['home']['press'] ?? [];
require __DIR__ . '/../includes/header.php';
?>

<section data-cms-section="hero" class="page-hero">
  <div class="container">
    <p class="eyebrow"><?= e(t('home.press_kicker')) ?></p>
    <h1><?= e(t('home.press_title')) ?></h1>
    <p class="lead"><?= e(t('press.lead')) ?></p>
  </div>
</section>

<section data-cms-section="list" class="section hx-press">
  <div class="container">
    <?php if ($press): ?>
    <?= press_items($press, 'h2') ?>
    <?php else: ?>
    <p class="mb-0"><?= e(t('press.empty')) ?></p>
    <?php endif; ?>
  </div>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
