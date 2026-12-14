<?php /** @var array $promotions @var array $categories @var array $products */
$today = date('Y-m-d');
$state = static function (array $p) use ($today): array {
    if (!$p['is_active']) return ['Désactivée', ''];
    if ($p['starts_at'] && $p['starts_at'] > $today) return ['Programmée', 'info'];
    if ($p['ends_at'] && $p['ends_at'] < $today) return ['Terminée', ''];
    return ['En cours', 'ok'];
};
?>
<div class="dash-head"><div><h1>Offres promotionnelles</h1><p>Une remise s'applique automatiquement au prix affiché et au panier pendant sa période. Si plusieurs remises concernent un produit, la plus forte est retenue.</p></div></div>
<div class="grid-2">
    <section class="panel" aria-labelledby="l-title">
        <div class="panel-head"><h2 id="l-title">Offres</h2></div>
        <?php if ($promotions): ?>
            <ul class="edit-list">
                <?php foreach ($promotions as $pr): [$label, $tone] = $state($pr); ?>
                    <li>
                        <details class="edit-row">
                            <summary>
                                <span><strong><?= e($pr['title']) ?></strong><br><small class="muted">
                                    <?= e(match ($pr['scope']) { 'banner' => 'Annonce', 'all' => 'Tout le catalogue', 'category' => 'Catégorie ' . ($pr['category_name'] ?? '?'), default => $pr['product_name'] ?? 'Produit' }) ?>
                                    <?= $pr['discount_percent'] ? ' — −' . (int) $pr['discount_percent'] . ' %' : '' ?>
                                    <?= $pr['starts_at'] || $pr['ends_at'] ? ' — ' . e(($pr['starts_at'] ? date_fr($pr['starts_at']) : '…') . ' au ' . ($pr['ends_at'] ? date_fr($pr['ends_at']) : '…')) : '' ?>
                                </small></span>
                                <span class="badge<?= $tone ? ' badge-' . $tone : '' ?>"><?= e($label) ?></span>
                                <span class="btn btn-ghost btn-sm"><?= icon('edit', 'icon-sm') ?> Modifier</span>
                            </summary>
                            <form class="form-grid edit-panel" method="post" action="<?= e(url('/admin/offres/' . (int) $pr['id'])) ?>" enctype="multipart/form-data">
                                <?= csrf_field() ?>
                                <?= partial('promotion-fields', ['pr' => $pr, 'sfx' => '-' . (int) $pr['id'], 'categories' => $categories, 'products' => $products]) ?>
                                <div class="row-actions">
                                    <button class="btn" type="submit">Enregistrer</button>
                                    <button class="btn btn-danger" type="submit" form="del-promo-<?= (int) $pr['id'] ?>">Supprimer</button>
                                </div>
                            </form>
                        </details>
                        <form id="del-promo-<?= (int) $pr['id'] ?>" method="post" action="<?= e(url('/admin/offres/' . (int) $pr['id'] . '/supprimer')) ?>" data-confirm="Supprimer l'offre « <?= e($pr['title']) ?> » ?" hidden><?= csrf_field() ?></form>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php else: ?>
            <p class="muted small">Aucune offre. Créez-en une ci-contre.</p>
        <?php endif; ?>
    </section>
    <section class="panel" aria-labelledby="n-title">
        <div class="panel-head"><h2 id="n-title">Nouvelle offre</h2></div>
        <form class="form-grid" method="post" action="<?= e(url('/admin/offres')) ?>" enctype="multipart/form-data" data-once>
            <?= csrf_field() ?>
            <?= partial('promotion-fields', ['pr' => [], 'sfx' => '-new', 'categories' => $categories, 'products' => $products]) ?>
            <div><button class="btn" type="submit">Créer l'offre</button></div>
        </form>
    </section>
</div>
