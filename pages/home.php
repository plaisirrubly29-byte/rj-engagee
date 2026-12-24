<?php
$currentPage = 'home';
$pageTitle = t('brand.name') . ' — ' . t('brand.slogan');
$pageDescription = t('meta.description');

$formations = [];
$totals = ['f' => 0, 'p' => 0];
$news = [];
$memberCount = 0;
try {
    // Seulement ce qui n'a pas encore commencé : la section s'appelle « Formations à venir ».
    $stmt = db()->prepare("SELECT * FROM formations WHERE status = 'published' AND (start_date IS NULL OR start_date >= ?) ORDER BY start_date IS NULL, start_date ASC LIMIT 3");
    $stmt->execute([date('Y-m-d')]);
    $formations = $stmt->fetchAll();
    $totals = db()->query("SELECT (SELECT COUNT(*) FROM formations WHERE status = 'published') f, (SELECT COUNT(*) FROM projects WHERE status = 'published') p")->fetch();
    $news = db()->query("SELECT * FROM news WHERE status = 'published' ORDER BY published_at DESC, id DESC LIMIT 3")->fetchAll();
    $memberCount = member_total();
} catch (Throwable $e) {
}
$memberLabel = $memberCount === 1 ? t('home.members_one') : t('home.members_many');

$domains = load_lang(current_lang())['about']['domains'];
$values = load_lang(current_lang())['about']['values'];
$timeline = load_lang(current_lang())['about']['domain_timeline'] ?? [];
$welcome = member_welcome();

$svg = static fn (string $name): string => '<svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . [
    'eye' => '<path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>',
    'compass' => '<circle cx="12" cy="12" r="9"/><path d="M15.5 8.5l-2 5-5 2 2-5z"/>',
    'heart' => '<path d="M12 20s-8-4.7-8-10.6A4.4 4.4 0 0112 7a4.4 4.4 0 018 2.4C20 15.3 12 20 12 20z"/>',
    'shield' => '<path d="M12 3l7 3v5c0 5-3 8.5-7 10-4-1.5-7-5-7-10V6z"/><path d="M9 12l2 2 4-4"/>',
    'people' => '<path d="M17 21v-2a4 4 0 00-4-4H6a4 4 0 00-4 4v2"/><circle cx="9.5" cy="7" r="4"/><path d="M22 21v-2a4 4 0 00-3-3.87"/><path d="M16 3.13a4 4 0 010 7.75"/>',
    'bulb' => '<path d="M9 18h6M10 21h4"/><path d="M12 3a6.5 6.5 0 00-4 11.6V15h8v-.4A6.5 6.5 0 0012 3z"/>',
    'chip' => '<rect x="6" y="6" width="12" height="12" rx="2"/><path d="M9 2v4M15 2v4M9 18v4M15 18v4M2 9h4M2 15h4M18 9h4M18 15h4"/>',
    'bolt' => '<path d="M13 2L4 14h7l-1 8 9-12h-7z"/>',
    'book' => '<path d="M4 5.5A2.5 2.5 0 016.5 3H20v15H6.5A2.5 2.5 0 004 20.5z"/><path d="M20 18v3H6.5"/>',
    'link' => '<path d="M10 14a4 4 0 005.7 0l3-3A4 4 0 0013 5.3l-1 1"/><path d="M14 10a4 4 0 00-5.7 0l-3 3A4 4 0 0011 18.7l1-1"/>',
][$name] . '</svg>';

require __DIR__ . '/../includes/header.php';
?>

<section data-cms-section="hero" class="hero-premium">
  <img
    class="hero-bg"
    src="<?= e(asset('img/hero-bg.jpg')) ?>"
    alt=""
    width="1280"
    height="720"
    fetchpriority="high"
  >
  <div class="hero-veil" aria-hidden="true"></div>
  <div class="container hero-copy">
    <p class="hero-brand"><?= e(t('brand.name')) ?></p>
    <?php $twWords = load_lang(current_lang())['home']['tw_words'] ?? []; ?>
    <h1 class="display-title"
        data-typewriter
        data-prefix="<?= e(t('home.tw_prefix')) ?>"
        data-words="<?= e(implode('|', $twWords)) ?>"
        data-full="<?= e(t('home.title')) ?>"
    ><?= e(t('home.title')) ?></h1>
    <p class="hero-lead"><?= e(t('home.lead')) ?></p>
    <p class="member-counter"<?= $memberCount ? '' : ' hidden' ?>
       data-member-counter
       data-member-url="<?= e(base_url('handlers/member_count.php')) ?>"
       data-label-one="<?= e(t('home.members_one')) ?>"
       data-label-many="<?= e(t('home.members_many')) ?>">
      <span class="member-mark" aria-hidden="true">
        <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8">
          <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/>
          <circle cx="9" cy="7" r="3"/>
          <path d="M22 21v-2a4 4 0 0 0-3-3.87"/>
          <path d="M16 3.13a4 4 0 0 1 0 7.75"/>
        </svg>
      </span>
      <span class="member-copy">
        <strong data-member-value><?= (int) $memberCount ?></strong>
        <span data-member-label><?= e($memberLabel) ?></span>
      </span>
    </p>
    <div class="hero-actions">
      <a class="btn btn-cta btn-lg" href="<?= e(join_href()) ?>"><?= e(join_label(t('home.cta_join'))) ?></a>
      <a class="btn btn-hero-ghost btn-lg" href="<?= e(page_url('about')) ?>"><?= e(t('home.cta_about')) ?></a>
    </div>
  </div>
