<?php /** @var array $admins */ ?>
<div class="dash-head"><div><h1>Administrateurs</h1><p>Les comptes d'administration ne peuvent être créés que d'ici, par un administrateur connecté, ou en ligne de commande sur le serveur.</p></div></div>
<div class="grid-2">
    <section class="panel" aria-labelledby="a-title">
        <div class="panel-head"><h2 id="a-title">Comptes</h2></div>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th scope="col">Nom</th><th scope="col">Dernière connexion</th><th scope="col">Statut</th><th scope="col"><span class="sr-only">Actions</span></th></tr></thead>
                <tbody>
                <?php foreach ($admins as $u): ?>
                    <tr>
                        <td><strong><?= e($u['name']) ?></strong><br><small class="muted"><?= e($u['email']) ?></small></td>
                        <td><?= $u['last_login_at'] ? e(date_fr($u['last_login_at'], true)) : 'Jamais' ?></td>
                        <td><?= partial('status', ['value' => $u['status'], 'kind' => 'user']) ?></td>
                        <td><?= partial('user-status-form', ['u' => $u]) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
    <section class="panel" aria-labelledby="n-title">
        <div class="panel-head"><h2 id="n-title">Ajouter un administrateur</h2></div>
        <form class="form-grid" method="post" action="<?= e(url('/admin/administrateurs')) ?>" data-once>
            <?= csrf_field() ?>
            <div class="field"><label for="an">Nom</label><input class="input" id="an" name="name" required maxlength="120" value="<?= e(old('name')) ?>"<?= aria_for('name') ?>><?= error_for('name') ?></div>
            <div class="field"><label for="ae">E-mail</label><input class="input" id="ae" name="email" type="email" required autocomplete="off" value="<?= e(old('email')) ?>"<?= aria_for('email') ?>><?= error_for('email') ?></div>
            <?= partial('password', ['name' => 'password', 'label' => 'Mot de passe provisoire', 'autocomplete' => 'new-password', 'minlength' => 8, 'hint' => 'À transmettre de façon sûre ; la personne pourra le changer.']) ?>
            <?= partial('password', ['name' => 'password_confirmation', 'label' => 'Confirmez le mot de passe', 'autocomplete' => 'new-password']) ?>
            <?= partial('password', ['name' => 'current_password', 'label' => 'Votre mot de passe (confirmation)', 'autocomplete' => 'current-password']) ?>
            <div><button class="btn" type="submit">Créer le compte administrateur</button></div>
        </form>
    </section>
</div>
