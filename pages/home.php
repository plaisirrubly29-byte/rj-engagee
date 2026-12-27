<?php
$currentPage = 'home';
$pageTitle = t('brand.name') . ' — ' . t('brand.slogan');
$pageDescription = t('meta.description');
$pageSchema = schema_organization();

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

$people = load_lang(current_lang())['home']['team']['members'] ?? [];
$poles = load_lang(current_lang())['about']['poles'];

$words = array_values(array_filter(load_lang(current_lang())['home']['tw_words'] ?? [], static fn (string $w): bool => trim(cms_plain($w)) !== ''));

// Photos du haut de page : ordre tiré au hasard à chaque visite, puis main.js les fait défiler.
$slides = [];
foreach (load_lang('fr')['home']['slides'] ?? [] as $row) {
    $path = (string) ($row['photo'] ?? '');
    $file = dirname(__DIR__) . '/' . (str_starts_with($path, 'uploads/') ? '' : 'assets/') . $path;
    if ($path === '' || !($size = @getimagesize($file))) {
        continue; // photo retirée de la médiathèque
    }
    $small = (string) preg_replace('/\.webp$/', '-m.webp', $path);
    $slides[] = [
        'src' => media_url($path),
        'small' => media_url($small !== $path && str_starts_with($path, 'img/accueil/') ? $small : $path),
        'x' => ['left' => 20, 'mid-left' => 35, 'mid-right' => 65, 'right' => 80][$row['focus'] ?? ''] ?? 50,
        'tall' => $size[1] > $size[0],
    ];
}
shuffle($slides);
if (cms_edit_mode()) {
    $slides = array_slice($slides, 0, 1); // pas de défilement pendant qu'on modifie la page
}
// Les domaines qui n'ont pas déjà leur carte.
$otherDomains = array_values(array_filter($domains, static fn (string $d): bool => !in_array(cms_plain($d), array_map(static fn (array $i): string => cms_plain($i['t']), $timeline), true)));

$svg = static fn (string $name): string => '<svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . [
    'eye' => '<path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>',
    'compass' => '<circle cx="12" cy="12" r="9"/><path d="M15.5 8.5l-2 5-5 2 2-5z"/>',
    'heart' => '<path d="M12 20s-8-4.7-8-10.6A4.4 4.4 0 0112 7a4.4 4.4 0 018 2.4C20 15.3 12 20 12 20z"/>',
    'shield' => '<path d="M12 3l7 3v5c0 5-3 8.5-7 10-4-1.5-7-5-7-10V6z"/><path d="M9 12l2 2 4-4"/>',
    'people' => '<path d="M17 21v-2a4 4 0 00-4-4H6a4 4 0 00-4 4v2"/><circle cx="9.5" cy="7" r="4"/><path d="M22 21v-2a4 4 0 00-3-3.87"/><path d="M16 3.13a4 4 0 010 7.75"/>',
    'chip' => '<rect x="6" y="6" width="12" height="12" rx="2"/><path d="M9 2v4M15 2v4M9 18v4M15 18v4M2 9h4M2 15h4M18 9h4M18 15h4"/>',
    'book' => '<path d="M4 5.5A2.5 2.5 0 016.5 3H20v15H6.5A2.5 2.5 0 004 20.5z"/><path d="M20 18v3H6.5"/>',
    'link' => '<path d="M10 14a4 4 0 005.7 0l3-3A4 4 0 0013 5.3l-1 1"/><path d="M14 10a4 4 0 00-5.7 0l-3 3A4 4 0 0011 18.7l1-1"/>',
    'pin' => '<path d="M12 21s-7-6.2-7-11.5a7 7 0 0114 0C19 14.8 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/>',
][$name] . '</svg>';

