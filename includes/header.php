<?php
/** @var string $pageTitle */
/** @var string $pageDescription */
$lang = current_lang();
$pageTitle = $pageTitle ?? t('meta.title');
$pageDescription = $pageDescription ?? t('meta.description');
$flash = get_flash();
$currentPage = $currentPage ?? 'home';
$isHome = $currentPage === 'home';
?>
<!DOCTYPE html>
<html lang="<?= e($lang) ?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="description" content="<?= e($pageDescription) ?>">
  <meta name="theme-color" content="#3C1168">
  <title><?= e($pageTitle) ?></title>
  <link rel="icon" href="<?= e(asset('img/logo-rje.png')) ?>" type="image/png">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800&family=Sora:wght@600;700;800&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="<?= e(asset('css/style.css')) ?>?v=<?= filemtime(__DIR__ . '/../assets/css/style.css') ?>" rel="stylesheet">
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
          <button class="btn btn-lang dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="<?= e(t('lang.switch')) ?>">
            <?= e(strtoupper($lang)) ?>
          </button>
          <ul class="dropdown-menu dropdown-menu-end">
            <?php foreach (['fr', 'ht', 'en'] as $code): ?>
            <li><a class="dropdown-item<?= $lang === $code ? ' active' : '' ?>" href="<?= e(lang_url($code)) ?>"><?= e(t('lang.' . $code)) ?></a></li>
            <?php endforeach; ?>
          </ul>
        </div>
        <a class="btn btn-cta nav-join-desktop" href="<?= e(page_url('join')) ?>"><?= e(t('nav.join')) ?></a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav" aria-controls="mainNav" aria-expanded="false" aria-label="<?= e(t('nav.menu')) ?>">
          <span class="navbar-toggler-icon"></span>
        </button>
      </div>
      <div class="collapse navbar-collapse" id="mainNav">
        <ul class="navbar-nav mx-lg-auto align-items-lg-center">
          <?php
          $links = [
            'home' => t('nav.home'),
            'about' => t('nav.about'),
            'formations' => t('nav.formations'),
            'projects' => t('nav.projects'),
            'news' => t('nav.news'),
            'contact' => t('nav.contact'),
          ];
          foreach ($links as $slug => $label):
          ?>
          <li class="nav-item">
            <a class="nav-link<?= $currentPage === $slug ? ' active' : '' ?>" href="<?= e(page_url($slug)) ?>"><?= e($label) ?></a>
          </li>
          <?php endforeach; ?>
        </ul>
        <div class="nav-actions">
          <a class="btn btn-cta" href="<?= e(page_url('join')) ?>"><?= e(t('nav.join')) ?></a>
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
