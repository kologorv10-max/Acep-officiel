<?php

namespace App\Filament\Resources\OffresEmploi\Schemas;

use App\Models\OffreEmploi;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class OffreEmploiForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Offre')->columnSpanFull()->columns(2)->schema([
                TextInput::make('titre')->label('Intitulé du poste')->required()->maxLength(160)->columnSpanFull()
                    ->live(onBlur: true)
                    ->afterStateUpdated(function ($state, callable $set, callable $get, string $operation) {
                        if ($operation === 'create' && blank($get('slug'))) {
                            $set('slug', Str::slug((string) $state).'-'.now()->year);
                        }
                    }),
                TextInput::make('nombre_postes')->label('Nombre de postes')->required()->integer()->minValue(1)->maxValue(500)->default(1),
                Select::make('type_contrat')->label('Type de contrat')->options(OffreEmploi::CONTRATS)->native(false),
                TextInput::make('lieu')->label('Lieu')->maxLength(120)->placeholder('Ouagadougou'),
                TextInput::make('profil')->label('Profil recherché (une ligne)')->maxLength(240)
                    ->placeholder('Licence en gestion · 2 ans d’expérience'),
                RichEditor::make('description')->label('Description détaillée')->columnSpanFull()
                    ->toolbarButtons([['bold', 'italic', 'link'], ['h3'], ['bulletList', 'orderedList'], ['undo', 'redo']])
                    ->helperText('Missions, profil, dossier à fournir. Si elle est remplie, l’offre a sa propre page.'),
            ]),
            Section::make('Publication')->columnSpanFull()->columns(3)->schema([
                DatePicker::make('publie_le')->label('Date de publication')->required()->default(today()),
                DatePicker::make('date_limite')->label('Date limite de candidature')
                    ->afterOrEqual('publie_le')
                    ->helperText('L’offre se ferme d’elle-même le lendemain.'),
                TextInput::make('slug')->label('Adresse de la page')->required()->maxLength(120)
                    ->prefix('/recrutements/')->alphaDash()->unique(ignoreRecord: true),
                Toggle::make('cloturee')->label('Clôturée')->inline(false)
                    ->helperText('Ferme l’offre avant sa date limite.'),
                Toggle::make('publie')->label('Publiée')->default(true)->inline(false),
            ]),
        ]);
    }
}