// Une scène par verbe de la devise, dessinée aux couleurs du réseau (classes .a à .e : voir .hx-scene).
$person = static fn (int $x, int $y, string $class, float $k = 1): string => '<g class="' . $class . '" transform="translate(' . $x . ' ' . $y . ') scale(' . $k . ')"><circle cy="-13" r="10"/><path d="M-18 18c0-11 8-17 18-17s18 6 18 17z"/></g>';
$scenes = [
    // S'engager : des personnes reliées entre elles
    '<path class="line" d="M110 78L44 42M110 78l66-38M110 78l-60 54M110 78l64 52"/><circle class="d" cx="110" cy="78" r="40"/>'
        . '<circle class="d" cx="44" cy="42" r="25"/><circle class="d" cx="176" cy="40" r="25"/><circle class="d" cx="50" cy="132" r="25"/><circle class="d" cx="174" cy="130" r="25"/>'
        . $person(110, 80, 'a', 1.2) . $person(44, 43, 'b', .75) . $person(176, 41, 'c', .75) . $person(50, 133, 'c', .75) . $person(174, 131, 'b', .75),
    // Apprendre : un livre ouvert d'où montent des paliers
    '<rect class="b" x="50" y="68" width="24" height="38" rx="5"/><rect class="c" x="82" y="48" width="24" height="58" rx="5"/><rect class="a" x="114" y="28" width="24" height="78" rx="5"/><rect class="b" x="146" y="8" width="24" height="98" rx="5"/>'
        . '<path class="d" d="M110 118c-18-13-48-16-88-14v44c40-2 70 1 88 14 18-13 48-16 88-14v-44c-40-2-70 1-88 14z"/><path class="line" d="M110 118v44M38 119c22 0 40 2 54 8M38 133c22 0 40 2 54 8M182 119c-22 0-40 2-54 8M182 133c-22 0-40 2-54 8"/>',
    // Innover : un écran où une idée prend forme
    '<rect class="a" x="28" y="18" width="164" height="112" rx="13"/><rect class="d" x="38" y="28" width="144" height="92" rx="6"/><path class="a" d="M92 130h36l6 22H86z"/><rect class="a" x="68" y="150" width="84" height="8" rx="4"/>'
        . '<circle class="e" cx="74" cy="66" r="20"/><path class="b" d="M74 54a13 13 0 00-7 24v4h14v-4a13 13 0 00-7-24z"/><path class="line" d="M69 88h10"/><rect class="e" x="106" y="46" width="62" height="9" rx="4.5"/><rect class="c" x="106" y="63" width="42" height="9" rx="4.5"/><path class="trace" d="M106 104l16-13 14 8 28-20"/><circle class="c" cx="164" cy="79" r="5"/>',
    // Agir : un parcours, étape par étape, jusqu'au drapeau
    '<path class="e" d="M8 158l56-70 34 40 46-84 68 114z"/><path class="trace" d="M22 150c36-2 34-32 62-34s22-26 44-30 12-28 18-42"/><circle class="b" cx="22" cy="150" r="9"/><circle class="b" cx="84" cy="116" r="9"/><circle class="b" cx="128" cy="86" r="9"/>'
        . '<path class="pole" d="M146 48V4"/><path class="c" d="M148 5h42l-11 13 11 13h-42z"/>',
];

require __DIR__ . '/../includes/header.php';
?>

