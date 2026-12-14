<?php /** @var array $history @var bool $showAuthor */ use App\Services\OrderService; ?>
<ol class="timeline">
    <?php foreach ($history as $h): ?>
        <li>
            <strong><?= e(OrderService::historyLabel($h['status'])) ?></strong>
            <?php if ($h['comment']): ?> — <?= e($h['comment']) ?><?php endif; ?>
            <time datetime="<?= e($h['created_at']) ?>"><?= e(date_fr($h['created_at'], true)) ?><?php if (!empty($showAuthor) && $h['author_name']): ?> · <?= e($h['author_name']) ?><?php endif; ?></time>
        </li>
    <?php endforeach; ?>
</ol>
