<?php /** @var array $vendors */ ?>
<div class="container page-head">
    <h1>Nos artisans</h1>
    <p>Chaque boutique est vérifiée par notre équipe avant de pouvoir vendre. Découvrez qui fabrique les pièces du catalogue.</p>
</div>
<div class="container section-tight">
    <?php if ($vendors): ?>
        <div class="artisan-grid">
            <?php foreach ($vendors as $v): ?>
                <a class="artisan-card" href="<?= e(url('/boutique/' . (int) $v['id'])) ?>">
                    <div class="arch"><img src="<?= e(upload_url($v['avatar_path'])) ?>" alt="" loading="lazy" width="300" height="400"></div>
                    <div>
                        <h2 class="h3"><?= e($v['shop_name']) ?></h2>
                        <p><?= (int) $v['product_count'] ?> pièce<?= (int) $v['product_count'] > 1 ? 's' : '' ?> en vente<?= $v['city'] ? ', ' . e($v['city']) : '' ?></p>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="empty"><?= icon('store') ?><h2>Aucune boutique pour l'instant</h2><p>Vous êtes artisan ? Proposez vos créations.</p><a class="btn" href="<?= e(url('/devenir-vendeur')) ?>">Ouvrir une boutique</a></div>
    <?php endif; ?>
</div>
