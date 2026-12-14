<?php /** @var array $items */ $ids = array_map('intval', array_column($items, 'id')); ?>
<div class="dash-head"><div><h1>Mes favoris</h1><p>Les pièces que vous avez gardées de côté.</p></div></div>
<?php if ($items): ?>
    <div class="product-grid">
        <?php foreach ($items as $p): ?>
            <?php if ($p['status'] !== 'active' || $p['vendor_status'] !== 'active') { $p['stock'] = 0; } ?>
            <?= partial('product-card', ['p' => $p, 'favoriteIds' => $ids]) ?>
        <?php endforeach; ?>
    </div>
<?php else: ?>
    <div class="empty"><?= icon('heart') ?><h2>Aucun favori</h2><p>Touchez le cœur sur une fiche produit pour la retrouver ici.</p><a class="btn" href="<?= e(url('/catalogue')) ?>">Parcourir le catalogue</a></div>
<?php endif; ?>
