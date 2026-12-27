<?php
$currentPage = 'person';
$person = person_find((string) ($_GET['nom'] ?? ''));
if (!$person) {
    redirect('index.php?page=home');
}
$name = cms_plain((string) $person['name']);
$bio = trim((string) ($person['bio'] ?? ''));
$hasBio = trim(cms_plain($bio)) !== '';
$pageTitle = $name . ' — ' . t('brand.short');
$pageDescription = meta_text($name . ', ' . cms_plain((string) ($person['role'] ?? '')) . '. ' . cms_plain($bio));
$pageNoindex = !$hasBio; // rien à montrer à Google tant que la présentation manque
$seoParams = ['nom' => person_slug($person)];
require __DIR__ . '/../includes/header.php';
?>

<section class="section person-page">
  <div class="container">
    <div class="person-photo" data-cms-list="home.team.members"><img src="<?= e(media_url(trim((string) ($person['photo'] ?? '')) ?: 'img/team-placeholder.jpg')) ?>" alt="<?= e($name) ?>"></div>
    <div>
      <p class="eyebrow"><a href="<?= e(page_url('home')) ?>#team-title">← <?= e(t('home.team.title')) ?></a></p>
      <h1><?= e($person['name']) ?></h1>
      <p class="lead"><?= e($person['role'] ?? '') ?></p>
      <?= person_social_links($person) ?>
      <?php if ($hasBio): ?>
      <p class="person-bio"><?= e($bio) ?></p>
      <?php else: ?>
      <div class="person-soon">
        <svg viewBox="0 0 24 24" width="28" height="28" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3.5 2"/></svg>
        <div><h2><?= e(t('team.soon_title')) ?></h2><p><?= e(t('team.soon_text')) ?></p></div>
      </div>
      <?php endif; ?>
    </div>
  </div>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
