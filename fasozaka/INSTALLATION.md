# FasoZaka — Installation et mise en service

## Prérequis
- WampServer avec **PHP 8.2+** (testé en 8.5) et **MariaDB 11** (port **3307** par défaut sous WAMP).
- Extensions PHP : `pdo_mysql`, `mbstring`, `fileinfo` (activées par défaut sous WAMP).

## 1. Placer le projet
Copiez le dossier `fasozaka` dans `C:\wamp64\www\`. Le site est servi depuis `public/` :
`http://localhost/fasozaka/public/index.php`

Les fichiers `.htaccess` bloquent l’accès web à `.env`, `app/`, `database/`, `uploads/` et `storage/`.

## 2. Configurer `.env`
- `DB_HOST`, `DB_PORT` (3307 pour MariaDB sous WAMP), `DB_NAME`, `DB_USER`, `DB_PASS`
- `APP_URL` : adresse du dossier `public`
- `ADMIN_CHEMIN` : **adresse secrète de la console d’administration** (valeur longue et imprévisible)
- `APP_DEBUG=false` en production
- `PASSERELLE_MODE=test` tant que les clés marchandes Orange Money / Moov Money ne sont pas fournies

## 3. Créer la base
Double-cliquez sur `database\reinitialiser.bat` (tapez `OUI`) : la base est recréée vide à partir de
`fasozaka_schema.sql` + `fasozaka_triggers_cli.sql`. Ce script sert aussi à **tout remettre à zéro**.

Manuellement (phpMyAdmin) : créez la base `fasozaka` en `utf8mb4_unicode_ci`, importez
`database/fasozaka_schema.sql`, puis exécutez `database/fasozaka_triggers.sql`.

## 4. Premier lancement : création de l’administrateur
Ouvrez le site : tant qu’aucun administrateur n’existe, seul l’assistant d’installation s’affiche.
Il crée le compte administrateur, puis disparaît définitivement (`storage/installation.verrou`).

## 5. Administration cachée
La console n’est liée nulle part sur le site. Elle n’existe qu’à l’adresse :
`index.php?page=<ADMIN_CHEMIN>`
- Toute autre URL d’administration renvoie une erreur 404.
- Les administrateurs ne peuvent pas se connecter par la page de connexion publique.

## Fonctionnement
| Rôle | Création du compte | Rôle dans le parcours |
|---|---|---|
| Client | Inscription publique | Demande une visite vidéo, réserve, paie sous séquestre, confirme la remise des clés |
| Propriétaire | Inscription publique | Dépose ses biens (photos, GPS), commande l’audit terrain |
| Agent terrain | Créé par l’administrateur | Audite les biens et filme les visites ; position GPS contrôlée (≤ 300 m) |
| Administrateur | Assistant d’installation / console | Modère, assigne les visites, valide les vidéos (72 h), rembourse, gère les contenus |

## Ce qui reste à brancher pour la production
- **Paiement Mobile Money** : `app/Core/Passerelle.php` fonctionne en mode test (code `PASSERELLE_CODE_TEST`).
  Un encaissement réel exige un contrat marchand et les clés d’API de l’opérateur.
- **E-mails** : `MAILER_MODE=simulation` écrit les messages dans `storage/logs/mailer.log`.
  Passez à `MAILER_MODE=mail` une fois un serveur SMTP configuré dans `php.ini`.
- **Limites d’envoi** : `public/.htaccess` relève `upload_max_filesize` à 64 Mo (vidéos de visite).
- **HTTPS** obligatoire en production (cookies de session et géolocalisation des agents).
