<?php

namespace App\Http\Requests\Formulaires;

use Illuminate\Foundation\Http\FormRequest;

/** « Suivre ma demande » : numéro de dossier et téléphone donné au dépôt. */
class SuiviRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'numero' => ['required', 'string', 'regex:/^\s*(ACEP|CRE|CPT|REC|CT)-\d{4}-\d{6}\s*$/i'],
            'telephone' => ['required', 'string', FormulairePublicRequest::REGLE_TELEPHONE],
        ];
    }

    public function messages(): array
    {
        return [
            'numero.required' => __('Saisissez votre numéro de dossier.'),
            'numero.regex' => __('Numéro attendu au format CRE-2026-000123.'),
            'telephone.required' => __('Saisissez le téléphone donné lors de votre demande.'),
            'telephone.regex' => __('Numéro invalide (ex. : +226 70 00 00 00).'),
        ];
    }

    protected function getRedirectUrl(): string
    {
        return strtok(parent::getRedirectUrl(), '#').'#suivi';
    }
}
