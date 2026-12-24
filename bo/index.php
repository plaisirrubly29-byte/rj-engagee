<?php
/**
 * Entrée du back-office : bo.rj-engagee.com → dossier admin/.
 *
 * Fonctionne que le sous-domaine pointe sur ce dossier « bo » (réglage par
 * défaut chez Hostinger) ou sur la racine du site (voir .htaccess).
 */

declare(strict_types=1);

$root = dirname(__DIR__);
$path = ltrim(rawurldecode((string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH)), '/');
$notFound = static function (): never {
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    exit('Page introuvable.');
};

// Fichiers statiques, quand le sous-domaine pointe sur « bo ».
if (preg_match('~^(?:assets|uploads)/~', $path)) {
    $types = [
        'css' => 'text/css; charset=utf-8', 'js' => 'text/javascript; charset=utf-8', 'png' => 'image/png', 'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg', 'webp' => 'image/webp', 'gif' => 'image/gif', 'woff2' => 'font/woff2', 'pdf' => 'application/pdf',
    ];
    $file = realpath("$root/$path");
    $type = $types[strtolower(pathinfo($path, PATHINFO_EXTENSION))] ?? null;
    $inside = $file && array_filter(['assets', 'uploads'], static fn (string $d): bool => str_starts_with($file, realpath("$root/$d") . DIRECTORY_SEPARATOR));
    if (!$type || !$inside || !is_file($file)) {
        $notFound();
    }
    $etag = '"' . dechex((int) filemtime($file)) . '-' . dechex((int) filesize($file)) . '"';
    header('Content-Type: ' . $type);
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: public, max-age=86400');
    header('ETag: ' . $etag);
    if (($_SERVER['HTTP_IF_NONE_MATCH'] ?? '') === $etag) {
        http_response_code(304);
        exit;
    }
    header('Content-Length: ' . filesize($file));
    readfile($file);
    exit;
}

if ($path === 'robots.txt') {
    header('Content-Type: text/plain; charset=utf-8');
    exit("User-agent: *\nDisallow: /\n");
}

// Les scripts ciblés se croient à leur place habituelle : adresses et contrôles d'accès restent identiques.
if (preg_match('~^handlers/([a-z][a-z_]*)\.php$~', $path, $m)) {
    $script = "handlers/$m[1].php";
} elseif (preg_match('~^index\.php$~', $path) && isset($_GET['page'])) {
    $script = 'index.php'; // aperçu du site dans l'éditeur visuel
} elseif (preg_match('~^(?:admin/)?(?:([a-z][a-z_]*)\.php)?$~', $path, $m)) {
    $script = 'admin/' . ($m[1] ?? 'index') . '.php';
} else {
    $notFound();
}
if (!is_file("$root/$script")) {
    $notFound();
}
$_SERVER['SCRIPT_NAME'] = $_SERVER['PHP_SELF'] = "/$script";
$_SERVER['SCRIPT_FILENAME'] = "$root/$script";
unset($path, $notFound, $m);

require "$root/$script";
