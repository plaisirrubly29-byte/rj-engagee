<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';

$req = [
    'table' => 'formation_requests', 'active' => 'formation_requests', 'title' => 'Participation', 'audit' => 'formation_request_status',
    'statuses' => ['received', 'reviewing', 'answered', 'archived'],
    'name' => static fn (array $r): string => $r['full_name'],
    'detail' => 'formation_title',
    'search' => ['full_name', 'email', 'phone', 'formation_title', 'message'],
    'fields' => ['full_name' => 'Nom', 'email' => 'Courriel', 'phone' => 'Téléphone', 'formation_title' => 'Formation', 'request_type' => 'Demande', 'message' => 'Message', 'lang' => 'Langue'],
];
require __DIR__ . '/_requests.php';
