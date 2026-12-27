<?php
/** Équipe : liens de profil et page « En savoir plus » (liste « Membres de l'équipe »). */

declare(strict_types=1);

const SOCIAL_ICONS = [
    'facebook' => ['Facebook', '<path d="M14 9h3V6h-3c-1.7 0-3 1.3-3 3v2H8v3h3v7h3v-7h3l1-3h-4V9c0-.6.4-1 1-1z"/>'],
    'x' => ['X', '<path d="M18.9 3H21l-6.6 7.5L22 21h-6.2l-4.9-6.4L5.4 21H3.3l7-8L2 3h6.3l4.4 5.8L18.9 3zm-1.1 16.2h1.7L7.3 4.7H5.5l12.3 14.5z"/>'],
    'instagram' => ['Instagram', '<path d="M7 3h10a4 4 0 014 4v10a4 4 0 01-4 4H7a4 4 0 01-4-4V7a4 4 0 014-4zm0 2a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2H7zm5 2.8A4.2 4.2 0 1112 16.2 4.2 4.2 0 0112 7.8zm0 2a2.2 2.2 0 100 4.4 2.2 2.2 0 000-4.4zm5.1-2.5a1 1 0 110 2 1 1 0 010-2z"/>'],
    'linkedin' => ['LinkedIn', '<path d="M6.3 9.5H3.6V20h2.7V9.5zM5 3.8a1.6 1.6 0 100 3.2 1.6 1.6 0 000-3.2zM20.4 20h-2.7v-5.6c0-1.5-.5-2.5-1.8-2.5-1 0-1.5.7-1.8 1.3-.1.2-.1.5-.1.8V20h-2.7s.1-9.3 0-10.5h2.7v1.5c.4-.6 1.1-1.7 2.8-1.7 2 0 3.6 1.3 3.6 4.2V20z"/>'],
];

function social_icon(string $network, int $size = 20): string
{
    return '<svg viewBox="0 0 24 24" width="' . $size . '" height="' . $size . '" fill="currentColor" aria-hidden="true">' . SOCIAL_ICONS[$network][1] . '</svg>';
}

function person_slug(array $person): string
{
    return cms_slug(cms_plain((string) ($person['name'] ?? '')));
}

function person_find(string $slug): ?array
{
    foreach (load_lang(current_lang())['home']['team']['members'] ?? [] as $person) {
        if ($slug !== '' && person_slug($person) === $slug) {
            return $person;
        }
    }
    return null;
}

/** Réseaux renseignés : réseau => adresse. */
function person_social(array $person): array
{
    return array_filter(array_intersect_key($person, ['facebook' => 1, 'linkedin' => 1, 'instagram' => 1]), static fn ($url): bool => cms_is_external((string) $url));
}

function person_social_links(array $person): string
{
    $name = cms_plain((string) $person['name']);
    $html = '';
    foreach (person_social($person) as $network => $url) {
        $html .= '<a href="' . e($url) . '" target="_blank" rel="noopener noreferrer" aria-label="' . e($name . ' : ' . SOCIAL_ICONS[$network][0]) . '" title="' . SOCIAL_ICONS[$network][0] . '">' . social_icon($network) . '</a>';
    }
    return $html === '' ? '' : '<div class="person-social">' . $html . '</div>';
}

/** Sous la fonction, sur l'accueil : rien tant que la fiche n'a ni réseau ni présentation. */
function person_links(array $person): string
{
    if (!person_social($person) && trim(cms_plain((string) ($person['bio'] ?? ''))) === '') {
        return '';
    }
    return '<div class="person-links" data-cms-list="home.team.members">' . person_social_links($person)
        . '<a class="person-more" href="' . e(page_url('person', ['nom' => person_slug($person)])) . '">' . e(t('team.more'))
        . '<span class="visually-hidden"> : ' . e(cms_plain((string) $person['name'])) . '</span>'
        . '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 8v8M8 12h8"/></svg></a></div>';
}
