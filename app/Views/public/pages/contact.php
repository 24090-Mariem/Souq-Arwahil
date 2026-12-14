<?php /** @var ?array $user */
$email = setting('contact_email');
$phone = setting('contact_phone');
?>
<div class="container page-head">
    <h1>Nous contacter</h1>
    <p>Une question sur une commande, une boutique ou le fonctionnement du site ? Écrivez-nous, nous répondons par e-mail.</p>
</div>
<div class="container grid-2 section-tight">
    <form class="panel form-grid" method="post" action="<?= e(url('/contact')) ?>" data-once>
        <?= csrf_field() ?>
        <div class="honeypot" aria-hidden="true"><label for="website">Site web</label><input id="website" name="website" tabindex="-1" autocomplete="off"></div>
        <div class="form-grid cols-2">
            <div class="field">
                <label for="c-name">Votre nom</label>
                <input class="input" id="c-name" name="name" required maxlength="120" autocomplete="name" value="<?= e(old('name', $user['name'] ?? '')) ?>"<?= aria_for('name') ?>>
                <?= error_for('name') ?>
            </div>
            <div class="field">
                <label for="c-email">Votre e-mail</label>
                <input class="input" id="c-email" name="email" type="email" required autocomplete="email" value="<?= e(old('email', $user['email'] ?? '')) ?>"<?= aria_for('email') ?>>
                <?= error_for('email') ?>
            </div>
        </div>
        <div class="field">
            <label for="c-subject">Objet</label>
            <input class="input" id="c-subject" name="subject" required maxlength="150" value="<?= e(old('subject')) ?>"<?= aria_for('subject') ?>>
            <?= error_for('subject') ?>
        </div>
        <div class="field">
            <label for="c-message">Message</label>
            <textarea class="textarea" id="c-message" name="message" required minlength="10" maxlength="3000" rows="6"<?= aria_for('message') ?>><?= e(old('message')) ?></textarea>
            <?= error_for('message') ?>
        </div>
        <div><button class="btn" type="submit" data-busy="Envoi…">Envoyer le message</button></div>
    </form>
    <aside class="form-grid">
        <?php if ($email || $phone): ?>
            <div class="panel">
                <h2 class="h3">Coordonnées</h2>
                <dl class="dl">
                    <?php if ($email): ?><dt>E-mail</dt><dd><a href="mailto:<?= e($email) ?>"><?= e($email) ?></a></dd><?php endif; ?>
                    <?php if ($phone): ?><dt>Téléphone</dt><dd><a href="tel:+222<?= e($phone) ?>">+222 <?= e($phone) ?></a></dd><?php endif; ?>
                </dl>
            </div>
        <?php endif; ?>
        <div class="panel">
            <h2 class="h3">Avant d'écrire</h2>
            <p class="small muted">Les réponses aux questions courantes (paiement, livraison, annulation, ouverture de boutique) sont dans la <a href="<?= e(url('/faq')) ?>">FAQ</a>. Pour une commande, indiquez sa référence (ex. SA-2612-00042).</p>
        </div>
    </aside>
</div>
