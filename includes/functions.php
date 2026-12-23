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
    return '<span class="badge badge-soft badge-soft-' . e($class) . '">' . e(status_label($status)) . '</span>';
}

function status_label(string $status): string
{
    return [
        'received' => 'Reçue', 'reviewing' => 'En cours d’examen', 'info_requested' => 'Infos demandées',
        'accepted' => 'Acceptée', 'rejected' => 'Non retenue', 'archived' => 'Archivée', 'answered' => 'Répondue',
        'published' => 'Publié', 'draft' => 'Brouillon', 'now' => 'En cours', 'next' => 'Planifié', 'done' => 'Terminé',
        'complete' => 'Complète', 'partial' => 'Partielle', 'missing' => 'À traduire',
    ][$status] ?? $status;
}

/** « il y a 5 min », puis la date. */
function time_ago(?string $datetime): string
{
    $ts = $datetime ? strtotime($datetime) : false;
    if (!$ts) {
        return '—';
    }
    $diff = time() - $ts;
    return match (true) {
        $diff < 60 => 'à l’instant',
        $diff < 3600 => 'il y a ' . intdiv($diff, 60) . ' min',
        $diff < 86400 => 'il y a ' . intdiv($diff, 3600) . ' h',
        $diff < 7 * 86400 => 'il y a ' . intdiv($diff, 86400) . ' j',
        default => date('d/m/Y', $ts),
    };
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

/** Limite les notifications aux demandes que le rôle peut consulter (données personnelles). */
function notification_filter(): string
{
    $tables = ['memberships' => 'membership_requests', 'formation_requests' => 'formation_requests', 'events' => 'event_registrations', 'partnerships' => 'partnership_requests', 'donations' => 'donations', 'contacts' => 'contact_messages'];
    $allowed = array_filter($tables, 'admin_can', ARRAY_FILTER_USE_KEY);
    if (count($allowed) === count($tables)) {
        return '';
    }
    return $allowed ? " AND related_table IN ('" . implode("','", $allowed) . "')" : ' AND 1 = 0';
}

/** Page admin de traitement correspondant à une notification. */
function notification_url(array $n): string
{
    $page = ['membership_requests' => 'memberships', 'formation_requests' => 'formation_requests', 'event_registrations' => 'event_registrations', 'partnership_requests' => 'partnerships', 'donations' => 'donations', 'contact_messages' => 'contacts'][$n['related_table'] ?? ''] ?? null;
    return $page ? base_url("admin/$page.php?id=" . (int) $n['related_id']) : base_url('admin/notifications.php');
}

/** Liens de pagination de l'administration. */
function admin_pagination(int $total, int $perPage, int $page): string
{
    $pages = (int) ceil($total / $perPage);
    if ($pages <= 1) {
        return '';
    }
    $link = static fn (int $p, string $label, bool $on): string => $on
        ? '<a class="btn btn-outline-secondary btn-sm" href="?' . e(http_build_query(array_merge($_GET, ['p' => $p]))) . '">' . $label . '</a>'
        : '<span class="btn btn-outline-secondary btn-sm disabled">' . $label . '</span>';
    return '<nav class="adm-pager" aria-label="Pagination">' . $link($page - 1, 'Précédent', $page > 1) . "<span>Page $page sur $pages</span>" . $link($page + 1, 'Suivant', $page < $pages) . '</nav>';
}
