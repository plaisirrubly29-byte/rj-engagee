<?php
/**
 * Nombre de membres acceptés — lu par le compteur de l'accueil.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

try {
    $count = (int) db()->query(
        "SELECT COUNT(*) FROM membership_requests WHERE status = 'accepted'"
    )->fetchColumn();
    echo json_encode(['count' => $count], JSON_THROW_ON_ERROR);
} catch (Throwable $e) {
    http_response_code(503);
    echo json_encode(['count' => null]);
}
