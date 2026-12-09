<?php

namespace App\Filament\Resources\Articles\Pages;

use App\Filament\ListeWordPress;
use App\Filament\Resources\Articles\ArticleResource;
use App\Models\Article;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;
use LaraZeus\SpatieTranslatable\Actions\LocaleSwitcher;
use LaraZeus\SpatieTranslatable\Resources\Pages\ListRecords\Concerns\Translatable;

/** « Actualités », comme les articles de WordPress : onglets Toutes / Publiées / Brouillons / Programmées / Corbeille. */
class ListArticles extends ListRecords
{
    use Translatable;

    protected static string $resource = ArticleResource::class;

    public function getTitle(): string
    {
        return 'Actualités';
    }

    public function getTabs(): array
    {
        return ListeWordPress::onglets(Article::class, [
            'toutes' => ['Toutes', null],
            'publiees' => ['Publiées', fn (Builder $q) => $q->where('publie', true)->where('publie_le', '<=', now())],
            'brouillons' => ['Brouillons', fn (Builder $q) => $q->where('publie', false)],
            'programmees' => ['Programmées', fn (Builder $q) => $q->where('publie', true)->where('publie_le', '>', now())],
        ]);
    }

    protected function getHeaderActions(): array
    {
        return [LocaleSwitcher::make(), CreateAction::make()->label('Ajouter')->icon(Heroicon::OutlinedPlus)];
    }
}
