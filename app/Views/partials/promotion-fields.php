<?php
/** Champs du formulaire d'offre. @var array $pr (vide = création) @var string $sfx suffixe d'id unique @var array $categories @var array $products */
$isNew = !$pr;
$v = static fn (string $k, string $d = '') => $isNew ? old($k, $d) : (string) ($pr[$k] ?? $d);
$scope = $v('scope', 'banner');
?>
<div class="field"><label for="pt<?= $sfx ?>">Titre</label><input class="input" id="pt<?= $sfx ?>" name="title" required maxlength="150" value="<?= e($v('title')) ?>"<?= $isNew ? aria_for('title') : '' ?>><?= $isNew ? error_for('title') : '' ?></div>
<div class="field"><label for="pd<?= $sfx ?>">Description (facultative)</label><textarea class="textarea" id="pd<?= $sfx ?>" name="description" rows="2" maxlength="1000"><?= e($v('description')) ?></textarea></div>
<div class="form-grid cols-2">
    <div class="field">
        <label for="ps<?= $sfx ?>">Type d'offre</label>
        <select class="select" id="ps<?= $sfx ?>" name="scope" data-scope-select>
            <option value="banner" <?= $scope === 'banner' ? 'selected' : '' ?>>Annonce seule (sans remise)</option>
            <option value="all" <?= $scope === 'all' ? 'selected' : '' ?>>Remise sur tout le catalogue</option>
            <option value="category" <?= $scope === 'category' ? 'selected' : '' ?>>Remise sur une catégorie</option>
            <option value="product" <?= $scope === 'product' ? 'selected' : '' ?>>Remise sur un produit</option>
        </select>
    </div>
    <div class="field" data-scope="all category product">
        <label for="pp<?= $sfx ?>">Remise (%)</label>
        <input class="input" id="pp<?= $sfx ?>" name="discount_percent" type="number" min="1" max="90" value="<?= e($v('discount_percent')) ?>"<?= $isNew ? aria_for('discount_percent') : '' ?>>
        <?= $isNew ? error_for('discount_percent') : '' ?>
    </div>
    <div class="field" data-scope="category">
        <label for="pc<?= $sfx ?>">Catégorie</label>
        <select class="select" id="pc<?= $sfx ?>" name="category_id">
            <option value="">Choisir…</option>
            <?php foreach ($categories as $c): ?><option value="<?= (int) $c['id'] ?>" <?= (int) $v('category_id', '0') === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?>
        </select>
        <?= $isNew ? error_for('category_id') : '' ?>
    </div>
    <div class="field" data-scope="product">
        <label for="pr<?= $sfx ?>">Produit</label>
        <select class="select" id="pr<?= $sfx ?>" name="product_id">
            <option value="">Choisir…</option>
            <?php foreach ($products as $p): ?><option value="<?= (int) $p['id'] ?>" <?= (int) $v('product_id', '0') === (int) $p['id'] ? 'selected' : '' ?>><?= e($p['name']) ?></option><?php endforeach; ?>
        </select>
        <?= $isNew ? error_for('product_id') : '' ?>
    </div>
    <div class="field"><label for="pa<?= $sfx ?>">Début (facultatif)</label><input class="input" id="pa<?= $sfx ?>" name="starts_at" type="date" value="<?= e($v('starts_at')) ?>"></div>
    <div class="field"><label for="pb<?= $sfx ?>">Fin (facultative)</label><input class="input" id="pb<?= $sfx ?>" name="ends_at" type="date" value="<?= e($v('ends_at')) ?>"<?= $isNew ? aria_for('ends_at') : '' ?>><?= $isNew ? error_for('ends_at') : '' ?></div>
</div>
<div class="field">
    <label for="pi<?= $sfx ?>">Image (facultative)</label>
    <?php if (!$isNew && $pr['image_path']): ?>
        <img class="thumb-lg" src="<?= e(upload_url($pr['image_path'])) ?>" alt="Image actuelle" loading="lazy">
        <label class="check"><input type="checkbox" name="remove_image" value="1"> Retirer l'image actuelle</label>
    <?php endif; ?>
    <input class="input" id="pi<?= $sfx ?>" name="image" type="file" accept="image/jpeg,image/png,image/webp"<?= $isNew ? aria_for('image') : '' ?>>
    <?= $isNew ? error_for('image') : '' ?>
</div>
<label class="check"><input type="checkbox" name="is_active" value="1" <?= $isNew || $pr['is_active'] ? 'checked' : '' ?>> Offre active</label>
