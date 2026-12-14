<?php /** @var array $shop @var array $allowed */ ?>
<div class="dash-head">
    <div><h1>Profil de la boutique</h1><p>Ces informations apparaissent sur votre vitrine publique.</p></div>
    <div class="actions"><a class="btn btn-secondary" href="<?= e(url('/boutique/' . (int) $shop['user_id'])) ?>"><?= icon('external', 'icon-sm') ?> Voir ma vitrine</a></div>
</div>
<div class="grid-2">
    <form class="panel form-grid" method="post" action="<?= e(url('/vendeur/boutique')) ?>" enctype="multipart/form-data" data-once>
        <?= csrf_field() ?>
        <div class="form-grid cols-2">
            <div class="field"><label for="shop_name">Nom de la boutique</label><input class="input" id="shop_name" name="shop_name" required maxlength="150" value="<?= e(old('shop_name', $shop['shop_name'])) ?>"<?= aria_for('shop_name') ?>><?= error_for('shop_name') ?></div>
            <div class="field"><label for="name">Votre nom</label><input class="input" id="name" name="name" required maxlength="120" value="<?= e(old('name', $shop['name'])) ?>"<?= aria_for('name') ?>><?= error_for('name') ?></div>
            <div class="field"><label for="phone">Téléphone</label><input class="input" id="phone" name="phone" required inputmode="tel" value="<?= e(old('phone', (string) $shop['phone'])) ?>"<?= aria_for('phone') ?>><?= error_for('phone') ?></div>
            <div class="field"><label for="city">Ville</label><input class="input" id="city" name="city" required maxlength="80" value="<?= e(old('city', (string) $shop['city'])) ?>"<?= aria_for('city') ?>><?= error_for('city') ?></div>
        </div>
        <div class="field">
            <label for="description">Présentation</label>
            <textarea class="textarea" id="description" name="description" required minlength="30" maxlength="2000" rows="6"<?= aria_for('description') ?>><?= e(old('description', (string) $shop['description'])) ?></textarea>
            <?= error_for('description') ?>
        </div>
        <div class="field">
            <label for="avatar">Photo de la boutique</label>
            <?php if ($shop['avatar_path']): ?><img class="avatar-lg" src="<?= e(upload_url($shop['avatar_path'])) ?>" alt="Photo actuelle" width="112" height="140"><?php endif; ?>
            <input class="input" id="avatar" name="avatar" type="file" accept="image/jpeg,image/png,image/webp" data-preview="av-prev"<?= aria_for('avatar') ?>>
            <div class="preview-grid" id="av-prev"></div>
            <?= error_for('avatar') ?>
        </div>
        <div><button class="btn" type="submit">Enregistrer</button></div>
    </form>
    <div>
        <section class="panel">
            <div class="panel-head"><h2 class="h3">Compte</h2></div>
            <dl class="dl">
                <dt>E-mail de connexion</dt><dd><?= e($shop['email']) ?></dd>
                <dt>NNI</dt><dd><?= e($shop['nni'] ?? '—') ?></dd>
                <dt>Catégories autorisées</dt><dd><?= $allowed ? e(implode(', ', array_column($allowed, 'name'))) : 'Toutes les catégories' ?></dd>
            </dl>
            <p class="hint">Pour changer d'e-mail, de NNI ou de catégories, contactez l'administration.</p>
        </section>
        <?= partial('password-change') ?>
    </div>
</div>
