<?php

namespace App\Http\Requests\Formulaires;

/** « Écrivez-nous » (pages Services et Contact). */
class ContactRequest extends FormulairePublicRequest
{
    protected function reglesPropres(): array
    {
        return [
            'nom' => self::nom(),
            'telephone' => self::telephone(),
            'email' => self::email(),
            'message' => ['required', 'string', 'min:10', 'max:3000'],
        ];
    }
}
