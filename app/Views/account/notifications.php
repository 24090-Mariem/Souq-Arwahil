<?php /** @var array $items */ $hasUnread = (bool) array_filter($items, static fn ($n) => !$n['read_at']); ?>
<div class="dash-head">
    <div><h1>Notifications</h1><p>Commandes, paiements et messages de l'équipe.</p></div>
    <?php if ($hasUnread): ?>
        <form method="post" action="<?= e(url('/notifications/lues')) ?>"><?= csrf_field() ?><button class="btn btn-secondary" type="submit"><?= icon('check', 'icon-sm') ?> Tout marquer comme lu</button></form>
    <?php endif; ?>
</div>
<?php if ($items): ?>
    <div class="table-wrap">
        <?php foreach ($items as $n): ?>
            <a class="notif<?= $n['read_at'] ? '' : ' unread' ?>" href="<?= e(url('/notifications/' . (int) $n['id'])) ?>">
                <span class="dot" aria-hidden="true"></span>
                <span><strong><?= e($n['title']) ?></strong><?php if (!$n['read_at']): ?><span class="sr-only"> (non lue)</span><?php endif; ?><?php if ($n['body']): ?><p><?= e($n['body']) ?></p><?php endif; ?></span>
                <time datetime="<?= e($n['created_at']) ?>"><?= e(date_fr($n['created_at'], true)) ?></time>
            </a>
        <?php endforeach; ?>
    </div>
<?php else: ?>
    <div class="empty"><?= icon('bell') ?><h2>Aucune notification</h2><p>Vous serez prévenu ici à chaque étape de vos commandes.</p></div>
<?php endif; ?>
