<?php
declare(strict_types=1);

/*
 * Tests d'intégration HTTP de bout en bout (vrai serveur, vraie base de TEST).
 *
 *   DB_DATABASE=souq_arwahil_test PAYMENT_BANKILY_NUMBER=22000000 php -S 127.0.0.1:8080 -t public public/index.php
 *   DB_DATABASE=souq_arwahil_test ADMIN_EMAIL=... ADMIN_PASSWORD=... php tests/http/run.php [http://127.0.0.1:8080]
 *
 * Le script refuse de s'exécuter si la base ne se termine pas par "_test" : il crée des comptes,
 * des commandes et des fichiers de test, qu'il ne faut jamais mettre en production.
 */

require dirname(__DIR__, 2) . '/app/bootstrap.php';

use App\Core\Database;

if (PHP_SAPI !== 'cli') {
    exit(1);
}
$dbName = (string) config('database.database');
if (!str_ends_with($dbName, '_test')) {
    fwrite(STDERR, "Refus : la base « $dbName » n'est pas une base de test (suffixe _test attendu).\n");
    exit(2);
}
$BASE = rtrim($argv[1] ?? 'http://127.0.0.1:8080', '/');
$ADMIN_EMAIL = (string) getenv('ADMIN_EMAIL');
$ADMIN_PASSWORD = (string) getenv('ADMIN_PASSWORD');
if ($ADMIN_EMAIL === '' || $ADMIN_PASSWORD === '') {
    fwrite(STDERR, "ADMIN_EMAIL et ADMIN_PASSWORD (administrateur de la base de test) sont requis.\n");
    exit(2);
}

// ------------------------------------------------------------------ mini client HTTP
final class Browser
{
    private string $jar;
    public array $last = ['status' => 0, 'headers' => [], 'body' => '', 'location' => null];

    public function __construct(private string $base)
    {
        $this->jar = tempnam(sys_get_temp_dir(), 'jar');
    }

    public function request(string $method, string $path, array $data = [], bool $multipart = false, array $headers = []): array
    {
        $ch = curl_init($this->base . $path);
        $respHeaders = [];
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_COOKIEJAR => $this->jar,
            CURLOPT_COOKIEFILE => $this->jar,
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_HEADERFUNCTION => static function ($c, $h) use (&$respHeaders) {
                $parts = explode(':', $h, 2);
                if (count($parts) === 2) {
                    $respHeaders[strtolower(trim($parts[0]))][] = trim($parts[1]);
                }
                return strlen($h);
            },
        ]);
        if ($method === 'POST') {
            curl_setopt($ch, CURLOPT_POSTFIELDS, $multipart ? $data : http_build_query($data));
        }
        $body = (string) curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);
        $loc = $respHeaders['location'][0] ?? null;
        return $this->last = ['status' => $status, 'headers' => $respHeaders, 'body' => $body, 'location' => $loc];
    }

    public function get(string $path): array
    {
        return $this->request('GET', $path);
    }

    /** POST avec le jeton CSRF de la session (lu sur $tokenPage). */
    public function post(string $path, array $data = [], string $tokenPage = '/contact', bool $multipart = false): array
    {
        $data['_token'] ??= $this->token($tokenPage);
        return $this->request('POST', $path, $data, $multipart);
    }

    public function token(string $page = '/contact'): string
    {
        $html = $this->get($page)['body'];
        if (!preg_match('/name="_token" value="([a-f0-9]+)"/', $html, $m) && $page !== '/contact') {
            return $this->token('/contact'); // page sans formulaire : le jeton est le même pour toute la session
        }
        return $m[1] ?? '';
    }

    /** Suit une redirection et renvoie le corps de la page d'arrivée (messages flash inclus). */
    public function follow(): string
    {
        $loc = $this->last['location'];
        if (!$loc) {
            return $this->last['body'];
        }
        $path = preg_replace('#^https?://[^/]+#', '', $loc);
        $prefix = (string) parse_url($this->base, PHP_URL_PATH);
        if ($prefix !== '' && str_starts_with($path, $prefix)) {
            $path = substr($path, strlen($prefix));
        }
        return $this->get($path)['body'];
    }

    public function cookie(string $name): ?string
    {
        foreach (file($this->jar) ?: [] as $line) {
            $cols = explode("\t", trim($line));
            if (count($cols) === 7 && $cols[5] === $name) {
                return $cols[6];
            }
        }
        return null;
    }

    public function login(string $email, string $password): array
    {
        return $this->post('/connexion', ['email' => $email, 'password' => $password], '/connexion');
    }
}

// ------------------------------------------------------------------ assertions
$results = [];
$section = '';
function section(string $name): void
{
    global $section;
    $section = $name;
    echo PHP_EOL, "== $name", PHP_EOL;
}
function check(string $label, bool $ok, string $detail = ''): bool
{
    global $results, $section;
    $results[] = [$section, $label, $ok, $detail];
    echo ($ok ? '  PASS ' : '  FAIL ') . $label . ($ok || $detail === '' ? '' : "  [$detail]") . PHP_EOL;
    return $ok;
}
function noPhpErrors(string $html): bool
{
    return !preg_match('/(Fatal error|Warning:|Notice:|Deprecated:|Uncaught|Stack trace)/', $html);
}
function redirectsTo(array $r, string $path): bool
{
    return in_array($r['status'], [302, 303], true) && $r['location'] !== null && str_ends_with(parse_url($r['location'], PHP_URL_PATH) ?? '', $path);
}

// Fichiers d'essai générés à la volée (supprimés à la fin)
$tmp = sys_get_temp_dir() . '/souq-tests-' . bin2hex(random_bytes(4));
mkdir($tmp);
$jpeg = "$tmp/vrai.jpg";
$img = imagecreatetruecolor(800, 900);
imagefill($img, 0, 0, imagecolorallocate($img, 38, 48, 122));
imagefilledellipse($img, 400, 450, 500, 500, imagecolorallocate($img, 201, 138, 18));
imagejpeg($img, $jpeg, 85);
imagedestroy($img);
$fakeJpeg = "$tmp/faux.jpg";
file_put_contents($fakeJpeg, "<?php echo 'execution'; ?>");
$tiny = "$tmp/petit.png";
$img = imagecreatetruecolor(50, 50);
imagepng($img, $tiny);
imagedestroy($img);

$run = substr(bin2hex(random_bytes(3)), 0, 6);
$pw = 'Essai' . random_int(1000, 9999) . 'x';
$phoneN = static fn (): string => '4' . random_int(1000000, 9999999);

// ================================================================== 1. En-têtes et session
section('En-têtes de sécurité et cookie de session');
$guest = new Browser($BASE);
$r = $guest->get('/');
$h = $r['headers'];
check('Accueil 200 sans erreur PHP', $r['status'] === 200 && noPhpErrors($r['body']));
check('Content-Security-Policy présent et sans unsafe-inline', isset($h['content-security-policy']) && !str_contains($h['content-security-policy'][0], 'unsafe-inline'), $h['content-security-policy'][0] ?? 'absent');
check('X-Frame-Options: DENY', ($h['x-frame-options'][0] ?? '') === 'DENY');
check('X-Content-Type-Options: nosniff', ($h['x-content-type-options'][0] ?? '') === 'nosniff');
check('Referrer-Policy présent', isset($h['referrer-policy']));
$setCookie = implode(' | ', $h['set-cookie'] ?? []);
check('Cookie de session HttpOnly', str_contains($setCookie, 'SOUQSESSID') && stripos($setCookie, 'httponly') !== false, $setCookie);
check('Cookie de session SameSite=Lax', stripos($setCookie, 'samesite=lax') !== false);
check('Aucune version PHP exposée (X-Powered-By)', !isset($h['x-powered-by']));

