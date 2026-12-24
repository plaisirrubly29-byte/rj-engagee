<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';

$eventId = (int) post('event_id');
$back = 'index.php?page=event&id=' . $eventId;
$name = clean_name(post('full_name'), 160);
$email = mb_strtolower(trim((string) post('email')));
$phone = trim((string) post('phone'));
$error = match (true) {
    !is_post() || !verify_csrf($_POST['_csrf'] ?? null) => 'common.csrf',
    !form_allowed('event_register') => 'common.spam',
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
    if ($result['new']) { // déjà inscrit : pas de second courriel, sinon le formulaire servirait à en inonder quelqu'un
        $sent = stranger_mail_allowed($email) ? event_send_mail($event, $r) : ['ok' => false, 'error' => 'limite d’envois atteinte'];
        if (!$sent['ok']) {
            error_log('[RJE] Courriel d’inscription #' . $r['id'] . ' : ' . $sent['error']);
        }
        create_notification('event_registration', 'Inscription à un événement', "$name ($email) — {$event['title_fr']} (" . EVENT_STATUSES[$r['status']] . ')', 'event_registrations', (int) $r['id']);
    }
    flash('success', t('events.success_' . $r['status']));
} catch (Throwable $e) {
    error_log('[RJE] Inscription : ' . $e->getMessage());
    flash('danger', t('common.error'));
}
redirect($back);
