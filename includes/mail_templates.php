<?php
/**
 * Modèles de courriels — demandes d'adhésion (FR / HT / EN).
 * Chaque fonction renvoie ['subject' => ..., 'html' => ..., 'text' => ...].
 */

declare(strict_types=1);

function mail_texts(string $lang): array
{
    $contact = (string) app_config('mail.membership_to', 'contact@rj-engagee.com');
    $texts = [
        'fr' => [
            'hello' => 'Bonjour :name,',
            'auto' => 'Pour toute question, répondez simplement à ce courriel ou écrivez à ' . $contact,
            'sign' => 'L’équipe du Réseau Jeunesse Engagée (RJE)',
            'interest' => 'Domaine d’intérêt',
            'ack_subject' => 'Nous avons bien reçu votre demande d’adhésion — RJE',
            'ack_body' => [
                'Merci pour votre demande d’adhésion au Réseau Jeunesse Engagée. Nous l’avons bien reçue.',
                'Chaque demande est examinée manuellement par notre équipe. Vous recevrez un courriel dès qu’une décision aura été prise.',
            ],
            'accepted_subject' => 'Bienvenue au RJE — votre adhésion est acceptée',
            'accepted_body' => [
                'Nous avons le plaisir de vous informer que votre demande d’adhésion au Réseau Jeunesse Engagée a été acceptée. Bienvenue !',
                'Vous allez entrer dans un parcours d’intégration progressive (accueil, orientation, formation). Un membre de l’équipe vous contactera prochainement.',
            ],
            'rejected_subject' => 'Votre demande d’adhésion au RJE',
            'rejected_body' => [
                'Après examen, nous ne pouvons pas donner une suite favorable à votre demande d’adhésion pour le moment.',
                'Nous vous remercions sincèrement de l’intérêt que vous portez au Réseau Jeunesse Engagée. Vous pouvez nous écrire à ' . $contact . ' pour toute question.',
            ],
        ],
        'ht' => [
            'hello' => 'Bonjou :name,',
            'auto' => 'Si w gen kesyon, reponn imèl sa a oswa ekri nou nan ' . $contact,
            'sign' => 'Ekip Rezo Jèn Angaje a (RJE)',
            'interest' => 'Domèn enterè',
            'ack_subject' => 'Nou resevwa demann adezyon ou — RJE',
            'ack_body' => [
                'Mèsi paske ou fè demann pou vin manm RJE. Nou byen resevwa demann ou an.',
                'Ekip nou an ap egzamine chak demann youn pa youn. N ap voye yon imèl ba ou depi gen yon desizyon.',
            ],
            'accepted_subject' => 'Byenveni nan RJE — demann adezyon ou aksepte',
            'accepted_body' => [
                'Nou kontan anonse w demann adezyon ou nan RJE aksepte. Byenveni !',
                'Ou pral antre nan yon pakou entegrasyon pwogresif (akèy, oryantasyon, fòmasyon). Yon manm ekip la ap kontakte w byento.',
            ],
            'rejected_subject' => 'Demann adezyon ou nan RJE',
            'rejected_body' => [
                'Apre nou fin egzamine demann ou an, nou pa ka aksepte l pou kounye a.',
                'Mèsi anpil pou enterè ou montre pou RJE. Ou ka ekri nou nan ' . $contact . ' si w gen kesyon.',
            ],
        ],
        'en' => [
            'hello' => 'Hello :name,',
            'auto' => 'For any question, simply reply to this email or write to ' . $contact,
            'sign' => 'The Réseau Jeunesse Engagée (RJE) team',
            'interest' => 'Area of interest',
            'ack_subject' => 'We have received your membership request — RJE',
            'ack_body' => [
                'Thank you for applying to join the Réseau Jeunesse Engagée. We have received your request.',
                'Every request is reviewed manually by our team. You will receive an email as soon as a decision has been made.',
            ],
            'accepted_subject' => 'Welcome to RJE — your membership is approved',
            'accepted_body' => [
                'We are pleased to let you know that your membership request to the Réseau Jeunesse Engagée has been approved. Welcome!',
                'You will now begin a progressive onboarding path (welcome, orientation, training). A team member will contact you shortly.',
            ],
            'rejected_subject' => 'Your RJE membership request',
            'rejected_body' => [
                'After review, we are unable to approve your membership request at this time.',
                'Thank you sincerely for your interest in the Réseau Jeunesse Engagée. You can write to us at ' . $contact . ' with any question.',
            ],
        ],
    ];
    return $texts[$lang] ?? $texts['fr'];
}

function mail_layout(string $title, string $inner, string $footer = ''): string
{
    $footerHtml = $footer !== ''
        ? '<p style="margin:24px 0 0;font-size:12px;color:#6d657c;">' . e($footer) . '</p>'
        : '';
    return '<!DOCTYPE html><html><head><meta charset="UTF-8"><title>' . e($title) . '</title></head>'
        . '<body style="margin:0;padding:0;background:#f3eef9;font-family:Arial,Helvetica,sans-serif;color:#1c1430;">'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f3eef9;padding:24px 0;"><tr><td align="center">'
        . '<table role="presentation" width="600" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%;background:#ffffff;border-radius:8px;overflow:hidden;">'
        . '<tr><td style="background:#3C1168;padding:20px 28px;color:#ffffff;font-size:18px;font-weight:bold;">'
        . 'Réseau Jeunesse Engagée <span style="color:#FBB62D;">· RJE</span></td></tr>'
        . '<tr><td style="padding:28px;font-size:15px;line-height:1.55;">' . $inner . $footerHtml . '</td></tr>'
        . '</table></td></tr></table></body></html>';
}

