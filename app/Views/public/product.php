<?php
/** @var array $product @var array $images @var array $similar @var array|null $vendor @var array $reviews @var ?float $rating @var bool $canReview @var bool $isFavorite */
use App\Core\Auth;

$stock = (int) $product['stock'];
$canBuy = !Auth::check() || Auth::is('client');
?>
<div class="container page-head">
    <nav aria-label="Fil d'Ariane">
        <ol class="breadcrumb">
            <li><a href="<?= e(url('/')) ?>">Accueil</a></li>
            <?php if ($product['category_slug']): ?><li><a href="<?= e(url('/categorie/' . $product['category_slug'])) ?>"><?= e($product['category_name']) ?></a></li><?php endif; ?>
            <li aria-current="page"><?= e($product['name']) ?></li>
        </ol>
    </nav>
</div>

<div class="container product-page">
    <div class="gallery<?= count($images) <= 1 ? ' single' : '' ?>">
        <div class="gallery-main">
            <img src="<?= e(upload_url($images[0]['path'] ?? null)) ?>" alt="<?= e($product['name']) ?>" width="800" height="1000" fetchpriority="high">
        </div>
        <?php if (count($images) > 1): ?>
            <div class="gallery-thumbs" aria-label="Autres photos">
                <?php foreach ($images as $i => $img): ?>
                    <button type="button" data-src="<?= e(upload_url($img['path'])) ?>" <?= $i === 0 ? 'aria-current="true"' : '' ?> aria-label="Photo <?= $i + 1 ?>">
                        <img src="<?= e(upload_url($img['path'])) ?>" alt="<?= e($product['name']) ?>, photo <?= $i + 1 ?>" loading="lazy" width="72" height="90">
                    </button>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <div class="buy-box">
        <div>
            <?php if ($vendor): ?><a class="product-shop" href="<?= e(url('/boutique/' . (int) $vendor['id'])) ?>"><?= e($vendor['shop_name']) ?></a><?php endif; ?>
            <h1><?= e($product['name']) ?></h1>
            <?php if ($rating): ?>
                <p class="small"><a href="#avis"><?= partial('stars', ['rating' => $rating]) ?> <?= count($reviews) ?> avis</a></p>
            <?php endif; ?>
        </div>
        <div class="price price-lg">
            <strong><?= money($product['final_price']) ?></strong>
            <?php if ($product['discount_percent'] > 0): ?>
                <s><?= money($product['price']) ?></s>
                <span class="badge badge-promo">−<?= (int) $product['discount_percent'] ?> %</span>
            <?php endif; ?>
        </div>
        <p class="stock-line">
            <span class="stock-dot<?= $stock <= 0 ? ' out' : ($stock <= 3 ? ' low' : '') ?>" aria-hidden="true"></span>
            <?= $stock <= 0 ? 'Épuisé pour le moment' : ($stock <= 3 ? 'Plus que ' . $stock . ' en stock' : 'En stock') ?>
        </p>

        <?php if ($canBuy && $stock > 0): ?>
            <form method="post" action="<?= e(url('/panier/ajouter')) ?>" data-ajax="cart" class="form-grid">
                <?= csrf_field() ?>
                <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
                <div class="buy-row">
                    <div>
                        <label class="sr-only" for="qty">Quantité</label>
                        <div class="qty">
                            <button type="button" data-step="-1" aria-label="Diminuer la quantité"><?= icon('minus', 'icon-sm') ?></button>
                            <input id="qty" name="quantity" type="number" min="1" max="<?= min($stock, 99) ?>" value="1" inputmode="numeric">
                            <button type="button" data-step="1" aria-label="Augmenter la quantité"><?= icon('plus', 'icon-sm') ?></button>
                        </div>
                    </div>
                    <button class="btn btn-lg" type="submit"><?= icon('cart', 'icon-sm') ?> Ajouter au panier</button>
                </div>
            </form>
        <?php elseif (!$canBuy): ?>
            <p class="alert alert-info"><?= icon('info') ?> L'achat est réservé aux comptes clients.</p>
        <?php endif; ?>

        <?php if (Auth::is('client')): ?>
            <form method="post" action="<?= e(url('/favoris/basculer')) ?>" data-ajax="favorite">
                <?= csrf_field() ?>
                <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
                <button class="btn btn-ghost" type="submit" aria-pressed="<?= $isFavorite ? 'true' : 'false' ?>"><?= icon('heart', 'icon-sm') ?> <?= $isFavorite ? 'Dans vos favoris' : 'Ajouter aux favoris' ?></button>
            </form>
        <?php endif; ?>

        <?php if ($product['description']): ?>
            <section>
                <h2 class="h4">Description</h2>
                <p class="desc"><?= e($product['description']) ?></p>
            </section>
        <?php endif; ?>

        <?php if ($vendor): ?>
            <div class="seller-card">
                <img class="avatar" src="<?= e(upload_url($vendor['avatar_path'])) ?>" alt="" width="48" height="48" loading="lazy">
                <div>
                    <a href="<?= e(url('/boutique/' . (int) $vendor['id'])) ?>"><?= e($vendor['shop_name']) ?></a>
                    <p><?= $vendor['city'] ? e($vendor['city']) . ' — ' : '' ?>Boutique vérifiée par Souq Arwahil</p>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<section class="section-tight section-alt" id="avis" aria-labelledby="reviews-title">
    <div class="container grid-2">
        <div>
            <h2 id="reviews-title">Avis des acheteurs</h2>
            <?php if ($reviews): ?>
                <?php foreach ($reviews as $r): ?>
                    <article class="review">
                        <?= partial('stars', ['rating' => (float) $r['rating']]) ?>
                        <strong class="small"><?= e($r['name']) ?></strong> <span class="small muted"><?= e(date_fr($r['created_at'])) ?></span>
                        <?php if ($r['comment']): ?><p><?= e($r['comment']) ?></p><?php endif; ?>
                    </article>
                <?php endforeach; ?>
            <?php else: ?>
                <p class="muted">Aucun avis pour l'instant. Seuls les clients ayant reçu ce produit peuvent en laisser un.</p>
            <?php endif; ?>
        </div>
        <?php if ($canReview): ?>
            <form class="panel form-grid" method="post" action="<?= e(url('/produit/' . (int) $product['id'] . '/avis')) ?>">
                <?= csrf_field() ?>
                <h3>Donner votre avis</h3>
                <fieldset>
                    <legend class="label">Votre note</legend>
                    <div class="star-input">
                        <?php for ($i = 5; $i >= 1; $i--): ?>
                            <input type="radio" id="star<?= $i ?>" name="rating" value="<?= $i ?>" <?= old('rating') === (string) $i ? 'checked' : '' ?> required>
                            <label for="star<?= $i ?>"><span class="sr-only"><?= $i ?> sur 5</span><svg viewBox="0 0 24 24" aria-hidden="true"><?= \App\Core\Icons::get('star') ?></svg></label>
                        <?php endfor; ?>
                    </div>
                    <?= error_for('rating') ?>
                </fieldset>
                <div class="field">
                    <label for="comment">Commentaire (facultatif)</label>
                    <textarea class="textarea" id="comment" name="comment" maxlength="1000"<?= aria_for('comment') ?>><?= e(old('comment')) ?></textarea>
                    <?= error_for('comment') ?>
                </div>
                <button class="btn" type="submit">Publier mon avis</button>
            </form>
        <?php endif; ?>
    </div>
</section>

<?php if ($similar): ?>
<section class="section" aria-labelledby="similar-title">
    <div class="container">
        <div class="section-head"><h2 id="similar-title">Vous aimerez aussi</h2></div>
        <div class="product-grid">
            <?php foreach ($similar as $p): ?>
                <?= partial('product-card', ['p' => $p, 'favoriteIds' => \App\Controllers\CatalogController::favoriteIds()]) ?>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>
