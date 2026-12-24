<?php
$currentPage = 'donate';
$pageTitle = t('donate.title') . ' — ' . t('brand.short');
$pageDescription = t('donate.lead');
$methods = donation_methods();
$m = member_user();
$old = $_SESSION['donation_old'] ?? [];
unset($_SESSION['donation_old']);
$val = static fn (string $k, string $default = ''): string => e((string) ($old[$k] ?? $default));
require __DIR__ . '/../includes/header.php';
?>

<section data-cms-section="hero" class="page-hero">
  <div class="container">
    <p class="eyebrow"><?= e(t('donate.kicker')) ?></p>
    <h1><?= e(t('donate.title')) ?></h1>
    <p class="lead"><?= e(t('donate.lead')) ?></p>
  </div>
</section>

<section data-cms-section="form" class="section pt-0">
  <div class="container">
    <?php if (!$methods): ?>
    <div class="member-item"><p><?= e(t('donate.closed')) ?></p><a class="btn btn-cta" href="<?= e(page_url('contact')) ?>"><?= e(t('nav.contact')) ?></a></div>
    <?php else: ?>
    <div class="donate-layout">
      <div>
        <h2><?= e(t('donate.step1')) ?></h2>
        <?php foreach ($methods as $i => $method): ?>
        <article class="donate-method">
          <div>
            <h3><?= e(donation_text($method['name'])) ?></h3>
            <?php if ($method['holder'] !== ''): ?><p class="mb-1"><small><?= e(t('donate.holder')) ?></small> <?= e($method['holder']) ?></p><?php endif; ?>
            <?php if ($method['number'] !== ''): ?><p class="donate-number"><strong id="dn-<?= $i ?>"><?= e($method['number']) ?></strong> <button class="btn btn-soft btn-sm" type="button" data-copy="dn-<?= $i ?>" hidden><?= e(t('donate.copy')) ?></button></p><?php endif; ?>
            <?php if (($details = donation_text($method['details'])) !== ''): ?><p class="mb-1"><?= nl2br(e($details)) ?></p><?php endif; ?>
            <?php if ($method['link'] !== ''): ?><p class="mb-0"><a class="btn btn-cta btn-sm" href="<?= e(cms_href($method['link'])) ?>" target="_blank" rel="noopener noreferrer"><?= e(str_replace(':name', donation_text($method['name']), t('donate.pay_with'))) ?></a></p><?php endif; ?>
          </div>
          <?php if ($method['qr'] !== ''): ?><img src="<?= e(media_url($method['qr'])) ?>" alt="<?= e('QR ' . donation_text($method['name'])) ?>" width="130" height="130"><?php endif; ?>
        </article>
        <?php endforeach; ?>
        <p><small><?= e(t('donate.safety')) ?></small></p>
      </div>
      <aside id="declarer" class="fd-form-card">
        <div class="fd-form-head"><h2><?= e(t('donate.step2')) ?></h2><p><?= e(t('donate.step2_lead')) ?></p></div>
        <form class="needs-validation fd-form" method="post" action="<?= e(base_url('handlers/donation.php')) ?>" novalidate>
          <?= csrf_field() ?>
          <div class="honeypot" aria-hidden="true"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
          <div class="fd-form-grid">
            <div class="fd-field"><label class="form-label" for="dn-amount"><?= e(t('donate.amount')) ?> *</label><input id="dn-amount" name="amount" class="form-control" required inputmode="decimal" maxlength="14" value="<?= $val('amount') ?>"></div>
            <div class="fd-field"><label class="form-label" for="dn-currency"><?= e(t('donate.currency')) ?> *</label><select id="dn-currency" name="currency" class="form-select"><?php foreach (DONATION_CURRENCIES as $code => $_): ?><option<?= ($old['currency'] ?? 'HTG') === $code ? ' selected' : '' ?>><?= $code ?></option><?php endforeach; ?></select></div>
            <div class="fd-field fd-field--full"><label class="form-label" for="dn-method"><?= e(t('donate.method')) ?> *</label><select id="dn-method" name="method" class="form-select" required><?php if (count($methods) > 1): ?><option value=""><?= e(t('donate.choose')) ?></option><?php endif; ?><?php foreach ($methods as $method): ?><option value="<?= e($method['name']['fr']) ?>"<?= ($old['method'] ?? '') === $method['name']['fr'] ? ' selected' : '' ?>><?= e(donation_text($method['name'])) ?></option><?php endforeach; ?></select></div>
            <div class="fd-field fd-field--full"><label class="form-label" for="dn-ref"><?= e(t('donate.reference')) ?></label><input id="dn-ref" name="reference" class="form-control" maxlength="120" aria-describedby="dn-ref-h" value="<?= $val('reference') ?>"><small id="dn-ref-h"><?= e(t('donate.reference_help')) ?></small></div>
            <div class="fd-field fd-field--full"><label class="form-label" for="dn-name"><?= e(t('formations.fields.name')) ?> *</label><input id="dn-name" name="full_name" class="form-control" required maxlength="160" autocomplete="name" value="<?= $val('full_name', $m ? $m['first_name'] . ' ' . $m['last_name'] : '') ?>"></div>
            <div class="fd-field fd-field--full"><label class="form-label" for="dn-email"><?= e(t('formations.fields.email')) ?> *</label><input id="dn-email" type="email" name="email" class="form-control" required maxlength="190" autocomplete="email" value="<?= $val('email', (string) ($m['email'] ?? '')) ?>"></div>
            <div class="fd-field fd-field--full"><label class="form-label" for="dn-phone"><?= e(t('formations.fields.phone')) ?></label><input id="dn-phone" type="tel" name="phone" class="form-control" maxlength="40" autocomplete="tel" value="<?= $val('phone') ?>"></div>
            <div class="fd-field fd-field--full"><label class="form-label" for="dn-msg"><?= e(t('donate.message')) ?></label><textarea id="dn-msg" name="message" class="form-control" rows="2" maxlength="1000"><?= $val('message') ?></textarea></div>
          </div>
          <button type="submit" class="btn btn-cta btn-lg w-100"><?= e(t('donate.submit')) ?></button>
          <p class="fd-form-note"><?= e(t('donate.note')) ?> <a href="<?= e(page_url('privacy')) ?>"><?= e(t('nav.privacy')) ?></a></p>
        </form>
      </aside>
    </div>
    <script nonce="<?= csp_nonce() ?>">
    if (navigator.clipboard) document.querySelectorAll('[data-copy]').forEach((b) => {
      const label = b.textContent; b.hidden = false;
      b.addEventListener('click', () => navigator.clipboard.writeText(document.getElementById(b.dataset.copy).textContent).then(() => { b.textContent = <?= json_encode(t('donate.copied'), JSON_HEX_TAG | JSON_UNESCAPED_UNICODE) ?>; setTimeout(() => { b.textContent = label; }, 2000); }).catch(() => {}));
    });
    </script>
    <?php endif; ?>
  </div>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
