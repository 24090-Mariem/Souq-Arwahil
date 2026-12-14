<div class="auth-card">
    <h1>Connexion</h1>
    <p class="lead">Clients, vendeurs et administrateurs se connectent ici.</p>
    <form class="form-grid" method="post" action="<?= e(url('/connexion')) ?>" data-once>
        <?= csrf_field() ?>
        <div class="field">
            <label for="email">Adresse e-mail</label>
            <input class="input" id="email" name="email" type="email" required autocomplete="email" autofocus value="<?= e(old('email')) ?>"<?= aria_for('email') ?>>
            <?= error_for('email') ?>
        </div>
        <?= partial('password', ['name' => 'password', 'label' => 'Mot de passe', 'autocomplete' => 'current-password']) ?>
        <p class="small"><a href="<?= e(url('/mot-de-passe-oublie')) ?>">Mot de passe oublié ?</a></p>
        <button class="btn btn-lg btn-block" type="submit" data-busy="Connexion…">Se connecter</button>
    </form>
    <p class="auth-alt">Nouveau sur Souq Arwahil ? <a href="<?= e(url('/inscription')) ?>">Créer un compte client</a><br>
        Vous êtes artisan ? <a href="<?= e(url('/devenir-vendeur')) ?>">Ouvrir une boutique</a></p>
    <p class="auth-alt"><a href="<?= e(url('/')) ?>">Retour au site</a></p>
</div>
