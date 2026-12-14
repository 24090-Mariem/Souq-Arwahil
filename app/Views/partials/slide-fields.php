<?php /** @var array $sl @var string $sfx */ $isNew = !$sl; $v = static fn (string $k, string $d = '') => $isNew ? old($k, $d) : (string) ($sl[$k] ?? $d); ?>
<div class="field">
    <label for="si<?= $sfx ?>"><?= $isNew ? 'Image' : 'Remplacer l\'image' ?></label>
    <input class="input" id="si<?= $sfx ?>" name="image" type="file" accept="image/jpeg,image/png,image/webp" <?= $isNew ? 'required' : '' ?><?= $isNew ? aria_for('slide_image') : '' ?>>
    <p class="hint">Format portrait (4:5) recommandé, 600 pixels de côté au minimum.</p>
    <?= $isNew ? error_for('slide_image') : '' ?>
</div>
<div class="form-grid cols-2">
    <div class="field"><label for="st<?= $sfx ?>">Titre (facultatif)</label><input class="input" id="st<?= $sfx ?>" name="title" maxlength="150" value="<?= e($v('title')) ?>"></div>
    <div class="field"><label for="ss<?= $sfx ?>">Sous-titre (facultatif)</label><input class="input" id="ss<?= $sfx ?>" name="subtitle" maxlength="255" value="<?= e($v('subtitle')) ?>"></div>
    <div class="field"><label for="sl<?= $sfx ?>">Lien (chemin du site)</label><input class="input" id="sl<?= $sfx ?>" name="link_url" maxlength="255" placeholder="/categorie/bijoux" value="<?= e($v('link_url')) ?>"<?= $isNew ? aria_for('link_url') : '' ?>><?= $isNew ? error_for('link_url') : '' ?></div>
    <div class="field"><label for="sp<?= $sfx ?>">Position</label><input class="input" id="sp<?= $sfx ?>" name="position" type="number" min="0" max="99" value="<?= e($v('position', '0')) ?>"></div>
</div>
<label class="check"><input type="checkbox" name="is_active" value="1" <?= $isNew || $sl['is_active'] ? 'checked' : '' ?>> Afficher sur l'accueil</label>
