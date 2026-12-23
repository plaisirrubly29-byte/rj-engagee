<?php
/** Sauvegarde complète : base de données (SQL) et médias. */

declare(strict_types=1);

/** Écrit toute la base dans un fichier, réimportable tel quel dans phpMyAdmin. */
function backup_sql(string $file): void
{
    $out = fopen($file, 'wb');
    if (!$out) {
        throw new RuntimeException('Impossible de créer le fichier de sauvegarde.');
    }
    fwrite($out, "-- Sauvegarde RJE du " . date('Y-m-d H:i') . "\nSET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS = 0;\nSET SQL_MODE = 'NO_AUTO_VALUE_ON_ZERO';\n");
    $pdo = db();
    $pdo->exec('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ');
    $pdo->beginTransaction(); // toutes les tables sont lues au même instant
    foreach ($pdo->query("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'")->fetchAll(PDO::FETCH_COLUMN) as $table) {
        $name = '`' . str_replace('`', '``', $table) . '`';
        fwrite($out, "\nDROP TABLE IF EXISTS $name;\n" . $pdo->query("SHOW CREATE TABLE $name")->fetch(PDO::FETCH_NUM)[1] . ";\n");
        $batch = [];
        foreach ($pdo->query("SELECT * FROM $name", PDO::FETCH_NUM) as $row) {
            $batch[] = '(' . implode(',', array_map(static fn (mixed $v): string => $v === null ? 'NULL' : (is_int($v) || is_float($v) ? (string) $v : $pdo->quote((string) $v)), $row)) . ')';
            if (count($batch) === 100) {
                fwrite($out, "INSERT INTO $name VALUES\n" . implode(",\n", $batch) . ";\n");
                $batch = [];
            }
        }
        if ($batch) {
            fwrite($out, "INSERT INTO $name VALUES\n" . implode(",\n", $batch) . ";\n");
        }
    }
    $pdo->commit();
    fwrite($out, "\nSET FOREIGN_KEY_CHECKS = 1;\n");
    if (!fclose($out)) {
        throw new RuntimeException('Écriture de la sauvegarde incomplète.');
    }
}

/** Envoie la sauvegarde au navigateur : ZIP (base + médias) ou SQL seul. */
function backup_download(bool $withMedia): never
{
    set_time_limit(300);
    $sql = (string) tempnam(sys_get_temp_dir(), 'rje');
    $zipFile = null;
    register_shutdown_function(static function () use ($sql, &$zipFile): void {
        @unlink($sql);
        if ($zipFile) {
            @unlink($zipFile);
        }
    });
    backup_sql($sql);
    $send = $sql;
    $name = 'rje-sauvegarde-' . date('Y-m-d-Hi');
    if ($withMedia) {
        $zipFile = $sql . '.zip';
        $zip = new ZipArchive();
        if ($zip->open($zipFile, ZipArchive::CREATE) !== true) {
            throw new RuntimeException('Impossible de créer l’archive.');
        }
        $zip->addFile($sql, 'base-de-donnees.sql');
        foreach (glob(cms_upload_dir() . '/*') ?: [] as $file) {
            if (is_file($file)) {
                $zip->addFile($file, 'uploads/' . basename($file));
                $zip->setCompressionName('uploads/' . basename($file), ZipArchive::CM_STORE); // déjà compressés
            }
        }
        foreach (glob(member_file_dir() . '/*') ?: [] as $file) {
            $zip->addFile($file, 'storage/members/' . basename($file));
        }
        if (!$zip->close()) {
            throw new RuntimeException('Archive incomplète : espace disque insuffisant ?');
        }
        $send = $zipFile;
    }
    audit('backup', $withMedia ? 'Base et médias' : 'Base seule');
    header('Content-Type: ' . ($withMedia ? 'application/zip' : 'application/sql'));
    header('Content-Disposition: attachment; filename="' . $name . ($withMedia ? '.zip' : '.sql') . '"');
    header('Content-Length: ' . filesize($send));
    header('Cache-Control: no-store');
    while (ob_get_level()) {
        ob_end_clean();
    }
    readfile($send);
    exit;
}

/** Demandes archivées depuis plus de N mois, par table. */
const PURGE_TABLES = [
    'membership_requests' => ['Adhésions', "('archived','rejected')"],
    'formation_requests' => ['Participations', "('archived')"],
    'partnership_requests' => ['Partenariats', "('archived')"],
    'donations' => ['Dons non retrouvés', "('rejected')"],
    'contact_messages' => ['Messages', "('archived')"],
];

function purge_requests(int $months, bool $delete): array
{
    $result = [];
    foreach (PURGE_TABLES as $table => [$label, $statuses]) {
        $where = "status IN $statuses AND COALESCE(updated_at, created_at) < DATE_SUB(NOW(), INTERVAL $months MONTH)";
        if ($delete) {
            db()->exec("DELETE FROM notifications WHERE related_table = '$table' AND related_id IN (SELECT id FROM $table WHERE $where)");
            $result[$label] = db()->exec("DELETE FROM $table WHERE $where");
        } else {
            $result[$label] = (int) db()->query("SELECT COUNT(*) FROM $table WHERE $where")->fetchColumn();
        }
    }
    $where = "event_id NOT IN (SELECT id FROM events WHERE COALESCE(end_date, event_date, created_at) >= DATE_SUB(NOW(), INTERVAL $months MONTH)) AND created_at < DATE_SUB(NOW(), INTERVAL $months MONTH)";
    if ($delete) {
        db()->exec("DELETE FROM notifications WHERE related_table = 'event_registrations' AND related_id IN (SELECT id FROM event_registrations WHERE $where)");
        $result['Inscriptions'] = db()->exec("DELETE FROM event_registrations WHERE $where");
    } else {
        $result['Inscriptions'] = (int) db()->query("SELECT COUNT(*) FROM event_registrations WHERE $where")->fetchColumn();
    }
    return $result;
}
