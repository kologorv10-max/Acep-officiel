# CLAUDE.md

Ce fichier guide Claude Code (claude.ai/code) lorsqu'il travaille sur le code de ce dépôt. **Le mettre à jour à chaque étape** (ce qui a été fait, nouvelles conventions, prochaine étape), dans le même commit.

## Contexte

Site institutionnel officiel de la microfinance **ACEP Burkina** (publication sur acep.bf), maître d'œuvre GENYX SARL : **Laravel + Filament**, construit d'après la **maquette officielle v2** (`maquette/`).

- **Projet séparé du projet `Acep-Burkina`** (`C:\wamp64\www\Acep-Burkina`, base `acep_db`, http://acep.test), construit d'après l'ancienne maquette. Ne jamais modifier ce projet ni sa base depuis celui-ci. On s'appuie sur **sa méthode et ses leçons** (son CLAUDE.md est la référence de tout ce qui a déjà été résolu) et on peut **copier** un morceau de code éprouvé ; on peut **lire** `acep_db` pour reprendre des données réelles, jamais y écrire.
- Tout est en **français** (contenu, commentaires, identifiants).
- `doc/` : TDR d'ACEP (PDF), cahier des charges GENYX v1.1 (DOCX, exigences « EX 4.x / 5.x »), `plan-implementation.md` et `refonte-back-office.md` (copiés du projet Acep-Burkina : rôles, écrans, back office à la façon de WordPress).

## Faits vérifiés à respecter (acep-bf.com, 19/10/2026)

- **11 agences** dans 5 villes (Ouagadougou 6, Bobo-Dioulasso 2, Koudougou, Kaya, Ouahigouya). ACEP Burkina a lancé ses activités en **octobre 2012** (14 ans en 2026 : la maquette dit « 10 ans », à corriger).
- Taux d'épargne officiels : Éducation M'Beog Neere 4 %, Logement M'roogo 4 %, Projet Djigui 3,5 %, DAT « jusqu'à 8 % ».
- **Aucun taux de crédit n'est publié** : le 2 % par mois de la maquette est un exemple. Ne jamais le présenter comme officiel.
- « Crédit équipement », « Crédit campagne », « Avance de démarrage » (maquette v2) n'existent pas sur acep-bf.com : à faire confirmer par ACEP.

## Environnement local (WAMP)

- Dossier `C:\wamp64\www\acep-officiel` : `maquette/` (maquette v2 telle que livrée, 9 pages HTML, `assets/`, `img/`, générateur Python `build/`), `site/` (Laravel), `doc/`.
- PHP 8.3.14, Apache 2.4.62.1, MySQL 9.1 de WAMP. Base **`acep_officiel`** (utf8mb4_unicode_ci) sur 127.0.0.1:3306, root sans mot de passe ; `config/database.php` force **InnoDB** (`DB_ENGINE`, WAMP crée en MyISAM par défaut).
- Hôte virtuel **`acep-officiel.test`** → `site/public`, et **alias `/maquette`** → `maquette/` (bloc à la fin de `C:\wamp64\bin\apache\apache2.4.62.1\conf\extra\httpd-vhosts.conf`, copie de l'original : `httpd-vhosts.conf.avant-acep-officiel`). Fichier hosts de Windows : `127.0.0.1 acep-officiel.test` et `::1 acep-officiel.test` (copie de l'original : `hosts.avant-acep-officiel`). **L'antivirus bloque l'écriture dans le fichier hosts, même en administrateur** (08/12/2026) : il a fallu le mettre en pause. Piège PowerShell rencontré : dans une chaîne entre guillemets doubles, `"$fin127.0.0.1"` est lu comme la variable `$fin127` (ligne écrite « .0.0.1 », corrigée) : écrire `"${fin}127.0.0.1"`. La maquette reste aussi visible sur http://localhost/acep-officiel/maquette/.
- **`Env::disablePutenv()` en tête de `bootstrap/app.php`** : Apache de WAMP est multithread, `putenv` partagé entre requêtes simultanées → requêtes sans configuration (leçon du projet Acep-Burkina, 22/10/2026). **Ne pas retirer.** Pas de `php artisan config:cache` en local (la configuration en cache ignore `phpunit.xml`).
- Tests : `phpunit.xml` utilise SQLite en mémoire (jamais `acep_officiel`). Lancer avec `XDEBUG_MODE=off`. Composer n'est pas dans le PATH de Git Bash : le lancer depuis PowerShell.
- `.env` jamais versionné. Compte super administrateur local créé par `DatabaseSeeder` depuis `ADMIN_EMAIL` / `ADMIN_PASSWORD` du `.env` (jamais de mot de passe dans le code). Ne jamais modifier un mot de passe directement en base : « Mon profil » ou `tinker`.
- WAMP sert au développement ; la production sera un serveur Linux : noms de tables et de fichiers en minuscules.

## Dépôts

- GitHub : **https://github.com/kologorv10-max/Acep-officiel** (distant `origin`, branche `main`, privé).
- GitLab : **https://gitlab.com/odig93/site_acep** (distant `gitlab`, branche **`Acep_officiel`**, à garder privé ; compte odig93, différent de celui du projet Acep-Burkina). La branche contenait le README de départ de GitLab : intégré par fusion (`--allow-unrelated-histories`), jamais écrasé.
- **Envoyer chaque étape vers les deux** : `git push origin main` puis `git push gitlab main:Acep_officiel`. Jamais de `--force` sans accord.

## Projet Laravel (`site/`)

- Laravel 13, Filament 5 (panneau `/admin`, `app/Providers/Filament/AdminPanelProvider.php` : connexion, mot de passe oublié, « Mon profil », logo `public/marque/`, couleurs `App\Filament\CouleursAcep` = vert #1E5347 / menthe #64CAB8 de la maquette v2), PHP 8.3.
- Extensions (mêmes que le projet Acep-Burkina) : spatie permission, activitylog, medialibrary, translatable, settings ; plugins Filament Shield (`define_via_gate` actif pour `super_admin`), media-library, settings, lara-zeus translatable.
- Rôles (`RoleSeeder::ROLES`) : `super_admin`, `general`, `communication`, `reclamations`, `rh`, `technique` ; matrice rôle → modèles dans `RoleSeeder::ECRANS` (vide au départ : **ajouter chaque nouveau modèle**). Accès au panneau : `User::canAccessPanel()` = compte `actif` + au moins un rôle. Comptes : colonnes `actif`, `derniere_connexion_le`.
- Tests : `tests/Feature/AccesBackOfficeTest.php`, `AccueilProvisoireTest.php`.
- **Accueil provisoire** : `/` redirige (302) vers `/maquette/` tant que le site public n'est pas construit (`routes/web.php`) ; à remplacer à l'étape 2.

## Plan (reconstruction d'après la maquette v2, dans l'ordre du projet Acep-Burkina)

1. **Socle** — fait le 08/12/2026 (Laravel, Filament, base, rôles, compte, hôte virtuel, dépôts).
2. Site public d'après la maquette v2 : gabarit commun (en-tête, pied, barre mobile, tiroir « Être rappelé »), puis les pages ; compléter ce qui manque à la maquette (FAQ, contact, documents, recrutements, pages légales, 404, fiches des autres produits), données vérifiées à la place des « [à fournir] ».
3. Contenus au back office : produits, agences, actualités, FAQ, documents, offres d'emploi, paramètres du site.
4. Back office à la façon de WordPress : pages dans l'éditeur visuel **GrapesJS** (blocs d'après la maquette v2, sections modèles, brouillon, publication, versions), actualités comme des articles, médiathèque, Apparence › Menus, Réglages › Textes du site, couleurs.
5. Formulaires : « Être rappelé », demandes de crédit et de compte avec **suivi par numéro**, signalement d'un problème, candidatures ; anti-robot (Cloudflare Turnstile invisible), e-mails, registres.
6. Simulateurs (grilles de taux au back office), carte des agences, version anglaise.
7. Exploitation : référencement, redirections depuis acep-bf.com, sauvegardes, données personnelles, supervision, tests navigateur, manuel, recette.

**Prochaine étape : 2** (site public d'après la maquette v2).
