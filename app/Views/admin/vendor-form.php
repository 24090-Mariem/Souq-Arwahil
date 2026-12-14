<?php /** @var ?array $vendor @var array $categories @var array $allowed */
$v = $vendor ?? [];
$action = $vendor ? '/admin/vendeurs/' . (int) $vendor['id'] : '/admin/vendeurs';
$oldCats = old_array('categories') ?? $allowed;
$val = static fn (string $k) => old($k, (string) ($v[$k] ?? ''));
?>
<div class="dash-head">
    <div>
        <p><a href="<?= e(url('/admin/vendeurs')) ?>">Vendeurs</a></p>
        <h1><?= $vendor ? e($vendor['shop_name']) : 'Nouvelle boutique' ?></h1>
        <?php if ($vendor): ?><p>Inscrit le <?= e(date_fr($vendor['created_at'])) ?><?= $vendor['legacy_source'] ? ' — importé de l\'ancienne base' : '' ?></p><?php endif; ?>
    </div>
    <?php if ($vendor): ?>
        <div class="actions">
            <?= partial('status', ['value' => $vendor['status'], 'kind' => 'user']) ?>
            <?php if ($vendor['status'] === 'pending'): ?>
                <form method="post" action="<?= e(url('/admin/vendeurs/' . (int) $vendor['id'] . '/approuver')) ?>"><?= csrf_field() ?><button class="btn" type="submit">Approuver la boutique</button></form>
            <?php else: ?>
                <?= partial('user-status-form', ['u' => $vendor + ['id' => $vendor['user_id']]]) ?>
            <?php endif; ?>
            <?php if ($vendor['status'] === 'active'): ?><a class="btn btn-secondary" href="<?= e(url('/boutique/' . (int) $vendor['user_id'])) ?>"><?= icon('external', 'icon-sm') ?> Vitrine</a><?php endif; ?>
        </div>
    <?php endif; ?>
</div>

<?php if ($vendor && str_ends_with((string) $vendor['email'], '@import.invalid')): ?>
    <div class="alert alert-warn"><?= icon('alert') ?><p>Ce compte a été importé avec une adresse e-mail provisoire (adresse déjà utilisée dans l'ancienne base). Renseignez sa vraie adresse avant de le réactiver.</p></div>
<?php endif; ?>

<form class="grid-2" method="post" action="<?= e(url($action)) ?>" enctype="multipart/form-data" data-once novalidate>
    <?= csrf_field() ?>
    <section class="panel form-grid">
        <h2 class="h3">Boutique et contact</h2>
        <div class="form-grid cols-2">
            <div class="field"><label for="shop_name">Nom de la boutique</label><input class="input" id="shop_name" name="shop_name" required maxlength="150" value="<?= e($val('shop_name')) ?>"<?= aria_for('shop_name') ?>><?= error_for('shop_name') ?></div>
            <div class="field"><label for="name">Nom du responsable</label><input class="input" id="name" name="name" required maxlength="120" value="<?= e($val('name')) ?>"<?= aria_for('name') ?>><?= error_for('name') ?></div>
            <div class="field"><label for="email">E-mail de connexion</label><input class="input" id="email" name="email" type="email" required autocomplete="off" value="<?= e($val('email')) ?>"<?= aria_for('email') ?>><?= error_for('email') ?></div>
            <div class="field"><label for="phone">Téléphone</label><input class="input" id="phone" name="phone" required inputmode="tel" value="<?= e($val('phone')) ?>"<?= aria_for('phone') ?>><?= error_for('phone') ?></div>
            <div class="field"><label for="nni">NNI (facultatif)</label><input class="input" id="nni" name="nni" inputmode="numeric" maxlength="10" value="<?= e($val('nni')) ?>"<?= aria_for('nni') ?>><?= error_for('nni') ?></div>
            <div class="field"><label for="city">Ville</label><input class="input" id="city" name="city" maxlength="80" value="<?= e($val('city')) ?>"<?= aria_for('city') ?>><?= error_for('city') ?></div>
        </div>
        <div class="field"><label for="description">Présentation</label><textarea class="textarea" id="description" name="description" maxlength="2000" rows="5"<?= aria_for('description') ?>><?= e($val('description')) ?></textarea><?= error_for('description') ?></div>
        <div class="field">
            <label for="avatar">Photo</label>
            <?php if (!empty($v['avatar_path'])): ?><img class="avatar-lg" src="<?= e(upload_url($v['avatar_path'])) ?>" alt="Photo actuelle" width="112" height="140"><?php endif; ?>
            <input class="input" id="avatar" name="avatar" type="file" accept="image/jpeg,image/png,image/webp"<?= aria_for('avatar') ?>>
            <?= error_for('avatar') ?>
        </div>
        <?php if (!$vendor): ?>
            <div class="form-grid cols-2">
                <?= partial('password', ['name' => 'password', 'label' => 'Mot de passe provisoire', 'autocomplete' => 'new-password', 'minlength' => 8]) ?>
                <?= partial('password', ['name' => 'password_confirmation', 'label' => 'Confirmation', 'autocomplete' => 'new-password']) ?>
            </div>
        <?php endif; ?>
    </section>
    <section class="panel form-grid">
        <h2 class="h3">Droits de publication</h2>
        <fieldset>
            <legend class="label">Catégories autorisées</legend>
            <p class="hint">Aucune case cochée : la boutique peut publier dans toutes les catégories actives.</p>
            <div class="check-grid">
                <?php foreach ($categories as $c): ?>
                    <label class="check"><input type="checkbox" name="categories[]" value="<?= (int) $c['id'] ?>" <?= in_array((int) $c['id'], $oldCats, true) ? 'checked' : '' ?>> <?= e($c['name']) ?><?= $c['is_active'] ? '' : ' (inactive)' ?></label>
                <?php endforeach; ?>
            </div>
        </fieldset>
        <label class="check"><input type="checkbox" name="is_featured" value="1" <?= old('is_featured', (string) ($v['is_featured'] ?? '0')) === '1' ? 'checked' : '' ?>> Mettre en avant sur la page d'accueil</label>
        <button class="btn btn-lg btn-block" type="submit"><?= $vendor ? 'Enregistrer' : 'Créer la boutique' ?></button>
        <?php if (!$vendor): ?><p class="hint">Une boutique créée par l'administration est active immédiatement.</p><?php endif; ?>
    </section>
</form>
