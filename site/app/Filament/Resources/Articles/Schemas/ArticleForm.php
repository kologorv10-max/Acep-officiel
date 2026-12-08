<?php

namespace App\Filament\Resources\Articles\Schemas;

use App\Models\Article;
use App\Support\ImagesSite;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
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
                RichEditor::make('contenu')->label('Texte de l’article')->required()
                    ->toolbarButtons([['bold', 'italic', 'underline', 'link'], ['h2', 'h3'], ['bulletList', 'orderedList', 'blockquote'], ['undo', 'redo']])
                    ->helperText('Mise en forme simple : titres, gras, listes, citations, liens.'),
            ]),
            Section::make('Photo')->columns(2)->columnSpanFull()->schema([
                Select::make('image')->label('Photo')->searchable()->options(ImagesSite::options()),
                TextInput::make('image_alt')->label('Description de la photo')->maxLength(160)
                    ->helperText('Lue aux personnes aveugles : décrire ce que montre la photo.'),
            ]),
            Section::make('Publication')->columns(4)->columnSpanFull()->schema([
                Select::make('categorie')->label('Catégorie')->options(Article::CATEGORIES)->required()->native(false),
                DateTimePicker::make('publie_le')->label('Date de publication')->required()->default(now())->seconds(false)
                    ->helperText('Une date future programme la publication.'),
                Toggle::make('a_la_une')->label('À la une')->inline(false)
                    ->helperText('En grand en tête de la page Actualités (la plus récente des actualités à la une).'),
                Toggle::make('publie')->label('Publiée')->default(true)->inline(false),
            ]),
        ]);
    }
}
