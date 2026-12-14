<?php
/** @var int $page @var int $pages @var string $path */
if (($pages ?? 1) <= 1) {
    return;
}
$query = $_GET;
$link = static function (int $n) use ($query, $path): string {
    $query['page'] = $n;
    return url($path, $query);
};
$start = max(1, $page - 2);
$end = min($pages, $page + 2);
?>
<nav class="pagination" aria-label="Pagination">
    <?php if ($page > 1): ?><a href="<?= e($link($page - 1)) ?>" aria-label="Page précédente"><?= icon('chevron-left', 'icon-sm') ?></a><?php endif; ?>
    <?php if ($start > 1): ?><a href="<?= e($link(1)) ?>">1</a><?php if ($start > 2): ?><span aria-hidden="true">…</span><?php endif; ?><?php endif; ?>
    <?php for ($i = $start; $i <= $end; $i++): ?>
        <?php if ($i === $page): ?>
            <span aria-current="page"><?= $i ?></span>
        <?php else: ?>
            <a href="<?= e($link($i)) ?>"><?= $i ?></a>
        <?php endif; ?>
    <?php endfor; ?>
    <?php if ($end < $pages): ?><?php if ($end < $pages - 1): ?><span aria-hidden="true">…</span><?php endif; ?><a href="<?= e($link($pages)) ?>"><?= $pages ?></a><?php endif; ?>
    <?php if ($page < $pages): ?><a href="<?= e($link($page + 1)) ?>" aria-label="Page suivante"><?= icon('chevron-right', 'icon-sm') ?></a><?php endif; ?>
</nav>
