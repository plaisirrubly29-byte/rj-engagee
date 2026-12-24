<?php
/** API JSON de l'administration (éditeur visuel, formulaires, médias). */

declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/admin_schemas.php';

final class ApiError extends RuntimeException
{
}

function api_out(array $data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo cms_json($data);
    exit;
}

function api_allow(string $permission): void
{
    if (!admin_can($permission)) {
        throw new ApiError('Votre rôle ne permet pas cette action.', 403);
    }
}

function api_page_exists(string $slug): string
{
    if (!isset(CMS_PAGES[$slug]) && !cms_page($slug)) {
        throw new ApiError('Cette page n’existe plus. Rechargez l’éditeur.', 404);
    }
    return $slug;
}

function api_block(int $id): array
{
    $stmt = db()->prepare('SELECT * FROM cms_blocks WHERE id = ?');
    $stmt->execute([$id]);
    return $stmt->fetch() ?: throw new ApiError('Cette section n’existe plus. Rechargez l’éditeur.', 404);
}

function api_page_title(string $slug): string
{
    return CMS_PAGES[$slug][0] ?? (cms_page($slug)['title_fr'] ?? $slug);
}

/** Résout une clé d'édition directe : texte du site, champ d'un contenu (@) ou d'un bloc (#). */
function api_text_target(string $key): array
{
    if (preg_match('/^@(news|projects|formations):(\d+):(title|summary|excerpt)$/', $key, $m)) {
        api_allow($m[1]);
        return ['kind' => 'row', 'table' => $m[1], 'id' => (int) $m[2], 'field' => $m[3]];
    }
    api_allow('pages');
    if (preg_match('/^#(\d+):([a-z0-9_.]+)$/', $key, $m)) {
        return ['kind' => 'block', 'id' => (int) $m[1], 'path' => $m[2]];
    }
    if (!is_string(cms_path_get(cms_lang_base('fr'), $key)) && cms_list_root($key) === null) {
        throw new ApiError('Texte inconnu.', 404);
    }
    return ['kind' => 'text', 'list' => cms_list_root($key)];
}

/** Type de champ (et caractère multilingue) d'un chemin dans un bloc. */
function api_block_field(array $block, string $path): array
{
    $fields = cms_block_types()[$block['ref']]['fields'] ?? [];
    foreach (explode('.', $path) as $part) {
        if (ctype_digit($part)) {
            continue;
        }
        $field = current(array_filter($fields, static fn (array $f): bool => $f['name'] === $part));
        if (!$field) {
            throw new ApiError('Champ inconnu.', 404);
        }
        $fields = $field['fields'] ?? [];
    }
    return $field;
}

function api_text_get(string $key): array
{
    $t = api_text_target($key);
    if ($t['kind'] === 'row') {
        $stmt = db()->prepare("SELECT * FROM {$t['table']} WHERE id = ?");
        $stmt->execute([$t['id']]);
        $row = $stmt->fetch() ?: throw new ApiError('Ce contenu n’existe plus.', 404);
        $values = [];
        foreach (CMS_LANGS as $lang) {
            $values[$lang] = (string) $row[$t['field'] . '_' . $lang];
        }
        return ['values' => $values, 'i18n' => true, 'more' => ['label' => 'Ouvrir la fiche complète', 'url' => base_url("admin/{$t['table']}.php?edit={$t['id']}")]];
    }
    if ($t['kind'] === 'block') {
        $block = api_block($t['id']);
        $field = api_block_field($block, $t['path']);
        $value = cms_path_get(json_decode((string) $block['data'], true) ?: [], $t['path']) ?? '';
        return ['values' => is_array($value) ? $value : ['fr' => (string) $value], 'i18n' => $field['i18n'], 'block' => $t['id']];
    }
    if ($t['list'] !== null) {
        $lists = cms_text_values($t['list']);
        $path = substr($key, strlen($t['list']) + 1);
        $values = [];
        foreach (CMS_LANGS as $lang) {
            $values[$lang] = (string) (cms_path_get($lists[$lang] ?: [], $path) ?? '');
        }
        return ['values' => $values, 'i18n' => true, 'more' => ['label' => 'Ajouter, retirer ou réordonner', 'url' => base_url('admin/lists.php?key=' . rawurlencode($t['list']))]];
    }
    $base = [];
    foreach (CMS_LANGS as $lang) {
        $base[$lang] = (string) cms_path_get(cms_lang_base($lang), $key);
    }
    return ['values' => cms_text_values($key), 'defaults' => $base, 'i18n' => true];
}

