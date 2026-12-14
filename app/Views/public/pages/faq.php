<?php
$sections = [
    'acheter' => ['Acheter', [
        ['Faut-il un compte pour commander ?', 'Vous pouvez remplir votre panier sans compte. Pour valider la commande, il faut créer un compte client : il sert à suivre la livraison et à retrouver vos commandes. Votre panier est conservé à la connexion.'],
        ['Quels moyens de paiement sont acceptés ?', 'Le paiement à la livraison, et les transferts par portefeuille mobile (Bankily, Masrvi, Sedad) lorsqu\'ils sont proposés au moment de la commande. Aucun paiement n\'est prélevé automatiquement en ligne.'],
        ['Comment payer par transfert mobile ?', 'Après la commande, la page de votre commande affiche le numéro sur lequel effectuer le transfert et le montant exact. Saisissez ensuite la référence de transaction reçue par SMS. Notre équipe vérifie le transfert puis marque la commande payée.'],
        ['Puis-je annuler une commande ?', 'Oui, depuis votre espace, tant que la commande n\'a pas été confirmée. Ensuite, contactez-nous via la page Contact.'],
        ['Comment suivre ma commande ?', 'Dans Mon espace > Mes commandes : chaque changement de statut y est daté, et vous recevez une notification.'],
    ]],
    'vendre' => ['Vendre', [
        ['Comment ouvrir une boutique ?', 'Remplissez le formulaire « Ouvrir une boutique » avec vos coordonnées, votre NNI et une présentation de votre travail. Notre équipe examine la demande ; vous pourrez publier vos produits dès l\'approbation.'],
        ['Qui fixe les prix ?', 'Vous. Vous gérez aussi vos photos, vos descriptions et votre stock depuis l\'espace vendeur.'],
        ['Comment suis-je informé d\'une commande ?', 'Vous recevez une notification dans votre espace vendeur. Une fois la commande confirmée par l\'administration, vous indiquez sa préparation puis son expédition.'],
    ]],
    'compte' => ['Compte et sécurité', [
        ['J\'ai oublié mon mot de passe.', 'Utilisez le lien « Mot de passe oublié » de la page de connexion. Vous recevrez un lien valable une heure.'],
        ['Mes données sont-elles partagées ?', 'Le vendeur reçoit uniquement les informations nécessaires à la livraison de vos articles. Consultez notre politique de confidentialité.'],
    ]],
];
?>
<div class="container page-head">
    <h1>Questions fréquentes</h1>
    <p>Vous ne trouvez pas la réponse ? <a href="<?= e(url('/contact')) ?>">Écrivez-nous</a>.</p>
</div>
<div class="container section-tight">
    <div class="prose">
        <?php foreach ($sections as $id => [$heading, $items]): ?>
            <h2 id="<?= e($id) ?>"><?= e($heading) ?></h2>
            <?php foreach ($items as [$q, $a]): ?>
                <details class="faq-item">
                    <summary><?= e($q) ?></summary>
                    <p><?= e($a) ?></p>
                </details>
            <?php endforeach; ?>
        <?php endforeach; ?>
    </div>
</div>
