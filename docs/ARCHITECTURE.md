# Architecture, fonctionnalités et limites

## Choix techniques

- **PHP natif 8.1+ et MySQL**, sans framework, conformément à la demande (pas de migration Laravel/React sans besoin démontré). L'ancienne application était en PHP procédural ; la nouvelle garde la même pile, hébergeable sur WAMP ou tout hébergement PHP mutualisé.
- **MVC avec contrôleur frontal** : toutes les requêtes passent par `public/index.php` → `Router` → contrôleur → vue.
- **Chargement PSR-4** (`App\` → `app/`) par un chargeur intégré ; `composer.json` déclare la même correspondance.
- Aucune dépendance externe : polices auto-hébergées, icônes SVG intégrées, aucun CDN (compatible avec la CSP stricte et utilisable hors ligne en local).

## Organisation du code

```
public/index.php          Contrôleur frontal : en-têtes de sécurité, session, routage, pages d'erreur
app/bootstrap.php         Constantes, chargeur PSR-4, .env, configuration, gestion des erreurs
app/routes.php            Toutes les routes (URL en français) avec leurs exigences : auth, rôle, invité
app/Core/                 Noyau : Router, Request, Session, Csrf, Auth, Database (PDO), Validator,
                          Uploader, Mailer, Throttle, View, SecurityHeaders, ErrorHandler, Icons
app/Models/               Accès aux données du catalogue : Product, Category, Setting
app/Services/             Règles métier : CartService, OrderService, PricingService, ProductService,
                          Notifier, Payment/ (CashOnDelivery, MobileWalletTransfer, PaymentRegistry)
app/Controllers/          Public (Home, Catalog, Page, Auth, Cart, Checkout, Media),
                          Account/ (client), Vendor/ (vendeur), Admin/ (administration)
app/Views/                layouts/ (public, auth, dashboard, minimal), partials/, public/, auth/,
                          account/, vendor/, admin/, errors/
config/                   app, database, mail, payments (valeurs lues depuis .env)
database/database.sql     Schéma complet (InnoDB, utf8mb4, clés étrangères, index, contraintes)
bin/                      install.php, migrate-legacy.php, create-admin.php
public/assets/            css/app.css (système de design), js/app.js (amélioration progressive), fonts/, img/
```

Principes :
- Les contrôleurs restent minces : validation, appel d'un service, rendu ou redirection.
- Les règles sensibles (prix, stock, statuts, paiements) sont dans les **services**, exécutées en **transaction**, avec les prix toujours recalculés côté serveur.
- Les vues n'affichent que des données échappées et n'exécutent aucune requête, à l'exception des compteurs de la barre latérale.
- Le JavaScript améliore l'expérience (panier sans rechargement, confirmations, aperçu d'images, diaporama) ; **tout fonctionne sans JavaScript**.

## Base de données (`souq_arwahil`)

| Domaine | Tables |
|---|---|
| Comptes | `users` (rôle admin/vendor/client, statut active/pending/suspended), `vendor_profiles`, `addresses`, `password_resets`, `throttle` |
| Catalogue | `categories`, `vendor_categories` (catégories autorisées par vendeur), `products` (toujours rattaché à un vendeur), `product_images`, `reviews` (un avis par client et produit, acheteurs livrés uniquement) |
| Achat | `cart_items` (panier persistant des clients connectés), `favorites`, `orders` (jeton de validation unique contre les doublons), `order_items` (copie du nom et du prix au moment de l'achat, statut de préparation par vendeur), `order_status_history`, `payments` (référence unique par moyen) |
| Contenu | `promotions`, `home_slides`, `settings`, `contact_messages` |
| Suivi | `notifications`, `activity_logs`, `schema_migrations` |

Cycle d'une commande : `pending` (passée) → `confirmed` → `processing` → `shipped` → `delivered`, annulation possible jusqu'à l'expédition (le stock est alors rétabli). Paiement : `unpaid` → `pending_verification` → `paid` ou `failed` (`refunded` est prévu dans le schéma, sans écran dédié).

## Paiement en Mauritanie

Recherche effectuée (décembre 2026) : les portefeuilles mobiles Bankily (BPM), Masrvi (BMCI) et Sedad sont les moyens de paiement numériques courants. Aucune API marchande publique et documentée n'a été trouvée ; l'intégration directe passe par un contrat avec la banque concernée. Sources consultées : guide commercial e-commerce Mauritanie de trade.gov, article d'un intégrateur (sigosoft.com) indiquant qu'un contrat marchand BMCI est nécessaire pour Masrvi.

Solution implémentée, sans simulation :
1. **Paiement à la livraison** : enregistré comme encaissé par l'administration **après** la livraison seulement.
2. **Transfert mobile manuel** : le client voit le numéro marchand et le montant exact, effectue le transfert, puis déclare la référence (et éventuellement une capture). L'administration vérifie sur son relevé et accepte ou refuse. **Aucune commande n'est marquée payée sans cette vérification.**
3. L'architecture `PaymentMethod` permet d'ajouter une vraie passerelle (API) le jour où un contrat marchand est signé, sans toucher au reste du code.

## Fonctionnalités réalisées

**Public** : accueil (diaporama administrable dans une arche, catégories, nouveautés, offres, artisans mis en avant) ; catalogue avec recherche, filtres (catégorie, prix, disponibilité), tri et pagination ; fiche produit (galerie, stock, remise, boutique, avis vérifiés, produits similaires) ; liste des artisans et vitrine de chaque boutique ; offres en cours ; à propos, FAQ, conditions, confidentialité, contact (protégé contre les robots).

**Authentification** : inscription client, demande d'ouverture de boutique (validée par l'administration), connexion unique pour les trois rôles avec redirection adaptée, déconnexion, mot de passe oublié et réinitialisation, changement de mot de passe, messages d'erreur par champ et saisie conservée.

**Client** : tableau de bord, informations et adresses, panier unique (conservé à la connexion), validation de commande, historique et détail avec suivi d'étapes, annulation tant que non confirmée, déclaration de paiement mobile, favoris, notifications, avis après livraison.

**Vendeur** : tableau de bord (ventes du mois et cumulées, graphique sur 6 mois, meilleures ventes, stock faible, commandes à préparer), produits (création, modification, jusqu'à 6 photos, stock rapide, brouillon, suppression ou archivage s'il a déjà été vendu), uniquement ses propres produits et dans ses catégories autorisées, commandes reçues limitées à ses articles avec étapes de préparation, profil public de la boutique.

**Administration** : vue d'ensemble (actions en attente, chiffres, graphiques), commandes (filtres, transitions de statut, vérification des paiements, justificatifs), vendeurs (validation, suspension, création, catégories autorisées, mise en avant), produits de toutes les boutiques (modification, réattribution, archivage), catégories, offres promotionnelles (annonce ou remise sur tout, une catégorie ou un produit, avec période), page d'accueil (logo, textes, coordonnées, frais de livraison, diaporama), clients, administrateurs, messages de contact, journal d'activité.

**Transversal** : design responsive inspiré de l'artisanat mauritanien (indigo des melhfa, sable, fuchsia, safran ; titres en Reem Kufi ; arche de Chinguetti ; frise de losanges), accessibilité (lien d'évitement, libellés, messages d'erreur reliés aux champs, focus visible, navigation clavier, respect de « réduire les animations »), images en chargement différé, réencodage WebP, versionnement des fichiers statiques.

## Limites restantes

- **Paiement en ligne automatique** : non disponible (pas d'API publique ; voir ci-dessus). Vérification manuelle des transferts.
- **E-mails** : journalisés dans `storage/logs/mail.log` tant que le SMTP n'est pas configuré dans `.env`. Les notifications dans l'application fonctionnent sans SMTP.
- **Données importées** : les 52 anciens produits n'avaient pas de vendeur ; ils sont rattachés à un vendeur par défaut et doivent être réattribués au bon artisan par l'administration. Trois comptes importés (doublons d'e-mail) sont suspendus avec une adresse provisoire à corriger. Un produit est sans catégorie.
- **Contenus juridiques** (conditions, confidentialité) : modèles à faire valider juridiquement.
- **Remboursements** : le statut existe en base, mais aucun écran ne le gère (les remboursements se font hors plateforme).
- **Livraison** : un seul forfait par commande (réglable par l'administration), sans calcul par ville ni suivi transporteur.
- **Interface en français uniquement** : la police arabe est chargée et les noms arabes s'affichent, mais l'interface n'est pas traduite en arabe ni en mise en page de droite à gauche.
