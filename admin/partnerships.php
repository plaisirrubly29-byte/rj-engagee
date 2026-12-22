<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';

$req = [
    'table' => 'partnership_requests', 'active' => 'partnerships', 'title' => 'Partenariats', 'audit' => 'partnership_status',
    'statuses' => ['received', 'reviewing', 'answered', 'archived'],
    'name' => static fn (array $r): string => $r['organization'],
    'detail' => 'partnership_type',
    'search' => ['organization', 'contact_name', 'email', 'phone', 'partnership_type', 'proposal'],
    'fields' => ['organization' => 'Organisation', 'contact_name' => 'Contact', 'email' => 'Courriel', 'phone' => 'Téléphone', 'partnership_type' => 'Type', 'proposal' => 'Proposition', 'lang' => 'Langue'],
];
require __DIR__ . '/_requests.php';
