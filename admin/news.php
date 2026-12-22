<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';

$content = [
    'table' => 'news', 'title' => 'Actualités', 'new' => 'Nouvelle actualité', 'order' => 'published_at DESC, id DESC',
    'meta' => static fn (array $r): string => $r['published_at'] ? date('d/m/Y', strtotime($r['published_at'])) : 'Sans date',
];
require __DIR__ . '/_content.php';
