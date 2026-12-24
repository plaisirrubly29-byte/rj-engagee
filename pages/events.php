<?php
$currentPage = 'events';
$pageTitle = t('events.title') . ' — ' . t('brand.short');
$upcoming = $past = [];
try {
    $today = date('Y-m-d');
    $stmt = db()->prepare("SELECT * FROM events WHERE status = 'published' AND (event_date IS NULL OR COALESCE(end_date, event_date) >= ?) ORDER BY event_date IS NULL, event_date, start_time");
    $stmt->execute([$today]);
    $upcoming = $stmt->fetchAll();
    $stmt = db()->prepare("SELECT * FROM events WHERE status = 'published' AND COALESCE(end_date, event_date) < ? ORDER BY event_date DESC LIMIT 12");
    $stmt->execute([$today]);
    $past = $stmt->fetchAll();
} catch (Throwable $e) {}
require __DIR__ . '/../includes/header.php';

$card = static function (array $ev): void {
    $url = page_url('event', ['id' => $ev['id']]);
    $cover = trim((string) $ev['cover_image']);
    ?>
      <article class="hm-card">
        <a class="hm-card-media" href="<?= e($url) ?>" tabindex="-1" aria-hidden="true">
          <?php if ($cover !== ''): ?><img src="<?= e(media_url($cover)) ?>" alt="" loading="lazy" width="640" height="400"><?php else: ?><svg viewBox="0 0 24 24" width="56" height="56" fill="none" stroke="currentColor" stroke-width="1.3" stroke-linecap="round"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/></svg><?php endif; ?>
        </a>
        <div class="hm-card-body">
          <h3><a href="<?= e($url) ?>"><?= e(localized($ev, 'title')) ?></a></h3>
          <p><?= e(localized($ev, 'summary')) ?></p>
          <div class="meta-row">
            <?php if ($when = event_when($ev, true)): ?><span class="meta-pill"><?= e($when) ?></span><?php endif; ?>
            <?php if ($ev['location']): ?><span class="meta-pill"><?= e($ev['location']) ?></span><?php endif; ?>
          </div>
          <div class="hm-card-actions">
            <a class="btn <?= event_is_open($ev) ? 'btn-cta' : 'btn-soft' ?> btn-sm" href="<?= e($url) ?><?= event_is_open($ev) ? '#inscription' : '' ?>"><?= e(t(event_is_open($ev) ? 'events.register' : 'common.read_more')) ?></a>
          </div>
        </div>
      </article>
    <?php
};
?>

<section data-cms-section="hero" class="page-hero">
  <div class="container">
    <p class="eyebrow"><span class="eyebrow-dot" aria-hidden="true"></span><?= e(t('events.kicker')) ?></p>
    <h1><?= e(t('events.title')) ?></h1>
    <p class="lead"><?= e(t('events.lead')) ?></p>
  </div>
</section>

<section data-cms-section="list" class="section">
  <div class="container">
    <h2 class="section-title mb-4"><?= e(t('events.upcoming')) ?></h2>
    <?php if (!$upcoming): ?><p class="text-muted"><?= e(t('events.empty')) ?></p><?php endif; ?>
    <div class="hm-courses"><?php foreach ($upcoming as $ev) { $card($ev); } ?></div>
    <?php if ($past): ?>
    <h2 class="section-title mt-5 mb-4"><?= e(t('events.past')) ?></h2>
    <div class="hm-courses"><?php foreach ($past as $ev) { $card($ev); } ?></div>
    <?php endif; ?>
  </div>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
