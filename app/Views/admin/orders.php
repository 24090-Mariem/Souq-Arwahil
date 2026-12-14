<?php /** @var array $orders @var string $status @var string $payment @var string $q */ use App\Services\OrderService; ?>
<div class="dash-head"><div><h1>Commandes</h1><p><?= count($orders) ?> commande<?= count($orders) > 1 ? 's' : '' ?><?= count($orders) >= 300 ? ' (300 plus récentes)' : '' ?></p></div></div>
<form class="filters-bar" method="get" action="<?= e(url('/admin/commandes')) ?>">
    <label class="sr-only" for="oq">Rechercher</label>
    <input class="input" id="oq" type="search" name="q" value="<?= e($q) ?>" placeholder="Référence, client ou téléphone">
    <label class="sr-only" for="os">Statut</label>
    <select class="select" id="os" name="statut">
        <option value="">Tous les statuts</option>
        <?php foreach (OrderService::STATUS_LABELS as $k => $l): ?><option value="<?= e($k) ?>" <?= $status === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?>
    </select>
    <label class="sr-only" for="op">Paiement</label>
    <select class="select" id="op" name="paiement">
        <option value="">Tous les paiements</option>
        <?php foreach (OrderService::PAYMENT_LABELS as $k => $l): ?><option value="<?= e($k) ?>" <?= $payment === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?>
    </select>
    <button class="btn btn-secondary" type="submit">Filtrer</button>
    <?php if ($q !== '' || $status !== '' || $payment !== ''): ?><a class="btn btn-ghost" href="<?= e(url('/admin/commandes')) ?>">Effacer</a><?php endif; ?>
</form>
<?php if ($orders): ?>
<div class="table-wrap">
    <table class="table">
        <thead><tr><th scope="col">Commande</th><th scope="col">Client</th><th scope="col">Ville</th><th scope="col">Statut</th><th scope="col">Paiement</th><th scope="col" class="num">Articles</th><th scope="col" class="num">Total</th></tr></thead>
        <tbody>
        <?php foreach ($orders as $o): ?>
            <tr>
                <td><a href="<?= e(url('/admin/commandes/' . (int) $o['id'])) ?>"><strong><?= e($o['reference']) ?></strong></a><br><small class="muted"><?= e(date_fr($o['created_at'], true)) ?></small></td>
                <td><?= e($o['client_name']) ?><br><small class="muted"><?= e($o['shipping_phone']) ?></small></td>
                <td><?= e($o['shipping_city']) ?></td>
                <td><?= partial('status', ['value' => $o['status']]) ?></td>
                <td><?= partial('status', ['value' => $o['payment_status'], 'kind' => 'payment']) ?><br><small class="muted"><?= e(\App\Services\Payment\PaymentRegistry::label($o['payment_method'])) ?></small></td>
                <td class="num"><?= (int) $o['units'] ?></td>
                <td class="num"><?= money($o['total']) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php else: ?>
    <div class="empty"><?= icon('receipt') ?><h2>Aucune commande</h2><p><?= $q !== '' || $status !== '' || $payment !== '' ? 'Aucun résultat pour ces filtres.' : 'Les commandes des clients apparaîtront ici.' ?></p></div>
<?php endif; ?>