// ================================================================== 2. CSRF
section('Protection CSRF');
$r = $guest->request('POST', '/connexion', ['email' => $ADMIN_EMAIL, 'password' => $ADMIN_PASSWORD]);
check('POST sans jeton refusé (pas de connexion)', in_array($r['status'], [302, 303, 419], true) && !redirectsTo($r, '/admin'));
check('… et la session reste anonyme', redirectsTo($guest->get('/admin'), '/connexion'));
$r = $guest->request('POST', '/connexion', ['email' => $ADMIN_EMAIL, 'password' => $ADMIN_PASSWORD, '_token' => str_repeat('a', 64)]);
check('POST avec jeton falsifié refusé', !redirectsTo($r, '/admin'));
check('… toujours anonyme', redirectsTo($guest->get('/admin'), '/connexion'));

// ================================================================== 3. Inscription, XSS, fixation de session
section('Inscription client, échappement XSS, fixation de session');
$c1 = new Browser($BASE);
$c1->get('/inscription');
$sidBefore = $c1->cookie('SOUQSESSID');
$c1Email = "client1.$run@example.test";
$xssName = '<script>alert(1)</script> Aïcha';
$r = $c1->post('/inscription', ['name' => $xssName, 'email' => $c1Email, 'phone' => $phoneN(), 'password' => $pw, 'password_confirmation' => $pw, 'accept_terms' => '1'], '/inscription');
check('Inscription → redirection vers /compte', redirectsTo($r, '/compte'), (string) $r['location']);
check('Identifiant de session régénéré à la connexion', $sidBefore !== null && $c1->cookie('SOUQSESSID') !== $sidBefore);
$page = $c1->get('/compte/profil')['body'];
check('Nom malveillant échappé dans le profil', str_contains($page, '&lt;script&gt;alert(1)&lt;/script&gt;') && !str_contains($page, '<script>alert(1)</script>'));
check('Mot de passe stocké haché (bcrypt/argon)', (bool) preg_match('/^\$(2y|argon2)/', (string) Database::value('SELECT password_hash FROM users WHERE email = :e', ['e' => $c1Email])));
$g2 = new Browser($BASE);
$r = $g2->post('/inscription', ['name' => 'X', 'email' => 'pas-un-email', 'phone' => '123', 'password' => 'court', 'password_confirmation' => 'autre', 'accept_terms' => '1'], '/inscription');
$body = $g2->follow();
check('Erreurs de validation affichées (e-mail, téléphone, mot de passe)', redirectsTo($r, '/inscription') && substr_count($body, 'class="field-error"') >= 3, (string) substr_count($body, 'field-error'));
check('Ancienne saisie conservée sans le mot de passe', str_contains($body, 'value="pas-un-email"') && !str_contains($body, 'value="court"'));

// ================================================================== 4. Contrôle des rôles
section('Contrôle d\'accès par rôle');
check('Client → /admin : 403', $c1->get('/admin')['status'] === 403);
check('Client → /admin/commandes : 403', $c1->get('/admin/commandes')['status'] === 403);
check('Client → /vendeur : 403', $c1->get('/vendeur')['status'] === 403);
check('Client → POST /admin/categories : 403', $c1->post('/admin/categories', ['name' => 'Piratage'])['status'] === 403);
check('Visiteur → /compte : redirigé vers /connexion', redirectsTo($guest->get('/compte'), '/connexion'));
check('Ancienne page d\'inscription admin absente', in_array($guest->get('/admin/register_admin.php')['status'], [403, 404], true));

// ================================================================== 5. Limitation des tentatives de connexion
section('Limitation des tentatives de connexion');
$brute = new Browser($BASE);
$target = "inconnu.$run@example.test";
for ($i = 1; $i <= 5; $i++) {
    $brute->login($target, 'mauvais' . $i);
}
$brute->login($target, 'mauvais6');
$body = $brute->follow();
check('6e tentative bloquée (« Trop de tentatives »)', str_contains($body, 'Trop de tentatives'));
$r = $brute->login($ADMIN_EMAIL, 'mauvais-mot-de-passe');
check('Mauvais mot de passe admin refusé avec message générique', redirectsTo($r, '/connexion') && str_contains($brute->follow(), 'E-mail ou mot de passe incorrect'));

// ================================================================== 6. Administrateur
section('Espace administrateur');
$admin = new Browser($BASE);
$r = $admin->login($ADMIN_EMAIL, $ADMIN_PASSWORD);
check('Connexion admin → /admin', redirectsTo($r, '/admin'), (string) $r['location']);
foreach (['/admin', '/admin/commandes', '/admin/vendeurs', '/admin/vendeurs/nouveau', '/admin/produits', '/admin/categories', '/admin/offres', '/admin/contenu', '/admin/clients', '/admin/administrateurs', '/admin/messages', '/admin/journal', '/notifications'] as $p) {
    $r = $admin->get($p);
    check("GET $p : 200 sans erreur", $r['status'] === 200 && noPhpErrors($r['body']), (string) $r['status']);
}
$anyProduct = (int) Database::value("SELECT id FROM products ORDER BY id LIMIT 1");
$r = $admin->get("/admin/produits/$anyProduct/modifier");
check('Formulaire produit (admin) 200', $r['status'] === 200 && noPhpErrors($r['body']));
$anyVendor = (int) Database::value("SELECT user_id FROM vendor_profiles ORDER BY user_id LIMIT 1");
check('Fiche vendeur (admin) 200', $admin->get("/admin/vendeurs/$anyVendor/modifier")['status'] === 200);
check('Admin → /panier/ajouter refusé (achat réservé aux clients)', !str_contains($admin->post('/panier/ajouter', ['product_id' => $anyProduct, 'quantity' => 1])['body'] . $admin->follow(), 'Ajouté au panier'));

// Catégorie : création, doublon, suppression
$catName = "Catégorie test $run";
$admin->post('/admin/categories', ['name' => $catName, 'description' => '', 'position' => '50', 'is_active' => '1'], '/admin/categories');
$catId = (int) Database::value('SELECT id FROM categories WHERE name = :n', ['n' => $catName]);
check('Catégorie créée', $catId > 0);
$admin->post('/admin/categories', ['name' => $catName, 'position' => '1'], '/admin/categories');
check('Doublon de catégorie refusé', (int) Database::value('SELECT COUNT(*) FROM categories WHERE name = :n', ['n' => $catName]) === 1);

