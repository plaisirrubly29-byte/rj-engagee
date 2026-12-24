<?php
$currentPage = 'charter';
$pageTitle = t('charter.title') . ' — ' . t('brand.short');
require __DIR__ . '/../includes/header.php';
$dict = load_lang(current_lang())['charter'];
$sections = $dict['sections'];
$pdfPath = __DIR__ . '/../assets/docs/charte-rje.pdf';
$hasPdf = is_file($pdfPath);
?>

<section data-cms-section="hero" class="page-hero">
  <div class="container">
    <p class="eyebrow"><?= e(t('charter.kicker')) ?></p>
    <h1><?= e(t('charter.title')) ?></h1>
    <p class="lead"><?= e(t('charter.lead')) ?></p>
    <?php if (!empty($dict['motto'])): ?>
    <p class="charter-motto"><?= e($dict['motto']) ?></p>
    <?php endif; ?>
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
    <?php if (!empty($dict['preamble'])): ?>
    <article class="charter-preamble">
      <h2><?= e($dict['preamble_t']) ?></h2>
      <p><?= e($dict['preamble']) ?></p>
    </article>
    <?php endif; ?>

    <?php foreach ($sections as $i => $s): ?>
    <article class="hm-article" id="s<?= $i + 1 ?>">
      <span class="hm-article-num" aria-hidden="true"><?= str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) ?></span>
      <div>
        <h2><?= e($s['t']) ?></h2>
        <p><?= e($s['d']) ?></p>
      </div>
    </article>
    <?php endforeach; ?>

    <div class="charter-actions mt-4">
      <?php if ($hasPdf): ?>
      <a class="btn btn-cta" href="<?= e(asset('docs/charte-rje.pdf')) ?>" download="Charte-RJE.pdf">
        <?= e(t('charter.download')) ?>
      </a>
      <?php endif; ?>
      <a class="btn btn-outline-brand" href="<?= e(join_href()) ?>"><?= e(join_label(t('nav.join'))) ?></a>
    </div>

    <div class="hm-hint" role="note">
      <?= e($hasPdf ? t('charter.download_note') : t('charter.download_note_missing')) ?>
    </div>
    <p class="mt-3"><?= e(t('charter.accept_note')) ?></p>
    </div>
  </div>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
