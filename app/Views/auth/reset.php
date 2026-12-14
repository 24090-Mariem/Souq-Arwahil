<?php /** @var string $token */ ?>
<div class="auth-card">
    <h1>Nouveau mot de passe</h1>
    <p class="lead">Choisissez un mot de passe que vous n'utilisez pas ailleurs.</p>
    <form class="form-grid" method="post" action="<?= e(url('/reinitialiser/' . $token)) ?>" data-once>
        <?= csrf_field() ?>
        <?= partial('password', ['name' => 'password', 'label' => 'Nouveau mot de passe', 'autocomplete' => 'new-password', 'minlength' => 8, 'hint' => '8 caractères minimum, avec une lettre et un chiffre.']) ?>
        <?= partial('password', ['name' => 'password_confirmation', 'label' => 'Confirmez le mot de passe', 'autocomplete' => 'new-password']) ?>
        <button class="btn btn-lg btn-block" type="submit">Enregistrer le mot de passe</button>
    </form>
</div>