// ================================================================== 7. Demande de boutique et validation
section('Ouverture de boutique, validation, catalogue vendeur');
$v1 = new Browser($BASE);
$v1Email = "vendeur1.$run@example.test";
$nni = (string) random_int(1000000000, 9999999999);
$r = $v1->post('/devenir-vendeur', [
    'name' => 'Mariem Test', 'shop_name' => "Atelier test $run", 'email' => $v1Email, 'phone' => $phoneN(), 'nni' => $nni,
    'city' => 'Atar', 'description' => 'Bijoux en argent ciselés à la main selon les motifs traditionnels de l\'Adrar.',
    'password' => $pw, 'password_confirmation' => $pw, 'accept_terms' => '1',
    'avatar' => new CURLFile($jpeg, 'image/jpeg', 'portrait.jpg'),
], '/devenir-vendeur', true);
$v1Id = (int) Database::value('SELECT id FROM users WHERE email = :e', ['e' => $v1Email]);
check('Demande enregistrée en attente', $v1Id > 0 && Database::value('SELECT status FROM users WHERE id = :id', ['id' => $v1Id]) === 'pending');
$avatar = (string) Database::value('SELECT avatar_path FROM vendor_profiles WHERE user_id = :id', ['id' => $v1Id]);
check('Photo réencodée en WebP avec nom aléatoire', (bool) preg_match('#^vendors/\d{4}/\d{2}/[a-f0-9]{32}\.webp$#', $avatar), $avatar);
$r = $v1->login($v1Email, $pw);
check('Vendeur en attente : connexion refusée', redirectsTo($r, '/connexion') && str_contains($v1->follow(), 'en cours de validation'));
check('Boutique en attente invisible publiquement', $guest->get("/boutique/$v1Id")['status'] === 404);
$r = $admin->post("/admin/vendeurs/$v1Id/approuver", [], '/admin/vendeurs');
check('Admin approuve la boutique', Database::value('SELECT status FROM users WHERE id = :id', ['id' => $v1Id]) === 'active');
check('Vendeur notifié de l\'approbation', (int) Database::value("SELECT COUNT(*) FROM notifications WHERE user_id = :id AND type = 'vendor.approved'", ['id' => $v1Id]) === 1);
$r = $v1->login($v1Email, $pw);
check('Connexion vendeur → /vendeur', redirectsTo($r, '/vendeur'));
foreach (['/vendeur', '/vendeur/produits', '/vendeur/produits/nouveau', '/vendeur/commandes', '/vendeur/boutique'] as $p) {
    $r = $v1->get($p);
    check("GET $p : 200 sans erreur", $r['status'] === 200 && noPhpErrors($r['body']), (string) $r['status']);
}
check('Vendeur → /admin : 403', $v1->get('/admin')['status'] === 403);
check('Vendeur → /compte : 403', $v1->get('/compte')['status'] === 403);

// Produits
$catOk = (int) Database::value('SELECT id FROM categories WHERE is_active = 1 ORDER BY id LIMIT 1');
$prodData = static fn (string $name, $file) => [
    'name' => $name, 'description' => 'Collier en argent, fermoir traditionnel, longueur 45 cm.', 'price' => '2500', 'stock' => '3',
    'category_id' => (string) $catOk, 'status' => 'active', 'images[0]' => $file,
];
$v1->post('/vendeur/produits', $prodData("Collier test $run", new CURLFile($jpeg, 'image/jpeg', 'collier.jpg')), '/vendeur/produits/nouveau', true);
$pid = (int) Database::value('SELECT id FROM products WHERE name = :n', ['n' => "Collier test $run"]);
check('Produit créé et rattaché au vendeur connecté', $pid > 0 && (int) Database::value('SELECT vendor_id FROM products WHERE id = :id', ['id' => $pid]) === $v1Id);
$imgPath = (string) Database::value('SELECT path FROM product_images WHERE product_id = :id', ['id' => $pid]);
check('Image produit en WebP, nom aléatoire', (bool) preg_match('#^products/\d{4}/\d{2}/[a-f0-9]{32}\.webp$#', $imgPath), $imgPath);
check('Image produit servie (200)', $guest->get('/uploads/' . $imgPath)['status'] === 200);
check('Produit visible publiquement', $guest->get("/produit/$pid")['status'] === 200);

$v1->post('/vendeur/produits', $prodData("Faux $run", new CURLFile($fakeJpeg, 'image/jpeg', 'shell.jpg')), '/vendeur/produits/nouveau', true);
check('Fichier PHP déguisé en .jpg rejeté (aucun produit créé)', !Database::value('SELECT id FROM products WHERE name = :n', ['n' => "Faux $run"]));
$v1->post('/vendeur/produits', $prodData("Petit $run", new CURLFile($tiny, 'image/png', 'petit.png')), '/vendeur/produits/nouveau', true);
check('Image trop petite rejetée (< 300 px)', !Database::value('SELECT id FROM products WHERE name = :n', ['n' => "Petit $run"]));
$v1->post('/vendeur/produits', ['name' => "Pirate $run", 'description' => 'xxxxxxxxxxxx', 'price' => '-5', 'stock' => 'abc', 'category_id' => '999999', 'status' => 'active'], '/vendeur/produits/nouveau');
check('Prix négatif / stock non numérique / catégorie inexistante refusés', !Database::value('SELECT id FROM products WHERE name = :n', ['n' => "Pirate $run"]));
$otherProduct = (int) Database::value('SELECT id FROM products WHERE vendor_id <> :v ORDER BY id LIMIT 1', ['v' => $v1Id]);
check('Vendeur → modifier le produit d\'un autre : 404', $v1->get("/vendeur/produits/$otherProduct/modifier")['status'] === 404);
$before = Database::first('SELECT price, stock FROM products WHERE id = :id', ['id' => $otherProduct]);
$v1->post("/vendeur/produits/$otherProduct/stock", ['stock' => '0'], '/vendeur/produits');
$v1->post("/vendeur/produits/$otherProduct/supprimer", [], '/vendeur/produits');
check('Vendeur → stock/suppression du produit d\'un autre sans effet', Database::first('SELECT price, stock FROM products WHERE id = :id', ['id' => $otherProduct]) == $before);
$v1->post("/vendeur/produits/$pid/stock", ['stock' => '5'], '/vendeur/produits');
check('Mise à jour du stock de son propre produit', (int) Database::value('SELECT stock FROM products WHERE id = :id', ['id' => $pid]) === 5);

// ================================================================== 8. Panier et commande (paiement à la livraison)
section('Panier, commande, stock, double soumission');
$c1->post('/panier/ajouter', ['product_id' => $pid, 'quantity' => '2'], '/panier');
$cart = $c1->get('/panier')['body'];
check('Produit dans le panier', str_contains($cart, "Collier test $run"));
$c1->post('/panier/ajouter', ['product_id' => $pid, 'quantity' => '50'], '/panier');
$body = $c1->follow();
check('Quantité supérieure au stock refusée avec message, panier inchangé', str_contains($body, 'Il ne reste que 5') && (int) Database::value('SELECT quantity FROM cart_items WHERE user_id = (SELECT id FROM users WHERE email = :e) AND product_id = :p', ['e' => $c1Email, 'p' => $pid]) === 2);
$c1->post('/panier/modifier', ['product_id' => $pid, 'quantity' => '2'], '/panier');
$r = $c1->request('POST', '/panier/ajouter', ['product_id' => $pid, 'quantity' => '0', '_token' => $c1->token('/panier')], false, ['Accept: application/json', 'X-Requested-With: fetch']);
check('Ajout AJAX renvoie du JSON', str_starts_with(trim($r['body']), '{') && json_decode($r['body'], true) !== null, substr($r['body'], 0, 80));
$c1->post('/panier/modifier', ['product_id' => $pid, 'quantity' => '2'], '/panier');

