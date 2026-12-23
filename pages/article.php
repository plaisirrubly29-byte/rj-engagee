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
$shareUrl = share_url(page_url('article', ['id' => $n['id'], 'lang' => current_lang()]));
require __DIR__ . '/../includes/header.php';
?>

<section data-cms-section="hero" class="page-hero">
  <div class="container">
    <p class="eyebrow"><a href="<?= e(page_url('news')) ?>"><?= e(t('nav.news')) ?></a></p>
    <?php if (!empty($n['published_at'])): ?>
    <time datetime="<?= e($n['published_at']) ?>"><?= e(date('d/m/Y', strtotime($n['published_at']))) ?></time>
    <?php endif; ?>
    <h1><?= e(localized($n, 'title')) ?></h1>
    <p class="lead"><?= e(localized($n, 'excerpt')) ?></p>
  </div>
</section>

<section data-cms-section="content" class="section">
  <div class="container narrow">
    <?php if (!empty($n['cover_image'])): ?>
    <img class="article-cover" src="<?= e(media_url((string) $n['cover_image'])) ?>" alt="">
    <?php endif; ?>
    <div class="prose cb-prose"><?= cms_rich(localized($n, 'content')) ?></div>
    <div class="article-share">
      <strong><?= e(t('news.share')) ?></strong>
      <a class="btn btn-cta" href="https://wa.me/?text=<?= e(rawurlencode(cms_plain(localized($n, 'title')) . ' ' . $shareUrl)) ?>" target="_blank" rel="noopener noreferrer">WhatsApp</a>
      <a class="btn btn-soft" href="https://www.facebook.com/sharer/sharer.php?u=<?= e(rawurlencode($shareUrl)) ?>" target="_blank" rel="noopener noreferrer">Facebook</a>
    </div>
  </div>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
