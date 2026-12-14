<?php /** @var array $orders */ ?>
<div class="dash-head"><div><h1>Mes commandes</h1><p>L'historique complet de vos achats.</p></div></div>
<?php if ($orders): ?>
    <?= partial('order-table', ['orders' => $orders, 'base' => '/compte/commandes/']) ?>
<?php else: ?>
    <div class="empty"><?= icon('receipt') ?><h2>Aucune commande</h2><p>Quand vous passerez commande, vous suivrez ici chaque étape.</p><a class="btn" href="<?= e(url('/catalogue')) ?>">Découvrir le catalogue</a></div>
<?php endif; ?>
