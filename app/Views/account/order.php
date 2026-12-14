<?php
/** @var array $order @var array $items @var array $history @var array $payments @var ?\App\Services\Payment\PaymentMethod $method @var bool $canDeclare */
?>
<div class="dash-head">
    <div>
        <p><a href="<?= e(url('/compte/commandes')) ?>">Mes commandes</a></p>
        <h1>Commande <?= e($order['reference']) ?></h1>
        <p>Passée le <?= e(date_fr($order['created_at'], true)) ?></p>
    </div>
    <div class="actions">
        <?= partial('status', ['value' => $order['status']]) ?>
        <?= partial('status', ['value' => $order['payment_status'], 'kind' => 'payment']) ?>
    </div>
</div>

<?= partial('order-progress', ['status' => $order['status']]) ?>

<div class="grid-2">
    <div>
        <section class="panel" aria-labelledby="items-title">
            <div class="panel-head"><h2 id="items-title">Articles</h2></div>
            <?= partial('order-items', ['items' => $items]) ?>
        </section>

        <?php if ($method && $method->requiresProof() && $order['status'] !== 'cancelled'): ?>
        <section class="panel" aria-labelledby="pay-title">
            <div class="panel-head"><h2 id="pay-title">Paiement par <?= e($method->label()) ?></h2></div>
            <?php if ($order['payment_status'] === 'paid'): ?>
                <div class="alert alert-success"><?= icon('check') ?><p>Paiement confirmé par notre équipe. Merci !</p></div>
            <?php elseif ($order['payment_status'] === 'pending_verification'): ?>
                <div class="alert alert-info"><?= icon('info') ?><p>Votre paiement est déclaré. Nous vérifions le transfert et vous prévenons dès sa confirmation.</p></div>
            <?php else: ?>
                <?php if ($order['payment_status'] === 'failed'): ?>
                    <div class="alert alert-error"><?= icon('alert') ?><p>Le paiement déclaré n'a pas pu être vérifié. Contrôlez la référence et déclarez-le de nouveau.</p></div>
                <?php endif; ?>
                <ol class="small">
                    <?php foreach ($method->instructions($order) as $line): ?><li><?= e($line) ?></li><?php endforeach; ?>
                </ol>
            <?php endif; ?>
            <?php if ($canDeclare): ?>
                <form class="form-grid" method="post" action="<?= e(url('/compte/commandes/' . (int) $order['id'] . '/paiement')) ?>" enctype="multipart/form-data" data-once>
                    <?= csrf_field() ?>
                    <div class="form-grid cols-2">
                        <div class="field">
                            <label for="transaction_ref">Référence de transaction</label>
                            <input class="input" id="transaction_ref" name="transaction_ref" required maxlength="60" autocomplete="off" value="<?= e(old('transaction_ref')) ?>"<?= aria_for('transaction_ref') ?>>
                            <?= error_for('transaction_ref') ?>
                        </div>
                        <div class="field">
                            <label for="payer_phone">Numéro utilisé pour le transfert</label>
                            <input class="input" id="payer_phone" name="payer_phone" required inputmode="tel" value="<?= e(old('payer_phone', (string) $order['shipping_phone'])) ?>"<?= aria_for('payer_phone') ?>>
                            <?= error_for('payer_phone') ?>
                        </div>
                    </div>
                    <div class="field">
                        <label for="proof">Capture d'écran du transfert (facultatif)</label>
                        <input class="input" id="proof" name="proof" type="file" accept="image/jpeg,image/png,image/webp"<?= aria_for('proof') ?>>
                        <p class="hint">Visible uniquement par vous et l'administration.</p>
                        <?= error_for('proof') ?>
                    </div>
                    <div><button class="btn" type="submit" data-busy="Envoi…">Déclarer mon paiement</button></div>
                </form>
            <?php endif; ?>
        </section>
        <?php elseif ($order['payment_method'] === 'cod' && $order['status'] !== 'cancelled'): ?>
        <section class="panel">
            <div class="panel-head"><h2>Paiement à la livraison</h2></div>
            <p class="small">Préparez <strong><?= money($order['total']) ?></strong> pour la remise du colis.</p>
        </section>
        <?php endif; ?>
    </div>

    <div>
        <section class="panel" aria-labelledby="sum-title">
            <div class="panel-head"><h2 id="sum-title">Récapitulatif</h2></div>
            <dl class="dl">
                <dt>Sous-total</dt><dd><?= money($order['subtotal']) ?></dd>
                <?php if ((float) $order['discount_total'] > 0): ?><dt>Remises</dt><dd>−<?= money($order['discount_total']) ?></dd><?php endif; ?>
                <dt>Livraison</dt><dd><?= (float) $order['shipping_total'] > 0 ? money($order['shipping_total']) : 'Offerte' ?></dd>
                <dt><strong>Total</strong></dt><dd><strong><?= money($order['total']) ?></strong></dd>
                <dt>Paiement</dt><dd><?= e(\App\Services\Payment\PaymentRegistry::label($order['payment_method'])) ?></dd>
            </dl>
        </section>
        <section class="panel" aria-labelledby="ship-title">
            <div class="panel-head"><h2 id="ship-title">Livraison</h2></div>
            <dl class="dl">
                <dt>Destinataire</dt><dd><?= e($order['shipping_name']) ?></dd>
                <dt>Téléphone</dt><dd><?= e($order['shipping_phone']) ?></dd>
                <dt>Adresse</dt><dd><?= e($order['shipping_address']) ?>, <?= e($order['shipping_city']) ?></dd>
                <?php if ($order['note']): ?><dt>Instructions</dt><dd><?= e($order['note']) ?></dd><?php endif; ?>
            </dl>
        </section>
        <section class="panel" aria-labelledby="hist-title">
            <div class="panel-head"><h2 id="hist-title">Historique</h2></div>
            <?= partial('order-history', ['history' => $history]) ?>
        </section>
        <?php if ($order['status'] === 'pending'): ?>
            <form method="post" action="<?= e(url('/compte/commandes/' . (int) $order['id'] . '/annuler')) ?>" data-confirm="Annuler la commande <?= e($order['reference']) ?> ? Cette action est définitive.">
                <?= csrf_field() ?>
                <button class="btn btn-danger btn-block" type="submit">Annuler la commande</button>
            </form>
        <?php endif; ?>
    </div>
</div>
