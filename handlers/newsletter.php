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

if (!form_allowed('newsletter')) {
    flash('danger', t('common.spam'));
    redirect($back);
}

$email = mb_strtolower(trim((string) post('email')));
if (!validate_email($email)) {
    flash('danger', t('common.error'));
    redirect($back);
}

try {
    $subscriber = newsletter_subscribe($email, current_lang(), false);
    if ($subscriber && stranger_mail_allowed($email)) {
        $mail = newsletter_welcome_mail($subscriber);
        $sent = send_mail([$email], $mail['subject'], $mail['html'], $mail['text']);
        if (!$sent['ok']) {
            error_log('[RJE] Courriel de bienvenue infolettre : ' . $sent['error']);
        }
    }
    // Même message si l'adresse était déjà inscrite : on ne révèle pas qui est abonné.
    flash('success', t('footer.news_success'));
} catch (Throwable $e) {
    flash('danger', t('common.error'));
}

redirect($back);
