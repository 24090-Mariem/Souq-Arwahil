# Sécurité — protections en place et limites

Ce document décrit ce qui est **réellement implémenté** et comment cela a été **vérifié** (voir `docs/TESTS.md`). Aucune application n'est « sûre » de façon garantie : ces mesures réduisent les risques connus, elles ne remplacent ni un audit externe ni une exploitation rigoureuse (HTTPS, sauvegardes, mises à jour).

## Failles de l'ancienne application et traitement

| Ancien problème | Traitement | Vérifié par |
|---|---|---|
| Pages d'administration sans authentification | Toutes les routes `/admin/*` exigent un compte `admin` actif, vérifié côté serveur à chaque requête (`Router::guard`) | Tests HTTP « Contrôle d'accès par rôle » |
| `admin/register_admin.php` : n'importe qui pouvait créer un administrateur | Supprimé du nouveau code. Premier administrateur créé en ligne de commande (`bin/create-admin.php`), les suivants par un administrateur connecté qui confirme avec son propre mot de passe | Test : l'ancienne URL renvoie 404 (Apache et serveur PHP) |
| Envoi de fichiers sans contrôle (exécution de code possible) | Voir « Fichiers envoyés » ci-dessous | Tests : faux JPEG contenant du PHP rejeté ; `.php` déposé dans `uploads/` non exécuté sous Apache |
| XSS via `onclick` et sorties non échappées | Toutes les sorties passent par `e()` (`htmlspecialchars`, UTF-8) ; aucun JavaScript en ligne ; CSP stricte | Tests : nom, avis et recherche contenant `<script>` affichés échappés |
| Requêtes SQL concaténées | PDO avec requêtes préparées **natives** (`ATTR_EMULATE_PREPARES = false`) partout ; tris et filtres sur liste blanche | Test : recherche `' OR 1=1 --` sans effet |
| Formats de session incohérents | Une seule structure de session (`Auth`), relue en base à chaque requête | Tests de rôles, suspension, changement de mot de passe |
| Panier/commande factices | Commandes réelles en transaction, stock verrouillé (`SELECT … FOR UPDATE`) | Tests « Panier, commande, stock » |
| Chemins absolus `C:/wamp64/...` | Chemins construits avec `__DIR__`/`BASE_PATH`, URL avec détection du sous-dossier | Tests sous Apache (`/PI-master`) et serveur PHP (racine) |

## Authentification et sessions

- Mots de passe hachés avec `password_hash` (bcrypt) ; les anciens hachages bcrypt importés restent valides. Politique : 8 caractères minimum, au moins une lettre et un chiffre.
- Connexion : `session_regenerate_id(true)` (anti-fixation) et renouvellement du jeton CSRF. Message d'erreur identique que l'e-mail existe ou non, et vérification d'un hachage factice quand le compte n'existe pas, pour limiter l'énumération par le temps de réponse.
- **Limitation des tentatives** (table `throttle`) : connexion 5 échecs par e-mail et 20 par adresse IP sur 15 minutes ; demandes de réinitialisation 5 par IP et 3 par e-mail par heure ; formulaire de contact 5 messages par IP et par heure, plus un champ piège invisible contre les robots.
- Cookie de session `SOUQSESSID` : `HttpOnly`, `SameSite=Lax`, `Secure` automatiquement en HTTPS ; mode strict de session ; expiration après 2 h d'inactivité.
- L'utilisateur est **relu en base à chaque requête** : un compte suspendu est déconnecté immédiatement ; un changement de mot de passe invalide les autres sessions (horodatage `password_changed_at`).
- Vendeurs en attente ou comptes suspendus : connexion refusée avec un message explicite.
- **Mot de passe oublié** : jeton aléatoire de 256 bits, stocké uniquement **haché (SHA-256)**, valable 1 h, à usage unique ; réponse identique que l'adresse existe ou non.
- Déconnexion uniquement en POST avec jeton CSRF.

## Autorisations

- Chaque route déclare son rôle (`client`, `vendor`, `admin`) ; le contrôle est fait côté serveur, jamais seulement dans l'interface.
- **Propriété des données** : un vendeur ne lit et ne modifie que ses produits (`WHERE vendor_id = :moi`) et ne voit que ses lignes de commande ; un client ne voit que ses commandes, adresses et justificatifs. Un accès à la ressource d'autrui renvoie 404 ou 403.
- Un administrateur ne peut pas suspendre son propre compte. Un compte importé avec une adresse provisoire ne peut pas être réactivé avant correction.
- Transitions de statut de commande contrôlées par une table de transitions (impossible de passer de « en attente » à « livrée ») ; un paiement à la livraison ne peut être enregistré qu'après livraison ; un transfert mobile n'est marqué payé que lorsqu'un administrateur valide une déclaration existante.

