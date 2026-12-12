<?php

namespace App\Filament\Resources\Articles\Schemas;

use App\Models\Article;
use App\Models\ImageSite;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class ArticleForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Article')->columnSpanFull()->schema([
                TextInput::make('titre')->label('Titre')->required()->maxLength(160)
                    ->live(onBlur: true)
                    ->afterStateUpdated(function ($state, callable $set, callable $get, string $operation) {
                        if ($operation === 'create' && blank($get('slug'))) {
                            $set('slug', Str::slug((string) $state));
                        }
                    }),
                TextInput::make('slug')->label('Adresse de la page')->required()->maxLength(120)
                    ->prefix('/actualites/')->alphaDash()->unique(ignoreRecord: true)
                    ->helperText('Lettres minuscules, chiffres et tirets. Ne plus la changer une fois l’article diffusé.'),
                Textarea::make('resume')->label('Résumé (carte de la liste)')->rows(2)->maxLength(240),
                Textarea::make('chapo')->label('Chapô (introduction de l’article)')->rows(2)->maxLength(400),
                Text::make(fn (string $operation) => $operation === 'create'
                    ? 'Le texte de l’actualité s’écrit avec l’éditeur visuel, qui s’ouvre après « Créer ».'
                    : 'Le texte de l’actualité s’écrit avec l’éditeur visuel : bouton « Modifier le texte avec l’éditeur » en haut de cet écran.'),
            ]),
            Section::make('Image mise en avant')->columns(2)->columnSpanFull()->schema([
                Select::make('image_id')->label('Photo (médiathèque)')->searchable()->options(fn () => ImageSite::options())
                    ->helperText('Photos de l’écran Médias. Pour une nouvelle photo, déposez-la d’abord dans Médias (ou depuis l’éditeur).'),
                TextInput::make('image_alt')->label('Description de la photo')->maxLength(160)
                    ->helperText('Lue aux personnes aveugles : décrire ce que montre la photo. Vide : description de la photo dans Médias.'),
            ]),
            Section::make('Publication')->columns(4)->columnSpanFull()->schema([
                Select::make('categorie')->label('Catégorie')->options(Article::CATEGORIES)->required()->native(false),
                DateTimePicker::make('publie_le')->label('Date de publication')->required()->default(now())->seconds(false)
                    ->helperText('Une date future programme la publication.'),
                Toggle::make('a_la_une')->label('À la une')->inline(false)
                    ->helperText('En grand en tête de la page Actualités (la plus récente des actualités à la une).'),
                Toggle::make('publie')->label('Publiée')->inline(false)->hiddenOn('create')
                    ->helperText('Le bouton « Publier » de l’éditeur met l’actualité en ligne.'),
            ]),
        ]);
    }
}