</section>

<section data-cms-section="intro" class="overlap-row">
  <div class="container">
    <div class="row g-4 align-items-stretch">
      <div class="col-lg-5">
        <article class="panel panel-violet">
          <h2><?= e($welcome['title'] ?? t('home.join_title')) ?></h2>
          <p><?= e($welcome['text'] ?? t('home.join_text')) ?></p>
          <a class="btn btn-light btn-join-light" href="<?= e(join_href()) ?>"><?= e(join_label(t('home.join_cta'))) ?></a>
        </article>
      </div>
      <div class="col-lg-7">
        <article class="panel panel-white">
          <div class="row g-4">
            <div class="col-md-5">
              <ul class="check-list">
                <?php foreach (array_slice($values, 0, 4) as $value): ?>
                <li><?= e($value) ?></li>
                <?php endforeach; ?>
              </ul>
            </div>
            <div class="col-md-7">
              <h2><?= e(t('about.mission_t')) ?></h2>
              <p><?= e(t('about.mission')) ?></p>
              <a class="text-link" href="<?= e(page_url('about')) ?>"><?= e(t('common.learn_more')) ?> →</a>
            </div>
          </div>
        </article>
      </div>
    </div>
  </div>
</section>

<section data-cms-section="stages" class="section hm-stages">
  <div class="container">
    <div class="hm-split">
      <div class="hm-split-head">
        <p class="section-kicker"><?= e(t('about.kicker')) ?></p>
        <h2 class="section-title"><?= e(t('about.stages_title')) ?></h2>
        <p class="section-lead"><?= e(t('about.stages_lead')) ?></p>
        <a class="btn btn-cta" href="<?= e(page_url('about')) ?>"><?= e(t('common.learn_more')) ?></a>
      </div>
      <ul class="hm-rows">
        <?php foreach (['eye', 'compass', 'heart', 'shield'] as $i => $icon): ?>
        <li>
          <span class="hm-icon"><?= $svg($icon) ?></span>
          <div>
            <h3><?= e(t('about.stage' . ($i + 1) . '_t')) ?></h3>
            <p><?= e(t('about.stage' . ($i + 1) . '_d')) ?></p>
          </div>
        </li>
        <?php endforeach; ?>
      </ul>
    </div>

    <dl class="hm-stats">
      <?php foreach ([
          [count($domains), t('about.domains_t')],
          [(int) $totals['f'], t('nav.formations')],
          [(int) $totals['p'], t('nav.projects')],
          [count(CMS_LANGS), t('home.stat_langs')],
      ] as [$n, $label]): if (!$n) { continue; } ?>
      <div><dt><?= e($label) ?></dt><dd><?= $n ?></dd></div>
      <?php endforeach; ?>
    </dl>
  </div>
</section>

<section data-cms-section="pillars" class="section hm-pillars">
  <div class="container">
    <div class="hm-head">
      <p class="section-kicker"><?= e(t('brand.slogan')) ?></p>
      <h2 class="section-title" id="pillars-title"><?= e(t('home.pillars_title')) ?></h2>
      <p class="section-lead"><?= e(t('about.lead')) ?></p>
    </div>
    <ul class="hm-swipe hm-swipe--4" tabindex="0" aria-labelledby="pillars-title">
      <?php foreach (['people', 'bulb', 'chip', 'bolt'] as $i => $icon): ?>
      <li class="hm-pillar hm-pillar--<?= $i + 1 ?>">
        <span class="hm-icon"><?= $svg($icon) ?></span>
        <h3><?= e(t('home.pillar' . ($i + 1) . '_t')) ?></h3>
        <p><?= e(t('home.pillar' . ($i + 1) . '_d')) ?></p>
      </li>
      <?php endforeach; ?>
    </ul>
  </div>
</section>

