<!doctype html>
<html lang="fr">
<head>
    <?= partial('head', get_defined_vars()) ?>
</head>
<body>
<div class="page-wrap">
    <?= partial('header') ?>
    <?= partial('flash') ?>
    <main id="contenu" tabindex="-1">
        <?= $content ?>
    </main>
    <?= partial('footer') ?>
</div>
</body>
</html>
