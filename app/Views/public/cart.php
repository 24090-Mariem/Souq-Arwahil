<?php /** @var array $cart @var bool $blockedRole */ use App\Core\Auth; ?>
<div class="container page-head">
    <h1>Votre panier</h1>
    <?php if ($cart['count']): ?><p><?= (int) $cart['count'] ?> article<?= $cart['count'] > 1 ? 's' : '' ?></p><?php endif; ?>
</div>

<div class="container">
    <?php foreach ($cart['warnings'] as $w): ?>
        <div class="alert alert-warn"><?= icon('alert') ?><p><?= e($w) ?></p></div>
    <?php endforeach; ?>
    <?php if ($blockedRole): ?>
        <div class="alert alert-info"><?= icon('info') ?><p>Le panier est réservé aux comptes clients. Les comptes vendeur et administrateur ne peuvent pas passer commande.</p></div>
    <?php endif; ?>
</div>

<?php if ($cart['lines']): ?>
<div class="container cart-layout">
    <section aria-label="Articles du panier">
        <?php foreach ($cart['lines'] as $l): ?>
            <div class="cart-line">
                <a href="<?= e(url('/produit/' . (int) $l['id'])) ?>" tabindex="-1" aria-hidden="true"><img src="<?= e(upload_url($l['image'])) ?>" alt="" loading="lazy" width="96" height="120"></a>
                <div>
                    <span class="product-shop"><?= e($l['shop_name'] ?? '') ?></span>
                    <h3><a href="<?= e(url('/produit/' . (int) $l['id'])) ?>"><?= e($l['name']) ?></a></h3>
                    <div class="price">
                        <strong><?= money($l['unit_price']) ?></strong>
                        <?php if ($l['discount_percent'] > 0): ?><s><?= money($l['price']) ?></s><?php endif; ?>
                    </div>
                    <div class="line-actions">
                        <form method="post" action="<?= e(url('/panier/modifier')) ?>" class="inline-form">
                            <?= csrf_field() ?>
                            <input type="hidden" name="product_id" value="<?= (int) $l['id'] ?>">
                            <label class="sr-only" for="q<?= (int) $l['id'] ?>">Quantité pour <?= e($l['name']) ?></label>
                            <div class="qty" data-autosubmit>
                                <button type="button" data-step="-1" aria-label="Diminuer la quantité"><?= icon('minus', 'icon-sm') ?></button>
                                <input id="q<?= (int) $l['id'] ?>" name="quantity" type="number" min="1" max="<?= min((int) $l['stock'], 99) ?>" value="<?= (int) $l['quantity'] ?>" inputmode="numeric">
                                <button type="button" data-step="1" aria-label="Augmenter la quantité"><?= icon('plus', 'icon-sm') ?></button>
                            </div>
                            <noscript><button class="btn btn-secondary btn-sm" type="submit">Mettre à jour</button></noscript>
                        </form>
                        <form method="post" action="<?= e(url('/panier/retirer')) ?>">
                            <?= csrf_field() ?>
                            <input type="hidden" name="product_id" value="<?= (int) $l['id'] ?>">
                            <button class="btn btn-ghost btn-sm" type="submit"><?= icon('trash', 'icon-sm') ?> Retirer</button>
                        </form>
                    </div>
                </div>
                <div class="line-total"><?= money($l['line_total']) ?></div>
            </div>
        <?php endforeach; ?>
        <p class="stack-top"><a class="btn btn-ghost" href="<?= e(url('/catalogue')) ?>"><?= icon('arrow-left', 'icon-sm') ?> Continuer mes achats</a></p>
    </section>

    <aside class="summary" aria-labelledby="summary-title">
        <h2 id="summary-title">Récapitulatif</h2>
        <dl>
            <dt>Sous-total</dt><dd><?= money($cart['subtotal']) ?></dd>
            <?php if ($cart['discount'] > 0): ?><dt class="discount">Remises</dt><dd class="discount">−<?= money($cart['discount']) ?></dd><?php endif; ?>
            <dt>Livraison</dt><dd><?= $cart['shipping'] > 0 ? money($cart['shipping']) : 'Offerte' ?></dd>
            <dt class="total">Total</dt><dd class="total"><?= money($cart['total']) ?></dd>
        </dl>
        <?php if (Auth::is('client')): ?>
            <a class="btn btn-lg btn-block" href="<?= e(url('/commande')) ?>">Valider la commande</a>
        <?php elseif (!Auth::check()): ?>
            <a class="btn btn-lg btn-block" href="<?= e(url('/connexion')) ?>">Se connecter pour commander</a>
            <p class="small muted auth-alt">Pas encore de compte ? <a href="<?= e(url('/inscription')) ?>">Créer un compte</a> — votre panier est conservé.</p>
        <?php endif; ?>
    </aside>
</div>
<?php else: ?>
<div class="container section-tight">
    <div class="empty">
        <?= icon('cart') ?>
        <h2>Votre panier est vide</h2>
        <p>Parcourez le catalogue et ajoutez les pièces qui vous plaisent.</p>
        <a class="btn" href="<?= e(url('/catalogue')) ?>">Découvrir le catalogue</a>
    </div>
</div>
<?php endif; ?>
<?php if (!Auth::check() && $cart['lines']) { \App\Core\Session::put('intended', '/commande'); } ?>
