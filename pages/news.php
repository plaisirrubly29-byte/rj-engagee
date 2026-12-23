<?php
$currentPage = 'news';
$pageTitle = t('news.title') . ' — ' . t('brand.short');
$items = [];
try {
    $items = db()->query("SELECT * FROM news WHERE status = 'published' ORDER BY published_at DESC, id DESC")->fetchAll();
} catch (Throwable $e) {}
require __DIR__ . '/../includes/header.php';
?>

<section data-cms-section="hero" class="page-hero">
  <div class="container">
    <p class="eyebrow"><span class="eyebrow-dot" aria-hidden="true"></span><?= e(t('news.kicker')) ?></p>
    <h1><?= e(t('news.title')) ?></h1>
    <p class="lead"><?= e(t('news.lead')) ?></p>
  </div>
</section>

<section data-cms-section="list" class="section">
  <div class="container">
    <?php if (!$items): ?>
      <p class="text-muted"><?= e(t('news.empty')) ?></p>
    <?php else: ?>
    <div class="row g-4">
      <?php foreach ($items as $n): ?>
      <div class="col-md-6">
        <article class="premium-card news-premium">
          <?php if (!empty($n['cover_image'])): ?>
          <a class="news-cover" href="<?= e(page_url('article', ['id' => $n['id']])) ?>" tabindex="-1" aria-hidden="true"><img src="<?= e(media_url((string) $n['cover_image'])) ?>" alt="" loading="lazy"></a>
          <?php endif; ?>
          <div class="news-date">
            <?php if (!empty($n['published_at'])): ?>
            <span class="d"><?= e(date('d', strtotime($n['published_at']))) ?></span>
            <span class="m"><?= e(date('M Y', strtotime($n['published_at']))) ?></span>
            <?php endif; ?>
          </div>
          <h2><a href="<?= e(page_url('article', ['id' => $n['id']])) ?>"><?= e(localized($n, 'title')) ?></a></h2>
          <p><?= e(localized($n, 'excerpt')) ?></p>
          <a class="text-link" href="<?= e(page_url('article', ['id' => $n['id']])) ?>"><?= e(t('common.read_more')) ?> →</a>
        </article>
      </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
