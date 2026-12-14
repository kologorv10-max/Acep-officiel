<?php

namespace App\Filament\Resources\Demandes\Pages;

use App\Enums\StatutDemande;
use App\Filament\Resources\Demandes\DemandeResource;
use App\Models\Demande;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;

/** Traitement d'un dossier : faire avancer (historique, suivi public, e-mail au client), attribuer, note interne. */
class ViewDemande extends ViewRecord
{
    protected static string $resource = DemandeResource::class;

    public function getTitle(): string
    {
        return $this->record->type->getLabel().' '.$this->record->numero;
    }

    protected function getHeaderActions(): array
    {
        $peutTraiter = fn () => auth()->user()->can('update', $this->record);

        return [
            // Joindre le déposant : appel (téléphone ou poste équipé) ou WhatsApp, message prérempli avec le numéro du dossier
            Action::make('appeler')
                ->label('Appeler')
                ->icon(Heroicon::OutlinedPhone)
                ->color('gray')
                ->url(fn (Demande $record) => 'tel:'.$record->telephoneInternational()),
            Action::make('whatsapp')
                ->label('WhatsApp')
                ->icon(Heroicon::OutlinedChatBubbleLeftRight)
                ->color('gray')
                ->url(fn (Demande $record) => $record->lienWhatsapp(), shouldOpenInNewTab: true),
            Action::make('avancer')
                ->label('Faire avancer')
                ->icon(Heroicon::OutlinedArrowRightCircle)
                ->visible($peutTraiter)
                ->modalDescription('L’étape est ajoutée à l’historique. Visible du client : elle apparaît au suivi public et lui est envoyée par e-mail s’il a donné son adresse.')
                ->fillForm(fn (Demande $record) => ['statut' => $record->statut->value, 'visible_client' => true])
                ->schema([
                    Select::make('statut')->label('État')->required()->native(false)
                        ->options(fn (Demande $record) => StatutDemande::optionsPour($record->type)),
                    Textarea::make('commentaire')->label('Commentaire')->rows(3)->maxLength(1000)
                        ->helperText('Message au client si l’étape lui est visible : pas de donnée sensible (montants accordés, motifs de refus détaillés).'),
                    Toggle::make('visible_client')->label('Visible du client'),
                ])
                ->action(function (array $data, Demande $record) {
                    $statut = StatutDemande::from($data['statut']);
                    if ($statut === $record->statut && blank($data['commentaire'] ?? null)) {
                        Notification::make()->title('Rien à enregistrer : changez l’état ou écrivez un commentaire.')->warning()->send();

                        return;
                    }
                    $record->avancer($statut, $data['commentaire'] ?? null, (bool) $data['visible_client'], auth()->user());
                    Notification::make()->title('Dossier mis à jour')->success()->send();
                }),
            Action::make('attribuer')
                ->label('Attribuer')
                ->icon(Heroicon::OutlinedUserPlus)
                ->color('gray')
                ->visible($peutTraiter)
                ->fillForm(fn (Demande $record) => ['responsable_id' => $record->responsable_id])
                ->schema([
                    Select::make('responsable_id')->label('Responsable')->searchable()
                        ->options(fn () => User::role(['reclamations', 'general', 'super_admin'])->orderBy('name')->pluck('name', 'id')),
                ])
                ->action(function (array $data, Demande $record) {
                    $record->update(['responsable_id' => $data['responsable_id'] ?: null]);
                    Notification::make()->title('Responsable enregistré')->success()->send();
                }),
            Action::make('note')
                ->label('Note interne')
                ->icon(Heroicon::OutlinedPencilSquare)
                ->color('gray')
                ->visible($peutTraiter)
                ->fillForm(fn (Demande $record) => ['note_interne' => $record->note_interne])
                ->schema([Textarea::make('note_interne')->label('Note interne')->rows(4)->maxLength(2000)->helperText('Visible uniquement dans le back office.')])
                ->action(function (array $data, Demande $record) {
                    $record->update(['note_interne' => $data['note_interne'] ?: null]);
                    Notification::make()->title('Note enregistrée')->success()->send();
                }),
        ];
    }
}
