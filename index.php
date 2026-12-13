<?php
/**
 * Front controller — site public RJE
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$page = preg_replace('/[^a-z0-9_-]/i', '', (string) ($_GET['page'] ?? 'home')) ?: 'home';
$allowed = [
    'home', 'about', 'charter', 'formations', 'formation',
    'projects', 'news', 'article',
    'join', 'partnerships', 'contact', 'privacy',
];

if (!in_array($page, $allowed, true)) {
    http_response_code(404);
    $page = 'home';
    flash('warning', t('common.error'));
}

$file = __DIR__ . '/pages/' . $page . '.php';
if (!is_file($file)) {
    http_response_code(404);
    $file = __DIR__ . '/pages/home.php';
}

$currentPage = $page;
require $file;