<section data-cms-section="domains" class="section hm-domains">
  <div class="container">
    <div class="hm-domains-grid">
      <div class="hm-domains-photo">
        <img src="<?= e(asset('img/youth-collab.jpg')) ?>" alt="" loading="lazy" width="1200" height="800">
        <div class="hm-domains-copy">
          <h2 class="section-title"><?= e(t('about.domains_t')) ?></h2>
          <p><?= e(t('about.mission')) ?></p>
        </div>
      </div>
      <ul class="hm-domains-list">
        <?php foreach ($timeline as $i => $item): ?>
        <li>
          <span class="hm-icon"><?= $svg(['book', 'chip', 'people', 'link'][$i % 4]) ?></span>
          <h3><?= e($item['t']) ?></h3>
          <p><?= e($item['d']) ?></p>
        </li>
        <?php endforeach; ?>
      </ul>
    </div>
  </div>
</section>

<?php
$team = load_lang(current_lang())['home']['team'] ?? [];
$teamMembers = $team['members'] ?? [];
?>
<section data-cms-section="team" class="section hm-team" aria-labelledby="team-title">
  <div class="container">
    <div class="hm-team-head">
      <h2 class="section-title" id="team-title"><?= e($team['title'] ?? '') ?></h2>
      <div class="hm-team-notes">
        <?php foreach ([1, 2] as $i): ?>
        <div>
          <h3><?= e($team["highlight{$i}_t"] ?? '') ?></h3>
          <p><?= e($team["highlight{$i}_d"] ?? '') ?></p>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
    <ul class="hm-swipe hm-people" tabindex="0" aria-labelledby="team-title">
      <?php foreach ($teamMembers as $member):
        $photo = trim((string) ($member['photo'] ?? '')) ?: 'img/team-placeholder.jpg';
      ?>
      <li>
        <div class="team-photo"><img src="<?= e(media_url($photo)) ?>" alt="<?= e($member['name'] ?? '') ?>" loading="lazy"></div>
        <h3><?= e($member['name'] ?? '') ?></h3>
        <p><?= e($member['role'] ?? '') ?></p>
      </li>
      <?php endforeach; ?>
    </ul>
  </div>
</section>

<section data-cms-section="formations" class="section formations-home">
  <div class="container">
    <div class="formations-home-head">
      <div>
        <p class="section-kicker"><?= e(t('formations.kicker')) ?></p>
        <h2 class="section-title"><?= e(t('home.formations_title')) ?></h2>
        <p class="section-lead"><?= e(t('home.formations_lead')) ?></p>
      </div>
      <a class="btn btn-soft" href="<?= e(page_url('formations')) ?>"><?= e(t('home.formations_all')) ?></a>
    </div>

    <?php if (!$formations): ?>
      <div class="formations-empty">
        <p><?= e(t('formations.empty')) ?></p>
        <a class="btn btn-outline-brand" href="<?= e(page_url('contact')) ?>"><?= e(t('nav.contact')) ?></a>
      </div>
    <?php else: ?>
    <ul class="hm-swipe hm-swipe--3" tabindex="0" aria-label="<?= e(t('home.formations_title')) ?>">
      <?php foreach ($formations as $f): $url = page_url('formation', ['id' => $f['id']]); $ts = $f['start_date'] ? strtotime((string) $f['start_date']) : false; ?>
      <li class="hm-course">
        <?php if ($ts): ?>
        <time class="hm-date" datetime="<?= e(date('Y-m-d', $ts)) ?>"><strong><?= date('j', $ts) ?></strong> <span><?= e(NEWS_MONTHS[current_lang()][(int) date('n', $ts) - 1] . date(' Y', $ts)) ?></span></time>
        <?php else: ?>
        <span class="hm-date"><span><?= e(t('formations.date_soon')) ?></span></span>
        <?php endif; ?>
        <h3><a href="<?= e($url) ?>"><?= e(localized($f, 'title')) ?></a></h3>
        <p><?= e(localized($f, 'summary')) ?></p>
        <?php if ($f['location']): ?><p class="hm-place"><?= e($f['location']) ?></p><?php endif; ?>
        <a class="btn btn-cta btn-sm" href="<?= e($url) ?>#demande"><?= e(t('formations.participate')) ?></a>
      </li>
      <?php endforeach; ?>
    </ul>
    <?php endif; ?>
  </div>
</section>

