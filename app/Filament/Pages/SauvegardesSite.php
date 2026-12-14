<?php

namespace App\Filament\Pages;

use App\Support\Sauvegardes;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Artisan;
use Throwable;
use UnitEnum;

/**
 * Sauvegardes : archives disponibles, dernier test de restauration, lancement manuel.
 * Les archives ne sont pas téléchargeables depuis le back office (elles contiennent toutes les données
 * personnelles) : la restauration se fait sur le serveur (doc/exploitation.md).
 */
class SauvegardesSite extends Page
{
    public const ROLES = ParametresDuSite::ROLES;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCircleStack;

    protected static string|UnitEnum|null $navigationGroup = 'Administration';

    protected static ?int $navigationSort = 30;

    protected static ?string $navigationLabel = 'Sauvegardes';

    protected static ?string $title = 'Sauvegardes';

    protected static ?string $slug = 'sauvegardes';

    protected string $view = 'filament.pages.sauvegardes';

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->hasAnyRole(self::ROLES);
    }

    /** @return Collection<int, array{date: \Illuminate\Support\Carbon, taille: string}>|null null si le disque est inaccessible */
    public function archives(): ?Collection
    {
        try {
            return Sauvegardes::destination()->backups()->map(fn ($b) => [
                'date' => $b->date(),
                'taille' => number_format($b->sizeInBytes() / 1048576, 1, ',', ' ').' Mo',
            ])->values();
        } catch (Throwable) {
            return null;
        }
    }

    public function dernierTest(): ?array
    {
        return Sauvegardes::dernierTest();
    }

    protected function getHeaderActions(): array
    {
        $lancer = function (string $commande, string $succes, string $echec) {
            $code = Artisan::call($commande);
            $code === 0
                ? Notification::make()->title($succes)->success()->send()
                : Notification::make()->title($echec)->body(str(Artisan::output())->limit(500))->danger()->send();
        };

        return [
            Action::make('sauvegarder')
                ->label('Sauvegarder maintenant')
                ->icon(Heroicon::OutlinedArrowDownOnSquare)
                ->requiresConfirmation()
                ->modalDescription('La base et les fichiers déposés sont archivés. Cela peut prendre une minute.')
                ->action(fn () => $lancer('backup:run', 'Sauvegarde terminée', 'La sauvegarde a échoué')),
            Action::make('tester')
                ->label('Tester la restauration')
                ->icon(Heroicon::OutlinedShieldCheck)
                ->color('gray')
                ->requiresConfirmation()
                ->modalDescription('La dernière sauvegarde est restaurée dans une base temporaire, contrôlée puis supprimée. Le site n\'est pas modifié.')
                ->action(fn () => $lancer('sauvegarde:tester', 'Test de restauration réussi', 'Le test de restauration a échoué')),
        ];
    }
}
