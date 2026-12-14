<?php /** @var array $orders @var string $base */ ?>
<div class="table-wrap">
    <table class="table">
        <thead><tr><th scope="col">Commande</th><th scope="col">Date</th><th scope="col">Articles</th><th scope="col">Statut</th><th scope="col">Paiement</th><th scope="col" class="num">Total</th></tr></thead>
        <tbody>
        <?php foreach ($orders as $o): ?>
            <tr>
                <td><a href="<?= e(url($base . (int) $o['id'])) ?>"><strong><?= e($o['reference']) ?></strong></a></td>
                <td><?= e(date_fr($o['created_at'])) ?></td>
                <td><?= (int) ($o['item_count'] ?? 0) ?></td>
                <td><?= partial('status', ['value' => $o['status']]) ?></td>
                <td><?= partial('status', ['value' => $o['payment_status'], 'kind' => 'payment']) ?></td>
                <td class="num"><?= money($o['total']) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
