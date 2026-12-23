<?php
$currentPage = 'home';
$pageTitle = t('brand.name') . ' — ' . t('brand.slogan');
$pageDescription = t('meta.description');

$formations = [];
$projects = [];
$news = [];
$memberCount = 0;
try {
    $formations = db()->query("SELECT * FROM formations WHERE status = 'published' ORDER BY start_date IS NULL, start_date ASC LIMIT 3")->fetchAll();
    $projects = db()->query("SELECT * FROM projects WHERE status = 'published' ORDER BY FIELD(status_label,'now','next','done'), id DESC LIMIT 3")->fetchAll();
    $news = db()->query("SELECT * FROM news WHERE status = 'published' ORDER BY published_at DESC, id DESC LIMIT 3")->fetchAll();
    $memberCount = (int) db()->query("SELECT COUNT(*) FROM membership_requests WHERE status = 'accepted'")->fetchColumn();
} catch (Throwable $e) {
}
$memberLabel = $memberCount === 1 ? t('home.members_one') : t('home.members_many');

$domains = load_lang(current_lang())['about']['domains'];
$values = load_lang(current_lang())['about']['values'];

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
    <p class="member-counter"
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
      <a class="btn btn-cta btn-lg" href="<?= e(page_url('join')) ?>"><?= e(t('home.cta_join')) ?></a>
      <a class="btn btn-hero-ghost btn-lg" href="<?= e(page_url('about')) ?>"><?= e(t('home.cta_about')) ?></a>
    </div>
  </div>
</section>

<section data-cms-section="intro" class="overlap-row">
  <div class="container">
    <div class="row g-4 align-items-stretch">
      <div class="col-lg-5">
        <article class="panel panel-violet">
          <h2><?= e(t('home.join_title')) ?></h2>
          <p><?= e(t('home.join_text')) ?></p>
          <a class="btn btn-light btn-join-light" href="<?= e(page_url('join')) ?>"><?= e(t('home.join_cta')) ?></a>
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

<section data-cms-section="stages" class="section about-stages">
  <div class="container">
    <div class="about-stages-head">
      <div class="about-stages-intro">
        <p class="section-kicker"><?= e(t('about.kicker')) ?></p>
        <h2 class="section-title"><?= e(t('about.stages_title')) ?></h2>
        <p class="section-lead"><?= e(t('about.stages_lead')) ?></p>
      </div>
      <a class="btn btn-soft about-stages-cta" href="<?= e(page_url('about')) ?>"><?= e(t('common.learn_more')) ?></a>
    </div>

    <ol class="stages-rail" aria-label="<?= e(t('about.stages_title')) ?>">
      <?php
      $stages = [
        ['01', t('about.stage1_t'), t('about.stage1_d')],
        ['02', t('about.stage2_t'), t('about.stage2_d')],
        ['03', t('about.stage3_t'), t('about.stage3_d')],
        ['04', t('about.stage4_t'), t('about.stage4_d')],
      ];
      foreach ($stages as $i => [$num, $label, $desc]):
      ?>
      <li class="stage-card">
        <div class="stage-card-top">
          <span class="stage-num"><?= e($num) ?></span>
          <?php if ($i < count($stages) - 1): ?>
          <span class="stage-line" aria-hidden="true"></span>
          <?php endif; ?>
        </div>
        <h3 class="stage-label"><?= e($label) ?></h3>
        <p class="stage-desc"><?= e($desc) ?></p>
      </li>
      <?php endforeach; ?>
    </ol>

    <div class="stats-row mt-5">
      <div><strong>3</strong><span>FR · HT · EN</span></div>
      <div><strong><?= count($formations) ?: '—' ?></strong><span><?= e(t('nav.formations')) ?></span></div>
      <div><strong><?= count($projects) ?: '—' ?></strong><span><?= e(t('nav.projects')) ?></span></div>
      <div><strong>8</strong><span><?= e(t('about.domains_t')) ?></span></div>
    </div>
  </div>
</section>

