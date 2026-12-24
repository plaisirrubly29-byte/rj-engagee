<?php
$currentPage = 'projects';
$pageTitle = t('projects.title') . ' — ' . t('brand.short');
$items = [];
try {
    $items = db()->query("SELECT * FROM projects WHERE status = 'published' ORDER BY FIELD(status_label,'now','next','done'), id ASC")->fetchAll();
} catch (Throwable $e) {}

$groups = [
    'now' => [],
    'next' => [],
    'done' => [],
];
foreach ($items as $p) {
    $key = (string) ($p['status_label'] ?? 'next');
    if (!isset($groups[$key])) {
        $key = 'next';
    }
    $groups[$key][] = $p;
}

$icons = [
    'socle-numerique' => 'globe',
    'registre-membres' => 'users',
    'activites-formations' => 'calendar',
];

require __DIR__ . '/../includes/header.php';
?>

<section data-cms-section="hero" class="pj-hero">
  <div class="container pj-hero-inner">
    <p class="eyebrow"><span class="eyebrow-dot" aria-hidden="true"></span><?= e(t('projects.kicker')) ?></p>
    <h1><?= e(t('projects.title')) ?></h1>
    <p class="lead"><?= e(t('projects.lead')) ?></p>
  </div>
</section>

<section data-cms-section="list" class="section pj-roadmap">
  <div class="container">
    <?php if (!$items): ?>
      <div class="pj-empty">
        <p><?= e(t('projects.empty')) ?></p>
        <a class="btn btn-outline-brand" href="<?= e(page_url('contact')) ?>"><?= e(t('nav.contact')) ?></a>
      </div>
    <?php else: ?>
      <div class="pj-roadmap-wrap">
        <div class="pj-rail" aria-hidden="true"></div>

      <?php
      $step = 0;
      foreach (['now', 'next', 'done'] as $status):
        if (!$groups[$status]) {
            continue;
        }
      ?>
      <div class="pj-phase" data-phase="<?= e($status) ?>">
        <header class="pj-phase-head">
          <span class="pj-phase-dot" aria-hidden="true"></span>
          <div>
            <p class="pj-phase-label"><?= e(t('projects.phase_label')) ?></p>
            <h2><?= e(t('common.status_' . $status)) ?></h2>
          </div>
          <span class="pj-phase-count"><?= count($groups[$status]) ?></span>
        </header>

        <div class="pj-phase-list">
          <?php foreach ($groups[$status] as $p):
            $step++;
            $num = str_pad((string) $step, 2, '0', STR_PAD_LEFT);
            $icon = $icons[$p['slug'] ?? ''] ?? 'spark';
          ?>
          <article class="pj-item status-<?= e($status) ?>">
            <div class="pj-item-index" aria-hidden="true"><?= e($num) ?></div>
            <div class="pj-item-icon" aria-hidden="true">
              <?php if ($icon === 'globe'): ?>
              <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.7"><circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c3 3.5 3 14.5 0 18M12 3c-3 3.5-3 14.5 0 18"/></svg>
              <?php elseif ($icon === 'users'): ?>
              <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/></svg>
              <?php elseif ($icon === 'calendar'): ?>
              <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.7"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/></svg>
              <?php else: ?>
              <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M12 3l1.8 5.5L19 10l-5.2 1.5L12 17l-1.8-5.5L5 10l5.2-1.5L12 3z"/></svg>
              <?php endif; ?>
            </div>
            <div class="pj-item-body">
              <div class="pj-item-meta">
                <span class="pj-status status-<?= e($status) ?>"><?= e(t('common.status_' . $status)) ?></span>
                <?php if (!empty($p['period'])): ?>
                <span class="pj-period"><?= e($p['period']) ?></span>
                <?php endif; ?>
              </div>
              <?php if (!empty($p['cover_image'])): ?>
              <img class="pj-item-cover" src="<?= e(media_url((string) $p['cover_image'])) ?>" alt="" loading="lazy">
              <?php endif; ?>
              <h3><?= e(localized($p, 'title')) ?></h3>
              <p><?= e(localized($p, 'summary')) ?></p>
              <?php if (trim((string) ($p['content_fr'] ?? '')) !== ''): ?>
              <details class="pj-more">
                <summary class="text-link"><?= e(t('common.learn_more')) ?></summary>
                <div class="prose cb-prose mt-2"><?= cms_rich(localized($p, 'content')) ?></div>
              </details>
              <?php endif; ?>
            </div>
          </article>
          <?php endforeach; ?>
        </div>
      </div>
      <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>

<?php if ($items): ?>
<section data-cms-section="cta" class="cta-band about-cta">
  <div class="container cta-inner">
    <div>
      <h2><?= e(member_welcome()['title'] ?? t('projects.cta_title')) ?></h2>
      <p><?= e(member_welcome()['text'] ?? t('projects.cta_text')) ?></p>
    </div>
    <a class="btn btn-cta btn-lg" href="<?= e(join_href()) ?>"><?= e(join_label(t('nav.join'))) ?></a>
  </div>
</section>
<?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>
