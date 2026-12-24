<?php
/** Registre des membres. */

declare(strict_types=1);

const MEMBER_STATUSES = ['active' => 'Actif', 'paused' => 'En pause', 'left' => 'A quitté'];

function member_install(): void
{
    if (db()->query("SHOW TABLES LIKE 'members'")->fetch()) {
        return; // la reprise des anciennes demandes n'a lieu qu'une fois : sinon un membre supprimé reviendrait
    }
    db()->exec("CREATE TABLE IF NOT EXISTS members (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT,
        number VARCHAR(20) NOT NULL,
        first_name VARCHAR(100) NOT NULL,
        last_name VARCHAR(100) NOT NULL,
        email VARCHAR(190) NULL,
        phone VARCHAR(40) NULL,
        commune VARCHAR(120) NULL,
        pole VARCHAR(120) NULL,
        role_title VARCHAR(120) NULL,
        status ENUM('active','paused','left') NOT NULL DEFAULT 'active',
        joined_at DATE NOT NULL,
        notes TEXT NULL,
        request_id INT UNSIGNED NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (id), UNIQUE KEY uq_members_number (number), UNIQUE KEY uq_members_request (request_id), KEY idx_members_status (status)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    foreach (db()->query("SELECT * FROM membership_requests WHERE status = 'accepted' ORDER BY id")->fetchAll() as $request) {
        member_from_request($request);
    }
}

/** Ajoute un membre et lui attribue le numéro suivant de son année : RJE-2026-0001. */
function member_create(array $m): array
{
    $year = substr($m['joined_at'], 0, 4);
    for ($try = 0; ; $try++) {
        $stmt = db()->prepare('SELECT MAX(CAST(SUBSTRING(number, 10) AS UNSIGNED)) FROM members WHERE number LIKE ?');
        $stmt->execute(["RJE-$year-%"]);
        $number = sprintf('RJE-%s-%04d', $year, (int) $stmt->fetchColumn() + 1);
        try {
            db()->prepare('INSERT INTO members (number, first_name, last_name, email, phone, commune, pole, role_title, status, joined_at, notes, request_id' . (isset($m['lang']) ? ', lang' : '') . ') VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?' . (isset($m['lang']) ? ', ?' : '') . ')')
                ->execute([$number, $m['first_name'], $m['last_name'], $m['email'] ?? null, $m['phone'] ?? null, $m['commune'] ?? null, $m['pole'] ?? null, $m['role_title'] ?? null, $m['status'] ?? 'active', $m['joined_at'], $m['notes'] ?? null, $m['request_id'] ?? null, ...(isset($m['lang']) ? [$m['lang']] : [])]);
            return ['id' => (int) db()->lastInsertId(), 'number' => $number];
        } catch (PDOException $e) {
            if ($try >= 3 || $e->getCode() !== '23000') { // numéro pris au même instant par un autre ajout
                throw $e;
            }
        }
    }
}

/** Demande acceptée : la personne entre au registre, sauf si elle y est déjà (null). */
function member_from_request(array $r, bool $withLang = false): ?string
{
    $stmt = db()->prepare('SELECT id FROM members WHERE request_id = ? OR (email = ? AND first_name = ? AND last_name = ?)');
    $stmt->execute([$r['id'], $r['email'], $r['first_name'], $r['last_name']]);
    if ($stmt->fetch()) {
        return null;
    }
    return member_create([
        'first_name' => $r['first_name'], 'last_name' => $r['last_name'], 'email' => $r['email'], 'phone' => $r['phone'],
        'commune' => $r['commune'], 'pole' => $r['interest_domain'], 'request_id' => $r['id'], 'lang' => $withLang ? $r['lang'] : null,
        'joined_at' => date('Y-m-d', (int) strtotime((string) ($r['updated_at'] ?? '') ?: 'now')),
    ])['number'];
}

/** Compteur de la page d'accueil. */
function member_total(): int
{
    try {
        return (int) db()->query("SELECT COUNT(*) FROM members WHERE status <> 'left'")->fetchColumn();
    } catch (Throwable $e) { // registre pas encore créé
        return (int) db()->query("SELECT COUNT(*) FROM membership_requests WHERE status = 'accepted'")->fetchColumn();
    }
}
