<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';

if (!is_post()) {
    redirect('index.php?page=join');
}

if (!verify_csrf($_POST['_csrf'] ?? null)) {
    flash('danger', t('common.csrf'));
    redirect('index.php?page=join');
}

if (!honeypot_ok() || !rate_limit('membership', 5, 600)) {
    flash('danger', t('common.spam'));
    redirect('index.php?page=join');
}

$first = trim((string) post('first_name'));
$last = trim((string) post('last_name'));
$email = mb_strtolower(trim((string) post('email')));
$phone = trim((string) post('phone'));
$commune = trim((string) post('commune'));
$interest = trim((string) post('interest_domain'));
$skills = trim((string) post('skills'));
$motivation = trim((string) post('motivation'));
$charter = post('charter_accepted') ? 1 : 0;
$privacy = post('privacy_accepted') ? 1 : 0;

if ($first === '' || $last === '' || !validate_email($email) || $interest === '' || $motivation === '' || !$charter || !$privacy) {
    flash('danger', t('common.error'));
    redirect('index.php?page=join');
}

try {
    $stmt = db()->prepare(
        'INSERT INTO membership_requests
        (first_name, last_name, email, phone, commune, interest_domain, skills, motivation, charter_accepted, privacy_accepted, lang, ip_address)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([
        $first, $last, $email, $phone ?: null, $commune ?: null, $interest,
        $skills ?: null, $motivation, $charter, $privacy, current_lang(), client_ip(),
    ]);
    $id = (int) db()->lastInsertId();
    create_notification(
        'membership',
        'Nouvelle demande d’adhésion',
        "$first $last ($email) — $interest",
        'membership_requests',
        $id
    );
    flash('success', t('join.success'));
} catch (Throwable $e) {
    flash('danger', t('common.error'));
}

redirect('index.php?page=join');
