<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';

$formationId = (int) post('formation_id');
$back = 'index.php?page=formation&id=' . $formationId;

if (!is_post()) {
    redirect('index.php?page=formations');
}

if (!verify_csrf($_POST['_csrf'] ?? null)) {
    flash('danger', t('common.csrf'));
    redirect($back);
}

if (!form_allowed('formation_req')) {
    flash('danger', t('common.spam'));
    redirect($back);
}

$name = clean_name(post('full_name'), 160);
$email = mb_strtolower(trim((string) post('email')));
$phone = mb_substr(trim((string) post('phone')), 0, 40);
$type = post('request_type') === 'info' ? 'info' : 'interest';
$message = mb_substr(trim((string) post('message')), 0, 4000);

if ($name === '' || !validate_email($email) || $message === '' || $formationId < 1) {
    flash('danger', t('common.error'));
    redirect($back);
}

try {
    $stmt = db()->prepare('SELECT id, title_fr FROM formations WHERE id = ? AND status = \'published\' AND (end_date IS NULL OR end_date >= ?) LIMIT 1');
    $stmt->execute([$formationId, date('Y-m-d')]);
    $formation = $stmt->fetch();
    if (!$formation) {
        flash('danger', t('common.error'));
        redirect('index.php?page=formations');
    }

    $ins = db()->prepare(
        'INSERT INTO formation_requests
        (formation_id, formation_title, full_name, email, phone, request_type, message, lang, ip_address)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $ins->execute([
        $formationId, $formation['title_fr'], $name, $email, $phone ?: null,
        $type, $message, current_lang(), client_ip(),
    ]);
    $id = (int) db()->lastInsertId();
    create_notification(
        'formation_request',
        'Demande liée à une formation',
        "$name ($email) — {$formation['title_fr']}",
        'formation_requests',
        $id
    );
    flash('success', t('formations.success'));
} catch (Throwable $e) {
    flash('danger', t('common.error'));
}

redirect($back);
