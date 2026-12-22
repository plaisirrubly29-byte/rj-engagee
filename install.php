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
$defaultPassword = 'RJE-Admin-2026!';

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
    } catch (Throwable $e) {
        // Base vide ou absente : première installation.
    }
}
if ($locked) {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    exit("Le site est déjà installé. Supprimez install.php du serveur.\nPour tout effacer et réinstaller : ajoutez ALLOW_REINSTALL=1 dans .env.");
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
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

        $password = trim((string) ($_POST['password'] ?? '')) ?: $defaultPassword;
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare('UPDATE admins SET password_hash = ? WHERE email = ?');
        $stmt->execute([$hash, 'admin@rje.local']);

        $messages[] = 'Base de données installée avec succès.';
        $messages[] = 'Compte admin : admin@rje.local';
        $messages[] = 'Mot de passe : ' . $password;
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
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
  <div class="container py-5" style="max-width:640px">
    <h1 class="h3 mb-3">Installation du site RJE</h1>
    <p class="text-muted">
      Connexion : <code><?= htmlspecialchars($dbConfig['user'], ENT_QUOTES, 'UTF-8') ?></code>
      sur <code><?= htmlspecialchars($dbConfig['host'], ENT_QUOTES, 'UTF-8') ?></code>
      / <code><?= htmlspecialchars($dbConfig['dbname'], ENT_QUOTES, 'UTF-8') ?></code>.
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
          <label class="form-label">Mot de passe administrateur</label>
          <input type="text" name="password" class="form-control" value="<?= htmlspecialchars($defaultPassword, ENT_QUOTES, 'UTF-8') ?>">
          <div class="form-text">Changez-le immédiatement après la première connexion.</div>
        </div>
        <button class="btn btn-primary" type="submit">Réinstaller la base de données</button>
      </form>
    <?php endif; ?>
  </div>
</body>
</html>
