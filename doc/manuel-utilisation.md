# Manuel d'utilisation du back office — site ACEP Burkina

*Pour les équipes d'ACEP Burkina : communication, relation client, ressources humaines, direction, équipe technique.*
*Version 1.17 — 23/12/2026.*

Ce manuel explique comment gérer le site au quotidien depuis le back office. Il ne demande aucune connaissance technique.
L'éditeur visuel des pages (blocs, réglages, publication) a son propre guide, plus détaillé : **`GUIDE_EDITEUR.md`**.
Les opérations réservées à l'équipe technique (serveur, sauvegardes, mise en ligne) sont dans **`doc/exploitation.md`**.

---

## Sommaire

1. Se connecter
2. Les rôles : qui voit quoi
3. L'écran d'accueil et les gestes communs
4. Site web : pages, actualités, médias, sections modèles, statistiques
5. Contenus : produits, conditions tarifaires, grilles des simulateurs, agences, FAQ, documents, partenaires
6. Apparence : menus et textes du site
7. Relation client : les demandes et les questions de l'assistant
8. Recrutement : offres d'emploi et candidatures
9. Réglages : paramètres du site, redirections
10. Administration : comptes, droits, sauvegardes, surveillance, journal, données personnelles
11. Le site en anglais
12. Bonnes pratiques
13. En cas de problème

---

## 1. Se connecter

- Adresse : **https://acep.bf/admin** (en préparation : l'adresse communiquée par l'équipe technique).
- **Premier accès** : vous recevez un e-mail « invitation » avec un lien pour choisir votre mot de passe. Le lien est valable **60 minutes**. S'il a expiré, cliquez sur **« Mot de passe oublié ? »** sur la page de connexion.
- **Mot de passe** : au moins 8 caractères ; mélangez majuscules, minuscules, chiffres, et n'utilisez pas le même que pour d'autres services. Ne le communiquez à personne, pas même à l'équipe technique (elle n'en a jamais besoin).
- **Mon profil** (en haut à droite, votre initiale) : changer son nom, son mot de passe, activer la double authentification.
- Après 5 essais manqués, la connexion est bloquée une minute.

### La double authentification

Elle protège votre compte même si votre mot de passe est volé : à chaque connexion, on vous demande en plus un code à 6 chiffres affiché par une application de votre téléphone (Google Authenticator, Microsoft Authenticator…).