<section data-cms-section="hero" class="hx-hero">
  <?php if ($slides): ?>
  <div class="hx-slides" aria-hidden="true" data-slides="<?= e(cms_json($slides)) ?>">
    <picture<?= $slides[0]['tall'] ? ' class="is-tall"' : '' ?> style="--x: <?= $slides[0]['x'] ?>%"><source media="(max-width: 991.98px)" srcset="<?= e($slides[0]['small']) ?>"><img src="<?= e($slides[0]['src']) ?>" alt="" fetchpriority="high"></picture>
  </div>
  <?php endif; ?>
  <div class="container">
    <div class="hx-hero-text">
      <p class="hx-brand"><?= e(t('brand.name')) ?></p>
      <?php if (cms_edit_mode() || !$words): // titre fixe, puis les textes de l'animation à modifier ?>
      <h1><?= e(t('home.title')) ?></h1>
      <?php if ($words): ?><p class="hx-brand mt-3"><?= e(t('home.tw_prefix')) ?> <?= implode(' / ', array_map('e', $words)) ?></p><?php endif; ?>
      <?php else: ?>
      <h1>
        <span class="tw-full"><?= e(t('home.title')) ?></span>
        <span class="tw" aria-hidden="true"><?= e(t('home.tw_prefix')) ?><span class="tw-line" data-typewriter="<?= e(cms_json($words)) ?>"><span><?= e($words[0]) ?></span></span></span>
      </h1>
      <?php endif; ?>
      <p class="hx-lead"><?= e(t('home.lead')) ?></p>
      <div class="hx-actions">
        <a class="btn btn-cta btn-lg" href="<?= e(join_href()) ?>"><?= e(join_label(t('home.cta_join'))) ?></a>
        <a class="btn btn-soft btn-lg" href="<?= e(page_url('about')) ?>"><?= e(t('home.cta_about')) ?></a>
      </div>
      <div class="hx-members"<?= $memberCount ? '' : ' hidden' ?>
           data-member-counter
           data-member-url="<?= e(base_url('handlers/member_count.php')) ?>"
           data-label-one="<?= e(t('home.members_one')) ?>"
           data-label-many="<?= e(t('home.members_many')) ?>">
        <span class="hx-faces" aria-hidden="true"><?php foreach (array_slice(array_filter($people, static fn (array $m): bool => ($m['photo'] ?? '') !== ''), 0, 4) as $m): ?><img src="<?= e(media_url($m['photo'])) ?>" alt="" width="44" height="44"><?php endforeach; ?></span>
        <span><strong data-member-value><?= (int) $memberCount ?></strong> <span data-member-label><?= e($memberLabel) ?></span></span>
      </div>
    </div>
    <div class="hx-hero-foot">
      <dl class="hx-stats">
        <?php foreach ([
            [count($domains), t('about.domains_t')],
            [(int) $totals['f'], t('nav.formations')],
            [(int) $totals['p'], t('nav.projects')],
            [count(CMS_LANGS), t('home.stat_langs')],
        ] as [$n, $label]): if (!$n) { continue; } ?>
        <div><dt><?= e($label) ?></dt><dd><?= $n ?></dd></div>
        <?php endforeach; ?>
      </dl>
      <?php if ($slides): ?>
      <p class="hx-credit">
        <?= e(t('home.photo_caption')) ?>
        <button type="button" hidden data-slides-toggle aria-label="<?= e(cms_plain(t('home.photo_pause'))) ?>" data-play="<?= e(cms_plain(t('home.photo_play'))) ?>" data-pause="<?= e(cms_plain(t('home.photo_pause'))) ?>"><svg viewBox="0 0 24 24" width="18" height="18" fill="currentColor" aria-hidden="true"><path class="on" d="M7 5h3.5v14H7zM13.5 5H17v14h-3.5z"/><path class="off" d="M8 5l11 7-11 7z"/></svg></button>
      </p>
      <?php endif; ?>
    </div>
  </div>
</section>

<section data-cms-section="intro" class="section hx-intro">
  <div class="container hx-intro-grid">
    <div>
      <p class="section-kicker"><?= e(t('about.mission_t')) ?></p>
      <h2 class="hx-statement"><?= e(t('about.mission')) ?></h2>
      <ul class="hx-chips" aria-label="<?= e(t('about.values_t')) ?>">
        <?php foreach ($values as $value): ?><li><?= e($value) ?></li><?php endforeach; ?>
      </ul>
    </div>
    <article class="hx-join">
      <h2><?= e($welcome['title'] ?? t('home.join_title')) ?></h2>
      <p><?= e($welcome['text'] ?? t('home.join_text')) ?></p>
      <a class="btn btn-light btn-join-light" href="<?= e(join_href()) ?>"><?= e(join_label(t('home.join_cta'))) ?></a>
    </article>
  </div>
</section>

