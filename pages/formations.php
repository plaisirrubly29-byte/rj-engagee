<?php
$currentPage = 'formations';
$pageTitle = t('formations.title') . ' — ' . t('brand.short');
$items = [];
try {
    $items = db()->query("SELECT * FROM formations WHERE status = 'published' ORDER BY start_date IS NULL, start_date ASC")->fetchAll();
} catch (Throwable $e) {}
// Une formation commencée sans date de fin reste ouverte aux demandes ; seule une date de fin passée la termine.
$today = date('Y-m-d');
$groups = ['upcoming' => [], 'started' => [], 'ended' => []];
foreach ($items as $f) {
    $groups[$f['end_date'] && $f['end_date'] < $today ? 'ended' : ($f['start_date'] && $f['start_date'] < $today ? 'started' : 'upcoming')][] = $f;
}
$groups = array_filter($groups);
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
    <?php foreach ($groups as $state => $rows): ?>
    <?php if (count($groups) > 1 || $state !== 'upcoming'): ?><h2 class="hm-group"><?= e(t("formations.$state")) ?></h2><?php endif; ?>
    <div class="hm-courses">
      <?php foreach ($rows as $f): $url = page_url('formation', ['id' => $f['id']]); $cover = trim((string) $f['cover_image']); ?>
      <article class="hm-card">
        <a class="hm-card-media" href="<?= e($url) ?>" tabindex="-1" aria-hidden="true">
          <?php if ($cover !== ''): ?><img src="<?= e(media_url($cover)) ?>" alt="" loading="lazy" width="640" height="400"><?php else: ?><svg viewBox="0 0 24 24" width="56" height="56" fill="none" stroke="currentColor" stroke-width="1.3" stroke-linejoin="round"><path d="M2 9l10-5 10 5-10 5z"/><path d="M6 11.5V17c3.5 2.5 8.5 2.5 12 0v-5.5M22 9v6"/></svg><?php endif; ?>
        </a>
        <div class="hm-card-body">
          <h3><a href="<?= e($url) ?>"><?= e(localized($f, 'title')) ?></a></h3>
          <p><?= e(localized($f, 'summary')) ?></p>
          <div class="meta-row">
            <?php if ($f['start_date']): ?><span class="meta-pill"><?= e($state === 'started' ? t('formations.since', ['date' => news_date($f['start_date'])]) : news_date($f['start_date'])) ?></span><?php endif; ?>
            <?php if ($f['location']): ?><span class="meta-pill"><?= e($f['location']) ?></span><?php endif; ?>
          </div>
          <div class="hm-card-actions">
            <?php if ($state !== 'ended'): ?><a class="btn btn-cta btn-sm" href="<?= e($url) ?>#demande"><?= e(t('formations.participate')) ?></a><?php endif; ?>
            <a class="btn btn-soft btn-sm" href="<?= e($url) ?>"><?= e(t('common.read_more')) ?></a>
          </div>
        </div>
      </article>
      <?php endforeach; ?>
    </div>
    <?php endforeach; ?>
    <?php endif; ?>
  </div>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
