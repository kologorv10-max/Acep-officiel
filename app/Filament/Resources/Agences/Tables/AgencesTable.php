<?php

namespace App\Filament\Resources\Agences\Tables;

use App\Filament\SuppressionProtegee;
use App\Models\Agence;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class AgencesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('ordre')
            ->reorderable('ordre')
            ->defaultPaginationPageOption(25)
            ->columns([
                TextColumn::make('nom')->label('Agence')
                    ->searchable(query: fn (Builder $query, string $search) => $query->whereContient('nom', $search))
                    ->description(fn (Agence $record) => $record->quartier)->wrap(),
                TextColumn::make('ville')->label('Ville')->badge()->color('gray'),
                TextColumn::make('telephone')->label('Téléphone')->placeholder('Numéro général'),
                TextColumn::make('siege')->label('Siège')->badge()->color('warning')
                    ->state(fn (Agence $record) => $record->est_siege ? 'Siège' : null),
                IconColumn::make('gps_verifie')->label('GPS vérifié')->boolean(),
                ToggleColumn::make('publie')->label('Publiée'),
            ])
            ->filters([
                SelectFilter::make('ville')->label('Ville')
                    ->options(fn () => Agence::query()->distinct()->orderBy('ville')->pluck('ville', 'ville')->all()),
            ])
            ->recordActions([EditAction::make()])
            ->toolbarActions([BulkActionGroup::make([SuppressionProtegee::groupee()])]);
    }
}
