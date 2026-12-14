<?php /** @var array $u */ use App\Core\Auth; ?>
<?php if ((int) $u['id'] !== Auth::id()): ?>
    <?php if ($u['status'] === 'active'): ?>
        <form method="post" action="<?= e(url('/admin/utilisateurs/' . (int) $u['id'] . '/statut')) ?>" data-confirm="Suspendre le compte de <?= e($u['name']) ?> ? Il ne pourra plus se connecter.">
            <?= csrf_field() ?><input type="hidden" name="status" value="suspended">
            <button class="btn btn-ghost btn-sm" type="submit">Suspendre</button>
        </form>
    <?php else: ?>
        <form method="post" action="<?= e(url('/admin/utilisateurs/' . (int) $u['id'] . '/statut')) ?>">
            <?= csrf_field() ?><input type="hidden" name="status" value="active">
            <button class="btn btn-secondary btn-sm" type="submit">Réactiver</button>
        </form>
    <?php endif; ?>
<?php else: ?>
    <span class="small muted">Vous</span>
<?php endif; ?>
