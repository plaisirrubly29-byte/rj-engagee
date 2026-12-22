<?php
$currentPage = 'contact';
$pageTitle = t('contact.title') . ' — ' . t('brand.short');
$dict = load_lang(current_lang());
$email = (string) app_config('contact.email');
require __DIR__ . '/../includes/header.php';
?>

<section data-cms-section="hero" class="intake-hero">
  <div class="container">
    <p class="eyebrow"><span class="eyebrow-dot" aria-hidden="true"></span><?= e(t('contact.kicker')) ?></p>
    <h1><?= e(t('contact.title')) ?></h1>
    <p class="lead"><?= e(t('contact.lead')) ?></p>
  </div>
</section>

<section data-cms-section="form" class="section intake intake--form-first">
  <div class="container intake-grid">
    <aside class="intake-rail">
      <h2><?= e(t('contact.aside_title')) ?></h2>
      <dl class="intake-facts">
        <div>
          <dt><?= e(t('contact.email_label')) ?></dt>
          <dd><a href="mailto:<?= e($email) ?>"><?= e($email) ?></a></dd>
        </div>
        <div>
          <dt><?= e(t('contact.location_label')) ?></dt>
          <dd><?= e(app_config('contact.address')) ?></dd>
        </div>
      </dl>
      <p class="intake-note"><?= e(t('contact.privacy_note')) ?></p>
      <div class="intake-links">
        <a href="<?= e(page_url('privacy')) ?>"><?= e(t('privacy.title')) ?> →</a>
      </div>
    </aside>

    <div class="intake-sheet">
      <h2><?= e(t('contact.form_title')) ?></h2>
      <form class="needs-validation" method="post" action="<?= e(base_url('handlers/contact.php')) ?>" novalidate>
        <?= csrf_field() ?>
        <div class="honeypot" aria-hidden="true">
          <label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label>
        </div>
        <div class="row g-3">
          <div class="col-md-6">
            <label class="form-label" for="contact-name"><?= e(t('contact.fields.name')) ?> *</label>
            <input id="contact-name" type="text" name="full_name" class="form-control" required maxlength="160" autocomplete="name">
          </div>
          <div class="col-md-6">
            <label class="form-label" for="contact-email"><?= e(t('contact.fields.email')) ?> *</label>
            <input id="contact-email" type="email" name="email" class="form-control" required maxlength="190" autocomplete="email">
          </div>
          <div class="col-12">
            <label class="form-label" for="contact-subject"><?= e(t('contact.fields.subject')) ?> *</label>
            <select id="contact-subject" name="subject" class="form-select" required>
              <option value="">—</option>
              <?php foreach ($dict['contact']['subjects'] as $subject): ?>
              <option value="<?= e($subject) ?>"><?= e($subject) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-12">
            <label class="form-label" for="contact-message"><?= e(t('contact.fields.message')) ?> *</label>
            <textarea id="contact-message" name="message" class="form-control" rows="6" required maxlength="5000"></textarea>
          </div>
          <div class="col-12">
            <div class="intake-consents">
              <div class="form-check">
                <input class="form-check-input" type="checkbox" name="privacy_accepted" value="1" id="cprivacy" required>
                <label class="form-check-label" for="cprivacy"><?= e(t('contact.fields.privacy')) ?></label>
              </div>
            </div>
          </div>
          <div class="col-12">
            <button type="submit" class="btn btn-cta"><?= e(t('common.submit')) ?></button>
          </div>
        </div>
      </form>
    </div>
  </div>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