<section data-cms-section="stages" class="section hx-stages">
  <div class="container">
    <div class="hx-head">
      <h2 class="section-title"><?= e(t('about.stages_title')) ?></h2>
      <p><?= e(t('about.stages_lead')) ?></p>
    </div>
    <div class="hx-stages-grid">
      <ul class="hx-rows">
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
      <div class="hx-org">
        <h3 class="hx-org-title"><?= e(t('about.governance_heading')) ?></h3>
        <?php if ($poles): ?>
        <div class="hx-org-root"><strong><?= e($poles[0]['t']) ?></strong><span><?= e($poles[0]['d']) ?></span></div>
        <?php if (count($poles) > 1): ?>
        <ul>
          <?php foreach (array_slice($poles, 1) as $pole): ?><li><strong><?= e($pole['t']) ?></strong><span><?= e($pole['d']) ?></span></li><?php endforeach; ?>
        </ul>
        <?php endif; endif; ?>
      </div>
    </div>
  </div>
</section>

<section data-cms-section="pillars" class="section hx-pillars">
  <div class="container">
    <div class="hx-head">
      <h2 class="section-title" id="pillars-title"><?= e(t('home.pillars_title')) ?></h2>
      <p><?= e(t('about.lead')) ?></p>
    </div>
    <ul class="hx-bento">
      <?php foreach ($scenes as $i => $scene): ?>
      <li class="hx-tile hx-tile--<?= $i + 1 ?>">
        <div>
          <h3><?= e(t('home.pillar' . ($i + 1) . '_t')) ?></h3>
          <p><?= e(t('home.pillar' . ($i + 1) . '_d')) ?></p>
        </div>
        <svg class="hx-scene" viewBox="0 0 220 164" aria-hidden="true"><?= $scene ?></svg>
      </li>
      <?php endforeach; ?>
    </ul>
  </div>
</section>

<section data-cms-section="domains" class="section hx-domains">
  <div class="container hx-domains-grid">
    <div class="hx-domains-photos">
      <img src="<?= e(asset('img/youth-workshop.jpg')) ?>" alt="" loading="lazy" width="1000" height="667">
      <img src="<?= e(asset('img/hero-bg.jpg')) ?>" alt="" loading="lazy" width="640" height="359">
    </div>
    <div>
      <p class="section-kicker"><?= e(t('about.domains_t')) ?></p>
      <h2 class="section-title"><?= e(t('about.domains_heading')) ?></h2>
      <ul class="hx-domains-list">
        <?php foreach ($timeline as $i => $item): ?>
        <li>
          <span class="hm-icon"><?= $svg(['book', 'chip', 'people', 'link'][$i % 4]) ?></span>
          <h3><?= e($item['t']) ?></h3>
          <p><?= e($item['d']) ?></p>
        </li>
        <?php endforeach; ?>
      </ul>
      <?php if ($otherDomains): ?>
      <h3 class="hx-more"><?= e(t('about.domains_more')) ?></h3>
      <ul class="hx-chips"><?php foreach ($otherDomains as $d): ?><li><?= e($d) ?></li><?php endforeach; ?></ul>
      <?php endif; ?>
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
    <ul class="hx-agenda">
      <?php foreach ($formations as $f): $url = page_url('formation', ['id' => $f['id']]); $ts = $f['start_date'] ? strtotime((string) $f['start_date']) : false; ?>
      <li>
        <?php if ($ts): ?>
        <time class="hx-date" datetime="<?= e(date('Y-m-d', $ts)) ?>"><strong><?= date('j', $ts) ?></strong><span><?= e(NEWS_MONTHS[current_lang()][(int) date('n', $ts) - 1] . date(' Y', $ts)) ?></span></time>
        <?php else: ?>
        <span class="hx-date"><span><?= e(t('formations.date_soon')) ?></span></span>
        <?php endif; ?>
        <div>
          <h3><a href="<?= e($url) ?>"><?= e(localized($f, 'title')) ?></a></h3>
          <p><?= e(localized($f, 'summary')) ?></p>
          <?php if ($f['location']): ?><p class="hx-place"><?= $svg('pin') ?><?= e($f['location']) ?></p><?php endif; ?>
        </div>
        <a class="btn btn-cta" href="<?= e($url) ?>#demande"><?= e(t('formations.participate')) ?></a>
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
    <?php else: ?>
    <div class="hx-news">
      <?php foreach ($news as $i => $n): $url = page_url('article', ['id' => $n['id']]); ?>
      <article class="hx-story<?= $i ? '' : ' hx-story--main' ?>">
        <a class="news-cover" href="<?= e($url) ?>" tabindex="-1" aria-hidden="true"><?= news_cover($n) ?></a>
        <div>
          <p class="hx-story-meta"><?php if (!$i): ?><span><?= e(t('home.news_featured')) ?></span><?php endif; ?><?php if ($n['published_at']): ?><time datetime="<?= e(date('Y-m-d', (int) strtotime((string) $n['published_at']))) ?>"><?= e(news_date($n['published_at'])) ?></time><?php endif; ?></p>
          <h3><a href="<?= e($url) ?>"><?= e(localized($n, 'title')) ?></a></h3>
          <p><?= e(localized($n, 'excerpt')) ?></p>
          <?php if (!$i): ?><a class="btn btn-cta" href="<?= e($url) ?>"><?= e(t('common.read_more')) ?></a><?php endif; ?>
        </div>
      </article>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>