$checkout = $c1->get('/commande')['body'];
check('Page de commande 200 avec moyens de paiement', str_contains($checkout, 'value="cod"') && str_contains($checkout, 'value="bankily"'));
preg_match('/name="checkout_token" value="([a-f0-9]+)"/', $checkout, $m);
$ctoken = $m[1] ?? '';
$c1Id = (int) Database::value('SELECT id FROM users WHERE email = :e', ['e' => $c1Email]);
$order = ['checkout_token' => $ctoken, 'name' => 'Aïcha Test', 'phone' => '22 12 34 56', 'city' => 'Nouakchott', 'address' => 'Tevragh Zeina, près du marché', 'note' => '', 'payment' => 'cod', 'save_address' => '1'];
$r = $c1->post('/commande', $order, '/commande');
$o1 = (int) Database::value('SELECT id FROM orders WHERE client_id = :c ORDER BY id DESC LIMIT 1', ['c' => $c1Id]);
check('Commande créée → page de la commande', $o1 > 0 && redirectsTo($r, "/compte/commandes/$o1"), (string) $r['location']);
check('Stock décrémenté (5 → 3)', (int) Database::value('SELECT stock FROM products WHERE id = :id', ['id' => $pid]) === 3);
check('Panier vidé après commande', (int) Database::value('SELECT COUNT(*) FROM cart_items WHERE user_id = :u', ['u' => $c1Id]) === 0);
check('Montant recalculé côté serveur (2 × 2 500)', (float) Database::value('SELECT subtotal FROM orders WHERE id = :id', ['id' => $o1]) === 5000.0);
check('Commande en attente, non payée', Database::first('SELECT status, payment_status FROM orders WHERE id = :id', ['id' => $o1]) == ['status' => 'pending', 'payment_status' => 'unpaid']);
check('Adresse enregistrée', (int) Database::value('SELECT COUNT(*) FROM addresses WHERE user_id = :u', ['u' => $c1Id]) === 1);
$c1->post('/commande', $order, '/compte');
check('Double soumission du même formulaire : aucune 2e commande', (int) Database::value('SELECT COUNT(*) FROM orders WHERE client_id = :c', ['c' => $c1Id]) === 1);
check('Vendeur notifié de la commande', (int) Database::value("SELECT COUNT(*) FROM notifications WHERE user_id = :v AND type LIKE 'order.%'", ['v' => $v1Id]) >= 1);
$r = $c1->get("/compte/commandes/$o1");
check('Détail de commande client 200', $r['status'] === 200 && noPhpErrors($r['body']) && str_contains($r['body'], 'Paiement à la livraison'));

// Accès croisé : un autre client
$c2 = new Browser($BASE);
$c2Email = "client2.$run@example.test";
$c2->post('/inscription', ['name' => 'Client Deux', 'email' => $c2Email, 'phone' => $phoneN(), 'password' => $pw, 'password_confirmation' => $pw, 'accept_terms' => '1'], '/inscription');
check('Autre client → commande d\'autrui : 404', $c2->get("/compte/commandes/$o1")['status'] === 404);
$c2->post("/compte/commandes/$o1/annuler", [], '/compte');
check('Autre client → annuler la commande d\'autrui : sans effet', Database::value('SELECT status FROM orders WHERE id = :id', ['id' => $o1]) === 'pending');

// Workflow de statut
$r = $v1->post("/vendeur/commandes/$o1/statut", ['status' => 'preparing'], '/vendeur/commandes');
check('Vendeur ne peut pas préparer avant confirmation', Database::value('SELECT vendor_status FROM order_items WHERE order_id = :id', ['id' => $o1]) === 'pending');
$admin->post("/admin/commandes/$o1/statut", ['status' => 'delivered'], "/admin/commandes/$o1");
check('Transition invalide (en attente → livrée) refusée', Database::value('SELECT status FROM orders WHERE id = :id', ['id' => $o1]) === 'pending');
$admin->post("/admin/commandes/$o1/paiement", ['decision' => 'accept'], "/admin/commandes/$o1");
check('Paiement à la livraison non enregistrable avant livraison', Database::value('SELECT payment_status FROM orders WHERE id = :id', ['id' => $o1]) === 'unpaid');
$admin->post("/admin/commandes/$o1/statut", ['status' => 'confirmed', 'comment' => 'Merci'], "/admin/commandes/$o1");
check('Admin confirme', Database::value('SELECT status FROM orders WHERE id = :id', ['id' => $o1]) === 'confirmed');
$c1->post("/compte/commandes/$o1/annuler", [], "/compte/commandes/$o1");
check('Client ne peut plus annuler une commande confirmée', Database::value('SELECT status FROM orders WHERE id = :id', ['id' => $o1]) === 'confirmed');
check('Vendeur : détail de commande 200', $v1->get("/vendeur/commandes/$o1")['status'] === 200);
$v1->post("/vendeur/commandes/$o1/statut", ['status' => 'preparing'], "/vendeur/commandes/$o1");
$v1->post("/vendeur/commandes/$o1/statut", ['status' => 'shipped'], "/vendeur/commandes/$o1");
check('Vendeur : en préparation puis expédié', Database::value('SELECT vendor_status FROM order_items WHERE order_id = :id', ['id' => $o1]) === 'shipped');
foreach (['processing', 'shipped', 'delivered'] as $s) {
    $admin->post("/admin/commandes/$o1/statut", ['status' => $s], "/admin/commandes/$o1");
}
check('Admin : en préparation → expédiée → livrée', Database::value('SELECT status FROM orders WHERE id = :id', ['id' => $o1]) === 'delivered');
check('Historique des statuts complet (≥ 5 entrées)', (int) Database::value('SELECT COUNT(*) FROM order_status_history WHERE order_id = :id', ['id' => $o1]) >= 5);
$admin->post("/admin/commandes/$o1/paiement", ['decision' => 'accept', 'note' => 'Encaissé'], "/admin/commandes/$o1");
check('Encaissement à la livraison enregistré après livraison', Database::value('SELECT payment_status FROM orders WHERE id = :id', ['id' => $o1]) === 'paid');
check('Page admin de la commande 200', $admin->get("/admin/commandes/$o1")['status'] === 200 && noPhpErrors($admin->last['body']));

// Avis : seulement après livraison
$r = $c1->post("/produit/$pid/avis", ['rating' => '5', 'comment' => 'Très beau travail <b>fin</b>'], "/produit/$pid");
check('Avis publié par un acheteur livré', (int) Database::value('SELECT COUNT(*) FROM reviews WHERE product_id = :p', ['p' => $pid]) === 1);
$c2->post("/produit/$pid/avis", ['rating' => '1', 'comment' => 'Faux avis'], "/produit/$pid");
check('Avis refusé pour un non-acheteur', (int) Database::value('SELECT COUNT(*) FROM reviews WHERE product_id = :p', ['p' => $pid]) === 1);
check('Commentaire d\'avis échappé', str_contains($guest->get("/produit/$pid")['body'], '&lt;b&gt;fin&lt;/b&gt;'));

// ================================================================== 9. Annulation et remise en stock
section('Annulation client et remise en stock');
$c2->post('/panier/ajouter', ['product_id' => $pid, 'quantity' => '1'], '/panier');
$co = $c2->get('/commande')['body'];
preg_match('/name="checkout_token" value="([a-f0-9]+)"/', $co, $m);
$c2Id = (int) Database::value('SELECT id FROM users WHERE email = :e', ['e' => $c2Email]);
$c2->post('/commande', ['checkout_token' => $m[1] ?? '', 'name' => 'Client Deux', 'phone' => '36 00 00 00', 'city' => 'Kiffa', 'address' => 'Quartier Nord, maison bleue', 'payment' => 'cod'], '/commande');
$o2 = (int) Database::value('SELECT id FROM orders WHERE client_id = :c ORDER BY id DESC LIMIT 1', ['c' => $c2Id]);
check('Commande créée, stock 3 → 2', $o2 > 0 && (int) Database::value('SELECT stock FROM products WHERE id = :id', ['id' => $pid]) === 2);
$c2->post("/compte/commandes/$o2/annuler", [], "/compte/commandes/$o2");
check('Annulée par le client', Database::value('SELECT status FROM orders WHERE id = :id', ['id' => $o2]) === 'cancelled');
check('Stock rétabli (2 → 3)', (int) Database::value('SELECT stock FROM products WHERE id = :id', ['id' => $pid]) === 3);

