<?php

namespace App\Filament\Concerns;

use App\Support\ExportCsv;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;

/** Export Excel d'une liste de dossiers (données personnelles) : confirmation avec le nombre de lignes, trace au journal. */
trait ExporteDossiers
{
    /** @param  array<string, callable(mixed): mixed>  $colonnes
     * @param  list<string>  $relations */
    protected function actionExporter(string $nom, array $relations, array $colonnes): Action
    {
        return Action::make('exporter')
            ->label('Exporter (Excel)')
            ->icon(Heroicon::OutlinedArrowDownTray)
            ->color('gray')
            ->requiresConfirmation()
            ->modalHeading('Exporter la liste affichée')
            ->modalDescription(fn () => 'Le fichier contiendra '.$this->getFilteredTableQuery()->count().' dossier(s) avec les noms, téléphones et adresses e-mail (filtres et onglet en cours appliqués). Gardez-le en lieu sûr et supprimez-le après usage. L’export est inscrit au journal des opérations.')
            ->modalSubmitActionLabel('Exporter')
            ->action(function () use ($nom, $relations, $colonnes) {
                activity('donnees-personnelles')->event('export')
                    ->withProperties(['attributes' => ['liste' => $nom, 'dossiers' => $this->getFilteredTableQuery()->count()]])
                    ->log('Export de la liste : '.$nom);

                return ExportCsv::telecharger($nom, $this->getFilteredTableQuery()->with($relations), $colonnes);
            });
    }
}
