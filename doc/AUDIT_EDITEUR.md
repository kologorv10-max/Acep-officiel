# Audit de l'éditeur visuel (GrapesJS) comparé à Elementor

Projet acep-officiel, 12/12/2026. Phase 1 : état des lieux avant tout changement.

## Ce qui a été lu

- **Script de l'éditeur**, `site/resources/js/editeur-pages/` (environ 1 050 lignes) :
  - `index.js` : initialisation, types d'éléments, ajout au clic, recherche, enregistrement, raccourci Ctrl+S, enregistrement automatique ;
  - `blocs.js` : 16 blocs, en 7 familles ;
  - `proprietes.js` : réglages de style (couleurs, typographie, espacements, bordures) ;
  - `couleurs.js` : contrôle de la lisibilité ;
  - `dynamiques.js` : 18 blocs reliés aux données, éléments modifiables un à un ;
  - `modeles.js` : sections modèles ;
  - `entete.js` : en-tête des actualités et des fiches modifiable sur place.
- **Vue plein écran** `site/resources/views/filament/pages-site/editeur.blade.php` : barre du haut, onglets Blocs / Réglages / Calques.
- **Pages Filament** `EditeurPage` (pages) et `EditeurContenu` (actualités, fiches) : configuration, Historique.
- **Côté serveur** :
  - `PageSiteResource` : réglages de la page ;
  - `NettoyageHtml` : sécurité du HTML enregistré ;
  - `VerificationPage` : contrôles avant publication ;
  - `BlocsDynamiques`, `EditionBlocs` ;
  - médiathèque `ImageSite` ;
  - affichage public `pages-site/show`.
- **Contrôle navigateur** `tests/navigateur/editeur.mjs`.

**Socle déjà en place :**
- GrapesJS 0.22.16, en français ;
- éditeur en plein écran à la façon d'Elementor ;
- enregistrement du projet JSON et du HTML/CSS par une route JSON, contenu nettoyé côté serveur ;
- brouillon et publication, versions, vérification avant publication, enregistrement automatique chaque minute ;
- envoi des images sur le serveur (médiathèque WebP) ;
- blocs reliés aux données du site.

**Contraintes du projet à garder :**
- **Charte ACEP** : police Poppins, couleurs de la charte modifiables dans les Réglages.
- **Classes Tailwind compilées à l'avance** : un bloc ne peut utiliser que des classes présentes dans le code source.
- **Sécurité** : `NettoyageHtml` retire `script`, `iframe`, `form`, `style` et les attributs `on…`. Aucun code ne peut être injecté depuis l'éditeur.
- **Accessibilité** : textes alternatifs, contrastes.

Légende : ✅ OK · ⚠️ partiel ou à améliorer · ❌ absent · 🚫 écarté volontairement (proposé, à confirmer).

## 1. Barre supérieure

