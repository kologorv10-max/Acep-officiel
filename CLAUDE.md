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
- Tests : `tests/Feature/AccesBackOfficeTest.php` (accès par rôle), `PagesPubliquesTest.php` (25 pages, gabarit, fiches, 404, lien actif, liens des menus, ni lien vers la maquette, ni script en ligne, ni note de travail).
- Couleurs du back office (`CouleursAcep`) : celles de la maquette v2, c'est-à-dire le brandbook ACEP — vert pin #02564A (600), vert profond #01403A, turquoise #4FC9C0. (La première maquette officielle, à une seule page, utilisait #1E5347 / #64CAB8 : ce n'est pas la référence.)

## Site public (`site/`, d'après `maquette/`)

- **Import unique** par `node outils/importer-maquette.mjs` (depuis la racine) : gabarit commun (`resources/views/partials/{entete,pied,barre-mobile,assistant,tiroir-rappel}`), une vue par page (`resources/views/pages/*`, contenu de `<main>`), styles (`resources/css/maquette.css`), scripts (`resources/js/maquette/{data,site,pages}.js`), images (`public/images/`). Liens entre pages → `url('…')`, images → `asset('images/…')`, scripts en ligne retirés des vues (réunis dans `pages.js`). **Depuis l'import, les vues ET les scripts (`data.js`, `site.js`, `pages.js`) sont la référence** : l'outil ne les réécrit jamais, sauf `--forcer` (qui écrase les modifications : à éviter). Seuls `maquette.css` et les images sont recopiés à chaque lancement. La fiche Crédit TPE n'est plus importée (`vue: null`) : elle vient du modèle commun des fiches.
- Gabarit `resources/views/layouts/site.blade.php` : sections `titre`, `description`, `rubrique` (lien actif du menu : `credit`, `epargne`, `services`, `apropos`, `agences`, `actualites` ; vide sinon, `aria-current="page"` sur le lien), `leaflet` (charge Leaflet 1.9.4 depuis cdnjs avant les scripts du site), `contenu` ; pile `head`.
- Adresses (`routes/web.php`) : pages de la maquette `/`, `/credit`, `/epargne`, `/services`, `/qui-sommes-nous`, `/agences`, `/actualites`, `/demande` (ancre `#suivi`) — fichiers index, credits, epargne, services, a-propos, agences, actualites, demande ; **fiches produits `/produits/{slug}`** (`ProduitController`, 11 fiches) ; **pages ajoutées dans le style de la maquette** `/faq`, `/contact`, `/documents`, `/recrutements`, `/mentions-legales`, `/confidentialite` ; page 404 `resources/views/errors/404.blade.php` (dans le gabarit). Toute nouvelle page publique entre dans `PagesPubliquesTest::PAGES` et dans `PAGES` de `tests/navigateur/controle.mjs`.
- **Fiches produits** (étape 2b, 08/12/2026) : modèle commun **`resources/views/produits/fiche.blade.php`**, construit d'après la fiche Crédit TPE de la maquette (balisage identique : vérifié au pixel près, 0,00 %, avant les corrections de contenu), alimenté par **`App\Support\CatalogueProduits`** (provisoire, en base à l'étape 3) : credit-tpe, credit-tpe-plus, credit-pme, cautions, depot-a-terme, epargne-education, epargne-logement, epargne-projet, sms-banking, mobile-money, attestations. Blocs communs dans `partials/fiche/` (pièces à fournir, simulateur de crédit — `$uid`, `$activite`, `$montantDefaut` —, simulateur d'épargne — `$produitEpargne` —, section « Être rappelé »). **Contenus : seulement des informations publiées sur acep-bf.com** — aucun taux de crédit, aucune durée ni plafond inventés.
- Morceaux réutilisés : `partials/bandeau` (haut de page des pages Crédit / Épargne / Services : image, fil d'Ariane, titre avec fin en turquoise, boutons), `partials/sections/{contact,signaler,carrieres,postuler}` (sortis des pages Services et Qui sommes-nous, inclus aussi par Contact et Recrutements).
- **Piège** : un dossier de `public/` qui porte le nom d'une adresse du site la masque (Apache sert le dossier, redirection 301) : les PDF sont dans **`public/pdf/`**, pas `public/documents/` (même piège que `public/admin` sur le projet Acep-Burkina).
- **Tailwind 4 compilé par Vite** (plus de CDN) : jetons de la maquette (`tw-config.js`) dans le `@theme` de `resources/css/app.css` (`ink`, `muted`, `brand`, `brand-deep`, `brand-line`, `mint`, `mint-soft`, `mint-hover`, `cream`, `gris`, `anthracite`, `shadow-card`, `shadow-pop`, `rounded-pill`, `max-w-site`). Police **Poppins hébergée** (`resources/css/polices.css` + `public/fonts/poppins/`, copiés du projet Acep-Burkina ; plus de police distante dans `vite.config.js`).
- **Pièges Tailwind 3 → 4 rencontrés** (la maquette a été dessinée avec Tailwind 3) :
  - les styles de la maquette sont importés **dans la couche `components`** (`@import './maquette.css' layer(components)`) : hors couche, ils l'emportaient toujours sur les classes Tailwind de la même balise (`.wrap` écrasait `max-w-[820px]`, titre de l'accueil sur une ligne au lieu de deux) ;
  - la règle de contraste `.bg-brand .text-mint` reste **hors couche** dans `app.css` (elle gagnait par sa spécificité en Tailwind 3) ;
  - **`space-y-*`** : Tailwind 4 met la marge après chaque élément sauf le dernier ; un élément caché en fin de liste ajoutait 16 à 20 px aux formulaires. Comportement de Tailwind 3 rétabli dans `app.css` pour les valeurs utilisées (ajouter toute nouvelle valeur `space-y-N` à cette liste) ;
  - valeurs par défaut de Tailwind 3 rétablies : couleur des bordures, curseur des boutons, texte indicatif des champs.
- Contrôles navigateur (`puppeteer-core` sur le Chrome installé ; **les tests PHP n'exécutent pas le JavaScript : les lancer après toute modification des vues, du CSS ou des scripts**) :
  - **`npm run controle`** (`tests/navigateur/controle.mjs`) : les 25 pages en 1366 et 390 px (réponse, erreurs JS, débordement, **aucune note de travail visible**, y compris dans le texte écrit par les scripts), puis les interactions (lien actif, menu déroulant, tiroir « Être rappelé » et Échap, assistant, carte des 11 agences, filtres et recherche de la FAQ, simulateurs des fiches, menu et barre mobiles) ;
  - **`npm run controle:maquette`** (`tests/navigateur/comparer-maquette.mjs`) : le contenu principal (`<main>`) des pages restées identiques à la maquette comparé au pixel près (aujourd'hui Crédit et Actualités) ; l'en-tête et le pied ne sont plus comparés (liens vers les pages ajoutées). Toutes les pages de la maquette étaient à 0,00 % avant les corrections de contenu de l'étape 2b.
- **Aucune note de travail visible du public** (règle reprise du projet Acep-Burkina) : la maquette en contenait une trentaine (« [Adresse à fournir] », « [Plafond à confirmer] », « [Mot du Directeur général à fournir] », offre d'emploi fictive, fausse case « Je ne suis pas un robot — Emplacement du captcha »…). Retirées le 08/12/2026 et remplacées par des informations vérifiées quand elles existent : agences de `data.js` (quartier, téléphone, GPS de la base du projet Acep-Burkina — la maquette plaçait Bendogo à Ouahigouya), citation et nom du directeur général (Oussèni Kirakoya), 3 derniers recrutements réels (clôturés), « depuis 2012 » au lieu de « 10 ans », taux d'épargne officiels sans réserve ; sinon retirées (équipe dirigeante, plafond et durées du Crédit TPE, lien LinkedIn). Les deux contrôles (`PagesPubliquesTest`, `npm run controle`) échouent si une note réapparaît. Chiffres clés : la maquette (d'après le TDR) dit « +100 Mds » et « +20 000 entreprises », acep-bf.com « 300 Mds » et « 30 000 » : formulations « plus de » gardées, **à faire trancher par ACEP**.
- Restent de démonstration (comme dans la maquette) : données des scripts (`resources/js/maquette/data.js` : agences, produits, FAQ), contenus des pages et du catalogue des fiches, formulaires (numéro simulé ; pas encore d'anti-robot), assistant. Ils seront branchés sur la base et le serveur aux étapes 3 à 5.

## Plan (reconstruction d'après la maquette v2, dans l'ordre du projet Acep-Burkina)

1. **Socle** — fait le 08/12/2026 (Laravel, Filament, base, rôles, compte, hôte virtuel, dépôts).
2a. **Gabarit commun et 9 pages de la maquette** — fait le 08/12/2026 (pages statiques, identiques à la maquette au pixel près).
2b. **Pages manquantes et notes de travail** — fait le 08/12/2026 (11 fiches produits sur un modèle commun, FAQ, contact, documents, recrutements, mentions légales, confidentialité, 404 ; menus et pied de page reliés ; notes de travail remplacées par des données vérifiées).
3. Contenus au back office : produits, agences, actualités, FAQ, documents, offres d'emploi, paramètres du site.
4. Back office à la façon de WordPress : pages dans l'éditeur visuel **GrapesJS** (blocs d'après la maquette v2, sections modèles, brouillon, publication, versions), actualités comme des articles, médiathèque, Apparence › Menus, Réglages › Textes du site, couleurs.
5. Formulaires : « Être rappelé », demandes de crédit et de compte avec **suivi par numéro**, signalement d'un problème, candidatures ; anti-robot (Cloudflare Turnstile invisible), e-mails, registres.
6. Simulateurs (grilles de taux au back office), carte des agences, version anglaise.
7. Exploitation : référencement, redirections depuis acep-bf.com, sauvegardes, données personnelles, supervision, tests navigateur, manuel, recette.

**Prochaine étape : 3** (contenus au back office : produits — à partir de `CatalogueProduits` —, agences, actualités, FAQ, documents, offres d'emploi, paramètres du site ; les pages et les scripts lisent alors la base).
