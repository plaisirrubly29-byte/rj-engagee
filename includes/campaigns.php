<?php
/** Envoi de l'infolettre, par petits lots. */

declare(strict_types=1);

const CAMPAIGN_STATUSES = ['draft' => 'Brouillon', 'sending' => 'Envoi en cours', 'sent' => 'Envoyée'];
const CAMPAIGN_BATCH = 5;

function campaigns_install(): void
{
    $engine = ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';
    db()->exec("CREATE TABLE IF NOT EXISTS newsletter_campaigns (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT,
        subject_fr VARCHAR(190) NOT NULL, subject_ht VARCHAR(190) NULL, subject_en VARCHAR(190) NULL,
        body_fr MEDIUMTEXT NOT NULL, body_ht MEDIUMTEXT NULL, body_en MEDIUMTEXT NULL,
        status ENUM('draft','sending','sent') NOT NULL DEFAULT 'draft',
        started_at DATETIME NULL,
        finished_at DATETIME NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id)
    )$engine");
    db()->exec("CREATE TABLE IF NOT EXISTS newsletter_sends (
        campaign_id INT UNSIGNED NOT NULL,
        subscriber_id INT UNSIGNED NOT NULL,
        status ENUM('pending','sending','sent','failed','skipped') NOT NULL DEFAULT 'pending',
        claim CHAR(16) NULL,
        error VARCHAR(255) NULL,
        updated_at DATETIME NULL,
        PRIMARY KEY (campaign_id, subscriber_id), KEY idx_sends_status (campaign_id, status)
    )$engine");
}

function campaign_find(int $id): ?array
{
    $stmt = db()->prepare('SELECT * FROM newsletter_campaigns WHERE id = ?');
    $stmt->execute([$id]);
    return $stmt->fetch() ?: null;
}

/** @return array<string,int> */
function campaign_counts(int $id): array
{
    $stmt = db()->prepare('SELECT status, COUNT(*) FROM newsletter_sends WHERE campaign_id = ? GROUP BY status');
    $stmt->execute([$id]);
    return array_map('intval', $stmt->fetchAll(PDO::FETCH_KEY_PAIR)) + ['pending' => 0, 'sending' => 0, 'sent' => 0, 'failed' => 0, 'skipped' => 0];
}

