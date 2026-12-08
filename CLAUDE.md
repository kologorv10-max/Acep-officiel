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
- Tests : `tests/Feature/AccesBackOfficeTest.php` (accès par rôle), `PagesPubliquesTest.php` (pages, gabarit, lien actif, ni lien vers la maquette ni script en ligne).
- Couleurs du back office (`CouleursAcep`) : celles de la maquette v2, c'est-à-dire le brandbook ACEP — vert pin #02564A (600), vert profond #01403A, turquoise #4FC9C0. (La première maquette officielle, à une seule page, utilisait #1E5347 / #64CAB8 : ce n'est pas la référence.)

## Site public (`site/`, d'après `maquette/`)

- **Import unique** par `node outils/importer-maquette.mjs` (depuis la racine) : gabarit commun (`resources/views/partials/{entete,pied,barre-mobile,assistant,tiroir-rappel}`), une vue par page (`resources/views/pages/*`, contenu de `<main>`), styles (`resources/css/maquette.css`), scripts (`resources/js/maquette/{data,site,pages}.js`), images (`public/images/`). Liens entre pages → `url('…')`, images → `asset('images/…')`, scripts en ligne retirés des vues (réunis dans `pages.js`). **Depuis l'import, les vues Blade sont la référence** : l'outil ne réécrit jamais une vue existante, sauf `--forcer` (qui écrase les modifications : à éviter). `maquette.css` et les scripts, eux, sont réécrits à chaque lancement.
- Gabarit `resources/views/layouts/site.blade.php` : sections `titre`, `description`, `rubrique` (lien actif du menu : `credit`, `epargne`, `services`, `apropos`, `agences`, `actualites` ; vide sinon, `aria-current="page"` sur le lien), `leaflet` (charge Leaflet 1.9.4 depuis cdnjs avant les scripts du site), `contenu` ; pile `head`.
- Adresses (`routes/web.php`, `Route::view` pour l'instant) : `/`, `/credit`, `/produits/credit-tpe`, `/epargne`, `/services`, `/qui-sommes-nous`, `/agences`, `/actualites`, `/demande` (ancre `#suivi`). Les fichiers de la maquette correspondants : index, credits, credit-tpe, epargne, services, a-propos, agences, actualites, demande.
- **Tailwind 4 compilé par Vite** (plus de CDN) : jetons de la maquette (`tw-config.js`) dans le `@theme` de `resources/css/app.css` (`ink`, `muted`, `brand`, `brand-deep`, `brand-line`, `mint`, `mint-soft`, `mint-hover`, `cream`, `gris`, `anthracite`, `shadow-card`, `shadow-pop`, `rounded-pill`, `max-w-site`). Police **Poppins hébergée** (`resources/css/polices.css` + `public/fonts/poppins/`, copiés du projet Acep-Burkina ; plus de police distante dans `vite.config.js`).
- **Pièges Tailwind 3 → 4 rencontrés** (la maquette a été dessinée avec Tailwind 3) :
  - les styles de la maquette sont importés **dans la couche `components`** (`@import './maquette.css' layer(components)`) : hors couche, ils l'emportaient toujours sur les classes Tailwind de la même balise (`.wrap` écrasait `max-w-[820px]`, titre de l'accueil sur une ligne au lieu de deux) ;
  - la règle de contraste `.bg-brand .text-mint` reste **hors couche** dans `app.css` (elle gagnait par sa spécificité en Tailwind 3) ;
  - **`space-y-*`** : Tailwind 4 met la marge après chaque élément sauf le dernier ; un élément caché en fin de liste ajoutait 16 à 20 px aux formulaires. Comportement de Tailwind 3 rétabli dans `app.css` pour les valeurs utilisées (ajouter toute nouvelle valeur `space-y-N` à cette liste) ;
  - valeurs par défaut de Tailwind 3 rétablies : couleur des bordures, curseur des boutons, texte indicatif des champs.
- Contrôle navigateur **`npm run controle:maquette`** (`tests/navigateur/comparer-maquette.mjs`, `puppeteer-core` sur le Chrome installé) : chaque page comparée à sa page de maquette (texte, hauteur, pixels, erreurs JS) en 1366 et 390 px, puis les éléments communs (lien actif, menu déroulant, tiroir « Être rappelé » et Échap, assistant, carte des 11 agences, menu et barre mobiles). Résultat du 08/12/2026 : **0,00 % de pixels différents sur les 9 pages**, ordinateur et téléphone. Une page branchée sur la base s'écartera volontairement de la maquette : la retirer alors de `PAGES`. **Les tests PHP n'exécutent pas le JavaScript : lancer ce contrôle après toute modification des vues, du CSS ou des scripts.**
- Restent de démonstration (comme dans la maquette) : données des scripts (`resources/js/maquette/data.js` : agences, produits, FAQ), formulaires (numéro simulé), assistant. Ils seront branchés sur la base et le serveur aux étapes 3 à 5.

## Plan (reconstruction d'après la maquette v2, dans l'ordre du projet Acep-Burkina)

1. **Socle** — fait le 08/12/2026 (Laravel, Filament, base, rôles, compte, hôte virtuel, dépôts).
2a. **Gabarit commun et 9 pages de la maquette** — fait le 08/12/2026 (pages statiques, identiques à la maquette au pixel près).
2b. Site public, suite : compléter ce qui manque à la maquette (FAQ, contact, documents, recrutements, pages légales, 404, fiches des autres produits), données vérifiées à la place des « [à fournir] ».
3. Contenus au back office : produits, agences, actualités, FAQ, documents, offres d'emploi, paramètres du site.
4. Back office à la façon de WordPress : pages dans l'éditeur visuel **GrapesJS** (blocs d'après la maquette v2, sections modèles, brouillon, publication, versions), actualités comme des articles, médiathèque, Apparence › Menus, Réglages › Textes du site, couleurs.
5. Formulaires : « Être rappelé », demandes de crédit et de compte avec **suivi par numéro**, signalement d'un problème, candidatures ; anti-robot (Cloudflare Turnstile invisible), e-mails, registres.
6. Simulateurs (grilles de taux au back office), carte des agences, version anglaise.
7. Exploitation : référencement, redirections depuis acep-bf.com, sauvegardes, données personnelles, supervision, tests navigateur, manuel, recette.

**Prochaine étape : 2b** (pages manquantes de la maquette dans le même style : FAQ, contact, documents, recrutements, pages légales, 404, fiches des autres produits), puis 3 (contenus au back office).
