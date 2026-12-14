<?php /** @var array $orders @var array $stats @var int $favorites @var int $unread */ $me = auth(); ?>
<div class="dash-head">
    <div>
        <h1>Bonjour, <?= e($me['name']) ?></h1>
        <p>Suivez vos commandes et retrouvez vos pièces préférées.</p>
    </div>
    <div class="actions"><a class="btn" href="<?= e(url('/catalogue')) ?>"><?= icon('grid', 'icon-sm') ?> Parcourir le catalogue</a></div>
</div>

<div class="kpis">
    <a class="kpi" href="<?= e(url('/compte/commandes')) ?>"><span>Commandes en cours</span><strong><?= (int) $stats['ongoing'] ?></strong><small>sur <?= (int) $stats['total'] ?> au total</small></a>
    <a class="kpi<?= (int) $stats['to_pay'] ? ' attention' : '' ?>" href="<?= e(url('/compte/commandes')) ?>"><span>Paiements à déclarer</span><strong><?= (int) $stats['to_pay'] ?></strong><small>transferts mobiles</small></a>
    <a class="kpi" href="<?= e(url('/compte/favoris')) ?>"><span>Favoris</span><strong><?= $favorites ?></strong><small>pièces gardées</small></a>
    <a class="kpi" href="<?= e(url('/notifications')) ?>"><span>Notifications</span><strong><?= $unread ?></strong><small>non lues</small></a>
</div>

<section class="panel" aria-labelledby="recent-title">
    <div class="panel-head">
        <h2 id="recent-title">Commandes récentes</h2>
        <?php if ($orders): ?><a class="btn btn-ghost btn-sm" href="<?= e(url('/compte/commandes')) ?>">Tout l'historique</a><?php endif; ?>
    </div>
    <?php if ($orders): ?>
        <?= partial('order-table', ['orders' => $orders, 'base' => '/compte/commandes/']) ?>
    <?php else: ?>
        <div class="empty"><?= icon('receipt') ?><h3>Aucune commande pour l'instant</h3><p>Vos commandes et leur suivi apparaîtront ici.</p><a class="btn" href="<?= e(url('/catalogue')) ?>">Découvrir le catalogue</a></div>
    <?php endif; ?>
</section>
