<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * Nature d'un dossier déposé sur le site. Le préfixe forme le numéro de dossier (CRE-2026-000001) ; les étapes sont
 * celles que le client voit au suivi (page Demande, « Suivre ma demande »), dans l'ordre des statuts.
 */
enum TypeDemande: string implements HasColor, HasLabel
{
    case Rappel = 'rappel';
    case Credit = 'credit';
    case Compte = 'compte';
    case Contact = 'contact';
    case Signalement = 'signalement';

    public function getLabel(): string
    {
        return match ($this) {
            self::Rappel => 'Être rappelé',
            self::Credit => 'Demande de crédit',
            self::Compte => 'Ouverture de compte',
            self::Contact => 'Message de contact',
            self::Signalement => 'Signalement d’un problème',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Rappel => 'info',
            self::Credit => 'success',
            self::Compte => 'primary',
            self::Contact => 'gray',
            self::Signalement => 'warning',
        };
    }

    public function prefixe(): string
    {
        return match ($this) {
            self::Rappel => 'ACEP',
            self::Credit => 'CRE',
            self::Compte => 'CPT',
            self::Contact => 'CT',
            self::Signalement => 'REC',
        };
    }

    /** Libellés des 4 étapes vues par le client (Reçue, En cours, Réponse, Finalisée). */
    public function etapes(): array
    {
        return match ($this) {
            self::Rappel => ['Reçue', 'Appel du conseiller', 'Rendez-vous fixé', 'Clôturée'],
            self::Credit => ['Reçue', 'En étude', 'Accord', 'Signature'],
            self::Compte => ['Reçue', 'En étude', 'Dossier validé', 'Compte ouvert'],
            self::Contact => ['Reçu', 'En traitement', 'Réponse envoyée', 'Clôturé'],
            self::Signalement => ['Reçu', 'En traitement', 'Réponse apportée', 'Clôturé'],
        };
    }

    /** Icônes des étapes (jeu d'icônes du site). */
    public function icones(): array
    {
        return match ($this) {
            self::Credit => ['check', 'hourglass', 'check-circle', 'pen-line'],
            self::Rappel => ['check', 'phone', 'map-pin', 'check-circle'],
            default => ['check', 'hourglass', 'message-square', 'check-circle'],
        };
    }

    /**
     * Durée de conservation après le dernier échange (RGPD), en mois ; null = pas de suppression automatique
     * (signalements : durée réglementaire des réclamations à confirmer par ACEP).
     */
    public function conservationMois(): ?int
    {
        return match ($this) {
            // Durées de la politique de confidentialité publiée (page Confidentialité)
            self::Contact => 12,
            self::Rappel, self::Credit, self::Compte => 24,
            self::Signalement => null,
        };
    }

    /** Paramètre (Réglages › Paramètres du site) de l'adresse du service alerté. */
    public function parametreEmail(): string
    {
        return match ($this) {
            self::Contact => 'email_clients',
            self::Signalement => 'email_reclamations',
            default => 'email_demandes',
        };
    }

    /** Type d'après le préfixe d'un numéro de dossier. */
    public static function depuisPrefixe(string $prefixe): ?self
    {
        foreach (self::cases() as $type) {
            if ($type->prefixe() === $prefixe) {
                return $type;
            }
        }

        return null;
    }
}
