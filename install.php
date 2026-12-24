<?php
/**
 * Installation — Réseau Jeunesse Engagée
 * Hostinger : la base est déjà créée dans hPanel. Ce script y importe les tables.
 * Supprimer ce fichier après installation.
 */

declare(strict_types=1);

$dbConfig = require __DIR__ . '/config/database.php';
$messages = [];
$ok = false;

header('X-Frame-Options: DENY');
header("Content-Security-Policy: default-src 'self'; style-src 'self' 'unsafe-inline'");

/**
 * Découpe un fichier SQL en instructions exécutables.
 * Ignore les commentaires -- et les lignes vides.
 */
function rje_split_sql(string $sql): array
{
    $sql = preg_replace('/^CREATE DATABASE.*?;/ims', '', $sql) ?? $sql;
    $sql = preg_replace('/^USE\s+\w+\s*;/im', '', $sql) ?? $sql;
    $sql = preg_replace('/^SET NAMES.*?;/im', '', $sql) ?? $sql;

    $lines = preg_split('/\R/', $sql) ?: [];
    $clean = [];
    foreach ($lines as $line) {
        $trim = ltrim($line);
        if ($trim === '' || str_starts_with($trim, '--')) {
            continue;
        }
        $clean[] = $line;
    }

    $blob = implode("\n", $clean);
    $parts = explode(';', $blob);
    $statements = [];
    foreach ($parts as $part) {
        $part = trim($part);
        if ($part !== '') {
            $statements[] = $part;
        }
    }
    return $statements;
}

/** Vrai si le site est déjà installé : une réinstallation effacerait tout. */
$locked = false;
if (rje_env('ALLOW_REINSTALL', '0') !== '1') {
    try {
        $probe = new PDO(
            sprintf('mysql:host=%s;port=%d;dbname=%s;charset=%s', $dbConfig['host'], $dbConfig['port'], $dbConfig['dbname'], $dbConfig['charset']),
            $dbConfig['user'],
            $dbConfig['pass'],
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
        );
        $locked = $probe->query("SELECT setting_value FROM settings WHERE setting_key = 'site_installed'")->fetchColumn() === '1';
    } catch (PDOException $e) {
        // Seules une base absente (1049) ou vide (42S02) sont une première installation.
        // Toute autre panne ferme la porte : une base saturée ne doit pas permettre de tout effacer.
        if (!in_array((string) $e->getCode(), ['1049', '42S02'], true)) {
            error_log('[RJE] install.php : ' . $e->getMessage());
            http_response_code(503);
            header('Content-Type: text/plain; charset=utf-8');
            exit("Connexion à la base impossible. Vérifiez DB_HOST, DB_NAME, DB_USER et DB_PASS dans .env.\nLe détail est dans le journal d’erreurs du serveur.");
        }
    }
}
if ($locked) {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    exit("Le site est déjà installé. Supprimez install.php du serveur.\nPour tout effacer et réinstaller : ajoutez ALLOW_REINSTALL=1 dans .env.");
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $password = trim((string) ($_POST['password'] ?? ''));
        if (mb_strlen($password) < 12) {
            throw new RuntimeException('Choisissez un mot de passe d’au moins 12 caractères.');
        }
        $sqlFile = __DIR__ . '/sql/schema.sql';
        if (!is_file($sqlFile)) {
            throw new RuntimeException('Fichier sql/schema.sql introuvable.');
        }

        $dbName = $dbConfig['dbname'];
        if ($dbName === '') {
            throw new RuntimeException('DB_NAME est vide dans le fichier .env.');
        }

        $quotedDb = '`' . str_replace('`', '``', $dbName) . '`';
        $pdoOptions = [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION];

        try {
            $dsn = sprintf(
                'mysql:host=%s;port=%d;dbname=%s;charset=%s',
                $dbConfig['host'],
                $dbConfig['port'],
                $dbName,
                $dbConfig['charset']
            );
            $pdo = new PDO($dsn, $dbConfig['user'], $dbConfig['pass'], $pdoOptions);
        } catch (PDOException $e) {
            $unknownDb = str_contains($e->getMessage(), '1049')
                || str_contains($e->getMessage(), 'Unknown database');
            if (!$unknownDb) {
                throw $e;
            }
            $dsnRoot = sprintf(
                'mysql:host=%s;port=%d;charset=%s',
                $dbConfig['host'],
                $dbConfig['port'],
                $dbConfig['charset']
            );
            $pdo = new PDO($dsnRoot, $dbConfig['user'], $dbConfig['pass'], $pdoOptions);
            $pdo->exec(
                'CREATE DATABASE IF NOT EXISTS ' . $quotedDb . '
                 CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci'
            );
            $pdo->exec('USE ' . $quotedDb);
        }

        foreach (rje_split_sql((string) file_get_contents($sqlFile)) as $statement) {
            $pdo->exec($statement);
        }

        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare('UPDATE admins SET password_hash = ? WHERE email = ?');
        $stmt->execute([$hash, 'admin@rje.local']);

        $messages[] = 'Base de données installée avec succès.';
        $messages[] = 'Compte admin : admin@rje.local';
        $messages[] = 'Mot de passe : celui que vous venez de choisir.';
        $messages[] = 'Supprimez install.php après validation.';
        $ok = true;
    } catch (Throwable $e) {
        $messages[] = 'Erreur : ' . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Installation — RJE</title>
  <link href="assets/vendor/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
  <div class="container py-5" style="max-width:640px">
    <h1 class="h3 mb-3">Installation du site RJE</h1>
    <p class="text-muted">
      Sur Hostinger, créez d’abord cette base dans hPanel : ce script n’a pas le droit de la créer.
      Les tables existantes de cette base seront remplacées.
    </p>

    <?php foreach ($messages as $m): ?>
      <div class="alert alert-<?= $ok ? 'success' : 'danger' ?>"><?= htmlspecialchars($m, ENT_QUOTES, 'UTF-8') ?></div>
    <?php endforeach; ?>

    <?php if ($ok): ?>
      <a class="btn btn-success" href="index.php">Ouvrir le site</a>
      <a class="btn btn-outline-primary" href="admin/login.php">Admin</a>
    <?php else: ?>
      <form method="post" class="card card-body shadow-sm">
        <div class="mb-3">
          <label class="form-label" for="i-pass">Mot de passe administrateur</label>
          <input id="i-pass" type="password" name="password" class="form-control" required minlength="12" autocomplete="new-password">
          <div class="form-text">12 caractères minimum. Notez-le : il ne sera pas affiché.</div>
        </div>
        <button class="btn btn-primary" type="submit">Installer la base de données</button>
      </form>
    <?php endif; ?>
  </div>
</body>
</html>
