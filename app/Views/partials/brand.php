<?php $logo = setting('logo_path'); ?>
<a class="brand" href="<?= e(url('/')) ?>" aria-label="Souq Arwahil — accueil">
    <?php if ($logo): ?>
        <img src="<?= e(upload_url($logo)) ?>" alt="" width="44" height="44">
    <?php else: ?>
        <span class="brand-mark" aria-hidden="true">س</span>
    <?php endif; ?>
    <span class="brand-name">Souq Arwahil<span>Artisanat de Mauritanie</span></span>
</a>
