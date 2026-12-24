<?php
/** Infolettre : abonnés, désabonnement en un clic. */

declare(strict_types=1);

/** Crée la table si besoin et y reprend les anciens abonnements, enregistrés comme des messages. */
function newsletter_install(): void
{
    if (cms_setting('newsletter_ready') === '1') {
        return;
    }
    db()->exec('CREATE TABLE IF NOT EXISTS newsletter_subscribers (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT,
        email VARCHAR(190) NOT NULL,
        lang CHAR(2) NOT NULL DEFAULT \'fr\',
        token CHAR(40) NOT NULL,
        status ENUM(\'active\',\'unsubscribed\') NOT NULL DEFAULT \'active\',
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        unsubscribed_at DATETIME NULL,
        PRIMARY KEY (id), UNIQUE KEY uq_newsletter_email (email), UNIQUE KEY uq_newsletter_token (token)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
    $subjects = [];
    foreach (CMS_LANGS as $lang) {
        $subjects[] = (string) ((require dirname(__DIR__) . "/lang/$lang.php")['footer']['news_subject'] ?? '');
    }
    $in = implode(',', array_fill(0, count($subjects), '?'));
    $old = db()->prepare("SELECT email, lang, created_at FROM contact_messages WHERE subject IN ($in) ORDER BY id");
    $old->execute($subjects);
    $add = db()->prepare('INSERT IGNORE INTO newsletter_subscribers (email, lang, token, created_at) VALUES (?, ?, ?, ?)');
    foreach ($old->fetchAll() as $row) {
        $add->execute([$row['email'], $row['lang'], bin2hex(random_bytes(20)), $row['created_at']]);
    }
    db()->prepare("UPDATE contact_messages SET status = 'archived' WHERE status = 'received' AND subject IN ($in)")->execute($subjects);
    cms_setting_write('newsletter_ready', '1');
}

/**
 * Abonne une adresse. Renvoie null si elle était déjà active.
 * $owner = false (formulaire public) : une personne désabonnée n'est pas réabonnée, elle reçoit un lien pour le faire elle-même.
 */
function newsletter_subscribe(string $email, string $lang, bool $owner = true): ?array
{
    newsletter_install();
    $find = db()->prepare('SELECT * FROM newsletter_subscribers WHERE email = ?');
    $find->execute([$email]);
    $row = $find->fetch();
    if ($row && $row['status'] === 'active') {
        return null;
    }
    if ($row && !$owner) {
        return ['email' => $email, 'lang' => $lang, 'token' => $row['token'], 'confirm' => true];
    }
    $token = bin2hex(random_bytes(20));
    db()->prepare("INSERT INTO newsletter_subscribers (email, lang, token) VALUES (?, ?, ?)
        ON DUPLICATE KEY UPDATE status = 'active', lang = VALUES(lang), token = VALUES(token), unsubscribed_at = NULL, created_at = NOW()")
        ->execute([$email, $lang, $token]);
    return ['email' => $email, 'lang' => $lang, 'token' => $token];
}

function newsletter_find(string $token): ?array
{
    if (!preg_match('/^[a-f0-9]{40}$/', $token)) {
        return null;
    }
    newsletter_install();
    $stmt = db()->prepare('SELECT * FROM newsletter_subscribers WHERE token = ?');
    $stmt->execute([$token]);
    return $stmt->fetch() ?: null;
}

function newsletter_unsubscribe_url(string $token): string
{
    return public_absolute_url('index.php?page=unsubscribe&t=' . $token);
}

/** Courriel de bienvenue, avec le lien de désabonnement. */
function newsletter_welcome_mail(array $subscriber): array
{
    $link = newsletter_unsubscribe_url($subscriber['token']) . '&lang=' . $subscriber['lang'];
    $tx = static fn (string $key): string => t('unsubscribe.' . $key);
    $again = empty($subscriber['confirm']) ? '' : 'again_';
    $html = mail_paragraphs_html([$tx('mail_hello'), $tx("mail_{$again}text")])
        . '<p style="margin:24px 0 0;font-size:12px;"><a style="color:#3C1168;" href="' . e($link) . '">' . e($tx("mail_{$again}link")) . '</a></p>';
    return ['subject' => $tx('mail_subject'), 'html' => mail_layout($tx('mail_subject'), $html), 'text' => $tx('mail_hello') . "\n\n" . $tx("mail_{$again}text") . "\n\n" . $tx("mail_{$again}link") . ' : ' . $link];
}
