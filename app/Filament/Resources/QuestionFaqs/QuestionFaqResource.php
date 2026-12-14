<?php

namespace App\Filament\Resources\QuestionFaqs;

use App\Filament\Concerns\LibellesFrancais;
use App\Filament\Resources\QuestionFaqs\Pages\CreateQuestionFaq;
use App\Filament\Resources\QuestionFaqs\Pages\EditQuestionFaq;
use App\Filament\Resources\QuestionFaqs\Pages\ListQuestionFaqs;
use App\Filament\Resources\QuestionFaqs\Schemas\QuestionFaqForm;
use App\Filament\Resources\QuestionFaqs\Tables\QuestionFaqsTable;
use App\Models\QuestionFaq;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use LaraZeus\SpatieTranslatable\Resources\Concerns\Translatable;
use UnitEnum;

/** Questions fréquentes : page /faq, bloc FAQ de l'accueil, assistant du site. */
class QuestionFaqResource extends Resource
{
    use LibellesFrancais, Translatable;

    protected static ?string $model = QuestionFaq::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedQuestionMarkCircle;

    protected static string|UnitEnum|null $navigationGroup = 'Contenus';

    protected static ?int $navigationSort = 30;

    protected static ?string $modelLabel = 'question';

    protected static ?string $pluralModelLabel = 'questions fréquentes';

    protected static ?string $navigationLabel = 'FAQ';

    protected static ?string $slug = 'faq';

    protected static ?string $recordTitleAttribute = 'question';

    public static function form(Schema $schema): Schema
    {
        return QuestionFaqForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return QuestionFaqsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListQuestionFaqs::route('/'),
            'create' => CreateQuestionFaq::route('/create'),
            'edit' => EditQuestionFaq::route('/{record}/edit'),
        ];
    }
}
