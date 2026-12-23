<?php
/**
 * Traitement des demandes (adhésions, formations, partenariats, messages).
 * Chaque page fournit $req : table, perm, titre, statuts, colonnes…
 */
declare(strict_types=1);
/** @var array $req */
require_permission($req['active']);

$table = $req['table'];
$self = 'admin/' . basename($_SERVER['SCRIPT_NAME']);

if (is_post()) {
    if (!verify_csrf($_POST['_csrf'] ?? null)) {
        flash('danger', 'Session expirée. Réessayez.');
        redirect($self);
    }
    $id = (int) post('id');
    $status = (string) post('status');
    $notes = trim((string) post('admin_notes'));
    $stmt = db()->prepare("SELECT * FROM $table WHERE id = ?");
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    if ($row && post('delete') === '1') {
        db()->prepare('DELETE FROM notifications WHERE related_table = ? AND related_id = ?')->execute([$table, $id]);
        db()->prepare("DELETE FROM $table WHERE id = ?")->execute([$id]);
        audit('request_delete', "$table ID $id"); // sans nom : la suppression doit être complète
        flash('success', 'Demande supprimée définitivement.');
    } elseif ($row && in_array($status, $req['statuses'], true)) {
        db()->prepare("UPDATE $table SET status = ?, admin_notes = ? WHERE id = ?")->execute([$status, $notes ?: null, $id]);
        db()->prepare('UPDATE notifications SET is_read = 1 WHERE related_table = ? AND related_id = ?')->execute([$table, $id]);
        audit($req['audit'], "ID $id -> $status");
        [$type, $message] = isset($req['after_save']) ? $req['after_save']($row, $status) : ['success', ''];
        flash($type, trim('Demande de ' . $req['name']($row) . ' : ' . mb_strtolower(status_label($status)) . '. ' . $message));
    }
    $back = array_filter(['status' => post('back_status'), 'q' => post('back_q')]);
    redirect($self . ($back ? '?' . http_build_query($back) : ''));
}

$status = in_array($_GET['status'] ?? '', $req['statuses'], true) ? $_GET['status'] : '';
$q = trim((string) ($_GET['q'] ?? ''));
$onlyId = (int) ($_GET['id'] ?? 0);
$where = ['1 = 1'];
$params = [];
if ($onlyId) {
    $where[] = 'id = ?';
    $params[] = $onlyId;
}
if ($status !== '') {
    $where[] = 'status = ?';
    $params[] = $status;
}
if ($q !== '') {
    $where[] = "CONCAT_WS(' ', " . implode(', ', $req['search']) . ') LIKE ?';
    $params[] = '%' . addcslashes($q, '%_\\') . '%';
}
$sqlWhere = implode(' AND ', $where);

if (isset($_GET['export'])) {
    $stmt = db()->prepare("SELECT * FROM $table WHERE $sqlWhere ORDER BY id DESC");
    $stmt->execute($params);
    audit('export', $table);
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $req['active'] . '-' . date('Y-m-d') . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF"); // accents corrects dans Excel
    fputcsv($out, ['N°', 'Statut', 'Date', ...array_values($req['fields']), 'Notes internes'], ';', '"', '');
    // Une cellule commençant par = + - @ serait exécutée comme formule par un tableur.
    $safe = static fn (?string $v): string => preg_match('/^[=+\-@\t\r]/', (string) $v) ? "'" . $v : (string) $v;
    foreach ($stmt as $r) {
        fputcsv($out, array_map($safe, [(string) $r['id'], status_label($r['status']), $r['created_at'], ...array_map(static fn (string $f): string => (string) $r[$f], array_keys($req['fields'])), (string) $r['admin_notes']]), ';', '"', '');
    }
    exit;
}

$perPage = 25;
$page = max(1, (int) ($_GET['p'] ?? 1));
$stmt = db()->prepare("SELECT COUNT(*) FROM $table WHERE $sqlWhere");
$stmt->execute($params);
$total = (int) $stmt->fetchColumn();
$stmt = db()->prepare("SELECT * FROM $table WHERE $sqlWhere ORDER BY id DESC LIMIT $perPage OFFSET " . ($page - 1) * $perPage);
$stmt->execute($params);
$rows = $stmt->fetchAll();
$counts = db()->query("SELECT status, COUNT(*) FROM $table GROUP BY status")->fetchAll(PDO::FETCH_KEY_PAIR);

