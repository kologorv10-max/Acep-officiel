{{--
  Encadré « Ce résultat vous intéresse ? Un conseiller peut vous rappeler », sous le résultat d'un simulateur
  ($typeSimulation : credit | epargne). Facultatif : rien n'est envoyé sans clic et case de consentement cochée.
  La simulation affichée part avec la demande (champs cachés sim_*, tenus à jour par site.js, section « Rappel après une
  simulation ») ; le serveur refait le calcul (App\Support\SimulationRappel). Demande enregistrée comme « Être rappelé »
  (Relation client › Demandes, filtre « Rappels demandés après une simulation »).
--}}
@php
  $idRs = \App\Support\Formulaires::idRappelSimulation();
  $envoiRs = \App\Support\Formulaires::envoi($idRs);
  $epargneRs = ($typeSimulation ?? 'credit') === 'epargne';
@endphp
<div class="wrap relative z-10 mt-8 md:mt-10" data-rappel-simulation="{{ $epargneRs ? 'epargne' : 'credit' }}">
  <div class="overflow-hidden rounded-[28px] bg-white shadow-card ring-1 ring-black/5 lg:grid lg:grid-cols-[.9fr_1.1fr]">
    <div class="bg-mint-soft p-6 md:p-8">
      <span class="grid h-14 w-14 place-items-center rounded-full bg-white shadow-card"><img src="{{ asset('images/pictos/appeler.webp') }}" alt="" class="h-10 w-10" loading="lazy"></span>
      <h3 class="mt-4 text-[22px] font-semibold leading-tight text-ink md:text-[26px]">{{ __('Ce résultat vous intéresse ?') }}</h3>
      <p class="mt-2 text-[15px] leading-relaxed text-muted">{{ __('Laissez vos coordonnées si vous le souhaitez : un conseiller vous rappelle pour en parler, gratuitement et sans engagement.') }}</p>
      <div class="mt-5 rounded-2xl bg-white p-4 text-[14px] shadow-card">
        <p class="flex items-center gap-2 font-semibold text-brand-deep"><i class="ico" data-icon="calculator"></i>{{ __('Votre simulation, jointe à la demande') }}</p>
        <p data-rs-resume class="mt-1.5 leading-relaxed text-ink">{{ $epargneRs ? __('Épargne : choisissez une formule et vos montants ci-dessus.') : __('Crédit : choisissez un montant et une durée ci-dessus.') }}</p>
        <p class="mt-2 text-[12px] text-muted">{{ __('Estimation non contractuelle : le conseiller vérifie avec vous les conditions réelles.') }}</p>
      </div>
    </div>
    <div class="p-6 md:p-8">
      <form id="{{ $idRs }}" {!! \App\Support\Formulaires::attributs($idRs) !!} data-form data-rappel-form data-success="#{{ $idRs }}-ok" class="space-y-4" novalidate>
        <input type="hidden" name="sim_type" value="{{ $epargneRs ? 'epargne' : 'credit' }}">
        @if ($epargneRs)
        <input type="hidden" name="sim_produit" value="mbeog"><input type="hidden" name="sim_initial" value="50000"><input type="hidden" name="sim_versement" value="25000"><input type="hidden" name="sim_duree" value="24">
        @else
        <input type="hidden" name="sim_montant" value="{{ (int) ($montantDefaut ?? 1500000) }}"><input type="hidden" name="sim_duree" value="12"><input type="hidden" name="sim_activite" value="{{ $activiteDefaut ?? '' }}">
        @endif
        <div class="grid gap-4 md:grid-cols-2">
          <div data-field><label class="lbl" for="{{ $idRs }}-nom">{{ __('Nom et prénom') }} <span class="req" aria-hidden="true">*</span></label><input class="fld" id="{{ $idRs }}-nom" name="nom" autocomplete="name" required maxlength="120" placeholder="{{ __('Ex. : Awa Ouédraogo') }}"></div>
          <div data-field><label class="lbl" for="{{ $idRs }}-tel">{{ __('Téléphone') }} <span class="req" aria-hidden="true">*</span></label><input class="fld" id="{{ $idRs }}-tel" name="telephone" type="tel" inputmode="tel" autocomplete="tel" required placeholder="+226 70 00 00 00"></div>
          <div data-field><label class="lbl" for="{{ $idRs }}-ag">{{ __('Agence la plus proche') }} <span class="font-normal text-muted">{{ __('(facultatif)') }}</span></label><select class="fld" id="{{ $idRs }}-ag" name="agence"><option value="">{{ __('Choisir une agence…') }}</option>@include('partials.options-agences')</select></div>
          <div data-field><label class="lbl" for="{{ $idRs }}-moment">{{ __('Moment préféré pour l’appel') }} <span class="font-normal text-muted">{{ __('(facultatif)') }}</span></label><select class="fld" id="{{ $idRs }}-moment" name="moment"><option value="">{{ __('Indifférent') }}</option><option value="matin">{{ __('Le matin') }}</option><option value="apres-midi">{{ __('L’après-midi') }}</option></select></div>
          <div data-field class="md:col-span-2"><label class="lbl" for="{{ $idRs }}-mail">{{ __('E-mail') }} <span class="font-normal text-muted">{{ __('(facultatif, pour recevoir votre numéro de suivi)') }}</span></label><input class="fld" id="{{ $idRs }}-mail" name="email" type="email" autocomplete="email" placeholder="{{ __('vous@exemple.com') }}"></div>
        </div>
        <div data-field><label class="flex items-start gap-3 text-[13px] leading-relaxed text-ink"><input type="checkbox" name="consentement" required class="mt-0.5 h-5 w-5 shrink-0 accent-brand" data-msg="{{ __('Votre accord est nécessaire pour être recontacté.') }}"><span>{{ __('J’accepte qu’ACEP Burkina utilise ces informations pour me recontacter au sujet de cette simulation.') }} <a href="{{ url('/confidentialite') }}" class="font-semibold text-brand underline">{{ __('Confidentialité') }}</a></span></label></div>
        @include('partials.formulaires.protection', ['id' => $idRs])
        @include('partials.formulaires.alerte', ['id' => $idRs])
        <button type="submit" class="inline-flex min-h-[52px] w-full items-center justify-center gap-2.5 rounded-full bg-brand px-7 text-[16px] font-semibold text-white shadow-[0_8px_20px_rgb(30_83_71/.32)] transition hover:-translate-y-0.5 hover:bg-brand-deep sm:w-auto"><i class="ico" data-icon="phone-incoming"></i>{{ __('Être rappelé(e)') }}</button>
      </form>
      <div id="{{ $idRs }}-ok" data-success @unless ($envoiRs) hidden @endunless tabindex="-1" role="status" class="py-4 text-center">
        <span class="mx-auto grid h-20 w-20 place-items-center rounded-full bg-mint-soft"><img src="{{ asset('images/pictos/courrier.webp') }}" alt="" class="h-14 w-14" loading="lazy"></span>
        <h3 class="mt-4 text-[22px] font-semibold text-ink">{{ __('Demande envoyée !') }}</h3>
        <p class="mx-auto mt-2 max-w-[420px] text-[15px] leading-relaxed text-muted">{{ __('Un conseiller vous rappelle avec votre simulation sous les yeux. Notez votre numéro : il sert à suivre votre demande.') }}</p>
        <p class="mx-auto mt-4 inline-flex items-center gap-2 rounded-2xl bg-[#F3F6F5] px-4 py-3 text-[16px] font-semibold text-brand-deep"><i class="ico" data-icon="message-square"></i>{{ __('N° de suivi :') }} <span data-ref>{{ $envoiRs['numero'] ?? '' }}</span></p>
        <p class="mt-4"><a href="{{ url('/demande') }}#suivi" class="inline-flex min-h-[48px] items-center gap-2 rounded-full bg-mint-soft px-6 text-[15px] font-semibold text-brand-deep transition hover:-translate-y-0.5"><i class="ico" data-icon="clipboard-check"></i>{{ __('Suivre ma demande') }}</a></p>
      </div>
    </div>
  </div>
</div>
