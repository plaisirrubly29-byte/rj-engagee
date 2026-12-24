<?php
$currentPage = 'partnerships';
$pageTitle = t('partnerships.title') . ' — ' . t('brand.short');
$dict = load_lang(current_lang());
require __DIR__ . '/../includes/header.php';
?>

<section data-cms-section="hero" class="intake-hero">
  <div class="container">
    <p class="eyebrow"><span class="eyebrow-dot" aria-hidden="true"></span><?= e(t('partnerships.kicker')) ?></p>
    <h1><?= e(t('partnerships.title')) ?></h1>
    <p class="lead"><?= e(t('partnerships.lead')) ?></p>
  </div>
</section>

<section data-cms-section="form" class="section intake intake--form-first">
  <div class="container intake-grid">
    <aside class="intake-rail">
      <h2><?= e(t('partnerships.process')) ?></h2>
      <ol class="intake-steps">
        <?php foreach ($dict['partnerships']['steps'] as $i => $step): ?>
        <li><span><?= str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) ?></span><p><?= e($step) ?></p></li>
        <?php endforeach; ?>
      </ol>
      <div class="intake-links">
        <a href="<?= e(page_url('about')) ?>"><?= e(t('nav.about')) ?> →</a>
        <a href="<?= e(page_url('privacy')) ?>"><?= e(t('privacy.title')) ?> →</a>
      </div>
    </aside>

    <div class="intake-sheet">
      <h2><?= e(t('partnerships.form_title')) ?></h2>
      <form class="needs-validation" method="post" action="<?= e(base_url('handlers/partnership.php')) ?>" novalidate>
        <?= csrf_field() ?>
        <div class="honeypot" aria-hidden="true">
          <label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label>
        </div>
        <div class="row g-3">
        <div class="col-md-6">
          <label class="form-label" for="pa-organization"><?= e(t('partnerships.fields.organization')) ?> *</label>
          <input type="text" id="pa-organization" name="organization" class="form-control" required maxlength="190" autocomplete="organization">
        </div>
        <div class="col-md-6">
          <label class="form-label" for="pa-contact"><?= e(t('partnerships.fields.contact')) ?> *</label>
          <input type="text" id="pa-contact" name="contact_name" class="form-control" required maxlength="160" autocomplete="name">
        </div>
          <div class="col-md-6">
            <label class="form-label" for="pa-email"><?= e(t('partnerships.fields.email')) ?> *</label>
            <input type="email" id="pa-email" name="email" class="form-control" required maxlength="190" autocomplete="email">
          </div>
          <div class="col-md-6">
            <label class="form-label" for="pa-phone"><?= e(t('partnerships.fields.phone')) ?></label>
            <input type="tel" id="pa-phone" name="phone" class="form-control" maxlength="40" autocomplete="tel">
          </div>
        <div class="col-12">
          <label class="form-label" for="pa-type"><?= e(t('partnerships.fields.type')) ?> *</label>
          <select id="pa-type" name="partnership_type" class="form-select" required>
            <option value="">—</option>
            <?php foreach ($dict['partnerships']['types'] as $type): ?>
            <option value="<?= e($type) ?>"><?= e($type) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-12">
          <label class="form-label" for="pa-proposal"><?= e(t('partnerships.fields.proposal')) ?> *</label>
          <textarea id="pa-proposal" name="proposal" class="form-control" rows="5" required maxlength="5000"></textarea>
        </div>
        <div class="col-12"><button type="submit" class="btn btn-cta btn-lg"><?= e(t('common.submit')) ?></button></div>
        </div>
      </form>
    </div>
  </div>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
