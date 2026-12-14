<?php /** @var int $status */
$text = [
    403 => 'Vous n\'avez pas accès à cette page avec votre compte actuel.',
    404 => 'Cette page n\'existe pas ou n\'est plus disponible. Le lien est peut-être incorrect.',
    405 => 'Cette action n\'est pas disponible de cette manière.',
][$status] ?? 'Une erreur est survenue.';
?>
<div class="container section">
    <div class="empty">
        <?= icon($status === 403 ? 'lock' : 'search') ?>
        <h1 class="h2"><?= e($title) ?></h1>
        <p><?= e($text) ?></p>
        <a class="btn" href="<?= e(url('/')) ?>">Retour à l'accueil</a>
    </div>
</div>
