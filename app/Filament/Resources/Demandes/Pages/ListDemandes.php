<?php

namespace App\Filament\Resources\Demandes\Pages;

use App\Enums\StatutDemande;
use App\Enums\TypeDemande;
use App\Filament\Resources\Demandes\DemandeResource;
use App\Models\Demande;
use App\Support\ExportCsv;
use App\Support\SimulationRappel;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;

/** Onglets par nature de dossier (pastille : dossiers reçus, à prendre en charge) et export Excel de la liste filtrée. */
class ListDemandes extends ListRecords
{
    protected static string $resource = DemandeResource::class;

    public function getTabs(): array
    {
        $recues = fn (?TypeDemande $type) => fn () => Demande::where('statut', StatutDemande::Recue)
            ->when($type, fn (Builder $q) => $q->where('type', $type))->count() ?: null;

        $onglets = ['toutes' => Tab::make('Toutes')->badge($recues(null))->badgeColor('warning')];
        foreach (TypeDemande::cases() as $type) {
            $onglets[$type->value] = Tab::make(match ($type) {
                TypeDemande::Rappel => 'Être rappelé',
                TypeDemande::Credit => 'Crédit',
                TypeDemande::Compte => 'Compte',
                TypeDemande::Contact => 'Contact',
                TypeDemande::Signalement => 'Signalements',
            })->modifyQueryUsing(fn (Builder $query) => $query->where('type', $type))->badge($recues($type))->badgeColor('warning');
        }

        return $onglets;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('exporter')
                ->label('Exporter (Excel)')
                ->icon(Heroicon::OutlinedArrowDownTray)
                ->color('gray')
                ->action(fn () => ExportCsv::telecharger('demandes', $this->getFilteredTableQuery()->with(['agence', 'responsable']), [
                    'Numéro' => fn (Demande $d) => $d->numero,
                    'Déposé le' => fn (Demande $d) => $d->created_at,
                    'Nature' => fn (Demande $d) => $d->type,
                    'État' => fn (Demande $d) => $d->libelleStatut(),
                    'Nom' => fn (Demande $d) => $d->nomComplet(),
                    'Téléphone' => fn (Demande $d) => $d->telephone,
                    'E-mail' => fn (Demande $d) => $d->email,
                    'Agence' => fn (Demande $d) => $d->agence?->nom,
                    'Produit' => fn (Demande $d) => $d->produit,
                    'Montant (FCFA)' => fn (Demande $d) => $d->montant,
                    'Durée (mois)' => fn (Demande $d) => $d->duree_mois,
                    'Message' => fn (Demande $d) => $d->message,
                    'Réponses' => fn (Demande $d) => collect($d->reponses())->map(fn ($v, $l) => "$l : $v")->implode(' ; '),
                    'Simulation' => fn (Demande $d) => collect(SimulationRappel::lignes($d->simulation()))->map(fn ($v, $l) => "$l : $v")->implode(' ; '),
                    'Responsable' => fn (Demande $d) => $d->responsable?->name,
                ])),
        ];
    }
}
