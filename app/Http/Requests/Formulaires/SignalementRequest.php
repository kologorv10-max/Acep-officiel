<?php

namespace App\Http\Requests\Formulaires;

/** « Signaler un problème » (réclamation, pages Services et Contact). */
class SignalementRequest extends FormulairePublicRequest
{
    protected function reglesPropres(): array
    {
        return [
            'nom' => self::nom(),
            'telephone' => self::telephone(),
            'agence' => self::agence(),
            'objet' => ['required', 'in:credit,epargne,frais,accueil,digital,autre'],
            'description' => ['required', 'string', 'min:10', 'max:3000'],
            'piece' => self::fichier(['pdf', 'jpg', 'jpeg', 'png']),
        ];
    }
}
