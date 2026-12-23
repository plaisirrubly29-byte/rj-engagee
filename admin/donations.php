<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/admin_schemas.php';
require_permission('donations');

$date = static fn (string $v): ?string => ($o = DateTimeImmutable::createFromFormat('!Y-m-d', $v)) && $o->format('Y-m-d') === $v && $v <= date('Y-m-d') ? $v : null;
if (is_post()) {
    $do = (string) post('do');
    $id = (int) post('id');
    $d = $id ? donation_find('id', $id) : null;
    $self = 'admin/donations.php?id=' . $id;
    if (!verify_csrf($_POST['_csrf'] ?? null)) {
        flash('danger', 'Session expirée. Réessayez.');
        redirect('admin/donations.php');
    }
    $amount = donation_amount((string) post('amount'));
    $currency = isset(DONATION_CURRENCIES[(string) post('currency')]) ? (string) post('currency') : 'HTG';
    $on = $date((string) post('received_at'));
    if (in_array($do, ['add', 'confirm'], true) && (!$amount || !$on)) {
        flash('danger', 'Vérifiez le montant et la date (pas dans le futur).');
        redirect($do === 'add' ? 'admin/donations.php?new=1' : $self);
    }
    if ($do === 'add') {
        $name = mb_substr(trim((string) post('full_name')), 0, 160);
        $email = mb_strtolower(trim((string) post('email')));
        $method = mb_substr(trim((string) post('method')), 0, 120);
        if ($name === '' || $method === '' || ($email !== '' && !validate_email($email))) {
            flash('danger', 'Le nom, le moyen de paiement et un courriel valide (ou vide) sont nécessaires.');
            redirect('admin/donations.php?new=1');
        }
        $id = donation_create(['full_name' => $name, 'email' => $email, 'phone' => mb_substr(trim((string) post('phone')), 0, 40), 'amount' => $amount, 'currency' => $currency, 'method' => $method, 'reference' => mb_substr(trim((string) post('reference')), 0, 120)]);
        $do = 'confirm';
        $self = 'admin/donations.php?id=' . $id;
    } elseif (!$d) {
        redirect('admin/donations.php');
    }
    if ($do === 'confirm') {
        if (!donation_confirm($id, $amount, $currency, $on)) {
            flash('warning', 'Ce don a déjà été traité.');
            redirect($self);
        }
        $d = donation_find('id', $id);
        audit('donation_confirm', $d['receipt_number'] . ' : ' . donation_money($d['amount'], $d['currency']));
        $message = 'Don confirmé, reçu ' . $d['receipt_number'] . '.';
        $type = 'success';
        if (post('mail') && $d['email']) {
            $sent = donation_send_mail($d);
            $message .= $sent['ok'] ? ' Reçu envoyé à ' . $d['email'] . '.' : ' Le courriel n’est pas parti : ' . $sent['error'];
            $type = $sent['ok'] ? 'success' : 'warning';
        }
        flash($type, $message);
    } elseif ($do === 'resend' && $d['status'] === 'received') {
        $sent = donation_send_mail($d);
        flash($sent['ok'] ? 'success' : 'danger', $sent['ok'] ? 'Reçu envoyé à ' . $d['email'] . '.' : 'Le courriel n’est pas parti : ' . $sent['error']);
    } elseif ($do === 'notes') {
        db()->prepare('UPDATE donations SET notes = ? WHERE id = ?')->execute([mb_substr(trim((string) post('notes')), 0, 5000) ?: null, $id]);
        flash('success', 'Notes enregistrées.');
    } elseif ($do === 'reject' || $do === 'cancel') {
        // Un don confirmé ne s'efface pas : il est annulé, et son numéro de reçu reste pris.
        [$from, $to] = $do === 'reject' ? ['declared', 'rejected'] : ['received', 'cancelled'];
        db()->prepare('UPDATE donations SET status = ? WHERE id = ? AND status = ?')->execute([$to, $id, $from]);
        audit('donation_' . $do, ($d['receipt_number'] ?? "ID $id") . ' : ' . donation_money($d['amount'], $d['currency']));
        flash('success', $do === 'reject' ? 'Don marqué « Non retrouvé ». Aucun courriel n’a été envoyé.' : 'Don annulé. Son reçu en ligne l’indique.');
    } elseif ($do === 'delete' && $d['receipt_number'] === null) {
        db()->prepare("DELETE FROM notifications WHERE related_table = 'donations' AND related_id = ?")->execute([$id]);
        db()->prepare('DELETE FROM donations WHERE id = ? AND receipt_number IS NULL')->execute([$id]);
        audit('donation_delete', "ID $id");
        flash('success', 'Déclaration supprimée.');
        redirect('admin/donations.php');
    }
    redirect($self);
}

