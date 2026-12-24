<?php
$currentPage = '404';
$pageTitle = t('notfound.title') . ' — ' . t('brand.short');
$pageNoindex = true;
require __DIR__ . '/../includes/header.php';
?>

<section class="hm-lost">
  <div class="container">
    <p class="hm-lost-num" aria-hidden="true">404</p>
    <h1><?= e(t('notfound.title')) ?></h1>
    <p class="lead"><?= e(t('notfound.lead')) ?></p>
    <p class="d-flex flex-wrap justify-content-center gap-2">
      <a class="btn btn-cta" href="<?= e(page_url('home')) ?>"><?= e(t('nav.home')) ?></a>
      <a class="btn btn-soft" href="<?= e(page_url('news')) ?>"><?= e(t('nav.news')) ?></a>
      <a class="btn btn-soft" href="<?= e(page_url('contact')) ?>"><?= e(t('nav.contact')) ?></a>
    </p>
  </div>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
