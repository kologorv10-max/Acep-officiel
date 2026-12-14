<?php

namespace App\Filament\Pages;

use App\Support\Statistiques;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

/**
 * Site web › Statistiques : fréquentation du site public mesurée par le serveur (App\Support\Statistiques : sans
 * cookie, sans script ni service extérieur, sans adresse IP conservée) ; demandes et questions de l'assistant de la
 * même période.
 */
class StatistiquesSite extends Page
{
    public const ROLES = ['super_admin', 'general', 'communication'];

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected static string|UnitEnum|null $navigationGroup = 'Site web';

    protected static ?int $navigationSort = 70;

    protected static ?string $navigationLabel = 'Statistiques';

    protected static ?string $title = 'Statistiques de fréquentation';

    protected static ?string $slug = 'statistiques';

    protected string $view = 'filament.pages.statistiques';

    /** Période affichée (clé de Statistiques::PERIODES), gardée dans l'adresse. */
    public string $periode = '30';

    protected $queryString = ['periode'];

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->hasAnyRole(self::ROLES);
    }

    public function jours(): int
    {
        return Statistiques::PERIODES[$this->periode][1] ?? 30;
    }

    public function choisirPeriode(string $periode): void
    {
        $this->periode = array_key_exists($periode, Statistiques::PERIODES) ? $periode : '30';
    }

    public function getSubheading(): ?string
    {
        return 'Comptées par le site lui-même, sans cookie ni service extérieur : les robots et le personnel connecté au back office ne sont pas comptés.';
    }

    protected function getViewData(): array
    {
        $jours = $this->jours();
        $serie = Statistiques::serie($jours);

        return [
            'totaux' => Statistiques::totaux($jours),
            'serie' => $serie,
            'max' => max(1, ...array_map(fn ($p) => $p[2], $serie)),
            'pages' => Statistiques::repartition($jours, 'chemin', 15),
            'sources' => Statistiques::repartition($jours, 'source', 10, sansInterne: true),
            'appareils' => Statistiques::repartition($jours, 'appareil', 3),
            'langues' => Statistiques::repartition($jours, 'langue', 2),
        ];
    }
}
