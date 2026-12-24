<?php
$currentPage = 'about';
$pageTitle = t('about.title') . ' — ' . t('brand.short');
$langPack = load_lang(current_lang())['about'];
$values = $langPack['values'];
$domains = $langPack['domains'];
$timeline = $langPack['domain_timeline'] ?? [];
$poles = $langPack['poles'] ?? [];
$featuredTitles = array_map(static fn(array $item): string => cms_plain((string) ($item['t'] ?? '')), $timeline);
$otherDomains = array_values(array_filter(
    $domains,
    static fn(string $domain): bool => !in_array(cms_plain($domain), $featuredTitles, true)
));
$domainTones = ['gold', 'apricot', 'violet', 'teal'];
require __DIR__ . '/../includes/header.php';
?>

<section data-cms-section="hero" class="about-hero">
  <div class="container about-hero-grid">
    <div class="about-hero-copy">
      <p class="eyebrow"><span class="eyebrow-dot" aria-hidden="true"></span><?= e(t('about.kicker')) ?></p>
      <h1><?= e(t('about.title')) ?></h1>
      <p class="lead"><?= e(t('about.lead')) ?></p>
      <?php if (!empty($langPack['focus'])): ?>
      <ul class="about-focus" aria-label="<?= e(t('about.focus_label')) ?>">
        <?php foreach ($langPack['focus'] as $tag): ?>
        <li><?= e($tag) ?></li>
        <?php endforeach; ?>
      </ul>
      <?php endif; ?>
      <div class="about-hero-actions">
        <a class="btn btn-cta" href="<?= e(join_href()) ?>"><?= e(join_label(t('about.cta_join'))) ?></a>
        <a class="btn btn-soft" href="<?= e(page_url('charter')) ?>"><?= e(t('about.cta_charter')) ?></a>
      </div>
    </div>
    <div class="about-hero-visual">
      <div class="about-hero-frame">
        <img
          src="<?= e(asset('img/youth-workshop.jpg')) ?>"
          alt=""
          width="720"
          height="560"
          loading="eager"
        >
      </div>
      <div class="about-hero-chip">
        <strong><?= e(t('brand.short')) ?></strong>
        <span><?= e(t('brand.slogan')) ?></span>
      </div>
    </div>
  </div>
</section>

<section data-cms-section="compass" class="section about-compass">
  <div class="container">
    <div class="about-compass-grid">
      <article class="about-statement about-statement--vision">
        <p class="about-statement-index" aria-hidden="true">01</p>
        <p class="section-kicker"><?= e(t('about.vision_t')) ?></p>
        <h2><?= e(t('about.vision_heading')) ?></h2>
        <p><?= e(t('about.vision')) ?></p>
      </article>
      <article class="about-statement about-statement--mission">
        <p class="about-statement-index" aria-hidden="true">02</p>
        <p class="section-kicker"><?= e(t('about.mission_t')) ?></p>
        <h2><?= e(t('about.mission_heading')) ?></h2>
        <p><?= e(t('about.mission')) ?></p>
      </article>
    </div>
  </div>
</section>

<section data-cms-section="values" class="section about-values">
  <div class="container">
    <div class="section-head">
      <p class="section-kicker"><?= e(t('about.values_t')) ?></p>
      <h2 class="section-title"><?= e(t('about.values_heading')) ?></h2>
      <p class="section-lead"><?= e(t('about.values_lead')) ?></p>
    </div>
    <ol class="about-values-grid">
      <?php foreach ($values as $i => $value): ?>
      <li>
        <span class="about-value-num"><?= str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) ?></span>
        <span class="about-value-label"><?= e($value) ?></span>
      </li>
      <?php endforeach; ?>
    </ol>
  </div>
</section>

<section data-cms-section="domains" class="section about-domains">
  <div class="container">
    <div class="section-head">
      <p class="section-kicker"><?= e(t('about.domains_t')) ?></p>
      <h2 class="section-title"><?= e(t('about.domains_heading')) ?></h2>
      <p class="section-lead"><?= e(t('about.domains_lead')) ?></p>
    </div>

    <?php if ($timeline): ?>
    <div class="about-domain-featured">
      <?php foreach ($timeline as $i => $item): ?>
      <article class="tone-<?= e($domainTones[$i % count($domainTones)]) ?>">
        <div class="about-domain-top">
          <span class="about-domain-step"><?= e(t('about.step_label')) ?></span>
          <span class="about-domain-index"><?= str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) ?></span>
        </div>
        <h3><?= e($item['t']) ?></h3>
        <p><?= e($item['d']) ?></p>
      </article>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <?php if ($otherDomains): ?>
    <p class="about-domain-more"><?= e(t('about.domains_more')) ?></p>
    <ul class="about-domain-chips">
      <?php foreach ($otherDomains as $domain): ?>
      <li><?= e($domain) ?></li>
      <?php endforeach; ?>
    </ul>
    <?php endif; ?>
  </div>
</section>

<section data-cms-section="governance" class="section about-governance">
  <div class="container">
    <div class="about-gov-panel">
      <div class="about-gov-copy">
        <p class="section-kicker"><?= e(t('about.governance_t')) ?></p>
        <h2 class="section-title"><?= e(t('about.governance_heading')) ?></h2>
        <p><?= e(t('about.governance')) ?></p>
        <a class="btn btn-outline-brand" href="<?= e(page_url('charter')) ?>"><?= e(t('about.cta_charter')) ?></a>
      </div>
      <?php if ($poles): ?>
      <ul class="about-poles">
        <?php foreach ($poles as $i => $pole): ?>
        <li>
          <span><?= str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) ?></span>
          <strong><?= e($pole['t']) ?></strong>
          <p><?= e($pole['d']) ?></p>
        </li>
        <?php endforeach; ?>
      </ul>
      <?php endif; ?>
    </div>
  </div>
</section>

<section data-cms-section="cta" class="cta-band about-cta">
  <div class="container cta-inner">
    <div>
      <h2><?= e(member_welcome()['title'] ?? t('about.cta_title')) ?></h2>
      <p><?= e(member_welcome()['text'] ?? t('about.cta_text')) ?></p>
    </div>
    <a class="btn btn-cta btn-lg" href="<?= e(join_href()) ?>"><?= e(join_label(t('about.cta_join'))) ?></a>
  </div>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
