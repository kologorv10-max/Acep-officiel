<?php

namespace App\Support;

use App\Models\Produit;
use App\Models\QuestionFaq;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\ViewErrorBag;
use Throwable;

/**
 * Blocs reliés aux données dans les pages de l'éditeur visuel (produits, agences, actualités, FAQ…), comme les
 * widgets dynamiques d'Elementor. La page enregistre seulement un repère, <div data-acep-bloc="produits"
 * data-rubrique="credit"></div> ; à l'affichage, le repère est remplacé par la liste à jour (partiel
 * resources/views/partials/blocs/{type}). Une fiche ajoutée au back office apparaît donc d'elle-même dans la page.
 *
 * Ajouter un bloc : une entrée dans definitions() et un partiel partials/blocs/{type} ; rien côté JavaScript
 * (sauf, au besoin, sa famille dans FAMILLE de resources/js/editeur-pages/dynamiques.js).
 */
class BlocsDynamiques
{
    /**
     * Blocs proposés dans l'éditeur : type => libellé, aide, titre de la section posée avec le bloc, écran du back
     * office qui en gère le contenu, options (nom => [libellé, [valeur => libellé]]). La première valeur de chaque
     * option est celle par défaut ; seules ces valeurs sont acceptées à l'affichage.
     *
     * @return array<string, array{libelle: string, aide: string, titre: string, ecran: string, options: array<string, array{0: string, 1: array<string, string>}>}>
     */
    /**
     * Définitions pour l'éditeur : choix des options en liste ordonnée de paires [valeur, libellé]. Un objet JSON perdrait
     * l'ordre (JavaScript range d'abord les clés numériques : « 1 » passait avant « aucun » et devenait la valeur par défaut).
     */
    public static function pourEditeur(): array
    {
        return array_map(function (array $definition) {
            foreach ($definition['options'] ?? [] as $nom => [$libelle, $choix]) {
                $definition['options'][$nom] = [$libelle, $choix === null ? null : array_map(fn ($valeur, $texte) => [(string) $valeur, $texte], array_keys($choix), $choix)];
            }

            return $definition;
        }, self::definitions());
    }