<section data-cms-section="news" class="section section-soft news-home">
  <div class="container">
    <div class="news-home-head">
      <div>
        <p class="section-kicker"><?= e(t('news.kicker')) ?></p>
        <h2 class="section-title"><?= e(t('home.news_title')) ?></h2>
        <p class="section-lead"><?= e(t('home.news_lead')) ?></p>
      </div>
      <a class="btn btn-soft" href="<?= e(page_url('news')) ?>"><?= e(t('home.news_all')) ?></a>
    </div>

    <?php if (!$news): ?>
      <div class="news-empty">
        <p><?= e(t('news.empty')) ?></p>
        <a class="btn btn-outline-brand" href="<?= e(page_url('contact')) ?>"><?= e(t('nav.contact')) ?></a>
      </div>
    <?php else:
      $featured = $news[0];
      $rest = array_slice($news, 1);
      $featuredTs = !empty($featured['published_at']) ? strtotime((string) $featured['published_at']) : false;
    ?>
    <div class="news-editorial<?= $rest ? '' : ' news-editorial--solo' ?>">
      <article class="news-feature">
        <a class="news-cover" href="<?= e(page_url('article', ['id' => $featured['id']])) ?>" tabindex="-1" aria-hidden="true"><?= news_cover($featured) ?></a>
        <div class="news-feature-meta">
          <span class="news-feature-label"><?= e(t('home.news_featured')) ?></span>
          <?php if ($featuredTs): ?>
          <time datetime="<?= e(date('Y-m-d', $featuredTs)) ?>"><?= e(news_date($featured['published_at'])) ?></time>
          <?php endif; ?>
        </div>
        <h3>
          <a href="<?= e(page_url('article', ['id' => $featured['id']])) ?>"><?= e(localized($featured, 'title')) ?></a>
        </h3>
        <p><?= e(localized($featured, 'excerpt')) ?></p>
        <a class="btn btn-cta" href="<?= e(page_url('article', ['id' => $featured['id']])) ?>"><?= e(t('common.read_more')) ?></a>
      </article>

      <?php if ($rest): ?>
      <div class="news-rail" aria-label="<?= e(t('home.news_title')) ?>">
        <?php foreach ($rest as $n):
          $ts = !empty($n['published_at']) ? strtotime((string) $n['published_at']) : false;
        ?>
        <article class="news-rail-item">
          <a class="news-cover news-rail-cover" href="<?= e(page_url('article', ['id' => $n['id']])) ?>" tabindex="-1" aria-hidden="true"><?= news_cover($n) ?></a>
          <div class="news-rail-copy">
            <?php if ($ts): ?><time class="news-rail-day" datetime="<?= e(date('Y-m-d', $ts)) ?>"><?= e(news_date($n['published_at'])) ?></time><?php endif; ?>
            <h3>
              <a href="<?= e(page_url('article', ['id' => $n['id']])) ?>"><?= e(localized($n, 'title')) ?></a>
            </h3>
            <p><?= e(localized($n, 'excerpt')) ?></p>
            <a class="text-link" href="<?= e(page_url('article', ['id' => $n['id']])) ?>"><?= e(t('common.read_more')) ?> →</a>
          </div>
        </article>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
    </div>
    <div class="news-viewport">
      <div class="news-track">
      <?php for ($pass = 0; $pass < 2; $pass++): ?>
        <?php foreach ($news as $i => $n):
          $clone = $pass === 1;
          $ts = !empty($n['published_at']) ? strtotime((string) $n['published_at']) : false;
        ?>
        <article class="news-slide<?= $i === 0 ? ' news-slide--feature' : '' ?><?= $clone ? ' news-slide--clone' : '' ?>"<?= $clone ? ' aria-hidden="true" inert' : '' ?>>
          <a class="news-cover" href="<?= e(page_url('article', ['id' => $n['id']])) ?>" tabindex="-1" aria-hidden="true"><?= news_cover($n) ?></a>
          <div class="news-slide-meta">
            <?php if ($i === 0): ?>
            <span class="news-slide-label"><?= e(t('home.news_featured')) ?></span>
            <?php endif; ?>
            <?php if ($ts): ?>
            <time datetime="<?= e(date('Y-m-d', $ts)) ?>"><?= e(news_date($n['published_at'])) ?></time>
            <?php endif; ?>
          </div>
          <h3>
            <a href="<?= e(page_url('article', ['id' => $n['id']])) ?>"><?= e(localized($n, 'title')) ?></a>
          </h3>
          <p><?= e(localized($n, 'excerpt')) ?></p>
          <a class="text-link" href="<?= e(page_url('article', ['id' => $n['id']])) ?>"><?= e(t('common.read_more')) ?> →</a>
        </article>
        <?php endforeach; ?>
      <?php endfor; ?>
      </div>
    </div>
    <?php endif; ?>
  </div>
</section>

<section data-cms-section="cta" class="cta-band">
  <div class="container cta-inner">
    <div>
      <h2><?= e(t('home.join_title')) ?></h2>
      <p><?= e(t('brand.slogan')) ?></p>
    </div>
    <a class="btn btn-cta btn-lg" href="<?= e(join_href()) ?>"><?= e(join_label(t('home.join_cta'))) ?></a>
  </div>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
