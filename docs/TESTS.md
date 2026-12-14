# Rapport de tests

Campagne finale exécutée le **14/12/2026 à 16:09** sur la machine de développement. Les résultats ci-dessous sont ceux réellement obtenus ; les points non testés sont listés à la fin.

## Environnement

| Élément | Version / configuration |
|---|---|
| PHP | 8.2.13 (WAMP) pour l'exécution ; 8.1.26 pour la vérification de syntaxe (version minimale visée) |
| Apache | 2.4.58 de WAMP, lancé manuellement avec les **mêmes modules que WAMP** (`mod_headers`, `mod_expires`, `mod_deflate` inactifs), projet servi sous `/PI-master` avec `AllowOverride All` |
| Serveur PHP intégré | `php -S 127.0.0.1:8080 -t public public/index.php` (site servi à la racine) |
| MySQL | 8.2.0 de WAMP, lancé manuellement (les services Windows WAMP exigent des droits administrateur) |
| Base | `souq_arwahil_test` : schéma `database/database.sql` + import réel de `marchee_locale`. **Aucune donnée de test dans `souq_arwahil`.** |
| Navigateur (captures) | Microsoft Edge en mode headless |

## Résultats

| Campagne | Commande | Résultat |
|---|---|---|
| Syntaxe | `php -l` sur les 135 fichiers PHP de `app/`, `bin/`, `config/`, `public/`, `tests/` (PHP 8.1.26) | 135 / 135 sans erreur |
| Tests unitaires | `php tests/unit/run.php` | **36 / 36** réussis |
| Tests HTTP de bout en bout, serveur PHP | `php tests/http/run.php http://127.0.0.1:8080` | **193 / 193** réussis (audit de livraison du 14/12/2026 ; 142 / 142 avant l’ajout du groupe « Formulaires de gestion ») |
| Tests HTTP de bout en bout, Apache (WAMP, sous-dossier) | `php tests/http/run.php http://127.0.0.1:8081/PI-master` | **142 / 142** réussis (campagne antérieure à l’ajout des 51 vérifications de gestion, non relancée sous Apache : voir « Non testé ») |
| Liens du site réel | Parcours automatique en GET de `http://localhost/PI-master/` servi par WAMP sur la base réelle : 182 URL (100 pages, 82 ressources) | Aucun lien cassé, aucune erreur PHP |
| Pages publiques | GET de toutes les fiches produit (52 + produits de test), catégories (10) et vitrines (8) | Toutes en 200 sans erreur PHP, sauf les 2 vitrines de comptes suspendus → 404 (comportement voulu) |
| Protection des fichiers sous Apache | 25 URL sensibles testées (voir ci-dessous) | Toutes conformes |
| Images | 34 images de l'accueil et du catalogue (dont noms arabes, espaces, apostrophes) | 34 / 34 servies |
| Journal d'erreurs applicatif | `storage/logs/app.log` après les campagnes | Aucune erreur de l'application |

## Matrice des tests HTTP (193 vérifications, 14 groupes)

