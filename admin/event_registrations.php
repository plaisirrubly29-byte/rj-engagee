<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';
require_permission('events');

if (isset($_GET['id'])) { // depuis une notification
    $stmt = db()->prepare('SELECT event_id FROM event_registrations WHERE id = ?');
    $stmt->execute([(int) $_GET['id']]);
    $eventId = (int) $stmt->fetchColumn();
    db()->prepare("UPDATE notifications SET is_read = 1 WHERE related_table = 'event_registrations' AND related_id = ?")->execute([(int) $_GET['id']]);
    redirect($eventId ? "admin/event_registrations.php?event=$eventId" : 'admin/events.php');
}
$stmt = db()->prepare('SELECT * FROM events WHERE id = ?');
$stmt->execute([(int) ($_GET['event'] ?? 0)]);
$event = $stmt->fetch();
if (!$event) {
    redirect('admin/events.php');
}
$self = 'admin/event_registrations.php?event=' . (int) $event['id'];

if (is_post()) {
    $id = (int) post('id');
    $do = (string) post('do');
    $stmt = db()->prepare('SELECT * FROM event_registrations WHERE id = ? AND event_id = ?');
    $stmt->execute([$id, $event['id']]);
    $r = $stmt->fetch();
    if (!verify_csrf($_POST['_csrf'] ?? null)) {
        flash('danger', 'Session expirée. Réessayez.');
    } elseif ($do === 'fill') {
        flash('success', event_fill_places((int) $event['id']) . ' personne(s) confirmée(s) et prévenue(s) par courriel.');
    } elseif (!$r) {
        flash('warning', 'Cette inscription n’existe plus.');
    } elseif ($do === 'attend' && $r['status'] !== 'cancelled') {
        db()->prepare('UPDATE event_registrations SET attended = 1 - attended WHERE id = ?')->execute([$id]);
    } elseif ($do === 'confirm' && $r['status'] === 'waiting') { // décision volontaire, même au-delà de la capacité
        db()->prepare("UPDATE event_registrations SET status = 'confirmed' WHERE id = ?")->execute([$id]);
        $sent = event_send_mail($event, ['status' => 'confirmed'] + $r, true);
        audit('event_registration', "ID $id confirmée");
        flash($sent['ok'] ? 'success' : 'warning', $r['full_name'] . ' est confirmé(e). ' . ($sent['ok'] ? 'Courriel envoyé.' : 'Le courriel n’a pas pu être envoyé : ' . $sent['error']));
    } elseif ($do === 'delete') {
        event_cancel($id); // libère la place avant la suppression
        db()->prepare("DELETE FROM notifications WHERE related_table = 'event_registrations' AND related_id = ?")->execute([$id]);
        db()->prepare('DELETE FROM event_registrations WHERE id = ?')->execute([$id]);
        audit('event_registration', "ID $id supprimée");
        flash('success', 'Inscription supprimée.');
    }
    redirect($self . ($do === 'attend' ? "#r$id" : ''));
}

$stmt = db()->prepare("SELECT * FROM event_registrations WHERE event_id = ? ORDER BY FIELD(status, 'confirmed', 'waiting', 'cancelled'), IF(status = 'waiting', id, 0), full_name");
$stmt->execute([$event['id']]);
$rows = $stmt->fetchAll();

if (isset($_GET['export'])) {
    audit('export', 'event_registrations ' . $event['id']);
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="inscriptions-' . preg_replace('/[^a-z0-9-]/', '', $event['slug']) . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, ['Nom', 'Courriel', 'Téléphone', 'Statut', 'Présence', 'Inscription'], ';', '"', '');
    foreach ($rows as $r) {
        fputcsv($out, array_map(static fn (string $v): string => preg_match('/^[=+\-@\t\r]/', $v) ? "'" . $v : $v, [$r['full_name'], $r['email'], (string) $r['phone'], EVENT_STATUSES[$r['status']], $r['attended'] ? 'Oui' : '', $r['created_at']]), ';', '"', '');
    }
    exit;
}

