# Plan d'implémentation — site ACEP Burkina en Laravel + Filament

Établi le 19/10/2026 à partir des documents de `doc/` (TDR ACEP V2, cahier des charges GENYX v1.1), de la maquette HTML et d'une vérification du site officiel acep-bf.com.

## 1. Écarts entre la maquette et le cahier des charges

| Exigence | Maquette | À faire |
|---|---|---|
| EX 4.2.1 Entrée par profil | « Institutionnel / TPE / PME / Candidat » | Profils exigés : TPE, PME, **partenaires** (particuliers : à arbitrer, §2.2) |
| EX 4.6.2 Crédit + ouverture de compte | Un seul formulaire « Devenir client » | **Deux formulaires dédiés** avec pièces jointes, accessibles depuis fiches produits et résultats de simulation |
| §5.4 Captcha | Absent | Captcha sur les 6 formulaires, contrôle type/taille des fichiers |
| EX 4.7 Réclamations | Interface seulement | N° de suivi réel, registre, historique, notifications, export |
| EX 4.9.1 Actualités | Pas de filtre catégorie ni d'archives | À ajouter |
| EX 4.10.2 Chatbot | Absent côté public | À construire (adossé à la FAQ) |
| EX 4.11.1 Bilinguisme | Bouton EN désactivé | Structure FR/EN complète |
| EX 4.12.1 Réseaux sociaux | LinkedIn absent | À ajouter |
| EX 4.13.1 Mesure d'audience | Aucune | GA4 ou Matomo + supervision |

## 2. Données vérifiées sur acep-bf.com (19/10/2026)

