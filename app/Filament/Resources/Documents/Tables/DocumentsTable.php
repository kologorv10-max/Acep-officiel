<?php

namespace App\Filament\Resources\Documents\Tables;

use Illuminate\Database\Eloquent\Builder;
use App\Models\Document;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;

class DocumentsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('ordre')
            ->reorderable('ordre')
            ->defaultPaginationPageOption(25)
            ->columns([
                TextColumn::make('titre')->label('Titre')->wrap()
                    ->description(fn (Document $record) => $record->categorie)
                    ->searchable(query: fn (Builder $query, string $search) => $query->whereContient('titre', $search)),
                TextColumn::make('fichier')->label('Fichier')
                    ->state(fn (Document $record) => $record->fichierPresent() ? 'PDF, '.$record->tailleLisible() : 'Aucun fichier')
                    ->badge()->color(fn (Document $record) => $record->fichierPresent() ? 'gray' : 'warning'),
                TextColumn::make('telechargements')->label('Téléchargements')->numeric(thousandsSeparator: ' ')->sortable()->alignEnd(),
                ToggleColumn::make('publie')->label('Publié'),
            ])
            ->recordActions([
                Action::make('ouvrir')->label('Ouvrir')->icon(Heroicon::OutlinedArrowTopRightOnSquare)->color('gray')
                    ->url(fn (Document $record) => $record->url(), shouldOpenInNewTab: true)
                    ->visible(fn (Document $record) => $record->publie && $record->fichierPresent()),
                EditAction::make(),
            ])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }
}
