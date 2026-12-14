<?php

namespace App\Filament\Concerns;

use Filament\Actions\EditAction;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Width;
use Illuminate\Database\Eloquent\Model;

/**
 * Bouton ⚙ de la barre de l'éditeur visuel (pages, actualités, fiches) : les réglages de l'élément (formulaire de sa
 * ressource) dans une fenêtre, sans quitter l'éditeur, comme les « Réglages de la page » d'Elementor. Les champs
 * traduits sont lus et écrits dans la langue de l'éditeur ($this->langue).
 */
trait ReglagesDansEditeur
{
    protected function actionReglages(): EditAction
    {
        return EditAction::make('reglages')->label('Réglages')->record($this->record)
            // Sans modal() explicite, Filament mène à l'écran de modification de la ressource
            ->modal()
            ->schema(fn (Schema $schema) => static::getResource()::form($schema))
            ->fillForm(function (Model $record): array {
                $donnees = $record->attributesToArray();
                foreach ($this->champsTraduits($record) as $champ) {
                    $donnees[$champ] = $record->getTranslation($champ, $this->langue, false);
                }

                return $donnees;
            })
            ->using(function (Model $record, array $data): Model {
                $traduits = $this->champsTraduits($record);
                foreach ($data as $champ => $valeur) {
                    in_array($champ, $traduits, true)
                        ? $record->setTranslation($champ, $this->langue, $valeur)
                        : $record->setAttribute($champ, $valeur);
                }
                $record->save();

                return $record;
            })
            ->modalHeading('Réglages')->modalWidth(Width::FiveExtraLarge)
            ->modalSubmitActionLabel('Enregistrer les réglages')
            ->successNotificationTitle('Réglages enregistrés');
    }

    /** @return list<string> */
    private function champsTraduits(Model $record): array
    {
        return method_exists($record, 'getTranslatableAttributes') ? $record->getTranslatableAttributes() : [];
    }
}
