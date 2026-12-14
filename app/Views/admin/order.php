<?php
/** @var array $order @var array $items @var array $history @var array $payments @var array $next @var string $methodLabel */
use App\Services\OrderService;

$actionLabels = ['confirmed' => 'Confirmer la commande', 'processing' => 'Passer en préparation', 'shipped' => 'Marquer comme expédiée', 'delivered' => 'Marquer comme livrée', 'cancelled' => 'Annuler la commande'];
$pending = array_values(array_filter($payments, static fn ($p) => $p['status'] === 'pending'));
$isCod = $order['payment_method'] === 'cod';
?>
<div class="dash-head">
    <div>
        <p><a href="<?= e(url('/admin/commandes')) ?>">Commandes</a></p>
        <h1>Commande <?= e($order['reference']) ?></h1>
        <p>Passée le <?= e(date_fr($order['created_at'], true)) ?> par <?= e($order['client_name']) ?></p>
    </div>
    <div class="actions"><?= partial('status', ['value' => $order['status']]) ?><?= partial('status', ['value' => $order['payment_status'], 'kind' => 'payment']) ?></div>
</div>

<?= partial('order-progress', ['status' => $order['status']]) ?>

<div class="grid-2">
    <div>
        <section class="panel" aria-labelledby="i-title">
            <div class="panel-head"><h2 id="i-title">Articles</h2></div>
            <?= partial('order-items', ['items' => $items, 'showVendorStatus' => true]) ?>
            <dl class="dl totals">
                <dt>Sous-total</dt><dd><?= money($order['subtotal']) ?></dd>
                <?php if ((float) $order['discount_total'] > 0): ?><dt>Remises</dt><dd>−<?= money($order['discount_total']) ?></dd><?php endif; ?>
                <dt>Livraison</dt><dd><?= money($order['shipping_total']) ?></dd>
                <dt><strong>Total</strong></dt><dd><strong><?= money($order['total']) ?></strong></dd>
            </dl>
        </section>

        <section class="panel" aria-labelledby="p-title">
            <div class="panel-head"><h2 id="p-title">Paiement — <?= e($methodLabel) ?></h2></div>
            <?php if ($payments): ?>
                <div class="table-wrap">
                    <table class="table">
                        <thead><tr><th scope="col">Déclaré le</th><th scope="col">Référence</th><th scope="col">Numéro payeur</th><th scope="col" class="num">Montant</th><th scope="col">État</th><th scope="col">Justificatif</th></tr></thead>
                        <tbody>
                        <?php foreach ($payments as $p): ?>
                            <tr>
                                <td><?= e(date_fr($p['created_at'], true)) ?></td>
                                <td><?= e($p['transaction_ref'] ?? '—') ?></td>
                                <td><?= e($p['payer_phone'] ?? '—') ?></td>
                                <td class="num"><?= money($p['amount']) ?></td>
                                <td><?= e(['pending' => 'À vérifier', 'verified' => 'Vérifié', 'rejected' => 'Refusé'][$p['status']]) ?><?php if ($p['admin_note']): ?><br><small class="muted"><?= e($p['admin_note']) ?></small><?php endif; ?></td>
                                <td><?php if ($p['proof_path']): ?><a href="<?= e(url('/media/justificatif/' . (int) $p['id'])) ?>" target="_blank" rel="noopener">Voir</a><?php else: ?>—<?php endif; ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p class="small muted"><?= $isCod ? 'Paiement à la livraison : l\'encaissement s\'enregistre après la livraison.' : 'Aucun paiement déclaré par le client pour l\'instant.' ?></p>
            <?php endif; ?>

            <?php if ($order['payment_status'] !== 'paid' && $order['status'] !== 'cancelled'): ?>
                <?php if (!$isCod && $pending): ?>
                    <div class="alert alert-warn"><?= icon('alert') ?><p>Vérifiez sur le relevé du compte marchand qu'un transfert de <strong><?= money($pending[0]['amount']) ?></strong> portant la référence <strong><?= e($pending[0]['transaction_ref']) ?></strong> a bien été reçu avant de confirmer.</p></div>
                    <form class="form-grid" method="post" action="<?= e(url('/admin/commandes/' . (int) $order['id'] . '/paiement')) ?>">
                        <?= csrf_field() ?>
                        <div class="field"><label for="pnote">Note (facultative, visible par le client en cas de refus)</label><input class="input" id="pnote" name="note" maxlength="255"></div>
                        <div class="row-actions">
                            <button class="btn" type="submit" name="decision" value="accept">Paiement reçu</button>
                            <button class="btn btn-danger" type="submit" name="decision" value="reject">Paiement introuvable</button>
                        </div>
                    </form>
                <?php elseif ($isCod && $order['status'] === 'delivered'): ?>
                    <form class="form-grid" method="post" action="<?= e(url('/admin/commandes/' . (int) $order['id'] . '/paiement')) ?>" data-confirm="Confirmer que <?= e(strip_tags(money($order['total']))) ?> ont été encaissés à la livraison ?">
                        <?= csrf_field() ?>
                        <input type="hidden" name="decision" value="accept">
                        <div class="field"><label for="cnote">Note (facultative)</label><input class="input" id="cnote" name="note" maxlength="255" placeholder="Ex. encaissé par le livreur"></div>
                        <div><button class="btn" type="submit">Enregistrer l'encaissement</button></div>
                    </form>
                <?php endif; ?>
            <?php endif; ?>
        </section>
    </div>

    <div>
        <section class="panel" aria-labelledby="s-title">
            <div class="panel-head"><h2 id="s-title">Faire avancer la commande</h2></div>
            <?php if ($next): ?>
                <form class="form-grid" method="post" action="<?= e(url('/admin/commandes/' . (int) $order['id'] . '/statut')) ?>">
                    <?= csrf_field() ?>
                    <div class="field"><label for="scomment">Commentaire (visible par le client)</label><input class="input" id="scomment" name="comment" maxlength="255" placeholder="Ex. livraison prévue jeudi"></div>
                    <div class="row-actions">
                        <?php foreach ($next as $s): ?>
                            <button class="btn<?= $s === 'cancelled' ? ' btn-danger' : '' ?>" type="submit" name="status" value="<?= e($s) ?>"><?= e($actionLabels[$s] ?? OrderService::STATUS_LABELS[$s]) ?></button>
                        <?php endforeach; ?>
                    </div>
                    <?php if (in_array('cancelled', $next, true)): ?><p class="hint">L'annulation remet les articles en stock.</p><?php endif; ?>
                </form>
            <?php else: ?>
                <p class="small muted">Cette commande est <?= e(mb_strtolower(OrderService::STATUS_LABELS[$order['status']])) ?> : aucune étape suivante.</p>
            <?php endif; ?>
        </section>
        <section class="panel" aria-labelledby="c-title">
            <div class="panel-head"><h2 id="c-title">Client et livraison</h2></div>
            <dl class="dl">
                <dt>Client</dt><dd><?= e($order['client_name']) ?><br><small class="muted"><?= e($order['client_email']) ?></small></dd>
                <dt>Destinataire</dt><dd><?= e($order['shipping_name']) ?></dd>
                <dt>Téléphone</dt><dd><a href="tel:<?= e($order['shipping_phone']) ?>"><?= e($order['shipping_phone']) ?></a></dd>
                <dt>Adresse</dt><dd><?= e($order['shipping_address']) ?>, <?= e($order['shipping_city']) ?></dd>
                <?php if ($order['note']): ?><dt>Instructions</dt><dd><?= e($order['note']) ?></dd><?php endif; ?>
            </dl>
        </section>
        <section class="panel" aria-labelledby="h-title">
            <div class="panel-head"><h2 id="h-title">Historique</h2></div>
            <?= partial('order-history', ['history' => $history, 'showAuthor' => true]) ?>
        </section>
    </div>
</div>