// Stock insuffisant au moment de payer
$c2->post('/panier/ajouter', ['product_id' => $pid, 'quantity' => '3'], '/panier');
Database::run('UPDATE products SET stock = 1 WHERE id = :id', ['id' => $pid]);
$co = $c2->get('/commande')['body'];
preg_match('/name="checkout_token" value="([a-f0-9]+)"/', $co, $m);
$nb = (int) Database::value('SELECT COUNT(*) FROM orders WHERE client_id = :c', ['c' => $c2Id]);
$c2->post('/commande', ['checkout_token' => $m[1] ?? '', 'name' => 'Client Deux', 'phone' => '36 00 00 00', 'city' => 'Kiffa', 'address' => 'Quartier Nord, maison bleue', 'payment' => 'cod'], '/commande');
$after = (int) Database::value('SELECT COUNT(*) FROM orders WHERE client_id = :c', ['c' => $c2Id]);
$stock = (int) Database::value('SELECT stock FROM products WHERE id = :id', ['id' => $pid]);
check('Stock jamais négatif (commande ajustée ou refusée)', $stock >= 0 && ($after === $nb || $stock === 0), "commandes {$nb}→{$after}, stock {$stock}");
Database::run('UPDATE products SET stock = 4 WHERE id = :id', ['id' => $pid]);
Database::run('DELETE FROM cart_items WHERE user_id = :u', ['u' => $c2Id]);

// ================================================================== 10. Transfert mobile : déclaration et vérification
section('Paiement par portefeuille mobile (Bankily, numéro de test)');
$c2->post('/panier/ajouter', ['product_id' => $pid, 'quantity' => '1'], '/panier');
$co = $c2->get('/commande')['body'];
preg_match('/name="checkout_token" value="([a-f0-9]+)"/', $co, $m);
$c2->post('/commande', ['checkout_token' => $m[1] ?? '', 'name' => 'Client Deux', 'phone' => '36 00 00 00', 'city' => 'Kiffa', 'address' => 'Quartier Nord, maison bleue', 'payment' => 'bankily'], '/commande');
$o3 = (int) Database::value('SELECT id FROM orders WHERE client_id = :c ORDER BY id DESC LIMIT 1', ['c' => $c2Id]);
check('Commande Bankily créée, non payée', Database::first('SELECT payment_method, payment_status FROM orders WHERE id = :id', ['id' => $o3]) == ['payment_method' => 'bankily', 'payment_status' => 'unpaid']);
$page = $c2->get("/compte/commandes/$o3")['body'];
check('Instructions de transfert avec numéro et montant', str_contains($page, '22000000') && str_contains($page, 'name="transaction_ref"'));
$admin->post("/admin/commandes/$o3/paiement", ['decision' => 'accept'], "/admin/commandes/$o3");
check('Admin ne peut pas valider un paiement non déclaré', Database::value('SELECT payment_status FROM orders WHERE id = :id', ['id' => $o3]) === 'unpaid');
$ref = 'TX' . strtoupper($run) . '01';
$c2->post("/compte/commandes/$o3/paiement", ['transaction_ref' => $ref, 'payer_phone' => '36000000', 'proof' => new CURLFile($jpeg, 'image/jpeg', 'recu.jpg')], "/compte/commandes/$o3", true);
check('Paiement déclaré → en vérification', Database::value('SELECT payment_status FROM orders WHERE id = :id', ['id' => $o3]) === 'pending_verification');
$payId = (int) Database::value('SELECT id FROM payments WHERE order_id = :id ORDER BY id DESC LIMIT 1', ['id' => $o3]);
$proof = (string) Database::value('SELECT proof_path FROM payments WHERE id = :id', ['id' => $payId]);
check('Justificatif stocké hors du dossier public', $proof !== '' && is_file(BASE_PATH . '/storage/private/' . $proof) && !is_file(BASE_PATH . '/public/uploads/' . $proof));
check('Justificatif lisible par son client', $c2->get("/media/justificatif/$payId")['status'] === 200);
check('Justificatif lisible par l\'admin', $admin->get("/media/justificatif/$payId")['status'] === 200);
check('Justificatif interdit à un autre client (403)', $c1->get("/media/justificatif/$payId")['status'] === 403);
check('Justificatif interdit au visiteur', $guest->get("/media/justificatif/$payId")['status'] !== 200);
check('Admin voit le paiement à vérifier', str_contains($admin->get("/admin/commandes/$o3")['body'], $ref));
$admin->post("/admin/commandes/$o3/paiement", ['decision' => 'reject', 'note' => 'Introuvable'], "/admin/commandes/$o3");
check('Refus → paiement en échec, client peut redéclarer', Database::value('SELECT payment_status FROM orders WHERE id = :id', ['id' => $o3]) === 'failed');
// Réutiliser la même référence sur une autre commande doit être impossible (après redéclaration)
$c2->post("/compte/commandes/$o3/paiement", ['transaction_ref' => $ref . 'B', 'payer_phone' => '36000000'], "/compte/commandes/$o3");
$admin->post("/admin/commandes/$o3/paiement", ['decision' => 'accept'], "/admin/commandes/$o3");
check('Paiement vérifié → commande payée', Database::value('SELECT payment_status FROM orders WHERE id = :id', ['id' => $o3]) === 'paid');
$c2->post("/compte/commandes/$o3/paiement", ['transaction_ref' => 'AUTRE', 'payer_phone' => '36000000'], "/compte/commandes/$o3");
check('Plus de déclaration possible une fois payé', (int) Database::value('SELECT COUNT(*) FROM payments WHERE order_id = :id', ['id' => $o3]) === 2);

// ================================================================== 11. Favoris, notifications, contact, recherche
section('Favoris, notifications, contact, recherche');
$c1->post('/favoris/basculer', ['product_id' => $pid], "/produit/$pid");
check('Ajout aux favoris', (int) Database::value('SELECT COUNT(*) FROM favorites WHERE user_id = :u', ['u' => $c1Id]) === 1);
check('Page favoris 200', $c1->get('/compte/favoris')['status'] === 200 && str_contains($c1->last['body'], "Collier test $run"));
$c1->post('/favoris/basculer', ['product_id' => $pid], "/produit/$pid");
check('Retrait des favoris', (int) Database::value('SELECT COUNT(*) FROM favorites WHERE user_id = :u', ['u' => $c1Id]) === 0);
foreach (['/compte', '/compte/commandes', '/compte/profil', '/notifications'] as $p) {
    $r = $c1->get($p);
    check("Client GET $p : 200 sans erreur", $r['status'] === 200 && noPhpErrors($r['body']));
}
$c1->post('/notifications/lues', [], '/notifications');
check('Notifications marquées comme lues', (int) Database::value('SELECT COUNT(*) FROM notifications WHERE user_id = :u AND read_at IS NULL', ['u' => $c1Id]) === 0);
$subject = "Question test $run";
$guest->post('/contact', ['name' => 'Visiteur', 'email' => "contact.$run@example.test", 'subject' => $subject, 'message' => 'Bonjour, livrez-vous à Zouérate ?', 'website' => ''], '/contact');
check('Message de contact enregistré', (int) Database::value('SELECT COUNT(*) FROM contact_messages WHERE subject = :s', ['s' => $subject]) === 1);
$guest->post('/contact', ['name' => 'Robot', 'email' => "bot.$run@example.test", 'subject' => "Spam $run", 'message' => 'Achetez maintenant pas cher', 'website' => 'http://spam.test'], '/contact');
check('Robot (champ piège rempli) ignoré', (int) Database::value('SELECT COUNT(*) FROM contact_messages WHERE subject = :s', ['s' => "Spam $run"]) === 0);
$r = $guest->get('/catalogue?q=' . rawurlencode("' OR 1=1 -- \"><script>x</script>"));
check('Recherche avec injection SQL/XSS : 200, échappée', $r['status'] === 200 && noPhpErrors($r['body']) && !str_contains($r['body'], '<script>x</script>'));
check('Identifiant non numérique → 404', $guest->get('/produit/abc')['status'] === 404);
check('Tri inconnu ignoré sans erreur', $guest->get('/catalogue?tri=DROP%20TABLE')['status'] === 200);

