<?php
$currentPage = 'events';
$pageTitle = t('events.my_registration') . ' — ' . t('brand.short');
$pageNoindex = true;
$token = (string) ($_GET['t'] ?? '');
$r = $ev = null;
try {
    if ($r = event_registration_find($token)) {
        $stmt = db()->prepare('SELECT * FROM events WHERE id = ?');
        $stmt->execute([$r['event_id']]);
        $ev = $stmt->fetch();
    }
} catch (Throwable $e) {}
require __DIR__ . '/../includes/header.php';
?>

<section class="page-hero">
  <div class="container">
    <h1><?= e(t('events.my_registration')) ?></h1>
    <?php if (!$r || !$ev): ?>
    <p class="lead"><?= e(t('events.link_invalid')) ?></p>
    <a class="btn btn-cta" href="<?= e(page_url('contact')) ?>"><?= e(t('nav.contact')) ?></a>
    <?php else: ?>
    <p class="lead"><?= e(localized($ev, 'title')) ?></p>
    <div class="meta-row mb-3">
      <?php foreach (array_filter([event_when($ev, true), (string) $ev['location'], $r['full_name']]) as $fact): ?><span class="meta-pill"><?= e($fact) ?></span><?php endforeach; ?>
    </div>
    <p><strong><?= e(t('events.state_' . $r['status'])) ?></strong></p>
    <?php if ($r['status'] !== 'cancelled' && !event_is_past($ev)): ?>
    <form method="post" action="<?= e(base_url('handlers/event_cancel.php')) ?>">
      <?= csrf_field() ?><input type="hidden" name="t" value="<?= e($token) ?>">
      <button class="btn btn-soft" type="submit"><?= e(t('events.cancel')) ?></button>
    </form>
    <?php endif; ?>
    <?php endif; ?>
  </div>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
