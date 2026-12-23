<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';
require_admin();

$adminTitle = 'Tableau de bord';
$adminActive = 'dashboard';
require __DIR__ . '/_layout_top.php';

$requests = [
    'memberships' => ['membership_requests', 'Adhésions', 'user-plus', "CONCAT(first_name, ' ', last_name)", 'interest_domain'],
    'formation_requests' => ['formation_requests', 'Participation aux formations', 'inbox', 'full_name', 'formation_title'],
    'partnerships' => ['partnership_requests', 'Partenariats', 'handshake', 'organization', 'partnership_type'],
    'contacts' => ['contact_messages', 'Messages', 'mail', 'full_name', 'subject'],
];
$requests = array_filter($requests, 'admin_can', ARRAY_FILTER_USE_KEY);

// Demandes reçues par mois (12 derniers mois), toutes catégories accessibles.
$months = [];
for ($i = 11; $i >= 0; $i--) {
    $months[date('Y-m', strtotime("first day of -$i month"))] = 0;
}
$latest = [];
foreach ($requests as $page => [$table, $label, , $name, $detail]) {
    foreach (db()->query("SELECT DATE_FORMAT(created_at, '%Y-%m') m, COUNT(*) n FROM $table WHERE created_at >= '" . array_key_first($months) . "-01' GROUP BY m") as $r) {
        if (isset($months[$r['m']])) {
            $months[$r['m']] += (int) $r['n'];
        }
    }
    foreach (db()->query("SELECT id, $name AS name, $detail AS detail, created_at FROM $table WHERE status = 'received' ORDER BY id DESC LIMIT 6") as $r) {
        $latest[] = $r + ['page' => $page, 'type' => $label];
    }
}
usort($latest, static fn (array $a, array $b): int => strcmp($b['created_at'], $a['created_at']));
$latest = array_slice($latest, 0, 6);
$monthNames = ['janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'];
$max = max(1, ...array_values($months));

$quick = array_filter([
    ['pages', 'editor.php?page=home', 'Modifier l’accueil', 'edit'],
    ['pages', 'pages.php?new=1', 'Créer une page', 'pages'],
    ['news', 'news.php?edit=0', 'Écrire une actualité', 'news'],
    ['events', 'events.php?edit=0', 'Annoncer un événement', 'flag'],
    ['formations', 'formations.php?edit=0', 'Ajouter une formation', 'book'],
    ['media', 'media.php', 'Envoyer des photos', 'upload'],
    ['pages', 'menus.php', 'Changer le menu', 'menu'],
], static fn (array $q): bool => admin_can($q[0]));

$untranslated = [];
foreach (['news' => 'Actualités', 'events' => 'Événements', 'formations' => 'Formations', 'projects' => 'Projets'] as $table => $label) {
    if (admin_can($table) && ($n = $adminCount("SELECT COUNT(*) FROM $table WHERE status = 'published' AND translation_status <> 'complete'"))) {
        $untranslated[$table] = [$label, $n];
    }
}
?>
<p class="adm-hello">Bonjour <?= e($user['name']) ?>. <?= $latest ? 'Voici ce qui attend une réponse.' : 'Aucune demande en attente.' ?></p>

<?php
$alerts = [];
$safe = db()->prepare('SELECT totp_secret IS NOT NULL FROM admins WHERE id = ?');
$safe->execute([(int) $user['id']]);
if (!$safe->fetchColumn()) {
    $alerts[] = ['profile.php', 'Protégez votre compte : activez la double authentification.'];
}
if (admin_can('data')) {
    $last = db()->query("SELECT MAX(created_at) FROM audit_log WHERE action = 'backup'")->fetchColumn();
    if (!$last || strtotime($last) < strtotime('-14 days')) {
        $alerts[] = ['data.php', $last ? 'Dernière sauvegarde ' . time_ago($last) . ' : téléchargez-en une nouvelle.' : 'Aucune sauvegarde téléchargée : faites la première.'];
    }
}
foreach ($alerts as [$href, $label]): ?>
<a class="adm-alert" href="<?= e(base_url('admin/' . $href)) ?>"><?= icon('shield', 20) ?><span><?= e($label) ?></span></a>
<?php endforeach; ?>

<?php if ($quick): ?>
<div class="adm-quick">
  <?php foreach ($quick as [, $href, $label, $ico]): ?>
  <a href="<?= e(base_url('admin/' . $href)) ?>"><?= icon($ico, 22) ?><span><?= e($label) ?></span></a>
  <?php endforeach; ?>
