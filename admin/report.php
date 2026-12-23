<?php
/** Rapport d'activité pour la Direction : des totaux uniquement, aucune donnée personnelle. */
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';
require_permission('report');

$valid = static fn (mixed $d): ?DateTimeImmutable => is_string($d) && ($o = DateTimeImmutable::createFromFormat('!Y-m-d', $d)) && $o->format('Y-m-d') === $d ? $o : null;
$today = new DateTimeImmutable('today');
$quarter = $today->setDate((int) $today->format('Y'), intdiv((int) $today->format('n') - 1, 3) * 3 + 1, 1);
$presets = [
    'Ce mois' => [$today->modify('first day of this month'), $today],
    'Mois dernier' => [$today->modify('first day of last month'), $today->modify('last day of last month')],
    'Ce trimestre' => [$quarter, $today],
    'Cette année' => [$today->setDate((int) $today->format('Y'), 1, 1), $today],
];
$from = $valid($_GET['from'] ?? null) ?? $quarter;
$to = $valid($_GET['to'] ?? null) ?? $today;
if ($to < $from) {
    [$from, $to] = [$to, $from];
}
$days = $from->diff($to)->days + 1;
$previous = [$from->modify("-$days days"), $from->modify('-1 day')];

$count = static function (string $sql, array $range): int {
    $stmt = db()->prepare($sql);
    $stmt->execute([$range[0]->format('Y-m-d'), $range[1]->format('Y-m-d')]);
    return (int) $stmt->fetchColumn();
};
$created = static fn (string $table, string $more = ''): string => "SELECT COUNT(*) FROM $table WHERE created_at >= ? AND created_at < DATE_ADD(?, INTERVAL 1 DAY) $more";
$eventsSql = "FROM events e JOIN event_registrations r ON r.event_id = e.id WHERE e.status <> 'draft' AND e.event_date BETWEEN ? AND ?";
$measures = [
    'Membres' => [
        'Demandes d’adhésion reçues' => $created('membership_requests'),
        'Nouveaux membres' => 'SELECT COUNT(*) FROM members WHERE joined_at BETWEEN ? AND ?',
    ],
    'Activités' => [
        'Événements organisés' => "SELECT COUNT(*) FROM events WHERE status <> 'draft' AND event_date BETWEEN ? AND ?",
        'Inscrits confirmés' => "SELECT COUNT(*) $eventsSql AND r.status = 'confirmed'",
        'Présents' => "SELECT COUNT(*) $eventsSql AND r.attended = 1",
        'Formations commencées' => "SELECT COUNT(*) FROM formations WHERE status <> 'draft' AND start_date BETWEEN ? AND ?",
        'Demandes de formation' => $created('formation_requests'),
    ],
    'Dons confirmés' => [
        'Nombre de dons' => "SELECT COUNT(*) FROM donations WHERE status = 'received' AND received_at BETWEEN ? AND ?",
    ] + array_combine(
        array_map(static fn (string $label): string => 'Total en ' . lcfirst($label), DONATION_CURRENCIES),
        array_map(static fn (string $code): string => "SELECT COALESCE(ROUND(SUM(amount)), 0) FROM donations WHERE status = 'received' AND currency = '$code' AND received_at BETWEEN ? AND ?", array_keys(DONATION_CURRENCIES))
    ),
    'Communication' => [
        'Actualités publiées' => "SELECT COUNT(*) FROM news WHERE status = 'published' AND published_at BETWEEN ? AND ?",
        'Messages reçus' => $created('contact_messages'),
        'Propositions de partenariat' => $created('partnership_requests'),
        'Nouveaux abonnés à l’infolettre' => $created('newsletter_subscribers', "AND status = 'active'"),
        'Courriels d’infolettre envoyés' => "SELECT COUNT(*) FROM newsletter_sends WHERE status = 'sent' AND updated_at >= ? AND updated_at < DATE_ADD(?, INTERVAL 1 DAY)",
    ],
];
foreach ($measures as &$group) {
    foreach ($group as &$sql) {
        $sql = [$count($sql, [$from, $to]), $count($sql, $previous)];
    }
}
unset($group, $sql);
$stmt = db()->prepare("SELECT e.title_fr, e.event_date, SUM(r.status = 'confirmed') AS registered, SUM(r.attended) AS attended FROM events e LEFT JOIN event_registrations r ON r.event_id = e.id WHERE e.status <> 'draft' AND e.event_date BETWEEN ? AND ? GROUP BY e.id, e.title_fr, e.event_date ORDER BY e.event_date");
$stmt->execute([$from->format('Y-m-d'), $to->format('Y-m-d')]);
$events = $stmt->fetchAll();
$rate = static fn (int $part, int $all): string => $all ? round($part / $all * 100) . ' %' : '—';

