<?php
$currentPage = 'formations';
$id = (int) ($_GET['id'] ?? 0);
$f = null;
try {
    $stmt = db()->prepare("SELECT * FROM formations WHERE id = ? AND status = 'published' LIMIT 1");
    $stmt->execute([$id]);
    $f = $stmt->fetch();
} catch (Throwable $e) {}

if (!$f) {
    flash('warning', t('formations.empty'));
    redirect('index.php?page=formations');
}

$pageTitle = localized($f, 'title') . ' — ' . t('brand.short');
$pageDescription = meta_text(localized($f, 'summary'));
$cover = trim((string) ($f['cover_image'] ?? ''));
$coverUrl = $cover !== '' ? media_url($cover) : '';
$rawContent = trim((string) localized($f, 'content'));
$hasLimitedSeats = ($f['slug'] ?? '') === 'programme-mentorat-developpement';

// Découpe légère du contenu : intro + puces + reste
$modules = [];
$blocks = [];
$currentBlock = ['title' => '', 'lines' => []];
foreach (preg_split("/\r\n|\n|\r/", $rawContent) as $line) {
    $line = trim($line);
    if ($line === '') {
        if ($currentBlock['title'] !== '' || $currentBlock['lines']) {
            $blocks[] = $currentBlock;
            $currentBlock = ['title' => '', 'lines' => []];
        }
        continue;
    }
    if (str_starts_with($line, '•') || str_starts_with($line, '-')) {
        $modules[] = ltrim($line, "•-\t ");
        continue;
    }
    // Titres courts sans ponctuation finale longue
    if (
        $currentBlock['lines'] === []
        && mb_strlen($line) <= 42
        && !str_contains($line, '.')
        && !preg_match('/^\+?\d/', $line)
        && !str_contains($line, '@')
    ) {
        if ($currentBlock['title'] !== '') {
            $blocks[] = $currentBlock;
            $currentBlock = ['title' => '', 'lines' => []];
        }
        $currentBlock['title'] = $line;
        continue;
    }
    $currentBlock['lines'][] = $line;
}
if ($currentBlock['title'] !== '' || $currentBlock['lines']) {
    $blocks[] = $currentBlock;
}

// Nettoyage : ignorer les blocs vides / redondants avec la grille de modules
$skipTitles = ['au programme', 'nan pwogram nan', 'programme', 'on the agenda'];
$blocks = array_values(array_filter($blocks, static function (array $block) use ($modules, $skipTitles): bool {
    if ($block['lines'] === []) {
        return false;
    }
    $title = mb_strtolower(trim($block['title']));
    if ($modules && in_array($title, $skipTitles, true)) {
        return false;
    }
    return true;
}));

$dateLabel = news_date($f['start_date']) . ($f['end_date'] && $f['end_date'] !== $f['start_date'] ? ' – ' . news_date($f['end_date']) : '');
$ended = $f['end_date'] && $f['end_date'] < date('Y-m-d');
require __DIR__ . '/../includes/header.php';
?>

<section data-cms-section="hero" class="fd-hero">
  <div class="container">
    <nav class="fd-breadcrumb" aria-label="breadcrumb">
      <a href="<?= e(page_url('formations')) ?>"><?= e(t('nav.formations')) ?></a>
      <span aria-hidden="true">/</span>
      <span><?= e(t('formations.detail_label')) ?></span>
    </nav>

    <div class="fd-hero-grid<?= $coverUrl === '' ? ' fd-hero-grid--solo' : '' ?>">
      <div class="fd-hero-copy">
        <p class="fd-kicker"><span class="eyebrow-dot" aria-hidden="true"></span><?= e(t('formations.kicker')) ?></p>
        <h1><?= e(localized($f, 'title')) ?></h1>
        <p class="fd-lead"><?= e(localized($f, 'summary')) ?></p>

        <ul class="fd-facts" aria-label="<?= e(t('formations.facts_label')) ?>">
          <?php if ($dateLabel !== ''): ?>
          <li>
            <span class="fd-fact-icon" aria-hidden="true">
              <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/></svg>
            </span>
            <div>
              <span class="fd-fact-label"><?= e(t('common.dates')) ?></span>
              <strong><?= e($dateLabel) ?></strong>
            </div>
          </li>
          <?php endif; ?>
          <?php if ($f['location']): ?>
          <li>
            <span class="fd-fact-icon" aria-hidden="true">
              <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="4" width="18" height="12" rx="2"/><path d="M8 20h8M12 16v4"/></svg>
            </span>
            <div>
              <span class="fd-fact-label"><?= e(t('formations.format_label')) ?></span>
              <strong><?= e($f['location']) ?></strong>
            </div>
          </li>
          <?php endif; ?>
          <?php if ($hasLimitedSeats): ?>
          <li>
            <span class="fd-fact-icon" aria-hidden="true">
              <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M6 21V10l6-4 6 4v11"/><path d="M10 21v-5h4v5"/></svg>
            </span>
            <div>
              <span class="fd-fact-label"><?= e(t('formations.availability_label')) ?></span>
              <strong><?= e(t('formations.seats_limited')) ?></strong>
            </div>
          </li>
          <?php endif; ?>
        </ul>

        <div class="fd-hero-actions">
          <?php if (!$ended): ?><a class="btn btn-cta btn-lg" href="#demande"><?= e(t('formations.participate')) ?></a><?php endif; ?>
          <a class="btn btn-soft" href="#programme"><?= e(t('formations.see_programme')) ?></a>
        </div>
      </div>

      <?php if ($coverUrl !== ''): ?>
      <aside class="fd-flyer" aria-label="<?= e(t('formations.flyer_label')) ?>">
        <div class="fd-flyer-frame">
          <img
            src="<?= e($coverUrl) ?>"
            alt="<?= e(localized($f, 'title')) ?>"
            width="720"
            height="960"
            loading="eager"
          >
        </div>
        <p class="fd-flyer-caption"><?= e(t('formations.flyer_caption')) ?></p>
      </aside>
      <?php endif; ?>
    </div>
  </div>