function api_text_save(string $key, array $input): void
{
    $t = api_text_target($key);
    $clean = [];
    foreach (CMS_LANGS as $lang) {
        if (isset($input[$lang])) {
            $clean[$lang] = cms_clean_value(['type' => 'textarea'], $input[$lang]);
        }
    }
    $label = 'Texte : « ' . mb_strimwidth($clean['fr'] ?? reset($clean) ?: '', 0, 70, '…') . ' »';
    if ($t['kind'] === 'row') {
        if (isset($clean['fr']) && $clean['fr'] === '' && $t['field'] === 'title') {
            throw new ApiError('Le titre français est obligatoire.', 422);
        }
        if ($t['field'] === 'title' && max(array_map('mb_strlen', $clean)) > 255) {
            throw new ApiError('Titre trop long : 255 caractères maximum.', 422);
        }
        cms_revision('content', "{$t['table']}:{$t['id']}", $label);
        foreach ($clean as $lang => $value) {
            db()->prepare("UPDATE {$t['table']} SET {$t['field']}_$lang = ? WHERE id = ?")->execute([$value ?: null, $t['id']]);
        }
        $stmt = db()->prepare("SELECT * FROM {$t['table']} WHERE id = ?");
        $stmt->execute([$t['id']]);
        if ($row = $stmt->fetch()) {
            db()->prepare("UPDATE {$t['table']} SET translation_status = ? WHERE id = ?")
                ->execute([cms_translation_status($row, CMS_CONTENT[$t['table']]['summary']), $t['id']]);
        }
        return;
    }
    if ($t['kind'] === 'block') {
        $block = api_block($t['id']);
        $field = api_block_field($block, $t['path']);
        $data = json_decode((string) $block['data'], true) ?: [];
        $current = cms_path_get($data, $t['path']);
        if (!cms_path_set($data, $t['path'], $field['i18n'] ? array_merge((array) $current, $clean) : ($clean['fr'] ?? ''))) {
            throw new ApiError('Ce champ n’existe plus. Rechargez l’éditeur.', 404);
        }
        cms_revision('page', $block['page_slug'], $label);
        db()->prepare('UPDATE cms_blocks SET data = ? WHERE id = ?')
            ->execute([cms_json(cms_clean(cms_block_types()[$block['ref']]['fields'], $data)), $t['id']]);
        return;
    }
    if ($t['list'] !== null) {
        $lists = cms_text_values($t['list']);
        $path = substr($key, strlen($t['list']) + 1);
        foreach ($clean as $lang => $value) {
            if (!cms_path_set($lists[$lang], $path, $value)) {
                throw new ApiError('Cet élément n’existe plus. Rechargez l’éditeur.', 404);
            }
        }
        cms_revision('text', $t['list'], $label);
        cms_text_write($t['list'], $lists);
        return;
    }
    cms_revision('text', $key, $label);
    cms_text_write($key, $clean);
}

/** Fragment de réponse commun après une modification de structure. */
function api_layout(string $slug): array
{
    return array_map(static fn (array $r): array => [
        'id' => (int) $r['id'], 'kind' => $r['kind'], 'ref' => $r['ref'], 'visible' => (bool) $r['is_visible'], 'label' => cms_row_label($slug, $r),
    ], cms_layout_init($slug));
}

