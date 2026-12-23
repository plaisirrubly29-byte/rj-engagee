<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';
require_permission('events');

$registered = db()->query("SELECT event_id, COUNT(*) FROM event_registrations WHERE status = 'confirmed' GROUP BY event_id")->fetchAll(PDO::FETCH_KEY_PAIR);
$content = [
    'table' => 'events', 'title' => 'Événements', 'new' => 'Nouvel événement', 'order' => 'event_date IS NULL DESC, event_date DESC, id DESC',
    'meta' => static fn (array $r): string => implode(', ', array_filter([event_when($r) ?: 'Date à fixer', $r['location']])),
    'link' => static fn (array $r): array => ['event_registrations.php?event=' . (int) $r['id'], (int) ($registered[$r['id']] ?? 0) . ($r['capacity'] ? ' / ' . (int) $r['capacity'] : '') . ' inscrit(s)'],
];
require __DIR__ . '/_content.php';
