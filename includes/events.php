<?php
/** Événements : inscriptions, liste d'attente et annulation. */

declare(strict_types=1);

const EVENT_STATUSES = ['confirmed' => 'Confirmée', 'waiting' => 'Liste d’attente', 'cancelled' => 'Annulée'];

function events_install(): void
{
    $engine = ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';
    db()->exec("CREATE TABLE IF NOT EXISTS events (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT,
        slug VARCHAR(160) NOT NULL,
        title_fr VARCHAR(255) NOT NULL, title_ht VARCHAR(255) NULL, title_en VARCHAR(255) NULL,
        summary_fr TEXT NULL, summary_ht TEXT NULL, summary_en TEXT NULL,
        content_fr MEDIUMTEXT NULL, content_ht MEDIUMTEXT NULL, content_en MEDIUMTEXT NULL,
        event_date DATE NULL,
        end_date DATE NULL,
        start_time CHAR(5) NULL,
        location VARCHAR(190) NULL,
        capacity INT UNSIGNED NULL,
        registration ENUM('open','closed') NOT NULL DEFAULT 'open',
        cover_image VARCHAR(255) NULL,
        status ENUM('draft','published','archived') NOT NULL DEFAULT 'draft',
        translation_status ENUM('complete','partial','missing') NOT NULL DEFAULT 'partial',
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (id), UNIQUE KEY uq_events_slug (slug), KEY idx_events_date (status, event_date)
    )$engine");
    db()->exec("CREATE TABLE IF NOT EXISTS event_registrations (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT,
        event_id INT UNSIGNED NOT NULL,
        full_name VARCHAR(160) NOT NULL,
        email VARCHAR(190) NOT NULL,
        phone VARCHAR(40) NULL,
        status ENUM('confirmed','waiting','cancelled') NOT NULL,
        attended TINYINT(1) NOT NULL DEFAULT 0,
        token CHAR(40) NOT NULL,
        lang CHAR(2) NOT NULL DEFAULT 'fr',
        ip_address VARCHAR(45) NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id), UNIQUE KEY uq_event_reg (event_id, email), UNIQUE KEY uq_event_reg_token (token)
    )$engine");
}

function event_is_past(array $event): bool
{
    $last = $event['end_date'] ?: $event['event_date'];
    return $last !== null && $last < date('Y-m-d');
}

function event_is_open(array $event): bool
{
    return $event['status'] === 'published' && $event['registration'] === 'open' && !event_is_past($event);
}

/** Places restantes ; null = sans limite. */
function event_places_left(array $event): ?int
{
    if ($event['capacity'] === null) {
        return null;
    }
    $stmt = db()->prepare("SELECT COUNT(*) FROM event_registrations WHERE event_id = ? AND status = 'confirmed'");
    $stmt->execute([$event['id']]);
    return max(0, (int) $event['capacity'] - (int) $stmt->fetchColumn());
}

/** « 24/12/2026 – 26/12/2026, 14:00 », ou « 24 décembre 2026 » sur les pages du site. */
function event_when(array $event, bool $long = false): string
{
    $day = static fn (?string $d): string => !$d ? '' : ($long ? news_date($d) : date('d/m/Y', (int) strtotime($d)));
    $end = $event['end_date'] && $event['end_date'] !== $event['event_date'] ? ' – ' . $day($event['end_date']) : '';
    return implode(', ', array_filter([$day($event['event_date']) . $end, (string) $event['start_time']]));
}

/** Le lien « Événements » du menu n'apparaît que s'il y a quelque chose à montrer. */
function events_exist(): bool
{
    static $exist = null;
    try {
        return $exist ??= (bool) db()->query("SELECT 1 FROM events WHERE status = 'published' LIMIT 1")->fetchColumn();
    } catch (Throwable $e) {
        return $exist = false;
    }
}

/**
 * Inscrit une personne ; au-delà de la capacité, en liste d'attente.
 * Une adresse déjà inscrite garde son inscription. null = inscriptions fermées.
 */
