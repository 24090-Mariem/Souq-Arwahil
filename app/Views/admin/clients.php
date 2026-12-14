<?php /** @var array $clients @var string $q */ ?>
<div class="dash-head"><div><h1>Clients</h1><p><?= count($clients) ?> compte<?= count($clients) > 1 ? 's' : '' ?><?= $q !== '' ? ' trouvé(s)' : '' ?></p></div></div>
<form class="filters-bar" method="get" action="<?= e(url('/admin/clients')) ?>" role="search">
    <label class="sr-only" for="cq">Rechercher un client</label>
    <input class="input" id="cq" type="search" name="q" value="<?= e($q) ?>" placeholder="Nom, e-mail ou téléphone">
    <button class="btn btn-secondary" type="submit">Rechercher</button>
    <?php if ($q !== ''): ?><a class="btn btn-ghost" href="<?= e(url('/admin/clients')) ?>">Effacer</a><?php endif; ?>
</form>
<?php if ($clients): ?>
<div class="table-wrap">
    <table class="table">
        <thead><tr><th scope="col">Client</th><th scope="col">Téléphone</th><th scope="col">Inscription</th><th scope="col" class="num">Commandes</th><th scope="col" class="num">Achats</th><th scope="col">Statut</th><th scope="col"><span class="sr-only">Actions</span></th></tr></thead>
        <tbody>
        <?php foreach ($clients as $u): ?>
            <tr>
                <td><strong><?= e($u['name']) ?></strong><br><small class="muted"><?= e($u['email']) ?></small></td>
                <td><?= e($u['phone'] ?? '—') ?></td>
                <td><?= e(date_fr($u['created_at'])) ?></td>
                <td class="num"><?= (int) $u['order_count'] ?></td>
                <td class="num"><?= money($u['spent']) ?></td>
                <td><?= partial('status', ['value' => $u['status'], 'kind' => 'user']) ?></td>
                <td><?= partial('user-status-form', ['u' => $u]) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php else: ?>
    <div class="empty"><?= icon('users') ?><h2>Aucun client<?= $q !== '' ? ' ne correspond' : '' ?></h2><p><?= $q !== '' ? 'Essayez un autre nom, e-mail ou numéro.' : 'Les comptes clients apparaîtront ici.' ?></p></div>
<?php endif; ?>
