<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/admin_schemas.php';
require_permission('newsletter');

if (is_post()) {
    if (!verify_csrf($_POST['_csrf'] ?? null)) {
        flash('danger', 'Session expirée. Réessayez.');
    } elseif (($c = campaign_find((int) post('id'))) && $c['status'] !== 'sending') {
        db()->prepare('DELETE FROM newsletter_sends WHERE campaign_id = ?')->execute([$c['id']]);
        db()->prepare('DELETE FROM newsletter_campaigns WHERE id = ?')->execute([$c['id']]);
        audit('campaign_delete', $c['subject_fr']);
        flash('success', 'Infolettre supprimée.');
    }
    redirect('admin/campaigns.php');
}

$adminActive = 'newsletter';
$active = (int) db()->query("SELECT COUNT(*) FROM newsletter_subscribers WHERE status = 'active'")->fetchColumn();
if (isset($_GET['edit'])) {
    $c = campaign_find((int) $_GET['edit']);
    if (!$c && (int) $_GET['edit'] > 0) {
        redirect('admin/campaigns.php');
    }
    $id = (int) ($c['id'] ?? 0);
    $adminTitle = $c ? 'Infolettre' : 'Nouvelle infolettre';
    $adminActions = '<a class="btn btn-link px-0" href="campaigns.php">← Infolettres</a>';
    require __DIR__ . '/_layout_top.php';
    if (!$c || $c['status'] === 'draft'):
        $value = [];
        foreach (['subject', 'body'] as $f) {
            foreach (CMS_LANGS as $lang) {
                $value[$f][$lang] = (string) ($c["{$f}_$lang"] ?? '');
            }
        } ?>
    <p class="text-secondary">Chaque abonné reçoit la version dans sa langue. Une langue laissée vide reçoit le français. Le lien de désabonnement est ajouté automatiquement.</p>
    <div data-form="campaign.save" data-extra='<?= e(cms_json(['id' => $id])) ?>' data-fields='<?= e(cms_json(campaign_fields())) ?>' data-value='<?= e(cms_json($value)) ?>'></div>
    <?php endif;
    if ($c): $n = campaign_counts($id); ?>
    <section class="adm-card mt-4" id="envoi" data-id="<?= $id ?>" data-status="<?= $c['status'] ?>">
      <h2><?= $c['status'] === 'draft' ? 'Envoyer' : e($c['subject_fr']) ?></h2>
      <?php if ($c['status'] === 'draft'): ?>
      <p>1. Envoyez-vous d’abord un essai, et relisez-le sur votre téléphone. Enregistrez avant, sinon l’essai montre l’ancienne version.</p>
      <button class="btn btn-outline-secondary mb-3" type="button" data-act="campaign.test" data-body='<?= e(cms_json(['id' => $id])) ?>'><?= icon('mail', 18) ?> M’envoyer un essai</button>
      <p>2. Envoyez à tous les abonnés. Un courriel parti ne peut plus être corrigé.</p>
      <?php if ($active): ?>
      <button class="btn btn-primary" type="button" id="go"><?= icon('mail', 18) ?> Envoyer à <?= $active ?> abonné(s)</button>
      <?php else: ?><p class="text-secondary mb-0">Personne n’est abonné pour l’instant.</p><?php endif; ?>
      <?php else: ?>
      <p><?= e(CAMPAIGN_STATUSES[$c['status']]) ?><?= $c['finished_at'] ? ' ' . e(time_ago($c['finished_at'])) : '' ?>.</p>
      <?php if ($c['status'] === 'sending'): ?><button class="btn btn-primary" type="button" id="go">Reprendre l’envoi</button><?php endif; ?>
      <?php if ($n['failed'] && $c['status'] === 'sent'): ?><button class="btn btn-outline-secondary" type="button" id="retry">Réessayer les <?= $n['failed'] ?> échec(s)</button><?php endif; ?>
      <?php endif; ?>
      <div id="progress"<?= $c['status'] === 'draft' ? ' hidden' : '' ?> class="mt-3">
        <progress class="adm-progress" max="1" value="0" aria-label="Avancement de l’envoi"></progress>
        <p role="status" class="mb-0"></p>
      </div>
      <?php if ($n['failed']):
        $stmt = db()->prepare("SELECT s.email, n.error FROM newsletter_sends n JOIN newsletter_subscribers s ON s.id = n.subscriber_id WHERE n.campaign_id = ? AND n.status = 'failed' LIMIT 100");
        $stmt->execute([$id]); ?>
      <details class="mt-3"><summary>Voir les échecs</summary><ul class="mt-2 mb-0"><?php foreach ($stmt as $f): ?><li><?= e($f['email']) ?> : <?= e((string) $f['error']) ?></li><?php endforeach; ?></ul></details>
      <?php endif; ?>
    </section>
    <script nonce="<?= csp_nonce() ?>">
    addEventListener('DOMContentLoaded', () => {
      const box = document.getElementById('envoi'), id = +box.dataset.id, wrap = document.getElementById('progress'), bar = wrap.querySelector('progress'), text = wrap.querySelector('[role=status]');
      const show = (n) => { const total = n.pending + n.sending + n.sent + n.failed + n.skipped; bar.max = total || 1; bar.value = total - n.pending - n.sending; text.textContent = `${n.sent} envoyé(s) sur ${total}` + (n.failed ? `, ${n.failed} échec(s)` : '') + (n.skipped ? `, ${n.skipped} désabonné(s) entre-temps` : '') + '.'; };
      show(<?= cms_json($n) ?>);
      let running = false;
      addEventListener('beforeunload', (e) => { if (running) e.preventDefault(); });
      const run = async (first) => {
        running = true; wrap.hidden = false; box.querySelectorAll('button').forEach((b) => { b.disabled = true; });
        try {
          if (first) show((await RJE.api(first, { id })).counts);
          for (;;) {
            const d = await RJE.api('campaign.batch', { id }); show(d.counts);
            if (d.stopped) throw new Error(`Envoi arrêté : ${d.stopped}. Rien n’est perdu : réessayez plus tard avec « Reprendre l’envoi ».`);
            if (d.done) break;
            await new Promise((r) => setTimeout(r, 1000));
          }
          running = false; location.reload();
        } catch (e) { running = false; RJE.toast(e.message, 'error'); text.textContent = e.message; box.querySelectorAll('button').forEach((b) => { b.disabled = false; }); const go = document.getElementById('go'); if (go) { go.textContent = 'Reprendre l’envoi'; box.dataset.status = 'sending'; } }
      };
      document.getElementById('go')?.addEventListener('click', async () => {
        if (box.dataset.status !== 'draft') return run();
        if (await RJE.confirmAsk('Envoyer cette infolettre à <?= $active ?> abonné(s) maintenant ? Gardez cette page ouverte pendant l’envoi.', 'Envoyer')) run('campaign.start');
      });
      document.getElementById('retry')?.addEventListener('click', () => run('campaign.retry'));
    });
    </script>
    <?php endif;
    require __DIR__ . '/_layout_bottom.php';
    return;
}

