<?php

namespace App\Filament\Resources\Produits\Pages;

use App\Filament\EditeurContenu;
use App\Filament\Resources\Produits\ProduitResource;

/**
 * Corps d'une fiche produit dans l'éditeur visuel (sous l'en-tête, qui reste tiré des Réglages de la fiche : nom,
 * sous-titre, montant, photo). Tous les blocs, dont « Simulateur d'une fiche produit » et « Être rappelé ».
 */
class EditeurProduit extends EditeurContenu
{
    protected static string $resource = ProduitResource::class;

    protected function nom(): string
    {
        return (string) $this->record->nom;
    }

    protected function enLigne(): bool
    {
        return (bool) $this->record->publie;
    }

    protected function routesEditeur(): array
    {
        return ['produits.enregistrer', 'produits.apercu'];
    }

    protected function cadre(): array
    {
        return [
            'identifiant' => 'fiche-'.$this->record->slug,
            'retour' => 'Retour aux produits et services',
            'reglages' => 'Réglages de la fiche (en-tête, photo, simulateur, menus)',
        ];
    }
}
