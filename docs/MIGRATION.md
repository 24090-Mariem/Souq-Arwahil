# Migration des données — `marchee_locale` → `souq_arwahil`

## Principe

La nouvelle application utilise une **nouvelle base** `souq_arwahil`, distincte de l'ancienne. L'ancienne base `marchee_locale` n'est **jamais modifiée** : le script d'import l'ouvre en lecture seule (`SET SESSION TRANSACTION READ ONLY`) et n'y envoie aucune écriture. On peut donc revenir à l'ancienne application à tout moment.

| Étape | Commande | Effet |
|---|---|---|
| 0. Sauvegarde | `mysqldump marchee_locale > marchee_locale_AAAA-MM-JJ.sql` | Copie de l'ancienne base (faite le 14/12/2026, avec une copie complète du projet dans `PI-master-sauvegarde-2026-12-14`). |
| 1. Schéma | `php bin/install.php` | Crée `souq_arwahil` et ses tables (`database/database.sql`). Rejouable sans risque (`CREATE TABLE IF NOT EXISTS`). |
| 2. Simulation | `php bin/migrate-legacy.php --dry-run` | Fait tout l'import dans une transaction puis l'**annule** ; affiche le rapport. |
| 3. Import | `php bin/migrate-legacy.php` | Même chose, validée. Tout ou rien. Ne peut s'appliquer qu'une fois (table `schema_migrations`). |
| 4. Administrateur | `php bin/create-admin.php` | Seulement s'il faut un nouvel administrateur (les anciens sont importés). |

Le rapport de chaque exécution est enregistré dans `storage/logs/`.

## Correspondance des données

| Ancien | Nouveau | Remarques |
|---|---|---|
| `administrateur` | `users` (rôle `admin`) | Les mots de passe (déjà hachés en bcrypt) sont conservés : les comptes se connectent avec leur mot de passe actuel. |
| `fournisseur` | `users` (rôle `vendor`, actif) + `vendor_profiles` | Nom de boutique, NNI, ville, photo. |
| `client` | `users` (rôle `client`) | |
| `categorie_produit` | `categories` | Slug généré à partir du nom. |
| `produit` | `products` + `product_images` | Prix, stock, description, image. |
| `offers` | `promotions` (type « annonce ») | **Aucune remise n'est appliquée automatiquement** : l'ancien système n'en définissait pas. L'administration peut en ajouter. |
| images du slider, logo | `home_slides`, réglage `logo_path` | |
| `commande`, `produit_commande` | — | Vides dans l'ancienne base (0 ligne) : rien à importer. |
| `uploads/` | `public/uploads/legacy/` | Fichiers déplacés tels quels (330 fichiers, aucun script). Le nouveau code ne supprime jamais un fichier de ce dossier. |

## Cas particuliers signalés (simulation du 14/12/2026)

- **Adresses e-mail en double** : dans l'ancienne application, un même e-mail pouvait exister à la fois comme administrateur, fournisseur et client. La nouvelle base impose un e-mail unique par compte. Le premier compte importé garde l'adresse ; les suivants (fournisseurs #39 et #42, client #3) sont importés **suspendus** avec une adresse provisoire `legacy-<table>-<id>@import.invalid`. Aucune donnée n'est perdue : l'administration renseigne la vraie adresse (Admin › Vendeurs / Clients) puis réactive le compte. La réactivation est refusée tant que l'adresse provisoire est en place.
- **Produits sans vendeur** : l'ancienne table `produit` n'avait aucun lien vers un fournisseur. Les 52 produits sont rattachés au premier fournisseur **actif** importé (option `--legacy-vendor=ID` pour en choisir un autre). L'administration peut ensuite réattribuer chaque produit (Admin › Produits › Modifier › Boutique).
- **Catégorie inconnue** : le produit #22367 porte la catégorie « 5 », qui n'existe pas ; il est importé sans catégorie.

## Retour arrière

Supprimer la base `souq_arwahil` (après accord) suffit à revenir à l'état d'avant ; l'ancienne base et l'ancien dossier d'images sont intacts dans la sauvegarde.
