<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';

$home = page_url('home');
$back = $_SERVER['HTTP_REFERER'] ?? $home;
if (!is_string($back) || $back === '') {
    $back = $home;
} else {
    $host = $_SERVER['HTTP_HOST'] ?? '';
    $parts = parse_url($back);
    if ($host === '' || empty($parts['host']) || strcasecmp((string) $parts['host'], $host) !== 0) {
        $back = $home;
    }
}

if (!is_post()) {
    redirect($back);
}

if (!verify_csrf($_POST['_csrf'] ?? null)) {
    flash('danger', t('common.csrf'));
    redirect($back);
}

if (!honeypot_ok() || !rate_limit('newsletter', 5, 600)) {
    flash('danger', t('common.spam'));
    redirect($back);
}

$email = mb_strtolower(trim((string) post('email')));
if (!validate_email($email)) {
    flash('danger', t('common.error'));
    redirect($back);
}

$name = t('footer.news_subscriber');
$subject = t('footer.news_subject');
$message = t('footer.news_message');

try {
    $stmt = db()->prepare(
        'INSERT INTO contact_messages
        (full_name, email, subject, message, privacy_accepted, lang, ip_address)
        VALUES (?, ?, ?, ?, 1, ?, ?)'
    );
    $stmt->execute([$name, $email, $subject, $message, current_lang(), client_ip()]);
    $id = (int) db()->lastInsertId();
    create_notification(
        'contact',
        'Abonnement newsletter',
        $email,
        'contact_messages',
        $id
    );
    flash('success', t('footer.news_success'));
} catch (Throwable $e) {
    flash('danger', t('common.error'));
}

redirect($back);
