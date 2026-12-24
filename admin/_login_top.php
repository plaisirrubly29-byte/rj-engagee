<?php
declare(strict_types=1);
/** @var string $loginTitle */
/** @var string $loginLead */
/** @var string $error */
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex">
  <meta name="referrer" content="same-origin">
  <title><?= e($loginTitle) ?> — RJE</title>
  <link href="<?= e(cms_font_url('outfit')) ?>" rel="stylesheet">
  <link href="<?= e(asset('vendor/bootstrap.min.css')) ?>?v=5.3.3" rel="stylesheet">
  <link href="<?= e(asset('css/admin.css')) ?>?v=<?= filemtime(__DIR__ . '/../assets/css/admin.css') ?>" rel="stylesheet">
</head>
<body class="adm-login">
  <main class="login-card">
    <img src="<?= e(asset('img/logo-rje.png')) ?>" alt="Réseau Jeunesse Engagée" height="52" class="mb-4">
    <h1 class="h4 mb-1"><?= e($loginTitle) ?></h1>
    <p class="text-secondary mb-4"><?= e($loginLead) ?></p>
    <?php if ($notice = get_flash()): ?><div class="alert alert-<?= e($notice['type']) ?>" role="status"><?= e($notice['message']) ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-danger" role="alert"><?= e($error) ?></div><?php endif; ?>
