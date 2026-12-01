# Carnet du Web — Blog MVC en PHP

Blog réalisé en PHP orienté objet sans framework PHP. Le projet sépare le Front-Office, l’administration, les contrôleurs, les modèles PDO et les vues.

## Prérequis

- PHP 8.2 ou supérieur avec `pdo_mysql`, `fileinfo` et `iconv` activés.
- Composer pour installer `league/commonmark`, utilisé pour afficher les articles en Markdown.
- L’extension PHP `curl` est requise uniquement pour le smoke test HTTP.
- MySQL ou MariaDB avec InnoDB et l’indexation FULLTEXT.
- Apache avec `mod_rewrite` et l’autorisation des fichiers `.htaccess`.
- Node.js et npm pour compiler les styles Tailwind du Back-Office.

## Installation locale avec WAMP

1. Placez le dossier du projet dans `C:\wamp64\www\3AI01\APR3\ATELIER` et démarrez Apache et MySQL/MariaDB.
2. Dans phpMyAdmin, importez `database/schema.sql`. Le script crée ou utilise la base `blog_mvc`, puis les tables et les données de démonstration. Ne l’importez pas sur une base contenant des données à conserver.
3. Copiez `config/database.example.php` sous le nom `config/database.php`. Ce fichier local est ignoré par Git. Vérifiez l’hôte, le nom de la base (`blog_mvc`), l’utilisateur et le mot de passe MySQL. La configuration locale par défaut convient à une installation WAMP avec `root` sans mot de passe.
4. Depuis la racine du projet, installez les dépendances PHP avec `composer install`.
5. Installez et compilez les styles Tailwind de l’administration : `npm install`, puis `npm run build:css`. Cette étape génère `public/assets/css/admin.css`; relancez-la après modification des vues admin.
6. Ouvrez `http://localhost/3AI01/APR3/ATELIER/`. Si Apache n’autorise pas les `.htaccess`, activez `mod_rewrite` et `AllowOverride All`.

L’application utilise le dossier `public` comme point d’entrée. Les règles `.htaccess` empêchent également l’accès HTTP direct à `src`, `config` et `database`.

## Compte de démonstration

- E-mail : `admin@blog.fr`
- Mot de passe : `Admin1234!`

Ce compte est uniquement destiné au développement local. Changez son mot de passe avant tout déploiement public.

Les comptes créés par l’inscription ont le rôle `USER`. Pour donner le rôle `AUTHOR`, connectez-vous avec le compte admin, ouvrez **Administration → Utilisateurs**, sélectionnez le rôle voulu et enregistrez. Un auteur peut gérer le contenu, mais pas les rôles des utilisateurs.

## Fonctionnalités

- Accueil avec recherche par titre/contenu, filtre par catégorie et pagination.
- Lecture des articles publiés et commentaires soumis à modération.
- Contenu d’article au format Markdown (titres, gras, listes, liens, code); le HTML brut est échappé et les liens dangereux sont refusés.
- Inscription, connexion, déconnexion et modification du profil/mot de passe.
- Espace de gestion avec statistiques, CRUD des articles et catégories, modération des commentaires et gestion des comptes/rôles.
- Protection CSRF sur les formulaires POST, échappement HTML des sorties, requêtes PDO préparées, mots de passe hachés et téléversement d’images limité à JPEG/PNG/WebP (5 Mo).

## Organisation conseillée des commits

Faites des commits réguliers et atomiques pendant le travail, par exemple `feat: initialiser le noyau MVC`, `feat: ajouter la lecture des articles`, `feat: sécuriser l’authentification` et `docs: compléter le guide d’installation`.

## Captures d’écran

### Front-Office

![Page d’accueil du blog](docs/screenshots/home.png)

### Back-Office

![Tableau de bord d’administration](docs/screenshots/admin-dashboard.png)

## Vérification fonctionnelle

Avec MySQL démarré et `config/database.php` configuré, lancez le test transactionnel depuis la racine du projet :

```powershell
& 'C:\wamp64\bin\php\php8.2.26\php.exe' tests\database-smoke.php
```

Adaptez `php8.2.26` au dossier PHP installé par votre version de WAMP. Le test vérifie les modèles PDO et les relations entre tables dans une transaction annulée à la fin; il ne conserve pas ses données temporaires.

Vérifiez aussi le rendu Markdown et les parcours HTTP, sans créer de données métier :

```powershell
& 'C:\wamp64\bin\php\php8.2.26\php.exe' tests\markdown-smoke.php
& 'C:\wamp64\bin\php\php8.2.26\php.exe' tests\http-smoke.php
```

Adaptez `php8.2.26` au dossier PHP installé par votre version de WAMP. Le smoke test HTTP utilise le compte admin de démonstration; définissez `BLOG_BASE_URL`, `TEST_ADMIN_EMAIL` et `TEST_ADMIN_PASSWORD` si votre configuration diffère.
