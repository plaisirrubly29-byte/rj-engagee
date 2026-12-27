<?php
/**
 * Noyau CMS — textes, pages, sections, blocs, médias, menus, apparence, historique.
 *
 * Principe : les fichiers lang/*.php et pages/*.php restent les valeurs d'origine.
 * Le CMS n'enregistre en base que les différences ; sans base ou sans
 * modification, le site s'affiche exactement comme avant.
 */

declare(strict_types=1);

const CMS_SCHEMA_VERSION = 13;
const CMS_LANGS = ['fr', 'ht', 'en'];

// Marqueurs invisibles (zone à usage privé) posés autour des textes en mode édition.
const CMS_M_OPEN = "\u{E000}";
const CMS_M_SEP = "\u{E001}";
const CMS_M_CLOSE = "\u{E002}";

/** Pages d'origine : libellé admin + sections déplaçables (data-cms-section dans pages/*.php). */
const CMS_PAGES = [
    'home' => ['Accueil', [
        'hero' => 'Bannière principale', 'intro' => 'Adhésion et mission', 'stages' => 'Comment nous agissons',
        'pillars' => 'Piliers', 'domains' => 'Domaines d’action', 'team' => 'Équipe',
        'formations' => 'Formations à venir', 'news' => 'Actualités', 'press' => 'RJE dans les médias', 'cta' => 'Appel à l’action',
    ]],
    'about' => ['À propos', [
        'hero' => 'Bannière', 'compass' => 'Vision et mission', 'values' => 'Valeurs',
        'domains' => 'Domaines', 'governance' => 'Gouvernance', 'cta' => 'Appel à l’action',
    ]],
    'charter' => ['Charte', ['hero' => 'Bannière', 'content' => 'Articles de la Charte']],
    'formations' => ['Formations', ['hero' => 'Bannière', 'list' => 'Liste des formations']],
    'formation' => ['Fiche formation (modèle)', ['hero' => 'Bannière', 'content' => 'Programme et formulaire']],
    'events' => ['Événements', ['hero' => 'Bannière', 'list' => 'À venir et passés']],
    'event' => ['Fiche événement (modèle)', ['hero' => 'Bannière', 'content' => 'Détail et inscription']],
    'projects' => ['Projets', ['hero' => 'Bannière', 'list' => 'Liste des projets', 'cta' => 'Appel à l’action']],
    'news' => ['Actualités', ['hero' => 'Bannière', 'list' => 'Liste des actualités']],
    'article' => ['Article (modèle)', ['hero' => 'Bannière', 'content' => 'Contenu de l’article']],
    'press' => ['RJE dans les médias', ['hero' => 'Bannière', 'list' => 'Liste des reportages']],
    'join' => ['Devenir membre', ['hero' => 'Bannière', 'form' => 'Processus et formulaire']],
    'partnerships' => ['Partenariats', ['hero' => 'Bannière', 'form' => 'Formulaire']],
    'donate' => ['Faire un don', ['hero' => 'Bannière', 'form' => 'Moyens de paiement et formulaire']],
    'contact' => ['Contact', ['hero' => 'Bannière', 'form' => 'Coordonnées et formulaire']],
    'privacy' => ['Confidentialité', ['hero' => 'Bannière', 'content' => 'Articles']],
];

/* ------------------------------------------------------------------ */
/* Schéma                                                              */
/* ------------------------------------------------------------------ */

/** Crée ou met à jour les tables du CMS. Appelé à chaque page d'administration (coût : une lecture). */
function cms_migrate(): void
{
    $from = (int) cms_setting('cms_schema', '0');
    if ($from >= CMS_SCHEMA_VERSION) {
        return;
    }
    // Deux pages ouvertes en même temps après une mise à jour : la seconde attend, puis n'a plus rien à faire.
    $lock = "CONCAT('rje_migrate_', DATABASE())";
    db()->query("SELECT GET_LOCK($lock, 30)")->fetchColumn();
    try {
        $stmt = db()->query("SELECT setting_value FROM settings WHERE setting_key = 'cms_schema'");
        $from = (int) $stmt->fetchColumn();
        if ($from < CMS_SCHEMA_VERSION) {
            cms_migrate_from($from);
        }
    } finally {
        db()->query("SELECT RELEASE_LOCK($lock)")->fetchColumn();
    }
}