/** @param string[] $paragraphs */
function mail_paragraphs_html(array $paragraphs): string
{
    $html = '';
    foreach ($paragraphs as $p) {
        $html .= '<p style="margin:0 0 14px;">' . e($p) . '</p>';
    }
    return $html;
}

/**
 * Courriel au demandeur : accusé de réception, acceptation ou refus.
 * @param 'ack'|'accepted'|'rejected' $kind
 */
function membership_applicant_mail(array $r, string $kind): array
{
    $tx = mail_texts((string) ($r['lang'] ?? 'fr'));
    $hello = str_replace(':name', trim((string) $r['first_name']), $tx['hello']);
    $subject = $tx[$kind . '_subject'];
    $body = $tx[$kind . '_body'];

    $inner = '<p style="margin:0 0 14px;">' . e($hello) . '</p>' . mail_paragraphs_html($body);
    $text = $hello . "\n\n" . implode("\n\n", $body);

    if ($kind === 'ack' && !empty($r['interest_domain'])) {
        $inner .= '<p style="margin:0 0 14px;"><strong>' . e($tx['interest']) . ' :</strong> ' . e((string) $r['interest_domain']) . '</p>';
        $text .= "\n\n" . $tx['interest'] . ' : ' . $r['interest_domain'];
    }
    if ($kind === 'accepted') {
        $lang = in_array($r['lang'] ?? '', CMS_LANGS, true) ? $r['lang'] : 'fr';
        $member = load_lang($lang)['member'];
        $link = public_absolute_url('index.php?page=member&lang=' . $lang);
        $how = str_replace(':email', (string) $r['email'], $member['invite_how']);
        $inner .= mail_paragraphs_html([$how]) . '<p style="margin:0 0 14px;"><a style="color:#3C1168;" href="' . e($link) . '">' . e($member['open']) . '</a></p>';
        $text .= "\n\n$how\n$link";
    }
    $inner .= '<p style="margin:20px 0 0;">' . e($tx['sign']) . '</p>';
    $text .= "\n\n" . $tx['sign'] . "\n\n—\n" . $tx['auto'] . "\n";

    return [
        'subject' => $subject,
        'html' => mail_layout($subject, $inner, $tx['auto']),
        'text' => $text,
    ];
}

/**
 * Courriel interne (contact@ + copie admin@) : nouvelle demande à approuver.
 */
function membership_staff_mail(array $r, int $id): array
{
    $name = trim($r['first_name'] . ' ' . $r['last_name']);
    $subject = '[RJE] Nouvelle demande d’adhésion à approuver — ' . $name;
    $link = (app_config('admin_url') !== '' ? app_config('admin_url') . '/' : absolute_url('admin/')) . 'memberships.php?id=' . $id . '#demande-' . $id;
    $langs = ['fr' => 'Français', 'ht' => 'Kreyòl', 'en' => 'English'];

    $fields = [
        'N° de demande' => '#' . $id,
        'Prénom' => $r['first_name'],
        'Nom' => $r['last_name'],
        'Courriel' => $r['email'],
        'Téléphone' => $r['phone'] ?? '',
        'Commune / ville' => $r['commune'] ?? '',
        'Domaine d’intérêt' => $r['interest_domain'],
        'Compétences' => $r['skills'] ?? '',
        'Langue' => $langs[$r['lang'] ?? 'fr'] ?? ($r['lang'] ?? ''),
        'Charte acceptée' => !empty($r['charter_accepted']) ? 'Oui' : 'Non',
    ];

    $rows = '';
    $text = "Une nouvelle demande d’adhésion attend votre approbation.\n\n";
    foreach ($fields as $label => $value) {
        $value = trim((string) $value);
        if ($value === '') {
            $value = '—';
        }
        $rows .= '<tr><td style="padding:6px 12px 6px 0;color:#6d657c;vertical-align:top;white-space:nowrap;">' . e($label)
            . '</td><td style="padding:6px 0;">' . e($value) . '</td></tr>';
        $text .= $label . ' : ' . $value . "\n";
    }
    $motivation = (string) $r['motivation'];
    $text .= "\nMotivation :\n" . $motivation . "\n\nApprouver ou refuser : " . $link . "\n"
        . "Répondre à ce courriel écrit directement au demandeur.\n";

    $inner = '<p style="margin:0 0 16px;">Une nouvelle demande d’adhésion attend votre approbation.</p>'
        . '<table role="presentation" cellpadding="0" cellspacing="0" style="font-size:14px;margin-bottom:16px;">' . $rows . '</table>'
        . '<p style="margin:0 0 6px;color:#6d657c;font-size:14px;">Motivation</p>'
        . '<div style="background:#f3eef9;border-radius:6px;padding:12px 14px;margin-bottom:20px;">' . nl2br(e($motivation)) . '</div>'
        . '<p style="margin:0 0 8px;"><a href="' . e($link) . '" style="display:inline-block;background:#f27042;color:#ffffff;text-decoration:none;padding:10px 18px;border-radius:6px;font-weight:bold;">Approuver ou refuser la demande</a></p>';

    return [
        'subject' => $subject,
        'html' => mail_layout($subject, $inner, 'Répondre à ce courriel écrit directement au demandeur. Le demandeur a reçu un accusé de réception automatique.'),
        'text' => $text,
    ];
}