    public static function definitions(): array
    {
        return [
            'produits' => [
                'libelle' => 'Produits et services', 'titre' => 'Nos produits et services', 'ecran' => 'Contenus › Produits et services',
                'aide' => 'Cartes des fiches publiées, dans l’ordre de l’écran Produits et services.',
                'options' => ['rubrique' => ['Rubrique', ['' => 'Toutes'] + collect(Produit::RUBRIQUES)->map(fn ($r) => $r[0])->all()]],
            ],
            'agences' => [
                'libelle' => 'Liste des agences', 'titre' => 'Nos agences', 'ecran' => 'Contenus › Agences',
                'aide' => 'Agences publiées : adresse, horaires, téléphone, itinéraire.',
                'options' => ['ville' => ['Ville', ['' => 'Toutes les villes'] + self::villes()]],
            ],
            'actualites' => [
                'libelle' => 'Dernières actualités', 'titre' => 'Actualités', 'ecran' => 'Site web › Actualités',
                'aide' => 'Les actualités publiées les plus récentes.',
                'options' => ['nombre' => ['Nombre', ['3' => '3 actualités', '6' => '6 actualités']]],
            ],
            'faq' => [
                'libelle' => 'Questions fréquentes', 'titre' => 'Questions fréquentes', 'ecran' => 'Contenus › FAQ',
                'aide' => 'Questions publiées de la FAQ, en accordéon.',
                'options' => [
                    'theme' => ['Thème', ['' => 'Tous les thèmes'] + QuestionFaq::THEMES],
                    'nombre' => ['Nombre', ['5' => '5 questions', '10' => '10 questions', 'tout' => 'Toutes']],
                ],
            ],
            'documents' => [
                'libelle' => 'Documents à télécharger', 'titre' => 'Documents à télécharger', 'ecran' => 'Contenus › Documents',
                'aide' => 'Documents publiés (PDF), avec leur taille ; téléchargements comptés.',
                'options' => ['titres' => ['Titres des documents', ['h3' => 'Sous le titre de la section', 'h2' => 'Directement sous le bandeau']]],
            ],
            // Conditions tarifaires (13/12/2026) : tableaux de l'écran Conditions tarifaires, saisis une fois, affichés dans chaque
            // rubrique, sur les fiches concernées et en entier sur /conditions-tarifaires (partials/blocs/conditions-tarifaires)
            'conditions-tarifaires' => [
                'libelle' => 'Conditions tarifaires', 'titre' => '', 'ecran' => 'Contenus › Conditions tarifaires', 'section' => true,
                'aide' => 'Tableaux des tarifs officiels (taux, frais, minimums) d’une rubrique ou d’une fiche, à jour partout quand on les modifie.',
                'options' => [
                    'presentation' => ['Présentation', ['section' => 'Une rubrique ou une fiche', 'complete' => 'Toutes les conditions, avec le sommaire']],
                    'rubrique' => ['Rubrique', collect(\App\Models\ConditionTarifaire::RUBRIQUES)->map(fn ($r) => $r[0])->all()],
                    'produit' => ['Seulement les conditions de la fiche', ['' => 'Toute la rubrique'] + self::produits()],
                    'titre' => ['Titre', ['aucun' => 'Sur-titre « Tarifs » et titre', '1' => 'Numéroté 1', '2' => 'Numéroté 2', '3' => 'Numéroté 3', '4' => 'Numéroté 4', '5' => 'Numéroté 5', '6' => 'Numéroté 6', '7' => 'Numéroté 7', '8' => 'Numéroté 8', '9' => 'Numéroté 9']],
                    'fond' => ['Fond', ['blanc' => 'Blanc', 'vert' => 'Vert d’eau']],
                ],
            ],
            // Vidéo YouTube ou Vimeo : élément (pas une section) posé où l'on veut ; option libre (adresse). Rien n'est
            // chargé depuis YouTube ou Vimeo avant le clic sur « Lire la vidéo » (partials/blocs/video, site.js).
            'video' => [
                'libelle' => 'Vidéo (YouTube ou Vimeo)', 'titre' => '', 'ecran' => 'réglage « Adresse de la vidéo » du bloc',
                'element' => true, 'famille' => 'images',
                'vide' => 'Collez l’adresse d’une vidéo YouTube ou Vimeo dans l’onglet Contenu (réglage « Adresse de la vidéo »).',
                'options' => ['adresse' => ['Adresse de la vidéo (YouTube ou Vimeo)', null], 'titre' => ['Titre de la vidéo (lu par les lecteurs d’écran)', null]],
                'aide' => 'Collez l’adresse d’une vidéo YouTube ou Vimeo. Elle ne se charge qu’au clic du visiteur sur « Lire la vidéo ».',
            ],
            // Partenaires (14/12/2026) : logos de Contenus › Partenaires ; élément posé sous un titre (accueil : bandeau des
            // partenaires « Affiché sur l'accueil » ; Qui sommes-nous : cartes de tous les partenaires)
            'partenaires' => [
                'libelle' => 'Logos des partenaires', 'titre' => '', 'ecran' => 'Contenus › Partenaires',
                'element' => true, 'famille' => 'images',
                'aide' => 'Logos des partenaires publiés, dans l’ordre de l’écran Partenaires.',
                'options' => [
                    'presentation' => ['Présentation', ['bandeau' => 'Ligne de logos', 'cartes' => 'Cartes blanches']],
                    'selection' => ['Partenaires', ['tous' => 'Tous les partenaires publiés', 'accueil' => 'Seulement ceux « Affiché sur l’accueil »']],
                ],
            ],
            // Réseaux sociaux : élément posé où l'on veut (pied d'une section, colonne) ; adresses des Réglages, un réseau sans
            // adresse n'est pas affiché (partials/blocs/reseaux).
            'reseaux' => [
                'libelle' => 'Réseaux sociaux', 'titre' => '', 'ecran' => 'Réglages › Paramètres du site › Réseaux sociaux',
                'element' => true,
                'aide' => 'Liens Facebook, LinkedIn et WhatsApp des Réglages ; un réseau sans adresse n’est pas affiché.',
                'options' => ['style' => ['Présentation', ['icones' => 'Icônes rondes', 'noms' => 'Icônes et noms']]],
            ],
            // Partage de la page (P3) : liens simples vers Facebook, LinkedIn, WhatsApp, e-mail, et « Copier le lien » ; aucun
            // script ni traceur de ces réseaux (partials/blocs/partage, site.js initPartage)
            'partage' => [
                'libelle' => 'Partager la page', 'titre' => '', 'ecran' => 'adresse de la page (automatique)',
                'element' => true, 'famille' => 'textes',
                'aide' => 'Boutons de partage de la page sur Facebook, LinkedIn, WhatsApp, par e-mail, et « Copier le lien ». Aucun script des réseaux n’est chargé.',
                'options' => ['style' => ['Présentation', ['icones' => 'Icônes rondes', 'noms' => 'Icônes et noms']]],
            ],
            // Fil d'Ariane (P3) : Accueil › rubrique › page, d'après l'adresse et le titre de la page (partials/blocs/fil-ariane)
            'fil-ariane' => [
                'libelle' => 'Fil d’Ariane', 'titre' => '', 'ecran' => 'titre de la page (Réglages ⚙)',
                'element' => true, 'famille' => 'textes',
                'aide' => 'Accueil › rubrique › titre de la page, mis à jour tout seul. Sur un fond foncé (bandeau), choisissez « Texte clair ».',
                'options' => ['couleur' => ['Couleur du texte', ['sombre' => 'Texte foncé (fond clair)', 'clair' => 'Texte clair (fond foncé)']]],
            ],
            'chiffres' => [
                'libelle' => 'Chiffres clés', 'titre' => 'ACEP Burkina en chiffres', 'ecran' => 'Réglages › Paramètres du site › Chiffres clés',
                'aide' => 'Année de création, montants décaissés, entreprises financées, agences, expérience du Groupe.', 'options' => [],
            ],
            'coordonnees' => [
                'libelle' => 'Coordonnées', 'titre' => 'Nous contacter', 'ecran' => 'Réglages › Paramètres du site › Coordonnées',
                'aide' => 'Téléphone, WhatsApp, e-mail, siège et horaires.', 'options' => [],
            ],
            'offres' => [
                'libelle' => 'Offres d’emploi', 'titre' => 'Offres d’emploi', 'ecran' => 'Recrutement › Offres d’emploi', 'section' => true,
                'aide' => 'Section complète : offres ouvertes en accordéon, puis les derniers recrutements clôturés. Titre numéroté : comme les pages Crédit et Qui sommes-nous (numéro pair : fond vert d’eau, impair : fond blanc).', 'options' => ['numero' => ['Titre numéroté', ['aucun' => 'Sur-titre et titre', '1' => '1', '2' => '2', '3' => '3', '4' => '4', '5' => '5', '6' => '6', '7' => '7', '8' => '8', '9' => '9']]],
            ],
            // Simulateurs, carte et formulaires : sections complètes, interactives sur le site (scripts de la maquette)
            'simulateur-rapide' => [
                'libelle' => 'Simulateur rapide (crédit)', 'titre' => '', 'ecran' => 'Produits et services › Grilles des simulateurs',
                'section' => true, 'famille' => 'outils', 'interactif' => true,
                'options' => ['presentation' => ['Présentation', ['section' => 'Section dans la page', 'fenetre' => 'Fenêtre ouverte par les boutons « Simuler mon crédit »']]],
                'aide' => 'Simulateur « J’emprunte … sur … » : mensualité estimée au taux de la grille en vigueur, non contractuelle. En fenêtre (accueil), il s’ouvre par les liens vers #simulateur de la page.',
            ],
            'simulateur-credit' => [
                'libelle' => 'Simulateur de crédit', 'titre' => '', 'ecran' => 'Produits et services › Grilles des simulateurs',
                'section' => true, 'famille' => 'outils', 'interactif' => true, 'options' => [],
                'aide' => 'Simulateur de la page Crédit : montant, durée, activité, mensualité et tableau d’amortissement.',
            ],
            'simulateur-epargne' => [
                'libelle' => 'Simulateur d’épargne', 'titre' => '', 'ecran' => 'Produits et services › Grilles des simulateurs',
                'section' => true, 'famille' => 'outils', 'interactif' => true,
                'options' => ['titre' => ['Titre', ['surtitre' => 'Sur-titre « Simulateur » et titre', 'numero' => 'Titre numéroté (3), comme la page Crédit']]],
                'aide' => 'Simulateur de la page Épargne : dépôt, versements, durée, intérêts aux taux de la grille d’épargne en vigueur.',
            ],
            'carte-agences' => [
                'libelle' => 'Carte des agences', 'titre' => '', 'ecran' => 'Contenus › Agences',
                'section' => true, 'famille' => 'outils', 'interactif' => true,
                'options' => [
                    'presentation' => ['Présentation', ['liste' => 'Liste filtrable et carte', 'villes' => 'Villes en accordéon, carte et fiches (accueil)']],
                    'titre' => ['Titre (liste)', ['surtitre' => 'Sur-titre « Nos agences », titre et villes', 'numero' => 'Titre numéroté (1), villes dans le bandeau de la page']],
                ],
                'aide' => 'Carte, liste filtrable par ville et « Agence la plus proche ». Une seule par page. Titre numéroté : les villes s’affichent dans le bandeau de la page (zone data-ag-villes-bandeau).',
            ],
            'faq-complete' => [
                'libelle' => 'FAQ complète (recherche et thèmes)', 'titre' => '', 'ecran' => 'Contenus › FAQ',
                'section' => true, 'famille' => 'outils', 'interactif' => true, 'options' => [],
                'aide' => 'Toutes les questions publiées, avec la recherche et le filtre par thème de la page FAQ.',
            ],
            'actualites-liste' => [
                'libelle' => 'Liste des actualités (filtres et pages)', 'titre' => '', 'ecran' => 'Site web › Actualités',
                'section' => true, 'famille' => 'outils', 'interactif' => true,
                'options' => ['titre' => ['Titre', ['simple' => 'Titre simple', 'numero' => 'Catégories en pastilles sous le bandeau et titres numérotés, comme la page Crédit']]],
                'aide' => 'Liste complète de la page Actualités : « À la une », filtre par catégorie, pages de 12.',
            ],
            'demande' => [
                'libelle' => 'Demande de crédit et ouverture de compte', 'titre' => '', 'ecran' => 'Contenus › Agences (liste des agences)',
                'section' => true, 'famille' => 'outils', 'interactif' => true,
                'options' => ['titre' => ['Titres', ['simple' => 'Sans titre de section (fond crème)', 'numero' => 'Titres numérotés « 1 Faire ma demande », « 2 Suivre ma demande », comme la page Crédit']]],
                'aide' => 'Formulaires de la page Demande (onglets Crédit / Compte) et suivi d’un dossier.',
            ],
            'formulaire-contact' => [
                'libelle' => 'Formulaire de contact', 'titre' => '', 'ecran' => 'Réglages › Paramètres du site › Coordonnées',
                'section' => true, 'famille' => 'outils', 'interactif' => true, 'options' => ['numero' => ['Titre numéroté', ['aucun' => 'Sur-titre et titre', '1' => '1', '2' => '2', '3' => '3', '4' => '4', '5' => '5', '6' => '6', '7' => '7', '8' => '8', '9' => '9']]],
                'aide' => 'Coordonnées et formulaire « Écrivez-nous ». Titre numéroté : comme la page Crédit (numéro pair : fond vert d’eau, impair : fond blanc).',
            ],
            'formulaire-signaler' => [
                'libelle' => 'Formulaire « Signaler un problème »', 'titre' => '', 'ecran' => 'Réglages › Paramètres du site › Coordonnées',
                'section' => true, 'famille' => 'outils', 'interactif' => true, 'options' => ['numero' => ['Titre numéroté', ['aucun' => 'Sur-titre et titre', '1' => '1', '2' => '2', '3' => '3', '4' => '4', '5' => '5', '6' => '6', '7' => '7', '8' => '8', '9' => '9']]],
                'aide' => 'Formulaire de réclamation des pages Services et Contact. Titre numéroté : comme la page Crédit (numéro pair : fond vert d’eau, impair : fond blanc).',
            ],
            'formulaire-candidature' => [
                'libelle' => 'Formulaire de candidature', 'titre' => '', 'ecran' => 'Recrutement › Offres d’emploi',
                'section' => true, 'famille' => 'outils', 'interactif' => true, 'options' => ['numero' => ['Titre numéroté', ['aucun' => 'Sur-titre et titre', '1' => '1', '2' => '2', '3' => '3', '4' => '4', '5' => '5', '6' => '6', '7' => '7', '8' => '8', '9' => '9']]],
                'aide' => 'Candidature en ligne (offre choisie ou candidature spontanée, CV).',
            ],
            // Fiches produits (étape 4d) : simulateur réglé dans la fiche choisie, formulaire « Être rappelé »
            'simulateur-fiche' => [
                'libelle' => 'Simulateur d’une fiche produit', 'titre' => '', 'ecran' => 'Contenus › Produits et services (onglet « Simulateur et rappel »)',
                'section' => true, 'famille' => 'outils', 'interactif' => true,
                'options' => ['produit' => ['Fiche', self::produits()]],
                'aide' => 'Simulateur de crédit ou d’épargne réglé dans la fiche choisie (montant de départ, formule, activité).',
            ],
            'rappel' => [
                'libelle' => 'Formulaire « Être rappelé »', 'titre' => '', 'ecran' => 'Réglages › Paramètres du site › Coordonnées',
                'section' => true, 'famille' => 'outils', 'interactif' => true, 'options' => [],
                'aide' => 'Formulaire « Laissez votre numéro, on vous rappelle » du bas des fiches produits.',
            ],
            // Posés seulement par la reprise d'une page du code (absents du panneau des blocs)
            'simulateur-express' => [
                'libelle' => 'Simulateur express', 'titre' => '', 'ecran' => 'Produits et services › Grilles des simulateurs',
                'masque' => true, 'interactif' => true, 'section' => true, 'options' => [], 'aide' => 'Carte du simulateur dans le bandeau de l’accueil.',
            ],
            'faq-accueil' => [
                'libelle' => 'Questions de l’accueil', 'titre' => '', 'ecran' => 'Contenus › FAQ (case « Accueil »)',
                'masque' => true, 'section' => true, 'options' => [], 'aide' => 'Questions de la FAQ choisies pour l’accueil.',
            ],
            // Section partagée (P3) : posée par les blocs « Mes sections modèles » (modeles.js), jamais depuis cette liste
            'section' => [
                'libelle' => 'Section partagée', 'titre' => '', 'ecran' => 'Site web › Sections modèles',
                'masque' => true, 'section' => true, 'options' => ['section' => ['Section partagée', null]],
                'aide' => 'Section modifiée une fois pour toutes les pages qui l’utilisent.',
                'vide' => 'Cette section partagée n’existe plus : retirez ce bloc.',
            ],
        ];
    }

