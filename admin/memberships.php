<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';

$req = [
    'table' => 'membership_requests', 'active' => 'memberships', 'title' => 'Adhésions', 'audit' => 'membership_status',
    'statuses' => ['received', 'reviewing', 'info_requested', 'accepted', 'rejected', 'archived'],
    'name' => static fn (array $r): string => $r['first_name'] . ' ' . $r['last_name'],
    'detail' => 'interest_domain',
    'search' => ['first_name', 'last_name', 'email', 'phone', 'commune', 'interest_domain', 'motivation'],
    'fields' => ['first_name' => 'Prénom', 'last_name' => 'Nom', 'email' => 'Courriel', 'phone' => 'Téléphone', 'commune' => 'Commune', 'interest_domain' => 'Domaine d’intérêt', 'skills' => 'Compétences', 'motivation' => 'Motivation', 'lang' => 'Langue'],
    'form_extra' => static fn (array $r): string => '<div class="form-check mt-3"><input class="form-check-input" type="checkbox" name="notify_applicant" value="1" id="notify-' . (int) $r['id'] . '" checked>'
        . '<label class="form-check-label" for="notify-' . (int) $r['id'] . '">Prévenir la personne par courriel si la demande passe à « Acceptée » ou « Non retenue »</label></div>',
    'after_save' => static function (array $r, string $status): array {
        $number = $status === 'accepted' && $r['status'] !== 'accepted' ? member_from_request(['updated_at' => null] + $r, true) : null;
        $added = $number ? "Ajout au registre des membres, numéro $number. " : '';
        if (!in_array($status, ['accepted', 'rejected'], true) || $r['status'] === $status || !post('notify_applicant')) {
            return ['success', $added];
        }
        $mail = membership_applicant_mail($r, $status);
        $result = send_mail([(string) $r['email']], $mail['subject'], $mail['html'], $mail['text']);
        audit('membership_mail', "ID {$r['id']} -> $status " . ($result['ok'] ? 'envoyé' : 'échec : ' . $result['error']));
        if ($result['ok'] && $status === 'accepted') { // ce courriel présente aussi l'espace membre
            db()->prepare('UPDATE members SET invited_at = NOW() WHERE request_id = ? AND invited_at IS NULL')->execute([$r['id']]);
        }
        return $result['ok']
            ? ['success', $added . 'Courriel envoyé à ' . $r['email'] . '.']
            : ['warning', $added . 'Le courriel n’a pas pu être envoyé : ' . $result['error']];
    },
];
require __DIR__ . '/_requests.php';