function cms_migrate_from(int $from): void
{
    $engine = ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';
    db()->exec("CREATE TABLE IF NOT EXISTS cms_texts (
        lang CHAR(2) NOT NULL,
        text_key VARCHAR(150) NOT NULL,
        value MEDIUMTEXT NULL,
        is_list TINYINT(1) NOT NULL DEFAULT 0,
        updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (lang, text_key)
    )$engine");
    db()->exec("CREATE TABLE IF NOT EXISTS cms_pages (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT,
        slug VARCHAR(100) NOT NULL,
        is_system TINYINT(1) NOT NULL DEFAULT 0,
        title_fr VARCHAR(255) NULL, title_ht VARCHAR(255) NULL, title_en VARCHAR(255) NULL,
        description_fr TEXT NULL, description_ht TEXT NULL, description_en TEXT NULL,
        status ENUM('draft','published') NOT NULL DEFAULT 'draft',
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (id), UNIQUE KEY uq_cms_pages_slug (slug)
    )$engine");
    db()->exec("CREATE TABLE IF NOT EXISTS cms_blocks (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT,
        page_slug VARCHAR(100) NOT NULL,
        kind ENUM('section','block') NOT NULL,
        ref VARCHAR(60) NOT NULL,
        data MEDIUMTEXT NULL,
        position INT NOT NULL DEFAULT 0,
        is_visible TINYINT(1) NOT NULL DEFAULT 1,
        PRIMARY KEY (id), KEY idx_cms_blocks_page (page_slug, position)
    )$engine");
    db()->exec("CREATE TABLE IF NOT EXISTS cms_media (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT,
        path VARCHAR(190) NOT NULL,
        name VARCHAR(190) NOT NULL,
        mime VARCHAR(80) NOT NULL,
        size INT UNSIGNED NOT NULL DEFAULT 0,
        width INT UNSIGNED NULL, height INT UNSIGNED NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id), UNIQUE KEY uq_cms_media_path (path)
    )$engine");
    db()->exec("CREATE TABLE IF NOT EXISTS cms_revisions (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT,
        admin_id INT UNSIGNED NULL,
        entity VARCHAR(20) NOT NULL,
        entity_key VARCHAR(190) NOT NULL,
        label VARCHAR(255) NOT NULL,
        snapshot MEDIUMTEXT NOT NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id), KEY idx_cms_rev_entity (entity, entity_key)
    )$engine");
    foreach (['news', 'projects'] as $table) {
        if (!db()->query("SHOW COLUMNS FROM $table LIKE 'cover_image'")->fetch()) {
            db()->exec("ALTER TABLE $table ADD cover_image VARCHAR(255) NULL AFTER content_en");
        }
    }
    if ($from < 2) { // une seule fois : l'article peut avoir été supprimé depuis
        require_once __DIR__ . '/cms_seed_noel.php';
        cms_seed_noel();
    }
    foreach ([
        'auth_version' => 'INT UNSIGNED NOT NULL DEFAULT 0', 'totp_secret' => 'VARCHAR(64) NULL', 'totp_last' => 'INT UNSIGNED NOT NULL DEFAULT 0',
        'recovery_codes' => 'TEXT NULL', 'reset_token' => 'CHAR(64) NULL', 'reset_expires' => 'DATETIME NULL',
    ] as $column => $type) {
        if (!db()->query("SHOW COLUMNS FROM admins LIKE '$column'")->fetch()) {
            db()->exec("ALTER TABLE admins ADD $column $type");
        }
    }
    member_install();
    events_install();
    newsletter_install();
    campaigns_install();
    member_space_install();
    donations_install();
    if ($from < 8) {
        require_once __DIR__ . '/cms_seed_news.php';
        cms_seed_news();
    }
    if ($from < 10) {
        require_once __DIR__ . '/cms_seed_noel_espoir.php';
        cms_seed_noel_espoir();
    }
    if ($from < 11) {
        db()->exec('DROP TABLE IF EXISTS member_codes'); // codes temporaires, désormais gardés dans la session
        foreach (glob(dirname(__DIR__) . '/uploads/*.{jpg,jpeg,webp}', GLOB_BRACE) ?: [] as $file) {
            cms_image_clean($file);
        }
    }
    if ($from < 12) {
        require_once __DIR__ . '/cms_seed_noel.php';
        cms_noel_espoir_article();
    }
    // Menu déjà personnalisé : on y ajoute le lien, qui reste caché tant qu'aucun moyen de paiement n'est saisi.
    $menus = cms_setting_json('menus');
    if ($from < 7 && isset($menus['header']) && !str_contains(cms_json($menus['header']), 'page:donate')) {
        $menus['header'][] = ['label' => ['fr' => '', 'ht' => '', 'en' => ''], 'link' => 'page:donate', 'visible' => true, 'children' => []];
        cms_setting_write('menus', cms_json($menus));
    }
    if ($from < 13) {
        // Menus déjà personnalisés : « RJE dans les médias » après les actualités.
        foreach (['header', 'footer_resources'] as $menu) {
            if (isset($menus[$menu]) && !str_contains(cms_json($menus[$menu]), 'page:press')) {
                $at = array_search('page:news', array_column($menus[$menu], 'link'), true);
                array_splice($menus[$menu], $at === false ? count($menus[$menu]) : $at + 1, 0, [['label' => ['fr' => '', 'ht' => '', 'en' => ''], 'link' => 'page:press', 'visible' => true, 'children' => []]]);
                cms_setting_write('menus', cms_json($menus));
            }
        }
        // Équipe déjà modifiée dans l'administration : on complète seulement la fiche de Kerline Jean-Paul.
        $team = db()->query("SELECT lang, value FROM cms_texts WHERE text_key = 'home.team.members' AND is_list = 1")->fetchAll();
        $update = db()->prepare("UPDATE cms_texts SET value = ? WHERE lang = ? AND text_key = 'home.team.members'");
        foreach ($team as $row) {
            $people = json_decode((string) $row['value'], true) ?: [];
            foreach ($people as $i => $person) {
                if (str_starts_with(cms_slug((string) ($person['name'] ?? '')), 'kerline-jean-paul')) {
                    $people[$i] = array_filter($person) + ['facebook' => 'https://www.facebook.com/share/1XzdhgVi7y/', 'linkedin' => 'https://www.linkedin.com/in/kerline-jean-paul-152160221', 'instagram' => 'https://www.instagram.com/jeanpaulstania'] + $person;
                    $update->execute([cms_json($people), $row['lang']]);
                }
            }
        }
    }
    cms_setting_write('cms_schema', (string) CMS_SCHEMA_VERSION);
}

/* ------------------------------------------------------------------ */
/* Réglages (table settings)                                           */
/* ------------------------------------------------------------------ */

function &cms_settings_cache(): ?array
{
    static $cache = null;
    return $cache;
}

function cms_setting(string $key, ?string $default = null): ?string
{
    $cache = &cms_settings_cache();
    if ($cache === null) {
        try {
            $cache = db()->query('SELECT setting_key, setting_value FROM settings')->fetchAll(PDO::FETCH_KEY_PAIR);
        } catch (Throwable $e) {
            $cache = [];
        }
    }
    return $cache[$key] ?? $default;
}

function cms_setting_json(string $key): array
{
    $value = json_decode((string) cms_setting($key, ''), true);
    return is_array($value) ? $value : [];
}

function cms_setting_write(string $key, ?string $value): void
{
    if ($value === null) {
        db()->prepare('DELETE FROM settings WHERE setting_key = ?')->execute([$key]);
    } else {
        db()->prepare('INSERT INTO settings (setting_key, setting_value) VALUES (?, ?)
            ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)')->execute([$key, $value]);
    }
    $cache = &cms_settings_cache();
    $cache = null;
}

/** Enregistre un réglage en gardant l'ancienne valeur dans l'historique. */
function cms_setting_save(string $key, ?string $value, string $label): void
{
    if ($value === cms_setting($key)) {
        return;
    }
    cms_revision('setting', $key, $label);
    cms_setting_write($key, $value);
}

function cms_json(mixed $value): string
{
    return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR);
}

/* ------------------------------------------------------------------ */
/* Mode édition                                                        */
/* ------------------------------------------------------------------ */

/** Vrai uniquement quand le site est affiché dans l'éditeur visuel par une personne autorisée. */
function cms_edit_mode(): bool
{
    static $on = null;
    if ($on === null) {
        $on = ($_GET['cms_edit'] ?? '') === '1'
            && !str_contains($_SERVER['SCRIPT_NAME'] ?? '', '/admin/')
            && !str_contains($_SERVER['SCRIPT_NAME'] ?? '', '/handlers/')
            && admin_can('pages');
    }
    return $on;
}

function cms_mark(string $key, string $value): string
{
    return cms_edit_mode() ? CMS_M_OPEN . $key . CMS_M_SEP . $value . CMS_M_CLOSE : $value;
}

/** Retire les marqueurs d'édition d'un texte. */
function cms_plain(string $value): string
{
    if (!str_contains($value, CMS_M_CLOSE) && !str_contains($value, CMS_M_OPEN)) {
        return $value;
    }
    $value = preg_replace('/\x{E000}[^\x{E001}]*\x{E001}/u', '', $value) ?? $value;
    return str_replace([CMS_M_OPEN, CMS_M_SEP, CMS_M_CLOSE], '', $value);
}

