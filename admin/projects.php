<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';
require_admin();

$adminTitle = 'Projets';
$adminActive = 'projects';

if (is_post() && verify_csrf($_POST['_csrf'] ?? null)) {
    $id = (int) post('id');
    $data = [
        trim((string) post('slug')),
        trim((string) post('title_fr')),
        trim((string) post('title_ht')) ?: null,
        trim((string) post('title_en')) ?: null,
        trim((string) post('summary_fr')) ?: null,
        trim((string) post('summary_ht')) ?: null,
        trim((string) post('summary_en')) ?: null,
        in_array(post('status_label'), ['now','next','done'], true) ? post('status_label') : 'now',
        trim((string) post('period')) ?: null,
        in_array(post('status'), ['draft','published','archived'], true) ? post('status') : 'draft',
    ];
    if ($data[0] && $data[1]) {
        if ($id > 0) {
            db()->prepare('UPDATE projects SET slug=?, title_fr=?, title_ht=?, title_en=?, summary_fr=?, summary_ht=?, summary_en=?, status_label=?, period=?, status=? WHERE id=?')
                ->execute([...$data, $id]);
        } else {
            db()->prepare('INSERT INTO projects (slug, title_fr, title_ht, title_en, summary_fr, summary_ht, summary_en, status_label, period, status) VALUES (?,?,?,?,?,?,?,?,?,?)')
                ->execute($data);
        }
        flash('success', 'Projet enregistré.');
    }
    redirect('admin/projects.php');
}

$edit = null;
if (isset($_GET['edit'])) {
    $stmt = db()->prepare('SELECT * FROM projects WHERE id = ?');
    $stmt->execute([(int) $_GET['edit']]);
    $edit = $stmt->fetch() ?: null;
}
$rows = db()->query('SELECT * FROM projects ORDER BY id DESC')->fetchAll();
require __DIR__ . '/_layout_top.php';
?>
<details class="mb-4" <?= $edit ? 'open' : '' ?>>
  <summary class="btn btn-outline-primary"><?= $edit ? 'Modifier' : 'Nouveau projet' ?></summary>
  <form method="post" class="form-panel mt-3">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= (int) ($edit['id'] ?? 0) ?>">
    <div class="row g-3">
      <div class="col-md-3"><label class="form-label">Slug *</label><input name="slug" class="form-control" required value="<?= e($edit['slug'] ?? '') ?>"></div>
      <div class="col-md-3"><label class="form-label">Phase</label>
        <select name="status_label" class="form-select">
          <?php foreach (['now','next','done'] as $s): ?>
          <option value="<?= $s ?>" <?= ($edit['status_label'] ?? '') === $s ? 'selected' : '' ?>><?= $s ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-3"><label class="form-label">Période</label><input name="period" class="form-control" value="<?= e($edit['period'] ?? '') ?>"></div>
      <div class="col-md-3"><label class="form-label">Statut</label>
        <select name="status" class="form-select">
          <?php foreach (['draft','published','archived'] as $s): ?>
          <option value="<?= $s ?>" <?= ($edit['status'] ?? '') === $s ? 'selected' : '' ?>><?= $s ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-4"><label class="form-label">Titre FR *</label><input name="title_fr" class="form-control" required value="<?= e($edit['title_fr'] ?? '') ?>"></div>
      <div class="col-md-4"><label class="form-label">Titre HT</label><input name="title_ht" class="form-control" value="<?= e($edit['title_ht'] ?? '') ?>"></div>
      <div class="col-md-4"><label class="form-label">Titre EN</label><input name="title_en" class="form-control" value="<?= e($edit['title_en'] ?? '') ?>"></div>
      <div class="col-md-4"><label class="form-label">Résumé FR</label><textarea name="summary_fr" class="form-control" rows="2"><?= e($edit['summary_fr'] ?? '') ?></textarea></div>
      <div class="col-md-4"><label class="form-label">Résumé HT</label><textarea name="summary_ht" class="form-control" rows="2"><?= e($edit['summary_ht'] ?? '') ?></textarea></div>
      <div class="col-md-4"><label class="form-label">Résumé EN</label><textarea name="summary_en" class="form-control" rows="2"><?= e($edit['summary_en'] ?? '') ?></textarea></div>
      <div class="col-12"><button class="btn btn-primary">Enregistrer</button></div>
    </div>
  </form>
</details>
<table class="table table-sm">
  <thead><tr><th>ID</th><th>Titre</th><th>Phase</th><th>Statut</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($rows as $r): ?>
  <tr>
    <td><?= (int) $r['id'] ?></td>
    <td><?= e($r['title_fr']) ?></td>
    <td><?= e($r['status_label']) ?></td>
    <td><?= status_badge($r['status']) ?></td>
    <td><a href="?edit=<?= (int) $r['id'] ?>">Éditer</a></td>
  </tr>
  <?php endforeach; ?>
  </tbody>
</table>
<?php require __DIR__ . '/_layout_bottom.php'; ?>
