# Plateforme de résultats scolaires — Étape 2 (backend PHP et authentification)

PHP natif 8.1+ · MySQL 8 / MariaDB · PDO · HTML/CSS/JS natifs · PHPMailer (fourni dans `vendor/`). Aucun framework.

## 1. Rôle de chaque dossier et fichier

| Chemin | Rôle |
|---|---|
| `public/` | **Seul dossier visible depuis le navigateur.** |
| `public/index.php` | Point d'entrée unique : charge `bootstrap.php` puis le routeur (`?r=<route>`). |
| `public/login.php`, `logout.php` | Raccourcis vers les routes `login` et `logout`. |
| `public/install.php` | Création du premier compte (proviseur). Se supprime après usage. |
| `public/assets/css/app.css`, `assets/js/app.js` | Styles (3 thèmes) et petites aides JavaScript. |
| `public/uploads/` | Futur logo de l'établissement (exécution de PHP interdite). |
| `app/bootstrap.php` | Démarrage : constantes, chargement des classes, `.env`, erreurs, en-têtes de sécurité, session. |
| `app/Helpers/` | Outils : `Env` (lit `.env`), `Http` (IP, URL, redirections, CSP), `Session`, `Csrf`, `View`, `Router`, `Logger`, `functions.php` (`e()`, `url()`, `can()`...). |
| `app/Services/` | Logique métier : `Database` (PDO), `Auth` (connexion), `Permissions` (droits), `AuditLog` (journal), `LoginThrottle` (limitation), `PasswordPolicy`, `MailService` (PHPMailer), `Migrator` (migrations). |
| `app/Models/` | Requêtes SQL par table : `Admin`, `PasswordReset`, `Stats`, `Parametre`, `AnneeScolaire`, `ClasseRef`. |
| `app/Middleware/` | Filtres avant une page : `RequireAuth`, `RequireGuest`, `RequirePermission`, `VerifyCsrf`. |
| `app/Controllers/` | Une classe par domaine : `AuthController`, `PasswordController`, `DashboardController`, `AdminController`, `AnneeScolaireController`, `ClasseController`, `InstallController`. |
| `config/app.php`, `database.php` | Configuration (valeurs lues dans `.env`). |
| `config/routes.php` | **Table des routes** : quelle page, quel contrôleur, quels filtres. |
| `views/` | Pages HTML : `layouts/` (gabarits), `partials/`, `auth/`, `admin/` (`admins/`, `annees/`, `classes/`), `errors/`. |
| `database/migrations/` | Évolutions de la base, numérotées (`001_schema_v3.sql`, `002_auth_admins.sql`, `003_annees_classes.sql`…), appliquées par `database/migrate.php`. |
| `database/requetes_controle_publication.sql` | Requêtes de référence pour la future publication des résultats (pas une migration). |
| `tests/` | Tests PHPUnit : `Unit/` (sans base) et `Integration/` (avec une base de test). |
| `storage/logs/`, `storage/sessions/` | Journaux techniques, `mail.log` (e-mails en mode développement) et fichiers de session. Jamais publics. |
| `vendor/phpmailer/` | PHPMailer 7.5 (déjà inclus : Composer n'est pas nécessaire pour faire tourner l'application). |
| `.env.example` / `.env` | Modèle de configuration / configuration réelle (secrets, jamais dans Git). |
| `.htaccess` (racine et dossiers) | Redirige vers `public/` et interdit l'accès direct aux autres dossiers. |

## 2. Installation sous XAMPP (Windows)

1. **Placer le projet** : copiez le dossier `resultats-scolaires` dans `C:\xampp\htdocs\`.
2. **Démarrer** Apache et MySQL dans le panneau XAMPP.
3. **Configurer** : copiez `.env.example` en `.env` (dans le dossier du projet), puis ouvrez-le :
   - `APP_KEY` : générez une valeur secrète. Dans un terminal :
     `C:\xampp\php\php.exe -r "echo bin2hex(random_bytes(32));"` — collez le résultat.
   - `DB_USER=root` et `DB_PASSWORD=` (vide) fonctionnent avec XAMPP par défaut.
   - `APP_URL=http://localhost/resultats-scolaires/public`
   - Laissez `MAIL_DRIVER=log` : aucun e-mail n'est envoyé, il est écrit dans `storage/logs/mail.log`.
4. **Créer la base** (et la mettre à jour après chaque `git pull`) : dans un terminal, depuis le dossier du projet :
   `C:\xampp\php\php.exe database\migrate.php`
   La base `DB_NAME` est créée si besoin, puis les migrations manquantes sont appliquées. Version requise : **MySQL 8.0.16+ ou MariaDB 10.4+**.
5. **Créer le compte du proviseur** : ouvrez http://localhost/resultats-scolaires/install.php, remplissez le formulaire. Le fichier `install.php` se supprime seul (ne commitez pas cette suppression : `git restore public/install.php`) ; mettez ensuite `INSTALL_ENABLED=false` dans `.env`.
6. **Se connecter** : http://localhost/resultats-scolaires/ (ou `.../public/login.php`).

