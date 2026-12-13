<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';
require_admin();

$adminTitle = 'Actualités';
$adminActive = 'news';

if (is_post() && verify_csrf($_POST['_csrf'] ?? null)) {
    $id = (int) post('id');
    $data = [
        trim((string) post('slug')),
        trim((string) post('title_fr')),
        trim((string) post('title_ht')) ?: null,
        trim((string) post('title_en')) ?: null,
        trim((string) post('excerpt_fr')) ?: null,
        trim((string) post('excerpt_ht')) ?: null,
        trim((string) post('excerpt_en')) ?: null,
        trim((string) post('content_fr')) ?: null,
        post('published_at') ?: null,
        in_array(post('status'), ['draft','published','archived'], true) ? post('status') : 'draft',
    ];
    if ($data[0] && $data[1]) {
        if ($id > 0) {
            db()->prepare('UPDATE news SET slug=?, title_fr=?, title_ht=?, title_en=?, excerpt_fr=?, excerpt_ht=?, excerpt_en=?, content_fr=?, published_at=?, status=? WHERE id=?')
                ->execute([...$data, $id]);
        } else {
            db()->prepare('INSERT INTO news (slug, title_fr, title_ht, title_en, excerpt_fr, excerpt_ht, excerpt_en, content_fr, published_at, status) VALUES (?,?,?,?,?,?,?,?,?,?)')
                ->execute($data);
        }
        flash('success', 'Actualité enregistrée.');
    }
    redirect('admin/news.php');
}

$edit = null;
if (isset($_GET['edit'])) {
    $stmt = db()->prepare('SELECT * FROM news WHERE id = ?');
    $stmt->execute([(int) $_GET['edit']]);
    $edit = $stmt->fetch() ?: null;
}
$rows = db()->query('SELECT * FROM news ORDER BY published_at DESC, id DESC')->fetchAll();
require __DIR__ . '/_layout_top.php';
?>
<details class="mb-4" <?= $edit ? 'open' : '' ?>>
  <summary class="btn btn-outline-primary"><?= $edit ? 'Modifier' : 'Nouvelle actualité' ?></summary>
  <form method="post" class="form-panel mt-3">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= (int) ($edit['id'] ?? 0) ?>">
    <div class="row g-3">
      <div class="col-md-4"><label class="form-label">Slug *</label><input name="slug" class="form-control" required value="<?= e($edit['slug'] ?? '') ?>"></div>
      <div class="col-md-4"><label class="form-label">Date publication</label><input type="date" name="published_at" class="form-control" value="<?= e($edit['published_at'] ?? date('Y-m-d')) ?>"></div>
      <div class="col-md-4"><label class="form-label">Statut</label>
        <select name="status" class="form-select">
          <?php foreach (['draft','published','archived'] as $s): ?>
          <option value="<?= $s ?>" <?= ($edit['status'] ?? '') === $s ? 'selected' : '' ?>><?= $s ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-4"><label class="form-label">Titre FR *</label><input name="title_fr" class="form-control" required value="<?= e($edit['title_fr'] ?? '') ?>"></div>
      <div class="col-md-4"><label class="form-label">Titre HT</label><input name="title_ht" class="form-control" value="<?= e($edit['title_ht'] ?? '') ?>"></div>
      <div class="col-md-4"><label class="form-label">Titre EN</label><input name="title_en" class="form-control" value="<?= e($edit['title_en'] ?? '') ?>"></div>
      <div class="col-md-4"><label class="form-label">Extrait FR</label><textarea name="excerpt_fr" class="form-control" rows="2"><?= e($edit['excerpt_fr'] ?? '') ?></textarea></div>
      <div class="col-md-4"><label class="form-label">Extrait HT</label><textarea name="excerpt_ht" class="form-control" rows="2"><?= e($edit['excerpt_ht'] ?? '') ?></textarea></div>
      <div class="col-md-4"><label class="form-label">Extrait EN</label><textarea name="excerpt_en" class="form-control" rows="2"><?= e($edit['excerpt_en'] ?? '') ?></textarea></div>
      <div class="col-12"><label class="form-label">Contenu FR</label><textarea name="content_fr" class="form-control" rows="5"><?= e($edit['content_fr'] ?? '') ?></textarea></div>
      <div class="col-12"><button class="btn btn-primary">Enregistrer</button></div>
    </div>
  </form>
</details>
<table class="table table-sm">
  <thead><tr><th>ID</th><th>Titre</th><th>Date</th><th>Statut</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($rows as $r): ?>
  <tr>
    <td><?= (int) $r['id'] ?></td>
    <td><?= e($r['title_fr']) ?></td>
    <td><?= e((string) $r['published_at']) ?></td>
    <td><?= status_badge($r['status']) ?></td>
    <td><a href="?edit=<?= (int) $r['id'] ?>">Éditer</a></td>
  </tr>
  <?php endforeach; ?>
  </tbody>
</table>
<?php require __DIR__ . '/_layout_bottom.php'; ?>
