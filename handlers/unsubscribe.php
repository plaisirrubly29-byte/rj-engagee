<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';

$token = (string) post('t');
if (is_post() && verify_csrf($_POST['_csrf'] ?? null)) {
    try {
        if (newsletter_find($token)) {
            db()->prepare("UPDATE newsletter_subscribers SET status = 'unsubscribed', unsubscribed_at = NOW() WHERE token = ? AND status = 'active'")->execute([$token]);
        }
    } catch (Throwable $e) {
        flash('danger', t('common.error'));
    }
} else {
    flash('danger', t('common.csrf'));
}
redirect('index.php?' . http_build_query(['page' => 'unsubscribe', 't' => $token]));
