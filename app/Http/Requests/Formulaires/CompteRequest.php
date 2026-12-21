<?php

namespace App\Http\Requests\Formulaires;

/** Ouverture de compte (page Demande, onglet « Ouverture de compte »). */
class CompteRequest extends FormulairePublicRequest
{
    public function messages(): array
    {
        return ['raison.required_if' => __('Indiquez la raison sociale.'), ...parent::messages()];
    }

    protected function reglesPropres(): array
    {
        return [
            'type_personne' => ['required', 'in:physique,morale'],
            'produit_compte' => ['required', 'in:courant,epargne-libre,mbeog,mroogo,djigui,pelerinage,sounoogo,dat'],
            'agence' => self::agence(),
            'prenom' => self::nom(),
            'nom' => self::nom(),
            'raison' => ['nullable', 'required_if:type_personne,morale', 'string', 'max:150'],
            'telephone' => self::telephone(),
            'email' => self::email(),
            'ville' => ['required', 'string', 'max:100'],
            'piece_identite' => self::fichier(['pdf', 'jpg', 'jpeg', 'png']),
            'justificatif' => self::fichier(['pdf', 'jpg', 'jpeg', 'png']),
        ];
    }
}
