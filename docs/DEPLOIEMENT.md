# Déploiement avec Docker (Render ou autre hébergeur)

Le `Dockerfile` construit une image PHP 8.2 + Apache dont la racine web est `public/`.
Le fichier `.env` n'entre jamais dans l'image (exclu par `.dockerignore`) : tous les réglages
sont passés en **variables d'environnement**, qui ont priorité sur `.env`.

## 1. Base de données MySQL

Le site a besoin d'une base MySQL 8 joignable depuis Internet. Render ne propose pas de MySQL géré.
Il faut donc soit un fournisseur externe, soit un service MySQL privé sur Render avec un disque (payant).

1. Créez une base vide, par exemple `souq_arwahil`, et un utilisateur dédié avec un mot de passe fort (pas `root`).
2. Importez le schéma et les données. Le plus simple est d'exporter la base locale depuis phpMyAdmin
   (`souq_arwahil`, format SQL), puis de l'importer dans la base distante.

## 2. Service web sur Render

- **New → Web Service**, depuis le dépôt GitHub, **Runtime : Docker**.
- Render fournit la variable `PORT`, et Apache l'écoute automatiquement.
- Dans **Environment**, saisissez :

| Variable | Valeur |
|---|---|
| `APP_ENV` | `production` |
| `APP_DEBUG` | `false` |
| `APP_URL` | l'adresse publique, ex. `https://souq-arwahil.onrender.com` |
| `TRUST_PROXY` | `true` (Render termine le HTTPS devant le conteneur) |
| `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | ceux de la base distante |
| `MAIL_DRIVER`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_ENCRYPTION`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS` | réglages SMTP (voir `.env.example`) |
| `PAYMENT_*` | numéros marchands, si vous en avez |

Ne mettez **jamais** ces valeurs dans `.env.example` ni dans un fichier commité.

## 3. Premier administrateur

Depuis votre ordinateur, en pointant temporairement vers la base distante :

```
set DB_HOST=hote-distant
set DB_USERNAME=utilisateur
set DB_PASSWORD=mot-de-passe
set DB_DATABASE=souq_arwahil
C:\wamp64\bin\php\php8.2.13\php.exe bin\create-admin.php
```

Si vous avez importé la base locale, vos comptes administrateurs existants y sont déjà.

## 4. Limites à connaître

- **Fichiers envoyés non conservés.** Le disque d'un conteneur Render est effacé à chaque
  redéploiement. Les photos envoyées après la mise en ligne (`public/uploads/`) et les justificatifs
  de paiement (`storage/private/`) seraient perdus. Il faut ajouter un **disque persistant Render**
  (payant). Les images d'origine (`public/uploads/legacy/`), elles, font partie de l'image.
- **Journaux** : `storage/logs/` est aussi effacé au redéploiement. Les erreurs restent visibles
  dans les logs Render seulement si elles sont écrites sur la sortie standard, ce qui n'est pas le cas aujourd'hui.
- **Offre gratuite** : le service se met en veille après une période d'inactivité ; la première visite suivante est lente.

## Construire et tester localement

```
docker build -t souq-arwahil .
docker run --rm -p 8080:10000 -e DB_HOST=host.docker.internal -e DB_USERNAME=... -e DB_PASSWORD=... -e TRUST_PROXY=false souq-arwahil
```

Puis ouvrez http://localhost:8080/. Le compte MySQL `root` de WAMP n'accepte en général que les
connexions locales : prévoyez un utilisateur autorisé depuis Docker.
