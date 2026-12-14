<?php

namespace App\Filament\Resources\Partenaires\Schemas;

use App\Models\Partenaire;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Image;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Schema;

class PartenaireForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Partenaire')->columns(2)->columnSpanFull()->schema([
                TextInput::make('nom')->label('Nom')->required()->maxLength(120)
                    ->helperText('Lu par les lecteurs d’écran à la place du logo.'),
                TextInput::make('lien')->label('Site du partenaire (facultatif)')->maxLength(255)
                    ->placeholder('https://…')->regex('#^https://[^\s"<>]+$#i')
                    ->validationMessages(['regex' => 'Adresse commençant par https://'])
                    ->helperText('Le logo devient un lien qui s’ouvre dans un nouvel onglet.'),
            ]),
            Section::make('Logo')->columnSpanFull()->schema([
                Text::make('Logo actuel')->visible(fn (?Partenaire $record) => filled($record?->adresseLogo())),
                Image::make(fn (?Partenaire $record) => (string) $record?->adresseLogo(), fn (?Partenaire $record) => (string) $record?->nom)
                    ->imageHeight(48)->visible(fn (?Partenaire $record) => filled($record?->adresseLogo())),
                FileUpload::make('nouveau_logo')
                    ->label(fn (?Partenaire $record) => $record ? 'Remplacer le logo' : 'Logo')
                    ->required(fn (?Partenaire $record) => ! $record)
                    ->disk(Partenaire::DISQUE)->directory(Partenaire::DOSSIER)->visibility('public')
                    ->image()->acceptedFileTypes(['image/png', 'image/jpeg', 'image/webp'])->maxSize(2048)
                    ->helperText('PNG, JPEG ou WebP, 2 Mo au plus, de préférence sur fond transparent et en haute définition (au moins 300 px de large).'),
            ]),
            Section::make('Affichage')->columns(2)->columnSpanFull()->schema([
                Toggle::make('accueil')->label('Affiché sur l’accueil')->default(true)->inline(false)
                    ->helperText('Ligne de logos en bas de l’accueil. Qui sommes-nous affiche tous les partenaires publiés.'),
                Toggle::make('publie')->label('Publié')->default(true)->inline(false),
            ]),
        ]);
    }
}
