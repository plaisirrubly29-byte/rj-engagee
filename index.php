<?php
/**
 * Front controller — site public RJE
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

// Compte désactivé ou rôle retiré depuis : plus d'aperçu ni de brouillon.
if (isset($_GET['cms_edit']) || isset($_GET['preview'])) {
    refresh_admin();
}

// Sur le sous-domaine du back-office, le site ne sert qu'à l'éditeur et aux aperçus.
if (on_admin_host() && !(admin_can('pages') && (isset($_GET['cms_edit']) || isset($_GET['preview'])))) {
    redirect(public_url('index.php?' . http_build_query($_GET)));
}

$page = preg_replace('/[^a-z0-9_-]/i', '', (string) ($_GET['page'] ?? 'home')) ?: 'home';
$allowed = [
    'home', 'about', 'charter', 'formations', 'formation', 'events', 'event',
    'projects', 'news', 'article', 'press', 'person',
    'join', 'partnerships', 'contact', 'privacy', 'unsubscribe', 'registration', 'member', 'donate', 'receipt',
];

// Pages créées dans l'admin, et pages d'origine passées en brouillon.
$cmsPage = cms_page($page);
$canPreview = (cms_edit_mode() || isset($_GET['preview'])) && admin_can('pages');
$isCustom = $cmsPage && !$cmsPage['is_system'] && !in_array($page, $allowed, true);
$known = $isCustom || in_array($page, $allowed, true);

if (!$known || (!cms_page_visible($page) && !$canPreview && !in_array($page, ['home', 'unsubscribe', 'registration', 'member', 'receipt', 'person'], true))) {
    http_response_code(404);
    $page = '404';
    $isCustom = false;
}

$cmsRoute = $page;
$currentPage = $page;
ob_start();
require __DIR__ . '/pages/' . ($isCustom ? 'custom' : $page) . '.php';
echo cms_compose($cmsRoute, (string) ob_get_clean());
