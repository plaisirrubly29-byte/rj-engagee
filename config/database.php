<?php
/**
 * Connexion MySQL.
 * Les valeurs viennent du fichier .env à la racine du projet.
 */

declare(strict_types=1);

require_once __DIR__ . '/load_env.php';

rje_load_env(dirname(__DIR__) . DIRECTORY_SEPARATOR . '.env');

return [
    'host' => rje_env('DB_HOST', '127.0.0.1'),
    'port' => (int) rje_env('DB_PORT', '3306'),
    'dbname' => rje_env('DB_NAME', 'rje_site'),
    'user' => rje_env('DB_USER', 'root'),
    'pass' => rje_env('DB_PASS', ''),
    'charset' => rje_env('DB_CHARSET', 'utf8mb4'),
];
