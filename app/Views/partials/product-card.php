<?php
/** @var array $p @var array $favoriteIds */
use App\Core\Auth;

$favoriteIds = $favoriteIds ?? [];
$isFav = in_array((int) $p['id'], $favoriteIds, true);
$soldOut = (int) $p['stock'] <= 0;
$canBuy = !Auth::check() || Auth::is('client');
?>
<article class="product-card">
    <div class="product-media">
        <img src="<?= e(upload_url($p['image'] ?? null)) ?>" alt="<?= e($p['name']) ?>" loading="lazy" decoding="async" width="400" height="500">
        <?php if ($soldOut): ?>
            <span class="badge badge-soldout">Épuisé</span>
        <?php elseif (($p['discount_percent'] ?? 0) > 0): ?>
            <span class="badge badge-promo">−<?= (int) $p['discount_percent'] ?> %</span>
        <?php endif; ?>
    </div>
    <?php if (Auth::is('client')): ?>
        <form method="post" action="<?= e(url('/favoris/basculer')) ?>" data-ajax="favorite">
            <?= csrf_field() ?>
            <input type="hidden" name="product_id" value="<?= (int) $p['id'] ?>">
            <button class="fav-btn" type="submit" aria-pressed="<?= $isFav ? 'true' : 'false' ?>" aria-label="<?= $isFav ? 'Retirer des favoris' : 'Ajouter aux favoris' ?>"><?= icon('heart') ?></button>
        </form>
    <?php endif; ?>
    <div class="product-body">
        <?php if (!empty($p['shop_name'])): ?><span class="product-shop"><?= e($p['shop_name']) ?></span><?php endif; ?>
        <h3 class="product-title"><a href="<?= e(url('/produit/' . (int) $p['id'])) ?>"><?= e($p['name']) ?></a></h3>
        <div class="price">
            <strong><?= money($p['final_price'] ?? $p['price']) ?></strong>
            <?php if (($p['discount_percent'] ?? 0) > 0): ?><s><?= money($p['price']) ?></s><?php endif; ?>
        </div>
        <?php if ($canBuy && !$soldOut): ?>
            <form class="add-form" method="post" action="<?= e(url('/panier/ajouter')) ?>" data-ajax="cart">
                <?= csrf_field() ?>
                <input type="hidden" name="product_id" value="<?= (int) $p['id'] ?>">
                <input type="hidden" name="quantity" value="1">
                <button class="btn btn-secondary btn-sm btn-block" type="submit"><?= icon('cart', 'icon-sm') ?> Ajouter au panier</button>
            </form>
        <?php endif; ?>
    </div>
</article>
