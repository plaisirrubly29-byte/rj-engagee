<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';
require_permission('memberships');

$texts = ['first_name' => ['Prénom', 100], 'last_name' => ['Nom', 100], 'email' => ['Courriel', 190], 'phone' => ['Téléphone', 40], 'commune' => ['Commune', 120], 'pole' => ['Pôle ou domaine', 120], 'role_title' => ['Fonction', 120]];

if (is_post()) {
    $id = (int) post('id');
    if (!verify_csrf($_POST['_csrf'] ?? null)) {
        flash('danger', 'Session expirée. Réessayez.');
        redirect('admin/members.php');
    }
    if (post('delete') === '1') {
        $stmt = db()->prepare('DELETE FROM members WHERE id = ?');
        $stmt->execute([$id]);
        if ($stmt->rowCount()) {
            audit('member_delete', "ID $id");
            flash('success', 'Membre supprimé du registre.');
        }
        redirect('admin/members.php');
    }
    $m = [];
    foreach ($texts as $field => [, $max]) {
        $m[$field] = mb_substr(trim((string) post($field)), 0, $max) ?: null;
    }
    $m['email'] = $m['email'] === null ? null : mb_strtolower($m['email']);
    $m['notes'] = mb_substr(trim((string) post('notes')), 0, 5000) ?: null;
    $m['status'] = (string) post('status');
    $m['joined_at'] = (string) post('joined_at');
    $date = DateTime::createFromFormat('!Y-m-d', $m['joined_at']);
    $error = match (true) {
        !$m['first_name'] || !$m['last_name'] => 'Indiquez le prénom et le nom.',
        $m['email'] !== null && !validate_email($m['email']) => 'Ce courriel n’est pas valide.',
        !isset(MEMBER_STATUSES[$m['status']]) => 'Choisissez un statut.',
        !$date || $date->format('Y-m-d') !== $m['joined_at'] || $date->format('Y') < 2000 || $date > new DateTime('+1 day') => 'La date d’entrée n’est pas valide.',
        default => null,
    };
    if ($error) {
        $_SESSION['member_draft'] = $m;
        flash('danger', $error);
        redirect("admin/members.php?edit=$id");
    }
    if ($id > 0) {
        // Le numéro ne change jamais, même si la date d'entrée est corrigée.
        db()->prepare('UPDATE members SET ' . implode(', ', array_map(static fn (string $c): string => "$c = ?", array_keys($m))) . ' WHERE id = ?')->execute([...array_values($m), $id]);
    } else {
        $new = member_create($m);
        $id = $new['id'];
        flash('success', "{$m['first_name']} {$m['last_name']} est au registre, numéro {$new['number']}.");
    }
    audit('member_save', "ID $id");
    if (empty($new)) {
        flash('success', 'Fiche enregistrée.');
    }
    redirect('admin/members.php');
}

$adminActive = 'members';
if (isset($_GET['edit'])) {
    $id = (int) $_GET['edit'];
    $stmt = db()->prepare('SELECT * FROM members WHERE id = ?');
    $stmt->execute([$id]);
    $m = $stmt->fetch() ?: ['id' => 0, 'number' => '', 'status' => 'active', 'joined_at' => date('Y-m-d'), 'notes' => '', 'request_id' => null];
    $m = ($_SESSION['member_draft'] ?? []) + $m;
    unset($_SESSION['member_draft']);
    $poles = db()->query("SELECT DISTINCT pole FROM members WHERE pole IS NOT NULL ORDER BY pole")->fetchAll(PDO::FETCH_COLUMN);
    $adminTitle = $m['id'] ? $m['first_name'] . ' ' . $m['last_name'] : 'Nouveau membre';
    $adminActions = '<a class="btn btn-link px-0" href="members.php">← Membres</a>';
    require __DIR__ . '/_layout_top.php';
    ?>
<form method="post" class="adm-card adm-narrow">
  <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $m['id'] ?>">
  <?php if ($m['number']): ?><p>Numéro <strong><?= e($m['number']) ?></strong><?php if ($m['request_id']): ?>, <a href="memberships.php?id=<?= (int) $m['request_id'] ?>">voir sa demande d’adhésion</a><?php endif; ?></p><?php endif; ?>
  <div class="row g-3">
    <?php foreach ($texts as $field => [$label, $max]): ?>
    <div class="col-sm-6"><label class="form-label" for="m-<?= $field ?>"><?= $label ?></label><input id="m-<?= $field ?>" name="<?= $field ?>" type="<?= $field === 'email' ? 'email' : ($field === 'phone' ? 'tel' : 'text') ?>" class="form-control" maxlength="<?= $max ?>" value="<?= e((string) ($m[$field] ?? '')) ?>"<?= in_array($field, ['first_name', 'last_name'], true) ? ' required' : '' ?><?= $field === 'pole' ? ' list="m-poles"' : '' ?>></div>
    <?php endforeach; ?>
    <div class="col-sm-6"><label class="form-label" for="m-joined">Date d’entrée</label><input id="m-joined" name="joined_at" type="date" class="form-control" required value="<?= e($m['joined_at']) ?>"></div>
    <div class="col-sm-6"><label class="form-label" for="m-status">Statut</label><select id="m-status" name="status" class="form-select"><?php foreach (MEMBER_STATUSES as $s => $label): ?><option value="<?= $s ?>"<?= $m['status'] === $s ? ' selected' : '' ?>><?= $label ?></option><?php endforeach; ?></select></div>
    <div class="col-12"><label class="form-label" for="m-notes">Notes internes</label><textarea id="m-notes" name="notes" class="form-control" rows="3" maxlength="5000"><?= e((string) $m['notes']) ?></textarea></div>
  </div>
  <datalist id="m-poles"><?php foreach ($poles as $p): ?><option value="<?= e($p) ?>"><?php endforeach; ?></datalist>
  <button class="btn btn-primary mt-3">Enregistrer</button>
</form>
    <?php if ($m['id']): ?>
<form method="post" class="adm-narrow mt-3" data-ask="Supprimer définitivement cette fiche du registre ? Pour un départ, choisissez plutôt le statut « A quitté ».">
  <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $m['id'] ?>"><input type="hidden" name="delete" value="1">
  <button class="btn btn-link text-danger px-0"><?= icon('trash', 16) ?> Supprimer définitivement</button>
</form>
    <?php endif;
    require __DIR__ . '/_layout_bottom.php';
    return;
}

