<?php
/** @var string $pageTitle */
/** @var string $pageDescription */
$lang = current_lang();
$pageTitle = $pageTitle ?? t('meta.title');
if (($pageDescription ?? '') === '') {
    $lead = in_array($cmsRoute ?? '', ['about', 'charter', 'formations', 'events', 'projects', 'news', 'join', 'partnerships', 'contact', 'privacy', 'member', 'press'], true) ? t($cmsRoute . '.lead') : '';
    $pageDescription = $lead !== '' && $lead !== $cmsRoute . '.lead' ? $lead : t('meta.description');
}
// Titre et description personnalisés (Admin → Pages).
$cmsMeta = cms_page($cmsRoute ?? '');
if ($cmsMeta && $cmsMeta['is_system'] && !in_array($cmsMeta['slug'], ['article', 'formation', 'event'], true) && cms_row_text($cmsMeta, 'title') !== '') {
    $pageTitle = cms_row_text($cmsMeta, 'title') . ' — ' . t('brand.short');
}
if ($cmsMeta && cms_row_text($cmsMeta, 'description') !== '') {
    $pageDescription = cms_row_text($cmsMeta, 'description');
}
$theme = cms_theme();
$themeCss = cms_theme_css($theme);
$flash = cms_edit_mode() ? null : get_flash();
$currentPage = $currentPage ?? 'home';
$isHome = $currentPage === 'home';
?>
<!DOCTYPE html>
<html lang="<?= e($lang) ?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="description" content="<?= e($pageDescription) ?>">
  <meta name="theme-color" content="<?= e($theme['primary']) ?>">
  <title><?= e($pageTitle) ?></title>
  <?php if (!empty($pageNoindex) || http_response_code() === 404): ?>
  <meta name="robots" content="noindex">
  <?php else:
    $seoQuery = ['page' => $cmsRoute ?? $currentPage] + (isset($_GET['id']) ? ['id' => (int) $_GET['id']] : []) + ($seoParams ?? []);
    $seoUrl = static fn (string $l): string => share_url(page_url($seoQuery['page'], array_diff_key($seoQuery, ['page' => 1]) + ['lang' => $l]));
  ?>
  <link rel="canonical" href="<?= e($seoUrl($lang)) ?>">
  <?php foreach (CMS_LANGS as $l): ?>
  <link rel="alternate" hreflang="<?= $l ?>" href="<?= e($seoUrl($l)) ?>">
  <?php endforeach; ?>
  <meta property="og:url" content="<?= e($seoUrl($lang)) ?>">
  <?php endif; ?>
  <meta property="og:title" content="<?= e($pageTitle) ?>">
  <meta property="og:description" content="<?= e($pageDescription) ?>">
  <meta property="og:site_name" content="<?= e(t('brand.name')) ?>">
  <meta property="og:type" content="<?= empty($pageImage) ? 'website' : 'article' ?>">
  <meta property="og:image" content="<?= e(share_url(!empty($pageImage) ? $pageImage : asset('img/partage-rje.jpg'))) ?>">
  <meta name="twitter:card" content="summary_large_image">
  <link rel="icon" href="<?= e(asset('img/logo-rje.png')) ?>" type="image/png">
  <link href="<?= e(cms_font_url($theme['font'])) ?>" rel="stylesheet">
  <link href="<?= e(asset('vendor/bootstrap.min.css')) ?>?v=5.3.3" rel="stylesheet">
  <link href="<?= e(asset('css/style.css')) ?>?v=<?= filemtime(__DIR__ . '/../assets/css/style.css') ?>" rel="stylesheet">
  <link href="<?= e(asset('css/blocks.css')) ?>?v=<?= filemtime(__DIR__ . '/../assets/css/blocks.css') ?>" rel="stylesheet">
  <?php if (!empty($pageSchema) && !cms_edit_mode()): ?>
  <script type="application/ld+json" nonce="<?= e(csp_nonce()) ?>"><?= json_encode(['@context' => 'https://schema.org'] + $pageSchema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_INVALID_UTF8_SUBSTITUTE) ?></script>
  <?php endif; ?>
  <?php if ($themeCss !== ''): ?><style id="cms-theme"><?= $themeCss ?></style><?php endif; ?>
</head>
<body class="<?= $isHome ? 'page-home' : 'page-inner' ?>">
<a class="visually-hidden-focusable skip-link" href="#main"><?= e(t('nav.skip')) ?></a>