- **Agences : 11** (Ouagadougou : Koulouba, Pissy, Dagnoën, Bendogo, Zaca, Tampouy ; Bobo-Dioulasso : Bobo Grand Marché, l'Indépendance ; Koudougou ; Kaya ; Ouahigouya). Le §2.4 du cahier des charges indique 15 : **erreur à faire corriger** ou à confirmer par écrit par ACEP. Les liens Google Maps du site officiel sont dupliqués (Bendogo = Kaya ; Zaca = Tampouy = Ouahigouya) : **demander les GPS réels**.
- **Épargne (officiel)** : Éducation M'Beog Neere 4 % (dès 5 000 F) ; Logement M'roogo 4 % (dès 10 000 F) ; Projet Djigui 3,5 % (6 mois) ; DAT « jusqu'à 8 % l'an ». La maquette est conforme.
- **Non officiel dans la maquette** : paliers DAT 5/6/7/8 % (inventés), capitalisation mensuelle (hypothèse).
- **Crédit** : seuls les montants sont publiés (TPE dès 100 000 FCFA, TPE Plus dès 15 000 000 FCFA, PME jusqu'à 100 M FCFA). **Aucun taux, durée ni frais publiés** : le taux de 18 % et les durées 3–36 mois de la maquette sont fictifs. La grille officielle d'ACEP (avec jeux de test) est **bloquante** pour EX 4.5.1.
- « 25 ans » = Groupe ACEP ; « 10 ans » (2022) = ACEP Burkina. Pas de contradiction.
- Coordonnées : +226 25 41 49 31 (siège), 20 97 69 49 (Bobo), 25 44 11 77 (Koudougou), 25 45 18 46 (Kaya), 24 55 01 17 (Ouahigouya), WhatsApp +226 66 12 79 79, contact@ / contactclients@acepburkina.com, lun–ven 7h30–16h.
- Liens stores de l'application dans la maquette (com.acepmobile.acepbf / id6752607643) : à faire confirmer par ACEP.

## 3. Socle technique

Laravel 13 + Filament (version compatible à vérifier à l'installation), PHP 8.3, MySQL.

| Besoin | Outil |
|---|---|
| Back office | Filament, panneau `/admin` |
| Rôles | spatie/laravel-permission + Filament Shield |
| Journal | spatie/laravel-activitylog |
| Médias | spatie/laravel-medialibrary (WebP, tailles adaptées) |
| FR/EN | spatie/laravel-translatable + plugin Filament compatible |
| Source unique | spatie/laravel-settings |
| SEO | spatie/laravel-sitemap, JSON-LD, hreflang |
| Sauvegardes / santé | spatie/laravel-backup, spatie/laravel-health |
| Captcha | Cloudflare Turnstile |
| Front | Blade + Vite + Alpine.js, Livewire pour les formulaires |
| Tests | Pest (PHP), Vitest (formules JS des simulateurs) |

## 4. Conversion de la maquette

1. CSS (lignes ~19–2406) → `resources/css`, en fusionnant les couches de surcharge (garder la dernière règle effective). Pas de réécriture Tailwind.
2. JS (lignes ~5253–6831) → modules : carrousel, galerie, carte Leaflet, simulateurs, cookies, menus. Supprimer le routeur `#/` et le back office démo.
3. HTML : en-tête/pied → layout ; chaque `div.page#p-…` → vue Blade ; blocs répétés → composants ; sprite SVG → partial.
4. Routes : la table `ROUTES` devient des routes Laravel (`#/produits/credit-tpe` → `/produits/{produit:slug}`, etc.), préfixe `/en` pour l'anglais. Le back office démo est remplacé par Filament.

## 5. Modèle de données

`produits`, `documents` (compteur de téléchargements), `agences` (GPS, horaires), `articles` (catégorie, archivé), `faq_questions`, `offres_emploi`, `candidatures`, `demandes` (type crédit/compte/contact/enquête), `reclamations` (n° `REC-AAAA-NNNNNN`, statut) + `reclamation_evenements` (historique), `grilles_simulateur` (versionnées, date d'effet), `redirections` (301 acep-bf.com → acep.bf), settings (coordonnées, chiffres clés, réseaux, destinataires des formulaires). Champs texte traduits FR/EN.

Données de départ : les 11 agences et les taux d'épargne officiels ; taux de crédit provisoire marqué « à valider ».

## 6. Rôles (repris de la maquette, cf. §5.8)

| Écran Filament | Général | Communication | Réclamations | RH | Technique |
|---|---|---|---|---|---|
| Tableau de bord | ✓ | ✓ | ✓ | ✓ | ✓ |
| Réclamations, Demandes | ✓ | | ✓ | | |
| Produits, Articles, FAQ, Documents, Agences, Pages | ✓ | ✓ | | | |
| Offres d'emploi, Candidatures | ✓ | | | ✓ | |
| Grilles simulateurs, Paramètres, Redirections | ✓ | | | | ✓ |
| Utilisateurs, Journal, Sauvegardes | ✓ | | | | ✓ |

Policies Laravel, MFA et limitation des tentatives à la connexion.

## 7. Fonctionnalités clés

- **Formulaires** : composant Livewire commun (validation sans perte de saisie, Turnstile, limitation d'envois, pièces jointes PDF/JPG/PNG ≤ 5 Mo sur disque privé, consentement RGPD) → enregistrement, accusé de réception, notification au service. Pré-remplissage depuis fiche produit / simulation.
- **Réclamations** : numéro généré atomiquement ; suivi public par numéro + téléphone ; actions Filament de changement de statut avec historique ; export Excel.
- **Simulateurs** : formules de référence dans `App\Services\Simulateur*` ; paramètres actifs passés en JSON au front ; calcul JS instantané ; mêmes jeux de test ACEP en Pest et Vitest.
- **Documents** : `/documents/{id}/telecharger` incrémente le compteur.
- **Agences** : Leaflet de la maquette alimenté par la table ; JSON-LD local ; itinéraire par GPS.
- **Chatbot** : recherche plein texte FAQ + scripts ; repli vers formulaire / WhatsApp / téléphone ; questions sans réponse journalisées.
- **SEO / migration** : métadonnées par contenu, sitemap, middleware de redirections 301.
- **Mesure** : chargée après consentement ; événements `simulation_lancee`, `formulaire_soumis`, `document_telecharge`, `agence_consultee`.
- **RGPD** : purge planifiée (24 mois demandes, 12 mois contacts, 24 mois candidatures).

## 8. Planning (11 semaines)

| Semaine | Travaux |
|---|---|
| S1 | Projet, extensions, CI, préproduction ; décisions annexe C ; inventaire des URL acep-bf.com |
| S2 | Migrations, modèles, données de départ, rôles, settings |
| S3 | Maquette → layout et composants Blade, CSS/JS en modules — **J1** |
| S4 | Pages publiques dynamiques + écrans Filament correspondants |
| S5 | Formulaires, e-mails, circuit des réclamations, export |
| S6 | Simulateurs + tests, carrières, chatbot, bilinguisme |
| S7 | SEO, redirections, mesure, RGPD, sauvegardes, supervision — **J2** |
| S8–S9 | Recette, corrections, sécurité, performance (Lighthouse mobile ≥ 80, LCP ≤ 2,5 s) — **J3** |
| S10–S11 | Bascule acep.bf, 301, Search Console, formation, documentation — **J4** |

À obtenir d'ACEP : grille de crédit + jeux de test (avant S6), GPS des agences (S2), confirmation des 11 agences.
