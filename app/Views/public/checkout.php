<?php
/** @var array $cart @var array $methods @var array $addresses @var ?array $default @var array $user @var string $checkoutToken */
$val = static fn (string $k, string $fallback) => old($k, $fallback);
?>
<div class="container page-head">
    <nav aria-label="Fil d'Ariane"><ol class="breadcrumb"><li><a href="<?= e(url('/panier')) ?>">Panier</a></li><li aria-current="page">Validation</li></ol></nav>
    <h1>Livraison et paiement</h1>
</div>

<form class="container cart-layout" method="post" action="<?= e(url('/commande')) ?>" data-once>
    <?= csrf_field() ?>
    <input type="hidden" name="checkout_token" value="<?= e($checkoutToken) ?>">

    <div class="checkout-steps">
        <section class="panel" aria-labelledby="ship-title">
            <div class="panel-head"><h2 id="ship-title">Adresse de livraison</h2></div>
            <?php if (count($addresses) > 1): ?>
                <div class="field stack-gap">
                    <label for="saved-address">Utiliser une adresse enregistrée</label>
                    <select class="select" id="saved-address" data-fill-address>
                        <option value="">Choisir…</option>
                        <?php foreach ($addresses as $a): ?>
                            <option value="<?= (int) $a['id'] ?>" data-name="<?= e($a['full_name']) ?>" data-phone="<?= e($a['phone']) ?>" data-city="<?= e($a['city']) ?>" data-address="<?= e($a['address_line']) ?>"><?= e($a['full_name'] . ', ' . $a['address_line'] . ', ' . $a['city']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            <?php endif; ?>
            <div class="form-grid cols-2">
                <div class="field">
                    <label for="ship-name">Nom du destinataire</label>
                    <input class="input" id="ship-name" name="name" required maxlength="120" autocomplete="name" value="<?= e($val('name', $default['full_name'] ?? $user['name'])) ?>"<?= aria_for('name') ?>>
                    <?= error_for('name') ?>
                </div>
                <div class="field">
                    <label for="ship-phone">Téléphone</label>
                    <input class="input" id="ship-phone" name="phone" required inputmode="tel" autocomplete="tel" placeholder="Ex. 22 12 34 56" value="<?= e($val('phone', $default['phone'] ?? (string) $user['phone'])) ?>"<?= aria_for('phone') ?>>
                    <?= error_for('phone') ?>
                </div>
                <div class="field">
                    <label for="ship-city">Ville</label>
                    <input class="input" id="ship-city" name="city" required maxlength="80" list="cities" autocomplete="address-level2" value="<?= e($val('city', $default['city'] ?? '')) ?>"<?= aria_for('city') ?>>
                    <datalist id="cities"><option value="Nouakchott"><option value="Nouadhibou"><option value="Kiffa"><option value="Kaédi"><option value="Rosso"><option value="Zouérate"><option value="Atar"><option value="Néma"><option value="Sélibaby"><option value="Aleg"></datalist>
                    <?= error_for('city') ?>
                </div>
                <div class="field">
                    <label for="ship-address">Quartier et repères</label>
                    <input class="input" id="ship-address" name="address" required maxlength="255" autocomplete="street-address" placeholder="Ex. Tevragh Zeina, près de la mosquée…" value="<?= e($val('address', $default['address_line'] ?? '')) ?>"<?= aria_for('address') ?>>
                    <?= error_for('address') ?>
                </div>
                <div class="field span-2">
                    <label for="note">Instructions pour la livraison (facultatif)</label>
                    <textarea class="textarea" id="note" name="note" maxlength="500" rows="3"><?= e(old('note')) ?></textarea>
                </div>
                <label class="check span-2"><input type="checkbox" name="save_address" value="1" <?= $addresses ? '' : 'checked' ?>> Enregistrer cette adresse pour mes prochaines commandes</label>
            </div>
        </section>

        <section class="panel" aria-labelledby="pay-title">
            <div class="panel-head"><h2 id="pay-title">Moyen de paiement</h2></div>
            <?php if ($methods): ?>
                <fieldset class="form-grid">
                    <legend class="sr-only">Choisissez un moyen de paiement</legend>
                    <?php $i = 0; foreach ($methods as $code => $m): ?>
                        <label class="radio-card">
                            <input type="radio" name="payment" value="<?= e($code) ?>" <?= (old('payment') === $code || (old('payment') === '' && $i === 0)) ? 'checked' : '' ?> required>
                            <span><strong><?= e($m->label()) ?></strong><span class="small muted"><?= e($m->description()) ?></span></span>
                        </label>
                    <?php $i++; endforeach; ?>
                </fieldset>
                <?= error_for('payment') ?>
                <p class="small muted stack-top">Aucun paiement n'est prélevé en ligne. Les transferts mobiles sont vérifiés par notre équipe avant que la commande ne soit marquée payée.</p>
            <?php else: ?>
                <div class="alert alert-error"><?= icon('alert') ?><p>Aucun moyen de paiement n'est disponible pour le moment. Contactez-nous.</p></div>
            <?php endif; ?>
        </section>
    </div>

    <aside class="summary" aria-labelledby="sum-title">
        <h2 id="sum-title">Votre commande</h2>
        <ul class="mini-lines">
            <?php foreach ($cart['lines'] as $l): ?>
                <li>
                    <img src="<?= e(upload_url($l['image'])) ?>" alt="" width="48" height="60" loading="lazy">
                    <span><?= e($l['name']) ?><br><span class="muted">× <?= (int) $l['quantity'] ?></span></span>
                    <strong><?= money($l['line_total']) ?></strong>
                </li>
            <?php endforeach; ?>
        </ul>
        <dl>
            <dt>Sous-total</dt><dd><?= money($cart['subtotal']) ?></dd>
            <?php if ($cart['discount'] > 0): ?><dt class="discount">Remises</dt><dd class="discount">−<?= money($cart['discount']) ?></dd><?php endif; ?>
            <dt>Livraison</dt><dd><?= $cart['shipping'] > 0 ? money($cart['shipping']) : 'Offerte' ?></dd>
            <dt class="total">Total à payer</dt><dd class="total"><?= money($cart['total']) ?></dd>
        </dl>
        <button class="btn btn-lg btn-block" type="submit" data-busy="Enregistrement…" <?= $methods ? '' : 'disabled' ?>>Confirmer la commande</button>
        <p class="small muted auth-alt">En confirmant, vous acceptez nos <a href="<?= e(url('/conditions')) ?>">conditions d'utilisation</a>.</p>
    </aside>
</form>
<div class="section-tight"></div>