/** Transforme les marqueurs en <span data-cms> dans le texte, et les supprime ailleurs. */
function cms_filter_output(string $html): string
{
    $html = preg_replace_callback(
        '~<(title|option|textarea|script|style)\b[^>]*>.*?</\1>~si',
        static fn (array $m): string => cms_plain($m[0]),
        $html
    ) ?? $html;
    $html = preg_replace_callback('~<[^>]+>~', static fn (array $m): string => cms_plain($m[0]), $html) ?? $html;
    $html = preg_replace('/\x{E000}([^\x{E001}]*)\x{E001}/u', '<span class="cms-t" data-cms="$1">', $html) ?? $html;
    return str_replace(CMS_M_CLOSE, '</span>', $html);
}

/* ------------------------------------------------------------------ */
/* Textes (surcouche des fichiers lang/)                               */
/* ------------------------------------------------------------------ */

function cms_lang_base(string $lang): array
{
    static $cache = [];
    return $cache[$lang] ??= require __DIR__ . '/../lang/' . (in_array($lang, CMS_LANGS, true) ? $lang : 'fr') . '.php';
}

function cms_path_get(array $data, string $key): mixed
{
    foreach (explode('.', $key) as $part) {
        if (!is_array($data) || !array_key_exists($part, $data)) {
            return null;
        }
        $data = $data[$part];
    }
    return $data;
}

function cms_path_set(array &$data, string $key, mixed $value): bool
{
    $ref = &$data;
    foreach (explode('.', $key) as $part) {
        if (!is_array($ref) || !array_key_exists($part, $ref)) {
            return false;
        }
        $ref = &$ref[$part];
    }
    $ref = $value;
    return true;
}

function &cms_dict_cache(): array
{
    static $cache = [];
    return $cache;
}

/** Dictionnaire effectif d'une langue : fichier d'origine + modifications du CMS. */
function cms_dict(string $lang): array
{
    $cache = &cms_dict_cache();
    if (isset($cache[$lang])) {
        return $cache[$lang];
    }
    $dict = cms_lang_base($lang);
    $rows = [];
    try {
        $stmt = db()->prepare('SELECT text_key, value, is_list FROM cms_texts WHERE lang = ?');
        $stmt->execute([$lang]);
        $rows = $stmt->fetchAll();
    } catch (Throwable $e) {
        // Tables CMS absentes : le site garde ses textes d'origine.
    }
    if ($rows) {
        $fr = $lang === 'fr' ? [] : cms_dict('fr');
        foreach ($rows as $row) {
            $value = $row['is_list'] ? json_decode((string) $row['value'], true) : (string) $row['value'];
            if ($row['is_list'] && !is_array($value)) {
                continue;
            }
            if ($lang !== 'fr') {
                $value = cms_fill_from($value, cms_path_get($fr, $row['text_key']));
            }
            cms_path_set($dict, $row['text_key'], $value);
        }
    }
    return $cache[$lang] = $dict;
}

/** Complète les valeurs vides par leur équivalent français. */
function cms_fill_from(mixed $value, mixed $fallback): mixed
{
    if (is_array($value)) {
        foreach ($value as $k => $v) {
            $value[$k] = cms_fill_from($v, is_array($fallback) ? ($fallback[$k] ?? '') : '');
        }
        return $value;
    }
    return $value === '' && is_string($fallback) ? $fallback : $value;
}

/** Pose les marqueurs d'édition sur toutes les feuilles (sauf chemins et réglages d'images). */
function cms_mark_dict(array $dict, string $prefix = ''): array
{
    foreach ($dict as $k => $v) {
        $key = $prefix === '' ? (string) $k : $prefix . '.' . $k;
        if (is_array($v)) {
            $dict[$k] = cms_mark_dict($v, $key);
        } elseif (is_string($v) && !in_array($k, CMS_RAW_FIELDS, true)) {
            $dict[$k] = cms_mark($key, $v);
        }
    }
    return $dict;
}

/** Si la clé est (dans) une liste, renvoie la clé de cette liste ; sinon null. */
function cms_list_root(string $key): ?string
{
    $node = cms_lang_base('fr');
    $path = [];
    foreach (explode('.', $key) as $part) {
        if (!is_array($node) || !array_key_exists($part, $node)) {
            return null;
        }
        $node = $node[$part];
        $path[] = $part;
        if (is_array($node) && $node !== [] && array_is_list($node)) {
            return implode('.', $path);
        }
    }
    return null;
}

/** Valeurs brutes enregistrées (une traduction vide reste vide, sans repli français). */
function cms_text_values(string $key): array
{
    $values = [];
    foreach (CMS_LANGS as $lang) {
        $stmt = db()->prepare('SELECT value, is_list FROM cms_texts WHERE lang = ? AND text_key = ?');
        $stmt->execute([$lang, $key]);
        $row = $stmt->fetch();
        $values[$lang] = $row
            ? ($row['is_list'] ? (json_decode((string) $row['value'], true) ?: []) : (string) $row['value'])
            : cms_path_get(cms_lang_base($lang), $key);
    }
    return $values;
}

/** @param array<string, string|array> $values langue => valeur */
function cms_text_write(string $key, array $values): void
{
    foreach (CMS_LANGS as $lang) {
        if (!array_key_exists($lang, $values)) {
            continue;
        }
        $value = $values[$lang];
        if ($value === cms_path_get(cms_lang_base($lang), $key)) {
            db()->prepare('DELETE FROM cms_texts WHERE lang = ? AND text_key = ?')->execute([$lang, $key]);
            continue;
        }
        db()->prepare('INSERT INTO cms_texts (lang, text_key, value, is_list) VALUES (?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE value = VALUES(value), is_list = VALUES(is_list)')
            ->execute([$lang, $key, is_array($value) ? cms_json($value) : $value, is_array($value) ? 1 : 0]);
    }
    $cache = &cms_dict_cache();
    $cache = [];
}

/** Champs de liste identiques dans les trois langues, modifiés seulement dans la fiche. */
const CMS_RAW_FIELDS = ['photo', 'focus', 'm1', 'u1', 'm2', 'u2', 'm3', 'u3', 'facebook', 'linkedin', 'instagram'];

/** Partie d'une photo à garder quand l'écran est étroit. */
const PHOTO_FOCUS = ['center' => 'Le centre', 'left' => 'La gauche', 'mid-left' => 'Un peu à gauche', 'mid-right' => 'Un peu à droite', 'right' => 'La droite'];

