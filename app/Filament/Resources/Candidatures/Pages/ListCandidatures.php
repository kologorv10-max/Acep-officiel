<?php

namespace App\Filament\Resources\Candidatures\Pages;

use App\Filament\Concerns\ExporteDossiers;
use App\Filament\Resources\Candidatures\CandidatureResource;
use App\Models\Candidature;
use Filament\Resources\Pages\ListRecords;

class ListCandidatures extends ListRecords
{
    use ExporteDossiers;

    protected static string $resource = CandidatureResource::class;

    protected function getHeaderActions(): array
    {
        return [
            $this->actionExporter('candidatures', ['offre', 'responsable'], [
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
            ]),
        ];
    }
}
