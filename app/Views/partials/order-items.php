<?php /** @var array $items @var bool $showVendorStatus */ ?>
<div class="table-wrap">
    <table class="table">
        <thead><tr><th scope="col">Article</th><th scope="col">Boutique</th><?php if (!empty($showVendorStatus)): ?><th scope="col">Préparation</th><?php endif; ?><th scope="col" class="num">Prix unitaire</th><th scope="col" class="num">Qté</th><th scope="col" class="num">Total</th></tr></thead>
        <tbody>
        <?php foreach ($items as $i): ?>
            <tr>
                <td><div class="cell-main">
                    <img class="thumb" src="<?= e(upload_url($i['image'])) ?>" alt="" loading="lazy" width="44" height="54">
                    <?php if ($i['product_id']): ?><a href="<?= e(url('/produit/' . (int) $i['product_id'])) ?>"><?= e($i['product_name']) ?></a><?php else: ?><span><?= e($i['product_name']) ?></span><?php endif; ?>
                </div></td>
                <td><?= e($i['shop_name'] ?? '—') ?></td>
                <?php if (!empty($showVendorStatus)): ?><td><?= partial('status', ['value' => $i['vendor_status'], 'kind' => 'vendor']) ?></td><?php endif; ?>
                <td class="num"><?= money($i['unit_price']) ?><?php if ($i['discount_percent'] > 0): ?><br><small class="muted">−<?= (int) $i['discount_percent'] ?> %</small><?php endif; ?></td>
                <td class="num"><?= (int) $i['quantity'] ?></td>
                <td class="num"><?= money($i['line_total']) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
