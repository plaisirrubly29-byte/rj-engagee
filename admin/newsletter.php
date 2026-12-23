<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';
require_permission('newsletter');
newsletter_install();

if (is_post()) {
    if (!verify_csrf($_POST['_csrf'] ?? null)) {
        flash('danger', 'Session expirée. Réessayez.');
    } else {
        db()->prepare('DELETE FROM newsletter_sends WHERE subscriber_id = ?')->execute([(int) post('id')]);
        $stmt = db()->prepare('DELETE FROM newsletter_subscribers WHERE id = ?');
        $stmt->execute([(int) post('id')]);
        if ($stmt->rowCount()) {
            audit('newsletter_delete', 'ID ' . (int) post('id'));
            flash('success', 'Adresse supprimée.');
        }
    }
    redirect('admin/newsletter.php');
}

if (isset($_GET['export'])) {
    audit('export', 'newsletter_subscribers');
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="infolettre-' . date('Y-m-d') . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, ['Courriel', 'Langue', 'Inscription', 'Lien de désabonnement'], ';', '"', '');
    foreach (db()->query("SELECT * FROM newsletter_subscribers WHERE status = 'active' ORDER BY id") as $r) {
        fputcsv($out, [preg_match('/^[=+\-@]/', $r['email']) ? "'" . $r['email'] : $r['email'], $r['lang'], $r['created_at'], newsletter_unsubscribe_url($r['token'])], ';', '"', '');
    }
    exit;
}

$q = trim((string) ($_GET['q'] ?? ''));
$like = '%' . addcslashes($q, '%_\\') . '%';
$perPage = 50;
$page = max(1, (int) ($_GET['p'] ?? 1));
$stmt = db()->prepare('SELECT COUNT(*) FROM newsletter_subscribers WHERE email LIKE ?');
$stmt->execute([$like]);
$total = (int) $stmt->fetchColumn();
$stmt = db()->prepare("SELECT * FROM newsletter_subscribers WHERE email LIKE ? ORDER BY id DESC LIMIT $perPage OFFSET " . ($page - 1) * $perPage);
$stmt->execute([$like]);
$rows = $stmt->fetchAll();
$active = (int) db()->query("SELECT COUNT(*) FROM newsletter_subscribers WHERE status = 'active'")->fetchColumn();
$adminTitle = 'Infolettre';
$adminActive = 'newsletter';
require __DIR__ . '/_layout_top.php';
?>
<nav class="adm-tabs" aria-label="Infolettre"><a href="campaigns.php">Infolettres</a><a href="newsletter.php" class="active" aria-current="page">Abonnés <span><?= $active ?></span></a></nav>
<div class="adm-toolbar">
  <form class="adm-search" role="search"><?= icon('search', 18) ?><input type="search" name="q" value="<?= e($q) ?>" placeholder="Rechercher un courriel…" aria-label="Rechercher un courriel"></form>
  <a class="btn btn-outline-secondary" href="?export=1"><?= icon('download', 18) ?> Exporter les actifs (CSV)</a>
</div>
<?php if (!$rows): ?><div class="adm-empty"><?= icon('mail', 36) ?><p><?= $q !== '' ? 'Aucune adresse ne correspond.' : 'Personne ne s’est encore abonné.' ?></p></div><?php endif; ?>
<ul class="adm-rows">
  <?php foreach ($rows as $r): ?>
  <li>
    <span class="adm-row-main"><strong><?= e($r['email']) ?></strong><small><?= e(strtoupper($r['lang'])) ?>, <?= e(time_ago($r['created_at'])) ?></small></span>
    <span class="adm-row-tags"><span class="badge badge-soft badge-soft-<?= $r['status'] === 'active' ? 'success' : 'secondary' ?>"><?= $r['status'] === 'active' ? 'Actif' : 'Désabonné' ?></span></span>
    <form class="adm-row-acts" method="post" data-ask="Supprimer définitivement <?= e($r['email']) ?> ?"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $r['id'] ?>"><button class="adm-iconbtn" type="submit" title="Supprimer" aria-label="Supprimer <?= e($r['email']) ?>"><?= icon('trash', 18) ?></button></form>
  </li>
  <?php endforeach; ?>
</ul>
<?= admin_pagination($total, $perPage, $page) ?>
<?php require __DIR__ . '/_layout_bottom.php'; ?>
