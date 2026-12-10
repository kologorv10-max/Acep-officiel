<?php

namespace App\Http\Requests\Formulaires;

/** Demande de crédit (page Demande, onglet « Demande de crédit »). */
class CreditRequest extends FormulairePublicRequest
{
    public const PRODUITS = ['Crédit TPE', 'Crédit TPE Plus', 'Crédit PME', 'Caution', 'Je ne sais pas'];

    protected function reglesPropres(): array
    {
        return [
            'produit_souhaite' => ['required', 'in:'.implode(',', self::PRODUITS)],
            'montant' => ['required', 'integer', 'min:100000', 'max:100000000'],
            'duree_mois' => ['required', 'in:6,12,18,24,36'],
            'objet' => ['required', 'string', 'min:10', 'max:2000'],
            'activite' => ['required', 'string', 'max:150'],
            'secteur' => ['required', 'in:commerce,artisanat,services,agriculture,btp,autre'],
            'anciennete' => ['required', 'in:<1,1-3,3+'],
            'formalisation' => ['required', 'in:rccm,ifu,aucun'],
            'agence' => self::agence(),
            'prenom' => self::nom(),
            'nom' => self::nom(),
            'telephone' => self::telephone(),
            'email' => self::email(),
            'eligibilite' => ['accepted'],
            'cnib' => self::fichier(['pdf', 'jpg', 'jpeg', 'png']),
            'rccm' => self::fichier(['pdf', 'jpg', 'jpeg', 'png']),
        ];
    }

    public function messages(): array
    {
        return [
            'eligibilite.accepted' => __('Cette condition est requise pour un crédit ACEP.'),
            'montant.min' => __('Montant minimum : 100 000 FCFA.'),
            'montant.max' => __('Montant maximum : 100 000 000 FCFA.'),
            'montant.integer' => __('Indiquez un montant en chiffres.'),
            ...parent::messages(),
        ];
    }
}
