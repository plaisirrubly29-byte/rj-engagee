<?php
/** Document joint à une annonce : seulement pour les membres concernés. */
declare(strict_types=1);
require_once __DIR__ . '/../includes/bootstrap.php';

$m = member_user();
$post = $m ? (member_posts($m, (int) ($_GET['id'] ?? 0))[0] ?? null) : null;
// L'équipe peut vérifier le document depuis l'administration.
if (!$post && refresh_admin() && admin_can('member_posts')) {
    $stmt = db()->prepare('SELECT * FROM member_posts WHERE id = ?');
    $stmt->execute([(int) ($_GET['id'] ?? 0)]);
    $post = $stmt->fetch() ?: null;
}
$path = $post && $post['file'] ? member_file_dir() . '/' . basename($post['file']) : '';
if ($path === '' || !is_file($path)) {
    flash('warning', t($m ? 'events.missing' : 'member.expired'));
    redirect('index.php?page=member');
}
session_write_close();
header('Content-Type: application/octet-stream');
header('X-Content-Type-Options: nosniff');
header('Content-Disposition: attachment; filename="document.' . pathinfo($path, PATHINFO_EXTENSION) . '"; filename*=UTF-8\'\'' . rawurlencode((string) $post['file_name']));
header('Content-Length: ' . filesize($path));
header('Cache-Control: no-store, private');
readfile($path);
