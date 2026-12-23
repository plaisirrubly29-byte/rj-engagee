<?php
$currentPage = 'formations';
$pageTitle = t('formations.title') . ' — ' . t('brand.short');
$items = [];
try {
    $items = db()->query("SELECT * FROM formations WHERE status = 'published' ORDER BY start_date IS NULL, start_date ASC")->fetchAll();
} catch (Throwable $e) {}
require __DIR__ . '/../includes/header.php';
?>

<section data-cms-section="hero" class="page-hero">
  <div class="container">
    <p class="eyebrow"><span class="eyebrow-dot" aria-hidden="true"></span><?= e(t('formations.kicker')) ?></p>
    <h1><?= e(t('formations.title')) ?></h1>
    <p class="lead"><?= e(t('formations.lead')) ?></p>
  </div>
</section>

<section data-cms-section="list" class="section">
  <div class="container">
    <?php if (!$items): ?>
      <p class="text-muted"><?= e(t('formations.empty')) ?></p>
    <?php else: ?>
    <div class="row g-4">
      <?php foreach ($items as $i => $f):
        $cover = trim((string) ($f['cover_image'] ?? ''));
        $coverUrl = $cover !== '' ? media_url($cover) : '';
      ?>
      <div class="col-md-6">
        <article class="premium-card accent-<?= $i % 3 === 0 ? 'violet' : ($i % 3 === 1 ? 'gold' : 'apricot') ?> h-100">
          <?php if ($coverUrl !== ''): ?>
          <a class="premium-card-media" href="<?= e(page_url('formation', ['id' => $f['id']])) ?>" tabindex="-1" aria-hidden="true">
            <img src="<?= e($coverUrl) ?>" alt="" loading="lazy" width="640" height="400">
          </a>
          <?php endif; ?>
          <div class="premium-card-top">
            <span class="listing-tag"><?= e(t('nav.formations')) ?></span>
            <span class="card-index"><?= str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) ?></span>
          </div>
          <h2><a href="<?= e(page_url('formation', ['id' => $f['id']])) ?>"><?= e(localized($f, 'title')) ?></a></h2>
          <p><?= e(localized($f, 'summary')) ?></p>
          <div class="meta-row">
            <?php if ($f['location']): ?><span class="meta-pill"><?= e($f['location']) ?></span><?php endif; ?>
            <?php if ($f['start_date']): ?><span class="meta-pill"><?= e(date('d/m/Y', strtotime($f['start_date']))) ?></span><?php endif; ?>
          </div>
          <div class="premium-card-actions">
            <a class="btn btn-outline-brand btn-sm" href="<?= e(page_url('formation', ['id' => $f['id']])) ?>"><?= e(t('common.read_more')) ?></a>
            <a class="btn btn-cta btn-sm" href="<?= e(page_url('formation', ['id' => $f['id']])) ?>#demande"><?= e(t('formations.participate')) ?></a>
          </div>
        </article>
      </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
