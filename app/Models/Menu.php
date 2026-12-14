<?php

namespace App\Models;

use App\Enums\EmplacementMenu;
use App\Support\Icones;
use App\Support\Jetons;
use App\Support\PagesRemplacables;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Translatable\HasTranslations;

/**
 * Menu du site (Apparence › Menus, comme WordPress) : un par emplacement (menu principal de l'en-tête, colonnes du pied
 * de page), avec ses éléments par langue (une liste vide en anglais reprend la française).
 *
 * Élément : ['type' => page|lien|fiches, 'page' => '/chemin', 'lien' => '/chemin#ancre' ou 'https://…',
 * 'libelle' => texte (jetons {agences}… admis), 'description' => ligne sous le libellé (sous-menus), 'icone' => icône
 * du site (resources/js/maquette/icones.js), 'rubrique' => credit|epargne|services (type fiches : liste automatique des
 * fiches publiées de la rubrique, écran Produits et services), 'enfants' => [éléments] (menu principal : sous-menu)].
 */
#[Fillable(['emplacement', 'titre', 'elements'])]
class Menu extends Model
{
    use HasTranslations, LogsActivity;

    public array $translatable = ['titre', 'elements'];

    /** Listes automatiques des fiches : rubrique => libellé dans le back office. */
    public const RUBRIQUES = [
        'credit' => 'Fiches de crédit (automatique)',
        'epargne' => 'Fiches d\'épargne (automatique)',
        'services' => 'Fiches de services (automatique)',
    ];

    /** Libellés du menu principal traduits par le sélecteur de langue de la maquette (data-i18n de site.js). */
    public const CLES_LANGUE = [
        'Crédit' => 'nav.credit', 'Épargne' => 'nav.savings', 'Services' => 'nav.services',
        'Qui sommes-nous' => 'nav.about', 'Agences' => 'nav.agencies', 'Actualités' => 'nav.news',
    ];

    protected function casts(): array
    {
        return ['emplacement' => EmplacementMenu::class];
    }

    /** Menu d'un emplacement ; tant qu'il n'est pas en base, le menu de départ (database/data/menus.json). */
    public static function pour(EmplacementMenu|string $emplacement): self
    {
        $emplacement = $emplacement instanceof EmplacementMenu ? $emplacement : EmplacementMenu::from($emplacement);
        $attributs = request()->attributes;
        if (! $attributs->has('menusSite')) {
            // Une seule requête pour tous les menus d'une page
            $attributs->set('menusSite', self::all()->keyBy(fn (self $m) => $m->emplacement->value));
        }

        return $attributs->get('menusSite')->get($emplacement->value) ?? self::depart($emplacement);
    }

    /** Menu de départ d'un emplacement (non enregistré). */
    public static function depart(EmplacementMenu $emplacement): self
    {
        $donnees = self::donneesDepart()[$emplacement->value] ?? [];
        $menu = new self;
        $menu->emplacement = $emplacement;
        $menu->setTranslations('titre', $donnees['titre'] ?? []);
        $menu->setTranslations('elements', $donnees['elements'] ?? []);

        return $menu;
    }

    public static function donneesDepart(): array
    {
        return json_decode(file_get_contents(database_path('data/menus.json')), true);
    }

    /** Titre de la colonne (pied de page) dans la langue courante, le français à défaut. */
    public function titreAffiche(): string
    {
        // Sans titre anglais : le titre français passe par lang/en.json (titres des menus de départ traduits)
        return (string) ($this->getTranslation('titre', app()->getLocale(), false) ?: __((string) $this->getTranslation('titre', 'fr', false)));
    }

    /**
     * Éléments à afficher dans la langue courante, prêts pour les gabarits : libellé échappé avec jetons, adresse,
     * rubrique du site (lien actif), sous-menu.
     *
     * @return list<array{type: string, libelle: string, description: string, url: ?string, externe: bool, icone: ?string, rubrique: string, cle: ?string, enfants: list<array>}>
     */
    public function liens(): array
    {
        $elements = $this->getTranslation('elements', app()->getLocale(), false);
        // Pas de liste dans la langue courante : liste française, libellés passés par lang/en.json (menus de départ traduits)
        $traduire = blank($elements) && app()->getLocale() !== 'fr';
        $elements = $elements ?: $this->getTranslation('elements', 'fr', false);

        return self::preparer(is_array($elements) ? $elements : [], $this->emplacement?->aDesSousMenus() ?? false, $traduire);
    }

