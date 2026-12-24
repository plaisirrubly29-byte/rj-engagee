<?php
$currentPage = 'join';
$pageTitle = t('join.title') . ' — ' . t('brand.short');
$dict = load_lang(current_lang());
require __DIR__ . '/../includes/header.php';
?>

<section data-cms-section="hero" class="intake-hero">
  <div class="container">
    <p class="eyebrow"><span class="eyebrow-dot" aria-hidden="true"></span><?= e(t('join.kicker')) ?></p>
    <h1><?= e(t('join.title')) ?></h1>
    <p class="lead"><?= e(t('join.lead')) ?></p>
  </div>
</section>

<section data-cms-section="form" class="section intake">
  <?php if (member_welcome()): ?>
  <div class="container">
    <div class="hm-note">
      <h2><?= e(t('member.is_member')) ?></h2>
      <p><?= e(t('member.is_member_text')) ?></p>
      <a class="btn btn-cta btn-lg" href="<?= e(page_url('member')) ?>"><?= e(t('member.title')) ?></a>
    </div>
  </div>
  <?php else: ?>
  <div class="container intake-grid">
    <aside class="intake-rail">
      <h2><?= e(t('join.process')) ?></h2>
      <ol class="intake-steps">
        <?php foreach ($dict['join']['steps'] as $i => $step): ?>
        <li>
          <span><?= str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) ?></span>
          <p><?= e($step) ?></p>
        </li>
        <?php endforeach; ?>
      </ol>
      <?php if (!empty($dict['join']['minors_note'])): ?>
      <p class="intake-note"><?= e($dict['join']['minors_note']) ?></p>
      <?php endif; ?>
      <div class="intake-links">
        <a href="<?= e(page_url('member')) ?>"><?= e(t('member.already')) ?> →</a>
        <a href="<?= e(page_url('charter')) ?>"><?= e(t('join.charter_link')) ?> →</a>
        <a href="<?= e(page_url('privacy')) ?>"><?= e(t('join.privacy_link')) ?> →</a>
      </div>
    </aside>

    <div class="intake-sheet">
      <h2><?= e(t('join.form_title')) ?></h2>
      <form class="needs-validation" method="post" action="<?= e(base_url('handlers/membership.php')) ?>" novalidate>
        <?= csrf_field() ?>
        <div class="honeypot" aria-hidden="true">
          <label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label>
        </div>
        <div class="row g-3">
          <div class="col-md-6">
            <label class="form-label" for="join-first"><?= e(t('join.fields.first_name')) ?> *</label>
            <input id="join-first" type="text" name="first_name" class="form-control" required maxlength="100" autocomplete="given-name">
          </div>
          <div class="col-md-6">
            <label class="form-label" for="join-last"><?= e(t('join.fields.last_name')) ?> *</label>
            <input id="join-last" type="text" name="last_name" class="form-control" required maxlength="100" autocomplete="family-name">
          </div>
          <div class="col-md-6">
            <label class="form-label" for="join-email"><?= e(t('join.fields.email')) ?> *</label>
            <input id="join-email" type="email" name="email" class="form-control" required maxlength="190" autocomplete="email">
          </div>
          <div class="col-md-6">
            <label class="form-label" for="join-phone"><?= e(t('join.fields.phone')) ?></label>
            <input id="join-phone" type="tel" name="phone" class="form-control" maxlength="40" autocomplete="tel">
          </div>
          <div class="col-md-6">
            <label class="form-label" for="join-commune"><?= e(t('join.fields.commune')) ?></label>
            <input id="join-commune" type="text" name="commune" class="form-control" maxlength="120" autocomplete="address-level2">
          </div>
          <div class="col-md-6">
            <label class="form-label" for="join-interest"><?= e(t('join.fields.interest')) ?> *</label>
            <select id="join-interest" name="interest_domain" class="form-select" required>
              <option value="">—</option>
              <?php foreach ($dict['join']['interests'] as $interest): ?>
              <option value="<?= e($interest) ?>"><?= e($interest) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-12">
            <label class="form-label" for="join-skills"><?= e(t('join.fields.skills')) ?></label>
            <textarea id="join-skills" name="skills" class="form-control" rows="2" maxlength="2000"></textarea>
          </div>
          <div class="col-12">
            <label class="form-label" for="join-motivation"><?= e(t('join.fields.motivation')) ?> *</label>
            <textarea id="join-motivation" name="motivation" class="form-control" rows="5" required maxlength="4000"></textarea>
          </div>
          <div class="col-12">
            <div class="intake-consents">
              <div class="form-check">
                <input class="form-check-input" type="checkbox" name="charter_accepted" value="1" id="charter" required>
                <label class="form-check-label" for="charter"><?= e(t('join.fields.charter')) ?></label>
              </div>
              <div class="form-check">
                <input class="form-check-input" type="checkbox" name="privacy_accepted" value="1" id="privacy" required>
                <label class="form-check-label" for="privacy"><?= e(t('join.fields.privacy')) ?></label>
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
  <?php endif; ?>
</section>

<?php require __DIR__ . '/../includes/footer.php'; ?>
