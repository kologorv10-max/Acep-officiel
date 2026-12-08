<?php

namespace App\Filament\Resources\Documents\Schemas;

use App\Models\Document;
use App\Support\Icones;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class DocumentForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Document')->columnSpanFull()->schema([
                TextInput::make('titre')->label('Titre')->required()->maxLength(160)
                    ->live(onBlur: true)
                    ->afterStateUpdated(function ($state, callable $set, callable $get, string $operation) {
                        if ($operation === 'create' && blank($get('slug'))) {
                            $set('slug', Str::slug((string) $state));
                        }
                    }),
                TextInput::make('categorie')->label('Catégorie (petit texte au-dessus du titre)')->required()->maxLength(60)
                    ->placeholder('Fiche produit'),
                Textarea::make('description')->label('Description')->rows(2)->maxLength(240),
                FileUpload::make('fichier')->label('Fichier PDF')
                    ->disk(Document::DISQUE)->directory('documents')->visibility('private')
                    ->acceptedFileTypes(['application/pdf'])->maxSize(20480)
                    ->storeFileNamesIn('nom_fichier')->downloadable()->openable()
                    ->helperText('PDF, 20 Mo au plus. Sans fichier, la page affiche « Bientôt disponible ».'),
            ]),
            Section::make('Affichage')->columns(3)->columnSpanFull()->schema([
                TextInput::make('slug')->label('Adresse du téléchargement')->required()->maxLength(120)
                    ->prefix('/documents/')->suffix('/telecharger')->alphaDash()->unique(ignoreRecord: true)
                    ->helperText('Ne plus la changer une fois le document diffusé.'),
                Select::make('icone')->label('Icône')->required()->searchable()->default('file-text')
                    ->options(Icones::options()),
                Toggle::make('publie')->label('Publié')->default(true)->inline(false),
            ]),
        ]);
    }
}
