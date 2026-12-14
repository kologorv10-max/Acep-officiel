<?php

namespace App\Filament\Resources\Journal\Pages;

use App\Filament\Resources\Journal\JournalResource;
use App\Support\Journal;
use App\Support\ExportCsv;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Spatie\Activitylog\Models\Activity;

class ListJournal extends ListRecords
{
    protected static string $resource = JournalResource::class;

    public function getTitle(): string|Htmlable
    {
        return 'Journal des opérations';
    }

    public function getSubheading(): ?string
    {
        return 'Qui a fait quoi et quand dans le back office et sur les dossiers. Lecture seule, conservé 365 jours.';
    }

    protected function getHeaderActions(): array
    {
        return [
            // Pièce à fournir en cas de contrôle : la liste filtrée, avec le détail des changements
            Action::make('exporter')
                ->label('Exporter (Excel)')
                ->icon(Heroicon::OutlinedArrowDownTray)
                ->color('gray')
                ->action(fn () => ExportCsv::telecharger('journal-operations', $this->getFilteredSortedTableQuery()->with(['causer', 'subject']), [
                    'Date' => fn (Activity $a) => $a->created_at?->format('d/m/Y H:i:s'),
                    'Auteur' => fn (Activity $a) => Journal::auteur($a),
                    'Action' => fn (Activity $a) => Journal::action($a),
                    'Type d\'élément' => fn (Activity $a) => Journal::type($a->subject_type),
                    'Élément' => fn (Activity $a) => Journal::element($a),
                    'Changements' => fn (Activity $a) => collect(Journal::changements($a))
                        ->map(fn (array $l) => $l['champ'].' : '.($l['avant'] !== null ? $l['avant'].' → ' : '').$l['apres'])
                        ->join(' | '),
                ])),
        ];
    }
}
