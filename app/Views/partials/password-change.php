<section class="panel" aria-labelledby="pwd-title">
    <div class="panel-head"><h2 id="pwd-title">Mot de passe</h2></div>
    <form class="form-grid" method="post" action="<?= e(url('/securite/mot-de-passe')) ?>">
        <?= csrf_field() ?>
        <?= partial('password', ['name' => 'current_password', 'label' => 'Mot de passe actuel', 'autocomplete' => 'current-password']) ?>
        <?= partial('password', ['name' => 'password', 'label' => 'Nouveau mot de passe', 'autocomplete' => 'new-password', 'minlength' => 8, 'hint' => '8 caractères minimum, avec une lettre et un chiffre. Vos autres sessions seront déconnectées.']) ?>
        <?= partial('password', ['name' => 'password_confirmation', 'label' => 'Confirmez le nouveau mot de passe', 'autocomplete' => 'new-password']) ?>
        <div><button class="btn btn-secondary" type="submit">Changer le mot de passe</button></div>
    </form>
</section>
