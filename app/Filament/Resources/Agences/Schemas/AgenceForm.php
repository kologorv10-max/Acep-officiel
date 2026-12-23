<?php

namespace App\Filament\Resources\Agences\Schemas;

use App\Models\Agence;
use App\Models\ImageSite;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class AgenceForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Agence')->columns(2)->columnSpanFull()->schema([
                TextInput::make('nom')->label('Nom affiché')->required()->maxLength(120)
                    ->helperText('Ex. : Pissy, Bobo Grand Marché.'),
                TextInput::make('slug')->label('Identifiant')->required()->maxLength(80)->alphaDash()
                    ->unique(Agence::class, 'slug', ignoreRecord: true)
                    ->helperText('Minuscules et tirets, ex. : bobo-grand-marche. À ne plus changer une fois publiée.'),
                TextInput::make('ville')->label('Ville')->required()->maxLength(80)
                    ->datalist(fn () => Agence::query()->distinct()->orderBy('ville')->pluck('ville')->all()),
                TextInput::make('quartier')->label('Adresse / quartier')->required()->maxLength(200),
                TextInput::make('telephone')->label('Téléphone')->tel()->maxLength(40)
                    ->helperText('Vide : le site affiche le numéro général.'),
                Select::make('image_id')->label('Photo de l’agence')->searchable()->nullable()->columnSpanFull()
                    ->options(fn () => ImageSite::options())
                    ->helperText('Choisie dans Médias. De préférence la façade de l’agence, pour que les clients la reconnaissent. Sans photo, sa fiche de l’accueil s’affiche sans image.'),
                Toggle::make('est_siege')->label('Siège')->inline(false),
                Toggle::make('publie')->label('Publiée sur le site')->default(true)->inline(false),
            ]),
            Section::make('Position sur la carte')->columns(3)->columnSpanFull()
                ->description('Dans Google Maps, clic droit sur l’agence : les deux nombres affichés sont la latitude puis la longitude.')
                ->schema([
                    TextInput::make('lat')->label('Latitude')->numeric()->required()->minValue(9)->maxValue(15.5)->step('any'),
                    TextInput::make('lng')->label('Longitude')->numeric()->required()->minValue(-6)->maxValue(2.5)->step('any'),
                    Toggle::make('gps_verifie')->label('Position vérifiée sur place')->inline(false)
                        ->helperText('Décochée : le site prévient que la position est approximative.'),
                ]),
        ]);
    }
}
