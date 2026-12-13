<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';
require_admin();

$adminTitle = 'Formations';
$adminActive = 'formations';

if (is_post() && verify_csrf($_POST['_csrf'] ?? null)) {
    $action = (string) post('action');
    if ($action === 'save') {
        $id = (int) post('id');
        $data = [
            trim((string) post('slug')),
            trim((string) post('title_fr')),
            trim((string) post('title_ht')) ?: null,
            trim((string) post('title_en')) ?: null,
            trim((string) post('summary_fr')) ?: null,
            trim((string) post('summary_ht')) ?: null,
            trim((string) post('summary_en')) ?: null,
            trim((string) post('content_fr')) ?: null,
            trim((string) post('location')) ?: null,
            trim((string) post('cover_image')) ?: null,
            post('start_date') ?: null,
            in_array(post('status'), ['draft','published','archived'], true) ? post('status') : 'draft',
        ];
        if ($data[0] && $data[1]) {
            if ($id > 0) {
                db()->prepare('UPDATE formations SET slug=?, title_fr=?, title_ht=?, title_en=?, summary_fr=?, summary_ht=?, summary_en=?, content_fr=?, location=?, cover_image=?, start_date=?, status=? WHERE id=?')
                    ->execute([...$data, $id]);
            } else {
                db()->prepare('INSERT INTO formations (slug, title_fr, title_ht, title_en, summary_fr, summary_ht, summary_en, content_fr, location, cover_image, start_date, status) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)')
                    ->execute($data);
            }
            audit('formation_save', $data[1]);
            flash('success', 'Formation enregistrée.');
        }
    }
    redirect('admin/formations.php');
}

$edit = null;
if (isset($_GET['edit'])) {
    $stmt = db()->prepare('SELECT * FROM formations WHERE id = ?');
    $stmt->execute([(int) $_GET['edit']]);
    $edit = $stmt->fetch() ?: null;
}

$rows = db()->query('SELECT * FROM formations ORDER BY id DESC')->fetchAll();
require __DIR__ . '/_layout_top.php';
?>

<details class="mb-4" <?= $edit ? 'open' : '' ?>>
  <summary class="btn btn-outline-primary"><?= $edit ? 'Modifier' : 'Nouvelle formation' ?></summary>
  <form method="post" class="form-panel mt-3">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="save">
    <input type="hidden" name="id" value="<?= (int) ($edit['id'] ?? 0) ?>">
    <div class="row g-3">
      <div class="col-md-4"><label class="form-label">Slug *</label><input name="slug" class="form-control" required value="<?= e($edit['slug'] ?? '') ?>"></div>
      <div class="col-md-4"><label class="form-label">Statut</label>
        <select name="status" class="form-select">
          <?php foreach (['draft','published','archived'] as $s): ?>
          <option value="<?= $s ?>" <?= ($edit['status'] ?? '') === $s ? 'selected' : '' ?>><?= $s ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-4"><label class="form-label">Date début</label><input type="date" name="start_date" class="form-control" value="<?= e($edit['start_date'] ?? '') ?>"></div>
      <div class="col-md-4"><label class="form-label">Titre FR *</label><input name="title_fr" class="form-control" required value="<?= e($edit['title_fr'] ?? '') ?>"></div>
      <div class="col-md-4"><label class="form-label">Titre HT</label><input name="title_ht" class="form-control" value="<?= e($edit['title_ht'] ?? '') ?>"></div>
      <div class="col-md-4"><label class="form-label">Titre EN</label><input name="title_en" class="form-control" value="<?= e($edit['title_en'] ?? '') ?>"></div>
      <div class="col-md-6"><label class="form-label">Lieu</label><input name="location" class="form-control" value="<?= e($edit['location'] ?? '') ?>"></div>
      <div class="col-md-6"><label class="form-label">Image (fichier dans assets/img)</label><input name="cover_image" class="form-control" placeholder="formation-mentorat.png" value="<?= e($edit['cover_image'] ?? '') ?>"></div>
      <div class="col-md-4"><label class="form-label">Résumé FR</label><textarea name="summary_fr" class="form-control" rows="2"><?= e($edit['summary_fr'] ?? '') ?></textarea></div>
      <div class="col-md-4"><label class="form-label">Résumé HT</label><textarea name="summary_ht" class="form-control" rows="2"><?= e($edit['summary_ht'] ?? '') ?></textarea></div>
      <div class="col-md-4"><label class="form-label">Résumé EN</label><textarea name="summary_en" class="form-control" rows="2"><?= e($edit['summary_en'] ?? '') ?></textarea></div>
      <div class="col-12"><label class="form-label">Contenu FR</label><textarea name="content_fr" class="form-control" rows="4"><?= e($edit['content_fr'] ?? '') ?></textarea></div>
      <div class="col-12"><button class="btn btn-primary">Enregistrer</button></div>
    </div>
  </form>
</details>

<table class="table table-sm">
  <thead><tr><th>ID</th><th>Titre</th><th>Statut</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($rows as $r): ?>
  <tr>
    <td><?= (int) $r['id'] ?></td>
    <td><?= e($r['title_fr']) ?></td>
    <td><?= status_badge($r['status']) ?></td>
    <td><a href="?edit=<?= (int) $r['id'] ?>">Éditer</a></td>
  </tr>
  <?php endforeach; ?>
  </tbody>
</table>
<?php require __DIR__ . '/_layout_bottom.php'; ?>
