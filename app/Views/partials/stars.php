<?php /** @var float $rating */ $r = (float) $rating; ?>
<span class="rating" role="img" aria-label="Note : <?= e(number_format($r, 1, ',', '')) ?> sur 5">
    <?php for ($i = 1; $i <= 5; $i++): ?>
        <svg viewBox="0 0 24 24" class="<?= $i <= round($r) ? 'on' : '' ?>" stroke="currentColor" stroke-width="1.5" fill="none" aria-hidden="true"><?= \App\Core\Icons::get('star') ?></svg>
    <?php endfor; ?>
</span>