$adminTitle = $req['title'];
$adminActive = $req['active'];
require __DIR__ . '/_layout_top.php';
$tab = static fn (string $s, string $label, int $n): string => '<a href="?' . e(http_build_query(array_filter(['status' => $s, 'q' => $q]))) . '"' . ($s === $status && !$onlyId ? ' class="active" aria-current="true"' : '') . '>' . e($label) . ' <span>' . $n . '</span></a>';
?>
<div class="adm-toolbar">
  <form class="adm-search" role="search">
    <?php if ($status !== ''): ?><input type="hidden" name="status" value="<?= e($status) ?>"><?php endif; ?>
    <?= icon('search', 18) ?><input type="search" name="q" value="<?= e($q) ?>" placeholder="Nom, courriel, message…" aria-label="Rechercher">
  </form>
  <a class="btn btn-outline-secondary" href="?<?= e(http_build_query(array_filter(['status' => $status, 'q' => $q]) + ['export' => 1])) ?>"><?= icon('download', 18) ?> Exporter (CSV)</a>
</div>
<nav class="adm-tabs" aria-label="Filtrer par statut">
  <?= $tab('', 'Toutes', (int) array_sum($counts)) ?>
  <?php foreach ($req['statuses'] as $s): ?><?= $tab($s, status_label($s), (int) ($counts[$s] ?? 0)) ?><?php endforeach; ?>
</nav>

<?php if (!$rows): ?>
<div class="adm-empty"><?= icon('inbox', 36) ?><p><?= $q !== '' || $status !== '' ? 'Aucune demande ne correspond à ce filtre.' : 'Aucune demande pour le moment.' ?></p></div>
<?php endif; ?>
<div class="adm-reqs">
<?php foreach ($rows as $r): $rid = (int) $r['id']; ?>
<details class="adm-req<?= $r['status'] === 'received' ? ' is-new' : '' ?>" id="demande-<?= $rid ?>"<?= $onlyId ? ' open' : '' ?>>
  <summary>
    <span class="adm-req-who"><strong><?= e($req['name']($r)) ?></strong><small><?= e((string) $r[$req['detail']]) ?></small></span>
    <?= status_badge($r['status']) ?>
    <time datetime="<?= e($r['created_at']) ?>" title="<?= e($r['created_at']) ?>"><?= e(time_ago($r['created_at'])) ?></time>
    <?= icon('chevron', 18) ?>
  </summary>
  <div class="adm-req-body">
    <dl>
      <?php foreach ($req['fields'] as $field => $label): $value = (string) $r[$field]; if ($value === '') { continue; } ?>
      <div<?= mb_strlen($value) > 90 ? ' class="wide"' : '' ?>><dt><?= e($label) ?></dt><dd><?php
        if ($field === 'email') {
            echo '<a href="mailto:' . e($value) . '">' . e($value) . '</a>';
        } elseif ($field === 'phone') {
            echo '<a href="tel:' . e(preg_replace('/[^\d+]/', '', $value)) . '">' . e($value) . '</a>';
        } elseif ($field === 'request_type') {
            echo $value === 'info' ? 'Renseignements' : 'Participation';
        } else {
            echo nl2br(e($field === 'lang' ? (['fr' => 'Français', 'ht' => 'Kreyòl', 'en' => 'Anglais'][$value] ?? $value) : $value));
        } ?></dd></div>
      <?php endforeach; ?>
    </dl>
    <form method="post" action="<?= e(base_url($self)) ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="id" value="<?= $rid ?>">
      <input type="hidden" name="back_status" value="<?= e($status) ?>"><input type="hidden" name="back_q" value="<?= e($q) ?>">
      <label class="form-label" for="st-<?= $rid ?>">Statut</label>
      <select id="st-<?= $rid ?>" name="status" class="form-select">
        <?php foreach ($req['statuses'] as $s): ?>
        <option value="<?= e($s) ?>"<?= $r['status'] === $s ? ' selected' : '' ?>><?= e(status_label($s)) ?></option>
        <?php endforeach; ?>
      </select>
      <label class="form-label mt-3" for="nt-<?= $rid ?>">Notes internes</label>
      <textarea id="nt-<?= $rid ?>" name="admin_notes" class="form-control" rows="3" placeholder="Visibles par l’équipe uniquement"><?= e((string) $r['admin_notes']) ?></textarea>
      <?= isset($req['form_extra']) ? $req['form_extra']($r) : '' ?>
      <button class="btn btn-primary mt-3" type="submit">Enregistrer</button>
    </form>
    <form method="post" action="<?= e(base_url($self)) ?>" class="adm-req-delete" data-ask="Supprimer définitivement cette demande et toutes ses informations ?">
      <?= csrf_field() ?>
      <input type="hidden" name="id" value="<?= $rid ?>"><input type="hidden" name="delete" value="1">
      <input type="hidden" name="back_status" value="<?= e($status) ?>"><input type="hidden" name="back_q" value="<?= e($q) ?>">
      <button class="btn btn-link text-danger px-0" type="submit"><?= icon('trash', 16) ?> Supprimer définitivement</button>
    </form>
  </div>
</details>
<?php endforeach; ?>
</div>
<?= admin_pagination($total, $perPage, $page) ?>
<?php require __DIR__ . '/_layout_bottom.php'; ?>
