<?php

namespace App\Filament\Resources\Articles;

use App\Filament\Concerns\LibellesFrancais;
use App\Filament\Resources\Articles\Pages\CreateArticle;
use App\Filament\Resources\Articles\Pages\EditArticle;
use App\Filament\Resources\Articles\Pages\EditeurArticle;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use App\Filament\Resources\Articles\Pages\ListArticles;
use App\Filament\Resources\Articles\Schemas\ArticleForm;
use App\Filament\Resources\Articles\Tables\ArticlesTable;
use App\Models\Article;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use LaraZeus\SpatieTranslatable\Resources\Concerns\Translatable;
use UnitEnum;

/** Actualités : pages /actualites et /actualites/{slug}. */
class ArticleResource extends Resource
{
    use LibellesFrancais, Translatable;

    protected static ?string $model = Article::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedNewspaper;

    protected static string|UnitEnum|null $navigationGroup = 'Site web';

    protected static ?int $navigationSort = 40;

    protected static ?string $modelLabel = 'actualité';

    protected static ?string $pluralModelLabel = 'actualités';

    protected static ?string $slug = 'actualites';

    protected static ?string $recordTitleAttribute = 'titre';

    /** Recherche globale du back office (en haut de l'écran) : champs cherchés, sans distinction de majuscules ni d'accents. */
    public static function getGloballySearchableAttributes(): array
    {
        return ['titre', 'resume', 'slug'];
    }

    public static function getGlobalSearchResultDetails(\Illuminate\Database\Eloquent\Model $record): array
    {
        return ['Catégorie' => $record->libelleCategorie(), 'État' => $record->publie ? 'Publiée' : 'Brouillon'];
    }

    /** Les éléments à la corbeille ne sortent pas dans la recherche globale. */
    public static function getGlobalSearchEloquentQuery(): \Illuminate\Database\Eloquent\Builder
    {
        return parent::getGlobalSearchEloquentQuery()->withoutTrashed();
    }

    public static function form(Schema $schema): Schema
    {
        return ArticleForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ArticlesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListArticles::route('/'),
            'create' => CreateArticle::route('/create'),
            'edit' => EditArticle::route('/{record}/edit'),
            'editeur' => EditeurArticle::route('/{record}/editeur'),
        ];
    }

    /** Corbeille comprise : les onglets de la liste choisissent. */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->withoutGlobalScopes([SoftDeletingScope::class]);
    }
}
