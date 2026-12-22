<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';

$req = [
    'table' => 'contact_messages', 'active' => 'contacts', 'title' => 'Messages', 'audit' => 'contact_status',
    'statuses' => ['received', 'reviewing', 'answered', 'archived'],
    'name' => static fn (array $r): string => $r['full_name'],
    'detail' => 'subject',
    'search' => ['full_name', 'email', 'subject', 'message'],
    'fields' => ['full_name' => 'Nom', 'email' => 'Courriel', 'subject' => 'Sujet', 'message' => 'Message', 'lang' => 'Langue'],
];
require __DIR__ . '/_requests.php';