| Fonction Elementor | Équivalent GrapesJS | Statut | Fichier(s) | Ce qu'il faut faire | Priorité |
|---|---|---|---|---|---|
| Retour au tableau de bord | lien de la barre | ✅ | `editeur.blade.php` | — | — |
| Préférences (thème, largeur du panneau) | Panels + CSS | ✅ | `confort.js` | **Fait** : largeur du panneau réglable (poignée à droite, flèches du clavier, double-clic = 300 px), retenue dans le navigateur. Panneau sombre : non retenu (lisibilité, charte) | P3 (fait) |
| Liste des raccourcis clavier | Modal | ✅ | `gestes.js` | **Fait** : fenêtre « Raccourcis clavier » (Ctrl+?, bouton ⌨ de la barre) | P2 (fait) |
| Bouton « + » vers la bibliothèque | Commands | ⚠️ | `editeur.blade.php` | L'onglet Blocs existe ; ajouter un « + » qui l'ouvre et place le curseur dans la recherche | P3 |
| Paramètres du site globaux | page Filament à part | ⚠️ | `ParametresDuSite`, `CouleursSite` | Couleurs globales : ✅ (deux couleurs, nuances, lisibilité). Tailles des titres et du texte : ✅ (13/12/2026, onglet « Tailles des textes » : H1, H2, H3–H6, texte en % de la charte, `TypographieSite`). Manquent : un accès depuis l'éditeur, le style des boutons, la largeur du contenu. Logo, favicon et police : charte fixe (voir décisions) | P2 |
| Navigateur / structure | LayerManager | ✅ | `gestes.js` | **Fait** : noms lisibles (« Section : titre », « Titre H2 : … », « Bouton : … », « Colonne 1 », « Bloc de données : … »), relus après chaque modification ; verrouillage par le clic droit (🔒, non sélectionnable dans la page, déverrouillage par clic droit dans Calques) ; Ctrl+I | P2 (fait) |
| Historique : annuler / rétablir | UndoManager | ✅ | `index.js`, vue | — | — |
| Historique : liste des actions | UndoManager | ✅ | `confort.js` | **Fait** : onglet « ⟲ Actions » (Ajout, Suppression, Style, Réglage, Texte… avec le nom de l’élément) ; un clic ramène la page à cet état, les actions annulées restent rétablissables | P3 (fait) |
| Révisions restaurables | `PageSiteVersion` | ✅ | `PageSite`, `ContenuEditeur`, `EditeurPage` | **Fait** : en plus des versions publiées, un point de brouillon daté à chaque clic sur « Enregistrer » (pas l'enregistrement automatique, pas de doublon si rien n'a changé), 30 par langue ; Historique : « date — Publiée / Brouillon enregistré — auteur ». Pages, actualités et fiches | P2 (fait) |
| Recherche rapide (Finder) | Modal + Commands | ✅ | `confort.js` | **Fait** : Ctrl+E : commandes, appareils, sections et titres de la page, blocs, autres pages (ouvertes dans l’éditeur) ; flèches et Entrée | P3 (fait) |
| Paramètres de la page | formulaire Filament | ✅ | `ReglagesDansEditeur`, `PageSiteResource` | **Fait** : ⚙ ouvre les réglages (titre, adresse, description, visibilité, date) dans une fenêtre, sans quitter l'éditeur (pages, actualités, fiches). Restent en P3 : titre pour les moteurs distinct du titre, mise en page sans en-tête ni pied, fond de page | P2 (fait) |
| Sélecteur d'appareil | DeviceManager | ✅ | `index.js`, `largeurs.js` | Ordinateur, tablette (820 px), téléphone (390 px). **Fait (13/12/2026)** : bouton « Largeur… » (320 à 1 920 px, raccourcis) ; aperçu seulement, les réglages vont à la version qui contient la largeur (même @media que l'appareil) | P3 (fait) |
| Aperçu dans un nouvel onglet | lien | ✅ | `EditeurPage::barreEditeur` | — | — |
| Enregistrer / Publier | Commands | ✅ | `index.js` | Le menu « Enregistrer comme modèle de page » manque (voir §5) | P2 |
| Indicateur de modifications non enregistrées | `getDirtyCount` | ✅ | `index.js` | **Fait** : « ● Modifications non enregistrées » dans la barre, remplacé par « Enregistré à… » | P1 (fait) |
| Alerte en quittant sans enregistrer | `beforeunload` | ✅ | `index.js` | — | — |

## 2. Bibliothèque de widgets (onglet Blocs)

