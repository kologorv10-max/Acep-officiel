<?php

namespace App\Http\Requests\Formulaires;

use App\Support\SimulationRappel;
use Illuminate\Validation\Validator;

/**
 * « Être rappelé » après une simulation (encadré sous le résultat des simulateurs) : coordonnées, moment préféré, case de
 * consentement, et choix de la simulation (champs cachés sim_*, recalculés par le serveur : SimulationRappel).
 */
class RappelSimulationRequest extends FormulairePublicRequest
{
    public const MOMENTS = ['matin', 'apres-midi', 'indifferent'];

    protected function reglesPropres(): array
    {
        return [
            'nom' => self::nom(),
            'telephone' => self::telephone(),
            'agence' => self::agence(false),
            'moment' => ['nullable', 'in:'.implode(',', self::MOMENTS)],
            'email' => self::email(),
            'sim_type' => ['required', 'in:credit,epargne'],
            'sim_montant' => ['nullable', 'integer'],
            'sim_duree' => ['nullable', 'integer'],
            'sim_activite' => ['nullable', 'string', 'max:60'],
            'sim_produit' => ['nullable', 'string', 'max:40'],
            'sim_initial' => ['nullable', 'integer'],
            'sim_versement' => ['nullable', 'integer'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validateur) {
            if (! $validateur->errors()->has('sim_type') && ! SimulationRappel::calculer($this->all())) {
                $validateur->errors()->add('sim_type', __('La simulation n’a pas pu être lue : refaites le calcul puis renvoyez le formulaire.'));
            }
        }];
    }

    public function messages(): array
    {
        return ['sim_type.required' => __('La simulation n’a pas pu être lue : refaites le calcul puis renvoyez le formulaire.'), ...parent::messages()];
    }
}
