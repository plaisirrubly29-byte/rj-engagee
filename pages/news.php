<?php
$currentPage = 'news';
$pageTitle = t('news.title') . ' — ' . t('brand.short');
$items = [];
$pages = 1;
$p = max(1, (int) ($_GET['p'] ?? 1));
try {
    $pages = max(1, (int) ceil((int) db()->query("SELECT COUNT(*) FROM news WHERE status = 'published'")->fetchColumn() / NEWS_PER_PAGE));
    $p = min($p, $pages);
    $items = db()->query("SELECT * FROM news WHERE status = 'published' ORDER BY published_at DESC, id DESC LIMIT " . NEWS_PER_PAGE . ' OFFSET ' . ($p - 1) * NEWS_PER_PAGE)->fetchAll();
} catch (Throwable $e) {}
$featured = $p === 1 ? array_shift($items) : null;
require __DIR__ . '/../includes/header.php';
?>

<section data-cms-section="hero" class="page-hero">
  <div class="container">
    <p class="eyebrow"><span class="eyebrow-dot" aria-hidden="true"></span><?= e(t('news.kicker')) ?></p>
    <h1><?= e(t('news.title')) ?></h1>
    <p class="lead"><?= e(t('news.lead')) ?></p>
  </div>
</section>

<section data-cms-section="list" class="section pt-0">
  <div class="container">
    <?php if (!$featured && !$items): ?>
      <p class="text-muted"><?= e(t('news.empty')) ?></p>
    <?php endif; ?>
    <?= $featured ? news_card($featured, 'h2', true) : '' ?>
    <?php if ($items): ?>
    <div class="nw-grid"><?php foreach ($items as $n) { echo news_card($n); } ?></div>
    <?php endif; ?>
    <?php if ($pages > 1): ?>
    <nav class="nw-pager" aria-label="<?= e(t('news.kicker')) ?>">
      <?php if ($p > 1): ?><a class="btn btn-soft" rel="prev" href="<?= e(page_url('news', $p > 2 ? ['p' => $p - 1] : [])) ?>">← <?= e(t('news.newer')) ?></a><?php endif; ?>
      <span><?= $p ?> / <?= $pages ?></span>
      <?php if ($p < $pages): ?><a class="btn btn-soft" rel="next" href="<?= e(page_url('news', ['p' => $p + 1])) ?>"><?= e(t('news.older')) ?> →</a><?php endif; ?>
    </nav>
    <?php endif; ?>
  </div>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
