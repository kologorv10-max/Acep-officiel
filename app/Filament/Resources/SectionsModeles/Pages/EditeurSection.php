<?php

namespace App\Filament\Resources\SectionsModeles\Pages;

use App\Filament\Resources\SectionsModeles\SectionModeleResource;
use App\Models\ImageSite;
use App\Models\Menu;
use App\Models\SectionModele;
use App\Support\BlocsDynamiques;
use App\Support\CouleursSite;
use App\Support\Pictogrammes;
use App\Support\TypographieSite;
use App\Support\VerificationPage;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Support\Enums\Width;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Vite;

/**
 * Éditeur d'une section modèle (même éditeur plein écran que les pages, vue filament.pages-site.editeur) : ni
 * brouillon, ni publication, ni historique. Une section partagée enregistrée est aussitôt à jour sur toutes les pages
 * qui l'utilisent ; une copie libre sert aux prochaines copies posées. Enregistrement : route sections-modeles.contenu.
 */
class EditeurSection extends Page
{
    use InteractsWithRecord;

    protected static string $resource = SectionModeleResource::class;

    protected string $view = 'filament.pages-site.editeur';

    protected Width|string|null $maxContentWidth = 'full';

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
        abort_unless(SectionModeleResource::canEdit($this->record), 403);
    }

    public function getTitle(): string|Htmlable
    {
        return (string) $this->record->nom;
    }

    public function getBreadcrumbs(): array
    {
        return [SectionModeleResource::getUrl() => 'Sections modèles', 'Éditeur'];
    }

    /** Barre du haut : retour, nom, type, appareils, Enregistrer (pas de Publier : la section n'a pas de brouillon). */
    public function barreEditeur(): array
    {
        /** @var SectionModele $section */
        $section = $this->record;
        $utilisations = $section->partage ? count($section->utilisations()) : 0;

        return [
            'titre' => $section->nom,
            'etat' => $section->genre === 'page' ? 'Modèle de page' : ($section->partage ? 'Section partagée · '.$utilisations.' contenu'.($utilisations > 1 ? 's' : '') : 'Section modèle (copie libre)'),
            'couleur' => $section->partage ? 'turquoise' : 'gris',
            'retour' => SectionModeleResource::getUrl(),
            'retour_libelle' => 'Retour aux sections modèles',
            'langue' => 'fr',
            'langues' => [],
            'apercu' => null,
            'reglages' => null,
            'voir' => null,
            'section' => true,
            'enregistrer_libelle' => $section->partage ? 'Enregistrer (toutes les pages)' : 'Enregistrer',
        ];
    }

    /** Données passées au script de l'éditeur (resources/js/editeur-pages/index.js). */
    public function configurationEditeur(): array
    {
        /** @var SectionModele $section */
        $section = $this->record;

        return [
            'langue' => 'fr',
            'projet' => null,
            'html' => $section->contenu() ?: '<section class="py-10"><div class="wrap"></div></section>',
            'identifiant' => 'section-modele-'.$section->id,
            'styles' => [Vite::asset('resources/css/app.css')],
            'images' => ImageSite::bibliothequeEditeur('fr'),
            'pictos' => Pictogrammes::pourEditeur(),
            'envoi' => auth()->user()->can('create', ImageSite::class) ? route('mediatheque.envoi') : null,
            'enregistrement' => route('sections-modeles.contenu', $section),
            'jeton' => csrf_token(),
            'blocsDynamiques' => BlocsDynamiques::pourEditeur(),
            'apercuBloc' => route('pages-site.apercu-bloc'),
            'texteBloc' => route('pages-site.texte-bloc'),
            // Les autres sections modèles (jamais elle-même : une section ne se contient pas)
            'sectionsModeles' => SectionModele::whereKeyNot($section->id)->latest()->get()->map(fn (SectionModele $s) => $s->pourEditeur())->all(),
            'enregistrementModele' => null,
            'editeurSection' => SectionModeleResource::getUrl('editeur', ['record' => '__ID__']),
            'couleursSite' => CouleursSite::css(),
            'typographieSite' => TypographieSite::css(null, 'body'),
            'palette' => CouleursSite::PALETTE,
            'textesExemple' => VerificationPage::TEXTES_EXEMPLE,
            'descriptionsExemple' => VerificationPage::DESCRIPTION_EXEMPLE,
            'autoEnregistrement' => false,
            'pagesSite' => Menu::pagesProposees(),
            'pagesEditeur' => [],
            'pageEntiere' => $section->genre === 'page',
            'editionSection' => true,
        ];
    }
}
