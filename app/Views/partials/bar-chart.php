<?php
/** @var array $chart [['label'=>..., 'value'=>...]] @var string $caption */
$max = max(1, ...array_map(static fn ($c) => (float) $c['value'], $chart));
?>
<figure>
    <div class="bars" role="img" aria-label="<?= e($caption) ?>">
        <?php foreach ($chart as $c): ?>
            <div class="bar">
                <div class="bar-track"><div class="bar-fill" data-bar="<?= e((string) round($c['value'] / $max * 100, 1)) ?>"></div></div>
                <span class="bar-value"><?= $c['value'] > 0 ? e(number_format((float) $c['value'] / 1000, $c['value'] < 10000 ? 1 : 0, ',', ' ')) . ' k' : '—' ?></span>
                <span class="bar-label"><?= e($c['label']) ?></span>
            </div>
        <?php endforeach; ?>
    </div>
    <figcaption class="sr-only">
        <?= e($caption) ?> :
        <?php foreach ($chart as $c): ?><?= e($c['label']) ?> <?= money($c['value']) ?>; <?php endforeach; ?>
    </figcaption>
</figure>
