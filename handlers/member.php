<?php
/** Actions de l'espace membre. */
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';

$back = 'index.php?page=member';
$do = (string) post('do');
if (!is_post() || !verify_csrf($_POST['_csrf'] ?? null)) {
    flash('danger', t('common.csrf'));
    redirect($back);
}

try {
    /* --- Connexion --- */
    if ($do === 'code') {
        $email = mb_strtolower(trim((string) post('email')));
        $stmt = db()->prepare("SELECT COUNT(*) FROM audit_log WHERE action = 'member_code' AND ip_address = ? AND created_at > DATE_SUB(NOW(), INTERVAL 1 HOUR)");
        $stmt->execute([client_ip()]);
        if (!validate_email($email)) {
            flash('danger', t('common.error'));
            redirect($back);
        }
        if (!rate_limit('member_code', 8, 3600) || !rate_limit('code_' . md5($email), 4, 3600) || (int) $stmt->fetchColumn() >= 40) {
            flash('danger', t('member.too_many'));
            redirect($back);
        }
        audit('member_code');
        $_SESSION['member_email'] = $email;
        $code = member_new_code($email);
        unset($_SESSION['member_choices']);
        // Même réponse, et même délai, que l'adresse soit celle d'un membre ou non.
        flash('success', t('member.sent'));
        header('Location: ' . base_url($back));
        session_write_close();
        foreach (['litespeed_finish_request', 'fastcgi_finish_request'] as $finish) {
            if (function_exists($finish)) {
                $finish();
                break;
            }
        }
        member_send_code($email, $code);
        exit;
    }
    if ($do === 'restart') {
        unset($_SESSION['member_email'], $_SESSION['member_choices']);
        redirect($back);
    }
    if ($do === 'verify') {
        $found = throttle('code_try', client_ip(), 60, 3600) ? member_check_code((string) preg_replace('/\s/', '', (string) post('code'))) : [];
        if (!$found) {
            flash('danger', t('member.bad_code'));
            redirect($back);
        }
        unset($_SESSION['member_email']);
        if (count($found) === 1) {
            member_login($found[0]);
        } else {
            $_SESSION['member_choices'] = array_column(array_map(static fn (array $m): array => ['id' => $m['id'], 'name' => $m['first_name'] . ' ' . $m['last_name']], $found), 'name', 'id');
        }
        redirect($back);
    }
    if ($do === 'choose') {
        $id = (int) post('id');
        if (isset($_SESSION['member_choices'][$id])) {
            unset($_SESSION['member_choices']);
            $stmt = db()->prepare("SELECT * FROM members WHERE id = ? AND status <> 'left'");
            $stmt->execute([$id]);
            if ($m = $stmt->fetch()) {
                member_login($m);
            }
        }
        redirect($back);
    }

    /* --- Réservé aux membres connectés --- */
    $m = member_user();
    if (!$m) {
        flash('warning', t('member.expired'));
        redirect($back);
    }
    switch ($do) {
        case 'logout':
        case 'logout_all':
            member_logout($do === 'logout_all');
            flash('success', t('member.bye'));
            break;

        case 'profile':
            db()->prepare('UPDATE members SET phone = ?, commune = ? WHERE id = ?')->execute([mb_substr(trim((string) post('phone')), 0, 40) ?: null, mb_substr(trim((string) post('commune')), 0, 120) ?: null, $m['id']]);
            if (post('newsletter')) {
                newsletter_subscribe($m['email'], current_lang());
            } else {
                db()->prepare("UPDATE newsletter_subscribers SET status = 'unsubscribed', unsubscribed_at = NOW() WHERE email = ? AND status = 'active'")->execute([$m['email']]);
            }
            flash('success', t('member.saved'));
            $back .= '&v=profile';
            break;

        case 'register':
            $result = event_register((int) post('id'), $m['first_name'] . ' ' . $m['last_name'], $m['email'], $m['phone'], current_lang());
            if (!$result) {
                flash('warning', t('events.closed'));
                break;
            }
            event_send_mail($result['event'], $result['registration']);
            if ($result['new']) {
                create_notification('event_registration', 'Inscription à un événement', "{$m['first_name']} {$m['last_name']} ({$m['number']}) — {$result['event']['title_fr']} (" . EVENT_STATUSES[$result['registration']['status']] . ')', 'event_registrations', (int) $result['registration']['id']);
            }
            flash('success', t('events.success_' . $result['registration']['status']));
            $back .= '&v=events';
            break;

        case 'cancel':
            $stmt = db()->prepare('SELECT id FROM event_registrations WHERE id = ? AND email = ?'); // seulement les siennes
            $stmt->execute([(int) post('id'), $m['email']]);
            if ($id = (int) $stmt->fetchColumn()) {
                event_cancel($id);
                flash('success', t('events.state_cancelled'));
            }
            $back .= '&v=events';
            break;

        case 'export':
            header('Content-Type: application/json; charset=utf-8');
            header('Content-Disposition: attachment; filename="mes-donnees-rje.json"');
            header('Cache-Control: no-store');
            echo json_encode(member_export($m), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR);
            exit;
    }
} catch (Throwable $e) {
    error_log('[RJE] Espace membre : ' . $e->getMessage());
    flash('danger', t('common.error'));
}
redirect($back);
