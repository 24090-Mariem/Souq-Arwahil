<?php /** @var array $settings @var array $slides */
$s = static fn (string $k) => old($k, (string) ($settings[$k] ?? ''));
?>
<div class="dash-head"><div><h1>Page d'accueil et réglages</h1><p>Logo, textes de présentation, coordonnées, frais de livraison et diaporama.</p></div>
    <div class="actions"><a class="btn btn-secondary" href="<?= e(url('/')) ?>"><?= icon('external', 'icon-sm') ?> Voir l'accueil</a></div></div>

<div class="grid-2-even">
    <section class="panel" aria-labelledby="r-title">
        <div class="panel-head"><h2 id="r-title">Réglages du site</h2></div>
        <form class="form-grid" method="post" action="<?= e(url('/admin/contenu/reglages')) ?>" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <div class="field"><label for="site_tagline">Accroche (sous le logo et dans le titre des pages)</label><input class="input" id="site_tagline" name="site_tagline" required maxlength="150" value="<?= e($s('site_tagline')) ?>"<?= aria_for('site_tagline') ?>><?= error_for('site_tagline') ?></div>
            <div class="field"><label for="home_intro">Texte d'introduction de l'accueil</label><textarea class="textarea" id="home_intro" name="home_intro" rows="3" maxlength="600"<?= aria_for('home_intro') ?>><?= e($s('home_intro')) ?></textarea><?= error_for('home_intro') ?></div>
            <div class="form-grid cols-2">
                <div class="field"><label for="contact_email">E-mail de contact public</label><input class="input" id="contact_email" name="contact_email" type="email" value="<?= e($s('contact_email')) ?>"<?= aria_for('contact_email') ?>><?= error_for('contact_email') ?></div>
                <div class="field"><label for="contact_phone">Téléphone public</label><input class="input" id="contact_phone" name="contact_phone" inputmode="tel" value="<?= e($s('contact_phone')) ?>"<?= aria_for('contact_phone') ?>><?= error_for('contact_phone') ?></div>
                <div class="field"><label for="shipping_fee">Frais de livraison par commande (MRU)</label><input class="input" id="shipping_fee" name="shipping_fee" inputmode="decimal" required value="<?= e($s('shipping_fee')) ?>"<?= aria_for('shipping_fee') ?>><p class="hint">0 = livraison offerte.</p><?= error_for('shipping_fee') ?></div>
            </div>
            <div class="field">
                <label for="logo">Logo</label>
                <?php if (!empty($settings['logo_path'])): ?><img class="thumb-lg" src="<?= e(upload_url($settings['logo_path'])) ?>" alt="Logo actuel"><?php endif; ?>
                <input class="input" id="logo" name="logo" type="file" accept="image/jpeg,image/png,image/webp"<?= aria_for('logo') ?>>
                <p class="hint">Image carrée de préférence, 64 pixels de côté au minimum.</p>
                <?= error_for('logo') ?>
            </div>
            <div><button class="btn" type="submit">Enregistrer les réglages</button></div>
        </form>
    </section>

    <section class="panel" aria-labelledby="d-title">
        <div class="panel-head"><h2 id="d-title">Diaporama de l'accueil</h2></div>
        <?php if ($slides): ?>
            <ul class="edit-list">
                <?php foreach ($slides as $sl): ?>
                    <li>
                        <details class="edit-row">
                            <summary>
                                <img class="thumb" src="<?= e(upload_url($sl['image_path'])) ?>" alt="" width="44" height="54" loading="lazy">
                                <span><strong><?= e($sl['title'] ?: 'Sans titre') ?></strong><br><small class="muted">Position <?= (int) $sl['position'] ?></small></span>
                                <?= $sl['is_active'] ? '<span class="badge badge-ok">Affichée</span>' : '<span class="badge">Masquée</span>' ?>
                                <span class="btn btn-ghost btn-sm"><?= icon('edit', 'icon-sm') ?> Modifier</span>
                            </summary>
                            <form class="form-grid edit-panel" method="post" action="<?= e(url('/admin/contenu/diapositives/' . (int) $sl['id'])) ?>" enctype="multipart/form-data">
                                <?= csrf_field() ?>
                                <?= partial('slide-fields', ['sl' => $sl, 'sfx' => '-' . (int) $sl['id']]) ?>
                                <div class="row-actions">
                                    <button class="btn" type="submit">Enregistrer</button>
                                    <button class="btn btn-danger" type="submit" form="del-slide-<?= (int) $sl['id'] ?>">Supprimer</button>
                                </div>
                            </form>
                        </details>
                        <form id="del-slide-<?= (int) $sl['id'] ?>" method="post" action="<?= e(url('/admin/contenu/diapositives/' . (int) $sl['id'] . '/supprimer')) ?>" data-confirm="Supprimer cette diapositive ?" hidden><?= csrf_field() ?></form>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php else: ?>
            <p class="muted small">Aucune diapositive : l'accueil affiche alors uniquement le texte d'introduction.</p>
        <?php endif; ?>
        <details class="edit-row"<?= isset(errors()['slide_image']) ? ' open' : '' ?>>
            <summary class="btn btn-secondary btn-sm"><?= icon('plus', 'icon-sm') ?> Ajouter une diapositive</summary>
            <form class="form-grid edit-panel" method="post" action="<?= e(url('/admin/contenu/diapositives')) ?>" enctype="multipart/form-data" data-once>
                <?= csrf_field() ?>
                <?= partial('slide-fields', ['sl' => [], 'sfx' => '-new']) ?>
                <div><button class="btn" type="submit">Ajouter</button></div>
            </form>
        </details>
    </section>
</div>
