<?php

namespace App\Filament\Resources\Produits\Tables;

use App\Models\Produit;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class ProduitsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('ordre')
            ->reorderable('ordre')
            ->defaultPaginationPageOption(25)
            ->columns([
                ImageColumn::make('photo')->label('')->state(fn (Produit $record) => asset('images/'.$record->image))
                    ->imageWidth(64)->imageHeight(48)->extraImgAttributes(['class' => 'rounded-lg object-cover', 'alt' => '']),
                TextColumn::make('nom')->label('Produit')->weight('semibold')
                    ->searchable(query: fn ($requete, string $search) => $requete->where('nom', 'like', "%{$search}%"))
                    ->description(fn (Produit $record) => '/produits/'.$record->slug),
                TextColumn::make('rubrique')->label('Rubrique')->badge()->color('gray')
                    ->formatStateUsing(fn (string $state) => Produit::RUBRIQUES[$state][0] ?? $state),
                TextColumn::make('accroche_menu')->label('Dans le menu')->placeholder('—')->color('gray'),
                ToggleColumn::make('publie')->label('Publiée'),
            ])
            ->filters([
                SelectFilter::make('rubrique')->label('Rubrique')->options(array_map(fn ($r) => $r[0], Produit::RUBRIQUES)),
            ])
            ->recordActions([
                Action::make('voir')->label('Voir')->icon(Heroicon::OutlinedArrowTopRightOnSquare)->color('gray')
                    ->url(fn (Produit $record) => $record->url(), shouldOpenInNewTab: true)
                    ->visible(fn (Produit $record) => $record->publie),
                EditAction::make(),
            ])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }
}