<section data-cms-section="pillars" class="section pillars-section">
  <div class="container">
    <div class="text-center services-head">
      <p class="section-kicker"><?= e(t('brand.slogan')) ?></p>
      <h2 class="section-title" id="pillars-title"><?= e(t('home.pillars_title')) ?></h2>
      <p class="section-lead mx-auto"><?= e(t('about.lead')) ?></p>
    </div>
    <div class="pillars-viewport" tabindex="0" role="region" aria-labelledby="pillars-title">
      <div class="pillars-track">
      <?php
      $pillars = [
        ['01', t('home.pillar1_t'), t('home.pillar1_d'), 'gold', 'engage'],
        ['02', t('home.pillar2_t'), t('home.pillar2_d'), 'apricot', 'learn'],
        ['03', t('home.pillar3_t'), t('home.pillar3_d'), 'violet', 'innovate'],
        ['04', t('home.pillar4_t'), t('home.pillar4_d'), 'teal', 'act'],
      ];
      for ($pass = 0; $pass < 2; $pass++):
      foreach ($pillars as [$num, $title, $desc, $tone, $icon]):
        $clone = $pass === 1;
      ?>
      <div class="pillars-item<?= $clone ? ' pillars-item--clone' : '' ?>"<?= $clone ? ' aria-hidden="true" inert' : '' ?>>
        <article class="info-card tone-<?= e($tone) ?>">
          <div class="info-card-shell">
            <div class="info-card-body">
              <span class="info-num"><?= e($num) ?></span>
              <h3><?= e($title) ?></h3>
              <p><?= e($desc) ?></p>
            </div>
            <div class="info-icon" aria-hidden="true">
              <?php if ($icon === 'engage'): ?>
              <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
              <?php elseif ($icon === 'learn'): ?>
              <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 18h6"/><path d="M10 22h4"/><path d="M12 2a7 7 0 0 0-4 12.7V17h8v-2.3A7 7 0 0 0 12 2z"/></svg>
              <?php elseif ($icon === 'innovate'): ?>
              <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="3"/><path d="M12 1v2M12 21v2M4.2 4.2l1.4 1.4M18.4 18.4l1.4 1.4M1 12h2M21 12h2M4.2 19.8l1.4-1.4M18.4 5.6l1.4-1.4"/></svg>
              <?php else: ?>
              <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2"><path d="M13 2L3 14h9l-1 8 10-12h-9l1-8z"/></svg>
              <?php endif; ?>
            </div>
          </div>
        </article>
      </div>
      <?php endforeach; ?>
      <?php endfor; ?>
      </div>
    </div>
  </div>
</section>

<section data-cms-section="domains" class="section domains-section">
  <div class="container">
    <div class="text-center services-head">
      <p class="section-kicker"><?= e(t('about.domains_t')) ?></p>
      <h2 class="section-title"><?= e(t('about.domains_t')) ?></h2>
      <p class="section-lead mx-auto"><?= e(t('about.mission')) ?></p>
    </div>

    <?php
    $timeline = load_lang(current_lang())['about']['domain_timeline'] ?? [];
    $tones = ['teal', 'blue', 'slate', 'navy'];
    $icons = ['bulb', 'cycle', 'handshake', 'target'];
    ?>
    <div class="domain-timeline" aria-label="<?= e(t('about.domains_t')) ?>">
      <div class="timeline-path" aria-hidden="true"></div>
      <?php foreach ($timeline as $i => $item):
        $side = $i % 2 === 0 ? 'left' : 'right';
        $tone = $tones[$i % count($tones)];
        $icon = $icons[$i % count($icons)];
        $num = str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT);
      ?>
      <div class="timeline-row side-<?= e($side) ?> tone-<?= e($tone) ?>">
        <div class="timeline-step-label">
          <span><?= e(t('about.step_label')) ?></span>
          <strong><?= e($num) ?></strong>
        </div>
        <div class="timeline-node" aria-hidden="true"><span></span></div>
        <article class="timeline-pill">
          <div class="timeline-icon" aria-hidden="true">
            <?php if ($icon === 'bulb'): ?>
            <svg viewBox="0 0 24 24" width="28" height="28" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M9 18h6"/><path d="M10 22h4"/><path d="M12 2a7 7 0 0 0-4 12.7V17h8v-2.3A7 7 0 0 0 12 2z"/></svg>
            <?php elseif ($icon === 'cycle'): ?>
            <svg viewBox="0 0 24 24" width="28" height="28" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M21 12a9 9 0 1 1-3-6.7"/><path d="M21 3v6h-6"/><circle cx="12" cy="12" r="3"/></svg>
            <?php elseif ($icon === 'handshake'): ?>
            <svg viewBox="0 0 24 24" width="28" height="28" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M17 11l2.5 2.5a2.1 2.1 0 0 1 0 3L16 20"/><path d="M7 11 4.5 13.5a2.1 2.1 0 0 0 0 3L8 20"/><path d="M12 12 8.5 8.5a2.5 2.5 0 0 1 3.5-3.5L14 7"/><path d="M12 12l3.5-3.5a2.5 2.5 0 0 1 3.5 3.5L17 14"/><path d="M8 14h8"/></svg>
            <?php else: ?>
            <svg viewBox="0 0 24 24" width="28" height="28" fill="none" stroke="currentColor" stroke-width="1.7"><circle cx="12" cy="12" r="8"/><circle cx="12" cy="12" r="4"/><circle cx="12" cy="12" r="1.5" fill="currentColor"/><path d="M12 2v2M12 20v2M2 12h2M20 12h2"/></svg>
            <?php endif; ?>
          </div>
          <div class="timeline-copy">
            <h3><?= e($item['t']) ?></h3>
            <p><?= e($item['d']) ?></p>
          </div>
        </article>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<?php
