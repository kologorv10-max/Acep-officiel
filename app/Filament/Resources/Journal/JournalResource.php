<?php

namespace App\Filament\Resources\Journal;

use App\Filament\Resources\Journal\Pages\ListJournal;
use App\Models\User;
use App\Support\Journal;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Models\Activity;
use UnitEnum;

/**
 * Journal des opérations, en lecture seule :
 * qui a fait quoi, quand, sur quel élément, avec le détail des champs modifiés. Conservé 365 jours
 * (activitylog:clean). Aucune création, modification ni suppression possible.
 */
class JournalResource extends Resource
{
    use \App\Filament\Concerns\LibellesFrancais;

    protected static ?string $model = Activity::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static string|UnitEnum|null $navigationGroup = 'Administration';

    protected static ?int $navigationSort = 40;

    protected static ?string $navigationLabel = 'Journal des opérations';

    protected static ?string $modelLabel = 'opération';

    protected static ?string $pluralModelLabel = 'journal des opérations';

    protected static ?string $slug = 'journal';

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['causer', 'subject']))
            ->columns([
                TextColumn::make('created_at')->label('Date')->dateTime('d/m/Y H:i')->sortable()
                    ->description(fn (Activity $record) => $record->created_at?->diffForHumans()),
                TextColumn::make('causer.name')->label('Auteur')
                    ->state(fn (Activity $record) => Journal::auteur($record))
                    ->color(fn (Activity $record) => $record->causer_id ? null : 'gray'),
                TextColumn::make('event')->label('Action')->badge()
                    ->state(fn (Activity $record) => Journal::action($record))
                    ->color(fn (Activity $record) => match ($record->event) {
                        'deleted', 'effacement' => 'danger',
                        'roles', 'parametres', 'export' => 'warning',
                        'created' => 'success',
                        default => 'gray',
                    }),
                TextColumn::make('subject_type')->label('Élément')
                    ->state(fn (Activity $record) => Journal::element($record))
                    ->description(fn (Activity $record) => $record->subject_type ? Journal::type($record->subject_type) : null)
                    ->wrap(),
            ])
            ->filters([
                // Par défaut, les actions du personnel : les dépôts du site public sont aussi dans les registres
                TernaryFilter::make('origine')->label('Origine')
                    ->trueLabel('Personnel du back office')
                    ->falseLabel('Site public et tâches automatiques')
                    ->placeholder('Toutes')
                    ->default(true)
                    ->queries(
                        true: fn (Builder $query) => $query->whereNotNull('causer_id'),
                        false: fn (Builder $query) => $query->whereNull('causer_id'),
                        blank: fn (Builder $query) => $query,
                    ),
                SelectFilter::make('causer_id')->label('Auteur')
                    ->options(fn () => User::orderBy('name')->pluck('name', 'id')->all())
                    ->searchable()
                    ->query(fn (Builder $query, array $data) => $query->when($data['value'] ?? null, fn ($q, $id) => $q->where('causer_type', (new User)->getMorphClass())->where('causer_id', $id))),
                SelectFilter::make('subject_type')->label('Type d\'élément')
                    ->options(fn () => Activity::query()->whereNotNull('subject_type')->distinct()->pluck('subject_type')
                        ->mapWithKeys(fn (string $classe) => [$classe => Journal::type($classe)])->sort()->all()),
                SelectFilter::make('event')->label('Action')->options(Journal::ACTIONS),
                SelectFilter::make('log_name')->label('Domaine')->options(Journal::JOURNAUX),
                Filter::make('periode')
                    ->schema([
                        DatePicker::make('du')->label('Du'),
                        DatePicker::make('au')->label('Au'),
                    ])
                    ->query(fn (Builder $query, array $data) => $query
                        ->when($data['du'] ?? null, fn ($q, $d) => $q->whereDate('created_at', '>=', $d))
                        ->when($data['au'] ?? null, fn ($q, $d) => $q->whereDate('created_at', '<=', $d)))
                    ->indicateUsing(fn (array $data) => array_filter([
                        ($data['du'] ?? null) ? 'Du '.\Illuminate\Support\Carbon::parse($data['du'])->format('d/m/Y') : null,
                        ($data['au'] ?? null) ? 'Au '.\Illuminate\Support\Carbon::parse($data['au'])->format('d/m/Y') : null,
                    ])),
            ])
            ->recordActions([
                Action::make('detail')
                    ->label('Détail')
                    ->icon(Heroicon::OutlinedEye)
                    ->color('gray')
                    ->modalHeading(fn (Activity $record) => Journal::action($record).' — '.Journal::element($record))
                    ->modalDescription(fn (Activity $record) => Journal::auteur($record).', le '.$record->created_at?->translatedFormat('j F Y à H:i'))
                    ->modalContent(fn (Activity $record) => view('filament.journal.detail', ['lignes' => Journal::changements($record)]))
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Fermer'),
            ])
            ->recordAction('detail')
            ->paginated([25, 50, 100]);
    }

    public static function getBreadcrumb(): string
    {
        return 'Journal des opérations';
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return [
            'index' => ListJournal::route('/'),
        ];
    }
}
