<?php
$currentPage = 'news';
$id = (int) ($_GET['id'] ?? 0);
$n = null;
try {
    $stmt = db()->prepare("SELECT * FROM news WHERE id = ? AND status = 'published' LIMIT 1");
    $stmt->execute([$id]);
    $n = $stmt->fetch();
} catch (Throwable $e) {}

if (!$n) {
    flash('warning', t('news.empty'));
    redirect('index.php?page=news');
}

$pageTitle = localized($n, 'title') . ' — ' . t('brand.short');
$pageDescription = localized($n, 'excerpt') ?: null;
$pageImage = !empty($n['cover_image']) ? media_url((string) $n['cover_image']) : '';
$others = [];
try {
    $stmt = db()->prepare("SELECT * FROM news WHERE status = 'published' AND id <> ? ORDER BY published_at DESC, id DESC LIMIT 3");
    $stmt->execute([$id]);
    $others = $stmt->fetchAll();
} catch (Throwable $e) {}
$shareUrl = share_url(page_url('article', ['id' => $n['id'], 'lang' => current_lang()]));
require __DIR__ . '/../includes/header.php';
?>

<section data-cms-section="hero" class="page-hero nw-hero">
  <div class="container">
    <p class="eyebrow"><a href="<?= e(page_url('news')) ?>">← <?= e(t('nav.news')) ?></a></p>
    <h1><?= e(localized($n, 'title')) ?></h1>
    <p class="lead"><?= e(localized($n, 'excerpt')) ?></p>
    <?= news_meta($n) ?>
    <div class="nw-hero-cover"><?= news_cover($n, false) ?></div>
  </div>
</section>

<section data-cms-section="content" class="section pt-0">
  <div class="container nw-article">
    <div class="prose cb-prose"<?= cms_edit_mode() ? '' : ' data-zoom="' . e(cms_json(['close' => t('news.close'), 'prev' => t('news.photo_prev'), 'next' => t('news.photo_next')])) . '"' ?>><?= cms_rich(localized($n, 'content')) ?></div>
    <div class="article-share">
      <strong><?= e(t('news.share')) ?></strong>
      <a class="btn btn-cta" href="https://wa.me/?text=<?= e(rawurlencode(cms_plain(localized($n, 'title')) . ' ' . $shareUrl)) ?>" target="_blank" rel="noopener noreferrer">WhatsApp</a>
      <a class="btn btn-soft" href="https://www.facebook.com/sharer/sharer.php?u=<?= e(rawurlencode($shareUrl)) ?>" target="_blank" rel="noopener noreferrer">Facebook</a>
    </div>
  </div>
  <?php if ($others): ?>
  <div class="container nw-others">
    <h2><?= e(t('news.others')) ?></h2>
    <div class="nw-grid"><?php foreach ($others as $o) { echo news_card($o, 'h3'); } ?></div>
  </div>
  <?php endif; ?>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