</div>
<?php endif; ?>

<?php if ($requests): ?>
<div class="adm-stats">
  <?php foreach ($requests as $page => [$table, $label]): ?>
  <a class="adm-stat" href="<?= e(base_url("admin/$page.php?status=received")) ?>">
    <span class="adm-stat-label"><?= e($label) ?></span>
    <strong><?= $adminCount("SELECT COUNT(*) FROM $table WHERE status = 'received'") ?></strong>
    <span class="adm-stat-sub">à traiter, <?= $adminCount("SELECT COUNT(*) FROM $table") ?> au total</span>
  </a>
  <?php endforeach; ?>
</div>
<?php endif; ?>

<div class="adm-cols">
  <?php if ($requests): ?>
  <section class="adm-card">
    <h2>À traiter</h2>
    <?php if (!$latest): ?><p class="text-secondary mb-0">Les nouvelles demandes du site apparaîtront ici.</p><?php endif; ?>
    <ul class="adm-list">
      <?php foreach ($latest as $r): ?>
      <li><a href="<?= e(base_url("admin/{$r['page']}.php?id={$r['id']}")) ?>">
        <span><strong><?= e($r['name']) ?></strong><small><?= e($r['type'] . ($r['detail'] ? ' : ' . $r['detail'] : '')) ?></small></span>
        <time datetime="<?= e($r['created_at']) ?>"><?= e(time_ago($r['created_at'])) ?></time>
      </a></li>
      <?php endforeach; ?>
    </ul>
  </section>

  <section class="adm-card">
    <h2>Demandes reçues par mois</h2>
    <div class="adm-chart" role="img" aria-label="Demandes reçues sur 12 mois, total <?= array_sum($months) ?>">
      <?php foreach ($months as $m => $n):
        $name = $monthNames[(int) substr($m, 5) - 1]; ?>
      <div class="adm-bar" tabindex="0" data-tip="<?= e($name . ' ' . substr($m, 0, 4) . ' : ' . $n) ?>">
        <i style="height:<?= round($n / $max * 100, 1) ?>%"></i>
        <span><?= e(mb_substr($name, 0, 1)) ?></span>
      </div>
      <?php endforeach; ?>
    </div>
    <details class="small mt-3"><summary>Voir les chiffres</summary>
      <table class="table table-sm mt-2 mb-0"><tbody>
      <?php foreach (array_reverse($months, true) as $m => $n): ?><tr><td><?= e($monthNames[(int) substr($m, 5) - 1] . ' ' . substr($m, 0, 4)) ?></td><td class="text-end"><?= $n ?></td></tr><?php endforeach; ?>
      </tbody></table>
    </details>
  </section>
  <?php endif; ?>

  <?php if ($untranslated): ?>
  <section class="adm-card">
    <h2>Traductions à compléter</h2>
    <ul class="adm-list">
      <?php foreach ($untranslated as $table => [$label, $n]): ?>
      <li><a href="<?= e(base_url("admin/$table.php?tr=1")) ?>"><span><strong><?= e($label) ?></strong><small>Publiés sans version complète en kreyòl ou en anglais</small></span><span class="adm-count"><?= $n ?></span></a></li>
      <?php endforeach; ?>
    </ul>
  </section>
  <?php endif; ?>

  <?php if (admin_can('pages')):
    $recent = db()->query('SELECT r.label, r.created_at, a.name FROM cms_revisions r LEFT JOIN admins a ON a.id = r.admin_id ORDER BY r.id DESC LIMIT 6')->fetchAll(); ?>
  <section class="adm-card">
    <h2>Dernières modifications du site</h2>
    <?php if (!$recent): ?><p class="text-secondary mb-0">Rien pour l’instant. <a href="<?= e(base_url('admin/editor.php')) ?>">Ouvrir l’éditeur visuel</a></p><?php endif; ?>
    <ul class="adm-list">
      <?php foreach ($recent as $r): ?>
      <li><a href="<?= e(base_url('admin/history.php')) ?>"><span><strong><?= e($r['label']) ?></strong><small><?= e($r['name'] ?? 'Compte supprimé') ?></small></span><time><?= e(time_ago($r['created_at'])) ?></time></a></li>
      <?php endforeach; ?>
    </ul>
  </section>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/_layout_bottom.php'; ?>
