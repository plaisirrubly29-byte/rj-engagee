<?php if (empty($adminBare)): ?>
  </main>
</div>
<nav class="adm-tabbar" aria-label="Raccourcis">
  <?php foreach ([['dashboard', 'index.php', 'Accueil', 'home', 'dashboard'], ['editor', 'editor.php', 'Modifier', 'edit', 'pages'], ['news', 'news.php', 'Actualités', 'news', 'news'], ['memberships', 'memberships.php', 'Adhésions', 'user-plus', 'memberships'], ['formations', 'formations.php', 'Formations', 'book', 'formations']] as [$key, $href, $label, $ico, $perm]):
    if (!admin_can($perm) || ($perm === 'formations' && admin_can('settings'))) { continue; } ?>
  <a href="<?= e(base_url('admin/' . $href)) ?>"<?= ($adminActive ?? '') === $key ? ' class="active" aria-current="page"' : '' ?>><?= icon($ico, 22) ?><span><?= e($label) ?></span></a>
  <?php endforeach; ?>
  <button type="button" data-side-toggle aria-controls="adm-side"><?= icon('menu', 22) ?><span>Menu</span></button>
</nav>
<?php endif; ?>
<div class="adm-toasts" aria-live="polite"></div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= e(base_url('assets/vendor/sortable.min.js')) ?>"></script>
<script src="<?= $assetV('js/admin.js') ?>"></script>
<?php foreach ($adminScripts ?? [] as $script): ?>
<script src="<?= $assetV('js/' . $script) ?>"></script>
<?php endforeach; ?>
</body>
</html>