| Fonction Elementor | Équivalent GrapesJS | Statut | Fichier(s) | Ce qu'il faut faire | Priorité |
|---|---|---|---|---|---|
| Recherche des widgets | BlockManager | ✅ | `index.js` | — | — |
| Catégories repliables, icône et libellé, glisser ou cliquer | BlockManager | ✅ | `blocs.js`, `index.js` | — | — |
| Conteneur réglable (direction, alignement, justification, retour à la ligne, espacement) | type + traits | ✅ | `blocs.js`, `mise-en-page.js` | **Fait** : bloc « Conteneur » (disposition, alignement vertical, répartition, retour à la ligne, espace) | P1 (fait) |
| Colonnes / grille (1 à 4, ou 1/3 + 2/3) | blocs | ✅ | `blocs.js`, `mise-en-page.js` | **Fait** : 2, 3, 4 colonnes et 1/3 + 2/3 ; une colonne se déplace dans sa grille | P1 (fait) |
| Conteneurs imbriqués | natif | ✅ | `index.js` | **Fait** : zones vides en pointillés « Déposez un bloc ici » (éditeur seulement) ; un clic sur un bloc le pose dans la colonne ou le conteneur sélectionné | P1 (fait) |
| Titre H1 à H6 | trait | ✅ | `mise-en-page.js` | **Fait** : réglage « Type de texte » (H1–H4, paragraphe), styles gardés | P1 (fait) |
| Texte riche | RichTextEditor | ⚠️ | `index.js` | Gras, italique, lien : ✅. Listes dans un paragraphe : **non retenu** (une liste dans un paragraphe produit un HTML invalide) ; le bloc « Liste à puces » les remplace | P2 (écarté) |
| Image | type `image` + médiathèque | ✅ | — | — | — |
| Bouton | bloc | ✅ | `blocs.js`, `mise-en-page.js` | **Fait** : un seul bloc Bouton, réglage « Style du bouton » (vert plein, turquoise, contour vert, blanc) | P1 (fait) |
| Vidéo (YouTube, Vimeo, fichier) | bloc de données | ✅ | `BlocsDynamiques`, `partials/blocs/video`, `site.js` | **Fait** : bloc Vidéo (YouTube, Vimeo) ; cadre neutre, lecteur chargé au clic seulement (youtube-nocookie, Vimeo sans suivi) ; phrase ajoutée à la politique de confidentialité | P1 (fait) |
| Icône | type `acep-icone` | ✅ | `blocs.js` | **Fait** : bloc « Icône » (icône choisie dans la liste du site) | P2 (fait) |
| Séparateur, espaceur | blocs | ✅ | `blocs.js`, `mise-en-page.js` | **Fait** : Séparateur (style du trait, espace autour) et Espace vide (4 hauteurs) | P2 (fait) |
| Liste d'icônes | bloc | ✅ | — | **Vérifié** : l'icône de chaque ligne se choisit dans l'onglet Contenu | P2 (fait) |
| Galerie d'images | bloc + script du site | ✅ | `blocs.js`, `mise-en-page.js` | **Fait** : Galerie de photos (2, 3 ou 4 par ligne), « ＋ Ajouter une photo » depuis la médiathèque, photos retirées ou déplacées une à une | P2 (fait) |
| Carrousel / slider | bloc + script | ✅ | `blocs.js`, `site.js` | **Fait** : Carrousel de photos (défilement au doigt, CSS scroll-snap, flèches ajoutées par site.js, masquées s'il n'y a rien à faire défiler) | P2 (fait) |
| Onglets | bloc + `site.js` (`data-tabs`) | ✅ | `blocs.js`, `mise-en-page.js` | **Fait** : bloc Onglets (script du site existant, rôles ARIA), « ＋ Ajouter un onglet » / « − Retirer le dernier onglet » ; dans l'éditeur, tous les contenus visibles et numérotés | P3 (fait) |
| Accordéon / bascule | bloc | ✅ | `blocs.js` | — | — |
| Compteur | bloc + `site.js` (`initCompteurs`) | ✅ | `blocs.js`, `mise-en-page.js`, `site.js` | **Fait** : Compteur animé (valeur réglée dans le panneau, chiffre final écrit dans la page, défilement à l'arrivée à l'écran, aucun mouvement si le visiteur réduit les animations) et section « Chiffres animés » ; Chiffres clés des Réglages inchangé | P3 (fait) |
| Barre de progression | — | ❌ | — | Peu utile pour ce site | P3 |
| Témoignage | bloc | ✅ | `blocs.js` | **Fait** : bloc Témoignage et section Témoignages | P2 (fait) |
| Carte | bloc « Carte des agences » | ✅ | `BlocsDynamiques` | Carte Google Maps libre : 🚫, la carte des agences suffit | — |
| Boîte d'icône | bloc « Trois cartes avec icône » | ✅ | `blocs.js` | **Fait** : Boîte d'icône seule | P2 (fait) |
| Boîte d'image | — | ✅ | `blocs.js` | **Fait** : Carte avec image (image, titre, texte, lien) | P2 (fait) |
| Notation par étoiles, alerte, compte à rebours | bloc (alerte) | ⚠️ | `blocs.js`, `mise-en-page.js` | **Fait** : Encadré d'alerte (Information, Attention, Important). Étoiles et compte à rebours écartés (périmètre P3 validé) | P3 (fait) |
| Icônes des réseaux sociaux | bloc de données | ✅ | `BlocsDynamiques`, `partials/blocs/reseaux` | **Fait** : bloc de données Réseaux sociaux (Facebook, LinkedIn, WhatsApp des Réglages ; icônes rondes ou icônes et noms) | P2 (fait) |
| Partage sur les réseaux sociaux | bloc de données | ✅ | `BlocsDynamiques`, `partials/blocs/partage`, `site.js` | **Fait** : Partager la page (Facebook, LinkedIn, WhatsApp, e-mail, « Copier le lien ») par simples liens, aucun script des réseaux | P3 (fait) |
| HTML ou code personnalisé, embed | — | 🚫 | `NettoyageHtml` | Écarté : faille de sécurité (scripts) et données envoyées à des tiers. Seuls les embeds sûrs sont prévus (vidéo) | — |
| Formulaire | blocs fixes | ⚠️ | `BlocsDynamiques` | Formulaires prêts à l'emploi : demande, contact, signalement, candidature, rappel (traitement, RGPD, anti-robot). Un **constructeur de formulaires libre** est à décider | Décision |
| Tableau de prix | — | 🚫 | — | ACEP ne publie aucun tarif ni taux de crédit | — |
| Appel à l'action | bloc | ✅ | `blocs.js` | — | — |
| Menu de navigation, logo | Apparence › Menus | 🚫 | — | En-tête et pied de page communs à tout le site, gérés dans Apparence › Menus et Réglages | — |
| Fil d'Ariane, titre de la page | bloc de données | ✅ | `BlocsDynamiques`, `partials/blocs/fil-ariane` | **Fait** : Fil d'Ariane automatique (Accueil › rubrique › titre de la page, texte foncé ou clair) | P3 (fait) |
| Listes de publications ou de produits | blocs de données | ✅ | `dynamiques.js` | Produits, actualités, agences, FAQ, documents, offres, simulateurs… (18 blocs) | — |
| Widgets globaux (modifiés partout) | bloc de données « section » | ✅ | `modeles.js`, `dynamiques.js`, `SectionModele`, `EditeurSection`, `partials/blocs/section` | **Fait** : icône maillon d’une section = section partagée (la page ne garde qu’un repère) ; « Modifier la section partagée » ouvre son éditeur (Enregistrer = toutes les pages à jour) ; « Détacher » pose une copie libre ; une section partagée utilisée ne peut être ni supprimée ni rendue libre | P3 (fait) |

