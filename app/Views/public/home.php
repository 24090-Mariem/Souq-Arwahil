<?php
/** @var array $slides @var array $categories @var array $latest @var array $promotions @var array $artisans */
$intro = setting('home_intro', 'Melhfa, deraa, bijoux d\'argent ciselés, objets du thé et de la tente : chaque pièce est proposée directement par une artisane ou un artisan de Mauritanie.');
?>
<section class="hero" aria-labelledby="hero-title">
    <div class="container hero-inner">
        <div class="hero-copy">
            <h1 id="hero-title">L'artisanat de Mauritanie, directement de l'atelier</h1>
            <p class="hero-lead"><?= e($intro) ?></p>
            <form class="hero-search" action="<?= e(url('/catalogue')) ?>" method="get" role="search">
                <label class="sr-only" for="q-hero">Que cherchez-vous ?</label>
                <input class="input" id="q-hero" type="search" name="q" placeholder="Une melhfa, un collier, une théière…">
                <button class="btn" type="submit"><?= icon('search', 'icon-sm') ?> Rechercher</button>
            </form>
            <?php if ($categories): ?>
                <div class="hero-links">
                    <?php foreach (array_slice($categories, 0, 5) as $c): ?>
                        <a href="<?= e(url('/categorie/' . $c['slug'])) ?>"><?= e($c['name']) ?></a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <?php if ($slides): ?>
            <div class="hero-visual">
                <div class="arch hero-slides" aria-roledescription="carrousel" aria-label="Sélection de la semaine">
                    <?php foreach ($slides as $i => $s): ?>
                        <figure class="hero-slide<?= $i === 0 ? ' is-active' : '' ?>" <?= $i > 0 ? 'aria-hidden="true"' : '' ?> aria-roledescription="diapositive">
                            <img src="<?= e(upload_url($s['image_path'])) ?>" alt="<?= e($s['title'] ?: 'Pièce artisanale mise en avant') ?>" <?= $i === 0 ? 'fetchpriority="high"' : 'loading="lazy"' ?> width="460" height="575">
                            <?php if ($s['title'] || $s['subtitle']): ?>
                                <figcaption class="hero-caption">
                                    <?php if ($s['title']): ?><strong><?= e($s['title']) ?></strong><?php endif; ?>
                                    <?php if ($s['subtitle']): ?><span><?= e($s['subtitle']) ?></span><?php endif; ?>
                                    <?php if ($s['link_url']): ?> <a href="<?= e(url($s['link_url'])) ?>">Découvrir</a><?php endif; ?>
                                </figcaption>
                            <?php endif; ?>
                        </figure>
                    <?php endforeach; ?>
                </div>
                <?php if (count($slides) > 1): ?>
                    <div class="hero-dots">
                        <?php foreach ($slides as $i => $s): ?>
                            <button type="button" aria-label="Afficher l'image <?= $i + 1 ?>" <?= $i === 0 ? 'aria-current="true"' : '' ?>></button>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
    <div class="hero-band"></div>
</section>

<?php if ($categories): ?>
<section class="section" aria-labelledby="cat-title">
    <div class="container">
        <div class="section-head">
            <div>
                <h2 id="cat-title">Parcourir par savoir-faire</h2>
                <p>Textiles, bijoux, instruments, objets du quotidien.</p>
            </div>
            <a class="btn btn-ghost" href="<?= e(url('/catalogue')) ?>">Tout le catalogue <?= icon('chevron-right', 'icon-sm') ?></a>
        </div>
        <div class="cat-rail">
            <?php foreach ($categories as $c): ?>
                <a class="cat-tile" href="<?= e(url('/categorie/' . $c['slug'])) ?>">
                    <div class="cat-img"><img src="<?= e(upload_url($c['image_path'])) ?>" alt="" loading="lazy" width="200" height="200"></div>
                    <strong><?= e($c['name']) ?></strong>
                    <span><?= (int) $c['product_count'] ?> article<?= (int) $c['product_count'] > 1 ? 's' : '' ?></span>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<section class="section section-alt" aria-labelledby="new-title">
    <div class="container">
        <div class="section-head">
            <div>
                <h2 id="new-title">Arrivés récemment</h2>
                <p>Les dernières pièces publiées par les artisans.</p>
            </div>
            <a class="btn btn-ghost" href="<?= e(url('/catalogue', ['tri' => 'recent'])) ?>">Voir les nouveautés <?= icon('chevron-right', 'icon-sm') ?></a>
        </div>
        <?php if ($latest): ?>
            <div class="product-grid">
                <?php foreach ($latest as $p): ?>
                    <?= partial('product-card', ['p' => $p, 'favoriteIds' => \App\Controllers\CatalogController::favoriteIds()]) ?>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="empty"><?= icon('package') ?><h3>Le catalogue se prépare</h3><p>Les premiers produits seront bientôt en ligne.</p></div>
        <?php endif; ?>
    </div>