/** Description des champs d'un élément de liste (équipe, valeurs, articles de la Charte…). */
function cms_list_fields(string $key): array
{
    $sample = cms_path_get(cms_lang_base('fr'), $key)[0] ?? '';
    if (!is_array($sample)) {
        return [cms_field('value', 'Texte', 'text', true)];
    }
    $labels = ['t' => ['Titre', 'text'], 'd' => ['Texte', 'textarea'], 'name' => ['Nom', 'text'], 'role' => ['Fonction', 'text'], 'photo' => ['Photo', 'image'], 'focus' => ['Partie à garder sur téléphone', 'select'],
        'bio' => ['Présentation (page « En savoir plus »)', 'textarea'], 'facebook' => ['Lien Facebook', 'url'], 'linkedin' => ['Lien LinkedIn', 'url'], 'instagram' => ['Lien Instagram', 'url'],
        'm1' => ['Média 1', 'text'], 'u1' => ['Lien de l’article 1', 'url'], 'm2' => ['Média 2', 'text'], 'u2' => ['Lien de l’article 2', 'url'], 'm3' => ['Média 3', 'text'], 'u3' => ['Lien de l’article 3', 'url']];
    $fields = [];
    foreach (array_keys($sample) as $name) {
        [$label, $type] = $labels[$name] ?? [ucfirst((string) $name), 'text'];
        $fields[] = cms_field((string) $name, $label, $type, !in_array($name, CMS_RAW_FIELDS, true), $type === 'select' ? ['options' => PHOTO_FOCUS] : []);
    }
    return $fields;
}

/** Liste multilingue => éléments {champ: {fr, ht, en}} pour le formulaire. */
function cms_list_items(string $key): array
{
    $values = cms_text_values($key);
    $fields = cms_list_fields($key);
    $scalar = $fields[0]['name'] === 'value';
    $items = [];
    foreach (($values['fr'] ?: []) as $i => $_) {
        $item = [];
        foreach ($fields as $field) {
            $name = $field['name'];
            $read = static fn (string $lang): string => (string) ($scalar ? ($values[$lang][$i] ?? '') : ($values[$lang][$i][$name] ?? ''));
            $item[$name] = $field['i18n'] ? array_combine(CMS_LANGS, array_map($read, CMS_LANGS)) : $read('fr');
        }
        $items[] = $item;
    }
    return $items;
}

function cms_list_write(string $key, array $items): void
{
    $fields = cms_list_fields($key);
    $scalar = $fields[0]['name'] === 'value';
    $values = array_fill_keys(CMS_LANGS, []);
    foreach ($items as $item) {
        foreach (CMS_LANGS as $lang) {
            $out = [];
            foreach ($fields as $field) {
                $v = $item[$field['name']] ?? '';
                $out[$field['name']] = (string) ($field['i18n'] ? ($v[$lang] ?? '') : $v);
            }
            $values[$lang][] = $scalar ? $out['value'] : $out;
        }
    }
    cms_text_write($key, $values);
}

/* ------------------------------------------------------------------ */
/* Champs de formulaire et nettoyage des données                       */
/* ------------------------------------------------------------------ */

function cms_field(string $name, string $label, string $type = 'text', bool $i18n = false, array $extra = []): array
{
    return ['name' => $name, 'label' => $label, 'type' => $type, 'i18n' => $i18n] + $extra;
}

/** Nettoie des données reçues selon la description des champs. Toute clé inconnue est ignorée. */
function cms_clean(array $fields, array $input): array
{
    $out = [];
    foreach ($fields as $field) {
        $name = $field['name'];
        $value = $input[$name] ?? null;
        if ($field['type'] === 'repeater') {
            $rows = [];
            foreach (array_slice(is_array($value) ? array_values($value) : [], 0, 60) as $row) {
                $rows[] = cms_clean($field['fields'], is_array($row) ? $row : []);
            }
            $out[$name] = $rows;
        } elseif ($field['i18n']) {
            foreach (CMS_LANGS as $lang) {
                $out[$name][$lang] = cms_clean_value($field, is_array($value) ? ($value[$lang] ?? '') : ($lang === 'fr' ? $value : ''));
            }
        } else {
            $out[$name] = cms_clean_value($field, $value);
        }
    }
    return $out;
}

function cms_clean_value(array $field, mixed $value): string|bool
{
    if ($field['type'] === 'toggle') {
        return filter_var($value, FILTER_VALIDATE_BOOL);
    }
    $value = trim(cms_plain(str_replace("\r\n", "\n", is_scalar($value) ? (string) $value : '')));
    return match ($field['type']) {
        'rich' => cms_sanitize_html($value),
        'image' => cms_clean_media_path($value),
        'link', 'url' => cms_clean_link($value),
        'select' => array_key_exists($value, $field['options']) ? $value : (string) array_key_first($field['options']),
        'color' => preg_match('/^#[0-9a-f]{6}$/i', $value) ? strtolower($value) : '',
        'date' => preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) ? $value : '',
        'time' => preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $value) ? $value : '',
        'number' => preg_match('/^[1-9]\d{0,4}$/', $value) ? $value : '',
        'textarea' => mb_substr($value, 0, 20000),
        default => mb_substr(str_replace("\n", ' ', $value), 0, (int) ($field['max'] ?? 500)),
    };
}

function cms_clean_media_path(string $path): string
{
    return preg_match('~^(?:(?:uploads|img)/)?[\w.-]+(?:/[\w.-]+)*$~u', $path) && !str_contains($path, '..') ? mb_substr($path, 0, 250) : '';
}

function cms_clean_link(string $link): string
{
    if ($link === '' || preg_match('/^page:[a-z0-9_-]+$/', $link) || preg_match('~^(https?://|mailto:|tel:|#|/(?!/))\S*$~i', $link)) {
        return mb_substr($link, 0, 500);
    }
    // « exemple.org/page » saisi sans protocole
    return preg_match('~^[\w-]+(\.[\w-]+)+(/\S*)?$~u', $link) ? 'https://' . $link : '';
}

/** Adresse publique d'un lien CMS (« page:join », URL, courriel…). */
function cms_href(string $link): string
{
    return str_starts_with($link, 'page:') ? page_url(substr($link, 5)) : ($link !== '' ? $link : '#');
}

function cms_is_external(string $link): bool
{
    return (bool) preg_match('~^https?://~i', $link);
}

/** HTML riche : liste blanche de balises, aucun attribut hors href / src / alt. */
function cms_sanitize_html(string $html): string
{
    if (trim($html) === '') {
        return '';
    }
    if (!str_contains($html, '<')) {
        $parts = preg_split('/\n{2,}/', $html) ?: [];
        return implode('', array_map(static fn (string $p): string => '<p>' . nl2br(e(trim($p)), false) . '</p>', $parts));
    }
    $doc = new DOMDocument('1.0', 'UTF-8');
    $previous = libxml_use_internal_errors(true);
    $doc->loadHTML('<?xml encoding="UTF-8"><body>' . $html . '</body>', LIBXML_NONET);
    libxml_clear_errors();
    libxml_use_internal_errors($previous);
    $body = $doc->getElementsByTagName('body')->item(0);
    return $body ? trim(cms_sanitize_children($body)) : '';
}

