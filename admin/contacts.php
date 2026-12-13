<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';
require_admin();

$adminTitle = 'Messages de contact';
$adminActive = 'contacts';
$statuses = ['received','reviewing','answered','archived'];

if (is_post() && verify_csrf($_POST['_csrf'] ?? null)) {
    $id = (int) post('id');
    $status = (string) post('status');
    $notes = trim((string) post('admin_notes'));
    if ($id > 0 && in_array($status, $statuses, true)) {
        db()->prepare('UPDATE contact_messages SET status = ?, admin_notes = ? WHERE id = ?')
            ->execute([$status, $notes ?: null, $id]);
        audit('contact_status', "ID $id -> $status");
        flash('success', 'Statut mis à jour.');
    }
    redirect('admin/contacts.php');
}

$rows = db()->query('SELECT * FROM contact_messages ORDER BY created_at DESC')->fetchAll();
require __DIR__ . '/_layout_top.php';
?>
<div class="table-responsive">
<table class="table table-hover align-middle">
  <thead><tr><th>#</th><th>Nom</th><th>Sujet</th><th>Statut</th><th>Date</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($rows as $r): ?>
  <tr>
    <td><?= (int) $r['id'] ?></td>
    <td><?= e($r['full_name']) ?><br><small><?= e($r['email']) ?></small></td>
    <td><?= e($r['subject']) ?></td>
    <td><?= status_badge($r['status']) ?></td>
    <td><small><?= e($r['created_at']) ?></small></td>
    <td>
      <details>
        <summary>Traiter</summary>
        <p class="small mt-2"><?= nl2br(e($r['message'])) ?></p>
        <form method="post" class="vstack gap-2">
          <?= csrf_field() ?>
          <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
          <select name="status" class="form-select form-select-sm">
            <?php foreach ($statuses as $s): ?>
            <option value="<?= e($s) ?>" <?= $r['status'] === $s ? 'selected' : '' ?>><?= e($s) ?></option>
            <?php endforeach; ?>
          </select>
          <textarea name="admin_notes" class="form-control form-control-sm" rows="2"><?= e((string) $r['admin_notes']) ?></textarea>
          <button class="btn btn-sm btn-primary">Enregistrer</button>
        </form>
      </details>
    </td>
  </tr>
  <?php endforeach; ?>
  </tbody>
</table>
</div>
<?php if (!$rows): ?><p class="text-muted">Aucun message.</p><?php endif; ?>
<?php require __DIR__ . '/_layout_bottom.php'; ?>
