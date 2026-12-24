<?php
$currentPage = 'unsubscribe';
$pageTitle = t('unsubscribe.title') . ' — ' . t('brand.short');
$pageNoindex = true;
$token = (string) ($_GET['t'] ?? '');
$subscriber = null;
try {
    $subscriber = newsletter_find($token);
} catch (Throwable $e) {}
$state = !$subscriber ? 'invalid' : ($subscriber['status'] === 'active' ? 'ask' : 'done');
require __DIR__ . '/../includes/header.php';
?>

<section class="page-hero">
  <div class="container">
    <h1><?= e(t('unsubscribe.title')) ?></h1>
    <p class="lead"><?= e(t('unsubscribe.' . $state)) ?></p>
    <?php if ($state === 'ask'): ?>
    <p><strong><?= e($subscriber['email']) ?></strong></p>
    <form method="post" action="<?= e(base_url('handlers/unsubscribe.php')) ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="t" value="<?= e($token) ?>">
      <button class="btn btn-cta" type="submit"><?= e(t('unsubscribe.button')) ?></button>
    </form>
    <?php elseif ($state === 'done'): ?>
    <form method="post" action="<?= e(base_url('handlers/unsubscribe.php')) ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="t" value="<?= e($token) ?>"><input type="hidden" name="again" value="1">
      <button class="btn btn-soft" type="submit"><?= e(t('unsubscribe.again')) ?></button>
    </form>
    <?php elseif ($state === 'invalid'): ?>
    <a class="btn btn-cta" href="<?= e(page_url('contact')) ?>"><?= e(t('nav.contact')) ?></a>
    <?php endif; ?>
  </div>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
