<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';

$eventId = (int) post('event_id');
$back = 'index.php?page=event&id=' . $eventId;
$name = trim((string) post('full_name'));
$email = mb_strtolower(trim((string) post('email')));
$phone = trim((string) post('phone'));
$error = match (true) {
    !is_post() || !verify_csrf($_POST['_csrf'] ?? null) => 'common.csrf',
    !honeypot_ok() || !rate_limit('event_register', 5, 600) => 'common.spam',
    $name === '' || mb_strlen($name) > 160 || mb_strlen($phone) > 40 || mb_strlen($email) > 190 || !validate_email($email) => 'common.error',
    default => null,
};
if ($error) {
    flash('danger', t($error));
    redirect($back);
}

try {
    $result = event_register($eventId, $name, $email, $phone ?: null, current_lang());
    if (!$result) {
        flash('warning', t('events.closed'));
        redirect($back);
    }
    ['event' => $event, 'registration' => $r] = $result;
    $sent = event_send_mail($event, $r);
    if (!$sent['ok']) {
        error_log('[RJE] Courriel d’inscription #' . $r['id'] . ' : ' . $sent['error']);
    }
    if ($result['new']) {
        create_notification('event_registration', 'Inscription à un événement', "$name ($email) — {$event['title_fr']} (" . EVENT_STATUSES[$r['status']] . ')', 'event_registrations', (int) $r['id']);
    }
    flash('success', t('events.success_' . $r['status']));
} catch (Throwable $e) {
    error_log('[RJE] Inscription : ' . $e->getMessage());
    flash('danger', t('common.error'));
}
redirect($back);