$adminActive = 'donations';
$back = '<a class="btn btn-link px-0" href="donations.php">← Dons</a>';
$currencies = static function (string $selected): string {
    $html = '';
    foreach (DONATION_CURRENCIES as $code => $label) {
        $html .= '<option value="' . $code . '"' . ($code === $selected ? ' selected' : '') . '>' . $label . '</option>';
    }
    return $html;
};

/* --- Moyens de paiement --- */
if (isset($_GET['settings'])) {
    $adminTitle = 'Moyens de paiement';
    $adminActions = $back;
    require __DIR__ . '/_layout_top.php'; ?>
<p class="text-secondary">Ces informations sont publiques. Vérifiez chaque numéro deux fois : un don envoyé au mauvais compte est difficile à récupérer. À chaque changement, tous les super administrateurs reçoivent un courriel.</p>
<div data-form="donations.save" data-fields='<?= e(cms_json(donation_fields())) ?>' data-value='<?= e(cms_json(cms_clean(donation_fields(), cms_setting_json('donations')))) ?>'></div>
    <?php require __DIR__ . '/_layout_bottom.php';
    return;
}

/* --- Ajouter un don reçu hors du site --- */
if (isset($_GET['new'])) {
    $adminTitle = 'Ajouter un don';
    $adminActions = $back;
    require __DIR__ . '/_layout_top.php'; ?>
<form class="adm-card adm-narrow" method="post">
  <?= csrf_field() ?><input type="hidden" name="do" value="add">
  <p class="text-secondary">Pour un don reçu en espèces, par chèque ou directement. Il est confirmé tout de suite et reçoit un numéro.</p>
  <div class="row g-3">
    <div class="col-sm-6"><label class="form-label" for="d-name">Nom du donateur</label><input class="form-control" id="d-name" name="full_name" required maxlength="160"></div>
    <div class="col-sm-6"><label class="form-label" for="d-email">Courriel (facultatif)</label><input class="form-control" id="d-email" type="email" name="email" maxlength="190"></div>
    <div class="col-sm-6"><label class="form-label" for="d-amount">Montant</label><input class="form-control" id="d-amount" name="amount" required inputmode="decimal" maxlength="14"></div>
    <div class="col-sm-6"><label class="form-label" for="d-cur">Devise</label><select class="form-select" id="d-cur" name="currency"><?= $currencies('HTG') ?></select></div>
    <div class="col-sm-6"><label class="form-label" for="d-method">Moyen de paiement</label><input class="form-control" id="d-method" name="method" required maxlength="120" list="d-methods" value="Espèces"><datalist id="d-methods"><option>Espèces</option><option>Chèque</option><?php foreach (donation_methods() as $m): ?><option><?= e($m['name']['fr']) ?></option><?php endforeach; ?></datalist></div>
    <div class="col-sm-6"><label class="form-label" for="d-ref">Numéro de transaction</label><input class="form-control" id="d-ref" name="reference" maxlength="120"></div>
    <div class="col-sm-6"><label class="form-label" for="d-phone">Téléphone</label><input class="form-control" id="d-phone" type="tel" name="phone" maxlength="40"></div>
    <div class="col-sm-6"><label class="form-label" for="d-date">Reçu le</label><input class="form-control" id="d-date" type="date" name="received_at" required max="<?= date('Y-m-d') ?>" value="<?= date('Y-m-d') ?>"></div>
    <div class="col-12"><div class="form-check"><input class="form-check-input" type="checkbox" id="d-mail" name="mail" value="1" checked><label class="form-check-label" for="d-mail">Envoyer le reçu par courriel, si l’adresse est remplie</label></div></div>
  </div>
  <button class="btn btn-primary mt-3">Enregistrer le don</button>
</form>
    <?php require __DIR__ . '/_layout_bottom.php';
    return;
}

