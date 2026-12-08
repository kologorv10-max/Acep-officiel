# Refonte du back office « à la façon de WordPress » — dossier de conception

Version 1 du 29/10/2026. GENYX SARL. Document de décision, à valider avant développement.
Maquette associée : `doc/maquette-back-office-v2.html` (à ouvrir dans le navigateur).

---

## 1. Pourquoi repartir de zéro

Le back office actuel a été construit écran par écran, à mesure que les fonctions du site arrivaient : une trentaine d'écrans, rangés en longs groupes. Il répond aux exigences une par une, mais **il ne ressemble pas à WordPress**, ce que demandent les équipes d'ACEP :

| WordPress (référence demandée) | Back office actuel |
|---|---|
| Un menu court (une douzaine d'entrées), chaque entrée ouvre ses sous-menus (Pages › Toutes les pages, Ajouter) | Une trentaine d'écrans à plat dans des groupes |
| **Toutes** les pages du site sont dans « Pages », et chacune s'ouvre dans Elementor, **l'accueil compris** | Seules quelques pages passent dans l'éditeur ; l'accueil, Contacts, Agences, FAQ… se modifient dans d'autres écrans |
| Les menus du site (en-tête, pied de page) se modifient dans « Apparence › Menus » | Les menus du site sont écrits dans le code |
| Tous les textes du site se modifient sans développeur | Beaucoup de textes fixes des pages, de l'en-tête et du pied de page sont dans le code |
| Une liste de pages simple : Toutes / Publiées / Brouillons / Corbeille, « Modifier avec Elementor » sous chaque titre | Cartes, onglets, puis une seconde liste des « autres pages » |

Le socle technique ne change pas : Laravel + Filament + GrapesJS, avec tout ce qui est déjà construit (formulaires, réclamations, simulateurs, bilinguisme, sécurité, sauvegardes, RGPD). Ce qui change, c'est **l'organisation du back office et la place de l'éditeur visuel** : il devient le cœur de l'outil, comme Elementor dans WordPress.

---

## 2. Relecture critique des documents de référence

### 2.1 Ce que disent le TDR et le cahier des charges sur l'administration du site

| Source | Exigence | Ce qu'elle implique pour le back office |
|---|---|---|
| TDR, objectif 1 | « Offrir un site **totalement** administrable par les équipes internes » | Pas seulement les contenus de base : les pages, les menus et les textes doivent se modifier sans développeur |
| TDR, C | « Interface permettant la mise à jour **facile** du site par les équipes » | Un outil connu ou proche d'un outil connu : WordPress + Elementor |
| TDR, IV | « Formation de l'équipe interne à l'utilisation du **CMS** » | Un vrai CMS, avec ses repères habituels |
| CDC, OBJ 1 | Contenus courants créés et modifiés « sans intervention technique de GENYX » | Aujourd'hui, un texte fixe de page ou un lien de menu demande encore GENYX |
| CDC, §5.1 | Socle « WordPress durci ou Laravel sur mesure » | Laravel a été retenu : le back office doit donc **offrir lui-même l'expérience de WordPress** |
| CDC, EX 4.3.1 | Rubriques institutionnelles « modifiables depuis le back office sans intervention technique » | Couvert, mais par un formulaire à onglets : une page « Qui sommes-nous » dans l'éditeur répond mieux |
| CDC, EX 4.3.2 | **Source unique** : chiffres clés, coordonnées, agences, produits saisis une fois | À garder absolument : ces données restent dans des écrans de saisie et sont **affichées dans les pages par des blocs reliés** |
| CDC, EX 4.4.1 | Fiches produits **structurées** (description, conditions, documents, appel à l'action) | Les produits restent des fiches à champs (comme un « type de contenu » WordPress) ; leur mise en page peut devenir un modèle de l'éditeur |
| CDC, §6.3 | « Système de **composants réutilisables** » ; « menu principal limité en nombre d'entrées » | Blocs ACEP, sections modèles, menus modifiables mais encadrés |
| TDR, III.A ; CDC, §6.3 | Appels à l'action « propices aux **campagnes publicitaires** » | Pages d'atterrissage créées par la communication à partir de modèles |
| CDC, §5.8 | Rôles : administration générale et communication, réclamations, RH, technique | Le menu ne montre que ce que le rôle permet (déjà en place) |

### 2.2 Écarts et contradictions à faire trancher par ACEP

1. **Chiffres clés** : le TDR et le CDC indiquent « plus de 100 milliards » et « plus de 20 000 entreprises » ; le site actuel (repris d'acep-bf.com) affiche 300 milliards et 30 000. Une seule valeur doit être saisie dans Réglages › Chiffres clés.
2. **Nombre d'agences** : TDR 11, CDC §2.4 15. Les 11 agences vérifiées sont publiées ; le CDC est à corriger.
3. **Entrée par profil** : le CDC retient TPE, PME, partenaires ; le site affiche aussi « Particulier », et le menu « Vous êtes » de l'en-tête propose encore « Institutionnel » et « Candidat », issus de la maquette. Avec des menus modifiables, ACEP en décide elle-même.
4. **Menu principal** : le CDC (§6.3) demande un menu « limité en nombre d'entrées ». L'en-tête actuel en compte 8, dont 6 à sous-menu. L'annexe B propose une arborescence différente (Accueil, Qui sommes-nous, Produits et services, Simulateurs, Agences, Entrée en relation, Actualités, Carrières, FAQ et assistance, Documents). Proposition : livrer les menus **modifiables**, préremplis avec l'arborescence de l'annexe B resserrée, et laisser la communication l'ajuster.
5. **Formulaires** : le CDC demande des champs « définis avec ACEP » (EX 4.6.2). Rendre les champs modifiables par la communication (comme un constructeur de formulaires WordPress) créerait un risque RGPD et casserait le circuit de traitement. Proposition : les **formulaires restent fixes** dans leurs champs, mais deviennent des **blocs** placés dans des pages de l'éditeur ; tout le texte autour, le message de confirmation et les destinataires se modifient sans GENYX.
6. **Textes d'interface et traduction** : aujourd'hui, les textes fixes (boutons, en-tête, pied de page) et leur version anglaise sont dans le code. Proposition : un écran « Réglages › Textes du site » (équivalent de « Traductions de chaînes » des extensions multilingues de WordPress).

### 2.3 Relecture du site public

| Constat | Proposition |
|---|---|
| Accueil très long (11 blocs) et dense | Dans l'éditeur, la communication pourra le raccourcir et le réorganiser elle-même |
| En-tête : 8 entrées dont 6 à sous-menu, plus un sélecteur « Vous êtes » et une barre d'accès rapides | Menus modifiables (Apparence › Menus) ; proposition de départ plus courte (voir 2.2.4) |
| Les 5 accès rapides exigés (EX 4.2.2 : simuler, agence, contacter, demande, réclamation) sont présents | À garder fixes dans leur principe, libellés et liens modifiables (menu « Accès rapides ») |
| Pied de page : 3 colonnes de liens écrites dans le code | Colonnes = menus modifiables ; coordonnées tirées des Réglages (source unique) |
| Pages légales (mentions, confidentialité) : texte en partie calculé (durées RGPD, outil de mesure) | Pages de l'éditeur avec des blocs reliés : durées de conservation, outil de mesure, coordonnées |
| Fiches produits : mise en page fixe dans le code | Option : modèle de fiche produit modifiable dans l'éditeur (comme le « Theme Builder » d'Elementor) |

---

## 3. Le nouveau back office

### 3.1 Les grands principes, calqués sur WordPress

1. **Tout ce qui se voit sur le site est une page de l'éditeur**, y compris l'accueil, Contacts, Agences, FAQ, les mentions légales. Une page se compose de blocs : blocs de mise en page (sections ACEP, images, textes) et **blocs reliés** qui affichent les données saisies ailleurs (produits, agences, actualités, FAQ, formulaires, simulateurs, carrousel, carte).
2. **Les données réutilisées partout sont saisies une fois** (source unique, EX 4.3.2), dans des écrans à champs, comme les « types de contenu » de WordPress : Actualités, Produits, Agences, Documents, FAQ, Offres d'emploi, Carrousel, Partenaires.
3. **Les dossiers des clients** (réclamations, demandes, candidatures, enquête, inscriptions à la lettre d'information) restent des registres, comme les extensions de formulaires de WordPress, avec leurs règles (pas de modification des données du client, export, purge RGPD).
4. **Apparence** : menus du site, en-tête et pied de page, sections modèles.
5. **Réglages** : coordonnées, chiffres clés, réseaux sociaux, simulateurs, mentions légales, mesure d'audience, redirections, textes du site.
6. **Un menu court** : chaque entrée ouvre ses sous-menus, et le menu ne montre que ce que le rôle permet.

### 3.2 Le menu

| Entrée (≈ WordPress) | Sous-menus | Rôles |
|---|---|---|
| **Tableau de bord** | — | tous |
| **Pages** (Pages) | Toutes les pages · Ajouter · Modèles de pages | communication, général |
| **Actualités** (Articles) | Toutes les actualités · Ajouter | communication, général |
| **Médias** (Médias) | Médiathèque · Ajouter | communication, général |
| **Produits** (type de contenu) | Tous les produits · Ajouter | communication, général |
| **Agences** (type de contenu) | Toutes les agences · Ajouter | communication, général |
| **Contenus** (types de contenu) | Documents · FAQ · Carrousel de l'accueil · Partenaires · Chatbot | communication, général |
| **Relation client** (≈ extension de formulaires) | Réclamations · Demandes et contacts · Enquête de satisfaction · Lettre d'information | réclamations, général |
| **Recrutement** | Offres d'emploi · Candidatures | RH, général |
| **Apparence** (Apparence) | Menus · Sections modèles · Accès rapides | communication, général |
| **Utilisateurs** (Utilisateurs) | Tous les comptes · Ajouter · Rôles · Mon profil | technique, super administrateur |
| **Outils** (Outils) | Journal des opérations · Supervision · Sauvegardes · Données personnelles · Registre des traitements | technique, général |
| **Réglages** (Réglages) | Général (coordonnées, horaires) · Chiffres clés · Réseaux et application · Simulateurs · Mentions légales · Mesure d'audience · Redirections · Textes du site | technique, général |

Disparaissent : **Accueil : contenus**, **Présentation de l'institution**, **Pages par profil** (leurs contenus deviennent des pages de l'éditeur).

### 3.3 L'écran « Pages »

Comme WordPress (voir la maquette) : un tableau simple, avec :

- en haut, « Pages » et le bouton **Ajouter** ; les liens **Toutes (n) | Publiées (n) | Brouillons (n) | Programmées (n) | Corbeille (n)** ; actions groupées (mettre à la corbeille, publier, dépublier), recherche ;
- une ligne par page : titre, avec la mention de son rôle (« — Page d'accueil », « — Brouillon », « — Programmée ») ; sous le titre, au survol : **Modifier avec l'éditeur | Réglages | Voir | Corbeille** ; colonnes Langues (FR, EN, « Anglais à revoir »), Auteur, Date ;
- la **corbeille** : une page supprimée reste récupérable 30 jours ;
- une page est désignée comme **page d'accueil** dans Réglages › Général, comme dans WordPress.

### 3.4 L'éditeur

Celui livré le 30/10/2026 est conservé : plein écran, barre du haut, blocs, réglages, calques, FR/EN, appareils, historique, publication, programmation. Il s'enrichit des blocs qui manquent pour que **toutes** les pages y passent :

| Bloc à créer | Pour la page |
|---|---|
| Carrousel de l'accueil (relié à Contenus › Carrousel) | Accueil |
| Simulateur rapide | Accueil |
| Cartes « Vous avez un besoin ? » par profil | Accueil |
| Formulaires : contact, réclamation et suivi, demande de crédit, ouverture de compte, enquête, candidature, orientation « Devenir client » | Contacts, Réclamation, Demandes, Enquête, Carrières, Devenir client |
| FAQ complète (thèmes, recherche, accordéon) | FAQ |
| Liste des actualités (filtres, pagination) | Actualités |
| Grille des produits, grille épargne | Produits, Épargne |
| Durées de conservation, outil de mesure (politique de confidentialité) | Confidentialité |
| Mentions légales (éditeur, hébergeur…) | Mentions légales |
| Plan du site | Plan du site |

### 3.5 Apparence › Menus

Comme WordPress : des menus nommés, chacun en français et en anglais, dont on glisse-dépose les éléments (une page, une adresse, un sous-menu) :

- **Menu principal** (en-tête et menu mobile) ;
- **Vous êtes** (sélecteur de profil) ;
- **Accès rapides** (barre du haut et barre mobile : EX 4.2.2) ;
- **Pied de page : colonnes 1, 2 et 3**.

L'en-tête et le pied de page gardent leur mise en page et leur fonctionnement (sous-menus, menu mobile, accessibilité) : on modifie leur **contenu**, pas leur structure. C'est plus sûr que de les dessiner dans l'éditeur, et cela suffit pour être autonome.

### 3.6 Réglages › Textes du site

Liste des textes fixes du site (boutons, libellés, messages) avec leur traduction anglaise, à modifier sans développeur. Les textes des pages, eux, sont dans l'éditeur.

---

## 4. Ce qui ne change pas

Tous les traitements déjà construits et testés : formulaires (anti-robot, pièces jointes, accusés de réception), circuit des réclamations, simulateurs et grilles, chatbot, bilinguisme, référencement, redirections, mesure d'audience, supervision, sauvegardes, RGPD, journal, notifications, rôles. Ils sont simplement rangés autrement et branchés sur les pages par des blocs.

---

## 5. Réalisation proposée

| Étape | Contenu | Durée estimée |
|---|---|---|
| 1 | Nouveau menu (entrées et sous-menus) ; écran Pages à la WordPress (tableau, corbeille, actions groupées, page d'accueil désignée) | 3 jours |
| 2 | Blocs manquants (carrousel, simulateur rapide, formulaires, FAQ, actualités, grilles de produits, blocs légaux, plan du site) | 5 jours |
| 3 | Passage de toutes les pages dans l'éditeur, une par une, avec comparaison visuelle avant / après (même rendu, mêmes adresses) ; retrait des écrans Accueil : contenus, Présentation, Pages par profil | 5 jours |
| 4 | Apparence › Menus (en-tête, Vous êtes, accès rapides, pied de page, FR/EN) | 3 jours |
| 5 | Réglages réorganisés et « Textes du site » | 2 jours |
| 6 | Recette (tests automatiques, accessibilité, mobile), manuel d'utilisation, cahier de recette, formation | 3 jours |
| Option | Modèle de fiche produit (et d'article) dans l'éditeur | 3 jours |

Total : environ **4 semaines** (21 jours), plus 3 jours pour l'option.

## 6. Décisions attendues

1. Valider le **menu** du §3.2.
2. Valider le principe « **toutes les pages dans l'éditeur** », accueil compris.
3. Valider les **formulaires fixes** placés comme blocs (§2.2.5).
4. Valider les **menus modifiables** sans éditeur visuel de l'en-tête (§3.5).
5. Retenir ou non l'**option** du modèle de fiche produit.
6. Faire trancher par ACEP les chiffres clés, le nombre d'agences et les profils (§2.2).