// ================================================================== 12. Mot de passe oublié
section('Réinitialisation du mot de passe');
$mailLog = BASE_PATH . '/storage/logs/mail.log';
$sizeBefore = is_file($mailLog) ? filesize($mailLog) : 0;
$anon = new Browser($BASE);
$r = $anon->post('/mot-de-passe-oublie', ['email' => $c1Email], '/mot-de-passe-oublie');
$anon2 = new Browser($BASE);
$r2 = $anon2->post('/mot-de-passe-oublie', ['email' => "inexistant.$run@example.test"], '/mot-de-passe-oublie');
check('Même réponse pour un e-mail inconnu (pas d\'énumération)', $r['location'] === $r2['location'] && $anon->follow() !== '' && str_contains($anon2->follow(), 'Si un compte'), (string) $r2['location']);
clearstatcache();
$newMail = (string) file_get_contents($mailLog, false, null, $sizeBefore);
preg_match('#/reinitialiser/([a-f0-9]{64})#', $newMail, $m);
$resetToken = $m[1] ?? '';
check('Lien de réinitialisation envoyé (journal mail)', $resetToken !== '');
check('Jeton stocké haché en base (jamais en clair)', !Database::value('SELECT id FROM password_resets WHERE token_hash = :t', ['t' => $resetToken]) && (bool) Database::value('SELECT id FROM password_resets WHERE token_hash = :t', ['t' => hash('sha256', $resetToken)]));
$newPw = 'Nouveau' . random_int(1000, 9999) . 'y';
$anon->post("/reinitialiser/$resetToken", ['password' => $newPw, 'password_confirmation' => $newPw], "/reinitialiser/$resetToken");
$fresh = new Browser($BASE);
check('Connexion avec le nouveau mot de passe', redirectsTo($fresh->login($c1Email, $newPw), '/compte'));
check('Ancien mot de passe refusé', !redirectsTo((new Browser($BASE))->login($c1Email, $pw), '/compte'));
check('Lien déjà utilisé refusé', redirectsTo($anon->get("/reinitialiser/$resetToken"), '/mot-de-passe-oublie'));
check('Ancienne session du client invalidée après changement', redirectsTo($c1->get('/compte'), '/connexion'));

// ================================================================== 12 bis. Formulaires de gestion
section('Formulaires de gestion (vendeur, client, administration)');
$c1Fresh = $fresh;
// --- Vendeur : modification de produit, photos, boutique, suppression
$prod = static fn (array $over = []) => $over + [
    'name' => "Collier test $run", 'description' => 'Collier en argent, fermoir traditionnel, longueur 45 cm.', 'price' => '2 800', 'stock' => '4',
    'category_id' => (string) Database::value('SELECT category_id FROM products WHERE id = :id', ['id' => $pid]), 'status' => 'active',
];
$r = $v1->post("/vendeur/produits/$pid", $prod(), "/vendeur/produits/$pid/modifier");
check('Vendeur modifie son produit (prix « 2 800 » accepté)', (float) Database::value('SELECT price FROM products WHERE id = :id', ['id' => $pid]) === 2800.0);
$r = $v1->post("/vendeur/produits/$pid", $prod(['stock' => '-1']), "/vendeur/produits/$pid/modifier");
check('Stock négatif refusé proprement (pas d\'erreur 500)', $r['status'] !== 500 && redirectsTo($r, "/vendeur/produits/$pid/modifier") && (int) Database::value('SELECT stock FROM products WHERE id = :id', ['id' => $pid]) === 4, (string) $r['status']);
$r = $v1->post("/vendeur/produits/$pid", $prod(['images[0]' => new CURLFile($jpeg, 'image/jpeg', 'deux.jpg')]), "/vendeur/produits/$pid/modifier", true);
check('Ajout d\'une 2e photo', (int) Database::value('SELECT COUNT(*) FROM product_images WHERE product_id = :id', ['id' => $pid]) === 2);
$firstImg = (int) Database::value('SELECT id FROM product_images WHERE product_id = :id ORDER BY id LIMIT 1', ['id' => $pid]);
$v1->post("/vendeur/produits/$pid/images/$firstImg/supprimer", [], "/vendeur/produits/$pid/modifier");
check('Suppression d\'une photo', (int) Database::value('SELECT COUNT(*) FROM product_images WHERE product_id = :id', ['id' => $pid]) === 1);
$lastImg = (int) Database::value('SELECT id FROM product_images WHERE product_id = :id', ['id' => $pid]);
$v1->post("/vendeur/produits/$pid/images/$lastImg/supprimer", [], "/vendeur/produits/$pid/modifier");
check('Dernière photo impossible à supprimer', (int) Database::value('SELECT COUNT(*) FROM product_images WHERE product_id = :id', ['id' => $pid]) === 1);
$otherImg = (int) Database::value('SELECT i.id FROM product_images i JOIN products p ON p.id = i.product_id WHERE p.vendor_id <> :v LIMIT 1', ['v' => $v1Id]);
$otherPid = (int) Database::value('SELECT product_id FROM product_images WHERE id = :id', ['id' => $otherImg]);
$v1->post("/vendeur/produits/$otherPid/images/$otherImg/supprimer", [], '/vendeur/produits');
check('Photo du produit d\'un autre vendeur intouchable', (bool) Database::value('SELECT id FROM product_images WHERE id = :id', ['id' => $otherImg]));
$desc = 'Atelier familial d\'orfèvrerie à Atar, bijoux en argent martelé et gravé.';
$v1->post('/vendeur/boutique', ['name' => 'Mariem Test', 'shop_name' => "Atelier test $run", 'phone' => '22334455', 'city' => 'Atar', 'description' => $desc], '/vendeur/boutique');
check('Profil de boutique mis à jour', Database::value('SELECT description FROM vendor_profiles WHERE user_id = :id', ['id' => $v1Id]) === $desc);
check('Vitrine publique affiche la nouvelle présentation', str_contains($guest->get("/boutique/$v1Id")['body'], 'orfèvrerie'));
$v1->post('/vendeur/produits', $prodData("Jetable $run", new CURLFile($jpeg, 'image/jpeg', 'j.jpg')), '/vendeur/produits/nouveau', true);
$tmpPid = (int) Database::value('SELECT id FROM products WHERE name = :n', ['n' => "Jetable $run"]);
$v1->post("/vendeur/produits/$tmpPid/supprimer", [], '/vendeur/produits');
check('Produit jamais commandé : réellement supprimé', $tmpPid > 0 && !Database::value('SELECT id FROM products WHERE id = :id', ['id' => $tmpPid]));

