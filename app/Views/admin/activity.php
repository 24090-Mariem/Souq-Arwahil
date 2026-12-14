<?php /** @var array $logs @var int $page @var int $pages @var string $action */
$filters = ['' => 'Tout', 'auth' => 'Connexions', 'order' => 'Commandes', 'payment' => 'Paiements', 'product' => 'Produits', 'vendor' => 'Vendeurs', 'user' => 'Comptes', 'promotion' => 'Offres', 'content' => 'Contenu', 'category' => 'Catégories'];
?>
<div class="dash-head"><div><h1>Journal d'activité</h1><p>Actions sensibles enregistrées avec leur auteur, leur date et l'adresse IP. Ce journal ne peut pas être modifié depuis l'interface.</p></div></div>
<nav class="tabs" aria-label="Filtrer par type d'action">
    <?php foreach ($filters as $k => $label): ?>
        <a href="<?= e(url('/admin/journal', ['action' => $k])) ?>" <?= $action === $k ? 'aria-current="page"' : '' ?>><?= e($label) ?></a>
    <?php endforeach; ?>
</nav>
<?php if ($logs): ?>
<div class="table-wrap">
    <table class="table">
        <thead><tr><th scope="col">Date</th><th scope="col">Auteur</th><th scope="col">Action</th><th scope="col">Objet</th><th scope="col">Détails</th><th scope="col">IP</th></tr></thead>
        <tbody>
        <?php foreach ($logs as $l): ?>
            <tr>
                <td><?= e(date_fr($l['created_at'], true)) ?></td>
                <td><?= $l['user_name'] ? e($l['user_name']) . '<br><small class="muted">' . e(['admin' => 'Administrateur', 'vendor' => 'Vendeur', 'client' => 'Client'][$l['user_role']] ?? '') . '</small>' : '<span class="muted">Système / visiteur</span>' ?></td>
                <td><code><?= e($l['action']) ?></code></td>
                <td><?= $l['entity_type'] ? e($l['entity_type'] . ($l['entity_id'] ? ' #' . $l['entity_id'] : '')) : '—' ?></td>
                <td><?= e($l['details'] ?? '') ?></td>
                <td><small><?= e($l['ip'] ?? '') ?></small></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?= partial('pagination', ['page' => $page, 'pages' => $pages, 'path' => '/admin/journal']) ?>
<?php else: ?>
    <div class="empty"><?= icon('log') ?><h2>Aucune entrée</h2><p>Rien n'a encore été enregistré pour ce filtre.</p></div>
<?php endif; ?>
