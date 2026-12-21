<?php

namespace App\Filament\Resources\ImagesSite\Pages;

use App\Filament\Resources\ImagesSite\ImageSiteResource;
use App\Models\ImageSite;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;

/** Médiathèque : onglets Toutes / Utilisées / Non utilisées / Photos d'origine du site. */
class ListImagesSite extends ListRecords
{
    protected static string $resource = ImageSiteResource::class;

    public function getTitle(): string
    {
        return 'Médiathèque';
    }

    public function getBreadcrumbs(): array
    {
        return [];
    }

    public function getTabs(): array
    {
        return [
            'toutes' => Tab::make('Toutes')->badge(fn () => ImageSite::count()),
            'utilisees' => Tab::make('Utilisées')
                ->modifyQueryUsing(fn (Builder $query) => $query->whereKey(ImageSite::idsUtilisees())),
            'non-utilisees' => Tab::make('Non utilisées')
                ->modifyQueryUsing(fn (Builder $query) => $query->whereKeyNot(ImageSite::idsUtilisees())),
            'origine' => Tab::make('Photos d’origine du site')->badge(fn () => ImageSite::whereNotNull('origine')->where('origine', 'not like', 'images/pictos/%')->count())
                ->modifyQueryUsing(fn (Builder $query) => $query->whereNotNull('origine')->where('origine', 'not like', 'images/pictos/%')),
            'pictogrammes' => Tab::make('Pictogrammes du site')->badge(fn () => ImageSite::where('origine', 'like', 'images/pictos/%')->count())
                ->modifyQueryUsing(fn (Builder $query) => $query->where('origine', 'like', 'images/pictos/%')),
        ];
    }

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Ajouter une image')->icon(Heroicon::OutlinedArrowUpTray)];
    }
}