| Groupe | Nb | Ce qui est vérifié |
|---|---|---|
| En-têtes et session | 8 | CSP sans `unsafe-inline`, `X-Frame-Options`, `nosniff`, `Referrer-Policy`, cookie `HttpOnly` + `SameSite=Lax`, pas de `X-Powered-By` |
| CSRF | 4 | POST sans jeton ou avec jeton falsifié refusé, session restée anonyme |
| Inscription, XSS, session | 6 | Redirection après inscription, **régénération de l'identifiant de session**, nom `<script>` échappé, mot de passe haché, erreurs par champ, saisie conservée sans le mot de passe |
| Contrôle d'accès | 6 | Client → admin/vendeur : 403 (GET et POST) ; visiteur → espace client : redirection ; ancienne page d'inscription admin : 404 |
| Tentatives de connexion | 2 | 6e tentative bloquée ; message générique en cas d'échec |
| Administration | 19 | 13 pages d'administration en 200 sans erreur, formulaires produit et vendeur, achat interdit à l'admin, création de catégorie et refus du doublon |
| Boutiques et produits | 24 | Demande de boutique en attente, photo réencodée en WebP avec nom aléatoire, connexion refusée tant que non validée, vitrine invisible, validation + notification, pages vendeur, 403 sur admin/client ; création de produit rattachée au vendeur ; **faux JPEG contenant du PHP rejeté** ; image trop petite rejetée ; prix négatif / stock invalide / catégorie inexistante refusés ; **accès, stock et suppression du produit d'un autre vendeur sans effet** |
| Panier et commande | 29 | Ajout, quantité supérieure au stock refusée, réponse JSON pour fetch, commande créée, **stock décrémenté**, panier vidé, **montant recalculé côté serveur**, adresse enregistrée, **double soumission sans 2e commande**, notification vendeur ; accès croisé entre clients refusé ; transitions invalides refusées ; vendeur bloqué avant confirmation ; workflow complet jusqu'à « livrée » ; encaissement à la livraison refusé avant livraison puis accepté après ; avis réservé aux acheteurs livrés et échappé |
| Annulation et stock | 4 | Annulation client, **stock rétabli**, stock jamais négatif |
| Paiement mobile | 13 | Instructions avec numéro marchand et montant, **validation impossible sans déclaration**, déclaration avec justificatif, **justificatif hors du dossier public**, accès au justificatif : client concerné et admin oui, autre client 403, visiteur refusé ; refus puis nouvelle déclaration puis validation ; plus de déclaration après paiement |
| Favoris, notifications, contact, recherche | 13 | Ajout/retrait de favori, pages client, notifications lues, message de contact enregistré, **robot (champ piège) ignoré**, recherche avec injection SQL/XSS sans effet, identifiant non numérique en 404, tri inconnu ignoré |
| Mot de passe oublié | 7 | Même réponse pour un e-mail inconnu, lien envoyé, **jeton stocké haché**, nouveau mot de passe actif, ancien refusé, lien à usage unique, **autres sessions invalidées** |
| Formulaires de gestion | 51 | Vendeur : modification de produit (prix « 2 800 »), stock négatif refusé, ajout et suppression de photo, dernière photo protégée, **photo d’un autre vendeur intouchable**, profil de boutique et vitrine, suppression réelle d’un produit jamais commandé, **archivage d’un produit déjà commandé** (ligne de commande conservée, produit invisible). Client : profil, e-mail déjà pris refusé, adresse par défaut, **adresse et notification d’autrui en 404**. Admin : réattribution d’un produit à une autre boutique avec notification, catégorie renommée / utilisée non supprimable / vide supprimée, offre −10 % appliquée sur la fiche puis désactivée et supprimée, offre invalide refusée, réglages affichés, frais de livraison négatifs refusés et ajoutés au total, diapositive ajoutée / lien externe refusé / supprimée, boutique créée par l’admin avec catégorie restreinte (catégorie non autorisée refusée au vendeur), **création d’admin impossible sans le mot de passe actuel**, message traité, 7 filtres de listes |
| Suspension et déconnexion | 7 | Session d'un client suspendu coupée immédiatement, connexion refusée, un admin ne peut pas se suspendre, compte importé à e-mail provisoire non réactivable, journal alimenté, déconnexion en GET refusée, en POST effective |

### Protection des fichiers sous Apache (sous-dossier `/PI-master`)

- **403** : `/.env`, `/.env.example`, `/database/database.sql`, `/storage/logs/app.log`, `/app/bootstrap.php`, `/config/database.php`, `/bin/install.php`, `/.git/config`, `/composer.json`, `/README.md`, `/tests/http/run.php`, `/storage/private/`.
- **404** (anciens scripts désormais injoignables) : `/admin/gestions_vendeur.php`, `/admin/register_admin.php`, `/connexion.php`, `/includes/`. Ces fichiers ont ensuite été supprimés (voir `SECURITY.md`).
- **Non exécuté** : un fichier `_sonde.php` déposé dans `public/uploads/` → 403 ; un fichier PHP nommé `.php.jpg` → servi comme fichier, code non exécuté. Les deux fichiers de sonde ont été supprimés après le test.

## Tests unitaires (36)

