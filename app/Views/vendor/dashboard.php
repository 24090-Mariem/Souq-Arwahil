<?php /** @var array $sales @var float $month @var array $catalog @var array $toPrepare @var array $chart @var array $top @var array $lowStock */ ?>
<div class="dash-head">
    <div><h1>Tableau de bord</h1><p>Vos ventes, vos commandes à préparer et l'état de votre stock.</p></div>
    <div class="actions"><a class="btn" href="<?= e(url('/vendeur/produits/nouveau')) ?>"><?= icon('plus', 'icon-sm') ?> Ajouter un produit</a></div>
</div>

<div class="kpis">
    <div class="kpi"><span>Ventes ce mois-ci</span><strong><?= money($month) ?></strong><small>hors commandes annulées</small></div>
    <div class="kpi"><span>Ventes cumulées</span><strong><?= money($sales['revenue']) ?></strong><small><?= (int) $sales['units'] ?> article<?= $sales['units'] > 1 ? 's' : '' ?>, <?= (int) $sales['orders'] ?> commande<?= $sales['orders'] > 1 ? 's' : '' ?></small></div>
    <a class="kpi<?= $toPrepare ? ' attention' : '' ?>" href="<?= e(url('/vendeur/commandes')) ?>"><span>À préparer</span><strong><?= count($toPrepare) ?></strong><small>commandes confirmées</small></a>
    <a class="kpi<?= (int) $catalog['out_of_stock'] ? ' attention' : '' ?>" href="<?= e(url('/vendeur/produits', ['statut' => 'rupture'])) ?>"><span>Produits en vente</span><strong><?= (int) $catalog['active'] ?></strong><small><?= (int) $catalog['out_of_stock'] ?> en rupture</small></a>
</div>

<div class="grid-2">
    <section class="panel" aria-labelledby="chart-title">
        <div class="panel-head"><h2 id="chart-title">Ventes des 6 derniers mois</h2><span class="small muted">en milliers de MRU</span></div>
        <?= partial('bar-chart', ['chart' => $chart, 'caption' => 'Ventes mensuelles des six derniers mois']) ?>
    </section>
    <section class="panel" aria-labelledby="todo-title">
        <div class="panel-head"><h2 id="todo-title">Commandes à préparer</h2></div>
        <?php if ($toPrepare): ?>
            <ul class="hbars">
                <?php foreach ($toPrepare as $o): ?>
                    <li><a href="<?= e(url('/vendeur/commandes/' . (int) $o['id'])) ?>"><strong><?= e($o['reference']) ?></strong></a><?= partial('status', ['value' => $o['vendor_status'], 'kind' => 'vendor']) ?>
                        <span class="small muted"><?= (int) $o['units'] ?> article(s) — <?= money($o['amount']) ?> — <?= e(date_fr($o['created_at'])) ?></span></li>
                <?php endforeach; ?>
            </ul>
        <?php else: ?>
            <p class="muted small">Rien à préparer pour le moment. Les commandes apparaissent ici dès leur confirmation par l'administration.</p>
        <?php endif; ?>
    </section>
</div>

<div class="grid-2-even">
    <section class="panel" aria-labelledby="top-title">
        <div class="panel-head"><h2 id="top-title">Meilleures ventes</h2></div>
        <?php if ($top): $maxUnits = max(array_map(static fn ($t) => (int) $t['units'], $top)); ?>
            <ul class="hbars">
                <?php foreach ($top as $t): ?>
                    <li><span><?= e($t['product_name']) ?></span><span class="small"><?= (int) $t['units'] ?> vendu(s)</span>
                        <span class="track"><span data-width="<?= e((string) round($t['units'] / max(1, $maxUnits) * 100)) ?>"></span></span></li>
                <?php endforeach; ?>
            </ul>
        <?php else: ?>
            <p class="muted small">Vos produits les plus vendus apparaîtront ici.</p>
        <?php endif; ?>
    </section>
    <section class="panel" aria-labelledby="stock-title">
        <div class="panel-head"><h2 id="stock-title">Stock faible</h2><a class="btn btn-ghost btn-sm" href="<?= e(url('/vendeur/produits')) ?>">Gérer le stock</a></div>
        <?php if ($lowStock): ?>
            <ul class="hbars">
                <?php foreach ($lowStock as $p): ?>
                    <li><a href="<?= e(url('/vendeur/produits/' . (int) $p['id'] . '/modifier')) ?>"><?= e($p['name']) ?></a>
                        <span class="badge <?= (int) $p['stock'] === 0 ? 'badge-err' : 'badge-warn' ?>"><?= (int) $p['stock'] === 0 ? 'Épuisé' : (int) $p['stock'] . ' restant(s)' ?></span></li>
                <?php endforeach; ?>
            </ul>
        <?php else: ?>
            <p class="muted small">Aucun produit en stock faible.</p>
        <?php endif; ?>
    </section>
</div>
