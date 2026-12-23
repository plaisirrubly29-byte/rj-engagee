<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';

$token = (string) ($_POST['t'] ?? $_GET['t'] ?? '');
// Bouton de la messagerie (Gmail…) : pas de session, le lien personnel suffit.
$oneClick = is_post() && ($_POST['List-Unsubscribe'] ?? '') === 'One-Click';
if ($oneClick || (is_post() && verify_csrf($_POST['_csrf'] ?? null))) {
    try {
        if (newsletter_find($token)) {
            db()->prepare("UPDATE newsletter_subscribers SET status = 'unsubscribed', unsubscribed_at = NOW() WHERE token = ? AND status = 'active'")->execute([$token]);
        }
    } catch (Throwable $e) {
        if ($oneClick) {
            http_response_code(500);
            exit;
        }
        flash('danger', t('common.error'));
    }
    if ($oneClick) {
        exit;
    }
} elseif (is_post()) {
    flash('danger', t('common.csrf'));
}
redirect('index.php?' . http_build_query(['page' => 'unsubscribe', 't' => $token]));
