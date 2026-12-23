<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';

$token = (string) post('t');
if (is_post() && verify_csrf($_POST['_csrf'] ?? null)) {
    try {
        if ($r = event_registration_find($token)) {
            event_cancel((int) $r['id']);
        }
    } catch (Throwable $e) {
        error_log('[RJE] Annulation : ' . $e->getMessage());
        flash('danger', t('common.error'));
    }
} else {
    flash('danger', t('common.csrf'));
}
redirect('index.php?' . http_build_query(['page' => 'registration', 't' => $token]));