$team = load_lang(current_lang())['home']['team'] ?? [];
$teamMembers = $team['members'] ?? [];
$teamFb = (string) app_config('social.facebook', '');
$teamX = (string) app_config('social.x', '');
$teamMail = (string) app_config('contact.email');
$teamFallback = page_url('contact');
?>
<section data-cms-section="team" class="section team-home" aria-labelledby="team-title">
  <div class="container">
    <div class="team-head">
      <div class="team-badge">
        <h2 id="team-title"><?= e($team['title'] ?? '') ?></h2>
        <div class="team-stars" aria-hidden="true">
          <?php for ($star = 0; $star < 5; $star++): ?>
          <svg viewBox="0 0 20 20" width="16" height="16"><path fill="#FBB62D" d="M10 1.6 12.5 7l5.8.7-4.3 3.9 1.2 5.6L10 14.4 4.8 17.2l1.2-5.6L1.7 7.7 7.5 7z"/></svg>
          <?php endfor; ?>
        </div>
      </div>
      <div class="team-highlights">
        <article class="team-highlight">
          <span class="team-diamond" aria-hidden="true">
            <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="3"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
          </span>
          <div>
            <h3><?= e($team['highlight1_t'] ?? '') ?></h3>
            <p><?= e($team['highlight1_d'] ?? '') ?></p>
          </div>
        </article>
        <span class="team-split" aria-hidden="true"></span>
        <article class="team-highlight">
          <div>
            <h3><?= e($team['highlight2_t'] ?? '') ?></h3>
            <p><?= e($team['highlight2_d'] ?? '') ?></p>
          </div>
        </article>
      </div>
    </div>

    <div class="team-grid">
      <div class="team-track">
      <?php for ($pass = 0; $pass < 2; $pass++): ?>
      <?php foreach ($teamMembers as $i => $member):
        $tone = ($i % 4) + 1;
        $clone = $pass === 1;
        $photo = trim((string) ($member['photo'] ?? ''));
        if ($photo === '') {
            $photo = 'img/team-placeholder.jpg';
        }
      ?>
      <article class="team-card tone-<?= $tone ?><?= $clone ? ' team-card--clone' : '' ?>"<?= $clone ? ' aria-hidden="true" inert' : '' ?>>
        <div class="team-photo-wrap">
          <div class="team-photo">
            <img src="<?= e(media_url($photo)) ?>" alt="<?= $clone ? '' : e($member['name'] ?? '') ?>">
          </div>
        </div>
        <div class="team-card-body">
        <h3><?= e($member['name'] ?? '') ?></h3>
        <p><?= e($member['role'] ?? '') ?></p>
        <div class="team-social">
          <a href="<?= e($teamFb !== '' ? $teamFb : $teamFallback) ?>"<?= $teamFb !== '' ? ' target="_blank" rel="noopener noreferrer"' : '' ?> aria-label="Facebook">
            <svg viewBox="0 0 24 24" width="15" height="15" fill="currentColor" aria-hidden="true"><path d="M14 9h3V6h-3c-1.7 0-3 1.3-3 3v2H8v3h3v7h3v-7h3l1-3h-4V9c0-.6.4-1 1-1z"/></svg>
          </a>
          <a href="<?= e($teamX !== '' ? $teamX : $teamFallback) ?>"<?= $teamX !== '' ? ' target="_blank" rel="noopener noreferrer"' : '' ?> aria-label="X">
            <svg viewBox="0 0 24 24" width="14" height="14" fill="currentColor" aria-hidden="true"><path d="M18.9 3H21l-6.6 7.5L22 21h-6.2l-4.9-6.4L5.4 21H3.3l7-8L2 3h6.3l4.4 5.8L18.9 3zm-1.1 16.2h1.7L7.3 4.7H5.5l12.3 14.5z"/></svg>
          </a>
          <a href="<?= e($teamMail !== '' ? 'mailto:' . $teamMail : $teamFallback) ?>" aria-label="E-mail">
            <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 7 9-7"/></svg>
          </a>
        </div>
        </div>
      </article>
      <?php endforeach; ?>
      <?php endfor; ?>
      </div>
    </div>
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
    <div class="formations-grid">
      <div class="formations-track">
      <?php for ($pass = 0; $pass < 2; $pass++): ?>
      <?php foreach ($formations as $i => $f):
        $tone = ['violet', 'gold', 'apricot'][$i % 3];
        $hasDate = !empty($f['start_date']);
        $ts = $hasDate ? strtotime((string) $f['start_date']) : false;
        $clone = $pass === 1;
      ?>
      <article class="formation-card tone-<?= e($tone) ?><?= $clone ? ' formation-card--clone' : '' ?>"<?= $clone ? ' aria-hidden="true" inert' : '' ?>>
        <div class="formation-card-top">
          <span class="formation-index"><?= str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) ?></span>
          <?php if ($ts): ?>
          <time class="formation-date" datetime="<?= e(date('Y-m-d', $ts)) ?>">
            <strong><?= e(date('d', $ts)) ?></strong>
            <span><?= e(date('M Y', $ts)) ?></span>
          </time>
          <?php else: ?>
          <span class="formation-date formation-date--soon">
            <strong>—</strong>
            <span><?= e(t('common.status_next')) ?></span>
          </span>
          <?php endif; ?>
        </div>
        <h3>
          <a href="<?= e(page_url('formation', ['id' => $f['id']])) ?>"><?= e(localized($f, 'title')) ?></a>
        </h3>
        <p><?= e(localized($f, 'summary')) ?></p>
        <?php if ($f['location']): ?>
        <p class="formation-place"><?= e($f['location']) ?></p>
        <?php endif; ?>
        <div class="formation-card-actions">
          <a class="text-link" href="<?= e(page_url('formation', ['id' => $f['id']])) ?>"><?= e(t('common.read_more')) ?> →</a>
          <a class="btn btn-cta btn-sm" href="<?= e(page_url('formation', ['id' => $f['id']])) ?>#demande"><?= e(t('formations.participate')) ?></a>
        </div>
      </article>
      <?php endforeach; ?>
      <?php endfor; ?>
      </div>
    </div>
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
        <?php if (!empty($featured['cover_image'])): ?>
        <a class="news-cover" href="<?= e(page_url('article', ['id' => $featured['id']])) ?>" tabindex="-1" aria-hidden="true"><img src="<?= e(media_url((string) $featured['cover_image'])) ?>" alt="" loading="lazy"></a>
        <?php endif; ?>
        <div class="news-feature-meta">
          <span class="news-feature-label"><?= e(t('home.news_featured')) ?></span>
          <?php if ($featuredTs): ?>
          <time datetime="<?= e(date('Y-m-d', $featuredTs)) ?>"><?= e(date('d/m/Y', $featuredTs)) ?></time>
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
          <?php if ($ts): ?>
          <time class="news-rail-date" datetime="<?= e(date('Y-m-d', $ts)) ?>">
            <strong><?= e(date('d', $ts)) ?></strong>
            <span><?= e(date('M', $ts)) ?></span>
          </time>
          <?php else: ?>
          <span class="news-rail-date" aria-hidden="true">
            <strong>·</strong>
            <span>—</span>
          </span>
          <?php endif; ?>
          <div class="news-rail-copy">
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
          <?php if (!empty($n['cover_image'])): ?>
          <a class="news-cover" href="<?= e(page_url('article', ['id' => $n['id']])) ?>" tabindex="-1" aria-hidden="true"><img src="<?= e(media_url((string) $n['cover_image'])) ?>" alt="" loading="lazy"></a>
          <?php endif; ?>
          <div class="news-slide-meta">
            <?php if ($i === 0): ?>
            <span class="news-slide-label"><?= e(t('home.news_featured')) ?></span>
            <?php endif; ?>
            <?php if ($ts): ?>
            <time datetime="<?= e(date('Y-m-d', $ts)) ?>"><?= e(date('d/m/Y', $ts)) ?></time>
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
    <a class="btn btn-cta btn-lg" href="<?= e(page_url('join')) ?>"><?= e(t('home.join_cta')) ?></a>
  </div>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