$members = (int) db()->query("SELECT COUNT(*) FROM members WHERE status = 'active'")->fetchColumn();
$poles = db()->query("SELECT COALESCE(NULLIF(pole, ''), 'Non précisé') AS p, COUNT(*) FROM members WHERE status = 'active' GROUP BY p ORDER BY COUNT(*) DESC, p")->fetchAll(PDO::FETCH_KEY_PAIR);
$accounts = db()->query('SELECT COUNT(*) AS n, COALESCE(SUM(totp_secret IS NOT NULL), 0) AS safe FROM admins WHERE is_active = 1')->fetch();
$backup = db()->query("SELECT MAX(created_at) FROM audit_log WHERE action = 'backup'")->fetchColumn();
$pending = 0;
foreach (['membership_requests', 'formation_requests', 'partnership_requests', 'contact_messages'] as $table) {
    $pending += (int) db()->query("SELECT COUNT(*) FROM $table WHERE status = 'received'")->fetchColumn();
}
$now = [
    'Membres actifs' => (string) $members,
    'Demandes en attente' => (string) $pending,
    'Comptes en double authentification' => $accounts['safe'] . ' sur ' . $accounts['n'],
    'Dernière sauvegarde' => $backup ? date('d/m/Y', (int) strtotime($backup)) : 'Jamais',
];
$period = $from->format('d/m/Y') . ' – ' . $to->format('d/m/Y');

if (isset($_GET['export'])) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="rapport-' . $from->format('Y-m-d') . '-' . $to->format('Y-m-d') . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    $line = static fn (array $cells) => fputcsv($out, array_map(static fn (mixed $v): string => preg_match('/^[=+\-@\t\r]/', (string) $v) ? "'" . $v : (string) $v, $cells), ';', '"', '');
    $line(['Indicateur', $period, 'Période précédente']);
    foreach ($measures as $group) {
        foreach ($group as $label => [$n, $before]) {
            $line([$label, $n, $before]);
        }
    }
    foreach ($now as $label => $v) {
        $line([$label . ' (aujourd’hui)', $v]);
    }
    foreach ($poles as $pole => $n) {
        $line(['Membres actifs : ' . $pole, $n]);
    }
    $line(['Événement', 'Inscrits', 'Présents']);
    foreach ($events as $ev) {
        $line([$ev['title_fr'] . ' (' . date('d/m/Y', (int) strtotime($ev['event_date'])) . ')', (int) $ev['registered'], (int) $ev['attended']]);
    }
    exit;
}
$adminTitle = 'Rapport d’activité';
$adminActive = 'report';
require __DIR__ . '/_layout_top.php';
?>
<form class="adm-toolbar adm-noprint">
  <div><label class="form-label" for="r-from">Du</label><input class="form-control" id="r-from" type="date" name="from" value="<?= $from->format('Y-m-d') ?>"></div>
  <div><label class="form-label" for="r-to">Au</label><input class="form-control" id="r-to" type="date" name="to" value="<?= $to->format('Y-m-d') ?>"></div>
  <button class="btn btn-primary align-self-end">Afficher</button>
  <button class="btn btn-outline-secondary align-self-end" type="button" onclick="print()">Imprimer ou PDF</button>
  <a class="btn btn-outline-secondary align-self-end" href="?<?= e(http_build_query(['from' => $from->format('Y-m-d'), 'to' => $to->format('Y-m-d'), 'export' => 1])) ?>"><?= icon('download', 18) ?> CSV</a>
