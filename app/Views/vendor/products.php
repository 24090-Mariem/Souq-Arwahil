<?php /** @var array $result @var string $q @var string $status */
$tabs = ['' => 'Tous', 'active' => 'En vente', 'draft' => 'Brouillons', 'rupture' => 'En rupture', 'archived' => 'Archivés'];
?>
<div class="dash-head">
    <div><h1>Mes produits</h1><p><?= (int) $result['total'] ?> produit<?= $result['total'] > 1 ? 's' : '' ?></p></div>
    <div class="actions"><a class="btn" href="<?= e(url('/vendeur/produits/nouveau')) ?>"><?= icon('plus', 'icon-sm') ?> Ajouter un produit</a></div>
</div>
<nav class="tabs" aria-label="Filtrer par statut">
    <?php foreach ($tabs as $k => $label): ?>
        <a href="<?= e(url('/vendeur/produits', ['statut' => $k, 'q' => $q])) ?>" <?= $status === $k ? 'aria-current="page"' : '' ?>><?= e($label) ?></a>
    <?php endforeach; ?>
</nav>
<form class="filters-bar" method="get" action="<?= e(url('/vendeur/produits')) ?>" role="search">
    <?php if ($status !== ''): ?><input type="hidden" name="statut" value="<?= e($status) ?>"><?php endif; ?>
    <label class="sr-only" for="pq">Rechercher</label>
    <input class="input" id="pq" type="search" name="q" value="<?= e($q) ?>" placeholder="Nom du produit">
    <button class="btn btn-secondary" type="submit">Rechercher</button>
</form>

<?php if ($result['items']): ?>
<div class="table-wrap">
    <table class="table">
        <thead><tr><th scope="col">Produit</th><th scope="col">Catégorie</th><th scope="col">Statut</th><th scope="col" class="num">Prix</th><th scope="col">Stock</th><th scope="col"><span class="sr-only">Actions</span></th></tr></thead>
        <tbody>
        <?php foreach ($result['items'] as $p): ?>
            <tr>
                <td><div class="cell-main">
                    <img class="thumb" src="<?= e(upload_url($p['image'])) ?>" alt="" loading="lazy" width="44" height="54">
                    <a href="<?= e(url('/vendeur/produits/' . (int) $p['id'] . '/modifier')) ?>"><?= e($p['name']) ?></a>
                </div></td>
                <td><?= e($p['category_name'] ?? '—') ?></td>
                <td><?= partial('status', ['value' => $p['status'], 'kind' => 'product']) ?></td>
                <td class="num"><?= money($p['price']) ?></td>
                <td>
                    <?php if ($p['status'] !== 'archived'): ?>
                    <form class="inline-form" method="post" action="<?= e(url('/vendeur/produits/' . (int) $p['id'] . '/stock')) ?>">
                        <?= csrf_field() ?>
                        <label class="sr-only" for="s<?= (int) $p['id'] ?>">Stock de <?= e($p['name']) ?></label>
                        <input class="input" id="s<?= (int) $p['id'] ?>" name="stock" type="number" min="0" max="100000" value="<?= (int) $p['stock'] ?>" inputmode="numeric">
                        <button class="btn btn-secondary btn-sm" type="submit">OK</button>
                    </form>
                    <?php else: ?><?= (int) $p['stock'] ?><?php endif; ?>
                </td>
                <td><div class="row-actions">
                    <?php if ($p['status'] === 'active'): ?><a class="btn btn-ghost btn-sm" href="<?= e(url('/produit/' . (int) $p['id'])) ?>" aria-label="Voir <?= e($p['name']) ?> sur le site"><?= icon('eye', 'icon-sm') ?></a><?php endif; ?>
                    <?php if ($p['status'] !== 'archived'): ?>
                        <a class="btn btn-ghost btn-sm" href="<?= e(url('/vendeur/produits/' . (int) $p['id'] . '/modifier')) ?>" aria-label="Modifier <?= e($p['name']) ?>"><?= icon('edit', 'icon-sm') ?></a>
                        <form method="post" action="<?= e(url('/vendeur/produits/' . (int) $p['id'] . '/supprimer')) ?>" data-confirm="Supprimer « <?= e($p['name']) ?> » ? S'il a déjà été commandé, il sera archivé.">
                            <?= csrf_field() ?>
                            <button class="btn btn-ghost btn-sm" type="submit" aria-label="Supprimer <?= e($p['name']) ?>"><?= icon('trash', 'icon-sm') ?></button>
                        </form>
                    <?php endif; ?>
                </div></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?= partial('pagination', ['page' => $result['page'], 'pages' => $result['pages'], 'path' => '/vendeur/produits']) ?>
<?php else: ?>
    <div class="empty"><?= icon('package') ?><h2><?= $q !== '' || $status !== '' ? 'Aucun produit ne correspond' : 'Votre boutique est vide' ?></h2><p>Ajoutez votre premier produit avec quelques photos, un prix et le stock disponible.</p><a class="btn" href="<?= e(url('/vendeur/produits/nouveau')) ?>">Ajouter un produit</a></div>
<?php endif; ?>
