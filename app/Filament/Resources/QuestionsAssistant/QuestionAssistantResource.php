<?php

namespace App\Filament\Resources\QuestionsAssistant;

use App\Filament\Concerns\LibellesFrancais;
use App\Filament\Resources\QuestionFaqs\QuestionFaqResource;
use App\Filament\Resources\QuestionsAssistant\Pages\ListQuestionsAssistant;
use App\Models\QuestionAssistant;
use App\Models\QuestionFaq;
use App\Support\Icones;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use UnitEnum;

/**
 * Questions posées à l'assistant du site (sans donnée personnelle) : réponse proposée de la FAQ, avis du visiteur ;
 * « Ajouter à la FAQ » pour une question sans réponse, « Marquer comme traitée ». Lecture seule sinon.
 */
class QuestionAssistantResource extends Resource
{
    use LibellesFrancais;

    protected static ?string $model = QuestionAssistant::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftRight;

    protected static string|UnitEnum|null $navigationGroup = 'Relation client';

    protected static ?int $navigationSort = 20;

    protected static ?string $modelLabel = 'question de l’assistant';

    protected static ?string $pluralModelLabel = 'questions de l’assistant';

    protected static ?string $navigationLabel = 'Questions de l’assistant';

    protected static ?string $slug = 'questions-assistant';

    public static function getNavigationBadge(): ?string
    {
        $nombre = QuestionAssistant::aTraiter()->count();

        return $nombre ? (string) $nombre : null;
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Questions sans réponse ou réponses jugées pas utiles, à regarder';
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('created_at')->label('Posée le')->dateTime('d/m/Y H:i')->sortable(),
                TextColumn::make('question')->label('Question du visiteur')->wrap()
                    ->searchable(query: fn (Builder $query, string $search) => $query->whereContient('question', $search)),
                TextColumn::make('questionFaq.question')->label('Réponse proposée (FAQ)')->wrap()->placeholder('Aucune réponse trouvée')
                    ->formatStateUsing(fn (QuestionAssistant $record) => $record->questionFaq?->getTranslation('question', 'fr')),
                TextColumn::make('utile')->label('Avis')->badge()->placeholder('—')
                    ->formatStateUsing(fn (?bool $state) => $state ? 'Utile' : 'Pas utile')
                    ->color(fn (?bool $state) => $state ? 'success' : 'danger'),
                TextColumn::make('traitee')->label('État')->badge()
                    ->formatStateUsing(fn (bool $state) => $state ? 'Traitée' : 'À voir')
                    ->color(fn (bool $state) => $state ? 'gray' : 'warning'),
                TextColumn::make('langue')->label('Langue')->formatStateUsing(fn (string $state) => strtoupper($state))->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('page')->label('Page')->placeholder('—')->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Filter::make('periode')->label('7 derniers jours')
                    ->query(fn (Builder $query) => $query->where('created_at', '>=', now()->subDays(7))),
            ])
            ->recordActions([
                self::actionAjouterFaq(),
                Action::make('traiter')->label('Traitée')->tooltip('Marquer comme traitée (elle quitte l’onglet À voir)')->icon(Heroicon::OutlinedCheck)->color('gray')
                    ->visible(fn (QuestionAssistant $record) => ! $record->traitee && static::canEdit($record))
                    ->action(fn (QuestionAssistant $record) => $record->update(['traitee' => true])),
            ])
            ->toolbarActions([BulkActionGroup::make([
                BulkAction::make('traiter')->label('Marquer comme traitées')->icon(Heroicon::OutlinedCheck)
                    ->authorize(fn () => static::canEdit(new QuestionAssistant))
                    ->action(fn (Collection $records) => QuestionAssistant::whereKey($records->modelKeys())->update(['traitee' => true]))
                    ->deselectRecordsAfterCompletion(),
                DeleteBulkAction::make(),
            ])]);
    }

    /** Crée une question de la FAQ à partir de la question du visiteur (droit de création de la FAQ). */
    private static function actionAjouterFaq(): Action
    {
        return Action::make('ajouterFaq')->label('Ajouter à la FAQ')->icon(Heroicon::OutlinedPlusCircle)
            ->visible(fn (QuestionAssistant $record) => ! $record->traitee && QuestionFaqResource::canCreate())
            ->modalHeading('Ajouter à la FAQ')
            ->modalDescription('La question et sa réponse seront données par l’assistant aux prochains visiteurs et, si elle est publiée, affichées sur la page FAQ.')
            ->modalSubmitActionLabel('Ajouter à la FAQ')
            ->fillForm(fn (QuestionAssistant $record) => ['question' => $record->question, 'publie' => true, 'icone' => 'info'])
            ->schema([
                TextInput::make('question')->label('Question (telle qu’elle apparaîtra)')->required()->maxLength(200),
                Textarea::make('reponse')->label('Réponse')->required()->rows(5)->maxLength(2000)
                    ->helperText('Texte simple. Mots entre accolades possibles : {telephone}, {horaires_phrase}, {agences}…'),
                Select::make('theme')->label('Thème')->options(QuestionFaq::THEMES)->required()->native(false),
                Select::make('icone')->label('Icône')->options(Icones::options())->required()->searchable(),
                Toggle::make('publie')->label('Publiée'),
            ])
            ->action(function (QuestionAssistant $record, array $data) {
                $faq = QuestionFaq::create([
                    'question' => ['fr' => $data['question']], 'reponse' => ['fr' => $data['reponse']],
                    'theme' => $data['theme'], 'icone' => $data['icone'], 'publie' => (bool) $data['publie'],
                    'accueil' => false, 'ordre' => (int) QuestionFaq::max('ordre') + 1,
                ]);
                $record->update(['traitee' => true]);
                Notification::make()->success()->title('Question ajoutée à la FAQ')
                    ->body($faq->publie ? 'L’assistant la propose dès maintenant.' : 'Elle est enregistrée non publiée : publiez-la dans Contenus › FAQ.')->send();
            });
    }

    public static function getPages(): array
    {
        return ['index' => ListQuestionsAssistant::route('/')];
    }
}
