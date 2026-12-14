<?php /** @var array $vendors @var string $status @var string $q @var array $counts */
$tabs = ['' => ['Toutes', array_sum($counts)], 'pending' => ['En attente', $counts['pending'] ?? 0], 'active' => ['Actives', $counts['active'] ?? 0], 'suspended' => ['Suspendues', $counts['suspended'] ?? 0]];
?>
<div class="dash-head">
    <div><h1>Vendeurs</h1><p>Validez les demandes, suspendez une boutique, définissez ses catégories autorisées.</p></div>
    <div class="actions"><a class="btn" href="<?= e(url('/admin/vendeurs/nouveau')) ?>"><?= icon('plus', 'icon-sm') ?> Créer une boutique</a></div>
</div>
<nav class="tabs" aria-label="Filtrer par statut">
    <?php foreach ($tabs as $k => [$label, $n]): ?>
        <a href="<?= e(url('/admin/vendeurs', ['statut' => $k, 'q' => $q])) ?>" <?= $status === $k ? 'aria-current="page"' : '' ?>><?= e($label) ?> <span class="pill"><?= (int) $n ?></span></a>
    <?php endforeach; ?>
</nav>
<form class="filters-bar" method="get" action="<?= e(url('/admin/vendeurs')) ?>" role="search">
    <?php if ($status !== ''): ?><input type="hidden" name="statut" value="<?= e($status) ?>"><?php endif; ?>
    <label class="sr-only" for="vq">Rechercher</label>
    <input class="input" id="vq" type="search" name="q" value="<?= e($q) ?>" placeholder="Boutique, nom ou e-mail">
    <button class="btn btn-secondary" type="submit">Rechercher</button>
</form>
<?php if ($vendors): ?>
<div class="table-wrap">
    <table class="table">
        <thead><tr><th scope="col">Boutique</th><th scope="col">Contact</th><th scope="col" class="num">Produits</th><th scope="col" class="num">Ventes</th><th scope="col">Statut</th><th scope="col"><span class="sr-only">Actions</span></th></tr></thead>
        <tbody>
        <?php foreach ($vendors as $v): ?>
            <tr>
                <td><div class="cell-main">
                    <img class="thumb" src="<?= e(upload_url($v['avatar_path'])) ?>" alt="" loading="lazy" width="44" height="54">
                    <span><a href="<?= e(url('/admin/vendeurs/' . (int) $v['id'] . '/modifier')) ?>"><strong><?= e($v['shop_name']) ?></strong></a><?= $v['is_featured'] ? ' <span class="badge badge-info">En vitrine</span>' : '' ?><br><small class="muted"><?= e($v['city'] ?? '') ?></small></span>
                </div></td>
                <td><?= e($v['name']) ?><br><small class="muted"><?= e($v['email']) ?><?= $v['phone'] ? ' — ' . e($v['phone']) : '' ?></small></td>
                <td class="num"><?= (int) $v['product_count'] ?></td>
                <td class="num"><?= money($v['revenue']) ?></td>
                <td><?= partial('status', ['value' => $v['status'], 'kind' => 'user']) ?></td>
                <td><div class="row-actions">
                    <?php if ($v['status'] === 'pending'): ?>
                        <form method="post" action="<?= e(url('/admin/vendeurs/' . (int) $v['id'] . '/approuver')) ?>" data-confirm="Approuver la boutique « <?= e($v['shop_name']) ?> » ?">
                            <?= csrf_field() ?><button class="btn btn-sm" type="submit">Approuver</button>
                        </form>
                    <?php else: ?>
                        <?= partial('user-status-form', ['u' => $v]) ?>
                    <?php endif; ?>
                    <a class="btn btn-ghost btn-sm" href="<?= e(url('/admin/vendeurs/' . (int) $v['id'] . '/modifier')) ?>" aria-label="Modifier <?= e($v['shop_name']) ?>"><?= icon('edit', 'icon-sm') ?></a>
                </div></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php else: ?>
    <div class="empty"><?= icon('store') ?><h2>Aucune boutique</h2><p><?= $q !== '' || $status !== '' ? 'Aucun résultat pour ce filtre.' : 'Créez une boutique ou attendez les premières demandes.' ?></p></div>
<?php endif; ?>
