<!doctype html>
<html lang="fr">
<head>
    <?= partial('head', get_defined_vars()) ?>
</head>
<body>
<a class="skip-link" href="#contenu">Aller au contenu</a>
<?= partial('flash') ?>
<div class="auth-page">
    <aside class="auth-aside" aria-hidden="true">
        <?= partial('brand') ?>
        <div>
            <blockquote>Chaque pièce porte la main qui l'a faite.</blockquote>
            <p>Melhfa, deraa, bijoux d'argent, objets du thé et de la tente : achetez directement auprès des artisanes et artisans de Mauritanie.</p>
        </div>
        <div class="hero-band"></div>
    </aside>
    <main class="auth-main" id="contenu" tabindex="-1">
        <?= $content ?>
    </main>
</div>
</body>
</html>
