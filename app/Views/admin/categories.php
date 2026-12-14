<?php /** @var array $categories */ ?>
<div class="dash-head"><div><h1>Catégories</h1><p>L'ordre d'affichage suit la position (du plus petit au plus grand). Une catégorie qui contient des produits ne peut pas être supprimée : désactivez-la.</p></div></div>

<div class="grid-2">
    <section class="panel" aria-labelledby="l-title">
        <div class="panel-head"><h2 id="l-title">Catégories existantes</h2></div>
        <?php if ($categories): ?>
            <ul class="edit-list">
                <?php foreach ($categories as $c): ?>
                    <li>
                        <details class="edit-row">
                            <summary>
                                <img class="thumb" src="<?= e(upload_url($c['image_path'])) ?>" alt="" width="44" height="44" loading="lazy">
                                <span><strong><?= e($c['name']) ?></strong><br><small class="muted"><?= (int) $c['product_count'] ?> produit(s) — position <?= (int) $c['position'] ?></small></span>
                                <?= $c['is_active'] ? '<span class="badge badge-ok">Visible</span>' : '<span class="badge">Masquée</span>' ?>
                                <span class="btn btn-ghost btn-sm"><?= icon('edit', 'icon-sm') ?> Modifier</span>
                            </summary>
                            <form class="form-grid edit-panel" method="post" action="<?= e(url('/admin/categories/' . (int) $c['id'])) ?>" enctype="multipart/form-data">
                                <?= csrf_field() ?>
                                <div class="form-grid cols-2">
                                    <div class="field"><label for="cn<?= (int) $c['id'] ?>">Nom</label><input class="input" id="cn<?= (int) $c['id'] ?>" name="name" required maxlength="100" value="<?= e($c['name']) ?>"></div>
                                    <div class="field"><label for="cp<?= (int) $c['id'] ?>">Position</label><input class="input" id="cp<?= (int) $c['id'] ?>" name="position" type="number" min="0" max="999" value="<?= (int) $c['position'] ?>"></div>
                                </div>
                                <div class="field"><label for="cd<?= (int) $c['id'] ?>">Description</label><textarea class="textarea" id="cd<?= (int) $c['id'] ?>" name="description" rows="3" maxlength="2000"><?= e($c['description'] ?? '') ?></textarea></div>
                                <div class="field"><label for="ci<?= (int) $c['id'] ?>">Remplacer l'image</label><input class="input" id="ci<?= (int) $c['id'] ?>" name="image" type="file" accept="image/jpeg,image/png,image/webp"></div>
                                <label class="check"><input type="checkbox" name="is_active" value="1" <?= $c['is_active'] ? 'checked' : '' ?>> Visible sur le site</label>
                                <div class="row-actions">
                                    <button class="btn" type="submit">Enregistrer</button>
                                    <?php if ((int) $c['product_count'] === 0): ?>
                                        <button class="btn btn-danger" type="submit" form="del-cat-<?= (int) $c['id'] ?>">Supprimer</button>
                                    <?php endif; ?>
                                </div>
                            </form>
                        </details>
                        <?php if ((int) $c['product_count'] === 0): ?>
                            <form id="del-cat-<?= (int) $c['id'] ?>" method="post" action="<?= e(url('/admin/categories/' . (int) $c['id'] . '/supprimer')) ?>" data-confirm="Supprimer la catégorie « <?= e($c['name']) ?> » ?" hidden><?= csrf_field() ?></form>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php else: ?>
            <p class="muted small">Aucune catégorie. Créez la première ci-contre.</p>
        <?php endif; ?>
    </section>
    <section class="panel" aria-labelledby="n-title">
        <div class="panel-head"><h2 id="n-title">Nouvelle catégorie</h2></div>
        <form class="form-grid" method="post" action="<?= e(url('/admin/categories')) ?>" enctype="multipart/form-data" data-once>
            <?= csrf_field() ?>
            <div class="field"><label for="name">Nom</label><input class="input" id="name" name="name" required maxlength="100" value="<?= e(old('name')) ?>"<?= aria_for('name') ?>><?= error_for('name') ?></div>
            <div class="field"><label for="description">Description</label><textarea class="textarea" id="description" name="description" rows="3" maxlength="2000"><?= e(old('description')) ?></textarea></div>
            <div class="field"><label for="position">Position</label><input class="input" id="position" name="position" type="number" min="0" max="999" value="<?= e(old('position', '0')) ?>"<?= aria_for('position') ?>><?= error_for('position') ?></div>
            <div class="field"><label for="image">Image</label><input class="input" id="image" name="image" type="file" accept="image/jpeg,image/png,image/webp"<?= aria_for('image') ?>><?= error_for('image') ?></div>
            <label class="check"><input type="checkbox" name="is_active" value="1" checked> Visible sur le site</label>
            <div><button class="btn" type="submit">Créer la catégorie</button></div>
        </form>
    </section>
</div>