function cms_sanitize_children(DOMNode $parent): string
{
    static $allowed = ['p', 'br', 'strong', 'em', 'u', 'a', 'ul', 'ol', 'li', 'h2', 'h3', 'h4', 'blockquote', 'hr', 'img'];
    static $rename = ['b' => 'strong', 'i' => 'em', 'div' => 'p', 'h1' => 'h2', 'h5' => 'h4', 'h6' => 'h4'];
    static $drop = ['script', 'style', 'iframe', 'object', 'embed', 'noscript', 'template', 'svg', 'math', 'title', 'head', 'textarea', 'select'];
    $out = '';
    foreach ($parent->childNodes as $node) {
        if ($node instanceof DOMText) {
            $out .= e($node->textContent);
            continue;
        }
        if (!$node instanceof DOMElement) {
            continue;
        }
        $tag = strtolower($node->tagName);
        if (in_array($tag, $drop, true)) {
            continue;
        }
        $tag = $rename[$tag] ?? $tag;
        if ($tag === 'p' && $node->getElementsByTagName('p')->length + $node->getElementsByTagName('div')->length + $node->getElementsByTagName('ul')->length > 0) {
            $tag = ''; // conteneur : on garde seulement son contenu
        }
        if ($tag === 'br' || $tag === 'hr') {
            $out .= "<$tag>";
            continue;
        }
        if ($tag === 'img') {
            $src = $node->getAttribute('src');
            $pos = strpos($src, 'uploads/');
            $src = $pos === false ? '' : cms_clean_media_path(substr($src, $pos));
            if ($src !== '') {
                $out .= '<img src="' . e($src) . '" alt="' . e($node->getAttribute('alt')) . '" loading="lazy">';
            }
            continue;
        }
        $inner = cms_sanitize_children($node);
        if (!in_array($tag, $allowed, true)) {
            $out .= $inner;
            continue;
        }
        if ($tag === 'a') {
            $href = cms_clean_link(trim($node->getAttribute('href')));
            $out .= $href === '' ? $inner : '<a href="' . e($href) . '"' . (cms_is_external($href) ? ' target="_blank" rel="noopener noreferrer"' : '') . '>' . $inner . '</a>';
            continue;
        }
        if ($tag === 'p' && trim(str_replace(['<br>', "\u{A0}"], '', $inner)) === '') {
            continue;
        }
        $out .= "<$tag>$inner</$tag>";
    }
    return $out;
}

/** Affiche un contenu long : HTML de l'éditeur ou ancien texte simple. */
function cms_rich(string $content): string
{
    if (!preg_match('/^\s*<(p|h[2-4]|ul|ol|blockquote|hr|img|strong|em|a|u)\b/i', $content)) {
        return nl2br(e($content));
    }
    $html = cms_sanitize_html($content);
    $html = str_replace('src="uploads/', 'src="' . e(base_url('uploads/')), $html);
    return preg_replace_callback('/href="page:([a-z0-9_-]+)"/', static fn (array $m): string => 'href="' . e(page_url($m[1])) . '"', $html) ?? $html;
}

/* ------------------------------------------------------------------ */
/* Médias                                                              */
/* ------------------------------------------------------------------ */

function cms_upload_dir(): string
{
    return dirname(__DIR__) . '/uploads';
}

/** URL d'un média : « uploads/x.jpg », « img/x.jpg » ou nom simple dans assets/img. */
function media_url(string $path): string
{
    if (str_starts_with($path, 'uploads/')) {
        return base_url($path);
    }
    return asset(str_starts_with($path, 'img/') ? $path : 'img/' . ltrim($path, '/'));
}

/** Enregistre un fichier envoyé. Le type est lu dans le contenu, jamais dans le nom. */
function cms_media_store(array $file): array
{
    $errors = [UPLOAD_ERR_INI_SIZE => 'Fichier trop lourd pour le serveur (limite : ' . ini_get('upload_max_filesize') . ').', UPLOAD_ERR_NO_FILE => 'Aucun fichier reçu.'];
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        throw new RuntimeException($errors[$file['error'] ?? UPLOAD_ERR_NO_FILE] ?? 'L’envoi a échoué. Réessayez.');
    }
    if ($file['size'] > 12 * 1024 * 1024) {
        throw new RuntimeException('Fichier trop lourd : 12 Mo maximum.');
    }
    $types = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif', 'application/pdf' => 'pdf'];
    $mime = (string) (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    if (!isset($types[$mime])) {
        throw new RuntimeException('Format non accepté. Utilisez JPG, PNG, WebP, GIF ou PDF.');
    }
    $width = $height = null;
    if ($mime !== 'application/pdf') {
        $size = @getimagesize($file['tmp_name']);
        if (!$size) {
            throw new RuntimeException('Cette image est illisible.');
        }
        [$width, $height] = $size;
        if ($width * $height > 40_000_000) {
            throw new RuntimeException('Image trop grande : 40 mégapixels maximum.');
        }
    }
    $dir = cms_upload_dir();
    if (!is_dir($dir) && !mkdir($dir, 0755, true) || !is_writable($dir)) {
        throw new RuntimeException('Le dossier uploads/ n’est pas accessible en écriture sur le serveur.');
    }
    $base = cms_slug(pathinfo((string) $file['name'], PATHINFO_FILENAME)) ?: 'media';
    $name = mb_substr($base, 0, 60) . '-' . bin2hex(random_bytes(4)) . '.' . $types[$mime];
    if (!move_uploaded_file($file['tmp_name'], "$dir/$name")) {
        throw new RuntimeException('Le fichier n’a pas pu être enregistré.');
    }
    @chmod("$dir/$name", 0644);
    if ($width !== null && $mime !== 'image/gif') {
        [$width, $height] = cms_image_optimize("$dir/$name", $mime, $width, $height);
    }
    $row = ['path' => "uploads/$name", 'name' => mb_substr((string) $file['name'], 0, 190), 'mime' => $mime, 'size' => (int) filesize("$dir/$name"), 'width' => $width, 'height' => $height];
    db()->prepare('INSERT INTO cms_media (path, name, mime, size, width, height) VALUES (?, ?, ?, ?, ?, ?)')->execute(array_values($row));
    return ['id' => (int) db()->lastInsertId()] + $row;
}

/** Redresse (EXIF) et réduit les photos à 2000 px : pages légères sur mobile. */
function cms_image_optimize(string $path, string $mime, int $width, int $height): array
{
    if (!extension_loaded('gd')) {
        return [$width, $height];
    }
    $angle = 0;
    if ($mime === 'image/jpeg' && function_exists('exif_read_data')) {
        $angle = [3 => 180, 6 => -90, 8 => 90][(int) ((@exif_read_data($path))['Orientation'] ?? 0)] ?? 0;
    }
    // Réenregistrer une photo retire aussi ses données cachées, dont la position GPS du téléphone.
    if ($angle === 0 && max($width, $height) <= 2000 && !cms_image_has_metadata($path)) {
        return [$width, $height];
    }
    $image = @imagecreatefromstring((string) file_get_contents($path));
    if (!$image) {
        return [$width, $height];
    }
    imagepalettetotruecolor($image);
    if ($angle !== 0) {
        $image = imagerotate($image, $angle, 0);
    }
    $ratio = min(1, 2000 / max(imagesx($image), imagesy($image)));
    if ($ratio < 1) {
        $image = imagescale($image, (int) round(imagesx($image) * $ratio), (int) round(imagesy($image) * $ratio), IMG_BICUBIC);
    }
    imagealphablending($image, false);
    imagesavealpha($image, true);
    match ($mime) {
        'image/jpeg' => imagejpeg($image, $path, 86),
        'image/webp' => imagewebp($image, $path, 84),
        default => imagepng($image, $path, 7),
    };
    return [imagesx($image), imagesy($image)];
}