<header class="site-header">
  <div class="container">
    <nav class="pill-nav navbar navbar-expand-lg">
      <a class="navbar-brand brand" href="<?= e(page_url('home')) ?>">
        <img src="<?= e(asset('img/logo-rje.png')) ?>" alt="<?= e(t('brand.name')) ?>" class="brand-logo" width="168" height="54">
      </a>
      <div class="nav-tools">
        <div class="dropdown">
          <button class="btn btn-lang dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="<?= e(strtoupper($lang)) ?> — <?= e(t('lang.switch')) ?>">
            <?= e(strtoupper($lang)) ?>
          </button>
          <ul class="dropdown-menu dropdown-menu-end">
            <?php foreach (['fr', 'ht', 'en'] as $code): ?>
            <li><a class="dropdown-item<?= $lang === $code ? ' active' : '' ?>" href="<?= e(lang_url($code)) ?>"><?= e(t('lang.' . $code)) ?></a></li>
            <?php endforeach; ?>
          </ul>
        </div>
        <a class="btn btn-lang nav-member<?= $currentPage === 'member' ? ' active' : '' ?>" href="<?= e(page_url('member')) ?>" title="<?= e(t('member.title')) ?>" aria-label="<?= e(t('member.title')) ?>"><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21c1-4.5 4-6.5 8-6.5s7 2 8 6.5"/></svg></a>
        <?php if (!member_user()): ?><a class="btn btn-cta nav-join-desktop" href="<?= e(page_url('join')) ?>"><?= e(t('nav.join')) ?></a><?php endif; ?>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav" aria-controls="mainNav" aria-expanded="false" aria-label="<?= e(t('nav.menu')) ?>">
          <span class="navbar-toggler-icon"></span>
        </button>
      </div>
      <div class="collapse navbar-collapse" id="mainNav">
        <ul class="navbar-nav mx-lg-auto align-items-lg-center">
          <?php
          // Au-delà de huit liens, la barre déborderait : la suite se range sous « Plus ».
          $menuItems = cms_menu('header');
          if (count($menuItems) > 8) {
              $more = [];
              foreach (array_splice($menuItems, 7) as $extra) {
                  array_push($more, ...($extra['href'] === '#' ? $extra['children'] : [$extra, ...$extra['children']]));
              }
              $menuItems[] = ['label' => t('nav.more'), 'href' => '#', 'slug' => '', 'external' => false, 'children' => $more];
          }
          foreach ($menuItems as $item):
            $active = $item['slug'] !== '' && $currentPage === $item['slug'];
            $target = static fn (array $i): string => $i['external'] ? ' target="_blank" rel="noopener noreferrer"' : '';
          ?>
          <?php if ($item['children']): ?>
          <li class="nav-item dropdown">
            <a class="nav-link dropdown-toggle<?= $active ? ' active' : '' ?>" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false"><?= e($item['label']) ?></a>
            <ul class="dropdown-menu">
              <?php if ($item['href'] !== '#'): ?>
              <li><a class="dropdown-item" href="<?= e($item['href']) ?>"<?= $target($item) ?>><?= e($item['label']) ?></a></li>
              <?php endif; ?>
              <?php foreach ($item['children'] as $child): ?>
              <li><a class="dropdown-item<?= $child['slug'] !== '' && $currentPage === $child['slug'] ? ' active' : '' ?>" href="<?= e($child['href']) ?>"<?= $target($child) ?>><?= e($child['label']) ?></a></li>
              <?php endforeach; ?>
            </ul>
          </li>
          <?php else: ?>
          <li class="nav-item">
            <a class="nav-link<?= $active ? ' active' : '' ?>" href="<?= e($item['href']) ?>"<?= $target($item) ?>><?= e($item['label']) ?></a>
          </li>
          <?php endif; ?>
          <?php endforeach; ?>
        </ul>
        <div class="nav-actions">
          <?php if (!member_user()): ?><a class="btn btn-cta" href="<?= e(page_url('join')) ?>"><?= e(t('nav.join')) ?></a><?php endif; ?>
        </div>
      </div>
    </nav>
  </div>
</header>

<?php if ($flash): ?>
<div class="container mt-3">
  <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show shadow-sm" role="alert">
    <?= e($flash['message']) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
  </div>
</div>
<?php endif; ?>

<main id="main">