</section>

<section data-cms-section="content" class="section fd-body" id="programme">
  <div class="container">
    <div class="fd-layout">
      <div class="fd-main">
        <?php if ($modules): ?>
        <article class="fd-panel">
          <header class="fd-panel-head">
            <p class="section-kicker"><?= e(t('formations.programme_label')) ?></p>
            <h2><?= e(t('formations.programme_title')) ?></h2>
          </header>
          <ul class="fd-modules">
            <?php foreach ($modules as $i => $module): ?>
            <li>
              <span class="fd-module-num"><?= str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) ?></span>
              <span><?= e($module) ?></span>
            </li>
            <?php endforeach; ?>
          </ul>
        </article>
        <?php endif; ?>

        <?php if ($blocks): ?>
        <div class="fd-blocks">
          <?php foreach ($blocks as $block): ?>
          <article class="fd-panel fd-block">
            <?php if ($block['title'] !== ''): ?>
            <h2><?= e($block['title']) ?></h2>
            <?php endif; ?>
            <?php foreach ($block['lines'] as $line): ?>
            <p><?= e($line) ?></p>
            <?php endforeach; ?>
          </article>
          <?php endforeach; ?>
        </div>
        <?php elseif (!$modules && $rawContent !== ''): ?>
        <article class="fd-panel">
          <div class="prose"><?= nl2br(e($rawContent)) ?></div>
        </article>
        <?php endif; ?>
      </div>

      <aside class="fd-side">
        <?php if ($ended): ?>
        <div id="demande" class="hm-note">
          <h2><?= e(t('formations.ended_note')) ?></h2>
          <a class="btn btn-cta" href="<?= e(page_url('formations')) ?>"><?= e(t('formations.others')) ?></a>
        </div>
        <?php else: ?>
        <div id="demande" class="fd-form-card">
          <div class="fd-form-head">
            <p class="fd-form-kicker"><?= e(t('brand.short')) ?></p>
            <h2><?= e(t('formations.form_title')) ?></h2>
            <p><?= e(t('formations.participate_lead')) ?></p>
          </div>

          <form class="needs-validation fd-form" method="post" action="<?= e(base_url('handlers/formation_request.php')) ?>" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="formation_id" value="<?= (int) $f['id'] ?>">
            <div class="honeypot" aria-hidden="true">
              <label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label>
            </div>

            <div class="fd-form-grid">
              <div class="fd-field fd-field--full">
                <label class="form-label" for="fd-name"><?= e(t('formations.fields.name')) ?> *</label>
                <input id="fd-name" type="text" name="full_name" class="form-control" required maxlength="160" autocomplete="name">
              </div>
              <div class="fd-field">
                <label class="form-label" for="fd-email"><?= e(t('formations.fields.email')) ?> *</label>
                <input id="fd-email" type="email" name="email" class="form-control" required maxlength="190" autocomplete="email">
              </div>
              <div class="fd-field">
                <label class="form-label" for="fd-phone"><?= e(t('formations.fields.phone')) ?></label>
                <input id="fd-phone" type="tel" name="phone" class="form-control" maxlength="40" autocomplete="tel">
              </div>
              <div class="fd-field fd-field--full">
                <label class="form-label" for="fd-type"><?= e(t('formations.fields.type')) ?> *</label>
                <select id="fd-type" name="request_type" class="form-select" required>
                  <option value="interest" selected><?= e(t('formations.fields.type_participate')) ?></option>
                  <option value="info"><?= e(t('formations.fields.type_info')) ?></option>
                </select>
              </div>
              <div class="fd-field fd-field--full">
                <label class="form-label" for="fd-message"><?= e(t('formations.fields.message')) ?> *</label>
                <textarea id="fd-message" name="message" class="form-control" rows="4" required maxlength="4000" placeholder="<?= e(t('formations.fields.message_placeholder')) ?>"></textarea>
              </div>
            </div>

            <button type="submit" class="btn btn-cta btn-lg w-100"><?= e(t('formations.participate_submit')) ?></button>
            <p class="fd-form-note"><?= e(t('formations.disclaimer')) ?></p>
          </form>
        </div>
        <?php endif; ?>
      </aside>
    </div>
  </div>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
