<?php

namespace App\Filament\Pages;

use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Artisan;
use Spatie\Health\Commands\RunHealthChecksCommand;
use Spatie\Health\ResultStores\ResultStore;
use Spatie\Health\ResultStores\StoredCheckResults\StoredCheckResults;
use UnitEnum;

/**
 * Administration › Surveillance (EX 4.13.1, repris d'Acep-Burkina) : derniers résultats des contrôles de
 * spatie/laravel-health, lancés toutes les 5 minutes par le planificateur. Les échecs sont aussi envoyés par e-mail à
 * l'équipe technique et dans la cloche ; /sante donne l'état sans détail à une sonde externe.
 */
class Supervision extends Page
{
    /** Mêmes rôles que les Paramètres du site et les sauvegardes. */
    public const ROLES = ParametresDuSite::ROLES;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedHeart;

    protected static string|UnitEnum|null $navigationGroup = 'Administration';

    protected static ?int $navigationSort = 35;

    protected static ?string $navigationLabel = 'Surveillance';

    protected static ?string $title = 'Surveillance du site';

    protected static ?string $slug = 'surveillance';

    protected string $view = 'filament.pages.supervision';

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->hasAnyRole(self::ROLES);
    }

    public function resultats(): ?StoredCheckResults
    {
        return app(ResultStore::class)->latestResults();
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('relancer')
                ->label('Relancer les contrôles')
                ->icon(Heroicon::OutlinedArrowPath)
                ->action(function () {
                    Artisan::call(RunHealthChecksCommand::class, ['--no-notification' => true]);
                    Notification::make()->title('Contrôles relancés')->success()->send();
                }),
        ];
    }
}