function event_register(int $eventId, string $name, string $email, ?string $phone, string $lang): ?array
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare('SELECT * FROM events WHERE id = ? FOR UPDATE'); // une seule inscription à la fois par événement
        $stmt->execute([$eventId]);
        $event = $stmt->fetch();
        if (!$event || !event_is_open($event)) {
            $pdo->rollBack();
            return null;
        }
        $find = $pdo->prepare('SELECT * FROM event_registrations WHERE event_id = ? AND email = ?');
        $find->execute([$eventId, $email]);
        $row = $find->fetch();
        $new = !$row || $row['status'] === 'cancelled';
        if ($new) {
            if ($row) {
                $pdo->prepare('DELETE FROM event_registrations WHERE id = ?')->execute([$row['id']]);
            }
            $status = event_places_left($event) === 0 ? 'waiting' : 'confirmed';
            $pdo->prepare('INSERT INTO event_registrations (event_id, full_name, email, phone, status, token, lang, ip_address) VALUES (?, ?, ?, ?, ?, ?, ?, ?)')
                ->execute([$eventId, $name, $email, $phone, $status, bin2hex(random_bytes(20)), $lang, client_ip()]);
            $find->execute([$eventId, $email]);
            $row = $find->fetch();
        }
        $pdo->commit();
        return ['event' => $event, 'registration' => $row, 'new' => $new];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

/** Donne les places libres aux premiers de la liste d'attente, et les prévient. */
function event_fill_places(int $eventId): int
{
    $pdo = db();
    $pdo->beginTransaction();
    $stmt = $pdo->prepare('SELECT * FROM events WHERE id = ? FOR UPDATE');
    $stmt->execute([$eventId]);
    $event = $stmt->fetch();
    $promoted = [];
    if ($event && $event['status'] === 'published' && !event_is_past($event)) {
        $left = event_places_left($event) ?? 1000;
        $promoted = $pdo->query("SELECT * FROM event_registrations WHERE event_id = $eventId AND status = 'waiting' ORDER BY id LIMIT $left")->fetchAll();
        foreach ($promoted as $r) {
            $pdo->prepare("UPDATE event_registrations SET status = 'confirmed' WHERE id = ?")->execute([$r['id']]);
        }
    }
    $pdo->commit();
    foreach ($promoted as $r) {
        event_send_mail($event, ['status' => 'confirmed'] + $r, true);
    }
    return count($promoted);
}

/** Annule une inscription. false si elle l'était déjà. */
function event_cancel(int $id): bool
{
    $stmt = db()->prepare("UPDATE event_registrations SET status = 'cancelled', attended = 0 WHERE id = ? AND status <> 'cancelled'");
    $stmt->execute([$id]);
    if (!$stmt->rowCount()) {
        return false;
    }
    $event = db()->prepare('SELECT event_id FROM event_registrations WHERE id = ?');
    $event->execute([$id]);
    event_fill_places((int) $event->fetchColumn());
    return true;
}

function event_registration_find(string $token): ?array
{
    if (!preg_match('/^[a-f0-9]{40}$/', $token)) {
        return null;
    }
    $stmt = db()->prepare('SELECT * FROM event_registrations WHERE token = ?');
    $stmt->execute([$token]);
    return $stmt->fetch() ?: null;
}

/** Confirmation, mise en attente ou place libérée, dans la langue de la personne. */
function event_send_mail(array $event, array $r, bool $promoted = false): array
{
    $tx = load_lang($r['lang'])['events'];
    $title = (string) ($event['title_' . $r['lang']] ?: $event['title_fr']);
    $kind = $promoted ? 'promoted' : $r['status'];
    $link = public_absolute_url('index.php?' . http_build_query(['page' => 'registration', 't' => $r['token'], 'lang' => $r['lang']]));
    $lines = [str_replace(':name', $r['full_name'], $tx['mail_hello']), str_replace(':event', $title, $tx['mail_' . $kind])];
    $facts = array_filter([$tx['when'] => event_when($event), $tx['where'] => (string) $event['location']]);
    $html = mail_paragraphs_html($lines);
    $text = implode("\n\n", $lines) . "\n\n";
    foreach ($facts as $label => $value) {
        $html .= '<p style="margin:0 0 6px;"><strong>' . e($label) . ' :</strong> ' . e($value) . '</p>';
        $text .= "$label : $value\n";
    }
    $html .= '<p style="margin:20px 0 0;"><a style="color:#3C1168;" href="' . e($link) . '">' . e($tx['mail_link']) . '</a></p>';
    return send_mail([$r['email']], "$title — RJE", mail_layout($title, $html), $text . "\n" . $tx['mail_link'] . ' : ' . $link);
}
