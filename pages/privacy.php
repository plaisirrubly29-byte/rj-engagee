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

<section data-cms-section="content" class="section hm-doc-section">
  <div class="container hm-doc">
    <nav class="hm-toc" aria-labelledby="toc-title">
      <h2 id="toc-title"><?= e(t('charter.toc')) ?></h2>
      <ol>
        <?php foreach ($sections as $i => $s): ?>
        <li><a href="#s<?= $i + 1 ?>"><?= e($s['t']) ?></a></li>
        <?php endforeach; ?>
      </ol>
    </nav>
    <div class="hm-doc-body">
    <?php foreach ($sections as $i => $s): ?>
    <article class="hm-article" id="s<?= $i + 1 ?>">
      <span class="hm-article-num" aria-hidden="true"><?= str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) ?></span>
      <div>
        <h2><?= e($s['t']) ?></h2>
        <p><?= e($s['d']) ?></p>
      </div>
    </article>
    <?php endforeach; ?>
    </div>
  </div>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
