<div class="auth-card">
    <h1>Mot de passe oublié</h1>
    <p class="lead">Saisissez l'adresse de votre compte : nous y enverrons un lien pour choisir un nouveau mot de passe.</p>
    <form class="form-grid" method="post" action="<?= e(url('/mot-de-passe-oublie')) ?>" data-once>
        <?= csrf_field() ?>
        <div class="field">
            <label for="email">Adresse e-mail</label>
            <input class="input" id="email" name="email" type="email" required autocomplete="email" autofocus value="<?= e(old('email')) ?>"<?= aria_for('email') ?>>
            <?= error_for('email') ?>
        </div>
        <button class="btn btn-lg btn-block" type="submit" data-busy="Envoi…">Recevoir le lien</button>
    </form>
    <p class="auth-alt"><a href="<?= e(url('/connexion')) ?>">Retour à la connexion</a></p>
</div>
