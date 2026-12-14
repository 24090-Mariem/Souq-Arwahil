<?php /** @var array $user @var array $addresses */ ?>
<div class="dash-head"><div><h1>Mes informations</h1><p>Coordonnées, adresses de livraison et sécurité du compte.</p></div></div>
<div class="grid-2-even">
    <div>
        <section class="panel" aria-labelledby="info-title">
            <div class="panel-head"><h2 id="info-title">Coordonnées</h2></div>
            <form class="form-grid" method="post" action="<?= e(url('/compte/profil')) ?>">
                <?= csrf_field() ?>
                <div class="field">
                    <label for="name">Nom complet</label>
                    <input class="input" id="name" name="name" required maxlength="120" autocomplete="name" value="<?= e(old('name', $user['name'])) ?>"<?= aria_for('name') ?>>
                    <?= error_for('name') ?>
                </div>
                <div class="field">
                    <label for="email">Adresse e-mail</label>
                    <input class="input" id="email" name="email" type="email" required autocomplete="email" value="<?= e(old('email', $user['email'])) ?>"<?= aria_for('email') ?>>
                    <?= error_for('email') ?>
                </div>
                <div class="field">
                    <label for="phone">Téléphone</label>
                    <input class="input" id="phone" name="phone" required inputmode="tel" autocomplete="tel" value="<?= e(old('phone', (string) $user['phone'])) ?>"<?= aria_for('phone') ?>>
                    <?= error_for('phone') ?>
                </div>
                <div><button class="btn" type="submit">Enregistrer</button></div>
            </form>
        </section>
        <?= partial('password-change') ?>
    </div>
    <section class="panel" aria-labelledby="addr-title">
        <div class="panel-head"><h2 id="addr-title">Adresses de livraison</h2></div>
        <?php if ($addresses): ?>
            <ul class="hbars">
                <?php foreach ($addresses as $a): ?>
                    <li>
                        <span><strong><?= e($a['full_name']) ?></strong><?= $a['is_default'] ? ' <span class="badge badge-info">Par défaut</span>' : '' ?><br>
                        <span class="small muted"><?= e($a['address_line']) ?>, <?= e($a['city']) ?> — <?= e($a['phone']) ?></span></span>
                        <form method="post" action="<?= e(url('/compte/adresses/' . (int) $a['id'] . '/supprimer')) ?>" data-confirm="Supprimer cette adresse ?">
                            <?= csrf_field() ?>
                            <button class="btn btn-ghost btn-sm" type="submit" aria-label="Supprimer l'adresse <?= e($a['address_line']) ?>"><?= icon('trash', 'icon-sm') ?></button>
                        </form>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php else: ?>
            <p class="muted small">Aucune adresse enregistrée. Elle sera proposée automatiquement lors de vos commandes.</p>
        <?php endif; ?>
        <details class="edit-row"<?= errors() && isset(errors()['address']) ? ' open' : '' ?>>
            <summary class="btn btn-secondary btn-sm"><?= icon('plus', 'icon-sm') ?> Ajouter une adresse</summary>
            <form class="form-grid edit-panel" method="post" action="<?= e(url('/compte/adresses')) ?>">
                <?= csrf_field() ?>
                <div class="form-grid cols-2">
                    <div class="field"><label for="a-name">Destinataire</label><input class="input" id="a-name" name="full_name" required maxlength="120" value="<?= e(old('full_name', $user['name'])) ?>"><?= error_for('full_name') ?></div>
                    <div class="field"><label for="a-phone">Téléphone</label><input class="input" id="a-phone" name="phone" required inputmode="tel" value="<?= e(old('phone', (string) $user['phone'])) ?>"></div>
                    <div class="field"><label for="a-city">Ville</label><input class="input" id="a-city" name="city" required maxlength="80" value="<?= e(old('city')) ?>"><?= error_for('city') ?></div>
                    <div class="field"><label for="a-line">Quartier et repères</label><input class="input" id="a-line" name="address" required maxlength="255" value="<?= e(old('address')) ?>"><?= error_for('address') ?></div>
                </div>
                <label class="check"><input type="checkbox" name="is_default" value="1"> Utiliser par défaut</label>
                <div><button class="btn" type="submit">Ajouter l'adresse</button></div>
            </form>
        </details>
    </section>
</div>
