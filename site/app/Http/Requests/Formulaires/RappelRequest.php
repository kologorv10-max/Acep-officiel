<?php

namespace App\Http\Requests\Formulaires;

/** « Être rappelé » (tiroir de toutes les pages et bas des fiches produits) : pas de case de consentement. */
class RappelRequest extends FormulairePublicRequest
{
    protected bool $consentement = false;

    public const ACTIVITES = ['commerce', 'artisanat', 'agriculture', 'services', 'transport', 'entreprise'];

    protected function reglesPropres(): array
    {
        return [
            'nom' => self::nom(),
            'telephone' => self::telephone(),
            'activite' => ['required', 'in:'.implode(',', self::ACTIVITES)],
            'agence' => self::agence(),
            'email' => self::email(),
        ];
    }

    public function messages(): array
    {
        return ['activite.required' => __('Choisissez votre activité.'), ...parent::messages()];
    }
}
