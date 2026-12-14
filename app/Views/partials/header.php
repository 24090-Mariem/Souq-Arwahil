<?php
use App\Core\Auth;
use App\Services\CartService;
use App\Services\Notifier;

$user = Auth::user();
$cartCount = (!$user || $user['role'] === 'client') ? CartService::count() : 0;
$unread = $user ? Notifier::unreadCount((int) $user['id']) : 0;
$navCategories = array_slice(array_filter(\App\Models\Category::active(), static fn ($c) => (int) $c['product_count'] > 0), 0, 6);
$q = (string) ($_GET['q'] ?? '');
?>
<a class="skip-link" href="#contenu">Aller au contenu</a>
<header class="site-header">
    <div class="container header-bar">
        <?= partial('brand') ?>

        <form class="header-search" action="<?= e(url('/catalogue')) ?>" method="get" role="search">
            <label class="sr-only" for="q-top">Rechercher un produit</label>
            <?= icon('search') ?>
            <input class="input" id="q-top" type="search" name="q" value="<?= e($q) ?>" placeholder="Melhfa, deraa, bijoux en argent…" autocomplete="off">
        </form>

        <nav class="header-actions" aria-label="Compte et panier">
            <?php if ($user): ?>
                <a class="header-link" href="<?= e(url(Auth::homeFor($user['role']))) ?>">
                    <?= icon('user') ?><span class="label"><?= e($user['role'] === 'client' ? 'Mon espace' : ($user['role'] === 'vendor' ? 'Ma boutique' : 'Administration')) ?></span>
                </a>
                <a class="header-link" href="<?= e(url('/notifications')) ?>" aria-label="Notifications<?= $unread ? ' (' . $unread . ' non lues)' : '' ?>">
                    <?= icon('bell') ?><span class="count" data-count="<?= $unread ?>"><?= $unread ?: '' ?></span>
                </a>
            <?php else: ?>
                <a class="header-link" href="<?= e(url('/connexion')) ?>"><?= icon('user') ?><span class="label">Se connecter</span></a>
            <?php endif; ?>
            <?php if ($user && $user['role'] === 'client'): ?>
                <a class="header-link" href="<?= e(url('/compte/favoris')) ?>" aria-label="Mes favoris"><?= icon('heart') ?></a>
            <?php endif; ?>
            <?php if (!$user || $user['role'] === 'client'): ?>
                <a class="header-link" href="<?= e(url('/panier')) ?>" aria-label="Panier">
                    <?= icon('cart') ?><span class="count" data-cart-count data-count="<?= $cartCount ?>"><?= $cartCount ?: '' ?></span><span class="label">Panier</span>
                </a>
            <?php endif; ?>
            <button class="header-link menu-toggle" type="button" data-toggle="site-nav" aria-controls="site-nav" aria-expanded="false" aria-label="Menu">
                <?= icon('menu') ?>
            </button>
        </nav>
    </div>
    <div class="container">
        <form class="header-search mobile" action="<?= e(url('/catalogue')) ?>" method="get" role="search">
            <label class="sr-only" for="q-mobile">Rechercher un produit</label>
            <?= icon('search') ?>
            <input class="input" id="q-mobile" type="search" name="q" value="<?= e($q) ?>" placeholder="Rechercher un produit">
        </form>
    </div>
    <nav class="site-nav" id="site-nav" aria-label="Navigation principale">
        <div class="container">
            <ul>
                <li><a href="<?= e(url('/catalogue')) ?>" <?= is_active_path('/catalogue') ? 'aria-current="page"' : '' ?>>Tout le catalogue</a></li>
                <?php foreach ($navCategories as $c): ?>
                    <li><a href="<?= e(url('/categorie/' . $c['slug'])) ?>" <?= is_active_path('/categorie/' . $c['slug']) ? 'aria-current="page"' : '' ?>><?= e($c['name']) ?></a></li>
                <?php endforeach; ?>
                <li><a href="<?= e(url('/offres')) ?>" <?= is_active_path('/offres') ? 'aria-current="page"' : '' ?>>Offres</a></li>
                <li class="nav-sep"><a href="<?= e(url('/artisans')) ?>" <?= is_active_path('/artisans') ? 'aria-current="page"' : '' ?>>Nos artisans</a></li>
                <?php if (!$user): ?>
                    <li><a href="<?= e(url('/devenir-vendeur')) ?>">Vendre sur Souq Arwahil</a></li>
                <?php endif; ?>
            </ul>
        </div>
    </nav>
</header>
