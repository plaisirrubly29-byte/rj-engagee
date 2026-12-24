<?php
/**
 * Dons. Le site ne reçoit jamais d'argent ni de numéro de carte : le donateur paie avec le moyen
 * de son choix, déclare son don, puis l'équipe confirme quand l'argent est arrivé.
 */

declare(strict_types=1);

const DONATION_STATUSES = ['declared' => 'À vérifier', 'received' => 'Reçu', 'rejected' => 'Non retrouvé', 'cancelled' => 'Annulé'];
const DONATION_CURRENCIES = ['HTG' => 'Gourdes (HTG)', 'USD' => 'Dollars US (USD)', 'CAD' => 'Dollars canadiens (CAD)', 'EUR' => 'Euros (EUR)'];

function donations_install(): void
{
    db()->exec("CREATE TABLE IF NOT EXISTS donations (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT,
        receipt_number VARCHAR(20) NULL,
        full_name VARCHAR(160) NOT NULL,
        email VARCHAR(190) NULL,
        phone VARCHAR(40) NULL,
        amount DECIMAL(12,2) NOT NULL,
        currency CHAR(3) NOT NULL,
        method VARCHAR(120) NOT NULL,
        reference VARCHAR(120) NULL,
        message TEXT NULL,
        notes TEXT NULL,
        status ENUM('declared','received','rejected','cancelled') NOT NULL DEFAULT 'declared',
        received_at DATE NULL,
        token CHAR(40) NOT NULL,
        lang CHAR(2) NOT NULL DEFAULT 'fr',
        ip_address VARCHAR(45) NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (id), UNIQUE KEY uq_donation_receipt (receipt_number), UNIQUE KEY uq_donation_token (token),
        KEY idx_donation_status (status, received_at), KEY idx_donation_email (email)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
}

/** Moyens de paiement affichés sur le site. */
function donation_methods(): array
{
    return array_values(array_filter(cms_setting_json('donations')['methods'] ?? [], static fn (array $m): bool => !empty($m['visible']) && $m['name']['fr'] !== ''));
}

/** Le lien « Faire un don » n'apparaît que si l'on peut vraiment donner. */
function donations_open(): bool
{
    return donation_methods() !== [];
}

function donation_text(array $values, ?string $lang = null): string
{
    return (string) (($values[$lang ?? current_lang()] ?? '') ?: ($values['fr'] ?? ''));
}

/** « 1 000,50 » => « 1000.50 » ; null si ce n'est pas un montant. */
function donation_amount(string $value): ?string
{
    $value = str_replace(',', '.', (string) preg_replace('/[\s\x{00A0}\x{202F}]/u', '', $value));
    return preg_match('/^\d{1,8}(\.\d{1,2})?$/', $value) && (float) $value > 0 ? $value : null;
}

function donation_money(string|float $amount, string $currency): string
{
    return preg_replace('/,00$/', '', number_format((float) $amount, 2, ',', ' ')) . ' ' . $currency;
}

function donation_find(string $by, string|int $value): ?array
{
    $stmt = db()->prepare('SELECT * FROM donations WHERE ' . ($by === 'token' ? 'token' : 'id') . ' = ?');
    $stmt->execute([$value]);
    return $stmt->fetch() ?: null;
}

function donation_create(array $d): int
{
    db()->prepare('INSERT INTO donations (full_name, email, phone, amount, currency, method, reference, message, notes, token, lang, ip_address) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')
        ->execute([$d['full_name'], $d['email'] ?: null, $d['phone'] ?: null, $d['amount'], $d['currency'], $d['method'], $d['reference'] ?: null, $d['message'] ?? null, $d['notes'] ?? null, bin2hex(random_bytes(20)), $d['lang'] ?? 'fr', $d['ip'] ?? null]);
    return (int) db()->lastInsertId();
}

/** Confirme un don et lui donne un numéro de reçu. false s'il est déjà traité (double clic, deux personnes). */
function donation_confirm(int $id, string $amount, string $currency, string $date): bool
{
    $year = date('Y');
    for ($try = 0; ; $try++) {
        $stmt = db()->prepare('SELECT MAX(CAST(SUBSTRING(receipt_number, 10) AS UNSIGNED)) FROM donations WHERE receipt_number LIKE ?');
        $stmt->execute(["DON-$year-%"]);
        try {
            $update = db()->prepare("UPDATE donations SET status = 'received', receipt_number = ?, amount = ?, currency = ?, received_at = ? WHERE id = ? AND status IN ('declared','rejected')");
            $update->execute([sprintf('DON-%s-%04d', $year, (int) $stmt->fetchColumn() + 1), $amount, $currency, $date, $id]);
            return $update->rowCount() === 1;
        } catch (PDOException $e) {
            if ($try >= 3 || $e->getCode() !== '23000') { // numéro pris au même instant
                throw $e;
            }
        }
    }
}

/** Accusé de réception (don déclaré) ou remerciement avec reçu (don confirmé). */
function donation_send_mail(array $d): array
{
    if (!$d['email']) {
        return ['ok' => false, 'error' => 'Pas de courriel.'];
    }
    $tx = load_lang($d['lang'])['donate'];
    $kind = $d['status'] === 'received' ? 'received' : 'declared';
    $link = public_absolute_url('index.php?' . http_build_query(['page' => 'receipt', 't' => $d['token'], 'lang' => $d['lang']]));
    $lines = [str_replace(':name', $d['full_name'], $tx['mail_hello']), $tx["mail_$kind"]];
    $facts = array_filter([
        $tx['receipt_number'] => (string) $d['receipt_number'], $tx['amount'] => donation_money($d['amount'], $d['currency']),
        $tx['method'] => $d['method'], $tx['reference'] => (string) $d['reference'],
    ]);
    $html = mail_paragraphs_html($lines);
    $text = implode("\n\n", $lines) . "\n\n";
    foreach ($facts as $label => $value) {
        $html .= '<p style="margin:0 0 6px;"><strong>' . e($label) . ' :</strong> ' . e($value) . '</p>';
        $text .= "$label : $value\n";
    }
    $label = $tx[$kind === 'received' ? 'see_receipt' : 'follow'];
    $html .= '<p style="margin:20px 0 0;"><a style="color:#3C1168;" href="' . e($link) . '">' . e($label) . '</a></p>';
    return send_mail([$d['email']], $tx["subject_$kind"], mail_layout($tx["subject_$kind"], $html), "$text\n$label : $link");
}

/** Texte ou bloc de la page de don modifié : même risque qu'un moyen de paiement, donc même alerte (une par heure et par personne). */
function donation_alert_page(string $what): void
{
    $me = admin_user();
    if (!donations_open() || !throttle('donate_alert', (string) $me['id'], 1, 3600)) {
        return;
    }
    $lines = [$me['name'] . ' a modifié la page de don : ' . $what . '.', 'Vérifiez qu’aucun autre numéro de compte n’y figure : ' . public_absolute_url('index.php?page=donate')];
    foreach (db()->query("SELECT email FROM admins WHERE role = 'super_admin' AND is_active = 1")->fetchAll(PDO::FETCH_COLUMN) as $email) {
        $sent = send_mail([$email], 'Page de don modifiée — RJE', mail_layout('Page de don modifiée', mail_paragraphs_html($lines)), implode("\n\n", $lines));
        if (!$sent['ok']) {
            error_log('[RJE] Alerte page de don : ' . $sent['error']);
        }
    }
}

/** Un numéro de compte remplacé en secret détournerait les dons : tous les super administrateurs sont prévenus. */
function donation_alert_change(array $methods): void
{
    $who = (string) admin_user()['name'];
    $list = array_map(static fn (array $m): string => implode(', ', array_filter([$m['name']['fr'], $m['holder'], $m['number'], $m['link'], $m['visible'] ? '' : 'masqué'])), $methods) ?: ['Aucun'];
    $lines = ["$who a modifié les moyens de paiement affichés sur la page de don.", 'Si ce changement n’était pas prévu, connectez-vous tout de suite, corrigez-le et désactivez le compte concerné.'];
    $html = mail_paragraphs_html($lines) . '<ul>' . implode('', array_map(static fn (string $l): string => '<li>' . e($l) . '</li>', $list)) . '</ul>';
    foreach (db()->query("SELECT email FROM admins WHERE role = 'super_admin' AND is_active = 1")->fetchAll(PDO::FETCH_COLUMN) as $email) {
        $sent = send_mail([$email], 'Moyens de paiement modifiés — RJE', mail_layout('Moyens de paiement modifiés', $html), implode("\n\n", $lines) . "\n\n- " . implode("\n- ", $list));
        if (!$sent['ok']) {
            error_log('[RJE] Alerte moyens de paiement : ' . $sent['error']);
        }
    }
}
