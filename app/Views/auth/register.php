<div class="auth-card">
    <h1>Créer un compte client</h1>
    <p class="lead">Pour commander, suivre vos livraisons et garder vos favoris.</p>
    <form class="form-grid" method="post" action="<?= e(url('/inscription')) ?>" data-once novalidate>
        <?= csrf_field() ?>
        <div class="field">
            <label for="name">Nom complet</label>
            <input class="input" id="name" name="name" required maxlength="120" autocomplete="name" value="<?= e(old('name')) ?>"<?= aria_for('name') ?>>
            <?= error_for('name') ?>
        </div>
        <div class="form-grid cols-2">
            <div class="field">
                <label for="email">Adresse e-mail</label>
                <input class="input" id="email" name="email" type="email" required autocomplete="email" value="<?= e(old('email')) ?>"<?= aria_for('email') ?>>
                <?= error_for('email') ?>
            </div>
            <div class="field">
                <label for="phone">Téléphone</label>
                <input class="input" id="phone" name="phone" required inputmode="tel" autocomplete="tel" placeholder="Ex. 22 12 34 56" value="<?= e(old('phone')) ?>"<?= aria_for('phone') ?>>
                <?= error_for('phone') ?>
            </div>
        </div>
        <?= partial('password', ['name' => 'password', 'label' => 'Mot de passe', 'autocomplete' => 'new-password', 'minlength' => 8, 'hint' => '8 caractères minimum, dont au moins une lettre et un chiffre.']) ?>
        <?= partial('password', ['name' => 'password_confirmation', 'label' => 'Confirmez le mot de passe', 'autocomplete' => 'new-password']) ?>
        <label class="check"><input type="checkbox" name="accept_terms" value="1" required<?= aria_for('accept_terms') ?>> <span>J'accepte les <a href="<?= e(url('/conditions')) ?>" target="_blank" rel="noopener">conditions d'utilisation</a> et la <a href="<?= e(url('/confidentialite')) ?>" target="_blank" rel="noopener">politique de confidentialité</a>.</span></label>
        <?= error_for('accept_terms') ?>
        <button class="btn btn-lg btn-block" type="submit" data-busy="Création…">Créer mon compte</button>
    </form>
    <p class="auth-alt">Déjà inscrit ? <a href="<?= e(url('/connexion')) ?>">Se connecter</a></p>
</div>
