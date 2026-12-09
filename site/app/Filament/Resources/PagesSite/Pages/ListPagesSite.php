<?php

namespace App\Filament\Resources\PagesSite\Pages;

use App\Filament\Resources\PagesSite\PageSiteResource;
use App\Models\PageSite;
use App\Support\PagesRemplacables;
use Closure;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\Select;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;

/**
 * « Pages », comme WordPress : onglets Toutes / Publiées / Brouillons / Programmées / Corbeille, boutons « Ajouter » et
 * « Reprendre une page du site » (pages du code, à la même adresse : PagesRemplacables).
 */
class ListPagesSite extends ListRecords
{
    protected static string $resource = PageSiteResource::class;

    public function getTitle(): string
    {
        return 'Pages';
    }

    public function getBreadcrumbs(): array
    {
        return [];
    }

    /**
     * Paramètre nommé $query : Filament fournit la requête aux onglets d'après ce nom. Compteurs en fonctions
     * (calculés à l'affichage, après une mise à la corbeille). Onglet choisi par ?tab=corbeille.
     */
    public function getTabs(): array
    {
        $compte = fn (?Closure $filtre = null) => fn () => PageSite::query()->when($filtre, $filtre)->count();

        return [
            'toutes' => Tab::make('Toutes')->badge($compte())
                ->modifyQueryUsing(fn (Builder $query) => $query->whereNull('deleted_at')),
            'publiees' => Tab::make('Publiées')->badge($compte(fn ($q) => $q->publiees()))
                ->modifyQueryUsing(fn (Builder $query) => $query->whereNull('deleted_at')->publiees()),
            'brouillons' => Tab::make('Brouillons')->badge($compte(fn ($q) => $q->where('publie', false)))
                ->modifyQueryUsing(fn (Builder $query) => $query->whereNull('deleted_at')->where('publie', false)),
            'programmees' => Tab::make('Programmées')->badge($compte(fn ($q) => $q->programmees()))
                ->modifyQueryUsing(fn (Builder $query) => $query->whereNull('deleted_at')->programmees()),
            'corbeille' => Tab::make('Corbeille')->badge(fn () => PageSite::onlyTrashed()->count())->badgeColor('gray')
                ->modifyQueryUsing(fn (Builder $query) => $query->whereNotNull('deleted_at')),
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('reprendre')->label('Reprendre une page du site')->icon(Heroicon::OutlinedArrowDownTray)->color('gray')
                ->visible(fn () => PageSiteResource::canCreate() && PagesRemplacables::aReprendre() !== [])
                ->modalHeading('Reprendre une page du site dans l’éditeur')
                ->modalDescription('La page garde son adresse. Elle s’ouvre dans l’éditeur en brouillon : le site continue d’afficher la version actuelle tant que vous ne cliquez pas sur « Publier ». Simulateurs, carte, formulaires et listes y deviennent des blocs reliés aux données.')
                ->modalSubmitActionLabel('Reprendre et ouvrir l’éditeur')
                ->schema([
                    Select::make('page')->label('Page')->required()->native(false)
                        ->options(fn () => collect(PagesRemplacables::aReprendre())->map(fn ($nom, $slug) => $nom.' ('.PagesRemplacables::chemin($slug).')')->all()),
                ])
                ->action(function (array $data) {
                    abort_unless(PagesRemplacables::existe($data['page']), 404);
                    $page = PageSite::reprendre($data['page'], auteur: auth()->id());
                    $this->redirect(PageSiteResource::getUrl('editeur', ['record' => $page]));
                }),
            CreateAction::make()->label('Ajouter')->icon(Heroicon::OutlinedPlus),
        ];
    }
}
