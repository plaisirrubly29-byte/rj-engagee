<?php
$footerEmail = (string) app_config('contact.email');
$footerPhone = trim((string) app_config('contact.phone'));
$footerAddress = (string) app_config('contact.address');
$social = [
    'facebook' => (string) app_config('social.facebook', ''),
    'instagram' => (string) app_config('social.instagram', ''),
    'linkedin' => (string) app_config('social.linkedin', ''),
    'x' => (string) app_config('social.x', ''),
];
$socialFallback = page_url('contact');
?>
</main>

<footer class="site-footer">
  <div class="container">
    <div class="footer-newsletter">
      <div class="fn-copy">
        <p class="fn-kicker"><?= e(t('brand.short')) ?></p>
        <h2 class="fn-title"><?= e(t('footer.news_title')) ?></h2>
        <p class="fn-lead"><?= e(t('footer.news_lead')) ?></p>
      </div>
      <div class="fn-body">
        <form class="fn-form" method="post" action="<?= e(base_url('handlers/newsletter.php')) ?>" novalidate>
          <?= csrf_field() ?>
          <div class="honeypot" aria-hidden="true">
            <label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label>
          </div>
          <label class="visually-hidden" for="footer-email"><?= e(t('footer.news_placeholder')) ?></label>
          <div class="fn-field">
            <span class="fn-mail-icon" aria-hidden="true">
              <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 7 9-7"/></svg>
            </span>
            <input id="footer-email" type="email" name="email" required placeholder="<?= e(t('footer.news_placeholder')) ?>" autocomplete="email">
            <button type="submit" class="fn-submit"><?= e(t('footer.news_btn')) ?></button>
          </div>
        </form>
        <p class="fn-privacy">
          <?= e(t('footer.news_privacy')) ?>
          <a href="<?= e(page_url('privacy')) ?>"><?= e(t('nav.privacy')) ?></a>.
        </p>
      </div>
    </div>

    <div class="footer-main">
      <div class="row g-4 g-xl-5">
        <div class="col-lg-4">
          <a href="<?= e(page_url('home')) ?>" class="footer-brand">
            <img src="<?= e(asset('img/logo-rje.png')) ?>" alt="<?= e(t('brand.name')) ?>" class="footer-logo">
            <span><?= e(t('brand.short')) ?></span>
          </a>
          <p class="footer-tagline"><?= e(t('footer.tagline')) ?></p>
          <div class="footer-social">
            <a href="<?= e($social['facebook'] !== '' ? $social['facebook'] : $socialFallback) ?>"<?= $social['facebook'] !== '' ? ' target="_blank" rel="noopener noreferrer"' : '' ?> aria-label="Facebook">
              <svg viewBox="0 0 24 24" width="16" height="16" fill="currentColor" aria-hidden="true"><path d="M14 9h3V6h-3c-1.7 0-3 1.3-3 3v2H8v3h3v7h3v-7h3l1-3h-4V9c0-.6.4-1 1-1z"/></svg>
            </a>
            <a href="<?= e($social['x'] !== '' ? $social['x'] : $socialFallback) ?>"<?= $social['x'] !== '' ? ' target="_blank" rel="noopener noreferrer"' : '' ?> aria-label="X">
              <svg viewBox="0 0 24 24" width="15" height="15" fill="currentColor" aria-hidden="true"><path d="M18.9 3H21l-6.6 7.5L22 21h-6.2l-4.9-6.4L5.4 21H3.3l7-8L2 3h6.3l4.4 5.8L18.9 3zm-1.1 16.2h1.7L7.3 4.7H5.5l12.3 14.5z"/></svg>
            </a>
            <a href="<?= e($social['instagram'] !== '' ? $social['instagram'] : $socialFallback) ?>"<?= $social['instagram'] !== '' ? ' target="_blank" rel="noopener noreferrer"' : '' ?> aria-label="Instagram">
              <svg viewBox="0 0 24 24" width="16" height="16" fill="currentColor" aria-hidden="true"><path d="M7 3h10a4 4 0 014 4v10a4 4 0 01-4 4H7a4 4 0 01-4-4V7a4 4 0 014-4zm0 2a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2H7zm5 2.8A4.2 4.2 0 1112 16.2 4.2 4.2 0 0112 7.8zm0 2a2.2 2.2 0 100 4.4 2.2 2.2 0 000-4.4zm5.1-2.5a1 1 0 110 2 1 1 0 010-2z"/></svg>
            </a>
            <a href="<?= e($social['linkedin'] !== '' ? $social['linkedin'] : $socialFallback) ?>"<?= $social['linkedin'] !== '' ? ' target="_blank" rel="noopener noreferrer"' : '' ?> aria-label="LinkedIn">
              <svg viewBox="0 0 24 24" width="16" height="16" fill="currentColor" aria-hidden="true"><path d="M6.3 9.5H3.6V20h2.7V9.5zM5 3.8a1.6 1.6 0 100 3.2 1.6 1.6 0 000-3.2zM20.4 20h-2.7v-5.6c0-1.5-.5-2.5-1.8-2.5-1 0-1.5.7-1.8 1.3-.1.2-.1.5-.1.8V20h-2.7s.1-9.3 0-10.5h2.7v1.5c.4-.6 1.1-1.7 2.8-1.7 2 0 3.6 1.3 3.6 4.2V20z"/></svg>
            </a>
          </div>
        </div>

        <div class="col-6 col-md-4 col-lg-2">
          <h2 class="footer-title"><?= e(t('footer.col_org')) ?></h2>
          <ul class="list-unstyled footer-links">
            <?php foreach (cms_menu('footer_org') as $item): ?>
            <li><a href="<?= e($item['href']) ?>"<?= $item['external'] ? ' target="_blank" rel="noopener noreferrer"' : '' ?>><?= e($item['label']) ?></a></li>
            <?php endforeach; ?>
          </ul>
        </div>

        <div class="col-6 col-md-4 col-lg-2">
          <h2 class="footer-title"><?= e(t('footer.col_resources')) ?></h2>
          <ul class="list-unstyled footer-links">
            <?php foreach (cms_menu('footer_resources') as $item): ?>
            <li><a href="<?= e($item['href']) ?>"<?= $item['external'] ? ' target="_blank" rel="noopener noreferrer"' : '' ?>><?= e($item['label']) ?></a></li>
            <?php endforeach; ?>
          </ul>
        </div>

        <div class="col-6 col-md-4 col-lg-2">
          <h2 class="footer-title"><?= e(t('footer.col_links')) ?></h2>
          <ul class="list-unstyled footer-links">
            <?php foreach (cms_menu('footer_links') as $item): ?>
            <li><a href="<?= e($item['href']) ?>"<?= $item['external'] ? ' target="_blank" rel="noopener noreferrer"' : '' ?>><?= e($item['label']) ?></a></li>
            <?php endforeach; ?>
          </ul>
        </div>

        <div class="col-6 col-md-8 col-lg-2">
          <h2 class="footer-title"><?= e(t('footer.contact')) ?></h2>
          <ul class="list-unstyled footer-contact">
            <?php if ($footerPhone !== ''): ?>
            <li>
              <span class="fc-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M6.5 3.5l2.2 2.2a1.5 1.5 0 010 2.1L7.5 9c1.2 2.4 3.1 4.3 5.5 5.5l1.2-1.2a1.5 1.5 0 012.1 0l2.2 2.2a1.5 1.5 0 010 2.1l-1.1 1.1c-.7.7-1.7 1-2.7.8-3.3-.7-6.4-2.7-8.8-5.1S3.4 9.3 2.7 6c-.2-1 .1-2 .8-2.7l1.1-1.1a1.5 1.5 0 012.1 0z"/></svg>
              </span>
              <a href="tel:<?= e(preg_replace('/\s+/', '', $footerPhone)) ?>"><?= e($footerPhone) ?></a>
            </li>
            <?php endif; ?>
            <li>
              <span class="fc-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 7 9-7"/></svg>
              </span>
              <a href="mailto:<?= e($footerEmail) ?>"><?= e($footerEmail) ?></a>
            </li>
            <?php if ($footerAddress !== ''): ?>
            <li>
              <span class="fc-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 21s7-5.4 7-11a7 7 0 10-14 0c0 5.6 7 11 7 11z"/><circle cx="12" cy="10" r="2.5"/></svg>
              </span>
              <span><?= e($footerAddress) ?></span>
            </li>
            <?php endif; ?>
          </ul>
        </div>
      </div>
    </div>

    <div class="footer-bottom">
      <span>&copy; <?= date('Y') ?> <?= e(t('brand.name')) ?>. <?= e(t('footer.rights')) ?></span>
      <nav class="footer-legal" aria-label="<?= e(t('footer.col_links')) ?>">
        <a href="<?= e(page_url('privacy')) ?>"><?= e(t('nav.privacy')) ?></a>
        <a href="<?= e(page_url('charter')) ?>"><?= e(t('nav.charter')) ?></a>
        <a href="<?= e(page_url('contact')) ?>"><?= e(t('nav.contact')) ?></a>
      </nav>
    </div>
  </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= e(asset('js/main.js')) ?>?v=<?= filemtime(__DIR__ . '/../assets/js/main.js') ?>"></script>
<?php if (cms_edit_mode()): ?>
<script src="<?= e(asset('js/cms-bridge.js')) ?>?v=<?= filemtime(__DIR__ . '/../assets/js/cms-bridge.js') ?>"></script>
<?php elseif (admin_can('pages') && !on_admin_host()): ?>
<a class="cms-edit-fab" href="<?= e(base_url('admin/editor.php?page=' . rawurlencode($cmsRoute ?? 'home'))) ?>">Modifier cette page</a>
<?php endif; ?>
</body>
</html>
