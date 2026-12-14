<div class="auth-card wide">
    <h1>Ouvrir une boutique</h1>
    <p class="lead">Présentez votre travail. Notre équipe vérifie chaque demande avant l'ouverture : vous serez prévenu par e-mail.</p>
    <form class="form-grid" method="post" action="<?= e(url('/devenir-vendeur')) ?>" enctype="multipart/form-data" data-once novalidate>
        <?= csrf_field() ?>
        <div class="form-grid cols-2">
            <div class="field">
                <label for="name">Votre nom complet</label>
                <input class="input" id="name" name="name" required maxlength="120" autocomplete="name" value="<?= e(old('name')) ?>"<?= aria_for('name') ?>>
                <?= error_for('name') ?>
            </div>
            <div class="field">
                <label for="shop_name">Nom de la boutique</label>
                <input class="input" id="shop_name" name="shop_name" required maxlength="150" value="<?= e(old('shop_name')) ?>"<?= aria_for('shop_name') ?>>
                <?= error_for('shop_name') ?>
            </div>
            <div class="field">
                <label for="email">Adresse e-mail</label>
                <input class="input" id="email" name="email" type="email" required autocomplete="email" value="<?= e(old('email')) ?>"<?= aria_for('email') ?>>
                <?= error_for('email') ?>
            </div>
            <div class="field">
                <label for="phone">Téléphone</label>
                <input class="input" id="phone" name="phone" required inputmode="tel" autocomplete="tel" value="<?= e(old('phone')) ?>"<?= aria_for('phone') ?>>
                <?= error_for('phone') ?>
            </div>
            <div class="field">
                <label for="nni">NNI</label>
                <input class="input" id="nni" name="nni" required inputmode="numeric" maxlength="10" value="<?= e(old('nni')) ?>"<?= aria_for('nni') ?>>
                <p class="hint">Numéro national d'identification (10 chiffres), utilisé uniquement pour vérifier votre identité.</p>
                <?= error_for('nni') ?>
            </div>
            <div class="field">
                <label for="city">Ville</label>
                <input class="input" id="city" name="city" required maxlength="80" list="cities" value="<?= e(old('city')) ?>"<?= aria_for('city') ?>>
                <datalist id="cities"><option value="Nouakchott"><option value="Nouadhibou"><option value="Kiffa"><option value="Kaédi"><option value="Rosso"><option value="Atar"><option value="Chinguetti"><option value="Ouadane"><option value="Tidjikja"><option value="Néma"></datalist>
                <?= error_for('city') ?>
            </div>
        </div>
        <div class="field">
            <label for="description">Présentation de votre travail</label>
            <textarea class="textarea" id="description" name="description" required minlength="30" maxlength="2000" rows="5" placeholder="Ce que vous fabriquez, vos techniques, depuis quand…"<?= aria_for('description') ?>><?= e(old('description')) ?></textarea>
            <?= error_for('description') ?>
        </div>
        <div class="field">
            <label for="avatar">Photo de vous ou de votre atelier (facultatif)</label>
            <input class="input" id="avatar" name="avatar" type="file" accept="image/jpeg,image/png,image/webp" data-preview="avatar-preview"<?= aria_for('avatar') ?>>
            <p class="hint">JPEG, PNG ou WebP, 5 Mo maximum.</p>
            <div class="preview-grid" id="avatar-preview"></div>
            <?= error_for('avatar') ?>
        </div>
        <div class="form-grid cols-2">
            <?= partial('password', ['name' => 'password', 'label' => 'Mot de passe', 'autocomplete' => 'new-password', 'minlength' => 8, 'hint' => '8 caractères minimum, avec une lettre et un chiffre.']) ?>
            <?= partial('password', ['name' => 'password_confirmation', 'label' => 'Confirmez le mot de passe', 'autocomplete' => 'new-password']) ?>
        </div>
        <label class="check"><input type="checkbox" name="accept_terms" value="1" required> <span>J'accepte les <a href="<?= e(url('/conditions')) ?>" target="_blank" rel="noopener">conditions d'utilisation</a>.</span></label>
        <?= error_for('accept_terms') ?>
        <button class="btn btn-lg btn-block" type="submit" data-busy="Envoi…">Envoyer ma demande</button>
    </form>
    <p class="auth-alt">Déjà vendeur ? <a href="<?= e(url('/connexion')) ?>">Se connecter</a></p>
</div>
