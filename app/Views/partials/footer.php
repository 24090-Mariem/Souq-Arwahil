<?php
$email = setting('contact_email');
$phone = setting('contact_phone');
?>
<footer class="site-footer">
    <div class="container footer-grid">
        <div>
            <?= partial('brand') ?>
            <p class="small"><?= e(setting('site_tagline', 'L\'artisanat mauritanien, de l\'atelier à votre porte')) ?></p>
        </div>
        <div>
            <h2>Acheter</h2>
            <ul>
                <li><a href="<?= e(url('/catalogue')) ?>">Catalogue</a></li>
                <li><a href="<?= e(url('/offres')) ?>">Offres en cours</a></li>
                <li><a href="<?= e(url('/artisans')) ?>">Nos artisans</a></li>
                <li><a href="<?= e(url('/panier')) ?>">Panier</a></li>
            </ul>
        </div>
        <div>
            <h2>Vendre</h2>
            <ul>
                <li><a href="<?= e(url('/devenir-vendeur')) ?>">Ouvrir une boutique</a></li>
                <li><a href="<?= e(url('/connexion')) ?>">Espace vendeur</a></li>
                <li><a href="<?= e(url('/faq')) ?>#vendre">Comment ça marche</a></li>
            </ul>
        </div>
        <div>
            <h2>Aide</h2>
            <ul>
                <li><a href="<?= e(url('/a-propos')) ?>">À propos</a></li>
                <li><a href="<?= e(url('/faq')) ?>">Questions fréquentes</a></li>
                <li><a href="<?= e(url('/contact')) ?>">Contact</a></li>
                <?php if ($email): ?><li><a href="mailto:<?= e($email) ?>"><?= e($email) ?></a></li><?php endif; ?>
                <?php if ($phone): ?><li><a href="tel:+222<?= e($phone) ?>">+222 <?= e($phone) ?></a></li><?php endif; ?>
            </ul>
        </div>
    </div>
    <div class="container footer-bottom">
        <span>© <?= date('Y') ?> Souq Arwahil</span>
        <span class="footer-links"><a href="<?= e(url('/conditions')) ?>">Conditions d'utilisation</a> <a href="<?= e(url('/confidentialite')) ?>">Confidentialité</a></span>
    </div>
</footer>