// --- Client : profil, adresses, notifications
$c1Fresh->post('/compte/profil', ['name' => 'Aïcha Mint Test', 'email' => $c1Email, 'phone' => '46 11 22 33'], '/compte/profil');
check('Client modifie ses informations', Database::value('SELECT name FROM users WHERE id = :id', ['id' => $c1Id]) === 'Aïcha Mint Test');
$c1Fresh->post('/compte/profil', ['name' => 'Aïcha', 'email' => $ADMIN_EMAIL, 'phone' => '46112233'], '/compte/profil');
check('E-mail déjà pris refusé', Database::value('SELECT email FROM users WHERE id = :id', ['id' => $c1Id]) === $c1Email);
$c1Fresh->post('/compte/adresses', ['full_name' => 'Aïcha', 'phone' => '46112233', 'city' => 'Rosso', 'address' => 'Quartier Satara, près de l\'école', 'is_default' => '1'], '/compte/profil');
$addrId = (int) Database::value('SELECT id FROM addresses WHERE user_id = :u AND city = :c', ['u' => $c1Id, 'c' => 'Rosso']);
check('Adresse ajoutée et devenue par défaut', $addrId > 0 && (int) Database::value('SELECT COUNT(*) FROM addresses WHERE user_id = :u AND is_default = 1', ['u' => $c1Id]) === 1);
$c2bis = new Browser($BASE);
$c2bis->post('/inscription', ['name' => 'Client Trois', 'email' => "client3.$run@example.test", 'phone' => $phoneN(), 'password' => $pw, 'password_confirmation' => $pw, 'accept_terms' => '1'], '/inscription');
check('Autre client → supprimer l\'adresse d\'autrui : 404', $c2bis->post("/compte/adresses/$addrId/supprimer", [], '/compte/profil')['status'] === 404);
$c1Fresh->post("/compte/adresses/$addrId/supprimer", [], '/compte/profil');
check('Client supprime sa propre adresse', !Database::value('SELECT id FROM addresses WHERE id = :id', ['id' => $addrId]));
$notif = (int) Database::value('SELECT id FROM notifications WHERE user_id = :u ORDER BY id DESC LIMIT 1', ['u' => $c1Id]);
check('Autre client → ouvrir la notification d\'autrui : 404', $c2bis->get("/notifications/$notif")['status'] === 404);
$r = $c1Fresh->get("/notifications/$notif");
check('Ouvrir sa notification redirige vers un lien interne', in_array($r['status'], [302, 303], true) && str_starts_with((string) parse_url((string) $r['location'], PHP_URL_PATH), (string) parse_url($BASE, PHP_URL_PATH) . '/'));

// --- Administration : produits, catégories, offres, contenu, vendeurs, administrateurs, messages
$otherVendor = (int) Database::value("SELECT id FROM users WHERE role = 'vendor' AND status = 'active' AND id <> :v ORDER BY id LIMIT 1", ['v' => $v1Id]);
$admin->post("/admin/produits/$pid", $prod(['vendor_id' => (string) $otherVendor]), "/admin/produits/$pid/modifier");
check('Admin réattribue un produit à une autre boutique', (int) Database::value('SELECT vendor_id FROM products WHERE id = :id', ['id' => $pid]) === $otherVendor);
check('Nouvelle boutique notifiée du rattachement', (int) Database::value("SELECT COUNT(*) FROM notifications WHERE user_id = :u AND type = 'product.assigned'", ['u' => $otherVendor]) >= 1);
$admin->post("/admin/produits/$pid", $prod(['vendor_id' => (string) $v1Id]), "/admin/produits/$pid/modifier");
$admin->post("/admin/categories/$catId", ['name' => "Catégorie renommée $run", 'description' => 'Test', 'position' => '60', 'is_active' => '1'], '/admin/categories');
check('Catégorie renommée (slug mis à jour)', Database::value('SELECT slug FROM categories WHERE id = :id', ['id' => $catId]) === slugify("Catégorie renommée $run"));
$usedCat = (int) Database::value('SELECT category_id FROM products WHERE category_id IS NOT NULL LIMIT 1');
$admin->post("/admin/categories/$usedCat/supprimer", [], '/admin/categories');
check('Catégorie utilisée non supprimable', (bool) Database::value('SELECT id FROM categories WHERE id = :id', ['id' => $usedCat]));
$admin->post("/admin/categories/$catId/supprimer", [], '/admin/categories');
check('Catégorie vide supprimée', !Database::value('SELECT id FROM categories WHERE id = :id', ['id' => $catId]));

$pCat = (int) Database::value('SELECT category_id FROM products WHERE id = :id', ['id' => $pid]);
$admin->post('/admin/offres', ['title' => "Promo test $run", 'description' => '', 'scope' => 'category', 'discount_percent' => '10', 'category_id' => (string) $pCat, 'product_id' => '', 'starts_at' => '', 'ends_at' => '', 'is_active' => '1'], '/admin/offres');
$promoId = (int) Database::value('SELECT id FROM promotions WHERE title = :t', ['t' => "Promo test $run"]);
check('Offre −10 % sur une catégorie créée', $promoId > 0);
$page = $guest->get("/produit/$pid")['body'];
check('Remise affichée sur la fiche produit (2 520 MRU)', str_contains($page, '2' . "\u{202F}" . '520') && str_contains($page, '−10'));
check('Remise visible dans les offres', str_contains($guest->get('/offres')['body'], "Promo test $run"));
$admin->post('/admin/offres', ['title' => "Invalide $run", 'scope' => 'product', 'discount_percent' => '95', 'product_id' => '', 'starts_at' => '2027-01-10', 'ends_at' => '2027-01-01'], '/admin/offres');
check('Offre invalide refusée (remise > 90 %, produit manquant, dates inversées)', !Database::value('SELECT id FROM promotions WHERE title = :t', ['t' => "Invalide $run"]));
$admin->post("/admin/offres/$promoId", ['title' => "Promo test $run", 'scope' => 'category', 'discount_percent' => '10', 'category_id' => (string) $pCat], '/admin/offres');
check('Offre désactivée → plus de remise', !str_contains($guest->get("/produit/$pid")['body'], '−10'));
$admin->post("/admin/offres/$promoId/supprimer", [], '/admin/offres');
check('Offre supprimée', !Database::value('SELECT id FROM promotions WHERE id = :id', ['id' => $promoId]));

$settings = ['site_tagline' => 'Artisanat de Mauritanie', 'home_intro' => "Intro test $run", 'contact_email' => 'contact@example.test', 'contact_phone' => '22000000'];
$admin->post('/admin/contenu/reglages', $settings + ['shipping_fee' => '-50'], '/admin/contenu');
check('Frais de livraison négatifs refusés', (float) Database::value("SELECT value FROM settings WHERE `key` = 'shipping_fee'") >= 0);
$admin->post('/admin/contenu/reglages', $settings + ['shipping_fee' => '300'], '/admin/contenu');
check('Réglages enregistrés et affichés sur l\'accueil', str_contains($guest->get('/')['body'], "Intro test $run"));
$c1Fresh->post('/panier/ajouter', ['product_id' => $pid, 'quantity' => '1'], '/panier');
check('Frais de livraison ajoutés au total du panier', str_contains($c1Fresh->get('/panier')['body'], '3' . "\u{202F}" . '100'));
$c1Fresh->post('/panier/retirer', ['product_id' => $pid], '/panier');
$admin->post('/admin/contenu/reglages', $settings + ['shipping_fee' => '0'], '/admin/contenu');

$admin->post('/admin/contenu/diapositives', ['title' => "Diapo $run", 'subtitle' => '', 'link_url' => '/catalogue', 'position' => '9', 'is_active' => '1', 'image' => new CURLFile($jpeg, 'image/jpeg', 'slide.jpg')], '/admin/contenu', true);
$slideId = (int) Database::value('SELECT id FROM home_slides WHERE title = :t', ['t' => "Diapo $run"]);
check('Diapositive ajoutée et visible', $slideId > 0 && str_contains($guest->get('/')['body'], "Diapo $run"));
$admin->post("/admin/contenu/diapositives/$slideId", ['title' => "Diapo $run", 'link_url' => '//externe.test', 'position' => '9', 'is_active' => '1'], '/admin/contenu');
check('Lien externe refusé dans une diapositive', Database::value('SELECT link_url FROM home_slides WHERE id = :id', ['id' => $slideId]) === '/catalogue');
$admin->post("/admin/contenu/diapositives/$slideId/supprimer", [], '/admin/contenu');
check('Diapositive supprimée', !Database::value('SELECT id FROM home_slides WHERE id = :id', ['id' => $slideId]));

