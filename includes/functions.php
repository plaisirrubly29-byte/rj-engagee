<?php
/**
 * Fonctions utilitaires supplémentaires
 */

declare(strict_types=1);

function post(string $key, mixed $default = ''): mixed
{
    return $_POST[$key] ?? $default;
}

function get(string $key, mixed $default = ''): mixed
{
    return $_GET[$key] ?? $default;
}

function is_post(): bool
{
    return strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

function validate_email(string $email): bool
{
    return (bool) filter_var($email, FILTER_VALIDATE_EMAIL);
}

function require_fields(array $data, array $fields): array
{
    $errors = [];
    foreach ($fields as $field) {
        if (!isset($data[$field]) || trim((string) $data[$field]) === '') {
            $errors[] = $field;
        }
    }
    return $errors;
}

function honeypot_ok(): bool
{
    // Champ anti-spam : doit rester vide
    return trim((string) ($_POST['website'] ?? '')) === '';
}

function rate_limit(string $bucket, int $max = 5, int $windowSeconds = 600): bool
{
    $key = 'rate_' . $bucket;
    $now = time();
    $hits = $_SESSION[$key] ?? [];
    $hits = array_filter($hits, static fn ($t) => ($now - (int) $t) < $windowSeconds);
    if (count($hits) >= $max) {
        $_SESSION[$key] = array_values($hits);
        return false;
    }
    $hits[] = $now;
    $_SESSION[$key] = array_values($hits);
    return true;
}

function status_badge(string $status): string
{
    $map = [
        'received' => 'primary',
        'reviewing' => 'warning',
        'info_requested' => 'info',
        'accepted' => 'success',
        'rejected' => 'danger',
        'archived' => 'secondary',
        'answered' => 'success',
        'published' => 'success',
        'draft' => 'secondary',
    ];
    $class = $map[$status] ?? 'secondary';
    return '<span class="badge text-bg-' . e($class) . '">' . e($status) . '</span>';
}

function db_available(): bool
{
    try {
        db();
        return true;
    } catch (Throwable $e) {
        return false;
    }
}