$q = trim((string) ($_GET['q'] ?? ''));
$status = isset(MEMBER_STATUSES[$_GET['status'] ?? '']) ? $_GET['status'] : '';
$where = "CONCAT_WS(' ', number, first_name, last_name, email, phone, commune, pole, role_title) LIKE ?" . ($status !== '' ? ' AND status = ?' : '');
$params = array_merge(['%' . addcslashes($q, '%_\\') . '%'], $status !== '' ? [$status] : []);

if (isset($_GET['export'])) {
    audit('export', 'members');
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="membres-' . date('Y-m-d') . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, ['Numéro', ...array_column($texts, 0), 'Entrée', 'Statut', 'Notes'], ';', '"', '');
    $stmt = db()->prepare("SELECT * FROM members WHERE $where ORDER BY number");
    $stmt->execute($params);
    foreach ($stmt as $r) {
        $line = [$r['number'], ...array_map(static fn (string $f): string => (string) $r[$f], array_keys($texts)), $r['joined_at'], MEMBER_STATUSES[$r['status']], (string) $r['notes']];
        fputcsv($out, array_map(static fn (string $v): string => preg_match('/^[=+\-@\t\r]/', $v) ? "'" . $v : $v, $line), ';', '"', '');
    }
    exit;
}

$perPage = 50;
$page = max(1, (int) ($_GET['p'] ?? 1));
$stmt = db()->prepare("SELECT COUNT(*) FROM members WHERE $where");
$stmt->execute($params);
$total = (int) $stmt->fetchColumn();
$stmt = db()->prepare("SELECT * FROM members WHERE $where ORDER BY last_name, first_name LIMIT $perPage OFFSET " . ($page - 1) * $perPage);
$stmt->execute($params);
$rows = $stmt->fetchAll();
$counts = db()->query('SELECT status, COUNT(*) FROM members GROUP BY status')->fetchAll(PDO::FETCH_KEY_PAIR);
$adminTitle = 'Membres';
require __DIR__ . '/_layout_top.php';
$link = static fn (array $more): string => '?' . e(http_build_query(array_filter($more + ['q' => $q])));
?>
<div class="adm-toolbar">
  <form class="adm-search" role="search"><?php if ($status !== ''): ?><input type="hidden" name="status" value="<?= e($status) ?>"><?php endif; ?><?= icon('search', 18) ?><input type="search" name="q" value="<?= e($q) ?>" placeholder="Nom, numéro, commune, pôle…" aria-label="Rechercher un membre"></form>
  <a class="btn btn-outline-secondary" href="<?= $link(['status' => $status, 'export' => 1]) ?>"><?= icon('download', 18) ?> Exporter (CSV)</a>
  <a class="btn btn-primary" href="?edit=0"><?= icon('plus', 18) ?> Nouveau membre</a>
</div>
<nav class="adm-tabs" aria-label="Filtrer par statut">
  <a href="<?= $link([]) ?>"<?= $status === '' ? ' class="active" aria-current="true"' : '' ?>>Tous <span><?= (int) array_sum($counts) ?></span></a>
  <?php foreach (MEMBER_STATUSES as $s => $label): ?><a href="<?= $link(['status' => $s]) ?>"<?= $status === $s ? ' class="active" aria-current="true"' : '' ?>><?= $label ?> <span><?= (int) ($counts[$s] ?? 0) ?></span></a><?php endforeach; ?>
</nav>
<?php if (!$rows): ?><div class="adm-empty"><?= icon('users', 36) ?><p><?= $q !== '' || $status !== '' ? 'Aucun membre ne correspond.' : 'Le registre est vide. Une adhésion acceptée y ajoute la personne automatiquement.' ?></p></div><?php endif; ?>
<ul class="adm-rows">
  <?php foreach ($rows as $r): ?>
  <li>
    <span class="adm-thumb"><strong><?= e(mb_strtoupper(mb_substr($r['first_name'], 0, 1))) ?></strong></span>
    <a class="adm-row-main" href="?edit=<?= (int) $r['id'] ?>"><strong><?= e($r['first_name'] . ' ' . $r['last_name']) ?></strong><small><?= e(implode(', ', array_filter([$r['number'], $r['role_title'], $r['pole'], $r['commune']]))) ?></small></a>
    <span class="adm-row-tags"><span class="badge badge-soft badge-soft-<?= ['active' => 'success', 'paused' => 'warning', 'left' => 'secondary'][$r['status']] ?>"><?= MEMBER_STATUSES[$r['status']] ?></span></span>
  </li>
  <?php endforeach; ?>
</ul>
<?= admin_pagination($total, $perPage, $page) ?>
<?php require __DIR__ . '/_layout_bottom.php'; ?>
