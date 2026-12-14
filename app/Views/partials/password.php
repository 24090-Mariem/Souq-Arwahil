<?php /** @var string $name @var string $label @var string $autocomplete @var string|null $hint */ $id = 'pw-' . $name; ?>
<div class="field">
    <label for="<?= e($id) ?>"><?= e($label) ?></label>
    <div class="password-field">
        <input class="input" id="<?= e($id) ?>" name="<?= e($name) ?>" type="password" required autocomplete="<?= e($autocomplete ?? 'current-password') ?>"<?= ($minlength ?? 0) ? ' minlength="' . (int) $minlength . '"' : '' ?><?= aria_for($name) ?>>
        <button type="button" data-password-toggle="<?= e($id) ?>" aria-pressed="false" aria-label="Afficher le mot de passe"><?= icon('eye', 'icon-sm') ?></button>
    </div>
    <?php if (!empty($hint)): ?><p class="hint"><?= e($hint) ?></p><?php endif; ?>
    <?= error_for($name) ?>
</div>
