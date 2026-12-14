<?php

namespace App\Filament\Pages;

use App\Support\TextesSite;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Text;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;
use UnitEnum;

/**
 * Apparence › Textes du site : les textes fixes du site (boutons, libellés des formulaires, messages, en-tête et pied
 * de page), modifiables sans développeur (App\Support\TextesSite). Les textes des pages se modifient dans l'éditeur
 * visuel, les menus dans Apparence › Menus.
 */
class TextesDuSite extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedLanguage;

    protected static string|UnitEnum|null $navigationGroup = 'Apparence';

    protected static ?int $navigationSort = 20;

    protected static ?string $navigationLabel = 'Textes du site';

    protected static ?string $title = 'Textes du site';

    protected static ?string $slug = 'textes-du-site';

    protected string $view = 'filament.pages.textes-du-site';

    /** Communication (textes), administration générale et technique. */
    public const ROLES = ['super_admin', 'general', 'communication', 'technique'];

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->hasAnyRole(self::ROLES);
    }

    public function getSubheading(): ?string
    {
        return 'Les textes fixes du site : boutons, libellés et messages des formulaires, en-tête et pied de page, simulateurs. Les textes des pages se modifient dans l’éditeur (Pages), les menus dans Apparence › Menus.';
    }

    public function table(Table $table): Table
    {
        return $table
            ->records(function (?string $search, array $filters, int $page, int $recordsPerPage): LengthAwarePaginator {
                $lignes = TextesSite::catalogue()
                    ->when(filled($zone = $filters['zone']['value'] ?? null), fn ($l) => $l->where('zone', $zone))
                    ->when(($filters['etat']['value'] ?? null) === 'modifies', fn ($l) => $l->where('modifie', true))
                    ->when(filled($search), fn ($l) => $l->filter(fn (array $t) => Str::contains(
                        Str::ascii(Str::lower($t['fr'].' '.$t['fr_origine'].' '.$t['en'])), Str::ascii(Str::lower($search)))))
                    // Clé de ligne : empreinte du texte d'origine
                    ->keyBy(fn (array $t) => sha1($t['cle']));

                return new LengthAwarePaginator($lignes->forPage($page, $recordsPerPage), $lignes->count(), $recordsPerPage, $page);
            })
            ->searchable()
            ->paginated([25, 50, 100])
            ->defaultPaginationPageOption(25)
            ->columns([
                TextColumn::make('fr')->label('Texte affiché sur le site')->wrap()->width('40%')
                    ->description(fn (array $record) => $record['fr'] !== $record['fr_origine'] ? 'À l’origine : '.$record['fr_origine'] : null),
                TextColumn::make('en')->label('Version anglaise (/en)')->wrap()->width('32%')
                    ->description(fn (array $record) => $record['en_modifie'] ? 'À l’origine : '.$record['en_origine'] : null),
                TextColumn::make('zone')->label('Où')->badge()->color('gray')->wrap(),
                TextColumn::make('etat')->label('État')->badge()->color('warning')
                    ->state(fn (array $record) => $record['modifie'] ? 'Modifié' : 'D’origine')
                    ->color(fn (array $record) => $record['modifie'] ? 'warning' : 'gray'),
            ])
            ->filters([
                SelectFilter::make('zone')->label('Rubrique')->options(array_combine(array_keys(TextesSite::ZONES), array_keys(TextesSite::ZONES)) + ['Autres textes' => 'Autres textes']),
                SelectFilter::make('etat')->label('État')->options(['modifies' => 'Modifiés au back office']),
            ])
            ->recordActions([
                Action::make('modifier')->label('Modifier')->icon(Heroicon::OutlinedPencilSquare)
                    ->modalHeading('Modifier un texte du site')
                    ->modalSubmitActionLabel('Enregistrer')
                    ->fillForm(fn (array $record) => ['fr' => $record['fr'], 'en' => $record['en']])
                    ->schema(fn (array $record) => [
                        Text::make('À l’origine : « '.$record['fr_origine'].' »'),
                        ...(TextesSite::parametres($record['fr_origine']) ? [Text::make('Gardez tels quels les mots précédés de deux-points ('.implode(', ', TextesSite::parametres($record['fr_origine'])).') : le site les remplace par une valeur (nombre, nom…).')] : []),
                        Textarea::make('fr')->label('Texte (français)')->rows(2)->required()->maxLength(500)
                            ->rule(fn () => $this->regleParametres($record['fr_origine'])),
                        Textarea::make('en')->label('Version anglaise')->rows(2)->maxLength(500)
                            ->helperText(filled($record['en_origine']) ? 'À l’origine : « '.$record['en_origine'].' ». Vide = traduction d’origine.' : 'Vide = texte français.')
                            ->rule(fn () => $this->regleParametres($record['fr_origine'])),
                    ])
                    ->action(function (array $record, array $data) {
                        TextesSite::modifier($record['cle'], $data['fr'], $data['en'] ?? null);
                        Notification::make()->success()->title('Texte enregistré')->body('Il s’affiche sur le site dès maintenant.')->send();
                    }),
                Action::make('retablir')->label('Rétablir l’origine')->icon(Heroicon::OutlinedArrowUturnLeft)->color('gray')
                    ->visible(fn (array $record) => $record['modifie'])
                    ->requiresConfirmation()
                    ->modalDescription('Le texte d’origine du site revient.')
                    ->action(fn (array $record) => TextesSite::modifier($record['cle'], null, null)),
            ]);
    }

    /** Les paramètres du texte d'origine (:n…) doivent rester dans le texte modifié. */
    private function regleParametres(string $origine): \Closure
    {
        return function (string $attribut, $valeur, \Closure $echec) use ($origine) {
            if (filled($valeur) && TextesSite::parametres((string) $valeur) !== TextesSite::parametres($origine)) {
                $echec('Gardez les mots précédés de deux-points du texte d’origine : '.(implode(', ', TextesSite::parametres($origine)) ?: 'aucun').'.');
            }
        };
    }
}