$count = array_count_values(array_column($rows, 'status')) + ['confirmed' => 0, 'waiting' => 0, 'cancelled' => 0];
$left = event_places_left($event);
$adminTitle = 'Inscriptions';
$adminActive = 'events';
$adminActions = '<a class="btn btn-link px-0" href="events.php">← Événements</a><a class="btn btn-outline-secondary ms-auto" href="events.php?edit=' . (int) $event['id'] . '">Modifier l’événement</a>';
require __DIR__ . '/_layout_top.php';
$action = static fn (int $id, string $do, string $label, string $ico, string $ask = '', bool $pressed = false): string => '<form method="post" action="' . e(base_url($GLOBALS['self'])) . '"' . ($ask !== '' ? ' data-ask="' . e($ask) . '"' : '') . '>' . csrf_field()
    . '<input type="hidden" name="id" value="' . $id . '"><input type="hidden" name="do" value="' . $do . '"><button class="' . ($ico === '' ? 'btn btn-sm ' . ($pressed ? 'btn-primary' : 'btn-outline-secondary') : 'adm-iconbtn') . '"' . ($do === 'attend' ? ' aria-pressed="' . ($pressed ? 'true' : 'false') . '"' : '') . ($ico !== '' ? ' title="' . e($label) . '" aria-label="' . e($label) . '"' : '') . '>' . ($ico !== '' ? icon($ico, 18) : e($label)) . '</button></form>';
?>
<h2 class="adm-h2 mt-0"><?= e($event['title_fr']) ?></h2>
<p class="text-secondary"><?= e(implode(', ', array_filter([event_when($event) ?: 'Date à fixer', (string) $event['location']]))) ?></p>
<p><strong><?= $count['confirmed'] ?></strong> confirmé(s)<?= $event['capacity'] ? ' sur ' . (int) $event['capacity'] : '' ?>, <strong><?= $count['waiting'] ?></strong> en attente, <strong><?= array_sum(array_column($rows, 'attended')) ?></strong> présent(s).</p>
<div class="adm-toolbar">
  <a class="btn btn-outline-secondary" href="?event=<?= (int) $event['id'] ?>&amp;export=1"><?= icon('download', 18) ?> Exporter (CSV)</a>
  <?php if ($count['waiting'] && $left !== 0 && !event_is_past($event)): ?>
  <form method="post" action="<?= e(base_url($self)) ?>"><?= csrf_field() ?><input type="hidden" name="do" value="fill"><button class="btn btn-primary">Donner les places libres à la liste d’attente</button></form>
  <?php endif; ?>
</div>
<?php if (!$rows): ?><div class="adm-empty"><?= icon('inbox', 36) ?><p>Aucune inscription pour le moment.</p></div><?php endif; ?>
<ul class="adm-rows">
  <?php foreach ($rows as $r): $rid = (int) $r['id']; ?>
  <li id="r<?= $rid ?>">
    <span class="adm-row-main"><strong><?= e($r['full_name']) ?></strong><small><a href="mailto:<?= e($r['email']) ?>"><?= e($r['email']) ?></a><?php if ($r['phone']): ?>, <a href="tel:<?= e(preg_replace('/[^\d+]/', '', $r['phone'])) ?>"><?= e($r['phone']) ?></a><?php endif; ?></small></span>
    <span class="adm-row-tags"><span class="badge badge-soft badge-soft-<?= ['confirmed' => 'success', 'waiting' => 'warning', 'cancelled' => 'secondary'][$r['status']] ?>"><?= EVENT_STATUSES[$r['status']] ?></span></span>
    <span class="adm-row-acts">
      <?= $r['status'] === 'confirmed' ? $action($rid, 'attend', 'Présent', '', '', (bool) $r['attended']) : '' ?>
      <?= $r['status'] === 'waiting' ? $action($rid, 'confirm', 'Confirmer', '') : '' ?>
      <?= $action($rid, 'delete', 'Supprimer ' . $r['full_name'], 'trash', 'Supprimer définitivement l’inscription de ' . $r['full_name'] . ' ?') ?>
    </span>
  </li>
  <?php endforeach; ?>
</ul>
<?php require __DIR__ . '/_layout_bottom.php'; ?>
