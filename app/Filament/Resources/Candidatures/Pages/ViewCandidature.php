<?php

namespace App\Filament\Resources\Candidatures\Pages;

use App\Enums\StatutCandidature;
use App\Filament\Resources\Candidatures\CandidatureResource;
use App\Models\Candidature;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;

/** Suivi interne d'une candidature (non visible du candidat) : état, responsable, note. */
class ViewCandidature extends ViewRecord
{
    protected static string $resource = CandidatureResource::class;

    public function getTitle(): string
    {
        return 'Candidature '.$this->record->numero;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('suivre')
                ->label('Mettre à jour')
                ->icon(Heroicon::OutlinedArrowRightCircle)
                ->visible(fn () => auth()->user()->can('update', $this->record))
                ->fillForm(fn (Candidature $record) => $record->only(['statut', 'responsable_id']))
                ->schema([
                    Select::make('statut')->label('État')->options(StatutCandidature::class)->required()->native(false),
                    Select::make('responsable_id')->label('Responsable')->searchable()
                        ->options(fn () => User::role(['rh', 'general', 'super_admin'])->where('actif', true)->orderBy('name')->pluck('name', 'id')),
                    Textarea::make('note')->label('Ajouter une note interne')->rows(4)->maxLength(2000)->helperText('Ajoutée aux notes précédentes avec la date et votre nom. Jamais visible du candidat.'),
                ])
                ->action(function (array $data, Candidature $record) {
                    $record->update(['statut' => $data['statut'], 'responsable_id' => $data['responsable_id'] ?? null]);
                    if (filled($data['note'] ?? null)) {
                        $record->noter($data['note'], auth()->user());
                    }
                    Notification::make()->title('Candidature mise à jour')->success()->send();
                }),
        ];
    }
}
