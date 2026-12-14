<?php
use App\Core\Auth;
use App\Core\Database;
use App\Services\Notifier;

$me = Auth::user();
$role = $me['role'];
$unread = Notifier::unreadCount((int) $me['id']);
$roleLabel = ['client' => 'Espace client', 'vendor' => 'Espace vendeur', 'admin' => 'Administration'][$role];

$menus = match ($role) {
    'client' => [
        'Mon compte' => [
            ['/compte', 'home', 'Tableau de bord', null, true],
            ['/compte/commandes', 'receipt', 'Mes commandes', null],
            ['/compte/favoris', 'heart', 'Mes favoris', null],
            ['/notifications', 'bell', 'Notifications', $unread],
            ['/compte/profil', 'settings', 'Mes informations', null],
        ],
        'Boutique' => [
            ['/catalogue', 'grid', 'Catalogue', null],
            ['/panier', 'cart', 'Panier', \App\Services\CartService::count() ?: null],
        ],
    ],
    'vendor' => [
        'Ma boutique' => [
            ['/vendeur', 'chart', 'Tableau de bord', null, true],
            ['/vendeur/produits', 'package', 'Mes produits', null],
            ['/vendeur/commandes', 'receipt', 'Commandes reçues', (int) Database::value(
                "SELECT COUNT(DISTINCT oi.order_id) FROM order_items oi JOIN orders o ON o.id = oi.order_id
                 WHERE oi.vendor_id = :v AND oi.vendor_status IN ('pending','preparing') AND o.status IN ('confirmed','processing')",
                ['v' => $me['id']]
            ) ?: null],
            ['/notifications', 'bell', 'Notifications', $unread],
            ['/vendeur/boutique', 'store', 'Profil de la boutique', null],
        ],
        'Public' => [
            ['/boutique/' . (int) $me['id'], 'external', 'Voir ma vitrine', null],
        ],
    ],
    'admin' => [
        'Pilotage' => [
            ['/admin', 'chart', 'Vue d\'ensemble', null, true],
            ['/admin/commandes', 'receipt', 'Commandes', (int) Database::value("SELECT COUNT(*) FROM orders WHERE status = 'pending' OR payment_status = 'pending_verification'") ?: null],
            ['/notifications', 'bell', 'Notifications', $unread],
        ],
        'Catalogue' => [
            ['/admin/produits', 'package', 'Produits', null],
            ['/admin/categories', 'layers', 'Catégories', null],
            ['/admin/offres', 'tag', 'Offres', null],
            ['/admin/contenu', 'image', 'Page d\'accueil', null],
        ],
        'Personnes' => [
            ['/admin/vendeurs', 'store', 'Vendeurs', (int) Database::value("SELECT COUNT(*) FROM users WHERE role = 'vendor' AND status = 'pending'") ?: null],
            ['/admin/clients', 'users', 'Clients', null],
            ['/admin/administrateurs', 'shield', 'Administrateurs', null],
            ['/admin/messages', 'message', 'Messages', (int) Database::value('SELECT COUNT(*) FROM contact_messages WHERE handled_at IS NULL') ?: null],
            ['/admin/journal', 'log', 'Journal d\'activité', null],
        ],
    ],
};
$current = \App\Core\Request::path();
?>
<!doctype html>
<html lang="fr">
<head>
    <?= partial('head', get_defined_vars()) ?>
    <meta name="robots" content="noindex">
</head>
<body>
<a class="skip-link" href="#contenu">Aller au contenu</a>
<?= partial('flash') ?>
<div class="dash">
    <aside class="dash-side" id="dash-side" aria-label="<?= e($roleLabel) ?>">
        <?= partial('brand') ?>
        <div class="dash-role">
            <?= e($roleLabel) ?>
            <strong><?= e($me['name']) ?></strong>
        </div>
        <nav class="dash-nav" aria-label="Navigation de l'espace">
            <?php foreach ($menus as $group => $links): ?>
                <p><?= e($group) ?></p>
                <ul>
                    <?php foreach ($links as $l):
                        $exact = $l[4] ?? false;
                        $active = $exact ? $current === $l[0] : ($current === $l[0] || str_starts_with($current, $l[0] . '/')); ?>
                        <li><a href="<?= e(url($l[0])) ?>" <?= $active ? 'aria-current="page"' : '' ?>><?= icon($l[1]) ?><?= e($l[2]) ?><?php if ($l[3]): ?><span class="pill"><?= (int) $l[3] ?></span><?php endif; ?></a></li>
                    <?php endforeach; ?>
                </ul>
            <?php endforeach; ?>
        </nav>
        <div class="dash-side-foot">
            <a href="<?= e(url('/')) ?>"><?= icon('home') ?>Retour au site</a>
            <form method="post" action="<?= e(url('/deconnexion')) ?>">
                <?= csrf_field() ?>
                <button type="submit"><?= icon('logout') ?>Se déconnecter</button>
            </form>
        </div>
    </aside>
    <div class="dash-main">
        <div class="dash-top">
            <button class="btn btn-ghost btn-icon" type="button" data-toggle="dash-side" aria-controls="dash-side" aria-expanded="false" aria-label="Ouvrir le menu"><?= icon('menu') ?></button>
            <?= partial('brand') ?>
        </div>
        <main class="dash-content" id="contenu" tabindex="-1">
            <?= $content ?>
        </main>
    </div>
</div>
</body>
</html>
