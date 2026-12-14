<?php
declare(strict_types=1);

/*
 * Import des données de l'ancienne base (marchee_locale) vers la nouvelle (souq_arwahil).
 *
 *  - L'ANCIENNE BASE EST LUE UNIQUEMENT (aucune requête d'écriture n'y est envoyée).
 *  - L'import s'exécute dans une transaction sur la nouvelle base : tout ou rien.
 *  - Il ne peut s'appliquer qu'une fois (table schema_migrations).
 *  - Les images doivent se trouver dans public/uploads/legacy/ (ancien dossier uploads/).
 *
 *   php bin/migrate-legacy.php --dry-run                 # simulation, puis annulation
 *   php bin/migrate-legacy.php                           # import réel
 *   php bin/migrate-legacy.php --legacy-vendor=39        # vendeur à qui rattacher les anciens produits
 *
 * Les anciens produits n'étaient liés à aucun vendeur : ils sont rattachés au vendeur indiqué
 * (par défaut le plus ancien fournisseur) puis l'administration peut les réattribuer.
 */

require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\Database;

if (PHP_SAPI !== 'cli') {
    exit("CLI uniquement.\n");
}

const MIGRATION = '001_import_marchee_locale';

$opts = getopt('', ['dry-run', 'legacy-vendor:']);
$dryRun = isset($opts['dry-run']);
$c = config('database');

$legacy = new PDO(
    sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $c['host'], $c['port'], $c['legacy_database']),
    $c['username'],
    $c['password'],
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
);
$legacy->exec('SET SESSION TRANSACTION READ ONLY');
$read = static fn (string $sql): array => $legacy->query($sql)->fetchAll();

$new = Database::connection();
if (Database::value('SELECT migration FROM schema_migrations WHERE migration = :m', ['m' => MIGRATION])) {
    exit("La migration " . MIGRATION . " a déjà été appliquée. Rien à faire.\n");
}

$report = [];
$log = static function (string $line) use (&$report): void {
    $report[] = $line;
    echo $line, PHP_EOL;
};

/** Convertit un ancien chemin ("uploads/x", "../uploads/x", "http://.../uploads/x") en "legacy/x" si le fichier existe. */
$legacyPath = static function (?string $path) use ($log): ?string {
    if (!$path) {
        return null;
    }
    $pos = strrpos($path, 'uploads/');
    $file = $pos === false ? basename($path) : substr($path, $pos + 8);
    $file = basename(str_replace('\\', '/', $file));
    if ($file === '' || !is_file(BASE_PATH . '/public/uploads/legacy/' . $file)) {
        $log("  ! image introuvable : $path");
        return null;
    }
    return 'legacy/' . $file;
};

