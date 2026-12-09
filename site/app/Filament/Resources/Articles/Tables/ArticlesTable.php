<?php

namespace App\Filament\Resources\Articles\Tables;

use App\Filament\ListeWordPress;
use App\Filament\Resources\Articles\ArticleResource;
use App\Models\Article;
use Filament\Actions\BulkActionGroup;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\HtmlString;

/**
 * Liste des actualités à la façon de WordPress : photo, titre et état (liens au survol : éditeur, Réglages, Voir,
 * corbeille), catégorie, à la une, auteur, date ; onglets de ListArticles ; actions groupées.
 */
class ArticlesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->extraAttributes(['class' => 'acep-liste-wp'])
            ->defaultSort('publie_le', 'desc')
            ->paginated([20, 50, 100])
            ->recordUrl(null)
            ->emptyStateHeading('Aucune actualité')
            ->emptyStateDescription('Créez une actualité avec « Ajouter ».')
            ->columns([
                ImageColumn::make('photo')->label('Photo')->imageWidth(72)->imageHeight(48)
                    ->extraImgAttributes(['class' => 'rounded-lg object-cover', 'alt' => ''])
                    ->state(fn (Article $record) => $record->adresseImage()),
                ListeWordPress::titre('titre', 'Titre', ArticleResource::class,
                    fn (Article $a) => (string) $a->titre,
                    fn (Article $a) => match (true) {
                        ! $a->publie => 'Brouillon',
                        $a->estProgrammee() => 'Programmée',
                        $a->brouillonEnAttente('fr') => 'Modifications non publiées',
                        default => null,
                    })->wrap(),
                TextColumn::make('categorie')->label('Catégorie')->badge()->color('gray')
                    ->formatStateUsing(fn (string $state) => Article::CATEGORIES[$state] ?? $state),
                ToggleColumn::make('a_la_une')->label('À la une'),
                TextColumn::make('auteur.name')->label('Auteur')->placeholder('—')->color('gray'),
                TextColumn::make('publie_le')->label('Date')->sortable()->color('gray')
                    ->formatStateUsing(fn (Article $record) => new HtmlString(e(match (true) {
                        $record->trashed() => 'Dans la corbeille',
                        $record->estProgrammee() => 'Programmée',
                        $record->publie => 'Publiée',
                        default => 'Dernière modification',
                    }).'<br>'.e(($record->publie ? $record->publie_le : $record->updated_at)->format('d/m/Y à H:i')))),
            ])
            ->filters([
                SelectFilter::make('categorie')->label('Catégorie')->options(Article::CATEGORIES),
            ])
            ->recordActions([ListeWordPress::actions(ArticleResource::class, 'l’actualité')])
            ->toolbarActions([BulkActionGroup::make(ListeWordPress::actionsGroupees(Article::class))]);
    }
}
