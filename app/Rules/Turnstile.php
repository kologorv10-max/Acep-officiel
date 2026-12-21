<?php

namespace App\Rules;

use App\Settings\ParametresSite;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Vérifie le jeton Cloudflare Turnstile d'un formulaire public (cahier des charges §5.4).
 * Sans clé secrète configurée, la vérification est désactivée (développement et tests).
 */
class Turnstile implements ValidationRule
{
    public const URL = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';

    public static function active(): bool
    {
        return filled(config('services.turnstile.secret'));
    }

    /**
     * Règles du champ « cf-turnstile-response » d'un formulaire public.
     * « required » est indispensable : sans lui, un envoi qui omet le champ ne serait pas vérifié du tout.
     */
    public static function regles(): array
    {
        return self::active() ? ['required', new self] : [];
    }

    public const MESSAGE_ABSENT = 'Merci de confirmer que vous n\'êtes pas un robot.';

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! self::active()) {
            return;
        }

        if (blank($value)) {
            $fail(__(self::MESSAGE_ABSENT));

            return;
        }

        try {
            $reponse = Http::asForm()->timeout(5)->post(self::URL, [
                'secret' => config('services.turnstile.secret'),
                'response' => $value,
                'remoteip' => request()->ip(),
            ]);
            $valide = $reponse->ok() && $reponse->json('success') === true;
        } catch (Throwable $e) {
            Log::warning('Turnstile injoignable : '.$e->getMessage());
            $valide = false;
        }

        if (! $valide) {
            $fail(__('La vérification anti-robot a échoué. Réessayez, ou appelez le :telephone.', ['telephone' => app(ParametresSite::class)->telephone]));
        }
    }
}