/** Envoie la campagne à une personne, dans sa langue (français à défaut). */
function campaign_send_one(array $campaign, array $subscriber): array
{
    $lang = in_array($subscriber['lang'], CMS_LANGS, true) ? $subscriber['lang'] : 'fr';
    $pick = trim(strip_tags((string) $campaign["body_$lang"])) !== '' && trim((string) $campaign["subject_$lang"]) !== '' ? $lang : 'fr';
    $subject = (string) $campaign["subject_$pick"];
    $body = cms_sanitize_html((string) $campaign["body_$pick"]);
    // Dans un courriel, chaque adresse doit être complète.
    $body = (string) preg_replace_callback('~(src|href)="(?:(uploads/[^"]+)|page:([a-z0-9_-]+)|/(?!/)([^"]*))"~', static fn (array $m): string => $m[1] . '="' . e(public_absolute_url(
        ($m[2] ?? '') !== '' ? $m[2] : (($m[3] ?? '') !== '' ? "index.php?page=$m[3]&lang=$lang" : ($m[4] ?? ''))
    )) . '"', $body);
    $body = str_replace('<img ', '<img style="max-width:100%;height:auto;" ', $body);
    $link = newsletter_unsubscribe_url($subscriber['token']) . '&lang=' . $lang;
    $label = load_lang($lang)['unsubscribe']['mail_link'];
    $html = mail_layout($subject, $body . '<p style="margin:28px 0 0;font-size:12px;"><a style="color:#3C1168;" href="' . e($link) . '">' . e($label) . '</a></p>');
    $text = (string) preg_replace('~<a\b[^>]*href="([^"]+)"[^>]*>(.*?)</a>~s', '$2 ($1)', $body);
    $text = html_entity_decode(strip_tags((string) preg_replace('~</(p|h[1-6]|li|blockquote)>|<br\s*/?>~', "\n\n", $text)), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    return send_mail([$subscriber['email']], $subject, $html, trim((string) preg_replace("/\n{3,}/", "\n\n", $text)) . "\n\n$label : $link", [
        // Bouton « Se désabonner » de Gmail et des autres messageries (RFC 8058).
        'headers' => ['List-Unsubscribe' => '<' . public_absolute_url('handlers/unsubscribe.php?t=' . $subscriber['token']) . '>', 'List-Unsubscribe-Post' => 'List-Unsubscribe=One-Click'],
    ]);
}

/** Fige la liste des destinataires. false si la campagne a déjà été lancée. */
function campaign_start(int $id): bool
{
    $pdo = db();
    $pdo->beginTransaction();
    $stmt = $pdo->prepare("UPDATE newsletter_campaigns SET status = 'sending', started_at = NOW() WHERE id = ? AND status = 'draft'");
    $stmt->execute([$id]);
    if ($stmt->rowCount() !== 1) {
        $pdo->rollBack();
        return false;
    }
    $pdo->prepare("INSERT INTO newsletter_sends (campaign_id, subscriber_id) SELECT ?, id FROM newsletter_subscribers WHERE status = 'active'")->execute([$id]);
    $pdo->commit();
    return true;
}

/**
 * Traite un lot. Chaque destinataire est réservé avant l'envoi : deux onglets ouverts
 * ne peuvent pas lui écrire deux fois. Renvoie l'erreur si le serveur refuse tout.
 */
function campaign_batch(array $campaign): ?string
{
    $id = (int) $campaign['id'];
    $pdo = db();
    // Lot interrompu : on ignore si le courriel est parti, donc pas de nouvel envoi automatique.
    $pdo->prepare("UPDATE newsletter_sends SET status = 'failed', error = 'Envoi interrompu' WHERE campaign_id = ? AND status = 'sending' AND updated_at < DATE_SUB(NOW(), INTERVAL 10 MINUTE)")->execute([$id]);
    $claim = bin2hex(random_bytes(8));
    $pdo->prepare("UPDATE newsletter_sends SET status = 'sending', claim = ?, updated_at = NOW() WHERE campaign_id = ? AND status = 'pending' ORDER BY subscriber_id LIMIT " . CAMPAIGN_BATCH)->execute([$claim, $id]);
    $stmt = $pdo->prepare('SELECT n.subscriber_id, s.email, s.lang, s.token, s.status AS state FROM newsletter_sends n LEFT JOIN newsletter_subscribers s ON s.id = n.subscriber_id WHERE n.campaign_id = ? AND n.claim = ?');
    $stmt->execute([$id, $claim]);
    $mark = $pdo->prepare('UPDATE newsletter_sends SET status = ?, error = ?, updated_at = NOW() WHERE campaign_id = ? AND subscriber_id = ?');
    $failures = 0;
    $error = null;
    foreach ($stmt->fetchAll() as $r) {
        if ($r['state'] !== 'active') {
            $mark->execute(['skipped', null, $id, $r['subscriber_id']]); // désabonné entre-temps
            continue;
        }
        $sent = campaign_send_one($campaign, $r);
        $mark->execute([$sent['ok'] ? 'sent' : 'failed', $sent['ok'] ? null : mb_substr((string) $sent['error'], 0, 255), $id, $r['subscriber_id']]);
        $failures = $sent['ok'] ? 0 : $failures + 1;
        if ($failures === 2) { // panne ou quota du serveur : on s'arrête, le reste repart plus tard
            $pdo->prepare("UPDATE newsletter_sends SET status = 'pending', claim = NULL WHERE campaign_id = ? AND claim = ? AND status = 'sending'")->execute([$id, $claim]);
            $error = (string) $sent['error'];
            break;
        }
    }
    $left = campaign_counts($id);
    if ($left['pending'] + $left['sending'] === 0) {
        $pdo->prepare("UPDATE newsletter_campaigns SET status = 'sent', finished_at = COALESCE(finished_at, NOW()) WHERE id = ?")->execute([$id]);
    }
    return $error;
}