## 3. Réglages de l'élément sélectionné

| Fonction Elementor | Équivalent GrapesJS | Statut | Fichier(s) | Ce qu'il faut faire | Priorité |
|---|---|---|---|---|---|
| Trois onglets Contenu / Style / Avancé | Traits + StyleManager | ✅ | vue, `panneau-reglages.js` | **Fait** : onglets Contenu (réglages de l'élément), Style (couleurs, typographie, bordures, alignement), Avancé (marges, dimensions, visibilité) ; l'onglet choisi reste ouvert d'un élément à l'autre | P1 (fait) |
| Contenu : lien, nouvel onglet | traits | ✅ | `bibliotheque.js`, `mise-en-page.js` | **Fait** : Destination choisie dans la liste des pages du site (pages, pages de l'éditeur, fiches) ou saisie ; case « nofollow » (jetons du `rel` conservés) | P2 (fait) |
| Contenu : image (changer, texte alternatif) | traits + AssetManager | ✅ | `bibliotheque.js`, `index.js` | **Fait** : bouton « Changer l’image » (médiathèque ; la description devient le texte alternatif) | P2 (fait) |
| Contenu : options des widgets de données | traits | ✅ | `dynamiques.js` | — | — |
| Style : typographie | StyleManager | ✅ | `proprietes.js` | **Fait** : espacement des lettres et décoration (aucune, soulignée, barrée) ajoutés. Police : charte (Poppins seule) | P2 (fait) |
| Style : couleurs (globales et libres) | type `acep-couleur` | ✅ | `proprietes.js`, `couleurs.js` | Pastilles des couleurs du site, couleur libre, « Par défaut », contrôle de lisibilité | — |
| Style : arrière-plan (dégradé, image, superposition) | StyleManager | ✅ | `fond.js`, `proprietes.js` | **Fait** : secteur « Arrière-plan » : Aucun / Image (médiathèque, superposition de couleur et opacité) / Dégradé (deux couleurs, direction) ; taille, position, répétition | P2 (fait) |
| Style : bordures et coins | StyleManager | ✅ | `proprietes.js` | — | — |
| Style : ombres | StyleManager | ✅ | `proprietes.js` | **Fait** : Ombre (aucune, légère, carte, marquée) dans « Bordures, coins et ombre » | P2 (fait) |
| Style : opacité, filtres | StyleManager | ✅ | `proprietes.js` | **Fait** : secteur « Effets » de l’onglet Style : opacité (100 à 25 %) et filtre (noir et blanc, sépia, plus lumineux, plus sombre, contrasté, couleurs vives, flou léger) | P3 (fait) |
| États normal / survol / actif | SelectorManager (états) | ✅ | vue, `panneau-reglages.js` | **Fait** : Normal / Au survol en tête de l'onglet Style (règle #id:hover), aide affichée en mode survol | P2 (fait) |
| Avancé : marges et espacements internes | StyleManager | ✅ | `panneau-reglages.js` | **Fait** : marges dans l'onglet Avancé, unités natives (px, %, em, rem, vh, vw), case « mêmes valeurs sur les 4 côtés » | P2 (fait) |
| Avancé : largeur, hauteur max | StyleManager | ✅ | `proprietes.js` | **Fait** : secteur « Dimensions » (largeur, largeur maximale, hauteur minimale) | P1 (fait) |
| Avancé : position, z-index | StyleManager | ❌ | — | Risque de casser la mise en page ; proposé en P3 | P3 |
| Avancé : animations d'entrée, effets au survol | classes + `site.js` | ✅ | `panneau-reglages.js`, `app.css`, `site.js` | **Fait** : « Animation à l'apparition » (fondu, glisse vers le haut / depuis la gauche / la droite, zoom), jouée une fois à l'arrivée à l'écran, rien si « réduire les animations » | P2 (fait) |
| Avancé : masquer sur ordinateur, tablette ou téléphone | classes Tailwind | ✅ | `panneau-reglages.js`, `app.css` | **Fait** : trois cases « Masquer sur… », élément en transparence dans l'éditeur, alerte si masqué partout | P1 (fait) |
| Avancé : ancre, classes, attributs | traits | ⚠️ | `index.js` | Ancre (id) des sections : ✅. Classes et attributs : réservés au technique (P3) | P3 |
| CSS personnalisé de l'élément | — | 🚫 | — | Écarté pour les utilisateurs non techniques. Possible pour le rôle « technique » seulement (décision) | Décision |
| Valeur différente par appareil, avec l'icône d'appareil | DeviceManager + media | ✅ | `panneau-reglages.js` | **Fait** : choix de l'appareil en tête des onglets Style et Avancé (synchronisé avec la barre), aide « vous réglez la version Téléphone », légende vert = réglé ici / orange = repris d'un écran plus grand, ✕ pour revenir | P1 (fait) |
| Réinitialiser un réglage | StyleManager (effacer) | ✅ | `gestes.js` | **Fait** : « Réinitialiser le style » du clic droit (toutes les règles de l'élément, tous appareils) ; ✕ natif par réglage (légende de l'onglet) | P2 (fait) |
| Masquer le panneau (agrandir la page) | Commands | ✅ | vue, `gestes.js` | **Fait** : bouton ◧ de la barre et Ctrl+P | P2 (fait) |

## 4. Canevas

| Fonction Elementor | Équivalent GrapesJS | Statut | Fichier(s) | Ce qu'il faut faire | Priorité |
|---|---|---|---|---|---|
| « + » entre les sections, choix d'une structure | outil de canevas | ✅ | `bibliotheque.js` | **Fait** : bouton « + » sous la section survolée (pages) : une, 2, 3 ou 4 colonnes, ou une section prête à l’emploi, insérée juste après | P2 (fait) |
| Bouton « bibliothèque de modèles » sur la page | Modal | ✅ | `bibliotheque.js` | **Fait** : bouton « Modèles » de la barre ; ouverture automatique sur une page vide | P2 (fait) |
| Contour et barre d'outils au survol (déplacer, dupliquer, supprimer, parent) | toolbar natif | ✅ | `gestes.js` | **Fait** : info-bulles françaises (élément parent, déplacer, dupliquer, supprimer) | P2 (fait) |
| Menu clic droit | événements + Modal | ✅ | `gestes.js` | **Fait** : copier, coller après, dupliquer, copier / coller / réinitialiser le style, enregistrer comme section modèle, verrouiller, voir dans Calques, supprimer (aussi sur une ligne de Calques) | P2 (fait) |
| Édition directe du texte | RichTextEditor | ✅ | `index.js` | Gras, italique et lien : ✅. Listes : non retenu (voir Texte riche) ; couleur et alignement restent dans le panneau | P2 (écarté) |
| Repères pendant le glisser-déposer | natif | ✅ | — | — | — |
| Redimensionnement à la souris | `resizable` + poignées | ✅ | `redimension.js` | **Fait (13/12/2026)** : images (poignées gauche et droite, largeur en % entière de 10 à 100, version de l’appareil affiché ; pas dans les galeries, carrousels, blocs de données) ; colonnes (poignée entre deux colonnes côte à côte, pas de 5 %, règle `@media (min-width: seuil)` lu dans les classes sm/md/lg, col-span retiré) ; une étape d’annulation par geste | P3 (fait) |
| Copier-coller entre pages | presse-papiers interne | ✅ | `confort.js` | **Fait** : Ctrl+C garde l’élément (et son style) dans le navigateur ; Ctrl+V ou « Coller après » le pose dans une autre page | P3 (fait) |

## 5. Bibliothèque de modèles

| Fonction Elementor | Équivalent GrapesJS | Statut | Fichier(s) | Ce qu'il faut faire | Priorité |
|---|---|---|---|---|---|
| Fenêtre Blocs / Pages / Mes modèles | Modal | ✅ | `bibliotheque.js` | **Fait** : bouton « Modèles » de la barre, onglets Sections, Pages (pages seulement) et Mes modèles ; masqué s’il n’a rien à proposer (actualités) | P2 (fait) |
| Sections prêtes à l'emploi | blocs « Sections ACEP » | ✅ | `blocs.js` | Bandeau, trois cartes, appel à l'action, accordéon, **Témoignages et Étapes (fait)** ; chiffres et contact : blocs de données « Chiffres clés » et « Coordonnées » | P2 (fait) |
| Pages complètes | — | ✅ | `bibliotheque.js` | **Fait** : présentation, campagne, appel d’offres, événement (composés des blocs ACEP) ; la fenêtre s’ouvre d’elle-même sur une page vide, comme Elementor à la création | P2 (fait) |
| Mes modèles : enregistrer une section | `SectionModele` | ✅ | `modeles.js` | Icône signet de la section | — |
| Enregistrer une page comme modèle | — | ✅ | `bibliotheque.js`, `SectionModele` | **Fait** : « Enregistrer cette page comme modèle » (onglet Mes modèles), genre « Page entière » dans l’écran Sections modèles | P2 (fait) |
| Aperçu avant insertion | Modal | ✅ | `bibliotheque.js` | **Fait (13/12/2026)** : bouton « Aperçu » de chaque modèle (sections, pages, mes modèles) : rendu réel dans un cadre sans script (feuilles de style du cadre de l’éditeur, couleurs du site), réduit à la fenêtre, Ordinateur 1 280 px ou Téléphone 390 px, Insérer ou Utiliser depuis l’aperçu | P3 (fait) |
| Renommer, supprimer | écran Sections modèles | ✅ | Filament | « Réglages » (nom, description, partagée), « Modifier le contenu » (éditeur de la section) | — |
| Importer, exporter (JSON) | écran Sections modèles | ✅ | `SectionModeleResource`, `SectionModele::exporter()` / `importer()` | **Fait** : « Exporter » (un modèle ou une sélection, fichier .json) et « Importer des modèles » : nettoyés comme à l’enregistrement, nom suivi de « (importé) » s’il existe, repères de sections partagées d’un autre site retirés | P3 (fait) |

## 6. Médiathèque

| Fonction Elementor | Équivalent GrapesJS | Statut | Fichier(s) | Ce qu'il faut faire | Priorité |
|---|---|---|---|---|---|
| Envoi vers le serveur (pas en base64) | AssetManager `upload` | ✅ | `index.js`, `ImageSiteController` | WebP 1 600 et 800 px | — |
| Grille d'aperçus | AssetManager | ✅ | — | — | — |
| Recherche dans la fenêtre | AssetManager (personnalisé) | ✅ | `bibliotheque.js` | **Fait** : champ de recherche (nom, description, nom du fichier) en tête de la médiathèque | P2 (fait) |
| Suppression | écran Médias | ⚠️ | Filament | Dans le back office seulement ; voulu (on vérifie les pages qui l'utilisent) | — |
| Texte alternatif | description de l'image | ✅ | `index.js` | Repris à l'insertion | — |
| Choix d'une image pour un fond ou une galerie | `Assets.open({ select })` | ✅ | `fond.js`, `mise-en-page.js` | **Fait** : fond (lot b) et galerie / carrousel | P2 (fait) |

## 7. Raccourcis clavier

| Fonction Elementor | Équivalent GrapesJS | Statut | Ce qu'il faut faire | Priorité |
|---|---|---|---|---|
| Ctrl+Z / Ctrl+Maj+Z | Keymaps natifs | ✅ | — | — |
| Ctrl+Y | Keymaps | ✅ | **Fait** (`gestes.js`) | P2 (fait) |
| Ctrl+C / Ctrl+V | Keymaps natifs | ✅ | — | — |
| Ctrl+Maj+V (coller le style) | Keymaps + commande | ✅ | **Fait** : Ctrl+C copie aussi le style, Ctrl+Maj+V le colle | P2 (fait) |
| Ctrl+D (dupliquer) | Keymaps | ✅ | **Fait** | P2 (fait) |
| Suppr / Retour arrière | Keymaps natifs | ✅ | — | — |
| Ctrl+S | Keymaps | ✅ | — | — |
| Ctrl+I, Ctrl+P, Ctrl+Maj+M | Keymaps | ✅ | **Fait** : Calques, panneau, appareil suivant | P2 (fait) |
| Ctrl+E, Ctrl+? | Keymaps | ✅ | Ctrl+? : **fait** (fenêtre des raccourcis) ; Ctrl+E (recherche rapide) reste à faire | P3 (fait) |
| Échap (élément parent, puis désélection) | Keymaps | ✅ | **Fait** : parent, puis désélection au premier niveau | P2 (fait) |

Les lettres seules de GrapesJS (`a`, `d`, `s`, `w` : se déplacer dans la structure) restent actives. Elles sont à garder ou à retirer selon les essais : une frappe hors d'un texte change d'élément choisi.

## 8. Sauvegarde et rendu

| Fonction Elementor | Équivalent GrapesJS | Statut | Fichier(s) | Ce qu'il faut faire | Priorité |
|---|---|---|---|---|---|
| Projet JSON et HTML/CSS en base, par l'API | `getProjectData`, route JSON | ✅ | `index.js`, `PageSiteController` | — | — |
| Enregistrement automatique du brouillon | minuterie | ✅ | `index.js` | Chaque minute si modifié | — |
| Révisions datées | `PageSiteVersion` | ✅ | — | **Fait** : points de brouillon datés (voir §1) | P2 (fait) |
| Rendu public identique, responsive compris | `<style>` + `site.js` | ✅ | `pages-site/show` | À contrôler de nouveau pour chaque bloc ajouté (accordéon, carte, simulateurs : ✅) | — |
| Polices, animations, scripts des widgets | `site.js` | ⚠️ | — | Poppins et accordéons : ✅. Les animations et les nouveaux widgets (galerie, carrousel, onglets) devront être branchés sur `site.js` | avec les blocs |
| CSS propre, sans doublons | `getCss` | ✅ | — | Règles par identifiant d'élément ; à recontrôler après les réglages par appareil et par état | — |
| Vérification avant publication | `VerificationPage` | ✅ (en plus d'Elementor) | — | Textes d'exemple, `alt`, liens vides | — |

## Priorités

**P1, indispensable (premier groupe) — fait le 12/12/2026** (contrôle `tests/navigateur/editeur-elementor.mjs`) :
1. Partager le panneau de l'élément en trois onglets **Contenu / Style / Avancé**.
2. **Valeur par appareil** : icône d'appareil près des réglages, valeur héritée signalée, aide « vous réglez la version téléphone ».
3. **Masquer sur ordinateur, tablette ou téléphone**.
4. **Mise en page** : conteneur réglable (direction, alignement, espacement), colonnes 2, 3 et 4 et 1/3 + 2/3, zones de dépôt vides visibles.
5. **Titre H1–H4** (niveau réglable, type de texte) et **bouton unique** à style réglable.
6. **Largeur, largeur max, hauteur min** (onglet Avancé).
7. **Bloc Vidéo** YouTube ou Vimeo, sans iframe libre.
8. **Pastille « Modifications non enregistrées »**.

**P2, important** — découpé en quatre lots : **a. gestes et raccourcis (fait le 12/12/2026)**, **b. styles (fait le 12/12/2026 : fonds, ombres, survol, animations, marges liées, typographie)**, **c. nouveaux blocs (fait le 12/12/2026)**, **d. page et modèles (fait le 12/12/2026 ; sections partagées reportées en P3)** :
- réglages de la page dans l'éditeur et titre pour les moteurs ;
- révisions de brouillon ;
- verrouillage et noms dans Calques ;
- raccourcis : Ctrl+D, Ctrl+Y, Ctrl+Maj+V, Échap, Ctrl+I, Ctrl+P, Ctrl+Maj+M, fenêtre d'aide ;
- menu clic droit ;
- « + » entre les sections ;
- arrière-plan (image, dégradé, superposition) et ombres ;
- états Normal / Survol ;
- animations d'entrée ;
- unités et marges liées ;
- blocs Icône, Séparateur, Espaceur, Liste d'icônes, Galerie, Carrousel, Témoignage, Boîte d'icône, Boîte d'image, Icônes sociales ;
- sections partagées (widgets globaux) ;
- bibliothèque de modèles (sections et pages), « enregistrer la page comme modèle » ;
- recherche dans la médiathèque ;
- listes dans le texte ;
- lien choisi dans la liste des pages, nofollow ;
- panneau masquable ;
- tailles globales des titres et style global des boutons.

**P3, confort :**
- préférences (thème, largeur du panneau) ;
- liste des actions de l'historique ;
- Finder (Ctrl+E) ;
- largeurs d'appareil personnalisées ;
- onglets, compteur, barre de progression, étoiles, alerte, compte à rebours, partage ;
- opacité et filtres ;
- position et z-index ;
- classes et attributs ;
- redimensionnement à la souris ;
- copier-coller entre pages ;
- aperçu et import/export des modèles ;
- fil d'Ariane.

**Écartés volontairement (🚫, à confirmer) :**
- HTML ou code personnalisé et embed libre (sécurité, RGPD) ;
- carte Google Maps libre (la carte des agences suffit) ;
- tableau de prix (aucun tarif publié) ;
- menu et logo dans l'éditeur (en-tête et pied communs, gérés dans Apparence et Réglages).

## Décisions attendues avant la phase 2

1. **Formulaires** : garder seulement les formulaires prêts à l'emploi, qui ont déjà leur traitement, leur numéro de suivi, le RGPD et l'anti-robot (conseillé) ? Ou ajouter un constructeur de formulaires libre ? Ce constructeur demanderait un stockage des réponses, des destinataires et des durées de conservation.
2. **Polices** : garder Poppins seule, comme la charte ACEP (conseillé) ? Ou proposer d'autres polices, qui seraient hébergées sur le site pour rester conformes au RGPD ?
3. **CSS personnalisé** : interdit à tous (conseillé), ou permis au seul rôle « technique » ?
4. **Dépendances** : tout est faisable avec les API natives de GrapesJS, **sans nouveau paquet**. Seule exception possible : un plugin officiel de menu contextuel, non indispensable.
5. **Périmètre** : ces changements valent pour les pages, les actualités et les fiches produits, qui partagent le même éditeur. Les blocs de mise en page et les nouveaux widgets seraient aussi proposés dans les actualités et les fiches.