## CSRF

Jeton de session de 256 bits vérifié (`hash_equals`) sur **toutes** les requêtes POST, de façon centralisée dans le routeur. Jeton absent ou falsifié → requête refusée (419, message « formulaire expiré »).

## Fichiers envoyés

- Taille maximale : 5 Mo ; types acceptés : JPEG, PNG, WebP, déterminés par le **contenu réel** (`finfo`) et non par l'extension ou le type annoncé ; dimensions vérifiées avec `getimagesize` (minimum imposé selon l'usage).
- L'image est **décodée puis réencodée en WebP** avec GD : tout contenu caché (script, métadonnées) est éliminé.
- Nom de fichier **aléatoire** (128 bits) dans un dossier daté ; le nom d'origine n'est jamais utilisé.
- Seuls les fichiers réellement envoyés par HTTP sont acceptés (`is_uploaded_file`).
- `public/uploads/.htaccess` désactive l'exécution de PHP et refuse les extensions de script, HTML, SVG et JS.
- **Justificatifs de paiement** stockés hors du dossier public (`storage/private/`), servis par un contrôleur qui vérifie que le demandeur est le client concerné ou un administrateur.
- Les images importées de l'ancienne application (`uploads/legacy/`) ne sont jamais supprimées par le code.

## En-têtes HTTP

Envoyés par l'application (fonctionne même sans `mod_headers`) :
`Content-Security-Policy` (`default-src 'self'`, aucun script ni style en ligne, `frame-ancestors 'none'`, `form-action 'self'`), `X-Frame-Options: DENY`, `X-Content-Type-Options: nosniff`, `Referrer-Policy: strict-origin-when-cross-origin`, `Permissions-Policy`, `Cross-Origin-Opener-Policy`, `Strict-Transport-Security` (en HTTPS uniquement), `Cache-Control: no-store` sur les pages dynamiques ; suppression de `X-Powered-By`.

## Exposition des fichiers

- Le `.htaccess` racine redirige toutes les requêtes vers `public/` ; `app/`, `config/`, `database/`, `bin/`, `storage/`, `tests/`, `docs/` contiennent en plus un `.htaccess` « Require all denied ». `.env`, `*.sql`, `*.log`, `*.md`, `*.json`, `.git` sont refusés.
- Les scripts de l'ancienne application (`admin/`, `includes/`, `connexion.php`, `panier.php`, etc.) ont été **supprimés** le 14/12/2026 avec votre accord. Ils restent dans la sauvegarde `PI-master-sauvegarde-2026-12-14` et dans l'historique git. Avant leur suppression, on avait vérifié qu'ils n'étaient plus joignables sous Apache (404).

## Erreurs et journaux

- `APP_DEBUG=false` : aucun message technique (SQL, chemin, trace) n'est montré au visiteur ; page d'erreur générique.
- Erreurs écrites dans `storage/logs/app.log`. Actions sensibles (connexions, validations, paiements, statuts, suppressions) tracées dans `activity_logs` avec auteur, date et IP, consultables dans *Administration › Journal*.

## Secrets

Aucun secret dans le code : base de données, SMTP et numéros marchands sont lus depuis `.env` (non versionné). `.env.example` ne contient aucune valeur sensible. Les variables d'environnement du serveur priment sur `.env`.

## Limites connues et recommandations

- **HTTPS non testé** : l'environnement WAMP local est en HTTP. En production, imposer HTTPS (le cookie `Secure` et HSTS s'activent automatiquement).
- **Pas de double authentification** pour les administrateurs.
- **Pas d'antivirus** sur les fichiers envoyés (le réencodage d'image neutralise les contenus cachés dans les images, seul type accepté).
- **Paiements mobiles** : vérification manuelle par l'administration, faute d'API marchande publique documentée pour Bankily, Masrvi et Sedad. Le risque d'une fausse référence est couvert par la vérification humaine sur le relevé marchand ; une référence ne peut être enregistrée qu'une fois par moyen de paiement.
- **E-mails** : en mode `log` (défaut), aucun e-mail n'est envoyé ; la réinitialisation de mot de passe nécessite la configuration SMTP en production.
- La limitation des tentatives se fait par IP : derrière un proxy inverse, il faudrait transmettre l'IP réelle de façon fiable.
