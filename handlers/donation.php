<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';

$back = 'index.php?page=donate#declarer';
$d = [];
foreach (['full_name' => 160, 'email' => 190, 'phone' => 40, 'reference' => 120, 'message' => 1000, 'amount' => 14, 'currency' => 3, 'method' => 120] as $key => $max) {
    $value = post($key);
    $d[$key] = is_string($value) ? mb_substr(trim($value), 0, $max) : '';
}
$d['email'] = mb_strtolower($d['email']);
$amount = donation_amount($d['amount']);
$error = match (true) {
    !is_post() || !verify_csrf($_POST['_csrf'] ?? null) => 'common.csrf',
    !honeypot_ok() || !rate_limit('donation', 5, 600) => 'common.spam',
    $amount === null || !isset(DONATION_CURRENCIES[$d['currency']]) => 'donate.bad_amount',
    $d['full_name'] === '' || !validate_email($d['email']) || !in_array($d['method'], array_map(static fn (array $m): string => $m['name']['fr'], donation_methods()), true) => 'common.error',
    default => null,
};
try {
    if (!$error) {
        $stmt = db()->prepare('SELECT COUNT(*) FROM donations WHERE ip_address = ? AND created_at > DATE_SUB(NOW(), INTERVAL 1 HOUR)');
        $stmt->execute([client_ip()]);
        $error = (int) $stmt->fetchColumn() >= 15 ? 'common.spam' : null;
    }
    if ($error) {
        $_SESSION['donation_old'] = $d; // on ne fait pas tout retaper
        flash('danger', t($error));
        redirect($back);
    }
    // Page renvoyée deux fois : un seul don.
    $stmt = db()->prepare("SELECT token FROM donations WHERE email = ? AND amount = ? AND currency = ? AND method = ? AND COALESCE(reference, '') = ? AND status = 'declared' AND created_at > DATE_SUB(NOW(), INTERVAL 10 MINUTE)");
    $stmt->execute([$d['email'], $amount, $d['currency'], $d['method'], $d['reference']]);
    $token = $stmt->fetchColumn();
    if (!$token) {
        $id = donation_create(['amount' => $amount, 'lang' => current_lang(), 'ip' => client_ip()] + $d);
        $row = donation_find('id', $id);
        $token = $row['token'];
        create_notification('donation', 'Don à vérifier', $d['full_name'] . ' — ' . donation_money($amount, $d['currency']) . ', ' . $d['method'], 'donations', $id);
        $sent = donation_send_mail($row);
        if (!$sent['ok']) {
            error_log('[RJE] Courriel de don #' . $id . ' : ' . $sent['error']);
        }
    }
    flash('success', t('donate.success'));
    redirect('index.php?' . http_build_query(['page' => 'receipt', 't' => $token]));
} catch (Throwable $e) {
    error_log('[RJE] Don : ' . $e->getMessage());
    flash('danger', t('common.error'));
}
redirect($back);
