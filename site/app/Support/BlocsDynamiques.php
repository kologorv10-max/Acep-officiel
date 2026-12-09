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
                'aide' => 'Documents publiés (PDF), avec leur taille ; téléchargements comptés.', 'options' => [],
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
                'aide' => 'Section complète : offres ouvertes en accordéon, puis les derniers recrutements clôturés.', 'options' => [],
            ],
        ];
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

            return self::rendre($m[2], $options);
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
            $valeurs[$nom] = array_key_exists($valeur, $choix) ? $valeur : (string) array_key_first($choix);
        }

        try {
            return view('partials.blocs.'.$type, ['options' => $valeurs, 'errors' => view()->shared('errors') ?? new ViewErrorBag])->render();
        } catch (Throwable $e) {
            // Une liste en erreur ne doit pas casser toute la page
            Log::error("Bloc de données « {$type} » : ".$e->getMessage());

            return '';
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
