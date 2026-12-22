<?php

namespace App\Filament\Widgets;

use App\Enums\TypeDemande;
use App\Models\Demande;
use App\Support\SyntheseBackOffice as S;
use Filament\Support\RawJs;
use Filament\Widgets\ChartWidget;

/** Demandes déposées sur le site les 30 derniers jours, par jour et par nature (barres empilées). */
class ActiviteDemandes extends ChartWidget
{
    protected ?string $heading = 'Demandes des 30 derniers jours';

    protected ?string $maxHeight = '260px';

    protected int|string|array $columnSpan = ['default' => 'full', 'xl' => 8];

    protected static ?int $sort = 3;

    protected static bool $isDiscovered = false;

    protected static bool $isLazy = false;

    /** Couleur de chaque nature (charte ACEP ; le signalement en orange, comme dans les listes). */
    public const COULEURS = [
        'rappel' => '#64CAB8', 'credit' => '#2F7666', 'compte' => '#A6DFD3', 'contact' => '#C9D2CF', 'signalement' => '#F59E0B',
    ];

    public static function canView(): bool
    {
        return auth()->user()?->can('viewAny', Demande::class) ?? false;
    }

    public function getDescription(): ?string
    {
        $total = array_sum(array_map('array_sum', S::demandesParNature()['series']));

        return $total.' demande'.($total > 1 ? 's' : '').' reçue'.($total > 1 ? 's' : '').', par nature';
    }

    protected function getData(): array
    {
        $donnees = S::demandesParNature();

        return [
            'labels' => $donnees['jours'],
            'datasets' => collect(TypeDemande::cases())->map(fn (TypeDemande $t) => [
                'label' => $t->getLabel(),
                'data' => $donnees['series'][$t->value],
                'backgroundColor' => self::COULEURS[$t->value] ?? '#94A3B8',
                'borderRadius' => 4,
                'maxBarThickness' => 18,
                'stack' => 'demandes',
            ])->values()->all(),
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getOptions(): RawJs
    {
        return RawJs::make(<<<'JS'
        {
            plugins: { legend: { position: 'bottom', labels: { usePointStyle: true, pointStyle: 'rectRounded', boxWidth: 8, boxHeight: 8, padding: 10, font: { size: 11.5 } } } },
            scales: {
                x: { stacked: true, grid: { display: false }, ticks: { maxRotation: 0, autoSkipPadding: 14 } },
                y: { stacked: true, beginAtZero: true, ticks: { precision: 0 }, grid: { color: 'rgba(16,35,30,.06)' } },
            },
        }
        JS);
    }
}
