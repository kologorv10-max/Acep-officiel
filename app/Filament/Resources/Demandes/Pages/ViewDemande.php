<?php

namespace App\Filament\Resources\Demandes\Pages;

use App\Enums\StatutDemande;
use App\Filament\Resources\Demandes\DemandeResource;
use App\Models\Demande;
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
            Action::make('prendre')
                ->label('Prendre en charge')
                ->icon(Heroicon::OutlinedHandRaised)
                ->tooltip('Vous devenez responsable du dossier ; s’il est à l’état « Reçue », il passe à l’étape suivante et le client en est informé.')
                ->visible(fn (Demande $record) => $peutTraiter() && ($record->responsable_id === null || $record->statut === StatutDemande::Recue) && ! in_array($record->statut, [StatutDemande::Finalisee, StatutDemande::SansSuite], true))
                ->action(function (Demande $record) {
                    $record->prendreEnCharge(auth()->user());
                    Notification::make()->title('Dossier pris en charge')->success()->send();
                }),
            Action::make('avancer')
                ->label('Faire avancer')
                ->icon(Heroicon::OutlinedArrowRightCircle)
                ->visible($peutTraiter)
                ->modalDescription(fn (Demande $record) => 'Le client voit aujourd’hui : « '.$record->libelleStatutPublic().' ». Si l’étape lui est visible, l’état et le commentaire apparaissent au suivi public'
                    .(filled($record->email) ? ' et lui sont envoyés par e-mail.' : '. Il n’a pas donné d’adresse e-mail : aucun message ne lui est envoyé.'))
                ->fillForm(fn (Demande $record) => ['statut' => $record->statut->value, 'visible_client' => true, 'responsable_id' => $record->responsable_id])
                ->schema([
                    Select::make('statut')->label('État')->required()->native(false)
                        ->options(fn (Demande $record) => StatutDemande::optionsPour($record->type)),
                    Textarea::make('commentaire')->label('Commentaire')->rows(3)->maxLength(1000)
                        ->helperText('Message au client si l’étape lui est visible : pas de donnée sensible (montants accordés, motifs de refus détaillés).'),
                    Toggle::make('visible_client')->label('Visible du client (état et commentaire)')
                        ->helperText('Décochez pour garder l’étape interne : le client continue de voir l’état précédent.'),
                    Select::make('responsable_id')->label('Responsable')->searchable()->placeholder('Non attribué')->options(fn () => Demande::agents()),
                ])
                ->action(function (array $data, Demande $record) {
                    $statut = StatutDemande::from($data['statut']);
                    $attribue = array_key_exists('responsable_id', $data) && (int) $data['responsable_id'] !== (int) $record->responsable_id;
                    if ($attribue) {
                        $record->update(['responsable_id' => $data['responsable_id'] ?: null]);
                    }
                    $aAnnoncer = $data['visible_client'] && $statut !== $record->statutPublic();
                    if ($statut === $record->statut && ! $aAnnoncer && blank($data['commentaire'] ?? null)) {
                        if ($attribue) {
                            Notification::make()->title('Responsable enregistré')->success()->send();

                            return;
                        }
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
                        ->options(fn () => Demande::agents()),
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
                ->modalDescription('Ajoutée à l’historique du dossier avec la date et votre nom. Jamais visible du client.')
                ->schema([Textarea::make('note')->label('Note')->rows(4)->maxLength(2000)->required()])
                ->action(function (array $data, Demande $record) {
                    $record->noter($data['note'], auth()->user());
                    Notification::make()->title('Note ajoutée')->success()->send();
                }),
        ];
    }
}