1. Installez l'application sur votre téléphone.
2. Dans **Mon profil**, section « Authentification à deux facteurs (2FA) », cliquez sur **« Configurer »** (votre mot de passe actuel est demandé).
3. Scannez le code QR avec l'application, tapez le code affiché, cliquez sur **« Suivant »**.
4. **Notez les 8 codes de secours** sur papier et rangez-les en lieu sûr : ils servent si vous perdez votre téléphone (chaque code ne sert qu'une fois).
5. Cliquez sur **« Activer l'application d'authentification »**.

Pour certains rôles, elle est **obligatoire** : à la première connexion, le back office vous demande de la configurer avant tout.
**Téléphone perdu, plus de codes de secours ?** Demandez à un super administrateur ou à l'équipe technique : dans Administration › Utilisateurs, l'action **« Réinitialiser la double authentification »** vous permet de la configurer à nouveau.

---

## 2. Les rôles : qui voit quoi

Chaque compte reçoit un ou plusieurs rôles. Le menu n'affiche que les écrans permis.

| Rôle | Ce qu'il ouvre |
|---|---|
| **Super administrateur** | tout, y compris les comptes des super administrateurs |
| **Direction générale** | tous les contenus, les demandes, le recrutement, les statistiques, les redirections, le journal des opérations, les données personnelles |
| **Communication** | pages, actualités, médias, statistiques, sections modèles, menus, produits, conditions tarifaires, agences, FAQ, documents, partenaires, textes du site, questions posées à l'assistant |
| **Relation client (demandes)** | demandes de rappel, de crédit, d'ouverture de compte, contacts et signalements ; questions posées à l'assistant |
| **Ressources humaines** | offres d'emploi et candidatures |
| **Équipe technique** | paramètres du site, grilles des simulateurs, redirections, comptes, sauvegardes, surveillance du site, textes du site |

Les paramètres du site et les sauvegardes sont ouverts au super administrateur, à la direction générale et à l'équipe technique.
Le détail écran par écran se consulte dans **Administration › Rôles et droits** (lecture seule : pour changer ce qu'un rôle ouvre, demander à l'équipe technique).

---

## 3. L'écran d'accueil et les gestes communs

### Le tableau de bord

À l'ouverture, le tableau de bord résume ce qui vous concerne : dossiers à traiter (avec ceux en retard, selon le délai fixé dans Réglages › Paramètres du site › Suivi des demandes), offres qui ferment bientôt, contenus récents, raccourcis. Chacun ne voit que ce que son rôle permet.

- **Visiteurs ces 7 jours** : nombre de visiteurs du site sur les 7 derniers jours, comparé aux 7 jours d'avant, et pages vues (détail dans Site web › Statistiques).
- **Mes dossiers en cours** : les demandes et candidatures qui vous sont attribuées et pas encore terminées, les plus anciennes d'abord. Un dossier sans nouvelle depuis le délai de retard apparaît en orange. Les liens « Mes demandes » et « Mes candidatures » ouvrent les listes filtrées sur vos dossiers. Le bloc n'apparaît pas si aucun dossier en cours ne vous est attribué.

### La cloche (notifications)

En haut à droite, la cloche signale ce qui vous attend, sans donnée personnelle (seulement le numéro et la nature du dossier) :

- nouvelle demande → équipe Relation client ;
- nouvelle candidature → Ressources humaines ;
- dossier qui vous est attribué → vous ;
- échec d'une sauvegarde ou problème détecté par la surveillance du site → équipe technique et super administrateurs.

Le bouton **« Ouvrir le dossier »** mène directement à la fiche. La liste se met à jour toute seule chaque minute.

### Gestes communs à toutes les listes

- **Rechercher dans tout le back office** : champ « Rechercher » tout en haut de l'écran. Tapez un nom de page, d'actualité, de fiche, d'agence, un numéro de dossier… : les résultats s'affichent par écran ; un clic ouvre la fiche. Les majuscules et les accents ne comptent pas (« epargne » trouve « Épargne »).
- **Rechercher dans une liste** : champ en haut à droite de la liste (mêmes règles).
- **Filtrer** : icône entonnoir (état, agence, période…).
- **Trier** : cliquer sur le titre d'une colonne.
- **Colonnes** : icône à côté des filtres, pour afficher ou masquer une colonne.
- **Onglets** au-dessus des listes : Toutes / Publiées / Brouillons / Corbeille…
- **Ordre d'affichage** (produits, agences, FAQ, menus) : bouton de réorganisation, puis glisser-déposer.
- **Corbeille** : un élément mis à la corbeille disparaît du site mais peut être **restauré** pendant 30 jours, puis il est supprimé définitivement.
- **Exporter (Excel)** : sur les demandes, candidatures et redirections, télécharge la liste affichée (filtres compris) dans un fichier qui s'ouvre avec Excel. Pour les demandes et les candidatures, une fenêtre annonce d'abord le nombre de dossiers et rappelle que le fichier contient des **données personnelles** ; l'export est inscrit au journal des opérations.
- **Publier plusieurs éléments** (pages, actualités, fiches : cases à cocher, puis Publier) : les brouillons français **et** anglais partent en ligne, avec la même vérification que dans l'éditeur. Un élément à corriger (image sans description, texte d'exemple, lien vide) n'est pas publié ; un message dit lequel et pourquoi.
- **Suppression refusée** : une offre qui a reçu des candidatures, une agence citée par des demandes, ou des images utilisées sur le site (suppression de plusieurs à la fois) ne se suppriment pas. **Clôturez** ou **dépubliez** l'offre ou l'agence ; retirez l'image des pages indiquées.
- **Sur téléphone**, les listes de dossiers et le tableau de bord se lisent sans défiler de côté : touchez une ligne pour ouvrir le dossier.

### Publier, brouillon, programmer

- **Publiée / Publié** coché : visible sur le site. Décoché : brouillon, visible seulement au back office.
- Une **date de publication dans le futur** programme la mise en ligne : l'élément apparaîtra seul à cette date.

---

## 4. Site web

### Pages

**Site web › Pages** liste toutes les pages du site (accueil, Crédit, Épargne, Qui sommes-nous…).

- Au survol d'une ligne : **Modifier avec l'éditeur**, **Réglages** (titre, adresse, description pour les moteurs de recherche, date de mise en ligne), **Voir**, **Mettre à la corbeille**.
- **Ajouter** : nouvelle page, vide ou à partir d'un modèle.
- Mention « Modifications non publiées » : le brouillon contient des changements que le public ne voit pas encore.
- **Historique** : revenir à une version précédente (puis republier).

Toute la mise en forme se fait dans l'**éditeur visuel** : voir `GUIDE_EDITEUR.md`. À retenir :

- **Enregistrer** garde un brouillon ; **Publier** met en ligne.
- La publication est **refusée** tant qu'il reste une image sans description, un texte d'exemple ou un lien vide : les éléments à corriger sont entourés en rouge.
- Les blocs marqués **↻** (produits, agences, actualités, FAQ, formulaires, simulateurs, conditions tarifaires…) affichent des données gérées ailleurs : on les modifie dans leur écran, ou d'un double-clic sur le texte dans l'éditeur.

