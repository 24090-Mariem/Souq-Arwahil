<?php
/** @var string $status */
$steps = ['pending' => 'Passée', 'confirmed' => 'Confirmée', 'processing' => 'En préparation', 'shipped' => 'Expédiée', 'delivered' => 'Livrée'];
$keys = array_keys($steps);
$reached = array_search($status, $keys, true);
?>
<?php if ($status === 'cancelled'): ?>
    <div class="alert alert-error"><?= icon('x') ?><p>Cette commande a été annulée. Le stock des articles a été rétabli.</p></div>
<?php else: ?>
    <ol class="progress-steps" aria-label="Avancement de la commande">
        <?php foreach ($keys as $i => $k): ?>
            <li class="<?= $reached !== false && $i <= $reached ? 'done' : '' ?>"<?= $k === $status ? ' aria-current="step"' : '' ?>><?= e($steps[$k]) ?></li>
        <?php endforeach; ?>
    </ol>
<?php endif; ?>
