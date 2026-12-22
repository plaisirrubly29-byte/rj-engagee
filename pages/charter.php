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

<section data-cms-section="content" class="section">
  <div class="container narrow">
    <?php if (!empty($dict['preamble'])): ?>
    <article class="charter-preamble">
      <h2><?= e($dict['preamble_t']) ?></h2>
      <p><?= e($dict['preamble']) ?></p>
    </article>
    <?php endif; ?>

    <?php foreach ($sections as $i => $s): ?>
    <article class="charter-item">
      <span class="pillar-num"><?= str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) ?></span>
      <div>
        <h2><?= e($s['t']) ?></h2>
        <p><?= e($s['d']) ?></p>
      </div>
    </article>
    <?php endforeach; ?>

    <div class="charter-actions mt-4">
      <?php if ($hasPdf): ?>
      <a class="btn btn-primary" href="<?= e(asset('docs/charte-rje.pdf')) ?>" download="Charte-RJE.pdf">
        <?= e(t('charter.download')) ?>
      </a>
      <?php endif; ?>
      <a class="btn btn-outline-brand" href="<?= e(page_url('join')) ?>"><?= e(t('nav.join')) ?></a>
    </div>

    <div class="alert alert-info mt-4" role="note">
      <?= e($hasPdf ? t('charter.download_note') : t('charter.download_note_missing')) ?>
    </div>
    <p class="mt-3"><?= e(t('charter.accept_note')) ?></p>
  </div>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