    private static function preparer(array $elements, bool $sousMenus, bool $traduire = false): array
    {
        $liens = [];
        foreach (array_values($elements) as $element) {
            $type = (string) ($element['type'] ?? 'page');
            if ($type === 'fiches') {
                if (array_key_exists($element['rubrique'] ?? '', self::RUBRIQUES)) {
                    $liens[] = ['type' => 'fiches', 'libelle' => '', 'description' => '', 'url' => null, 'externe' => false,
                        'icone' => null, 'rubrique' => $element['rubrique'], 'cle' => null, 'enfants' => []];
                }

                continue;
            }
            $cible = trim((string) ($type === 'page' ? ($element['page'] ?? '') : ($element['lien'] ?? '')));
            $libelle = trim((string) ($element['libelle'] ?? ''));
            $description = trim((string) ($element['description'] ?? ''));
            $url = self::adresse($cible);
            if ($libelle === '' || $url === null) {
                continue;
            }
            $liens[] = [
                'type' => $type,
                'libelle' => Jetons::remplacer(e($traduire ? __($libelle) : $libelle)),
                'description' => Jetons::remplacer(e($traduire && $description !== '' ? __($description) : $description)),
                'url' => $url,
                'externe' => preg_match('#^https?://#i', $cible) === 1,
                'icone' => in_array($element['icone'] ?? null, Icones::LISTE, true) ? $element['icone'] : null,
                'rubrique' => self::rubrique($cible),
                'cle' => self::CLES_LANGUE[$libelle] ?? null,
                'enfants' => $sousMenus ? self::preparer((array) ($element['enfants'] ?? []), false, $traduire) : [],
            ];
        }

        return $liens;
    }

    /** Adresse d'un lien : chemin du site, ancre, adresse complète, e-mail ou téléphone (tout autre schéma ignoré). */
    public static function adresse(string $cible): ?string
    {
        $cible = trim($cible);

        return match (true) {
            str_starts_with($cible, '/') && ! str_starts_with($cible, '//') => url($cible),
            str_starts_with($cible, '#') && strlen($cible) > 1 => $cible,
            (bool) preg_match('#^(https?://[^\s]+|mailto:[^\s]+|tel:[+\d\s.-]+)$#i', $cible) => $cible,
            default => null,   // javascript:… et autres : ignorés
        };
    }

    /** Règle de saisie d'une adresse personnalisée. */
    public static function lienValide(?string $cible): bool
    {
        return $cible !== null && self::adresse($cible) !== null;
    }

    /** Rubrique du site d'une adresse (lien actif du menu) : celle de la page de PagesRemplacables au même chemin. */
    public static function rubrique(string $cible): string
    {
        if (! str_starts_with($cible, '/')) {
            return '';
        }
        $chemin = rtrim((string) parse_url($cible, PHP_URL_PATH), '/') ?: '/';
        foreach (PagesRemplacables::PAGES as [$adresse, , , $rubrique]) {
            if ($adresse === $chemin) {
                return $rubrique;
            }
        }

        return '';
    }

    /** Pages du site proposées dans un menu : chemin => nom (pages du code, pages de l'éditeur, fiches). */
    public static function pagesProposees(): array
    {
        $pages = collect(PagesRemplacables::PAGES)->mapWithKeys(fn (array $page) => [$page[0] => $page[2]]);
        $editeur = PageSite::query()->where('publie', true)->get()
            ->reject(fn (PageSite $p) => $p->estReprise())
            ->mapWithKeys(fn (PageSite $p) => [(string) parse_url($p->url(), PHP_URL_PATH) => (string) $p->titre]);
        $fiches = Produit::query()->publies()->get()
            ->mapWithKeys(fn (Produit $p) => [(string) parse_url($p->url(), PHP_URL_PATH) => 'Fiche : '.$p->nom]);

        return $pages->union($editeur)->union($fiches)->all();
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logFillable()->logOnlyDirty()->dontSubmitEmptyLogs();
    }
}
