<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';
require_admin();

$adminTitle = 'Demandes d’adhésion';
$adminActive = 'memberships';

$statuses = ['received','reviewing','info_requested','accepted','rejected','archived'];

if (is_post() && verify_csrf($_POST['_csrf'] ?? null)) {
    $id = (int) post('id');
    $status = (string) post('status');
    $notes = trim((string) post('admin_notes'));
    if ($id > 0 && in_array($status, $statuses, true)) {
        db()->prepare('UPDATE membership_requests SET status = ?, admin_notes = ? WHERE id = ?')
            ->execute([$status, $notes ?: null, $id]);
        audit('membership_status', "ID $id -> $status");
        flash('success', 'Statut mis à jour.');
    }
    redirect('admin/memberships.php');
}

$rows = db()->query('SELECT * FROM membership_requests ORDER BY created_at DESC')->fetchAll();
require __DIR__ . '/_layout_top.php';
?>

<div class="table-responsive">
<table class="table table-hover align-middle">
  <thead>
    <tr>
      <th>#</th><th>Nom</th><th>Courriel</th><th>Intérêt</th><th>Statut</th><th>Date</th><th>Actions</th>
    </tr>
  </thead>
  <tbody>
  <?php foreach ($rows as $r): ?>
    <tr>
      <td><?= (int) $r['id'] ?></td>
      <td><?= e($r['first_name'] . ' ' . $r['last_name']) ?></td>
      <td><?= e($r['email']) ?></td>
      <td><?= e($r['interest_domain']) ?></td>
      <td><?= status_badge($r['status']) ?></td>
      <td><small><?= e($r['created_at']) ?></small></td>
      <td style="min-width:260px">
        <details>
          <summary>Traiter</summary>
          <p class="small mt-2"><?= nl2br(e($r['motivation'])) ?></p>
          <form method="post" class="vstack gap-2">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
            <select name="status" class="form-select form-select-sm">
              <?php foreach ($statuses as $s): ?>
              <option value="<?= e($s) ?>" <?= $r['status'] === $s ? 'selected' : '' ?>><?= e($s) ?></option>
              <?php endforeach; ?>
            </select>
            <textarea name="admin_notes" class="form-control form-control-sm" rows="2" placeholder="Notes"><?= e((string) $r['admin_notes']) ?></textarea>
            <button class="btn btn-sm btn-primary" type="submit">Enregistrer</button>
          </form>
        </details>
      </td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
</div>
<?php if (!$rows): ?><p class="text-muted">Aucune demande.</p><?php endif; ?>

<?php require __DIR__ . '/_layout_bottom.php'; ?>