*Sous Linux / macOS (sans XAMPP)* : MariaDB dans Docker (`docker run -d --name resultats-db -p 3306:3306 -e MARIADB_ALLOW_EMPTY_ROOT_PASSWORD=1 mariadb:11`), puis `php database/migrate.php` et `php -S localhost:8000 -t public` ; `APP_URL=http://localhost:8000`.

*Option plus propre (hôte virtuel)* : faire pointer un `VirtualHost` Apache sur le dossier `public/`. Les URL deviennent `http://resultats.local/index.php?r=...`.

### Problèmes fréquents
- **Page blanche / erreur 500** : consultez `storage/logs/app-AAAA-MM-JJ.log` et `php-errors.log`. Pour voir le détail à l'écran, mettez temporairement `APP_DEBUG=true` (jamais en production).
- **« APP_KEY manquant »** : étape 4.
- **Erreur pendant `migrate.php`** : le message indique le fichier et l'instruction en cause. MySQL ne peut pas annuler un `CREATE`/`ALTER` déjà exécuté : corrigez la base à la main (ou recréez la base de développement), puis relancez.
- **« Unknown column … » / « Table … doesn't exist »** : la base n'est pas à jour, lancez `database/migrate.php`.
- **Pas de style / images** : vérifiez `APP_URL` et que `mod_rewrite` est actif (XAMPP : oui par défaut).

## 3. Utilisation

- **Proviseur** : menu *Administrateurs* → créer un compte (mot de passe temporaire affiché **une seule fois**), cocher *Publier* / *Déverrouiller*, désactiver/réactiver, réinitialiser le mot de passe.
- **Administrateur ordinaire** : se connecte, change son mot de passe temporaire (obligatoire), accède au tableau de bord. Il ne voit pas et ne peut pas atteindre la gestion des administrateurs (403 même en tapant l'URL).
- **Mot de passe oublié** : lien sur la page de connexion. En mode `log`, le lien se lit dans `storage/logs/mail.log`.

## 4. Sécurité mise en place

Requêtes préparées PDO (vraies, non émulées) · CSRF sur tous les POST · `e()` (htmlspecialchars) sur tout affichage · CSP sans script ni style en ligne · cookie de session HttpOnly + SameSite=Lax (+ Secure en HTTPS) · session régénérée à la connexion et au changement de mot de passe · expiration par inactivité (30 min) et durée maximale (8 h) · droits relus en base à chaque requête (désactivation immédiate) · limitation des tentatives (5 par e-mail et 20 par IP en 15 min) · messages de connexion génériques · mots de passe en `password_hash()` · jetons de réinitialisation stockés hachés, à usage unique, valables 60 min · journal d'audit sans secrets.

**En production** : HTTPS obligatoire, `APP_ENV=production`, `APP_DEBUG=false`, `INSTALL_ENABLED=false`, `MAIL_DRIVER=smtp`, utilisateur MySQL dédié (pas `root`), `APP_URL` exact (il sert dans les liens des e-mails).

## 5. Base de données : les migrations

Toute évolution de la base passe par un **nouveau fichier** `database/migrations/NNN_description.sql` (numéro suivant, trois chiffres), dans le **même commit** que le code qui l'utilise. Une migration déjà partagée ne se modifie jamais : on en ajoute une autre.

```
php database/migrate.php            # applique les migrations en attente
php database/migrate.php --status   # [x] appliquée, [ ] en attente
php database/migrate.php --fake 003_annees_classes.sql   # base déjà modifiée à la main : noter sans exécuter
```

Les migrations appliquées sont listées dans la table `schema_migrations`. Une base créée avant ce système (import manuel de 001 et 002 dans phpMyAdmin) est reconnue automatiquement.

## 6. Tests

Il faut Composer (https://getcomposer.org) : `composer install`, puis `composer test`.

- `tests/Unit` : sans base de données (droits, cohérence des routes et des vues, lecture du `.env`, découpage SQL).
- `tests/Integration` : utilisent une base **séparée**, `resultats_scolaires_test` (variable `DB_TEST_NAME`), **effacée et recréée à chaque lancement**. Ils sont ignorés si MySQL est injoignable.

Lancer les tests avant chaque commit : ils vérifient notamment que chaque droit utilisé dans `config/routes.php` existe et que chaque vue affichée existe.

## 7. Historique : modifications du schéma V3 (`database/migrations/002_auth_admins.sql`)

1. `tentatives_auth.evenement` : trois valeurs ajoutées (`admin_connexion_echec`, `admin_connexion_ok`, `admin_demande_reinit`) pour limiter les tentatives des administrateurs avec la même table que celle prévue pour les élèves.
2. Nouvelle table `admin_reinitialisations_mdp` : jetons de réinitialisation (hachage SHA-256, expiration, usage unique).

Correctif du script V3 lui-même : `SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci` (au lieu de `SET NAMES utf8mb4`) et suppression d'un `CAST` ; sans cela, les vues de contrôle ne se créaient pas sur MySQL 8 (conflit de collations).
