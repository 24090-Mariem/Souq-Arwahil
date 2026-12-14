<?php /** @var array $order @var array $items @var string $vendorStatus @var ?string $next */
use App\Services\OrderService;
$total = array_sum(array_map(static fn ($i) => (float) $i['line_total'], $items));
$nextLabels = ['preparing' => 'Commencer la préparation', 'shipped' => 'Marquer comme expédié'];
?>
<div class="dash-head">
    <div>
        <p><a href="<?= e(url('/vendeur/commandes')) ?>">Commandes reçues</a></p>
        <h1>Commande <?= e($order['reference']) ?></h1>
        <p>Reçue le <?= e(date_fr($order['created_at'], true)) ?></p>
    </div>
    <div class="actions"><?= partial('status', ['value' => $order['status']]) ?><?= partial('status', ['value' => $vendorStatus, 'kind' => 'vendor']) ?></div>
</div>

<?php if ($order['status'] === 'pending'): ?>
    <div class="alert alert-info"><?= icon('info') ?><p>Cette commande attend la confirmation de l'administration. Vous pourrez la préparer ensuite.</p></div>
<?php endif; ?>

<div class="grid-2">
    <section class="panel" aria-labelledby="items-title">
        <div class="panel-head"><h2 id="items-title">Vos articles</h2><strong><?= money($total) ?></strong></div>
        <?= partial('order-items', ['items' => $items]) ?>
    </section>
    <div>
        <section class="panel" aria-labelledby="next-title">
            <div class="panel-head"><h2 id="next-title">Préparation</h2></div>
            <?php if ($next && !in_array($order['status'], ['pending', 'cancelled', 'delivered'], true)): ?>
                <form method="post" action="<?= e(url('/vendeur/commandes/' . (int) $order['id'] . '/statut')) ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="status" value="<?= e($next) ?>">
                    <button class="btn btn-block" type="submit"><?= e($nextLabels[$next] ?? OrderService::VENDOR_LABELS[$next]) ?></button>
                </form>
            <?php else: ?>
                <p class="small muted"><?= $vendorStatus === 'shipped' ? 'Vos articles sont expédiés. L\'administration confirme la livraison.' : 'Aucune action requise pour le moment.' ?></p>
            <?php endif; ?>
        </section>
        <section class="panel" aria-labelledby="ship-title">
            <div class="panel-head"><h2 id="ship-title">Livraison</h2></div>
            <dl class="dl">
                <dt>Destinataire</dt><dd><?= e($order['shipping_name']) ?></dd>
                <dt>Téléphone</dt><dd><?= e($order['shipping_phone']) ?></dd>
                <dt>Adresse</dt><dd><?= e($order['shipping_address']) ?>, <?= e($order['shipping_city']) ?></dd>
                <?php if ($order['note']): ?><dt>Instructions</dt><dd><?= e($order['note']) ?></dd><?php endif; ?>
                <dt>Paiement</dt><dd><?= e(\App\Services\Payment\PaymentRegistry::label($order['payment_method'])) ?> — <?= e(OrderService::PAYMENT_LABELS[$order['payment_status']]) ?></dd>
            </dl>
        </section>
    </div>
</div>
