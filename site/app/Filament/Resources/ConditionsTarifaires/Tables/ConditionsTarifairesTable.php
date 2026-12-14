<?php

namespace App\Filament\Resources\ConditionsTarifaires\Tables;

use Illuminate\Database\Eloquent\Builder;
use App\Models\ConditionTarifaire;
use App\Models\Produit;
use App\Support\Jetons;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;

class ConditionsTarifairesTable
{
    public static function configure(Table $table): Table
    {
        $tableaux = collect(ConditionTarifaire::TABLEAUX)->map(fn ($t) => $t[0])->all();

        return $table
            ->defaultSort('ordre')
            ->reorderable('ordre')
            ->paginated(false)
            // Lignes rangées par tableau, dans l'ordre du document signé
            ->defaultGroup(Group::make('tableau')->label('Tableau')->collapsible()
                ->getTitleFromRecordUsing(fn (ConditionTarifaire $l) => $tableaux[$l->tableau] ?? $l->tableau)
                ->orderQueryUsing(fn ($query, string $direction) => $query->orderByRaw('CASE tableau '.collect(array_keys($tableaux))
                    ->map(fn ($t, $i) => "WHEN '{$t}' THEN {$i}")->implode(' ').' ELSE 99 END')))
            ->columns([
                TextColumn::make('libelle')->label('Libellé')->wrap()
                    ->description(fn (ConditionTarifaire $l) => collect([$l->detail_1, $l->detail_2, $l->detail_3])->filter()->implode(' · ') ?: null)
                    ->searchable(query: fn (Builder $query, string $search) => $query->whereContient('libelle', $search)),
                TextColumn::make('valeur')->label('Tarif affiché')->wrap()
                    ->formatStateUsing(fn (?string $state) => Jetons::texte((string) $state))
                    ->description(fn (ConditionTarifaire $l) => str_contains((string) $l->valeur, '{') ? 'Repris de la grille du simulateur' : null),
                TextColumn::make('produits')->label('Fiches')->badge()->color('gray')
                    ->formatStateUsing(fn (string $state) => once(fn () => Produit::options())[$state] ?? $state),
                ToggleColumn::make('publie')->label('Publiée'),
            ])
            ->filters([SelectFilter::make('tableau')->label('Tableau')->options($tableaux)])
            ->recordActions([EditAction::make()])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }
}
