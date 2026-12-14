<?php

namespace App\Filament\Resources\Redirections\Pages;

use App\Filament\Resources\Redirections\RedirectionResource;
use App\Models\Redirection;
use App\Support\ExportCsv;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;

class ListRedirections extends ListRecords
{
    protected static string $resource = RedirectionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // Table de correspondance à remettre à ACEP (§5.3) et suivi des visites après la bascule
            Action::make('exporter')
                ->label('Exporter (Excel)')
                ->icon(Heroicon::OutlinedArrowDownTray)
                ->color('gray')
                ->action(fn () => ExportCsv::telecharger('redirections', $this->getFilteredTableQuery(), [
                    'Ancienne adresse' => fn (Redirection $r) => $r->source,
                    'Nouvelle adresse' => fn (Redirection $r) => $r->urlDestination(),
                    'Code' => fn (Redirection $r) => $r->code,
                    'Active' => fn (Redirection $r) => $r->actif ? 'oui' : 'non',
                    'Visites' => fn (Redirection $r) => $r->visites,
                    'Dernière visite' => fn (Redirection $r) => $r->derniere_visite_le,
                    'Note' => fn (Redirection $r) => $r->note,
                ])),
            CreateAction::make(),
        ];
    }
}