/** Données cachées dans une photo : lieu, appareil, date. */
function cms_image_has_metadata(string $path): bool
{
    return (bool) preg_match('/Exif\0\0|ns\.adobe\.com|EXIF|XMP |eXIf|Photoshop 3\.0/', (string) file_get_contents($path, false, null, 0, 262144));
}

/** Retire la position GPS et les autres données cachées d'une photo déjà publiée. */
function cms_image_clean(string $path): void
{
    $info = @getimagesize($path);
    if ($info && cms_image_has_metadata($path) && is_writable($path)) {
        cms_image_optimize($path, $info['mime'], $info[0], $info[1]);
    }
}

/** Endroits où un média est utilisé (pour éviter de casser le site en le supprimant). */
function cms_media_usage(string $path): array
{
    $like = '%' . addcslashes($path, '%_\\') . '%';
    $checks = [
        'une page' => 'SELECT COUNT(*) FROM cms_blocks WHERE data LIKE ?',
        'une liste ou l’équipe' => 'SELECT COUNT(*) FROM cms_texts WHERE value LIKE ?',
        'les images du site ou l’apparence' => 'SELECT COUNT(*) FROM settings WHERE setting_value LIKE ?',
        'une formation' => "SELECT COUNT(*) FROM formations WHERE CONCAT_WS('|', cover_image, content_fr, content_ht, content_en) LIKE ?",
        'un événement' => "SELECT COUNT(*) FROM events WHERE CONCAT_WS('|', cover_image, content_fr, content_ht, content_en) LIKE ?",
        'un projet' => "SELECT COUNT(*) FROM projects WHERE CONCAT_WS('|', cover_image, content_fr, content_ht, content_en) LIKE ?",
        'une actualité' => "SELECT COUNT(*) FROM news WHERE CONCAT_WS('|', cover_image, content_fr, content_ht, content_en) LIKE ?",
    ];
    $used = [];
    foreach ($checks as $label => $sql) {
        $stmt = db()->prepare($sql);
        $stmt->execute([$like]);
        if ((int) $stmt->fetchColumn() > 0) {
            $used[] = $label;
        }
    }
    return $used;
}

function cms_slug(string $text): string
{
    $text = strtr(mb_strtolower(trim($text)), [
        'à' => 'a', 'â' => 'a', 'ä' => 'a', 'á' => 'a', 'ç' => 'c', 'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e',
        'î' => 'i', 'ï' => 'i', 'ô' => 'o', 'ö' => 'o', 'ò' => 'o', 'ù' => 'u', 'û' => 'u', 'ü' => 'u', 'œ' => 'oe', '’' => '-', "'" => '-',
    ]);
    return mb_substr(trim(preg_replace('/[^a-z0-9]+/', '-', $text) ?? '', '-'), 0, 90);
}

/* ------------------------------------------------------------------ */
/* Pages et mises en page                                              */
/* ------------------------------------------------------------------ */

function cms_page(string $slug): ?array
{
    static $cache = null;
    if ($cache === null) {
        $cache = [];
        try {
            foreach (db()->query('SELECT * FROM cms_pages') as $row) {
                $cache[$row['slug']] = $row;
            }
        } catch (Throwable $e) {
        }
    }
    return $cache[$slug] ?? null;
}

function cms_page_visible(string $slug): bool
{
    $row = cms_page($slug);
    return $row ? $row['status'] === 'published' : isset(CMS_PAGES[$slug]);
}

/** Texte traduit d'une ligne (title_fr…), repli français sans mention. */
function cms_row_text(array $row, string $field): string
{
    return (string) (($row[$field . '_' . current_lang()] ?? '') ?: ($row[$field . '_fr'] ?? ''));
}

/** Pages proposées dans les listes de liens : valeur => libellé. */
function cms_link_options(): array
{
    $options = [];
    foreach (CMS_PAGES as $slug => [$label]) {
        if (!in_array($slug, ['article', 'formation', 'event'], true)) {
            $options['page:' . $slug] = $label;
        }
    }
    foreach (db()->query('SELECT slug, title_fr, status FROM cms_pages WHERE is_system = 0 ORDER BY title_fr') as $row) {
        $options['page:' . $row['slug']] = $row['title_fr'] . ($row['status'] === 'draft' ? ' (brouillon)' : '');
    }
    return $options;
}

function cms_layout(string $slug): array
{
    try {
        $stmt = db()->prepare('SELECT * FROM cms_blocks WHERE page_slug = ? ORDER BY position, id');
        $stmt->execute([$slug]);
        return $stmt->fetchAll();
    } catch (Throwable $e) {
        return [];
    }
}

/** Inscrit en base les sections d'origine d'une page pour pouvoir les ordonner. */
function cms_layout_init(string $slug): array
{
    $rows = cms_layout($slug);
    $all = cms_layout_complete($rows, array_keys(CMS_PAGES[$slug][1] ?? []));
    if (count($all) === count($rows)) {
        return $rows;
    }
    $add = db()->prepare("INSERT INTO cms_blocks (page_slug, kind, ref, position) VALUES (?, 'section', ?, ?)");
    $move = db()->prepare('UPDATE cms_blocks SET position = ? WHERE id = ?');
    foreach ($all as $position => $row) {
        $row['id'] ? $move->execute([$position, $row['id']]) : $add->execute([$slug, $row['ref'], $position]);
    }
    return cms_layout($slug);
}

/** Section ajoutée au code après la personnalisation d'une page : placée après celle qui la précède dans le code. */
function cms_layout_complete(array $rows, array $refs): array
{
    $previous = null;
    foreach ($refs as $ref) {
        $at = null;
        $after = $previous === null ? 0 : count($rows);
        foreach ($rows as $i => $row) {
            if ($row['kind'] === 'section' && $row['ref'] === $ref) {
                $at = $i;
            } elseif ($row['kind'] === 'section' && $row['ref'] === $previous) {
                $after = $i + 1;
            }
        }
        if ($at === null) {
            array_splice($rows, $after, 0, [['id' => null, 'kind' => 'section', 'ref' => $ref, 'is_visible' => 1]]);
        }
        $previous = $ref;
    }
    return $rows;
}

