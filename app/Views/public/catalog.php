<?php
/** @var array|null $category @var array $categories @var array $filters @var array $result @var array $favoriteIds */
$base = $category ? '/categorie/' . $category['slug'] : '/catalogue';
$keep = array_filter(['q' => $filters['q'], 'min' => $filters['min'], 'max' => $filters['max'], 'dispo' => $filters['in_stock'] ? '1' : null, 'tri' => $filters['sort'] !== 'recent' ? $filters['sort'] : null]);
$without = static function (string $key) use ($keep, $base): string {
    $q = $keep;
    unset($q[$key]);
    return url($base, $q);
};
?>
<div class="container page-head">
    <nav aria-label="Fil d'Ariane">
        <ol class="breadcrumb">
            <li><a href="<?= e(url('/')) ?>">Accueil</a></li>
            <?php if ($category): ?><li><a href="<?= e(url('/catalogue')) ?>">Catalogue</a></li><li aria-current="page"><?= e($category['name']) ?></li>
            <?php else: ?><li aria-current="page">Catalogue</li><?php endif; ?>
        </ol>
    </nav>
    <h1><?= e($category['name'] ?? ($filters['q'] !== '' ? 'Résultats pour « ' . $filters['q'] . ' »' : 'Tout le catalogue')) ?></h1>
    <?php if (!empty($category['description'])): ?><p><?= e($category['description']) ?></p><?php endif; ?>
</div>

<div class="container catalog-layout">
    <aside class="filters" id="filters" aria-label="Filtres">
        <section>
            <h2>Catégories</h2>
            <ul class="filter-list">
                <li><a href="<?= e(url('/catalogue', array_diff_key($keep, ['page' => 1]))) ?>" <?= !$category ? 'aria-current="page"' : '' ?>>Toutes</a></li>
                <?php foreach ($categories as $c): ?>
                    <li><a href="<?= e(url('/categorie/' . $c['slug'], $keep)) ?>" <?= $category && (int) $category['id'] === (int) $c['id'] ? 'aria-current="page"' : '' ?>><?= e($c['name']) ?> <span><?= (int) $c['product_count'] ?></span></a></li>
                <?php endforeach; ?>
            </ul>
        </section>
        <form method="get" action="<?= e(url($base)) ?>" class="form-grid">
            <?php if ($filters['q'] !== ''): ?><input type="hidden" name="q" value="<?= e($filters['q']) ?>"><?php endif; ?>
            <?php if ($filters['sort'] !== 'recent'): ?><input type="hidden" name="tri" value="<?= e($filters['sort']) ?>"><?php endif; ?>
            <fieldset>
                <legend class="label">Prix (MRU)</legend>
                <div class="price-range">
                    <div><label class="sr-only" for="min">Prix minimum</label><input class="input" id="min" name="min" type="number" min="0" step="1" inputmode="numeric" placeholder="Min" value="<?= e($filters['min']) ?>"></div>
                    <div><label class="sr-only" for="max">Prix maximum</label><input class="input" id="max" name="max" type="number" min="0" step="1" inputmode="numeric" placeholder="Max" value="<?= e($filters['max']) ?>"></div>
                </div>
            </fieldset>
            <label class="check"><input type="checkbox" name="dispo" value="1" <?= $filters['in_stock'] ? 'checked' : '' ?>> Disponible uniquement</label>
            <button class="btn btn-secondary" type="submit">Appliquer les filtres</button>
        </form>
    </aside>

    <div>
        <div class="toolbar">
            <p><?= (int) $result['total'] ?> produit<?= $result['total'] > 1 ? 's' : '' ?></p>
            <div class="filters-bar">
                <button class="btn btn-secondary btn-sm filter-toggle" type="button" data-toggle="filters" aria-controls="filters" aria-expanded="false"><?= icon('filter', 'icon-sm') ?> Filtres</button>
                <form method="get" action="<?= e(url($base)) ?>">
                    <?php foreach (array_diff_key($keep, ['tri' => 1]) as $k => $v): ?><input type="hidden" name="<?= e($k) ?>" value="<?= e($v) ?>"><?php endforeach; ?>
                    <label class="sr-only" for="tri">Trier par</label>
                    <select class="select" id="tri" name="tri" data-autosubmit>
                        <?php foreach (\App\Models\Product::SORTS as $k => $label): ?>
                            <option value="<?= e($k) ?>" <?= $filters['sort'] === $k ? 'selected' : '' ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <noscript><button class="btn btn-secondary btn-sm" type="submit">Trier</button></noscript>
                </form>
            </div>
        </div>

        <?php $chips = array_intersect_key($keep, ['q' => 1, 'min' => 1, 'max' => 1, 'dispo' => 1]); ?>
        <?php if ($chips): ?>
            <div class="active-filters" aria-label="Filtres actifs">
                <?php foreach ($chips as $k => $v): ?>
                    <a class="chip" href="<?= e($without($k)) ?>">
                        <?= e(match ($k) { 'q' => '« ' . $v . ' »', 'min' => 'Dès ' . $v . ' MRU', 'max' => 'Jusqu\'à ' . $v . ' MRU', default => 'Disponible' }) ?>
                        <?= icon('x', 'icon-sm', 'Retirer ce filtre') ?>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <?php if ($result['items']): ?>
            <div class="product-grid">
                <?php foreach ($result['items'] as $p): ?>
                    <?= partial('product-card', ['p' => $p, 'favoriteIds' => $favoriteIds]) ?>
                <?php endforeach; ?>
            </div>
            <?= partial('pagination', ['page' => $result['page'], 'pages' => $result['pages'], 'path' => $base]) ?>
        <?php else: ?>
            <div class="empty">
                <?= icon('search') ?>
                <h2>Aucun produit ne correspond</h2>
                <p>Essayez un autre mot, élargissez la fourchette de prix ou parcourez toutes les catégories.</p>
                <a class="btn btn-secondary" href="<?= e(url('/catalogue')) ?>">Voir tout le catalogue</a>
            </div>
        <?php endif; ?>
    </div>
</div>
