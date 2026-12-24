<?php
$footerEmail = (string) app_config('contact.email');
$footerPhone = trim((string) app_config('contact.phone'));
$footerAddress = (string) app_config('contact.address');
// Seuls les réseaux dont l'adresse est renseignée sont affichés.
$footerSocial = array_filter([
    'Facebook' => [(string) app_config('social.facebook', ''), '<path d="M14 9h3V6h-3c-1.7 0-3 1.3-3 3v2H8v3h3v7h3v-7h3l1-3h-4V9c0-.6.4-1 1-1z"/>'],
    'X' => [(string) app_config('social.x', ''), '<path d="M18.9 3H21l-6.6 7.5L22 21h-6.2l-4.9-6.4L5.4 21H3.3l7-8L2 3h6.3l4.4 5.8L18.9 3zm-1.1 16.2h1.7L7.3 4.7H5.5l12.3 14.5z"/>'],
    'Instagram' => [(string) app_config('social.instagram', ''), '<path d="M7 3h10a4 4 0 014 4v10a4 4 0 01-4 4H7a4 4 0 01-4-4V7a4 4 0 014-4zm0 2a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2H7zm5 2.8A4.2 4.2 0 1112 16.2 4.2 4.2 0 0112 7.8zm0 2a2.2 2.2 0 100 4.4 2.2 2.2 0 000-4.4zm5.1-2.5a1 1 0 110 2 1 1 0 010-2z"/>'],
    'LinkedIn' => [(string) app_config('social.linkedin', ''), '<path d="M6.3 9.5H3.6V20h2.7V9.5zM5 3.8a1.6 1.6 0 100 3.2 1.6 1.6 0 000-3.2zM20.4 20h-2.7v-5.6c0-1.5-.5-2.5-1.8-2.5-1 0-1.5.7-1.8 1.3-.1.2-.1.5-.1.8V20h-2.7s.1-9.3 0-10.5h2.7v1.5c.4-.6 1.1-1.7 2.8-1.7 2 0 3.6 1.3 3.6 4.2V20z"/>'],
], static fn (array $s): bool => $s[0] !== '');
$footerMenus = ['footer_org' => 'footer.col_org', 'footer_resources' => 'footer.col_resources', 'footer_links' => 'footer.col_links'];
?>
</main>