/** Applique ordre, visibilité et blocs ajoutés au HTML d'une page. */
function cms_compose(string $slug, string $html): string
{
    $edit = cms_edit_mode();
    $rows = $edit ? cms_layout_init($slug) : cms_layout($slug);
    $sections = [];
    preg_match_all('~<section\b(?=[^>]*\bdata-cms-section="([a-z0-9-]+)")[^>]*>.*?</section>~s', $html, $found, PREG_SET_ORDER | PREG_OFFSET_CAPTURE);
    foreach ($found as $m) {
        $sections[$m[1][0]] = $m[0][0];
    }

    if ($rows) {
        $out = '';
        foreach (cms_layout_complete($rows, array_keys($sections)) as $row) {
            if (!$row['is_visible'] && !$edit) {
                continue;
            }
            if ($row['kind'] === 'section') {
                $part = $sections[$row['ref']] ?? '';
            } else {
                $part = cms_block_render($row);
            }
            if ($edit && $part !== '' && $row['id']) {
                $attrs = ' data-cms-block="' . (int) $row['id'] . '" data-cms-kind="' . e($row['kind']) . '" data-cms-label="' . e(cms_row_label($slug, $row)) . '"' . ($row['is_visible'] ? '' : ' data-cms-hidden');
                $part = preg_replace('/<section\b/', '<section' . $attrs, $part, 1) ?? $part;
            }
            $out .= $part . "\n";
        }

        if ($found) {
            $start = $found[0][0][1];
            $last = end($found);
            $end = $last[0][1] + strlen($last[0][0]);
            $html = substr($html, 0, $start) . $out . substr($html, $end);
        } else {
            $html = str_replace('<!--cms-blocks-->', $out, $html);
        }
    }
    return $edit ? cms_filter_output($html) : $html;
}

function cms_row_label(string $slug, array $row): string
{
    return $row['kind'] === 'section'
        ? (CMS_PAGES[$slug][1][$row['ref']] ?? $row['ref'])
        : (cms_block_types()[$row['ref']]['label'] ?? $row['ref']);
}

/* ------------------------------------------------------------------ */
/* Menus                                                               */
/* ------------------------------------------------------------------ */

const CMS_MENUS = [
    'header' => ['Menu principal', ['home', 'about', 'formations', 'events', 'projects', 'news', 'press', 'contact', 'donate']],
    'footer_org' => ['Pied de page — Organisation', ['about', 'charter', 'join', 'donate', 'contact']],
    'footer_resources' => ['Pied de page — Ressources', ['formations', 'events', 'projects', 'news', 'press', 'partnerships']],
    'footer_links' => ['Pied de page — Liens', ['home', 'privacy', 'charter', 'join']],
];

function cms_menu_raw(string $menu): array
{
    $saved = cms_setting_json('menus')[$menu] ?? null;
    if (is_array($saved)) {
        return $saved;
    }
    return array_map(static fn (string $slug): array => [
        'label' => ['fr' => '', 'ht' => '', 'en' => ''], 'link' => 'page:' . $slug, 'visible' => true, 'children' => [],
    ], CMS_MENUS[$menu][1]);
}

/** Menu prêt à afficher : [label, href, slug, external, children]. */
function cms_menu(string $menu): array
{
    $build = static function (array $items) use (&$build): array {
        $out = [];
        foreach ($items as $item) {
            $link = (string) ($item['link'] ?? '');
            $slug = str_starts_with($link, 'page:') ? substr($link, 5) : '';
            $children = $build($item['children'] ?? []);
            if (empty($item['visible'] ?? true) || ($slug !== '' && !cms_page_visible($slug)) || ($slug === 'events' && !events_exist()) || ($slug === 'donate' && !donations_open()) || ($slug === 'join' && member_welcome()) || ($link === '' && !$children)) {
                continue;
            }
            $label = (string) (($item['label'][current_lang()] ?? '') ?: ($item['label']['fr'] ?? ''));
            if ($label === '' && $slug !== '') {
                $row = isset(CMS_PAGES[$slug]) ? null : cms_page($slug);
                $label = $row ? cms_row_text($row, 'title') : t('nav.' . $slug);
            }
            $out[] = ['label' => $label !== '' ? $label : $link, 'href' => cms_href($link), 'slug' => $slug, 'external' => cms_is_external($link), 'children' => $children];
        }
        return $out;
    };
    return $build(cms_menu_raw($menu));
}

/* ------------------------------------------------------------------ */
/* Apparence                                                           */
/* ------------------------------------------------------------------ */

/** Clé = fichier assets/fonts/{clé}.css (polices hébergées sur le site) : [libellé, texte, titres]. */
const CMS_FONTS = [
    'outfit' => ['Outfit et Sora (origine)', '"Outfit"', '"Sora"'],
    'poppins' => ['Poppins', '"Poppins"', '"Poppins"'],
    'inter' => ['Inter', '"Inter"', '"Inter"'],
    'montserrat' => ['Montserrat', '"Montserrat"', '"Montserrat"'],
    'nunito' => ['Nunito', '"Nunito"', '"Nunito"'],
    'lora' => ['Source Sans et Lora', '"Source Sans 3"', '"Lora"'],
];
const CMS_THEME_DEFAULTS = ['primary' => '#3c1168', 'gold' => '#fbb62d', 'accent' => '#f27042', 'canvas' => '#f6f4fb', 'font' => 'outfit'];

function cms_theme(): array
{
    return array_merge(CMS_THEME_DEFAULTS, array_filter(cms_setting_json('theme'), static fn ($v): bool => $v !== ''));
}

function cms_mix(string $hex, string $with, float $ratio): string
{
    $a = sscanf($hex, '#%02x%02x%02x');
    $b = sscanf($with, '#%02x%02x%02x');
    return sprintf('#%02x%02x%02x', ...array_map(static fn (int $x, int $y): int => (int) round($x + ($y - $x) * $ratio), $a, $b));
}

/** Variables CSS du thème ; vide si les couleurs d'origine sont utilisées. */
function cms_theme_css(array $theme): string
{
    $vars = [];
    if ($theme['primary'] !== CMS_THEME_DEFAULTS['primary']) {
        $vars['--violet'] = $theme['primary'];
        $vars['--violet-deep'] = cms_mix($theme['primary'], '#000000', .3);
        $vars['--violet-mid'] = cms_mix($theme['primary'], '#ffffff', .28);
        $vars['--violet-soft'] = cms_mix($theme['primary'], '#ffffff', .92);
    }
    if ($theme['gold'] !== CMS_THEME_DEFAULTS['gold']) {
        $vars['--gold'] = $theme['gold'];
    }
    if ($theme['accent'] !== CMS_THEME_DEFAULTS['accent']) {
        $vars['--apricot'] = $theme['accent'];
        $vars['--apricot-deep'] = cms_mix($theme['accent'], '#000000', .13);
    }
    if ($theme['canvas'] !== CMS_THEME_DEFAULTS['canvas']) {
        $vars['--canvas'] = $theme['canvas'];
    }
    if ($theme['font'] !== 'outfit' && isset(CMS_FONTS[$theme['font']])) {
        $vars['--font'] = CMS_FONTS[$theme['font']][1] . ', system-ui, sans-serif';
        $vars['--display'] = CMS_FONTS[$theme['font']][2] . ', system-ui, sans-serif';
    }
    $css = '';
    foreach ($vars as $k => $v) {
        $css .= "$k:$v;";
    }
    return $css === '' ? '' : ':root{' . $css . '}';
}

