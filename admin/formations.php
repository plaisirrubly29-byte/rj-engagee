<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';

$content = [
    'table' => 'formations', 'title' => 'Formations', 'new' => 'Nouvelle formation', 'order' => 'start_date IS NULL, start_date DESC, id DESC',
    'meta' => static fn (array $r): string => implode(', ', array_filter([$r['start_date'] ? date('d/m/Y', strtotime($r['start_date'])) : 'Date à fixer', $r['location']])),
];
require __DIR__ . '/_content.php';
