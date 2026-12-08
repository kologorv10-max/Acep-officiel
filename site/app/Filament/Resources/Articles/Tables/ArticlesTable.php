<?php

namespace App\Filament\Resources\Articles\Tables;

use App\Models\Article;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class ArticlesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('publie_le', 'desc')
            ->defaultPaginationPageOption(25)
            ->columns([
                ImageColumn::make('image')->label('Photo')->width(72)->height(48)
                    ->state(fn (Article $record) => $record->image ? asset('images/'.$record->image) : null),
                TextColumn::make('titre')->label('Titre')->wrap()
                    ->searchable(query: fn ($requete, string $search) => $requete->where('titre', 'like', "%{$search}%")),
                TextColumn::make('categorie')->label('Catégorie')->badge()->color('gray')
                    ->formatStateUsing(fn (string $state) => Article::CATEGORIES[$state] ?? $state),
                TextColumn::make('publie_le')->label('Publication')->dateTime('d/m/Y H:i')->sortable()
                    ->description(fn (Article $record) => $record->estProgrammee() ? 'Programmée' : null),
                ToggleColumn::make('a_la_une')->label('À la une'),
                ToggleColumn::make('publie')->label('Publiée'),
            ])
            ->filters([
                SelectFilter::make('categorie')->label('Catégorie')->options(Article::CATEGORIES),
                TernaryFilter::make('publie')->label('Publiée'),
            ])
            ->recordActions([
                Action::make('voir')->label('Voir')->icon('heroicon-o-arrow-top-right-on-square')->color('gray')
                    ->url(fn (Article $record) => $record->url(), shouldOpenInNewTab: true)
                    ->visible(fn (Article $record) => $record->estVisible()),
                EditAction::make(),
            ])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }
}
