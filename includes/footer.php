<?php
$footerEmail = (string) app_config('contact.email');
$footerPhone = trim((string) app_config('contact.phone'));
$footerAddress = (string) app_config('contact.address');
// Seuls les réseaux dont l'adresse est renseignée sont affichés.
$footerSocial = array_filter(array_map(static fn (string $n): string => (string) app_config('social.' . $n, ''), array_combine(array_keys(SOCIAL_ICONS), array_keys(SOCIAL_ICONS))));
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
          <?php foreach ($footerSocial as $network => $url): ?>
          <a href="<?= e($url) ?>" target="_blank" rel="noopener noreferrer" aria-label="<?= e(SOCIAL_ICONS[$network][0]) ?>"><?= social_icon($network) ?></a>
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

<script src="<?= e(asset('vendor/bootstrap.bundle.min.js')) ?>?v=5.3.3"></script>
<script src="<?= e(asset('js/main.js')) ?>?v=<?= filemtime(__DIR__ . '/../assets/js/main.js') ?>"></script>
<?php if (cms_edit_mode()): ?>
<script src="<?= e(asset('js/cms-bridge.js')) ?>?v=<?= filemtime(__DIR__ . '/../assets/js/cms-bridge.js') ?>"></script>
<?php elseif (admin_can('pages') && !on_admin_host()): ?>
<a class="cms-edit-fab" href="<?= e(base_url('admin/editor.php?page=' . rawurlencode($cmsRoute ?? 'home'))) ?>">Modifier cette page</a>
<?php endif; ?>
</body>
</html>