/** Feuille de style de la police choisie dans Admin → Apparence. */
function cms_font_url(string $font): string
{
    $font = isset(CMS_FONTS[$font]) ? $font : 'outfit';
    return asset("fonts/$font.css") . '?v=' . filemtime(__DIR__ . "/../assets/fonts/$font.css");
}

/** Contraste WCAG entre une couleur et le blanc. */
function cms_contrast_white(string $hex): float
{
    $l = 0.0;
    foreach (array_combine(['.2126', '.7152', '.0722'], sscanf($hex, '#%02x%02x%02x')) as $weight => $c) {
        $c /= 255;
        $l += (float) $weight * ($c <= .03928 ? $c / 12.92 : (($c + .055) / 1.055) ** 2.4);
    }
    return 1.05 / ($l + .05);
}

/* ------------------------------------------------------------------ */
/* Contenus éditoriaux                                                 */
/* ------------------------------------------------------------------ */

const CMS_CONTENT = [
    'news' => ['label' => 'Actualité', 'summary' => 'excerpt'],
    'projects' => ['label' => 'Projet', 'summary' => 'summary'],
    'formations' => ['label' => 'Formation', 'summary' => 'summary'],
    'events' => ['label' => 'Événement', 'summary' => 'summary'],
];

/** Table d'une ligne de contenu, déduite de ses colonnes (pour l'édition directe). */
function cms_row_table(array $row): ?string
{
    return match (true) {
        !isset($row['id'], $row['slug']) => null,
        array_key_exists('excerpt_fr', $row) => 'news',
        array_key_exists('status_label', $row) => 'projects',
        array_key_exists('event_date', $row) => 'events',
        array_key_exists('start_date', $row) => 'formations',
        default => null,
    };
}

/** Statut de traduction calculé : complète, partielle ou absente. */
function cms_translation_status(array $row, string $summary): string
{
    $expected = $done = 0;
    foreach (['title', $summary, 'content'] as $field) {
        if (trim((string) ($row[$field . '_fr'] ?? '')) === '') {
            continue;
        }
        foreach (['ht', 'en'] as $lang) {
            $expected++;
            $done += trim((string) ($row[$field . '_' . $lang] ?? '')) !== '' ? 1 : 0;
        }
    }
    return $done === 0 ? 'missing' : ($done === $expected ? 'complete' : 'partial');
}

/* ------------------------------------------------------------------ */
/* Historique et restauration                                          */
/* ------------------------------------------------------------------ */

/** Photographie l'état actuel d'un élément (null = n'existe pas). */
function cms_snapshot(string $entity, string $key): array
{
    if ($entity === 'text') {
        $stmt = db()->prepare('SELECT lang, value, is_list FROM cms_texts WHERE text_key = ?');
        $stmt->execute([$key]);
        return ['rows' => $stmt->fetchAll()];
    }
    if ($entity === 'setting') {
        return ['value' => cms_setting($key)];
    }
    if ($entity === 'page') {
        $stmt = db()->prepare('SELECT * FROM cms_pages WHERE slug = ?');
        $stmt->execute([$key]);
        return ['page' => $stmt->fetch() ?: null, 'blocks' => cms_layout($key)];
    }
    [$table, $id] = explode(':', $key);
    if (!isset(CMS_CONTENT[$table])) {
        throw new InvalidArgumentException('Élément inconnu.');
    }
    $stmt = db()->prepare("SELECT * FROM $table WHERE id = ?");
    $stmt->execute([(int) $id]);
    return ['row' => $stmt->fetch() ?: null];
}

/** À appeler AVANT une modification. */
function cms_revision(string $entity, string $key, string $label): void
{
    db()->prepare('INSERT INTO cms_revisions (admin_id, entity, entity_key, label, snapshot) VALUES (?, ?, ?, ?, ?)')
        ->execute([admin_user()['id'] ?? null, $entity, $key, mb_substr($label, 0, 250), cms_json(cms_snapshot($entity, $key))]);
    if (random_int(1, 50) === 1) {
        $limit = (int) db()->query('SELECT COALESCE(MAX(id), 0) - 2000 FROM cms_revisions')->fetchColumn();
        db()->prepare('DELETE FROM cms_revisions WHERE id < ?')->execute([$limit]);
    }
}

/** Permission nécessaire pour restaurer une version. */
function cms_revision_permission(array $rev): string
{
    return match ($rev['entity']) {
        'content' => explode(':', $rev['entity_key'])[0],
        'setting' => in_array($rev['entity_key'], ['menus', 'images'], true) ? 'pages' : 'settings',
        default => 'pages',
    };
}

function cms_restore(array $rev): void
{
    $snap = json_decode((string) $rev['snapshot'], true, 512, JSON_THROW_ON_ERROR);
    $key = $rev['entity_key'];
    db()->beginTransaction();
    try {
        cms_revision($rev['entity'], $key, 'Avant restauration : ' . $rev['label']);
        $insert = static function (string $table, array $row): void {
            $cols = array_keys($row);
            db()->prepare("INSERT INTO $table (`" . implode('`,`', $cols) . '`) VALUES (' . implode(',', array_fill(0, count($cols), '?')) . ')')->execute(array_values($row));
        };
        if ($rev['entity'] === 'text') {
            db()->prepare('DELETE FROM cms_texts WHERE text_key = ?')->execute([$key]);
            foreach ($snap['rows'] as $row) {
                $insert('cms_texts', $row + ['text_key' => $key]);
            }
        } elseif ($rev['entity'] === 'setting') {
            cms_setting_write($key, $snap['value']);
        } elseif ($rev['entity'] === 'page') {
            db()->prepare('DELETE FROM cms_pages WHERE slug = ?')->execute([$key]);
            db()->prepare('DELETE FROM cms_blocks WHERE page_slug = ?')->execute([$key]);
            if ($snap['page']) {
                $insert('cms_pages', $snap['page']);
            }
            foreach ($snap['blocks'] as $row) {
                $insert('cms_blocks', $row);
            }
        } else {
            [$table, $id] = explode(':', $key);
            if (!isset(CMS_CONTENT[$table])) {
                throw new InvalidArgumentException('Élément inconnu.');
            }
            db()->prepare("DELETE FROM $table WHERE id = ?")->execute([(int) $id]);
            if ($snap['row']) {
                $insert($table, $snap['row']);
            }
        }
        db()->commit();
    } catch (Throwable $e) {
        db()->rollBack();
        throw $e;
    }
}
