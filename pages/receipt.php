<?php
/** Suivi d'un don et reçu imprimable, par lien personnel. */
$currentPage = 'donate';
$pageTitle = t('donate.receipt') . ' — ' . t('brand.short');
$pageNoindex = true;
header('Cache-Control: no-store, private');
$d = null;
try {
    $d = preg_match('/^[a-f0-9]{40}$/', (string) ($_GET['t'] ?? '')) ? donation_find('token', (string) $_GET['t']) : null;
} catch (Throwable $e) {}
require __DIR__ . '/../includes/header.php';
?>

<section class="page-hero receipt-page">
  <div class="container">
    <?php if (!$d): ?>
    <h1><?= e(t('donate.receipt')) ?></h1>
    <p class="lead"><?= e(t('events.link_invalid')) ?></p>
    <a class="btn btn-cta" href="<?= e(page_url('contact')) ?>"><?= e(t('nav.contact')) ?></a>
    <?php else: ?>
    <article class="receipt">
      <img src="<?= e(asset('img/logo-rje.png')) ?>" alt="<?= e(t('brand.name')) ?>">
      <h1><?= e(t($d['status'] === 'received' ? 'donate.receipt' : 'donate.my_donation')) ?></h1>
      <p><strong><?= e(t('donate.state_' . $d['status'])) ?></strong></p>
      <dl>
        <?php foreach (array_filter([
            'donate.receipt_number' => (string) $d['receipt_number'], 'formations.fields.name' => $d['full_name'],
            'donate.amount' => donation_money($d['amount'], $d['currency']), 'donate.method' => $d['method'], 'donate.reference' => (string) $d['reference'],
            'donate.received_on' => $d['received_at'] ? date('d/m/Y', (int) strtotime($d['received_at'])) : '',
        ]) as $label => $value): ?><div><dt><?= e(t($label)) ?></dt><dd><?= e($value) ?></dd></div><?php endforeach; ?>
      </dl>
      <?php if ($d['status'] === 'received'): ?>
      <p><?= e(t('donate.thanks')) ?></p>
      <p class="mb-0"><small><?= e(t('brand.name')) ?>, <?= e((string) app_config('contact.email')) ?><br><?= e(t('donate.not_tax')) ?></small></p>
      <?php endif; ?>
    </article>
    <?php if ($d['status'] === 'received'): ?><button class="btn btn-cta mt-3 receipt-print" type="button" onclick="print()"><?= e(t('donate.print')) ?></button><?php endif; ?>
    <?php endif; ?>
  </div>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
