<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/backup.php';
require_permission('data'); // super administrateur uniquement

$periods = [12 => '1 an', 24 => '2 ans', 36 => '3 ans'];
if (is_post()) {
    $check = db()->prepare('SELECT password_hash FROM admins WHERE id = ?');
    $check->execute([(int) admin_user()['id']]);
    if (!verify_csrf($_POST['_csrf'] ?? null)) {
        flash('danger', 'Session expirée. Réessayez.');
    } elseif (!rate_limit('data_password', 8, 900)) {
        flash('danger', 'Trop de tentatives. Réessayez dans 15 minutes.');
    } elseif (!password_verify((string) post('password'), (string) $check->fetchColumn())) {
        flash('danger', 'Mot de passe incorrect. Rien n’a été fait.');
    } elseif (post('do') === 'backup') {
        try {
            backup_download(post('media') === '1' && class_exists('ZipArchive'));
        } catch (Throwable $e) {
            error_log('[RJE] Sauvegarde : ' . $e->getMessage());
            flash('danger', 'La sauvegarde a échoué : ' . $e->getMessage());
        }
    } elseif (post('do') === 'purge' && isset($periods[(int) post('months')])) {
        $n = array_sum(purge_requests((int) post('months'), true));
        audit('purge', "$n demande(s) archivée(s) depuis plus de " . $periods[(int) post('months')]);
        flash('success', "$n demande(s) supprimée(s) définitivement.");
    }
    redirect('admin/data.php');
}

$last = db()->query("SELECT created_at FROM audit_log WHERE action = 'backup' ORDER BY id DESC LIMIT 1")->fetchColumn();
$files = array_filter(glob(cms_upload_dir() . '/*') ?: [], 'is_file');
$size = array_sum(array_map('filesize', $files));
$old = array_map(static fn (int $m): array => purge_requests($m, false), array_combine(array_keys($periods), array_keys($periods)));
$adminTitle = 'Sauvegarde et données';
$adminActive = 'data';
require __DIR__ . '/_layout_top.php';
?>
<div class="adm-narrow">
  <section class="adm-card">
    <h2 class="adm-h2 mt-0">Télécharger une sauvegarde</h2>
    <p><?= $last ? 'Dernière sauvegarde : <strong>' . e(time_ago((string) $last)) . '</strong>.' : '<strong>Aucune sauvegarde faite depuis cette page.</strong>' ?> Faites-en une par semaine, et avant chaque mise à jour du site.</p>
    <p class="text-secondary">Le fichier contient les données personnelles des membres et des visiteurs. Gardez-le dans un endroit protégé, et ne l’envoyez pas par courriel ou WhatsApp.</p>
    <form method="post">
      <?= csrf_field() ?><input type="hidden" name="do" value="backup">
      <?php if (class_exists('ZipArchive')): ?>
      <div class="form-check mb-3"><input class="form-check-input" type="checkbox" name="media" value="1" id="b-media" checked><label class="form-check-label" for="b-media">Inclure les photos et documents (<?= count($files) ?> fichiers, <?= e(number_format($size / 1048576, 1, ',', ' ')) ?> Mo)</label></div>
      <?php else: ?><p class="text-secondary">Ce serveur ne peut pas créer d’archive : seule la base est incluse. Copiez aussi le dossier <strong>uploads</strong> depuis hPanel.</p><?php endif; ?>
      <label class="form-label" for="b-pass">Votre mot de passe</label>
      <input class="form-control mb-3" id="b-pass" type="password" name="password" required autocomplete="current-password">
      <button class="btn btn-primary" type="submit"><?= icon('download', 18) ?> Télécharger</button>
    </form>
    <details class="mt-4"><summary>Comment restaurer une sauvegarde ?</summary>
      <ol class="mt-2">
        <li>Décompressez le fichier ZIP.</li>
        <li>Dans hPanel, ouvrez phpMyAdmin sur la base du site, puis « Importer » et choisissez <strong>base-de-donnees.sql</strong>. Le contenu actuel est remplacé.</li>
        <li>Copiez les dossiers <strong>uploads</strong> et <strong>storage/members</strong> dans ceux du site.</li>
      </ol>
    </details>
  </section>

  <section class="adm-card mt-4">
    <h2 class="adm-h2 mt-0">Supprimer les anciennes demandes</h2>
    <p>Supprime définitivement les demandes <strong>archivées</strong>, et les adhésions <strong>non retenues</strong>, qui n’ont plus bougé depuis la durée choisie, ainsi que les inscriptions aux événements plus anciens. Le registre des membres n’est jamais concerné.</p>
    <form method="post">
      <?= csrf_field() ?><input type="hidden" name="do" value="purge">
      <label class="form-label" for="p-months">Sans activité depuis plus de</label>
      <select class="form-select mb-3" id="p-months" name="months">
        <?php foreach ($periods as $m => $label): ?><option value="<?= $m ?>"><?= e($label) ?> : <?= array_sum($old[$m]) ?> demande(s)</option><?php endforeach; ?>
      </select>
      <label class="form-label" for="p-pass">Votre mot de passe</label>
      <input class="form-control mb-3" id="p-pass" type="password" name="password" required autocomplete="current-password">
      <button class="btn btn-outline-danger" type="submit"<?= array_sum($old[12]) ? '' : ' disabled' ?>><?= icon('trash', 18) ?> Supprimer définitivement</button>
    </form>
  </section>
</div>
<?php require __DIR__ . '/_layout_bottom.php'; ?>
