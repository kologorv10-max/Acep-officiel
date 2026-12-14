<?php

namespace App\Filament\Resources\Partenaires\Tables;

use App\Models\Partenaire;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class PartenairesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('ordre')
            ->reorderable('ordre')
            ->paginated(false)
            ->columns([
                ImageColumn::make('logo')->label('Logo')->state(fn (Partenaire $record) => $record->adresseLogo())
                    ->imageHeight(32)->extraImgAttributes(['class' => 'object-contain', 'alt' => '']),
                TextColumn::make('nom')->label('Nom')
                    ->searchable(query: fn (Builder $query, string $search) => $query->whereContient('nom', $search)),
                TextColumn::make('lien')->label('Site')->placeholder('—')->limit(40),
                ToggleColumn::make('accueil')->label('Accueil'),
                ToggleColumn::make('publie')->label('Publié'),
            ])
            ->recordActions([EditAction::make()])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }
}