$new->beginTransaction();
try {
    // ---------------------------------------------------------- Utilisateurs
    $map = ['administrateur' => [], 'fournisseur' => [], 'client' => []];
    $taken = [];
    foreach (Database::all('SELECT email FROM users') as $u) {
        $taken[strtolower($u['email'])] = true;
    }
    $importUser = static function (string $source, int $legacyId, string $role, string $name, string $email, ?string $phone, ?string $hash)
        use (&$taken, $log): int {
        $email = strtolower(trim($email));
        $status = 'active';
        if ($email === '' || isset($taken[$email]) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $log("  ! e-mail déjà utilisé ou invalide pour $source #$legacyId ($role) : compte importé SUSPENDU avec une adresse provisoire, à corriger par l'administration.");
            $email = "legacy-$source-$legacyId@import.invalid";
            $status = 'suspended';
        }
        $taken[$email] = true;
        $validHash = $hash && str_starts_with($hash, '$2y$') ? $hash : password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT);
        return Database::insert('users', [
            'role' => $role, 'status' => $status, 'name' => trim($name) ?: 'Utilisateur',
            'email' => $email, 'phone' => $phone ? substr(trim($phone), 0, 20) : null,
            'password_hash' => $validHash, 'legacy_source' => $source, 'legacy_id' => $legacyId,
        ]);
    };

    foreach ($read('SELECT * FROM administrateur ORDER BY id_admin') as $r) {
        $map['administrateur'][(int) $r['id_admin']] = $importUser('administrateur', (int) $r['id_admin'], 'admin', $r['nom_admin'], $r['email_admin'], $r['tel_admin'], $r['motDePasse']);
    }
    $log('Administrateurs importés : ' . count($map['administrateur']));

    foreach ($read('SELECT * FROM fournisseur ORDER BY id_fournisseur') as $r) {
        $uid = $importUser('fournisseur', (int) $r['id_fournisseur'], 'vendor', $r['nom_fournisseur'], $r['email_fournisseur'], $r['telephone_fournisseur'], $r['motDePasse']);
        $map['fournisseur'][(int) $r['id_fournisseur']] = $uid;
        $nni = preg_replace('/\D/', '', (string) $r['nni_fournisseur']);
        Database::insert('vendor_profiles', [
            'user_id' => $uid,
            'shop_name' => trim($r['nom_fournisseur']) ?: 'Boutique',
            'nni' => $nni !== '' && !Database::value('SELECT 1 FROM vendor_profiles WHERE nni = :n', ['n' => $nni]) ? $nni : null,
            'description' => trim((string) $r['description']) ?: null,
            'avatar_path' => $legacyPath($r['image_fournisseur']),
            'is_featured' => (int) $r['est_recomander'] === 1 ? 1 : 0,
            'approved_at' => date('Y-m-d H:i:s'),
            'approved_by' => $map['administrateur'][(int) $r['id_admin']] ?? null,
        ]);
    }
    $log('Vendeurs importés : ' . count($map['fournisseur']));

    foreach ($read('SELECT * FROM client ORDER BY id_client') as $r) {
        $map['client'][(int) $r['id_client']] = $importUser('client', (int) $r['id_client'], 'client', $r['nom_client'], $r['email_client'], $r['telephone_client'], $r['motDePasse']);
    }
    $log('Clients importés : ' . count($map['client']));

    // ---------------------------------------------------------- Catégories
    $categoryByName = [];
    $position = 0;
    foreach ($read('SELECT * FROM categorie_produit ORDER BY id_categorie') as $r) {
        $name = trim($r['nom_categorie']);
        $slug = slugify($name);
        $id = Database::insert('categories', [
            'name' => $name, 'slug' => $slug,
            'description' => trim((string) $r['historique_categorie']) ?: null,
            'image_path' => $legacyPath($r['image_path']),
            'position' => $position++, 'legacy_id' => (int) $r['id_categorie'],
        ]);
        $categoryByName[mb_strtolower($name)] = $id;
    }
    $log('Catégories importées : ' . count($categoryByName));

    // ---------------------------------------------------------- Produits
    if (isset($opts['legacy-vendor'])) {
        $legacyVendorId = (int) $opts['legacy-vendor'];
    } else {
        // Par défaut : le plus ancien fournisseur dont le compte a pu être importé actif.
        $legacyVendorId = 0;
        foreach ($map['fournisseur'] as $lid => $uid) {
            if (Database::value('SELECT status FROM users WHERE id = :id', ['id' => $uid]) === 'active') {
                $legacyVendorId = $lid;
                break;
            }
        }
    }
    $vendorUserId = $map['fournisseur'][$legacyVendorId] ?? null;
    if (!$vendorUserId) {
        throw new RuntimeException("Vendeur d'origine #$legacyVendorId introuvable : précisez --legacy-vendor=ID.");
    }
    $log("Les anciens produits (sans vendeur) sont rattachés au fournisseur #$legacyVendorId → utilisateur #$vendorUserId.");

    $products = 0;
    foreach ($read('SELECT * FROM produit ORDER BY id_produit') as $r) {
        $name = trim((string) $r['Nom_produit']) ?: 'Produit sans nom';
        $categoryId = $categoryByName[mb_strtolower(trim((string) $r['categorie']))] ?? null;
        if ($categoryId === null) {
            $log("  ! produit #{$r['id_produit']} : catégorie « {$r['categorie']} » inconnue → sans catégorie");
        }
        $pid = Database::insert('products', [
            'vendor_id' => $vendorUserId,
            'category_id' => $categoryId,
            'name' => mb_substr($name, 0, 150),
            'slug' => slugify($name),
            'description' => trim((string) $r['description_produit']) ?: null,
            'price' => max(0, (float) $r['prix']),
            'stock' => max(0, (int) $r['quantite']),
            'status' => 'active',
            'legacy_id' => (int) $r['id_produit'],
        ]);
        $img = $legacyPath($r['image_path']);
        if ($img) {
            Database::insert('product_images', ['product_id' => $pid, 'path' => $img, 'position' => 0]);
        }
        $products++;
    }
    $log("Produits importés : $products");

    // ---------------------------------------------------------- Offres → promotions (annonces sans remise automatique)
    $offers = 0;
    foreach ($read('SELECT * FROM offers ORDER BY id_offer') as $r) {
        Database::insert('promotions', [
            'title' => mb_substr(trim($r['description_offer']), 0, 150) ?: 'Offre',
            'description' => trim($r['description_offer']),
            'image_path' => $legacyPath($r['image_path']),
            'scope' => 'banner',
            'discount_percent' => null,
            'is_active' => 1,
            'legacy_id' => (int) $r['id_offer'],
        ]);
        $offers++;
    }
    $log("Offres importées (annonces, aucune remise appliquée automatiquement) : $offers");

    // ---------------------------------------------------------- Slider et logo de l'ancienne page d'accueil
    $slides = 0;
    foreach (['biblis2.jpg', 'biblis3.jpg', 'biblis4.jpg', 'biblis5.jpeg'] as $i => $file) {
        if (is_file(BASE_PATH . '/public/uploads/legacy/' . $file)) {
            Database::insert('home_slides', ['image_path' => 'legacy/' . $file, 'position' => $i, 'is_active' => 1]);
            $slides++;
        }
    }
    $log("Images du slider importées : $slides");
    if (is_file(BASE_PATH . '/public/uploads/legacy/logo.jpg')) {
        Database::run("INSERT INTO settings (`key`, `value`) VALUES ('logo_path', 'legacy/logo.jpg') ON DUPLICATE KEY UPDATE `value` = VALUES(`value`)");
        $log('Logo importé.');
    }

    // ---------------------------------------------------------- Commandes historiques
    $legacyOrders = (int) $legacy->query('SELECT COUNT(*) FROM commande')->fetchColumn();
    $log($legacyOrders === 0 ? 'Aucune commande historique à importer.' : "  ! $legacyOrders commandes historiques non importées (structure incompatible) : voir docs/MIGRATION.md.");

    Database::insert('schema_migrations', ['migration' => MIGRATION]);

    if ($dryRun) {
        $new->rollBack();
        $log('--dry-run : simulation terminée, aucune donnée enregistrée.');
    } else {
        $new->commit();
        $log('Migration appliquée avec succès.');
        @file_put_contents(BASE_PATH . '/storage/logs/migration-' . date('Ymd-His') . '.log', implode(PHP_EOL, $report) . PHP_EOL);
    }
} catch (Throwable $e) {
    if ($new->inTransaction()) {
        $new->rollBack();
    }
    fwrite(STDERR, 'ÉCHEC, aucune donnée enregistrée : ' . $e->getMessage() . PHP_EOL);
    exit(1);
}