<footer class="site-footer<?= empty($footerSlim) ? '' : ' site-footer--slim' ?>">
  <div class="container">
    <?php if (empty($footerSlim)): // version courte : espace membre ?>
    <div class="footer-top">
      <div class="footer-cta">
        <h2><?= e(t('footer.cta_title')) ?></h2>
        <p><?= e(t('footer.cta_lead')) ?></p>
        <div class="footer-actions">
          <?php if ($currentPage !== 'join' && !member_user() && cms_page_visible('join')): ?><a class="footer-btn footer-btn--gold" href="<?= e(page_url('join')) ?>"><?= e(t('nav.join')) ?></a><?php endif; ?>
          <?php if ($currentPage !== 'donate' && cms_page_visible('donate') && donations_open()): ?><a class="footer-btn" href="<?= e(page_url('donate')) ?>"><?= e(t('nav.donate')) ?></a><?php endif; ?>
        </div>
      </div>
      <div class="footer-newsletter">
        <h2 class="fn-title"><?= e(t('footer.news_title')) ?></h2>
        <p class="fn-lead"><?= e(t('footer.news_lead')) ?></p>
        <form class="fn-form" method="post" action="<?= e(base_url('handlers/newsletter.php')) ?>" novalidate>
          <?= csrf_field() ?>
          <div class="honeypot" aria-hidden="true">
            <label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label>
          </div>
          <label class="visually-hidden" for="footer-email"><?= e(t('footer.news_placeholder')) ?></label>
          <div class="fn-field">
            <span class="fn-mail-icon" aria-hidden="true">
              <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 7 9-7"/></svg>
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
      <div class="footer-about">
        <a href="<?= e(page_url('home')) ?>" class="footer-brand"><img src="<?= e(asset('img/logo-rje.png')) ?>" alt="<?= e(t('brand.name')) ?>" class="footer-logo"></a>
        <p class="footer-tagline"><?= e(t('footer.tagline')) ?></p>
        <?php if ($footerSocial): ?>
        <div class="footer-social">
          <?php foreach ($footerSocial as $name => [$url, $path]): ?>
          <a href="<?= e($url) ?>" target="_blank" rel="noopener noreferrer" aria-label="<?= e($name) ?>"><svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor" aria-hidden="true"><?= $path ?></svg></a>
          <?php endforeach; ?>
        </div>
        <?php endif; ?>
      </div>
      <?php foreach ($footerMenus as $menu => $label): if (!($items = cms_menu($menu))) { continue; } ?>
      <nav aria-label="<?= e(t($label)) ?>">
        <h2 class="footer-title"><?= e(t($label)) ?></h2>
        <ul class="footer-links">
          <?php foreach ($items as $item): ?>
          <li><a href="<?= e($item['href']) ?>"<?= $item['external'] ? ' target="_blank" rel="noopener noreferrer"' : '' ?>><?= e($item['label']) ?></a></li>
          <?php endforeach; ?>
        </ul>
      </nav>
      <?php endforeach; ?>
    </div>

    <ul class="footer-contact" aria-label="<?= e(t('footer.contact')) ?>">
      <li><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 7 9-7"/></svg><a href="mailto:<?= e($footerEmail) ?>"><?= e($footerEmail) ?></a></li>
      <?php if ($footerPhone !== ''): ?><li><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6.5 3.5l2.2 2.2a1.5 1.5 0 010 2.1L7.5 9c1.2 2.4 3.1 4.3 5.5 5.5l1.2-1.2a1.5 1.5 0 012.1 0l2.2 2.2a1.5 1.5 0 010 2.1l-1.1 1.1c-.7.7-1.7 1-2.7.8-3.3-.7-6.4-2.7-8.8-5.1S3.4 9.3 2.7 6c-.2-1 .1-2 .8-2.7l1.1-1.1a1.5 1.5 0 012.1 0z"/></svg><a href="tel:<?= e(preg_replace('/\s+/', '', $footerPhone)) ?>"><?= e($footerPhone) ?></a></li><?php endif; ?>
      <?php if ($footerAddress !== ''): ?><li><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 21s7-5.4 7-11a7 7 0 10-14 0c0 5.6 7 11 7 11z"/><circle cx="12" cy="10" r="2.5"/></svg><span><?= e($footerAddress) ?></span></li><?php endif; ?>
    </ul>

    <p class="footer-slogan"><?= e(str_replace(' ·', "\u{00A0}·", t('brand.slogan'))) ?></p>
    <?php endif; ?>

    <div class="footer-bottom">
      <span>&copy; <?= date('Y') ?> <?= e(t('brand.name')) ?>. <?= e(t('footer.rights')) ?></span>
      <nav class="footer-legal" aria-label="<?= e(t('footer.legal')) ?>">
        <a href="<?= e(page_url('privacy')) ?>"><?= e(t('nav.privacy')) ?></a>
        <a href="<?= e(page_url('charter')) ?>"><?= e(t('nav.charter')) ?></a>
      </nav>
      <nav class="footer-langs" aria-label="<?= e(t('lang.switch')) ?>">
        <?php foreach (CMS_LANGS as $l): ?><a href="<?= e(lang_url($l)) ?>" lang="<?= $l ?>"<?= $l === current_lang() ? ' aria-current="true"' : '' ?>><?= e(t('lang.' . $l)) ?></a><?php endforeach; ?>
      </nav>
      <a class="footer-up" href="#top" aria-label="<?= e(t('footer.top')) ?>" title="<?= e(t('footer.top')) ?>"><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 19V5M5 12l7-7 7 7"/></svg></a>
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
