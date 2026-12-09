<?php

namespace App\Filament\Resources\Candidatures\Pages;

use App\Filament\Resources\Candidatures\CandidatureResource;
use App\Models\Candidature;
use App\Support\ExportCsv;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;

class ListCandidatures extends ListRecords
{
    protected static string $resource = CandidatureResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('exporter')
                ->label('Exporter (Excel)')
                ->icon(Heroicon::OutlinedArrowDownTray)
                ->color('gray')
                ->action(fn () => ExportCsv::telecharger('candidatures', $this->getFilteredTableQuery()->with(['offre', 'responsable']), [
                    'Numéro' => fn (Candidature $c) => $c->numero,
                    'Déposée le' => fn (Candidature $c) => $c->created_at,
                    'Poste visé' => fn (Candidature $c) => $c->poste(),
                    'État' => fn (Candidature $c) => $c->statut,
                    'Nom' => fn (Candidature $c) => $c->nomComplet(),
                    'E-mail' => fn (Candidature $c) => $c->email,
                    'Téléphone' => fn (Candidature $c) => $c->telephone,
                    'Ville souhaitée' => fn (Candidature $c) => $c->ville,
                    'Dernier diplôme' => fn (Candidature $c) => $c->diplome,
                    'Responsable' => fn (Candidature $c) => $c->responsable?->name,
                ])),
        ];
    }
}
