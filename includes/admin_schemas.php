<?php
/** Champs des formulaires de l'administration (générés par assets/js/admin.js, nettoyés par cms_clean). */

declare(strict_types=1);

/** Listes de textes modifiables : clé lang/ => libellé. */
const CMS_LISTS = [
    'home.tw_words' => 'Mots animés du titre d’accueil',
    'home.slides' => 'Photos en haut de l’accueil',
    'home.press' => 'RJE dans les médias',
    'home.team.members' => 'Membres de l’équipe',
    'about.focus' => 'Axes d’identité',
    'about.values' => 'Valeurs',
    'about.domains' => 'Domaines d’action',
    'about.domain_timeline' => 'Domaines détaillés',
    'about.poles' => 'Pôles et gouvernance',
    'charter.sections' => 'Articles de la Charte',
    'join.steps' => 'Étapes d’adhésion',
    'join.interests' => 'Domaines d’intérêt (formulaire d’adhésion)',
    'partnerships.types' => 'Types de partenariat (formulaire)',
    'contact.subjects' => 'Sujets de contact (formulaire)',
    'privacy.sections' => 'Politique de confidentialité',
];

const PAGE_TEMPLATES = [
    'presentation' => ['label' => 'Présentation : bannière, texte et image, cartes, appel', 'blocks' => ['banner', 'image_text', 'cards', 'cta']],
    'event' => ['label' => 'Événement : bannière, texte, galerie, questions', 'blocks' => ['banner', 'text', 'gallery', 'faq', 'cta']],
    'simple' => ['label' => 'Texte simple', 'blocks' => ['text']],
    'blank' => ['label' => 'Page vide', 'blocks' => []],
];

function page_fields(): array
{
    return [
        cms_field('title', 'Titre', 'text', true, ['max' => 255]),
        cms_field('description', 'Description pour Google et les partages', 'textarea', true, ['help' => 'Une ou deux phrases, 160 caractères environ.']),
        cms_field('status', 'Visibilité', 'select', false, ['options' => ['published' => 'Publiée', 'draft' => 'Brouillon (invisible du public)']]),
    ];
}

function content_fields(string $table): array
{
    $status = cms_field('status', 'Visibilité', 'select', false, ['side' => true, 'options' => ['draft' => 'Brouillon', 'published' => 'Publié', 'archived' => 'Archivé']]);
    $cover = cms_field('cover_image', 'Image de couverture', 'image', false, ['side' => true]);
    $slug = cms_field('slug', 'Identifiant', 'text', false, ['side' => true, 'help' => 'Laissez vide : il est créé à partir du titre.', 'max' => 90]);
    $title = cms_field('title', 'Titre', 'text', true, ['max' => 255, 'required' => true]);
    return match ($table) {
        'news' => [
            $title, cms_field('excerpt', 'Extrait', 'textarea', true, ['help' => 'Résumé affiché dans les listes.']), cms_field('content', 'Contenu', 'rich', true),
            $status, cms_field('published_at', 'Date de publication', 'date', false, ['side' => true]), $cover, $slug,
        ],
        'projects' => [
            $title, cms_field('summary', 'Résumé', 'textarea', true), cms_field('content', 'Contenu détaillé', 'rich', true, ['help' => 'Facultatif. Affiché sous « En savoir plus ».']),
            $status, cms_field('status_label', 'Avancement', 'select', false, ['side' => true, 'options' => ['now' => 'En cours', 'next' => 'Planifié', 'done' => 'Terminé']]),
            cms_field('period', 'Période', 'text', false, ['side' => true, 'max' => 80]), $cover, $slug,
        ],
        'events' => [
            $title, cms_field('summary', 'Résumé', 'textarea', true), cms_field('content', 'Présentation', 'rich', true),
            $status, cms_field('event_date', 'Date', 'date', false, ['side' => true]), cms_field('end_date', 'Dernier jour', 'date', false, ['side' => true, 'help' => 'Seulement si l’événement dure plusieurs jours.']),
            cms_field('start_time', 'Heure de début', 'time', false, ['side' => true]), cms_field('location', 'Lieu', 'text', false, ['side' => true, 'max' => 190]),
            cms_field('registration', 'Inscriptions en ligne', 'select', false, ['side' => true, 'options' => ['open' => 'Ouvertes', 'closed' => 'Fermées']]),
            cms_field('capacity', 'Nombre de places', 'number', false, ['side' => true, 'help' => 'Laissez vide si les places sont illimitées. Ensuite, liste d’attente.']), $cover, $slug,
        ],
        'formations' => [
            $title, cms_field('summary', 'Résumé', 'textarea', true),
            cms_field('content', 'Programme', 'textarea', true, ['rows' => 14, 'help' => 'Commencez une ligne par « • » pour créer un module. Une ligne courte seule devient un titre.']),
            $status, cms_field('start_date', 'Début', 'date', false, ['side' => true]), cms_field('end_date', 'Fin', 'date', false, ['side' => true]),
            cms_field('location', 'Lieu ou format', 'text', false, ['side' => true, 'max' => 190]), $cover, $slug,
        ],
    };
}