$nv = "vendeur2.$run@example.test";
$restricted = (int) Database::value('SELECT id FROM categories WHERE is_active = 1 ORDER BY id DESC LIMIT 1');
$admin->post('/admin/vendeurs', ['name' => 'Sidi Test', 'shop_name' => "Cuirs test $run", 'email' => $nv, 'phone' => '36554433', 'nni' => '', 'city' => 'Kiffa', 'description' => '', 'password' => $pw, 'password_confirmation' => $pw, 'categories[0]' => (string) $restricted], '/admin/vendeurs/nouveau');
$nvId = (int) Database::value('SELECT id FROM users WHERE email = :e', ['e' => $nv]);
check('Boutique créée par l\'admin, active immédiatement', $nvId > 0 && Database::value('SELECT status FROM users WHERE id = :id', ['id' => $nvId]) === 'active');
check('Catégorie autorisée enregistrée', (int) Database::value('SELECT COUNT(*) FROM vendor_categories WHERE vendor_id = :v', ['v' => $nvId]) === 1);
$v2 = new Browser($BASE);
$v2->login($nv, $pw);
$forbiddenCat = (int) Database::value('SELECT id FROM categories WHERE is_active = 1 AND id <> :c ORDER BY id LIMIT 1', ['c' => $restricted]);
$v2->post('/vendeur/produits', ['name' => "Hors catégorie $run", 'description' => 'Sac en cuir tanné à la main.', 'price' => '900', 'stock' => '2', 'category_id' => (string) $forbiddenCat, 'status' => 'active', 'images[0]' => new CURLFile($jpeg, 'image/jpeg', 's.jpg')], '/vendeur/produits/nouveau', true);
check('Vendeur limité : catégorie non autorisée refusée', !Database::value('SELECT id FROM products WHERE name = :n', ['n' => "Hors catégorie $run"]));
check('Formulaire vendeur ne propose que la catégorie autorisée', substr_count($v2->get('/vendeur/produits/nouveau')['body'], '<option value="') === 2);
$admin->post("/admin/vendeurs/$nvId", ['name' => 'Sidi Test', 'shop_name' => "Cuirs test $run", 'email' => $nv, 'phone' => '36554433', 'nni' => '', 'city' => 'Kiffa', 'description' => '', 'is_featured' => '1'], "/admin/vendeurs/$nvId/modifier");
check('Admin modifie la boutique (mise en avant, catégories libérées)', (int) Database::value('SELECT is_featured FROM vendor_profiles WHERE user_id = :v', ['v' => $nvId]) === 1 && (int) Database::value('SELECT COUNT(*) FROM vendor_categories WHERE vendor_id = :v', ['v' => $nvId]) === 0);

$na = "admin2.$run@example.test";
$admin->post('/admin/administrateurs', ['name' => 'Admin Deux', 'email' => $na, 'password' => $pw, 'password_confirmation' => $pw, 'current_password' => 'faux-mot-de-passe'], '/admin/administrateurs');
check('Création d\'admin refusée sans le bon mot de passe actuel', !Database::value('SELECT id FROM users WHERE email = :e', ['e' => $na]));
$admin->post('/admin/administrateurs', ['name' => 'Admin Deux', 'email' => $na, 'password' => $pw, 'password_confirmation' => $pw, 'current_password' => $ADMIN_PASSWORD], '/admin/administrateurs');
check('Création d\'admin acceptée avec confirmation', Database::value('SELECT role FROM users WHERE email = :e', ['e' => $na]) === 'admin');

$msgId = (int) Database::value('SELECT id FROM contact_messages WHERE subject = :s', ['s' => $subject]);
$admin->post("/admin/messages/$msgId/traite", [], '/admin/messages');
check('Message marqué comme traité', Database::value('SELECT handled_at FROM contact_messages WHERE id = :id', ['id' => $msgId]) !== null);
foreach (['/admin/journal?action=order', '/admin/journal?page=2', '/admin/clients?q=Test', '/admin/vendeurs?statut=pending', '/admin/commandes?statut=delivered&paiement=paid', '/admin/produits?statut=rupture&q=collier', '/vendeur/produits?statut=archived'] as $p) {
    $b = str_starts_with($p, '/vendeur') ? $v1 : $admin;
    $r = $b->get($p);
    check("Filtre $p : 200 sans erreur", $r['status'] === 200 && noPhpErrors($r['body']), (string) $r['status']);
}
$v1->post("/vendeur/produits/$pid/supprimer", [], '/vendeur/produits');
check('Produit déjà commandé : archivé et non supprimé', Database::value('SELECT status FROM products WHERE id = :id', ['id' => $pid]) === 'archived');
check('Produit archivé invisible publiquement', $guest->get("/produit/$pid")['status'] === 404);
check('Commande passée conserve la ligne de l\'article archivé', (int) Database::value('SELECT COUNT(*) FROM order_items WHERE product_id = :p', ['p' => $pid]) >= 1);

// ================================================================== 13. Suspension et déconnexion
section('Suspension de compte et déconnexion');
$admin->post("/admin/utilisateurs/$c2Id/statut", ['status' => 'suspended'], '/admin/clients');
check('Client suspendu : session active coupée', redirectsTo($c2->get('/compte'), '/connexion'));
check('Client suspendu : connexion refusée', !redirectsTo((new Browser($BASE))->login($c2Email, $pw), '/compte'));
$adminId = (int) Database::value('SELECT id FROM users WHERE email = :e', ['e' => $ADMIN_EMAIL]);
$admin->post("/admin/utilisateurs/$adminId/statut", ['status' => 'suspended'], '/admin/administrateurs');
check('Un admin ne peut pas se suspendre lui-même', Database::value('SELECT status FROM users WHERE id = :id', ['id' => $adminId]) === 'active');
$legacySuspended = (int) Database::value("SELECT id FROM users WHERE email LIKE '%@import.invalid' LIMIT 1");
if ($legacySuspended) {
    $admin->post("/admin/utilisateurs/$legacySuspended/statut", ['status' => 'active'], '/admin/vendeurs');
    check('Compte importé à e-mail provisoire non réactivable', Database::value('SELECT status FROM users WHERE id = :id', ['id' => $legacySuspended]) === 'suspended');
}
check('Journal d\'activité alimenté', (int) Database::value("SELECT COUNT(*) FROM activity_logs WHERE action IN ('vendor.approved','user.suspended')") >= 2);
$r = $admin->get('/deconnexion');
check('Déconnexion en GET refusée (POST + CSRF uniquement)', in_array($r['status'], [404, 405], true), (string) $r['status']);
$admin->post('/deconnexion', [], '/admin');
check('Déconnexion en POST', redirectsTo($admin->get('/admin'), '/connexion'));

// ------------------------------------------------------------------ nettoyage des fichiers temporaires locaux
array_map('unlink', glob("$tmp/*") ?: []);
rmdir($tmp);

$pass = count(array_filter($results, static fn ($r) => $r[2]));
$fail = count($results) - $pass;
echo PHP_EOL, "Total : ", count($results), " vérifications — $pass réussies, $fail en échec.", PHP_EOL;
file_put_contents(BASE_PATH . '/storage/logs/http-tests-' . date('Ymd-His') . '.json', json_encode($results, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
exit($fail === 0 ? 0 : 1);
