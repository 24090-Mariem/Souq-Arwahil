<?php
declare(strict_types=1);

/*
 * Crée la base définie dans .env (DB_DATABASE) et applique database/database.sql.
 * Idempotent : n'écrase aucune table existante (CREATE TABLE IF NOT EXISTS).
 *
 *   php bin/install.php
 */

require dirname(__DIR__) . '/app/bootstrap.php';

if (PHP_SAPI !== 'cli') {
    exit("CLI uniquement.\n");
}

$c = config('database');
$pdo = new PDO(sprintf('mysql:host=%s;port=%d;charset=utf8mb4', $c['host'], $c['port']), $c['username'], $c['password'], [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
]);

$db = $c['database'];
if (!preg_match('/^[A-Za-z0-9_]+$/', $db)) {
    exit("Nom de base invalide.\n");
}

$sql = file_get_contents(BASE_PATH . '/database/database.sql');
// Le fichier cible "souq_arwahil" ; on l'adapte au nom configuré.
$sql = str_replace('`souq_arwahil`', "`$db`", $sql);

$sql = preg_replace('/^--.*$/m', '', $sql);
$statements = array_filter(array_map('trim', preg_split('/;\s*$/m', $sql)));
foreach ($statements as $statement) {
    $pdo->exec($statement);
}

echo "Base `$db` prête (" . count($statements) . " instructions appliquées).\n";
echo "Étapes suivantes :\n";
echo "  php bin/create-admin.php            # créer le premier administrateur\n";
echo "  php bin/migrate-legacy.php --dry-run # simuler l'import de marchee_locale\n";