/* --- Fiche --- */
if (isset($_GET['id'])) {
    $d = donation_find('id', (int) $_GET['id']);
    if (!$d) {
        redirect('admin/donations.php');
    }
    db()->prepare("UPDATE notifications SET is_read = 1 WHERE related_table = 'donations' AND related_id = ?")->execute([$d['id']]);
    $twin = db()->prepare('SELECT id, full_name FROM donations WHERE reference = ? AND id <> ? LIMIT 1');
    $twin->execute([(string) $d['reference'], $d['id']]);
    $twin = $d['reference'] ? $twin->fetch() : false;
    $hidden = csrf_field() . '<input type="hidden" name="id" value="' . (int) $d['id'] . '">';
    $adminTitle = 'Don de ' . $d['full_name'];
    $adminActions = $back;
    require __DIR__ . '/_layout_top.php'; ?>
<?php if ($twin): ?><a class="adm-alert" href="?id=<?= (int) $twin['id'] ?>"><?= icon('shield', 20) ?><span>Ce numéro de transaction figure déjà sur le don de <?= e($twin['full_name']) ?>. Vérifiez qu’il ne s’agit pas du même paiement.</span></a><?php endif; ?>
<section class="adm-card adm-narrow">
  <h2><?= e(donation_money($d['amount'], $d['currency'])) ?></h2>
  <p><span class="badge badge-soft badge-soft-<?= ['declared' => 'warning', 'received' => 'success', 'rejected' => 'secondary', 'cancelled' => 'danger'][$d['status']] ?>"><?= DONATION_STATUSES[$d['status']] ?></span></p>
  <table class="table table-sm"><tbody>
    <?php foreach (array_filter(['Reçu' => (string) $d['receipt_number'], 'Moyen de paiement' => $d['method'], 'Numéro de transaction' => (string) $d['reference'], 'Courriel' => (string) $d['email'], 'Téléphone' => (string) $d['phone'], 'Message' => (string) $d['message'], 'Déclaré le' => date('d/m/Y H:i', (int) strtotime($d['created_at'])), 'Argent reçu le' => $d['received_at'] ? date('d/m/Y', (int) strtotime($d['received_at'])) : '']) as $label => $v): ?>
    <tr><th scope="row" class="fw-normal text-secondary"><?= e($label) ?></th><td class="text-break"><?= nl2br(e($v)) ?></td></tr>
    <?php endforeach; ?>
  </tbody></table>
  <?php if ($d['status'] === 'received' || $d['status'] === 'cancelled'): ?>
  <div class="d-flex flex-wrap gap-2">
    <a class="btn btn-outline-secondary" href="<?= e(public_url('index.php?' . http_build_query(['page' => 'receipt', 't' => $d['token'], 'lang' => $d['lang']]))) ?>" target="_blank" rel="noopener">Voir le reçu</a>
    <?php if ($d['status'] === 'received'): ?>
    <?php if ($d['email']): ?><form method="post"><?= $hidden ?><input type="hidden" name="do" value="resend"><button class="btn btn-outline-secondary">Renvoyer le reçu</button></form><?php endif; ?>
    <form method="post" data-ask="Annuler ce don confirmé ? Utilisez ceci pour une erreur ou un remboursement."><?= $hidden ?><input type="hidden" name="do" value="cancel"><button class="btn btn-link text-danger">Annuler le don</button></form>
    <?php endif; ?>
  </div>
  <?php endif; ?>
</section>
<?php if ($d['status'] === 'declared' || $d['status'] === 'rejected'): ?>
<form class="adm-card adm-narrow mt-4" method="post">
  <?= $hidden ?><input type="hidden" name="do" value="confirm">
  <h2>L’argent est arrivé ?</h2>
  <p>Vérifiez sur votre compte, pas seulement sur une capture d’écran. Corrigez le montant s’il est différent.</p>
  <div class="row g-3">
    <div class="col-sm-4"><label class="form-label" for="c-amount">Montant reçu</label><input class="form-control" id="c-amount" name="amount" required inputmode="decimal" value="<?= e(rtrim(rtrim($d['amount'], '0'), '.')) ?>"></div>
    <div class="col-sm-4"><label class="form-label" for="c-cur">Devise</label><select class="form-select" id="c-cur" name="currency"><?= $currencies($d['currency']) ?></select></div>
    <div class="col-sm-4"><label class="form-label" for="c-date">Reçu le</label><input class="form-control" id="c-date" type="date" name="received_at" required max="<?= date('Y-m-d') ?>" value="<?= date('Y-m-d') ?>"></div>
  </div>
  <?php if ($d['email']): ?><div class="form-check mt-3"><input class="form-check-input" type="checkbox" id="c-mail" name="mail" value="1" checked><label class="form-check-label" for="c-mail">Remercier et envoyer le reçu par courriel</label></div><?php endif; ?>
  <button class="btn btn-primary mt-3">Confirmer le don</button>
</form>
<div class="d-flex flex-wrap gap-2 mt-3">
  <?php if ($d['status'] === 'declared'): ?><form method="post" data-ask="Marquer ce don comme non retrouvé ?"><?= $hidden ?><input type="hidden" name="do" value="reject"><button class="btn btn-outline-secondary">Paiement non retrouvé</button></form><?php endif; ?>
  <form method="post" data-ask="Supprimer définitivement cette déclaration ?"><?= $hidden ?><input type="hidden" name="do" value="delete"><button class="btn btn-link text-danger">Supprimer</button></form>
</div>
<?php endif; ?>
<form class="adm-card adm-narrow mt-4" method="post"><?= $hidden ?><input type="hidden" name="do" value="notes"><label class="form-label" for="d-notes">Notes internes</label><textarea class="form-control" id="d-notes" name="notes" rows="3" maxlength="5000"><?= e((string) $d['notes']) ?></textarea><button class="btn btn-outline-secondary mt-2">Enregistrer les notes</button></form>
    <?php require __DIR__ . '/_layout_bottom.php';
    return;
}