</form>
<nav class="adm-tabs adm-noprint" aria-label="Périodes">
  <?php foreach ($presets as $label => [$a, $b]): $on = $a == $from && $b == $to; ?><a href="?<?= e(http_build_query(['from' => $a->format('Y-m-d'), 'to' => $b->format('Y-m-d')])) ?>"<?= $on ? ' class="active" aria-current="true"' : '' ?>><?= $label ?></a><?php endforeach; ?>
</nav>
<p><strong><?= e($period) ?></strong>, comparé à la période de même durée juste avant (<?= $previous[0]->format('d/m/Y') ?> – <?= $previous[1]->format('d/m/Y') ?>).</p>
<div class="adm-stats">
  <?php foreach ($now as $label => $v): ?><div class="adm-stat"><span class="adm-stat-label"><?= e($label) ?></span><strong><?= e($v) ?></strong><span class="adm-stat-sub">aujourd’hui</span></div><?php endforeach; ?>
</div>
<div class="adm-cols">
  <?php foreach ($measures as $title => $group): ?>
  <section class="adm-card"><h2><?= e($title) ?></h2>
    <table class="table table-sm mb-0"><thead><tr><th scope="col">Indicateur</th><th scope="col" class="text-end">Période</th><th scope="col" class="text-end">Avant</th></tr></thead><tbody>
      <?php foreach ($group as $label => [$n, $before]): ?><tr><th scope="row" class="fw-normal"><?= e($label) ?></th><td class="text-end"><strong><?= $n ?></strong></td><td class="text-end text-secondary"><?= $before ?></td></tr><?php endforeach; ?>
      <?php if ($title === 'Activités'): [$in, $inBefore] = $group['Inscrits confirmés']; [$at, $atBefore] = $group['Présents']; ?><tr><th scope="row" class="fw-normal">Taux de présence</th><td class="text-end"><strong><?= $rate($at, $in) ?></strong></td><td class="text-end text-secondary"><?= $rate($atBefore, $inBefore) ?></td></tr><?php endif; ?>
    </tbody></table>
  </section>
  <?php endforeach; ?>
  <section class="adm-card"><h2>Membres actifs par pôle</h2>
    <?php if (!$poles): ?><p class="text-secondary mb-0">Le registre est vide.</p><?php else: ?>
    <table class="table table-sm mb-0"><tbody><?php foreach ($poles as $pole => $n): ?><tr><th scope="row" class="fw-normal"><?= e((string) $pole) ?></th><td class="text-end"><strong><?= (int) $n ?></strong></td></tr><?php endforeach; ?></tbody></table><?php endif; ?>
  </section>
</div>
<?php if ($events): ?>
<section class="adm-card mt-4"><h2>Événements de la période</h2>
  <table class="table table-sm mb-0"><thead><tr><th scope="col">Événement</th><th scope="col" class="text-end">Inscrits</th><th scope="col" class="text-end">Présents</th><th scope="col" class="text-end">Présence</th></tr></thead><tbody>
    <?php foreach ($events as $ev): ?><tr><th scope="row" class="fw-normal"><?= e($ev['title_fr']) ?>, <?= date('d/m/Y', (int) strtotime($ev['event_date'])) ?></th><td class="text-end"><?= (int) $ev['registered'] ?></td><td class="text-end"><?= (int) $ev['attended'] ?></td><td class="text-end"><?= $rate((int) $ev['attended'], (int) $ev['registered']) ?></td></tr><?php endforeach; ?>
  </tbody></table>
</section>
<?php endif; ?>
<?php require __DIR__ . '/_layout_bottom.php'; ?>
