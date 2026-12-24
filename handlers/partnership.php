<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';

if (!is_post()) {
    redirect('index.php?page=partnerships');
}

if (!verify_csrf($_POST['_csrf'] ?? null)) {
    flash('danger', t('common.csrf'));
    redirect('index.php?page=partnerships');
}

if (!form_allowed('partnership')) {
    flash('danger', t('common.spam'));
    redirect('index.php?page=partnerships');
}

$org = mb_substr(trim((string) post('organization')), 0, 190);
$contact = clean_name(post('contact_name'), 160);
$email = mb_strtolower(trim((string) post('email')));
$phone = mb_substr(trim((string) post('phone')), 0, 40);
$type = mb_substr(trim((string) post('partnership_type')), 0, 120);
$proposal = mb_substr(trim((string) post('proposal')), 0, 5000);

if ($org === '' || $contact === '' || !validate_email($email) || $type === '' || $proposal === '') {
    flash('danger', t('common.error'));
    redirect('index.php?page=partnerships');
}

try {
    $stmt = db()->prepare(
        'INSERT INTO partnership_requests
        (organization, contact_name, email, phone, partnership_type, proposal, lang, ip_address)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([$org, $contact, $email, $phone ?: null, $type, $proposal, current_lang(), client_ip()]);
    $id = (int) db()->lastInsertId();
    create_notification(
        'partnership',
        'Proposition de partenariat',
        "$org — $contact ($email)",
        'partnership_requests',
        $id
    );
    flash('success', t('partnerships.success'));
} catch (Throwable $e) {
    flash('danger', t('common.error'));
}

redirect('index.php?page=partnerships');