### Actualités

**Site web › Actualités**, comme les articles d'un blog.

1. **Ajouter** ouvre l'éditeur sur une actualité vide.
2. Écrire le titre, le chapô (introduction), le texte ; ajouter photos, galerie, vidéo.
3. Dans **Réglages** : catégorie, date de publication, **image mise en avant** (photo des cartes), résumé de la carte, **À la une**.
4. **Publier** (ou choisir une date future pour programmer).

### Médias

**Site web › Médias** : toutes les images du site.

- **Ajouter une image** : JPEG, PNG ou WebP ; le site crée lui-même des versions légères.
- **Texte alternatif** : décrivez ce que montre l'image en une phrase (« Une commerçante dans sa boutique de tissus à Ouagadougou »). Il est lu aux personnes aveugles et par Google. Obligatoire avant de publier une page qui l'utilise.
- Onglets **Utilisées / Non utilisées** : avant de supprimer une image, vérifiez qu'elle n'est utilisée nulle part (la fiche indique les pages qui l'utilisent).
- Onglet **Photos d'origine du site** : toutes les photos posées sur les pages (cartes, visages, rubriques de l'accueil, témoignages, photos d'équipe, fiches), avec leur description en français et en anglais. On peut les reprendre dans l'éditeur. La photo d'équipe de la section « Carrières » (pages Recrutements et Qui sommes-nous) apparaît « Non utilisée » parce qu'elle fait partie d'un bloc du site : ne la supprimez pas.
- Onglet **Pictogrammes du site** : les 27 petits dessins en couleur du site (marché, couture, épargne, téléphone…), avec leur nom en français. Ils servent dans l'éditeur (bloc « Pictogramme », bouton « Changer le pictogramme ») ; l'onglet **Photos d'origine du site** ne les montre plus.

### Sections modèles

**Site web › Pages › Sections modèles** (l'entrée apparaît sous « Pages » quand on ouvre les pages) : des morceaux de page enregistrés pour être réutilisés (un bandeau d'appel, un encadré « Ouvrir un compte »…).
Une section **partagée** se modifie une fois et change partout où elle est placée ; une **copie libre** devient indépendante une fois posée. Voir `GUIDE_EDITEUR.md`, chapitre 10.

### Statistiques

**Site web › Statistiques** : la fréquentation du site public. Choisissez la période en haut (7 derniers jours, 30 derniers jours, 3 derniers mois, 12 derniers mois).
- **Visiteurs** : personnes différentes, comptées jour par jour (une personne revenue trois jours compte trois fois) ; **Pages vues** : pages ouvertes ; **Demandes reçues** et **Questions à l'assistant** de la même période.
- **Fréquentation** : une barre par jour (par semaine sur 12 mois) ; passez la souris sur une barre pour lire les chiffres.
- **Pages les plus vues** (cliquez pour ouvrir la page), **D'où viennent les visiteurs** (Google, Facebook, WhatsApp, accès direct…), **Appareils** (téléphone, tablette, ordinateur), **Langue du site**.
- Pour suivre une campagne (publication Facebook, message WhatsApp, affiche avec un lien), ajoutez `?utm_source=nom` à l'adresse partagée, par exemple `https://acep.bf/credit?utm_source=campagne-tabaski` : la campagne apparaît dans « D'où viennent les visiteurs ».

Les chiffres sont comptés par le site lui-même, **sans cookie ni service extérieur** (aucun bandeau de cookies n'est nécessaire) et sans garder l'adresse des visiteurs. Ne sont pas comptés : les robots (moteurs de recherche, aperçus de liens), les pages en erreur et **vous-même quand vous êtes connecté au back office**. Les chiffres sont gardés 25 mois.

---

## 5. Contenus

### Produits et services

**Contenus › Produits et services** : les fiches crédit, épargne et services.

- Onglets de la fiche : **En-tête** (nom, sous-titre, photo), **Pour qui, pour quoi**, **Chiffres et conditions**, **Simulateur et rappel**, **Questions**, **Menus et référencement**.
- Le texte de présentation se modifie avec **« Modifier la fiche avec l'éditeur »**.
- L'ordre des fiches (glisser-déposer) est celui des menus Crédit, Épargne, Services.
- Une fiche dépubliée disparaît du site, des menus et des listes.

### Conditions tarifaires

**Contenus › Produits et services › Conditions tarifaires** (l'entrée apparaît sous « Produits et services » quand on ouvre les fiches) : les tarifs officiels (frais de dossier, frais de tenue de compte…) affichés dans les tableaux des fiches.

- **Date d'entrée en vigueur** : préparez un nouveau tarif à l'avance, il s'appliquera seul à cette date.
- **Fiches concernées** et **Où l'afficher** : choisissent les pages où apparaît chaque ligne.
- Ne saisissez que des tarifs **signés par ACEP**.
- **Frais du compte et des services** (tableaux « Gestion du compte », « Attestations », « Autres services (Mobile Money) ») : **pas affichés sur le site, à la demande d’ACEP** (lignes non publiées). Ils restent dans l’écran pour mémoire ; ne cochez pas « Publié » sans l’accord d’ACEP. Le PDF signé des conditions, qui les contient, n’est plus publié dans **Contenus › Documents**.

### Grilles des simulateurs

**Contenus › Produits et services › Grilles des simulateurs** (l'entrée apparaît sous « Produits et services » quand on ouvre les fiches ; pour l'équipe technique, qui ne voit pas les fiches, directement dans **Contenus**) : les taux utilisés par les simulateurs de crédit et d'épargne.

- Pour changer un taux, **Nouvelle version** avec une **date d'effet** : l'ancienne grille reste appliquée jusqu'à cette date.
- **Grille officielle (validée par ACEP)** : tant qu'elle n'est pas cochée, le site présente le résultat comme indicatif.
- Épargne : chaque formule a une **Durée minimale** et, si elle en a une, une **Durée maximale** (en mois, d'après les Conditions tarifaires : Sounoogo 6 à 12 mois, Pèlerinage 6 à 24, Éducation 9 au moins, Logement 36 au moins, Projet 6 au moins, DAT 3 au moins). Le simulateur n'en propose pas d'autres et les indique au visiteur.

### Agences

**Contenus › Agences** : nom, adresse ou quartier, ville, téléphone (vide = numéro général), position sur la carte.

- **Position vérifiée sur place** : à cocher seulement si les coordonnées GPS ont été relevées devant l'agence ; sinon le site indique que la position est approximative.
- Les chiffres « nombre d'agences » du site se calculent d'après les agences publiées.
- **Photo de l'agence** : à choisir dans **Médias** (déposez-la d'abord dans Médias si besoin). Elle s'affiche sur la fiche de l'agence, sous la carte de la page d'accueil. Prenez de préférence la façade, pour que les clients reconnaissent le bâtiment. Sans photo, la fiche s'affiche sans image : ne mettez pas une photo qui n'est pas celle de l'agence.

### FAQ

**Contenus › FAQ** : question, réponse, thème (filtres de la page FAQ), icône. Pour mettre un lien vers une page du site dans la réponse, écrivez le texte entre crochets puis l'adresse entre parenthèses : `[conditions tarifaires](/conditions-tarifaires)`.
**Affichée sur l'accueil** : la question apparaît aussi sur la page d'accueil. Ces questions servent aussi à l'assistant du site.

### Documents

**Contenus › Documents** : les PDF téléchargeables (conditions, dépliants, rapports).
Chaque document a un titre, une description, un fichier PDF ; la colonne **Téléchargements** compte les téléchargements. Ne changez pas l'adresse d'un document déjà diffusé (les liens envoyés ne marcheraient plus).

### Partenaires

**Contenus › Partenaires** : les logos des partenaires d'ACEP Burkina, affichés en bas de la page d'accueil et dans la page Qui sommes-nous (« Ils nous accompagnent »).
- **Créer** : nom du partenaire (lu par les lecteurs d'écran à la place du logo), logo (PNG, JPEG ou WebP, 2 Mo au plus, de préférence sur fond transparent et en haute définition), site du partenaire (facultatif, adresse en `https://` : le logo devient un lien).
- **Affiché sur l'accueil** : le logo apparaît dans la ligne de logos de l'accueil (7 logos au plus tiennent sur une ligne d'ordinateur). La page Qui sommes-nous affiche tous les partenaires publiés.
- **Publié** décoché : le logo disparaît des deux pages.
- L'ordre des logos se change en faisant glisser les lignes (bouton ⇅ en haut de la liste).
- Pour remplacer un logo : **Modifier**, puis **Remplacer le logo**.

Dans l'éditeur visuel, le bloc **« Logos des partenaires »** (famille Images) place cette liste dans n'importe quelle page.

---

## 6. Apparence : menus et textes du site

### Menus

**Apparence › Menus** : le menu de l'en-tête (ordinateur et téléphone) et les trois colonnes du pied de page.

- Chaque élément : une **page du site** (choisie dans la liste), un **lien** (adresse, e-mail `mailto:`, téléphone `tel:`) ou une **liste automatique des fiches** d'une rubrique (crédit, épargne, services : elle se met à jour seule).
- Un élément du menu principal peut avoir un **sous-menu** (liens avec une ligne de description et une icône).
- Glisser-déposer pour changer l'ordre, puis **Enregistrer le menu**.
- Version anglaise : sélecteur de langue en haut de la fiche ; vide = menu français traduit automatiquement.

### Textes du site

**Apparence › Textes du site** : les petits textes fixes (boutons, en-tête, pied de page, formulaires, messages). Recherchez le texte, modifiez la version française et/ou anglaise. **Rétablir l'origine** annule la modification.
Les mots précédés de deux-points (`:numero`, `:n`) doivent être gardés tels quels : le site les remplace par une valeur.

---

## 7. Relation client : les demandes et les questions de l'assistant

**Relation client › Demandes** reçoit tout ce que les visiteurs envoient depuis le site. Chaque dossier a un numéro :

| Type | Numéro | Étapes |
|---|---|---|
| Être rappelé | ACEP-… | Reçue → Appel du conseiller → Rendez-vous fixé → Clôturée |
| Demande de crédit | CRE-… | Reçue → En étude → Accord → Signature |
| Ouverture de compte | CPT-… | Reçue → En étude → Dossier validé → Compte ouvert |
| Message de contact | CT-… | Reçu → En traitement → Réponse envoyée → Clôturé |
| Signalement d'un problème | REC-… | Reçu → En traitement → Réponse apportée → Clôturé |

Un dossier peut aussi être **classé sans suite**.

### Traiter un dossier

1. Ouvrez la liste : les onglets séparent les types ; la pastille compte les dossiers **reçus**, pas encore pris en charge.
2. Filtre **Dossiers › Mes dossiers** pour ne voir que les vôtres, **Non attribués** pour ceux que personne n'a pris.
3. Ouvrez le dossier : réponses du formulaire en clair, pièces jointes, historique.
4. **Appeler** (sur téléphone ou avec un logiciel d'appel) ou **WhatsApp** (le message contient seulement le numéro du dossier).
5. **Prendre en charge** : vous devenez responsable du dossier ; s'il était à la première étape, il passe à la suivante et le client en est informé. **Attribuer** : désigne un autre conseiller (il est prévenu par la cloche ; seuls les comptes actifs sont proposés). Plusieurs dossiers à la fois : cases à cocher dans la liste, puis **Prendre en charge** (les dossiers déjà attribués à un collègue ne changent pas) ou **Attribuer à…**.
6. **Faire avancer** : choisir l'étape suivante, ajouter un commentaire, changer le responsable si besoin. Si **Visible du client** est coché, le client voit l'état et le commentaire en suivant sa demande sur le site (« Suivre ma demande », avec son numéro et son téléphone), et reçoit un e-mail s'il en a donné un. Décoché, **rien ne change pour le client** : il continue de voir l'état précédent (rappelé sur la fiche par « État vu par le client »). Pour lui annoncer plus tard un état gardé interne, refaites **Faire avancer** avec le même état, case cochée.
7. **Note interne** : remarque réservée au personnel, jamais montrée au client. Chaque note s'ajoute à l'**historique** du dossier avec la date et votre nom ; elle n'efface plus la précédente.

On ne modifie jamais les informations saisies par le client, et on ne supprime pas un dossier : il est supprimé automatiquement à la fin de sa durée de conservation (contacts : 12 mois ; rappels, crédits, comptes : 24 mois après le dernier échange). Les signalements sont conservés.

### Les rappels après une simulation

Quand un visiteur demande à être rappelé depuis un simulateur, le dossier garde le montant et la durée simulés : vous savez de quoi il parle avant d'appeler.

### Les questions de l'assistant

Sur le site, la bulle en bas à droite de chaque page est l'**assistant**. Le visiteur tape sa question ; l'assistant cherche la question la plus proche dans **Contenus › FAQ** (questions publiées seulement) et affiche sa réponse, avec des questions proches et « Cette réponse vous aide ? Oui / Non ». S'il ne trouve rien, il propose **Être rappelé**, WhatsApp et le formulaire de contact. Il ne répond jamais autre chose que la FAQ : pas d'intelligence artificielle, aucun service extérieur.

**Relation client › Questions de l'assistant** montre les questions posées, **sans le nom du visiteur** : les numéros de téléphone et adresses e-mail tapés sont retirés automatiquement. Elles sont gardées 12 mois.
- Onglet **À voir** (la pastille du menu les compte) : questions **sans réponse** ou dont la réponse a été jugée **pas utile**, pas encore traitées. Elles apparaissent aussi dans « À surveiller » au tableau de bord.
- **Ajouter à la FAQ** (rôles qui gèrent la FAQ) : la question du visiteur est reprise ; reformulez-la, écrivez la réponse, choisissez le thème. Publiée, elle est aussitôt proposée par l'assistant et affichée sur la page FAQ.
- **Traitée** : la question quitte l'onglet À voir (par exemple une question hors sujet). Plusieurs à la fois : cases à cocher, puis **Marquer comme traitées**.
- Une question souvent posée mais mal comprise : ajoutez ses mots à la question de la FAQ concernée (Contenus › FAQ) ; l'assistant compare les mots de la question et de la réponse.

---

## 8. Recrutement

### Offres d'emploi

**Recrutement › Offres d'emploi** : intitulé du poste, lieu, type de contrat, nombre de postes, date limite, description détaillée et profil recherché.

- L'offre **se ferme seule** le lendemain de la date limite ; on peut aussi la marquer **Clôturée** à la main.
- Une offre sans description détaillée apparaît dans la liste de la page Recrutement mais n'a pas de page à elle.

### Candidatures

**Recrutement › Candidatures** : les candidatures reçues (CV obligatoire, lettre facultative), sur une offre ou spontanées.

- Filtres par poste, par état, **Mes dossiers / Non attribués**.
- **Mettre à jour** : état (Reçue, Présélectionnée, Entretien, Retenue, Non retenue), responsable, et une note interne qui **s'ajoute** aux précédentes avec la date et votre nom.
- Les candidatures sont supprimées automatiquement 24 mois après le dépôt.

---

## 9. Réglages

### Paramètres du site

Onglets :

- **Coordonnées** : téléphone, WhatsApp, adresse du siège, et les **adresses e-mail des services** qui reçoivent les alertes (contact, service clients, demandes, réclamations, recrutement, équipe technique).
- **Horaires** : jours et heures d'ouverture (format 07:30), samedi.
- **Réseaux et application** : pages Facebook et LinkedIn (vide = icône masquée), liens de l'application ACEPBF Mobile.
- **Chiffres clés** : année de création, milliards décaissés, entreprises financées…
- **Suivi des demandes** : délai (1 à 30 jours, 2 par défaut) au-delà duquel une demande restée « Reçue » est signalée en retard au tableau de bord.
- **Couleurs** et **Tailles des textes** : apparence générale du site ; une couleur trop peu lisible est refusée. Boutons « Rétablir les couleurs d'ACEP » / « Rétablir les tailles d'ACEP ».

**Envoyer un e-mail d'essai** (en haut) : vérifie que le site sait envoyer des e-mails.

### Redirections

**Réglages › Redirections** : quand une adresse change (ou pour les adresses de l'ancien site acep-bf.com), une redirection envoie le visiteur vers la nouvelle page au lieu d'une page d'erreur. **Ancienne adresse → Nouvelle adresse**, type (définitive en général). La colonne **Visites** montre si elle sert encore.

---

## 10. Administration

Comptes, droits, sauvegardes, journal et données personnelles : les écrans de l'administration du back office, séparés des réglages du site.

### Utilisateurs

**Administration › Utilisateurs** (super administrateur, équipe technique).

- **Nouvel utilisateur** : nom, e-mail, rôles. La personne reçoit l'e-mail d'invitation ; personne ne connaît son mot de passe.
- **Envoyer le lien de mot de passe** : renvoie un lien si l'invitation a expiré.
- Quelqu'un quitte ACEP : **décochez « Compte actif »**. On ne supprime pas un compte qui a déjà servi (il reste l'auteur de ses actions dans l'historique).
- Seul un super administrateur peut donner les rôles **Super administrateur, Direction générale, Relation client et Ressources humaines** : les trois derniers ouvrent des données personnelles de clients ou de candidats. Pour ces comptes, l'équipe technique peut corriger le nom, désactiver le compte et renvoyer le lien de mot de passe, mais pas changer l'adresse e-mail ni les rôles.
- Quand l'adresse e-mail d'un compte change, l'ancienne adresse reçoit un message d'avertissement.
- Désactiver un compte ferme aussitôt ses sessions ouvertes, sur tous ses appareils.

### Rôles et droits

**Administration › Rôles et droits** (super administrateur, direction, équipe technique) : chaque rôle, ce qu'il ouvre et le nombre de comptes actifs, puis un tableau écran par écran (« Modifier », « Consulter », — pas d'accès). Rien ne s'y modifie : on donne des rôles aux personnes dans **Utilisateurs**.

### Sauvegardes

**Administration › Sauvegardes** : chaque nuit, une copie chiffrée de la base et des fichiers est faite ; chaque dimanche, le site vérifie qu'elle se restaure. L'écran montre les archives et le résultat du dernier test ; **Sauvegarder maintenant** et **Tester la restauration** à la demande. En cas d'échec, l'équipe technique est prévenue.

### Surveillance

**Administration › Surveillance** (super administrateur, direction, équipe technique) : toutes les 5 minutes, le site vérifie lui-même qu'il fonctionne (base de données, espace disque, fichiers, tâches automatiques, sauvegardes ; en ligne : page d'accueil, certificat HTTPS, configuration).

- Chaque contrôle est **OK**, **Attention** (à surveiller) ou **Échec** (à corriger), avec une explication en français. « Production seulement » : contrôle fait uniquement sur le site en ligne.
- **Relancer les contrôles** : refait les contrôles tout de suite (après une correction, par exemple).
- En cas d'échec, l'équipe technique reçoit un e-mail (une fois par heure au plus) et une notification dans la cloche ; le tableau de bord l'affiche aussi dans « À surveiller ».
- Que faire : prévenir l'équipe technique si elle ne l'est pas déjà ; rien ne se répare depuis cet écran.

### Journal des opérations

**Administration › Journal des opérations** (super administrateur, direction) : qui a modifié quoi et quand (contenus, dossiers, paramètres, comptes). **Détail** montre l'avant et l'après de chaque champ. Lecture seule ; exportable.

### Données personnelles

**Administration › Données personnelles** (super administrateur, direction) : répondre à une personne qui demande ce que le site sait d'elle, ou demande l'effacement de ses données.

1. **Vérifiez d'abord son identité** (pièce d'identité, rappel au numéro connu).
2. Saisissez son e-mail et/ou son téléphone, **Rechercher** : tous ses dossiers (demandes, candidatures, signalements) s'affichent.
3. **Exporter les données (JSON)** : un fichier à lui remettre (droit d'accès).
4. **Effacer les données** : supprime définitivement ses demandes, contacts et candidatures, avec les pièces jointes. **Les signalements sont conservés** (durée fixée par la réglementation).
5. Répondez dans le mois qui suit la demande.

Chaque export ou effacement est noté dans le journal des opérations (sans le nom de la personne).

---

## 11. Le site en anglais

Le site existe en français et en anglais (adresses commençant par `/en`).

Tous les contenus ont une version anglaise : les 15 pages de l'éditeur, les fiches produits, les actualités, la FAQ, les agences, les offres d'emploi, les documents et les conditions tarifaires. Elle a été préparée par GENYX et **doit être relue par ACEP**.

- **Pages, fiches et actualités** : dans l'éditeur, les boutons **FR / EN** de la barre du haut changent la version modifiée. La version anglaise a son propre brouillon, son historique et son bouton **Publier** : publier le français ne change pas l'anglais, et inversement. « Voir » ouvre la page dans la langue modifiée.
- **Autres écrans** (FAQ, agences, offres, documents, conditions tarifaires, réglages d'une fiche) : le sélecteur de langue en haut du formulaire permet de saisir la version anglaise.
- Un contenu sans version anglaise s'affiche en français sur le site anglais, avec la phrase « This page is not yet available in English ».
- **Quand vous modifiez un texte français, mettez aussi à jour sa version anglaise** : elle ne suit pas d'elle-même.

---

## 12. Bonnes pratiques

- **Relire avant de publier**, de préférence à deux pour les tarifs, les taux et les textes réglementaires.
- **Jamais de note de travail visible** sur le site (« à compléter », « [à confirmer] »…) : gardez-les pour vous.
- **Images** : photos réelles d'ACEP, texte alternatif descriptif, pas de capture d'écran floue.
- **Données personnelles** : ne copiez pas les dossiers des clients dans des e-mails ou des fichiers personnels ; utilisez l'export du back office seulement si nécessaire et supprimez le fichier ensuite.
- **Comptes** : un compte par personne, jamais de compte partagé ; désactiver le compte le jour du départ d'un agent.
- **Déconnectez-vous** sur un ordinateur partagé (menu de votre initiale › Se déconnecter).

---

## 13. En cas de problème

| Situation | Que faire |
|---|---|
| Mot de passe oublié | « Mot de passe oublié ? » sur la page de connexion |
| Lien d'invitation expiré | Demander « Envoyer le lien de mot de passe » à un administrateur |
| Téléphone de double authentification perdu | Utiliser un code de secours, sinon demander « Réinitialiser la double authentification » |
| Un écran n'apparaît pas dans le menu | Votre rôle ne l'ouvre pas : demander à un administrateur |
| « Publier » refusé dans l'éditeur | Corriger les éléments entourés en rouge (image sans description, texte d'exemple, lien vide) |
| Une modification n'apparaît pas sur le site | Vérifier qu'elle est publiée (pas seulement enregistrée) et que la date de publication est passée ; recharger la page |
| Élément supprimé par erreur | Onglet **Corbeille** de la liste, **Restaurer** (30 jours) |
| Page modifiée par erreur | **Historique** dans l'éditeur, revenir à une version précédente, republier |
| Les clients ne reçoivent pas d'e-mail | Réglages › Paramètres du site › « Envoyer un e-mail d'essai », puis prévenir l'équipe technique |

---

## Historique des versions

| Version | Date | Modifications |
|---|---|---|
| 1.17 | 23/12/2026 | Médias : les photos posées sur les pages (accueil, Crédit, équipes, témoignages…) sont toutes dans l'onglet « Photos d'origine du site », avec leur description. |
| 1.16 | 23/12/2026 | Agences : champ « Photo de l'agence » (fiche de l'accueil sans image tant qu'aucune photo n'est choisie). |
| 1.15 | 22/12/2026 | Tableau de bord : carte « Visiteurs ces 7 jours » (à la place de « Contenus en ligne »), bloc « Mes dossiers en cours », dernières demandes plus compactes. Médias : onglet « Pictogrammes du site ». Éditeur : icônes et pictogrammes choisis dans une grille d'aperçus avec nom en français et recherche ; une photo changée peut être remplacée partout où elle figure dans la page (voir `GUIDE_EDITEUR.md`). |
| 1.14 | 21/12/2026 | Grilles des simulateurs : durée minimale et maximale de chaque formule d'épargne. Demandes : le formulaire « Écrivez-nous » demande l'adresse e-mail (facultative) ; une demande de crédit envoyée par le site arrive après trois étapes (projet, activité, coordonnées), sans changement dans la fiche. |
| 1.13 | 21/12/2026 | Demandes : « Prendre en charge » et « Attribuer à… » (un ou plusieurs dossiers), notes internes datées et signées qui s'ajoutent ; exports annoncés et inscrits au journal ; listes lisibles sur téléphone ; publication en lot vérifiée, dans les deux langues ; suppressions refusées quand un élément est utilisé ; éditeur : collage depuis Word nettoyé, historique avec titre et image. |
| 1.12 | 21/12/2026 | Corrections de l'audit : le client ne voit plus un état gardé interne (« État vu par le client » sur la fiche d'une demande) ; rôles ouvrant des données personnelles réservés au super administrateur ; désactivation qui ferme les sessions ; recherche d'un téléphone avec ou sans espaces ; alerte avant de quitter un formulaire modifié ; photos de la médiathèque retrouvées par leur nom ; page « Accès refusé ». |
| 1.11 | 18/12/2026 | Le site en anglais : version anglaise de tous les contenus ; boutons FR / EN dans l’éditeur des pages, des fiches et des actualités. |
| 1.10 | 18/12/2026 | Conditions tarifaires : frais du compte et des services non affichés sur le site (demande d’ACEP) ; fiche Crédit Flash. |
| 1.9 | 14/12/2026 | Site web › Statistiques : fréquentation du site (visiteurs, pages vues, provenance, appareils), sans cookie. |
| 1.8 | 14/12/2026 | Assistant du site branché sur la FAQ : Relation client › Questions de l'assistant (questions sans réponse, avis des visiteurs, « Ajouter à la FAQ »). |
| 1.7 | 14/12/2026 | Contenus › Partenaires : logos de l'accueil et de Qui sommes-nous gérés au back office (ajout, logo, lien, ordre, affichage sur l'accueil). |
| 1.6 | 14/12/2026 | Administration › Surveillance : contrôles automatiques du site toutes les 5 minutes, alertes par e-mail, dans la cloche et au tableau de bord. |
| 1.5 | 14/12/2026 | Menu rangé : « Réglages » (paramètres du site, redirections) séparé du nouveau groupe « Administration » (utilisateurs, rôles et droits, sauvegardes, journal, données personnelles) ; « Textes du site » sous Apparence ; « Grilles des simulateurs » sous Produits et services. |
| 1.4 | 14/12/2026 | Réglages › Rôles et droits (lecture seule) remplace l'écran « Rôles ». |
| 1.3 | 14/12/2026 | Paramètres du site : onglet « Suivi des demandes » (délai avant qu'une demande soit signalée en retard). |
| 1.2 | 14/12/2026 | Menu : « Sections modèles » rangé sous « Pages », « Conditions tarifaires » sous « Produits et services ». |
| 1.1 | 14/12/2026 | Recherche dans tout le back office (pages, actualités, fiches, agences, dossiers), sans tenir compte des majuscules ni des accents. |
| 1.0 | 14/12/2026 | Première version : connexion et double authentification, rôles, gestes communs, tous les écrans du back office. |
