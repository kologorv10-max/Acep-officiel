<?php

namespace App\Http\Requests\Formulaires;

use App\Models\OffreEmploi;

/** « Postuler en ligne » : candidature spontanée ou à une offre encore ouverte. */
class CandidatureRequest extends FormulairePublicRequest
{
    protected function reglesPropres(): array
    {
        return [
            'offre' => ['required', 'string', function (string $attribut, mixed $valeur, \Closure $echec) {
                if ($valeur !== 'spontanee' && ! OffreEmploi::ouvertes()->where('slug', $valeur)->exists()) {
                    $echec(__('Cette offre n’est plus ouverte : choisissez une autre offre ou une candidature spontanée.'));
                }
            }],
            'prenom' => self::nom(),
            'nom' => self::nom(),
            'email' => self::email(true),
            'telephone' => self::telephone(),
            'ville' => ['nullable', 'string', 'max:100'],
            'diplome' => ['nullable', 'string', 'max:150'],
            'cv' => self::fichier(['pdf', 'doc', 'docx'], true),
            'lettre' => self::fichier(['pdf', 'doc', 'docx']),
            'message' => ['nullable', 'string', 'max:3000'],
        ];
    }
}
