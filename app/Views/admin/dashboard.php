<?php /** @var array $kpi @var array $chart @var array $byCategory @var array $recentOrders @var array $pendingVendors */ ?>
<div class="dash-head">
    <div><h1>Vue d'ensemble</h1><p>Ce qui demande votre attention aujourd'hui, puis l'activité de la place de marché.</p></div>
</div>

<div class="kpis">
    <a class="kpi<?= (int) $kpi['orders_pending'] ? ' attention' : '' ?>" href="<?= e(url('/admin/commandes', ['statut' => 'pending'])) ?>"><span>Commandes à confirmer</span><strong><?= (int) $kpi['orders_pending'] ?></strong><small>en attente</small></a>
    <a class="kpi<?= (int) $kpi['payments_to_verify'] ? ' attention' : '' ?>" href="<?= e(url('/admin/commandes', ['paiement' => 'pending_verification'])) ?>"><span>Paiements à vérifier</span><strong><?= (int) $kpi['payments_to_verify'] ?></strong><small>transferts déclarés</small></a>
    <a class="kpi<?= (int) $kpi['vendors_pending'] ? ' attention' : '' ?>" href="<?= e(url('/admin/vendeurs', ['statut' => 'pending'])) ?>"><span>Boutiques à valider</span><strong><?= (int) $kpi['vendors_pending'] ?></strong><small><?= (int) $kpi['vendors_active'] ?> actives</small></a>
    <a class="kpi<?= (int) $kpi['messages_open'] ? ' attention' : '' ?>" href="<?= e(url('/admin/messages')) ?>"><span>Messages non traités</span><strong><?= (int) $kpi['messages_open'] ?></strong><small>formulaire de contact</small></a>
</div>
<div class="kpis">
    <div class="kpi"><span>Encaissé (vérifié)</span><strong><?= money($kpi['revenue_paid']) ?></strong><small>commandes payées</small></div>
    <div class="kpi"><span>Volume du mois</span><strong><?= money($kpi['month_volume']) ?></strong><small>hors annulations</small></div>
    <a class="kpi" href="<?= e(url('/admin/produits')) ?>"><span>Produits en vente</span><strong><?= (int) $kpi['products_active'] ?></strong><small><?= (int) $kpi['out_of_stock'] ?> en rupture</small></a>
    <a class="kpi" href="<?= e(url('/admin/clients')) ?>"><span>Clients</span><strong><?= (int) $kpi['clients'] ?></strong><small>comptes inscrits</small></a>
</div>

<div class="grid-2">
    <section class="panel" aria-labelledby="c-title">
        <div class="panel-head"><h2 id="c-title">Volume de commandes, 6 derniers mois</h2><span class="small muted">en milliers de MRU</span></div>
        <?= partial('bar-chart', ['chart' => $chart, 'caption' => 'Volume mensuel des commandes, hors annulations']) ?>
    </section>
    <section class="panel" aria-labelledby="v-title">
        <div class="panel-head"><h2 id="v-title">Boutiques en attente</h2><a class="btn btn-ghost btn-sm" href="<?= e(url('/admin/vendeurs', ['statut' => 'pending'])) ?>">Tout voir</a></div>
        <?php if ($pendingVendors): ?>
            <ul class="hbars">
                <?php foreach ($pendingVendors as $v): ?>
                    <li>
                        <span><a href="<?= e(url('/admin/vendeurs/' . (int) $v['id'] . '/modifier')) ?>"><strong><?= e($v['shop_name']) ?></strong></a><br><span class="small muted"><?= e($v['name']) ?><?= $v['city'] ? ', ' . e($v['city']) : '' ?> — <?= e(date_fr($v['created_at'])) ?></span></span>
                        <form method="post" action="<?= e(url('/admin/vendeurs/' . (int) $v['id'] . '/approuver')) ?>" data-confirm="Approuver la boutique « <?= e($v['shop_name']) ?> » ?">
                            <?= csrf_field() ?><button class="btn btn-sm" type="submit">Approuver</button>
                        </form>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php else: ?>
            <p class="muted small">Aucune demande en attente.</p>
        <?php endif; ?>
    </section>
</div>

<div class="grid-2">
    <section class="panel" aria-labelledby="o-title">
        <div class="panel-head"><h2 id="o-title">Dernières commandes</h2><a class="btn btn-ghost btn-sm" href="<?= e(url('/admin/commandes')) ?>">Toutes les commandes</a></div>
        <?php if ($recentOrders): ?>
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th scope="col">Commande</th><th scope="col">Client</th><th scope="col">Statut</th><th scope="col">Paiement</th><th scope="col" class="num">Total</th></tr></thead>
                    <tbody>
                    <?php foreach ($recentOrders as $o): ?>
                        <tr>
                            <td><a href="<?= e(url('/admin/commandes/' . (int) $o['id'])) ?>"><strong><?= e($o['reference']) ?></strong></a><br><small class="muted"><?= e(date_fr($o['created_at'])) ?></small></td>
                            <td><?= e($o['client_name']) ?></td>
                            <td><?= partial('status', ['value' => $o['status']]) ?></td>
                            <td><?= partial('status', ['value' => $o['payment_status'], 'kind' => 'payment']) ?></td>
                            <td class="num"><?= money($o['total']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <p class="muted small">Aucune commande pour l'instant.</p>
        <?php endif; ?>
    </section>
    <section class="panel" aria-labelledby="cat-title">
        <div class="panel-head"><h2 id="cat-title">Produits par catégorie</h2></div>
        <?php if ($byCategory): $maxN = max(array_map(static fn ($c) => (int) $c['n'], $byCategory)); ?>
            <ul class="hbars">
                <?php foreach ($byCategory as $c): ?>
                    <li><span><?= e($c['name']) ?></span><span class="small"><?= (int) $c['n'] ?></span>
                        <span class="track"><span data-width="<?= e((string) round($c['n'] / max(1, $maxN) * 100)) ?>"></span></span></li>
                <?php endforeach; ?>
            </ul>
        <?php else: ?>
            <p class="muted small">Aucun produit en vente.</p>
        <?php endif; ?>
    </section>
</div>