</section>

<?php $press = load_lang(current_lang())['home']['press'] ?? []; ?>
<?php if ($press || cms_edit_mode()): ?>
<section data-cms-section="press" class="section hx-press">
  <div class="container">
    <p class="section-kicker"><?= e(t('home.press_kicker')) ?></p>
    <h2 class="section-title"><?= e(t('home.press_title')) ?></h2>
    <?php foreach ($press as $item):
        $links = [];
        foreach ([1, 2, 3] as $n) {
            if (($item["m$n"] ?? '') !== '') {
                $links[] = [$item["m$n"], cms_is_external($item["u$n"] ?? '') ? $item["u$n"] : ''];
            }
        }
        $photo = (string) ($item['photo'] ?? '');
    ?>
    <article class="hx-press-item<?= $photo === '' ? ' is-text' : '' ?>">
      <?php if ($photo !== ''): ?><div class="hx-press-photo" data-cms-list="home.press"><img src="<?= e(media_url($photo)) ?>" alt="" loading="lazy"></div><?php endif; ?>
      <div>
        <h3><?= e($item['t'] ?? '') ?></h3>
        <p class="hx-press-text"><?= e($item['d'] ?? '') ?></p>
        <?php if (array_filter(array_column($links, 1))): ?><p class="hx-press-label"><?= e(t('home.press_links')) ?></p><?php endif; ?>
        <?php if ($links): ?>
        <ul class="hx-press-links" data-cms-list="home.press">
          <?php foreach ($links as [$media, $url]): ?>
          <li><?php if ($url !== ''): ?><a class="btn btn-cta" href="<?= e($url) ?>" target="_blank" rel="noopener noreferrer"><?= e(t('home.press_read', ['media' => $media])) ?></a><?php else: ?><span><?= e($media) ?></span><?php endif; ?></li>
          <?php endforeach; ?>
        </ul>
        <?php endif; ?>
      </div>
    </article>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>

<?php $partners = cms_page_visible('partnerships'); // page masquée : on invite à adhérer ?>
<section data-cms-section="cta" class="cta-band hx-cta">
  <div class="container cta-inner">
    <div>
      <h2><?= e(t($partners ? 'partnerships.title' : 'home.join_title')) ?></h2>
      <p><?= e(t($partners ? 'partnerships.lead' : 'brand.slogan')) ?></p>
    </div>
    <a class="btn btn-cta btn-lg" href="<?= e($partners ? page_url('partnerships') : join_href()) ?>"><?= e($partners ? t('home.partner_cta') : join_label(t('home.join_cta'))) ?></a>
  </div>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