    /** Repère d'un bloc, tel que l'éditeur l'enregistre. */
    public static function repere(string $type, array $options = []): string
    {
        $attributs = collect($options)->map(fn ($v, $nom) => ' data-'.$nom.'="'.e((string) $v).'"')->implode('');

        return '<div data-acep-bloc="'.e($type).'"'.$attributs.'></div>';
    }

    /** @bloc('type', [options]) des gabarits : le bloc rendu, ou son repère pendant la reprise dans l'éditeur. */
    public static function directive(string $type, array $options = []): string
    {
        abort_unless(array_key_exists($type, self::definitions()), 500, "Bloc inconnu : {$type}");

        return PagesRemplacables::enReprise() ? self::repere($type, $options) : self::rendre($type, $options);
    }

    /** Une page qui contient la carte des agences a besoin de Leaflet. */
    public static function aBesoinDeLeaflet(string $html): bool
    {
        return str_contains($html, 'data-acep-bloc="carte-agences"');
    }

    /** Remplace les repères de blocs d'un HTML de page par leur contenu à jour. */
    public static function remplacer(string $html): string
    {
        if (! str_contains($html, 'data-acep-bloc')) {
            return $html;
        }

        return (string) preg_replace_callback('/<div\b([^>]*\bdata-acep-bloc="([a-z-]+)"[^>]*)>\s*<\/div>/', function (array $m) {
            preg_match_all('/\bdata-([a-z]+)="([^"]*)"/', $m[1], $attributs, PREG_SET_ORDER);
            $options = collect($attributs)->mapWithKeys(fn ($a) => [$a[1] => html_entity_decode($a[2], ENT_QUOTES | ENT_HTML5)])->except('acep')->all();
            $contenu = self::rendre($m[2], $options);

            // Éléments du bloc stylés dans l'éditeur (règles « #id > section > … » du CSS de la page) : le repère garde son
            // identifiant, dans une enveloppe sans effet sur la mise en page (display: contents)
            // Classes du repère (Masquer sur… de l'onglet Avancé) gardées sur cette enveloppe
            $id = preg_match('/\bid="([A-Za-z][\w-]*)"/', $m[1], $i) ? ' id="'.$i[1].'"' : '';
            $classes = preg_match('/\bclass="([^"]*)"/', $m[1], $c) ? ' class="'.e(html_entity_decode($c[1], ENT_QUOTES | ENT_HTML5)).'"' : '';

            return $id || $classes ? '<div'.$id.$classes.' style="display:contents">'.$contenu.'</div>' : $contenu;
        }, $html);
    }

