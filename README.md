# Souq Arwahil — place de marché de l'artisanat mauritanien

Application PHP native (architecture MVC, sans framework) et MySQL : catalogue d'artisans vérifiés, panier, commandes réelles avec suivi, paiement à la livraison ou par transfert mobile vérifié, espaces client, vendeur et administration.

- Architecture et fonctionnalités : [`docs/ARCHITECTURE.md`](docs/ARCHITECTURE.md)
- Sécurité (protections réellement en place) : [`docs/SECURITY.md`](docs/SECURITY.md)
- Tests exécutés et résultats : [`docs/TESTS.md`](docs/TESTS.md)
- Migration depuis l'ancienne base : [`docs/MIGRATION.md`](docs/MIGRATION.md)

## Prérequis

- WAMP (testé avec Apache 2.4.58, PHP 8.2.13, MySQL 8.2) — PHP **8.1 minimum**
- Extensions PHP : `pdo_mysql`, `gd`, `fileinfo`, `intl`, `mbstring` (toutes actives par défaut dans WAMP)
- Apache : `mod_rewrite` activé et `AllowOverride All` sur le dossier du projet (configuration par défaut de WAMP)
- Composer **n'est pas obligatoire** : l'application a son propre chargeur PSR-4. `composer.json` est fourni pour les outils qui l'attendent.

## Installation sous WAMP

1. **Placer le projet** dans `C:\wamp64\www\PI-master` (copie, ou alias Apache vers ce dossier).
   L'application est alors servie à l'adresse `http://localhost/PI-master/`. Le fichier `.htaccess` racine redirige tout vers `public/` : le code, la configuration et les journaux ne sont pas accessibles depuis le navigateur.

2. **Configurer** : copier `.env.example` en `.env`, puis renseigner au minimum `DB_USERNAME`, `DB_PASSWORD`, et en production `APP_URL`. Le fichier `.env` ne doit jamais être versionné (il est dans `.gitignore`).

3. **Créer la base** (dans un terminal, depuis le dossier du projet) :
   ```
   C:\wamp64\bin\php\php8.2.13\php.exe bin\install.php
   ```
   Crée la base `souq_arwahil` et ses tables. La commande peut être relancée sans risque.

4. **Importer les données de l'ancienne application** (facultatif ; l'ancienne base `marchee_locale` n'est que lue) :
   ```
   php bin\migrate-legacy.php --dry-run   # simulation, rien n'est enregistré
   php bin\migrate-legacy.php             # import réel
   ```
   Détails et cas particuliers : [`docs/MIGRATION.md`](docs/MIGRATION.md).

5. **Créer le premier administrateur** (il n'existe aucune page d'inscription administrateur) :
   ```
   php bin\create-admin.php
   ```
   Le mot de passe est demandé de façon masquée. Les administrateurs suivants se créent depuis *Administration › Administrateurs*.

6. **Paiements** : renseigner dans `.env` les numéros marchands `PAYMENT_BANKILY_NUMBER`, `PAYMENT_MASRVI_NUMBER`, `PAYMENT_SEDAD_NUMBER`. Un moyen sans numéro n'est pas proposé ; le paiement à la livraison est actif par défaut.

7. **E-mails** : `MAIL_DRIVER=log` (défaut) écrit les messages dans `storage/logs/mail.log` sans les envoyer. Pour des envois réels (réinitialisation de mot de passe, validation de boutique), passer à `MAIL_DRIVER=smtp` et renseigner `MAIL_HOST`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS`.

8. **Droits d'écriture** : Apache doit pouvoir écrire dans `public/uploads/` et `storage/` (c'est le cas par défaut sous WAMP).

## Mise en production (au-delà de WAMP)

- Servir le site en **HTTPS** : le cookie de session passe alors en `Secure` et l'en-tête HSTS est envoyé automatiquement.
- Idéalement, faire pointer le `DocumentRoot` directement sur `public/`.
- `APP_DEBUG=false` (aucune erreur technique n'est montrée aux visiteurs ; elles sont écrites dans `storage/logs/app.log`).
- Activer `mod_headers`, `mod_expires` et `mod_deflate` pour la mise en cache et la compression des fichiers statiques (désactivés dans le WAMP actuel ; le site fonctionne sans).
- Sauvegarder régulièrement la base et le dossier `public/uploads/` ainsi que `storage/private/` (justificatifs de paiement).

## Tests

```
php tests\unit\run.php
# Tests de bout en bout : uniquement sur une base dont le nom finit par _test
set DB_DATABASE=souq_arwahil_test
php bin\install.php
php bin\migrate-legacy.php
php -S 127.0.0.1:8080 -t public public/index.php        (dans un autre terminal, avec les mêmes variables)
set ADMIN_EMAIL=...  &  set ADMIN_PASSWORD=...           (administrateur créé dans la base de test)
php tests\http\run.php http://127.0.0.1:8080
```

## Structure

```
app/            Code : Core (noyau), Controllers, Models, Services, Views, routes.php
bin/            Scripts en ligne de commande (installation, import, création d'admin)
config/         Configuration lue depuis .env
database/       Schéma SQL complet (database.sql)
docs/           Documentation
public/         Seul dossier exposé : index.php, assets/, uploads/
storage/        Journaux, justificatifs de paiement privés
tests/          Tests unitaires et de bout en bout
```