function menu_field(string $menu): array
{
    $fields = [
        cms_field('link', 'Destination', 'link'),
        cms_field('label', 'Libellé', 'text', true, ['help' => 'Laissez vide pour utiliser le nom de la page.', 'max' => 80]),
        cms_field('visible', 'Afficher', 'toggle'),
    ];
    if ($menu === 'header') {
        $fields[] = cms_field('children', 'Sous-menu', 'repeater', false, ['item' => 'Lien', 'fields' => $fields]);
    }
    return cms_field('items', 'Liens', 'repeater', false, ['item' => 'Lien', 'fields' => $fields]);
}

function member_post_fields(): array
{
    $poles = db()->query("SELECT DISTINCT pole FROM members WHERE pole IS NOT NULL UNION SELECT DISTINCT pole FROM member_posts WHERE pole IS NOT NULL ORDER BY 1")->fetchAll(PDO::FETCH_COLUMN);
    return [
        cms_field('title', 'Titre', 'text', true, ['max' => 255, 'required' => true]),
        cms_field('body', 'Message', 'rich', true),
        cms_field('status', 'Visibilité', 'select', false, ['side' => true, 'options' => ['draft' => 'Brouillon', 'published' => 'Publiée']]),
        cms_field('pole', 'Pour qui ?', 'select', false, ['side' => true, 'options' => ['' => 'Tous les membres'] + array_combine($poles, $poles)]),
    ];
}

function donation_fields(): array
{
    return [cms_field('methods', 'Moyens de paiement', 'repeater', false, ['item' => 'Moyen de paiement', 'fields' => [
        cms_field('name', 'Nom', 'text', true, ['max' => 120, 'required' => true, 'help' => 'Par exemple : MonCash, NatCash, virement bancaire, PayPal.']),
        cms_field('holder', 'Au nom de', 'text', false, ['max' => 160, 'help' => 'Le nom qui s’affiche quand on envoie l’argent. Il rassure le donateur.']),
        cms_field('number', 'Numéro de téléphone ou de compte', 'text', false, ['max' => 80]),
        cms_field('details', 'Instructions', 'textarea', true, ['help' => 'Banque, devise du compte, code SWIFT, étapes…']),
        cms_field('link', 'Lien de paiement', 'link', false, ['help' => 'Facultatif : lien PayPal ou autre page de paiement sécurisée.']),
        cms_field('qr', 'Code QR', 'image'),
        cms_field('visible', 'Afficher', 'toggle'),
    ]])];
}

function campaign_fields(): array
{
    return [
        cms_field('subject', 'Objet du courriel', 'text', true, ['max' => 190, 'required' => true]),
        cms_field('body', 'Message', 'rich', true),
    ];
}

function theme_fields(): array
{
    return [
        cms_field('primary', 'Couleur principale', 'color', false, ['help' => 'Boutons, titres, menu.']),
        cms_field('gold', 'Couleur d’accent 1', 'color'),
        cms_field('accent', 'Couleur d’accent 2', 'color'),
        cms_field('canvas', 'Fond du site', 'color'),
        cms_field('font', 'Police', 'select', false, ['options' => array_map(static fn (array $f): string => $f[0], CMS_FONTS)]),
    ];
}

function settings_fields(): array
{
    return [
        cms_field('contact_email', 'Courriel public', 'text', false, ['max' => 190]),
        cms_field('contact_phone', 'Téléphone', 'text', false, ['max' => 40]),
        cms_field('contact_address', 'Adresse', 'text', false, ['max' => 250]),
        cms_field('social_facebook', 'Facebook', 'link'),
        cms_field('social_instagram', 'Instagram', 'link'),
        cms_field('social_linkedin', 'LinkedIn', 'link'),
        cms_field('social_x', 'X', 'link'),
    ];
}

/** Ligne de contenu (colonnes title_fr…) => données de formulaire. */
function content_form_data(string $table, array $row): array
{
    $data = [];
    foreach (content_fields($table) as $field) {
        if ($field['i18n']) {
            foreach (CMS_LANGS as $lang) {
                $value = (string) ($row[$field['name'] . '_' . $lang] ?? '');
                $data[$field['name']][$lang] = $field['type'] === 'rich' && $value !== '' && !preg_match('/^\s*<[a-z]/i', $value) ? cms_sanitize_html(str_replace("\r\n", "\n", $value)) : $value;
            }
        } else {
            $data[$field['name']] = (string) ($row[$field['name']] ?? '');
        }
    }
    return $data;
}