</section>

<?php if ($promotions): ?>
<section class="section" aria-labelledby="promo-title">
    <div class="container">
        <div class="section-head">
            <h2 id="promo-title">Offres du moment</h2>
            <a class="btn btn-ghost" href="<?= e(url('/offres')) ?>">Toutes les offres <?= icon('chevron-right', 'icon-sm') ?></a>
        </div>
        <div class="promo-grid">
            <?php foreach ($promotions as $pr): ?>
                <a class="promo-card" href="<?= e(url('/offres')) ?>">
                    <?php if ($pr['image_path']): ?><img src="<?= e(upload_url($pr['image_path'])) ?>" alt="" loading="lazy"><?php endif; ?>
                    <?php if ($pr['discount_percent']): ?><span class="promo-pct">−<?= (int) $pr['discount_percent'] ?> %</span><?php endif; ?>
                    <h3><?= e($pr['title']) ?></h3>
                    <?php if ($pr['ends_at']): ?><p>Jusqu'au <?= e(date_fr($pr['ends_at'])) ?></p><?php endif; ?>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<?php if ($artisans): ?>
<section class="section section-alt" aria-labelledby="art-title">
    <div class="container">
        <div class="section-head">
            <div>
                <h2 id="art-title">Les mains derrière les pièces</h2>
                <p>Des artisanes et artisans mis en avant par notre équipe.</p>
            </div>
            <a class="btn btn-ghost" href="<?= e(url('/artisans')) ?>">Tous les artisans <?= icon('chevron-right', 'icon-sm') ?></a>
        </div>
        <div class="artisan-grid">
            <?php foreach ($artisans as $a): ?>
                <a class="artisan-card" href="<?= e(url('/boutique/' . (int) $a['id'])) ?>">
                    <div class="arch"><img src="<?= e(upload_url($a['avatar_path'])) ?>" alt="" loading="lazy" width="300" height="400"></div>
                    <div>
                        <h3><?= e($a['shop_name']) ?></h3>
                        <p><?= (int) $a['product_count'] ?> pièce<?= (int) $a['product_count'] > 1 ? 's' : '' ?> en vente<?= $a['city'] ? ', ' . e($a['city']) : '' ?></p>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<section class="section" aria-labelledby="how-title">
    <div class="container">
        <h2 id="how-title" class="sr-only">Comment fonctionne Souq Arwahil</h2>
        <div class="value-row">
            <div><?= icon('store') ?><h3>Vendu par l'artisan</h3><p>Chaque boutique est vérifiée par notre équipe avant de publier. Vous savez qui a fabriqué ce que vous achetez.</p></div>
            <div><?= icon('wallet') ?><h3>Payer comme vous voulez</h3><p>À la livraison, ou par transfert mobile quand ce moyen est proposé. Une commande n'est marquée payée qu'après vérification.</p></div>
            <div><?= icon('truck') ?><h3>Suivi à chaque étape</h3><p>Confirmation, préparation, expédition, livraison : vous suivez votre commande depuis votre espace.</p></div>
        </div>
    </div>
</section>
