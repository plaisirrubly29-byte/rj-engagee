<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';

if (!is_post()) {
    redirect('index.php?page=contact');
}

if (!verify_csrf($_POST['_csrf'] ?? null)) {
    flash('danger', t('common.csrf'));
    redirect('index.php?page=contact');
}

if (!form_allowed('contact')) {
    flash('danger', t('common.spam'));
    redirect('index.php?page=contact');
}

$name = clean_name(post('full_name'), 160);
$email = mb_strtolower(trim((string) post('email')));
$subject = mb_substr(trim((string) post('subject')), 0, 190);
$message = mb_substr(trim((string) post('message')), 0, 5000);
$privacy = post('privacy_accepted') ? 1 : 0;

if ($name === '' || !validate_email($email) || $subject === '' || $message === '' || !$privacy) {
    flash('danger', t('common.error'));
    redirect('index.php?page=contact');
}

try {
    $stmt = db()->prepare(
        'INSERT INTO contact_messages
        (full_name, email, subject, message, privacy_accepted, lang, ip_address)
        VALUES (?, ?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([$name, $email, $subject, $message, $privacy, current_lang(), client_ip()]);
    $id = (int) db()->lastInsertId();
    create_notification(
        'contact',
        'Nouveau message de contact',
        "$name ($email) — $subject",
        'contact_messages',
        $id
    );
    flash('success', t('contact.success'));
} catch (Throwable $e) {
    flash('danger', t('common.error'));
}

redirect('index.php?page=contact');
