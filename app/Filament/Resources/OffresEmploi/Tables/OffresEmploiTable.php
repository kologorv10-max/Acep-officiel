<?php

namespace App\Filament\Resources\OffresEmploi\Tables;

use App\Filament\SuppressionProtegee;
use App\Models\OffreEmploi;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\EditAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class OffresEmploiTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('publie_le', 'desc')
            ->defaultPaginationPageOption(25)
            ->columns([
                TextColumn::make('titre')->label('Intitulé')->wrap()
                    ->description(fn (OffreEmploi $record) => $record->postes())
                    ->searchable(query: fn (Builder $query, string $search) => $query->whereContient('titre', $search)),
                TextColumn::make('etat')->label('État')->badge()
                    ->state(fn (OffreEmploi $record) => $record->estOuverte() ? 'Ouverte' : 'Clôturée')
                    ->color(fn (string $state) => $state === 'Ouverte' ? 'success' : 'gray'),
                TextColumn::make('publie_le')->label('Publiée le')->date('d/m/Y')->sortable(),
                TextColumn::make('date_limite')->label('Date limite')->date('d/m/Y')->sortable()->placeholder('—'),
                ToggleColumn::make('publie')->label('Publiée'),
            ])
            ->filters([
                TernaryFilter::make('ouverte')->label('État')
                    ->trueLabel('Ouvertes')->falseLabel('Clôturées')
                    ->queries(
                        true: fn (Builder $query) => $query->where('cloturee', false)
                            ->where(fn (Builder $r) => $r->whereNull('date_limite')->orWhere('date_limite', '>=', today())),
                        false: fn (Builder $query) => $query->where(fn (Builder $r) => $r->where('cloturee', true)->orWhere('date_limite', '<', today())),
                    ),
            ])
            ->recordActions([
                Action::make('voir')->label('Voir')->icon(Heroicon::OutlinedArrowTopRightOnSquare)->color('gray')
                    ->url(fn (OffreEmploi $record) => $record->url(), shouldOpenInNewTab: true)
                    ->visible(fn (OffreEmploi $record) => $record->publie && $record->aUnePage()),
                EditAction::make(),
            ])
            ->toolbarActions([BulkActionGroup::make([SuppressionProtegee::groupee()])]);
    }
}