    /** Contenu d'un bloc (option inconnue : valeur par défaut). Bloc inconnu ou en erreur : rien. */
    public static function rendre(string $type, array $options = []): string
    {
        $definition = self::definitions()[$type] ?? null;
        if (! $definition) {
            return '';
        }
        $valeurs = [];
        foreach ($definition['options'] as $nom => [, $choix]) {
            $valeur = (string) ($options[$nom] ?? '');
            // Option libre (choix null) : texte sans balise, 300 caractères au plus
            $valeurs[$nom] = $choix === null
                ? mb_substr(trim(strip_tags($valeur)), 0, 300)
                : (array_key_exists($valeur, $choix) ? $valeur : (string) array_key_first($choix));
        }

        try {
            return view('partials.blocs.'.$type, ['options' => $valeurs, 'errors' => view()->shared('errors') ?? new ViewErrorBag])->render();
        } catch (Throwable $e) {
            // Une liste en erreur ne doit pas casser toute la page (en développement : l'erreur s'affiche)
            if (config('app.debug')) {
                throw $e;
            }
            Log::error("Bloc de données « {$type} » : ".$e->getMessage());

            return '';
        }
    }

    /** Fiches produits (slug => nom). */
    private static function produits(): array
    {
        try {
            return Produit::options() ?: ['' => 'Aucune fiche'];
        } catch (Throwable) {
            return ['' => 'Aucune fiche'];
        }
    }

    /** Villes des agences publiées (ville => ville). */
    private static function villes(): array
    {
        try {
            return collect(array_keys(DonneesSite::courantes()->villes()))->sort()->mapWithKeys(fn ($v) => [$v => $v])->all();
        } catch (Throwable) {
            return [];
        }
    }
}
