<?php

namespace App\Filament\Resources\ConditionsTarifaires\Schemas;

use App\Models\ConditionTarifaire;
use App\Models\Produit;
use App\Support\Jetons;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class ConditionTarifaireForm
{
    public static function configure(Schema $schema): Schema
    {
        // Libellé d'une colonne du tableau choisi (n = rang de la colonne ; -1 = dernière)
        $colonne = fn (Get $get, int $n, string $defaut) => (function () use ($get, $n, $defaut) {
            $colonnes = ConditionTarifaire::TABLEAUX[$get('tableau')][1] ?? null;
            if (! $colonnes) {
                return $defaut;
            }

            return $n < 0 ? end($colonnes) : ($colonnes[$n] ?? $defaut);
        })();
        $jetons = collect(Jetons::LIBELLES)->filter(fn ($l, $nom) => str_contains($nom, 'credit'))->keys()->map(fn ($n) => '{'.$n.'}')->implode(', ');

        return $schema->components([
            Section::make('Ligne du tableau')->columnSpanFull()->columns(2)->schema([
                Select::make('tableau')->label('Tableau')->required()->native(false)->live()->columnSpanFull()
                    ->options(collect(ConditionTarifaire::TABLEAUX)->map(fn ($t) => $t[0])->all())
                    ->helperText('Rubrique des conditions (dans l’ordre du document signé).'),
                TextInput::make('libelle')->required()->maxLength(200)->columnSpanFull()
                    ->label(fn (Get $get) => $colonne($get, 0, 'Libellé')),
                TextInput::make('detail_1')->maxLength(300)->columnSpanFull()
                    ->label(fn (Get $get) => $colonne($get, 1, 'Détail'))
                    ->visible(fn (Get $get) => ConditionTarifaire::nombreDetails((string) $get('tableau')) >= 1),
                TextInput::make('detail_2')->maxLength(300)
                    ->label(fn (Get $get) => $colonne($get, 2, 'Détail'))
                    ->visible(fn (Get $get) => ConditionTarifaire::nombreDetails((string) $get('tableau')) >= 2),
                TextInput::make('detail_3')->maxLength(300)
                    ->label(fn (Get $get) => $colonne($get, 3, 'Détail'))
                    ->visible(fn (Get $get) => ConditionTarifaire::nombreDetails((string) $get('tableau')) >= 3),
                TextInput::make('valeur')->required()->maxLength(300)->columnSpanFull()
                    ->label(fn (Get $get) => $colonne($get, -1, 'Tarif'))
                    ->helperText('Montant, taux ou règle, tel qu’il s’affiche (« 3 000 F CFA », « 1,5 % »). Taux du crédit : '.$jetons
                        .' reprennent la grille du simulateur (Produits et services › Grilles des simulateurs).'),
            ]),
            Section::make('Où l’afficher')->columnSpanFull()->columns(2)->schema([
                Select::make('produits')->label('Fiches concernées')->multiple()->native(false)
                    ->options(fn () => Produit::options())
                    ->helperText('La ligne s’affiche dans l’encadré « Conditions tarifaires » de ces fiches. Elle reste dans sa rubrique (pages Crédit, Épargne, Services) et sur la page Conditions tarifaires. Une seule fiche : son nom devient un lien dans les tableaux.'),
                Toggle::make('publie')->label('Publiée')->default(true)->inline(false)
                    ->helperText('Masquée : retirée de tous les tableaux du site.'),
            ]),
        ]);
    }
}
