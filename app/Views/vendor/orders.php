<?php /** @var array $orders @var string $filter */ use App\Services\OrderService; ?>
<div class="dash-head"><div><h1>Commandes reçues</h1><p>Seuls vos articles apparaissent ; les commandes multi-boutiques sont préparées par chaque vendeur.</p></div></div>
<nav class="tabs" aria-label="Filtrer par statut">
    <a href="<?= e(url('/vendeur/commandes')) ?>" <?= $filter === '' ? 'aria-current="page"' : '' ?>>Toutes</a>
    <?php foreach (['pending', 'confirmed', 'processing', 'shipped', 'delivered', 'cancelled'] as $s): ?>
        <a href="<?= e(url('/vendeur/commandes', ['statut' => $s])) ?>" <?= $filter === $s ? 'aria-current="page"' : '' ?>><?= e(OrderService::STATUS_LABELS[$s]) ?></a>
    <?php endforeach; ?>
</nav>
<?php if ($orders): ?>
<div class="table-wrap">
    <table class="table">
        <thead><tr><th scope="col">Commande</th><th scope="col">Date</th><th scope="col">Ville</th><th scope="col">Commande</th><th scope="col">Ma préparation</th><th scope="col" class="num">Articles</th><th scope="col" class="num">Montant</th></tr></thead>
        <tbody>
        <?php foreach ($orders as $o): ?>
            <tr>
                <td><a href="<?= e(url('/vendeur/commandes/' . (int) $o['id'])) ?>"><strong><?= e($o['reference']) ?></strong></a></td>
                <td><?= e(date_fr($o['created_at'])) ?></td>
                <td><?= e($o['shipping_city']) ?></td>
                <td><?= partial('status', ['value' => $o['status']]) ?></td>
                <td><?= partial('status', ['value' => $o['vendor_status'], 'kind' => 'vendor']) ?></td>
                <td class="num"><?= (int) $o['units'] ?></td>
                <td class="num"><?= money($o['amount']) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php else: ?>
    <div class="empty"><?= icon('receipt') ?><h2>Aucune commande</h2><p>Vous serez notifié dès qu'un client commandera un de vos produits.</p></div>
<?php endif; ?>
