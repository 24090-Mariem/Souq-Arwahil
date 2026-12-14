<?php /** @var array $result @var string $q @var string $status */
$tabs = ['' => 'Tous', 'active' => 'En vente', 'draft' => 'Brouillons', 'rupture' => 'En rupture', 'archived' => 'Archivés'];
?>
<div class="dash-head"><div><h1>Produits</h1><p><?= (int) $result['total'] ?> produit<?= $result['total'] > 1 ? 's' : '' ?>, toutes boutiques confondues. Les vendeurs publient eux-mêmes ; vous pouvez corriger, réattribuer ou archiver.</p></div></div>
<nav class="tabs" aria-label="Filtrer par statut">
    <?php foreach ($tabs as $k => $label): ?>
        <a href="<?= e(url('/admin/produits', ['statut' => $k, 'q' => $q])) ?>" <?= $status === $k ? 'aria-current="page"' : '' ?>><?= e($label) ?></a>
    <?php endforeach; ?>
</nav>
<form class="filters-bar" method="get" action="<?= e(url('/admin/produits')) ?>" role="search">
    <?php if ($status !== ''): ?><input type="hidden" name="statut" value="<?= e($status) ?>"><?php endif; ?>
    <label class="sr-only" for="aq">Rechercher</label>
    <input class="input" id="aq" type="search" name="q" value="<?= e($q) ?>" placeholder="Produit ou boutique">
    <button class="btn btn-secondary" type="submit">Rechercher</button>
</form>
<?php if ($result['items']): ?>
<div class="table-wrap">
    <table class="table">
        <thead><tr><th scope="col">Produit</th><th scope="col">Boutique</th><th scope="col">Catégorie</th><th scope="col">Statut</th><th scope="col" class="num">Prix</th><th scope="col" class="num">Stock</th><th scope="col"><span class="sr-only">Actions</span></th></tr></thead>
        <tbody>
        <?php foreach ($result['items'] as $p): ?>
            <tr>
                <td><div class="cell-main">
                    <img class="thumb" src="<?= e(upload_url($p['image'])) ?>" alt="" loading="lazy" width="44" height="54">
                    <a href="<?= e(url('/admin/produits/' . (int) $p['id'] . '/modifier')) ?>"><?= e($p['name']) ?></a>
                </div></td>
                <td><?= e($p['shop_name'] ?? '—') ?></td>
                <td><?= e($p['category_name'] ?? '—') ?></td>
                <td><?= partial('status', ['value' => $p['status'], 'kind' => 'product']) ?></td>
                <td class="num"><?= money($p['price']) ?></td>
                <td class="num"><?= (int) $p['stock'] === 0 ? '<span class="badge badge-err">0</span>' : (int) $p['stock'] ?></td>
                <td><div class="row-actions">
                    <?php if ($p['status'] === 'active'): ?><a class="btn btn-ghost btn-sm" href="<?= e(url('/produit/' . (int) $p['id'])) ?>" aria-label="Voir <?= e($p['name']) ?> sur le site"><?= icon('eye', 'icon-sm') ?></a><?php endif; ?>
                    <a class="btn btn-ghost btn-sm" href="<?= e(url('/admin/produits/' . (int) $p['id'] . '/modifier')) ?>" aria-label="Modifier <?= e($p['name']) ?>"><?= icon('edit', 'icon-sm') ?></a>
                </div></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?= partial('pagination', ['page' => $result['page'], 'pages' => $result['pages'], 'path' => '/admin/produits']) ?>
<?php else: ?>
    <div class="empty"><?= icon('package') ?><h2>Aucun produit</h2><p><?= $q !== '' || $status !== '' ? 'Aucun résultat pour ce filtre.' : 'Les produits publiés par les vendeurs apparaîtront ici.' ?></p></div>
<?php endif; ?>