try {
    if (!refresh_admin()) {
        throw new ApiError('Votre session a expiré. Reconnectez-vous.', 401);
    }
    if (!is_post() || !verify_csrf($_SERVER['HTTP_X_CSRF'] ?? null)) {
        throw new ApiError('Session expirée. Rechargez la page.', 403);
    }
    cms_migrate();

    $action = (string) ($_GET['action'] ?? '');
    $in = str_starts_with((string) ($_SERVER['CONTENT_TYPE'] ?? ''), 'application/json')
        ? json_decode((string) file_get_contents('php://input'), true)
        : $_POST;
    if (!is_array($in)) {
        throw new ApiError('Requête illisible.', 400);
    }
    $slug = (string) ($in['page'] ?? '');

    switch ($action) {
        /* --- Textes --- */
        case 'text.get':
            api_out(['ok' => true] + api_text_get((string) $in['key']));

        case 'text.save':
            api_text_save((string) $in['key'], (array) $in['values']);
            audit('text_save', (string) $in['key']);
            if (str_starts_with((string) $in['key'], 'donate.')) {
                donation_alert_page('un texte');
            }
            api_out(['ok' => true, 'message' => 'Texte enregistré.']);

        case 'list.save':
            api_allow('pages');
            $key = (string) $in['key'];
            if (cms_list_root($key) !== $key) {
                throw new ApiError('Liste inconnue.', 404);
            }
            $clean = cms_clean([cms_field('items', '', 'repeater', false, ['fields' => cms_list_fields($key)])], (array) $in['data'])['items'];
            cms_revision('text', $key, 'Liste : ' . (CMS_LISTS[$key] ?? $key));
            cms_list_write($key, $clean);
            audit('list_save', $key);
            api_out(['ok' => true, 'message' => 'Liste enregistrée.']);

        /* --- Structure des pages --- */
        case 'layout.get':
            api_allow('pages');
            api_out(['ok' => true, 'layout' => api_layout(api_page_exists($slug))]);

        case 'layout.order':
            api_allow('pages');
            $ids = array_map('intval', (array) $in['ids']);
            $current = array_map('intval', array_column(cms_layout(api_page_exists($slug)), 'id'));
            if (array_diff($ids, $current) || count($ids) !== count($current)) {
                throw new ApiError('La page a changé entre-temps. Rechargez l’éditeur.', 409);
            }
            cms_revision('page', $slug, 'Ordre des sections : ' . api_page_title($slug));
            $stmt = db()->prepare('UPDATE cms_blocks SET position = ? WHERE id = ?');
            foreach ($ids as $i => $id) {
                $stmt->execute([$i, $id]);
            }
            audit('layout_order', $slug);
            api_out(['ok' => true, 'message' => 'Ordre enregistré.']);

        case 'block.toggle':
            api_allow('pages');
            $block = api_block((int) $in['id']);
            $show = !$block['is_visible'];
            $label = cms_row_label($block['page_slug'], $block);
            cms_revision('page', $block['page_slug'], ($show ? 'Affichage : ' : 'Masquage : ') . $label);
            db()->prepare('UPDATE cms_blocks SET is_visible = ? WHERE id = ?')->execute([(int) $show, $block['id']]);
            audit('block_toggle', $block['page_slug'] . ' / ' . $label);
            api_out(['ok' => true, 'message' => $show ? 'Section affichée.' : 'Section masquée sur le site.']);

        case 'block.add':
        case 'block.duplicate':
            api_allow('pages');
            if ($action === 'block.duplicate') {
                $source = api_block((int) $in['id']);
                if ($source['kind'] !== 'block') {
                    throw new ApiError('Cette section ne peut pas être dupliquée.', 422);
                }
                [$slug, $type, $after, $data] = [$source['page_slug'], $source['ref'], (int) $source['id'], $source['data']];
            } else {
                $type = (string) $in['type'];
                if (!isset(cms_block_types()[$type])) {
                    throw new ApiError('Type de bloc inconnu.', 422);
                }
                api_page_exists($slug);
                [$after, $data] = [(int) ($in['after'] ?? 0), cms_json(cms_block_defaults($type))];
            }
            $rows = cms_layout_init($slug);
            cms_revision('page', $slug, 'Ajout : ' . cms_block_types()[$type]['label']);
            db()->prepare("INSERT INTO cms_blocks (page_slug, kind, ref, data, position) VALUES (?, 'block', ?, ?, ?)")->execute([$slug, $type, $data, count($rows)]);
            $newId = (int) db()->lastInsertId();
            $ids = array_map('intval', array_column($rows, 'id'));
            $at = array_search($after, $ids, true);
            array_splice($ids, $at === false ? count($ids) : $at + 1, 0, [$newId]);
            $stmt = db()->prepare('UPDATE cms_blocks SET position = ? WHERE id = ?');
            foreach ($ids as $i => $id) {
                $stmt->execute([$i, $id]);
            }
            audit('block_add', "$slug / $type");
            api_out(['ok' => true, 'id' => $newId, 'message' => 'Bloc ajouté.']);

        case 'block.get':
            api_allow('pages');
            $block = api_block((int) $in['id']);
            $type = cms_block_types()[$block['ref']] ?? throw new ApiError('Cette section n’a pas de formulaire.', 422);
            $data = json_decode((string) $block['data'], true) ?: [];
            api_out(['ok' => true, 'label' => $type['label'], 'fields' => $type['fields'], 'data' => cms_clean($type['fields'], $data)]);

        case 'block.save':
            api_allow('pages');
            $block = api_block((int) $in['id']);
            if ($block['kind'] !== 'block') {
                throw new ApiError('Cette section n’a pas de formulaire.', 422);
            }
            $type = cms_block_types()[$block['ref']];
            cms_revision('page', $block['page_slug'], 'Bloc : ' . $type['label']);
            db()->prepare('UPDATE cms_blocks SET data = ? WHERE id = ?')->execute([cms_json(cms_clean($type['fields'], (array) $in['data'])), $block['id']]);
            audit('block_save', $block['page_slug'] . ' / ' . $type['label']);
            if ($block['page_slug'] === 'donate') {
                donation_alert_page('le bloc « ' . $type['label'] . ' »');
            }
            api_out(['ok' => true, 'message' => 'Bloc enregistré.']);

        case 'block.delete':
            api_allow('pages');
            $block = api_block((int) $in['id']);
            if ($block['kind'] !== 'block') {
                throw new ApiError('Les sections d’origine se masquent, elles ne se suppriment pas.', 422);
            }
            $label = cms_row_label($block['page_slug'], $block);
            cms_revision('page', $block['page_slug'], 'Suppression : ' . $label);
            db()->prepare('DELETE FROM cms_blocks WHERE id = ?')->execute([$block['id']]);
            audit('block_delete', $block['page_slug'] . ' / ' . $label);
            api_out(['ok' => true, 'message' => 'Bloc supprimé. Le bouton Annuler peut le rétablir.']);

        /* --- Pages --- */
        case 'page.save':
            api_allow('pages');
            $isNew = !empty($in['new']);
            $data = cms_clean(page_fields(), (array) $in['data']);
            $title = $data['title'];
            if ($isNew) {
                $slug = cms_slug((string) (($in['data']['slug'] ?? '') ?: $title['fr']));
                if ($title['fr'] === '' || $slug === '') {
                    throw new ApiError('Donnez un titre en français à la page.', 422);
                }
                if (isset(CMS_PAGES[$slug]) || cms_page($slug) || $slug === 'custom') {
                    throw new ApiError('Cette adresse est déjà utilisée. Choisissez-en une autre.', 422);
                }
            } else {
                api_page_exists($slug);
            }
            $system = isset(CMS_PAGES[$slug]);
            if (!$system && $title['fr'] === '') {
                throw new ApiError('Le titre français est obligatoire.', 422);
            }
            $status = $slug === 'home' ? 'published' : $data['status'];
            cms_revision('page', $slug, ($isNew ? 'Création : ' : 'Réglages : ') . ($system ? CMS_PAGES[$slug][0] : $title['fr']));
            db()->prepare('INSERT INTO cms_pages (slug, is_system, title_fr, title_ht, title_en, description_fr, description_ht, description_en, status)
                VALUES (?,?,?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE title_fr=VALUES(title_fr), title_ht=VALUES(title_ht), title_en=VALUES(title_en),
                description_fr=VALUES(description_fr), description_ht=VALUES(description_ht), description_en=VALUES(description_en), status=VALUES(status)')
                ->execute([$slug, (int) $system, ...array_values($title), ...array_values($data['description']), $status]);
            if ($isNew) {
                $stmt = db()->prepare("INSERT INTO cms_blocks (page_slug, kind, ref, data, position) VALUES (?, 'block', ?, ?, ?)");
                foreach (PAGE_TEMPLATES[$in['data']['template'] ?? '']['blocks'] ?? [] as $i => $type) {
                    $block = cms_block_defaults($type);
                    if ($i === 0 && isset($block['title'])) {
                        $block['title'] = $title;
                    }
                    $stmt->execute([$slug, $type, cms_json($block), $i]);
                }
                if (!empty($in['data']['in_menu'])) {
                    $menus = cms_setting_json('menus');
                    $menus['header'] = [...cms_menu_raw('header'), ['label' => array_fill_keys(CMS_LANGS, ''), 'link' => 'page:' . $slug, 'visible' => true, 'children' => []]];
                    cms_setting_save('menus', cms_json($menus), 'Menu : ajout de ' . $title['fr']);
                }
            }
            audit($isNew ? 'page_create' : 'page_save', $slug);
            api_out(['ok' => true, 'message' => $isNew ? 'Page créée.' : 'Page enregistrée.'] + ($isNew ? ['redirect' => base_url('admin/editor.php?page=' . $slug)] : []));

        case 'page.delete':
            api_allow('pages');
            $row = cms_page($slug);
            if (!$row || $row['is_system']) {
                throw new ApiError('Cette page ne peut pas être supprimée. Passez-la en brouillon.', 422);
            }
            cms_revision('page', $slug, 'Suppression de la page : ' . $row['title_fr']);
            db()->prepare('DELETE FROM cms_pages WHERE slug = ?')->execute([$slug]);
            db()->prepare('DELETE FROM cms_blocks WHERE page_slug = ?')->execute([$slug]);
            audit('page_delete', $slug);
            api_out(['ok' => true, 'message' => 'Page supprimée. Vous pouvez la restaurer depuis l’Historique.', 'reload' => true]);

        case 'undo':
            api_allow('pages');
            api_page_exists($slug);
            // Dernière modification de cette personne depuis l'éditeur, hors restaurations.
            $stmt = db()->prepare("SELECT * FROM cms_revisions WHERE admin_id = ? AND id > ? AND label NOT LIKE 'Avant restauration%' ORDER BY id DESC");
            $stmt->execute([admin_user()['id'], (int) ($in['since'] ?? 0)]);
            $done = array_map('intval', (array) ($in['done'] ?? []));
            foreach ($stmt->fetchAll() as $rev) {
                if (in_array((int) $rev['id'], $done, true) || !admin_can(cms_revision_permission($rev))) {
                    continue;
                }
                cms_restore($rev);
                audit('undo', $rev['label']);
                api_out(['ok' => true, 'id' => (int) $rev['id'], 'message' => 'Annulé : ' . $rev['label']]);
            }
            throw new ApiError('Rien à annuler dans cette session.', 422);

        case 'revision.restore':
            $stmt = db()->prepare('SELECT * FROM cms_revisions WHERE id = ?');
            $stmt->execute([(int) $in['id']]);
            $rev = $stmt->fetch() ?: throw new ApiError('Version introuvable.', 404);
            api_allow(cms_revision_permission($rev));
            cms_restore($rev);
            audit('restore', $rev['label']);
            api_out(['ok' => true, 'message' => 'Version restaurée.', 'reload' => true]);

        /* --- Images du site --- */
        case 'image.save':
            api_allow('pages');
            $path = (string) $in['path'];
            if (!preg_match('~^img/[\w.-]+$~', $path) || !is_file(__DIR__ . '/../assets/' . $path)) {
                throw new ApiError('Image inconnue.', 404);
            }
            $images = cms_setting_json('images');
            $value = cms_clean_media_path((string) ($in['value'] ?? ''));
            if (str_starts_with($value, 'uploads/')) {
                $images[$path] = $value;
            } elseif ($value !== '') {
                $images[$path] = 'assets/' . (str_starts_with($value, 'img/') ? '' : 'img/') . $value;
            } else {
                unset($images[$path]);
            }
            cms_setting_save('images', cms_json($images), 'Image : ' . basename($path));
            audit('image_save', $path);
            api_out(['ok' => true, 'message' => $value === '' ? 'Image d’origine rétablie.' : 'Image remplacée.']);

        /* --- Médias --- */
        case 'media.list':
            api_allow('media');
            $items = array_map(static fn (array $m): array => $m + ['url' => media_url($m['path'])], db()->query('SELECT * FROM cms_media ORDER BY id DESC')->fetchAll());
            foreach (glob(__DIR__ . '/../assets/img/*.{jpg,jpeg,png,webp}', GLOB_BRACE) ?: [] as $file) {
                $name = basename($file);
                if ($name[0] !== '_') {
                    $items[] = ['id' => 0, 'path' => 'img/' . $name, 'name' => $name, 'mime' => 'image/*', 'size' => filesize($file), 'url' => base_url('assets/img/' . $name)];
                }
            }
            api_out(['ok' => true, 'items' => $items]);

        case 'media.upload':
            api_allow('media');
            $row = cms_media_store($_FILES['file'] ?? []);
            audit('media_upload', $row['path']);
            api_out(['ok' => true, 'item' => $row + ['url' => media_url($row['path'])]]);

        case 'media.delete':
            api_allow('media');
            $stmt = db()->prepare('SELECT * FROM cms_media WHERE id = ?');
            $stmt->execute([(int) $in['id']]);
            $row = $stmt->fetch() ?: throw new ApiError('Ce fichier n’existe plus.', 404);
            if ($used = cms_media_usage($row['path'])) {
                throw new ApiError('Fichier utilisé par ' . implode(', ', $used) . '. Remplacez-le d’abord.', 409);
            }
            db()->prepare('DELETE FROM cms_media WHERE id = ?')->execute([$row['id']]);
            $file = cms_upload_dir() . '/' . basename($row['path']);
            if (is_file($file)) {
                unlink($file);
            }
            audit('media_delete', $row['path']);
            api_out(['ok' => true, 'message' => 'Fichier supprimé.']);

        /* --- Menus, apparence, réglages --- */
        case 'menus.save':
            api_allow('pages');
            $menu = (string) $in['menu'];
            if (!isset(CMS_MENUS[$menu])) {
                throw new ApiError('Menu inconnu.', 404);
            }
            $menus = cms_setting_json('menus');
            $menus[$menu] = cms_clean([menu_field($menu)], (array) $in['data'])['items'];
            cms_setting_save('menus', cms_json($menus), 'Menu : ' . CMS_MENUS[$menu][0]);
            audit('menu_save', $menu);
            api_out(['ok' => true, 'message' => 'Menu enregistré.']);

        case 'theme.preview':
        case 'theme.save':
            api_allow('settings');
            $data = cms_clean(theme_fields(), (array) $in['data']);
            $theme = array_merge(CMS_THEME_DEFAULTS, array_filter($data, static fn ($v): bool => $v !== ''));
            $warning = cms_contrast_white($theme['primary']) < 4.5 ? 'Couleur principale trop claire : le texte blanc des boutons sera difficile à lire.' : '';
            if ($action === 'theme.preview') {
                api_out(['ok' => true, 'css' => cms_theme_css($theme), 'font' => cms_font_url($theme['font']), 'warning' => $warning]);
            }
            cms_setting_save('theme', cms_json($data), 'Apparence du site');
            audit('theme_save');
            api_out(['ok' => true, 'message' => 'Apparence enregistrée.', 'warning' => $warning]);

        case 'settings.save':
            api_allow('settings');
            $data = cms_clean(settings_fields(), (array) $in['data']);
            if (!validate_email($data['contact_email'])) {
                throw new ApiError('L’adresse de courriel de contact n’est pas valide.', 422);
            }
            foreach ($data as $name => $value) {
                cms_setting_save(preg_replace('/_/', '.', $name, 1), $value, 'Réglage : ' . $name);
            }
            audit('settings_save');
            api_out(['ok' => true, 'message' => 'Réglages enregistrés.']);

        /* --- Dons --- */
        case 'donations.save':
            api_allow('donations');
            $data = cms_clean(donation_fields(), (array) $in['data']);
            $names = array_map(static fn (array $m): string => $m['name']['fr'], $data['methods']);
            if (in_array('', $names, true)) {
                throw new ApiError('Donnez un nom français à chaque moyen de paiement.', 422);
            }
            if (count(array_unique($names)) !== count($names)) {
                throw new ApiError('Deux moyens de paiement portent le même nom. Distinguez-les, par exemple par la devise.', 422);
            }
            foreach ($data['methods'] as $m) {
                if ($m['visible'] && $m['number'] === '' && $m['link'] === '' && $m['details']['fr'] === '') {
                    throw new ApiError('« ' . $m['name']['fr'] . ' » : ajoutez un numéro, un lien ou des instructions.', 422);
                }
            }
            // Hors de l'historique : personne ne doit pouvoir y restaurer un ancien compte.
            if (cms_json($data) !== cms_setting('donations')) {
                cms_setting_write('donations', cms_json($data));
                audit('donation_methods', mb_substr(implode(' | ', array_map(static fn (array $m): string => $m['name']['fr'] . ' ' . $m['number'], $data['methods'])), 0, 250));
                donation_alert_change($data['methods']);
            }
            api_out(['ok' => true, 'message' => 'Enregistré.']);

        /* --- Espace membre --- */
        case 'member_post.save':
            api_allow('member_posts');
            $data = cms_clean(member_post_fields(), (array) $in['data']);
            if ($data['title']['fr'] === '') {
                throw new ApiError('Le titre français est obligatoire.', 422);
            }
            $row = ['status' => $data['status'], 'pole' => $data['pole'] ?: null];
            foreach (['title', 'body'] as $name) {
                foreach ($data[$name] as $lang => $v) {
                    $row["{$name}_$lang"] = $v === '' ? null : $v;
                }
            }
            $id = (int) ($in['id'] ?? 0);
            $new = $id === 0;
            if ($new) {
                db()->prepare('INSERT INTO member_posts (' . implode(', ', array_keys($row)) . ') VALUES (' . implode(', ', array_fill(0, count($row), '?')) . ')')->execute(array_values($row));
                $id = (int) db()->lastInsertId();
            } else {
                db()->prepare('UPDATE member_posts SET ' . implode(', ', array_map(static fn (string $k): string => "$k = ?", array_keys($row))) . ' WHERE id = ?')->execute([...array_values($row), $id]);
            }
            db()->prepare("UPDATE member_posts SET published_at = NOW() WHERE id = ? AND status = 'published' AND published_at IS NULL")->execute([$id]);
            audit('member_post_save', $data['title']['fr']);
            api_out(['ok' => true, 'message' => 'Enregistré.'] + ($new ? ['redirect' => base_url("admin/member_posts.php?edit=$id")] : []));

        case 'member.invite_batch':
            api_allow('memberships');
            session_write_close();
            set_time_limit(120);
            $where = "invited_at IS NULL AND email IS NOT NULL AND status <> 'left'";
            foreach (db()->query("SELECT * FROM members WHERE $where ORDER BY id LIMIT 5")->fetchAll() as $m) {
                $sent = member_invite($m);
                $sent['ok'] || throw new ApiError('Envoi arrêté : ' . $sent['error'] . '. Les autres invitations restent à envoyer.', 422);
            }
            api_out(['ok' => true, 'left' => (int) db()->query("SELECT COUNT(*) FROM members WHERE $where")->fetchColumn()]);

        /* --- Infolettre --- */
        case 'campaign.save':
            api_allow('newsletter');
            $data = cms_clean(campaign_fields(), (array) $in['data']);
            if ($data['subject']['fr'] === '' || trim(strip_tags($data['body']['fr'], '<img>')) === '') {
                throw new ApiError('L’objet et le message en français sont obligatoires.', 422);
            }
            $row = [];
            foreach ($data as $name => $values) {
                foreach ($values as $lang => $v) {
                    $row["{$name}_$lang"] = $v === '' ? null : $v;
                }
            }
            $id = (int) ($in['id'] ?? 0);
            if ($id > 0) {
                $c = campaign_find($id) ?? throw new ApiError('Cette infolettre n’existe plus.', 404);
                if ($c['status'] !== 'draft') {
                    throw new ApiError('Cette infolettre est déjà partie : elle ne peut plus être modifiée.', 422);
                }
                db()->prepare("UPDATE newsletter_campaigns SET " . implode(', ', array_map(static fn (string $k): string => "$k = ?", array_keys($row))) . " WHERE id = ? AND status = 'draft'")->execute([...array_values($row), $id]);
                api_out(['ok' => true, 'message' => 'Enregistré.']);
            }
            db()->prepare('INSERT INTO newsletter_campaigns (' . implode(', ', array_keys($row)) . ') VALUES (' . implode(', ', array_fill(0, count($row), '?')) . ')')->execute(array_values($row));
            api_out(['ok' => true, 'message' => 'Enregistré.', 'redirect' => base_url('admin/campaigns.php?edit=' . db()->lastInsertId())]);

        case 'campaign.test':
        case 'campaign.start':
        case 'campaign.batch':
        case 'campaign.retry':
            api_allow('newsletter');
            $c = campaign_find((int) ($in['id'] ?? 0)) ?? throw new ApiError('Cette infolettre n’existe plus.', 404);
            if (empty(app_config('mail')['enabled'])) {
                throw new ApiError('L’envoi de courriels est désactivé sur le serveur (MAIL_ENABLED).', 422);
            }
            if ($action === 'campaign.test') {
                rate_limit('campaign_test', 10, 600) || throw new ApiError('Trop d’essais. Attendez quelques minutes.', 429);
                foreach (CMS_LANGS as $lang) {
                    if ($lang !== 'fr' && !$c["body_$lang"]) {
                        continue;
                    }
                    $sent = campaign_send_one(['subject_' . $lang => '[Essai] ' . ($c["subject_$lang"] ?: $c['subject_fr'])] + $c, ['email' => admin_user()['email'], 'lang' => $lang, 'token' => str_repeat('0', 40)]);
                    $sent['ok'] || throw new ApiError('L’essai n’est pas parti : ' . $sent['error'], 422);
                }
                api_out(['ok' => true, 'message' => 'Essai envoyé à ' . admin_user()['email'] . '.']);
            }
            if ($action === 'campaign.start') {
                campaign_start((int) $c['id']) || throw new ApiError('Cette infolettre est déjà partie.', 422);
                audit('campaign_send', $c['subject_fr']);
                api_out(['ok' => true, 'counts' => campaign_counts((int) $c['id'])]);
            }
            if ($action === 'campaign.retry') {
                db()->prepare("UPDATE newsletter_sends SET status = 'pending', claim = NULL, error = NULL WHERE campaign_id = ? AND status = 'failed'")->execute([$c['id']]);
                db()->prepare("UPDATE newsletter_campaigns SET status = 'sending' WHERE id = ? AND status = 'sent'")->execute([$c['id']]);
                api_out(['ok' => true, 'counts' => campaign_counts((int) $c['id'])]);
            }
            if ($c['status'] !== 'sending') {
                api_out(['ok' => true, 'done' => true, 'counts' => campaign_counts((int) $c['id'])]);
            }
            session_write_close(); // l'administration reste utilisable pendant l'envoi
            set_time_limit(180);
            $error = campaign_batch($c);
            $n = campaign_counts((int) $c['id']);
            api_out(['ok' => true, 'stopped' => $error, 'done' => $n['pending'] + $n['sending'] === 0, 'counts' => $n]);

        /* --- Actualités, formations, projets --- */
        case 'content.save':
            $table = (string) $in['table'];
            isset(CMS_CONTENT[$table]) || throw new ApiError('Contenu inconnu.', 404);
            api_allow($table);
            $id = (int) ($in['id'] ?? 0);
            $data = cms_clean(content_fields($table), (array) $in['data']);
            if ($data['title']['fr'] === '') {
                throw new ApiError('Le titre français est obligatoire.', 422);
            }
            $data['slug'] = cms_slug($data['slug'] ?: $data['title']['fr']) ?: 'contenu';
            $row = [];
            foreach ($data as $name => $value) {
                if (is_array($value)) {
                    foreach ($value as $lang => $v) {
                        $row["{$name}_$lang"] = $v === '' ? null : $v;
                    }
                } else {
                    $row[$name] = $value === '' ? null : $value;
                }
            }
            $row['translation_status'] = cms_translation_status($row, CMS_CONTENT[$table]['summary']);
            $stmt = db()->prepare("SELECT COUNT(*) FROM $table WHERE slug = ? AND id <> ?");
            for ($base = $row['slug'], $n = 2; $stmt->execute([$row['slug'], $id]) && (int) $stmt->fetchColumn() > 0; $n++) {
                $row['slug'] = "$base-$n";
            }
            if ($id > 0) {
                cms_revision('content', "$table:$id", CMS_CONTENT[$table]['label'] . ' : ' . $data['title']['fr']);
                db()->prepare("UPDATE $table SET " . implode(', ', array_map(static fn (string $c): string => "$c = ?", array_keys($row))) . ' WHERE id = ?')->execute([...array_values($row), $id]);
            } else {
                db()->prepare("INSERT INTO $table (" . implode(', ', array_keys($row)) . ') VALUES (' . implode(', ', array_fill(0, count($row), '?')) . ')')->execute(array_values($row));
                $id = (int) db()->lastInsertId();
            }
            audit("{$table}_save", $data['title']['fr']);
            api_out(['ok' => true, 'message' => 'Enregistré.'] + (empty($in['id']) ? ['redirect' => base_url("admin/$table.php?edit=$id")] : []));

        case 'content.duplicate':
        case 'content.delete':
            $table = (string) $in['table'];
            isset(CMS_CONTENT[$table]) || throw new ApiError('Contenu inconnu.', 404);
            api_allow($table);
            $stmt = db()->prepare("SELECT * FROM $table WHERE id = ?");
            $stmt->execute([(int) $in['id']]);
            $row = $stmt->fetch() ?: throw new ApiError('Ce contenu n’existe plus.', 404);
            if ($action === 'content.delete') {
                cms_revision('content', "$table:{$row['id']}", 'Suppression : ' . $row['title_fr']);
                db()->prepare("DELETE FROM $table WHERE id = ?")->execute([$row['id']]);
                audit("{$table}_delete", $row['title_fr']);
                api_out(['ok' => true, 'message' => 'Supprimé. Vous pouvez le restaurer depuis l’Historique.', 'reload' => true]);
            }
            unset($row['id'], $row['created_at'], $row['updated_at']);
            $row['slug'] = mb_substr($row['slug'], 0, 90) . '-copie-' . bin2hex(random_bytes(2));
            $row['title_fr'] = mb_substr($row['title_fr'], 0, 245) . ' (copie)';
            $row['status'] = 'draft';
            db()->prepare("INSERT INTO $table (" . implode(', ', array_keys($row)) . ') VALUES (' . implode(', ', array_fill(0, count($row), '?')) . ')')->execute(array_values($row));
            $id = (int) db()->lastInsertId();
            audit("{$table}_duplicate", $row['title_fr']);
            api_out(['ok' => true, 'message' => 'Copie créée en brouillon.', 'redirect' => base_url("admin/$table.php?edit=$id")]);
    }
    throw new ApiError('Action inconnue.', 404);
} catch (ApiError $e) {
    api_out(['ok' => false, 'error' => $e->getMessage()], $e->getCode() ?: 400);
} catch (PDOException $e) {
    error_log('[RJE] API ' . ($action ?? '') . ' : ' . $e->getMessage());
    api_out(['ok' => false, 'error' => 'La base de données a refusé l’enregistrement. Réessayez.'], 500);
} catch (RuntimeException $e) {
    api_out(['ok' => false, 'error' => $e->getMessage()], 422);
} catch (Throwable $e) {
    error_log('[RJE] API ' . ($action ?? '') . ' : ' . $e);
    api_out(['ok' => false, 'error' => 'Une erreur est survenue. Réessayez.'], 500);
}