$rows = db()->query("SELECT c.*, (SELECT COUNT(*) FROM newsletter_sends n WHERE n.campaign_id = c.id AND n.status = 'sent') AS sent FROM newsletter_campaigns c ORDER BY c.id DESC LIMIT 200")->fetchAll();
$adminTitle = 'Infolettre';
require __DIR__ . '/_layout_top.php';
?>
<nav class="adm-tabs" aria-label="Infolettre"><a href="campaigns.php" class="active" aria-current="page">Infolettres <span><?= count($rows) ?></span></a><a href="newsletter.php">Abonnés <span><?= $active ?></span></a></nav>
<div class="adm-toolbar"><a class="btn btn-primary" href="?edit=0"><?= icon('plus', 18) ?> Nouvelle infolettre</a></div>
<?php if (!$rows): ?><div class="adm-empty"><?= icon('mail', 36) ?><p>Aucune infolettre écrite pour l’instant.</p></div><?php endif; ?>
<ul class="adm-rows">
  <?php foreach ($rows as $r): ?>
  <li>
    <a class="adm-row-main" href="?edit=<?= (int) $r['id'] ?>"><strong><?= e($r['subject_fr']) ?></strong><small><?= $r['status'] === 'draft' ? 'Créée ' . e(time_ago($r['created_at'])) : (int) $r['sent'] . ' envoyé(s), ' . e(time_ago($r['started_at'])) ?></small></a>
    <span class="adm-row-tags"><span class="badge badge-soft badge-soft-<?= ['draft' => 'secondary', 'sending' => 'warning', 'sent' => 'success'][$r['status']] ?>"><?= CAMPAIGN_STATUSES[$r['status']] ?></span></span>
    <?php if ($r['status'] !== 'sending'): ?><form class="adm-row-acts" method="post" data-ask="Supprimer « <?= e($r['subject_fr']) ?> » ?"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $r['id'] ?>"><button class="adm-iconbtn" title="Supprimer" aria-label="Supprimer <?= e($r['subject_fr']) ?>"><?= icon('trash', 18) ?></button></form><?php endif; ?>
  </li>
  <?php endforeach; ?>
</ul>
<?php require __DIR__ . '/_layout_bottom.php'; ?>
