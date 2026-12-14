<?php /** @var array $vendor @var array $result @var array $favoriteIds */ ?>
<div class="container">
    <nav aria-label="Fil d'Ariane" class="page-head">
        <ol class="breadcrumb">
            <li><a href="<?= e(url('/')) ?>">Accueil</a></li>
            <li><a href="<?= e(url('/artisans')) ?>">Artisans</a></li>
            <li aria-current="page"><?= e($vendor['shop_name']) ?></li>
        </ol>
    </nav>
    <header class="shop-hero">
        <img class="avatar-lg" src="<?= e(upload_url($vendor['avatar_path'])) ?>" alt="Portrait de la boutique <?= e($vendor['shop_name']) ?>" width="112" height="140">
        <div>
            <h1><?= e($vendor['shop_name']) ?></h1>
            <?php if ($vendor['description']): ?><p><?= e($vendor['description']) ?></p><?php endif; ?>
            <p class="meta-line">
                <?php if ($vendor['city']): ?><span><?= icon('map-pin', 'icon-sm') ?><?= e($vendor['city']) ?></span><?php endif; ?>
                <span><?= icon('shield', 'icon-sm') ?>Boutique vérifiée</span>
                <span><?= icon('package', 'icon-sm') ?><?= (int) $result['total'] ?> pièce<?= $result['total'] > 1 ? 's' : '' ?> en vente</span>
            </p>
        </div>
    </header>
    <div class="section-tight">
        <?php if ($result['items']): ?>
            <div class="product-grid">
                <?php foreach ($result['items'] as $p): ?>
                    <?= partial('product-card', ['p' => $p, 'favoriteIds' => $favoriteIds]) ?>
                <?php endforeach; ?>
            </div>
            <?= partial('pagination', ['page' => $result['page'], 'pages' => $result['pages'], 'path' => '/boutique/' . (int) $vendor['id']]) ?>
        <?php else: ?>
            <div class="empty"><?= icon('package') ?><h2>Aucune pièce en vente</h2><p>Cette boutique n'a pas encore publié de produit.</p></div>
        <?php endif; ?>
    </div>
</div>