/* --- Liste --- */
$filter = isset(DONATION_STATUSES[$_GET['status'] ?? '']) ? (string) $_GET['status'] : '';
if (isset($_GET['export'])) {
    audit('export', 'donations');
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="dons-' . date('Y-m-d') . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, ['Reçu', 'Statut', 'Nom', 'Courriel', 'Téléphone', 'Montant', 'Devise', 'Moyen', 'Transaction', 'Reçu le', 'Déclaré le', 'Notes'], ';', '"', '');
    foreach (db()->query('SELECT * FROM donations ORDER BY id') as $r) {
        fputcsv($out, array_map(static fn (string $v): string => preg_match('/^[=+\-@\t\r]/', $v) ? "'" . $v : $v, [(string) $r['receipt_number'], DONATION_STATUSES[$r['status']], $r['full_name'], (string) $r['email'], (string) $r['phone'], str_replace('.', ',', $r['amount']), $r['currency'], $r['method'], (string) $r['reference'], (string) $r['received_at'], $r['created_at'], (string) $r['notes']]), ';', '"', '');
    }
    exit;
}
$counts = array_map('intval', db()->query('SELECT status, COUNT(*) FROM donations GROUP BY status')->fetchAll(PDO::FETCH_KEY_PAIR));
$totals = db()->query("SELECT currency, SUM(amount) FROM donations WHERE status = 'received' AND YEAR(received_at) = YEAR(CURDATE()) GROUP BY currency ORDER BY currency")->fetchAll(PDO::FETCH_KEY_PAIR);
$perPage = 50;
$total = $filter ? ($counts[$filter] ?? 0) : array_sum($counts);
$p = max(1, (int) ($_GET['p'] ?? 1));
$stmt = db()->prepare('SELECT * FROM donations' . ($filter ? ' WHERE status = ?' : '') . " ORDER BY status = 'declared' DESC, id DESC LIMIT $perPage OFFSET " . ($p - 1) * $perPage);
$stmt->execute($filter ? [$filter] : []);
$rows = $stmt->fetchAll();
$adminTitle = 'Dons';
require __DIR__ . '/_layout_top.php';
?>
<?php if (!donations_open()): ?><a class="adm-alert" href="?settings=1"><?= icon('settings', 20) ?><span>La page de don n’est pas encore ouverte : ajoutez au moins un moyen de paiement.</span></a><?php endif; ?>
<p>Confirmés en <?= date('Y') ?> : <strong><?= e($totals ? implode(', ', array_map('donation_money', $totals, array_keys($totals))) : 'aucun') ?></strong></p>
<div class="adm-toolbar">
  <a class="btn btn-primary" href="?new=1"><?= icon('plus', 18) ?> Ajouter un don</a>
  <a class="btn btn-outline-secondary" href="?settings=1"><?= icon('settings', 18) ?> Moyens de paiement</a>
  <a class="btn btn-outline-secondary" href="?export=1"><?= icon('download', 18) ?> Exporter (CSV)</a>
</div>
<nav class="adm-tabs" aria-label="Filtrer par statut">
  <a href="donations.php"<?= $filter === '' ? ' class="active" aria-current="true"' : '' ?>>Tous <span><?= array_sum($counts) ?></span></a>
  <?php foreach (DONATION_STATUSES as $s => $label): ?><a href="?status=<?= $s ?>"<?= $filter === $s ? ' class="active" aria-current="true"' : '' ?>><?= $label ?> <span><?= $counts[$s] ?? 0 ?></span></a><?php endforeach; ?>
</nav>
<?php if (!$rows): ?><div class="adm-empty"><?= icon('heart', 36) ?><p>Aucun don ici.</p></div><?php endif; ?>
<ul class="adm-rows">
  <?php foreach ($rows as $r): ?>
  <li><a class="adm-row-main" href="?id=<?= (int) $r['id'] ?>"><strong><?= e(donation_money($r['amount'], $r['currency'])) ?>, <?= e($r['full_name']) ?></strong><small><?= e(implode(', ', array_filter([$r['method'], (string) $r['receipt_number'], time_ago($r['created_at'])]))) ?></small></a>
  <span class="adm-row-tags"><span class="badge badge-soft badge-soft-<?= ['declared' => 'warning', 'received' => 'success', 'rejected' => 'secondary', 'cancelled' => 'danger'][$r['status']] ?>"><?= DONATION_STATUSES[$r['status']] ?></span></span></li>
  <?php endforeach; ?>
</ul>
<?= admin_pagination($total, $perPage, $p) ?>
<?php require __DIR__ . '/_layout_bottom.php'; ?>
