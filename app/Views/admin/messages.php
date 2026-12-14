<?php /** @var array $messages */ ?>
<div class="dash-head"><div><h1>Messages de contact</h1><p>Répondez depuis votre messagerie (lien « Répondre »), puis marquez le message comme traité.</p></div></div>
<?php if ($messages): ?>
    <ul class="edit-list">
        <?php foreach ($messages as $m): ?>
            <li class="message<?= $m['handled_at'] ? ' is-done' : '' ?>">
                <details class="edit-row" <?= $m['handled_at'] ? '' : 'open' ?>>
                    <summary>
                        <span><strong><?= e($m['subject']) ?></strong><br><small class="muted"><?= e($m['name']) ?> — <?= e(date_fr($m['created_at'], true)) ?></small></span>
                        <?= $m['handled_at'] ? '<span class="badge badge-ok">Traité</span>' : '<span class="badge badge-warn">À traiter</span>' ?>
                    </summary>
                    <div class="edit-panel">
                        <p class="desc"><?= e($m['message']) ?></p>
                        <div class="row-actions">
                            <a class="btn btn-secondary btn-sm" href="mailto:<?= e($m['email']) ?>?subject=<?= e(rawurlencode('Re: ' . $m['subject'])) ?>"><?= icon('mail', 'icon-sm') ?> Répondre à <?= e($m['email']) ?></a>
                            <?php if (!$m['handled_at']): ?>
                                <form method="post" action="<?= e(url('/admin/messages/' . (int) $m['id'] . '/traite')) ?>"><?= csrf_field() ?><button class="btn btn-sm" type="submit"><?= icon('check', 'icon-sm') ?> Marquer comme traité</button></form>
                            <?php endif; ?>
                        </div>
                    </div>
                </details>
            </li>
        <?php endforeach; ?>
    </ul>
<?php else: ?>
    <div class="empty"><?= icon('message') ?><h2>Aucun message</h2><p>Les messages envoyés depuis la page Contact apparaîtront ici.</p></div>
<?php endif; ?>
