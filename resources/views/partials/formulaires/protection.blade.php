{{-- Protections d'un formulaire public (étape 5) : jeton CSRF, identifiant du formulaire (retour sans JavaScript),
     champ piège invisible ($piege : absent des formulaires qui ont déjà le leur) et Cloudflare Turnstile (invisible :
     le défi n'apparaît que si Cloudflare a un doute ; widget rendu par le script du site au moment de l'envoi). --}}
@csrf
<input type="hidden" name="_formulaire" value="{{ $id }}">
@if ($piege ?? true)
<div class="absolute -left-[9999px]" aria-hidden="true"><label>{{ __('Ne pas remplir') }} <input name="site_web" tabindex="-1" autocomplete="off"></label></div>
@endif
@if (\App\Support\Formulaires::turnstileActif())
<div class="cf-turnstile empty:hidden" data-sitekey="{{ config('services.turnstile.site') }}"></div>
<noscript><p class="rounded-xl bg-mint-soft px-4 py-3 text-[13px] text-ink">{{ __('Votre navigateur bloque JavaScript, nécessaire à la protection anti-robot de ce formulaire. Vous pouvez faire la même demande par téléphone :') }} <a class="font-semibold text-brand underline" href="{{ app(\App\Settings\ParametresSite::class)->telephoneLien() }}">{{ app(\App\Settings\ParametresSite::class)->telephone }}</a></p></noscript>
@endif
