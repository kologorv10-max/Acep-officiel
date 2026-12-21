<?php

namespace App\Http\Requests\Formulaires;

use App\Rules\Turnstile;
use App\Support\Telephone;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Base des formulaires publics (étape 5) : textes nettoyés avant validation (espaces superflus, octets non UTF-8 des
 * robots et clients mal configurés), protections communes (champ piège, Cloudflare Turnstile, consentement) et retour
 * au formulaire envoyé (champ caché « _formulaire » = identifiant du formulaire dans la page) quand JavaScript est absent.
 */
abstract class FormulairePublicRequest extends FormRequest
{
    /** Le formulaire comporte-t-il la case de consentement (tous sauf « Être rappelé ») ? */
    protected bool $consentement = true;

    abstract protected function reglesPropres(): array;

    public function rules(): array
    {
        return [
            ...$this->reglesPropres(),
            ...($this->consentement ? ['consentement' => ['accepted']] : []),
            // Pot de miel : champ invisible que seuls les robots remplissent
            'site_web' => ['prohibited'],
            'cf-turnstile-response' => Turnstile::regles(),
            '_formulaire' => ['nullable', 'string', 'regex:/^[a-z][a-z-]{0,30}$/'],
        ];
    }

    public function messages(): array
    {
        return [
            'consentement.accepted' => __('Votre accord est nécessaire pour traiter votre demande.'),
            'site_web.prohibited' => __('Envoi refusé.'),
            'cf-turnstile-response.required' => __(Turnstile::MESSAGE_ABSENT),
            'email.email' => __('Adresse e-mail invalide (ex. : nom@domaine.com).'),
            '*.mimes' => __('Format non accepté. Formats autorisés : :values.'),
            ...collect(['cnib', 'rccm', 'piece_identite', 'justificatif', 'piece', 'cv', 'lettre'])
                ->mapWithKeys(fn (string $champ) => [$champ.'.max' => __('Fichier trop lourd : 5 Mo maximum.'), $champ.'.uploaded' => __('Le fichier n’a pas pu être envoyé (5 Mo maximum).')])->all(),
            '*.max' => __('Trop long : :max caractères au maximum.'),
            '*.min' => __('Au moins :min caractères.'),
            '*.not_regex' => __('Un nom ne contient pas de chiffre.'),
            '*.required' => __('Ce champ est obligatoire.'),
            '*.in' => __('Veuillez choisir une option de la liste.'),
            '*.exists' => __('Veuillez choisir une option de la liste.'),
        ];
    }

    /** Fichier joint : formats et 5 Mo au plus (contenu vérifié, pas seulement l'extension). */
    protected static function fichier(array $extensions, bool $obligatoire = false): array
    {
        return [$obligatoire ? 'required' : 'nullable', 'file', 'mimes:'.implode(',', $extensions), 'max:5120'];
    }

    protected static function agence(bool $obligatoire = true): array
    {
        return [$obligatoire ? 'required' : 'nullable', 'string', Rule::exists('agences', 'slug')->where('publie', true)];
    }

    protected static function nom(): array
    {
        return ['required', 'string', 'max:120', 'not_regex:/\d/'];
    }

    protected static function telephone(): array
    {
        return ['required', 'string', 'max:40', function (string $champ, mixed $valeur, \Closure $refuser): void {
            if (Telephone::normaliser((string) $valeur) === null) {
                $refuser(__('Numéro invalide (ex. : +226 70 00 00 00).'));
            }
        }];
    }

    protected static function email(bool $obligatoire = false): array
    {
        return [$obligatoire ? 'required' : 'nullable', 'email', 'max:190'];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(collect($this->except(['_token']))
            ->filter(fn ($valeur) => is_string($valeur))
            ->map(fn (string $valeur) => trim(mb_scrub($valeur, 'UTF-8')))
            ->all());

        // Numéro enregistré sous une seule forme (« +226 70 12 34 56 ») ; un numéro invalide est gardé tel quel pour l'erreur
        if (is_string($this->input('telephone')) && $numero = Telephone::normaliser($this->input('telephone'))) {
            $this->merge(['telephone' => $numero]);
        }
    }

    /** Sans JavaScript : retour à la page du formulaire, à son emplacement. */
    protected function getRedirectUrl(): string
    {
        $formulaire = (string) $this->input('_formulaire');

        return strtok(parent::getRedirectUrl(), '#').(preg_match('/^[a-z][a-z-]{0,30}$/', $formulaire) ? '#'.$formulaire : '');
    }
}
