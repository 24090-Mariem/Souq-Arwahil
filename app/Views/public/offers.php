<?php /** @var array $promotions @var array $discounted @var array $favoriteIds */ ?>
<div class="container page-head">
    <h1>Offres en cours</h1>
    <p>Les remises s'appliquent automatiquement dans le panier pendant la période indiquée.</p>
</div>
<div class="container">
    <?php if ($promotions): ?>
        <div class="promo-grid">
            <?php foreach ($promotions as $pr):
                $href = match ($pr['scope']) {
                    'category' => $pr['category_slug'] ? url('/categorie/' . $pr['category_slug']) : url('/catalogue'),
                    'product' => $pr['product_id'] ? url('/produit/' . (int) $pr['product_id']) : url('/catalogue'),
                    default => url('/catalogue'),
                }; ?>
                <a class="promo-card" href="<?= e($href) ?>">
                    <?php if ($pr['image_path']): ?><img src="<?= e(upload_url($pr['image_path'])) ?>" alt="" loading="lazy"><?php endif; ?>
                    <?php if ($pr['discount_percent']): ?><span class="promo-pct">−<?= (int) $pr['discount_percent'] ?> %</span><?php endif; ?>
                    <h2 class="h3"><?= e($pr['title']) ?></h2>
                    <p>
                        <?= e(match ($pr['scope']) {
                            'all' => 'Sur tout le catalogue',
                            'category' => 'Catégorie ' . ($pr['category_name'] ?? ''),
                            'product' => $pr['product_name'] ?? 'Produit sélectionné',
                            default => $pr['description'] ?? '',
                        }) ?>
                        <?php if ($pr['ends_at']): ?> — jusqu'au <?= e(date_fr($pr['ends_at'])) ?><?php endif; ?>
                    </p>
                </a>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="empty"><?= icon('tag') ?><h2>Aucune offre en ce moment</h2><p>Revenez bientôt, ou parcourez le catalogue complet.</p><a class="btn btn-secondary" href="<?= e(url('/catalogue')) ?>">Voir le catalogue</a></div>
    <?php endif; ?>
</div>
<?php if ($discounted): ?>
<section class="section" aria-labelledby="disc-title">
    <div class="container">
        <div class="section-head"><h2 id="disc-title">Produits en promotion</h2></div>
        <div class="product-grid">
            <?php foreach ($discounted as $p): ?>
                <?= partial('product-card', ['p' => $p, 'favoriteIds' => $favoriteIds]) ?>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php else: ?>
<div class="section-tight"></div>
<?php endif; ?>