Validator : champs requis, e-mail, 5 formats de téléphone mauritanien acceptés et 4 refusés, normalisation `+222`, politique de mot de passe, confirmation, NNI, numérique/entier, liste fermée, chemins internes et refus de 3 liens externes (`https://`, `//`, `javascript:`). Aides : échappement HTML, format monétaire MRU, translittération des slugs (dont l'arabe). Uploader : refus d'un fichier non issu d'un envoi HTTP, refus d'une erreur d'envoi, **jamais de suppression d'une image importée**, refus de supprimer hors du dossier uploads.

## Revue visuelle

Captures Edge headless : accueil (1440 px et 500 px), catalogue, fiche produit, connexion, tableau de bord administrateur, détail de commande admin, offres, tableau de bord vendeur, formulaire produit, tableau de bord et commande client. Les pages connectées ont été rendues hors ligne depuis les vrais contrôleurs et la base de test. Défauts trouvés et corrigés : marges du diaporama, alignement des panneaux, coupure des références de commande, bouton d'envoi de fichier sans style.

## Anomalies trouvées par les tests et corrigées

| Anomalie | Correction |
|---|---|
| Images dont le nom contient des espaces, apostrophes ou caractères arabes non servies par le serveur PHP intégré | Décodage de l'URL avant le service des fichiers statiques (`public/index.php`) |
| Ouvrir la page de commande dans un 2e onglet invalidait le 1er formulaire | Jeton de commande stable jusqu'à la commande, toujours unique en base |
| Sous Apache, `/admin` redirigeait vers `/admin/` (dossier de l'ancienne application homonyme) | `DirectorySlash Off` dans le `.htaccess` racine |
| La règle « lien interne » acceptait `//site-externe` | Expression régulière corrigée |
| Un tableau envoyé (`categories[]`) pouvait provoquer une erreur dans `old()` | `old()` ignore les tableaux ; nouvelle aide `old_array()` |
| Des attributs `style=` (bloqués par la CSP) dans 3 vues | Remplacés par des classes CSS |
| Les variables d'environnement du serveur ne primaient pas sur `.env` | Ordre de priorité corrigé (`Env::get`) |
| Saisie du mot de passe visible sous Windows dans `create-admin.php` | Saisie masquée via PowerShell |

Deux attentes de test ont été corrigées, car elles étaient fausses et non l'application : une quantité supérieure au stock est **refusée** avec un message (et non plafonnée en silence), et `e()` encode l'apostrophe en `&apos;` (équivalent sûr de `&#039;`).

## Non testé

- **HTTPS** (cookie `Secure`, HSTS) : pas de certificat dans l'environnement local.
- **Services Windows WAMP** : Apache et MySQL ont été lancés manuellement avec les binaires de WAMP, faute de droits administrateur pour démarrer les services. MySQL tournait avec sa configuration par défaut (`sql_mode` strict), non avec le `my.ini` de WAMP ; l'application impose de toute façon son propre `sql_mode` à chaque connexion.
- **Interactions JavaScript dans un vrai navigateur** (ajout au panier sans rechargement, boîtes de confirmation, aperçu d'image, menus mobiles) : l'API JSON est testée, mais pas l'exécution du script en conditions réelles. Le site fonctionne sans JavaScript (chemin testé).
- **Largeur 390 px** : Edge headless impose une largeur minimale d'environ 500 px ; la mise en page mobile a été vérifiée à 500 px seulement. Tests sur vrais téléphones à faire.
- **Lecteur d'écran et mesure automatique des contrastes** : non réalisés (structure accessible vérifiée à la lecture du code : libellés, `aria-*`, ordre des titres).
- **Envoi réel d'e-mails** (SMTP non configuré) : seul le mode journal a été testé.
- **Transfert Bankily/Masrvi/Sedad réel** : aucun compte marchand ; le parcours a été testé avec un numéro fictif dans la base de test.
- **Concurrence** (deux clients achetant le dernier exemplaire au même instant) : protégée par verrouillage `SELECT … FOR UPDATE` en transaction, mais non testée en charge simultanée.
- **Performance et charge** : non mesurées (seul repère : l’accueil répond en 28 ms en local, page de 35 Ko).
- **Groupe « Formulaires de gestion » sous Apache** : ces 51 vérifications ont été exécutées uniquement sur le serveur PHP intégré. Sous Apache, les tests auraient écrit dans la base réelle, car l’Apache de WAMP la sert, et le script refuse toute base qui n’est pas une base de test.
- **Saisie masquée de `create-admin.php` sous Windows** : non testable en session non interactive.
