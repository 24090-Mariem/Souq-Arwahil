<?php
/** @var ?array $product @var array $images @var array $categories @var string $action @var string $cancel @var ?array $vendors @var bool $adminMode */
$p = $product ?? [];
$adminMode = $adminMode ?? false;
$max = \App\Services\ProductService::MAX_IMAGES;
?>
<div class="dash-head">
    <div>
        <p><a href="<?= e(url($cancel)) ?>"><?= $adminMode ? 'Produits' : 'Mes produits' ?></a></p>
        <h1><?= $product ? 'Modifier le produit' : 'Nouveau produit' ?></h1>
        <?php if ($product && $adminMode): ?><p>Boutique : <?= e($product['shop_name'] ?? '—') ?></p><?php endif; ?>
    </div>
    <?php if ($product && $product['status'] === 'active'): ?><div class="actions"><a class="btn btn-secondary" href="<?= e(url('/produit/' . (int) $product['id'])) ?>"><?= icon('eye', 'icon-sm') ?> Voir sur le site</a></div><?php endif; ?>
</div>

<form class="grid-2" method="post" action="<?= e(url($action)) ?>" enctype="multipart/form-data" data-once novalidate>
    <?= csrf_field() ?>
    <div>
        <section class="panel form-grid" aria-labelledby="g-title">
            <h2 id="g-title" class="h3">Informations</h2>
            <div class="field">
                <label for="name">Nom du produit</label>
                <input class="input" id="name" name="name" required maxlength="150" value="<?= e(old('name', $p['name'] ?? '')) ?>"<?= aria_for('name') ?>>
                <?= error_for('name') ?>
            </div>
            <div class="field">
                <label for="description">Description</label>
                <textarea class="textarea" id="description" name="description" required maxlength="5000" rows="7" placeholder="Matière, technique, dimensions, région d'origine, entretien…"<?= aria_for('description') ?>><?= e(old('description', $p['description'] ?? '')) ?></textarea>
                <?= error_for('description') ?>
            </div>
            <div class="form-grid cols-2">
                <div class="field">
                    <label for="price">Prix (MRU)</label>
                    <input class="input" id="price" name="price" required inputmode="decimal" value="<?= e(old('price', isset($p['price']) ? rtrim(rtrim((string) $p['price'], '0'), '.') : '')) ?>"<?= aria_for('price') ?>>
                    <?= error_for('price') ?>
                </div>
                <div class="field">
                    <label for="stock">Quantité en stock</label>
                    <input class="input" id="stock" name="stock" type="number" required min="0" max="100000" inputmode="numeric" value="<?= e(old('stock', (string) ($p['stock'] ?? '1'))) ?>"<?= aria_for('stock') ?>>
                    <?= error_for('stock') ?>
                </div>
            </div>
        </section>

        <section class="panel form-grid" aria-labelledby="img-title">
            <h2 id="img-title" class="h3">Photos</h2>
            <?php if ($images): ?>
                <div class="image-list">
                    <?php foreach ($images as $i => $img): ?>
                        <figure>
                            <img src="<?= e(upload_url($img['path'])) ?>" alt="Photo <?= $i + 1 ?>" width="112" height="140" loading="lazy">
                            <?php if (count($images) > 1): ?>
                                <button class="btn btn-danger btn-sm" type="submit" form="del-img-<?= (int) $img['id'] ?>">Supprimer</button>
                            <?php else: ?>
                                <small class="muted">Photo principale</small>
                            <?php endif; ?>
                        </figure>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            <?php if (count($images) < $max): ?>
                <div class="field">
                    <label for="images"><?= $images ? 'Ajouter des photos' : 'Photos du produit' ?></label>
                    <input class="input" id="images" name="images[]" type="file" accept="image/jpeg,image/png,image/webp" multiple <?= $images ? '' : 'required' ?> data-preview="img-preview"<?= aria_for('images') ?>>
                    <p class="hint">JPEG, PNG ou WebP, 5 Mo maximum chacune, 300 × 300 pixels minimum. <?= $max ?> photos au total. La première sert de photo principale.</p>
                    <div class="preview-grid" id="img-preview"></div>
                    <?= error_for('images') ?>
                </div>
            <?php else: ?>
                <p class="hint">Nombre maximal de photos atteint (<?= $max ?>).</p>
            <?php endif; ?>
        </section>
    </div>

    <div>
        <section class="panel form-grid" aria-labelledby="pub-title">
            <h2 id="pub-title" class="h3">Publication</h2>
            <?php if ($adminMode): ?>
                <div class="field">
                    <label for="vendor_id">Boutique</label>
                    <select class="select" id="vendor_id" name="vendor_id"<?= aria_for('vendor_id') ?>>
                        <?php foreach ($vendors as $v): ?>
                            <option value="<?= (int) $v['id'] ?>" <?= (int) old('vendor_id', (string) $p['vendor_id']) === (int) $v['id'] ? 'selected' : '' ?>><?= e($v['shop_name']) ?><?= $v['status'] !== 'active' ? ' (' . ($v['status'] === 'pending' ? 'en attente' : 'suspendue') . ')' : '' ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?= error_for('vendor_id') ?>
                </div>
            <?php endif; ?>
            <div class="field">
                <label for="category_id">Catégorie</label>
                <select class="select" id="category_id" name="category_id" required<?= aria_for('category_id') ?>>
                    <option value="">Choisir…</option>
                    <?php foreach ($categories as $c): ?>
                        <option value="<?= (int) $c['id'] ?>" <?= (int) old('category_id', (string) ($p['category_id'] ?? 0)) === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
                    <?php endforeach; ?>
                </select>
                <?= error_for('category_id') ?>
            </div>
            <fieldset class="form-grid">
                <legend class="label">Visibilité</legend>
                <?php $st = old('status', $p['status'] ?? 'active'); ?>
                <label class="radio-card"><input type="radio" name="status" value="active" <?= $st === 'active' ? 'checked' : '' ?>><span><strong>En vente</strong><span class="small muted">Visible dans le catalogue.</span></span></label>
                <label class="radio-card"><input type="radio" name="status" value="draft" <?= $st === 'draft' ? 'checked' : '' ?>><span><strong>Brouillon</strong><span class="small muted">Masqué, vous pouvez le compléter plus tard.</span></span></label>
                <?php if ($adminMode): ?>
                    <label class="radio-card"><input type="radio" name="status" value="archived" <?= $st === 'archived' ? 'checked' : '' ?>><span><strong>Archivé</strong><span class="small muted">Retiré de la vente (modération).</span></span></label>
                <?php endif; ?>
            </fieldset>
            <button class="btn btn-lg btn-block" type="submit" data-busy="Enregistrement…"><?= $product ? 'Enregistrer les modifications' : 'Publier le produit' ?></button>
            <a class="btn btn-ghost btn-block" href="<?= e(url($cancel)) ?>">Annuler</a>
        </section>
    </div>
</form>

<?php foreach ($images as $img): if (count($images) > 1 && !empty($imageDeleteBase)): ?>
    <form id="del-img-<?= (int) $img['id'] ?>" method="post" action="<?= e(url($imageDeleteBase . (int) $img['id'] . '/supprimer')) ?>" data-confirm="Supprimer cette photo ?" hidden>
        <?= csrf_field() ?>
    </form>
<?php endif; endforeach; ?>
