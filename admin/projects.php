<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';

$content = [
    'table' => 'projects', 'title' => 'Projets', 'new' => 'Nouveau projet', 'order' => "FIELD(status_label,'now','next','done'), id DESC",
    'meta' => static fn (array $r): string => implode(', ', array_filter([status_label($r['status_label']), $r['period']])),
];
require __DIR__ . '/_content.php';
