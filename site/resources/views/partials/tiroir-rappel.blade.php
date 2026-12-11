{{-- Tiroir « Être rappelé » (maquette définitive, Refonte_Acep 10/12/2026) : envoyé au serveur (étape 5).
     Champs à icône, activité en tuiles illustrées (touchez l'image), confirmation « Demande envoyée ! » avec le numéro
     de suivi, « Suivre ma demande » et « Et maintenant ? ». --}}
@php
  $activitesTiroir = [
    ['commerce', 'marche', __('Commerce')], ['artisanat', 'couture', __('Artisanat')], ['agriculture', 'agriculture', __('Agriculture')],
    ['services', 'restauration', __('Services')], ['transport', 'livraison', __('Transport')], ['entreprise', 'boutique', __('Entreprise / PME')],
  ];
  $envoi = \App\Support\Formulaires::envoi('cb-drawer');
@endphp
<div id="cb" hidden class="fixed inset-0 z-[60]" aria-hidden="true">
  <div data-cb-close class="cb-overlay absolute inset-0 bg-brand-deep/55"></div>
  <div class="cb-panel absolute inset-x-0 bottom-0 max-h-[94vh] overflow-y-auto rounded-t-[28px] bg-white p-5 pb-6 shadow-pop sm:inset-y-0 sm:left-auto sm:right-0 sm:max-h-none sm:w-[460px] sm:rounded-none sm:rounded-l-[28px] sm:p-7" role="dialog" aria-modal="true" aria-label="{{ __('Être rappelé') }}">
    <div class="mx-auto mb-3 h-1.5 w-12 rounded-full bg-black/10 sm:hidden" aria-hidden="true"></div>
    <button type="button" data-cb-close class="absolute right-4 top-5 grid h-10 w-10 place-items-center rounded-full bg-mint-soft text-[18px] text-brand-deep hover:bg-mint/40 sm:top-7" aria-label="{{ __('Fermer') }}"><i class="ico" data-icon="x"></i></button>
    <form id="cb-drawer" {!! \App\Support\Formulaires::attributs('cb-drawer') !!} data-form data-ref-prefix="ACEP" data-success="#cb-drawer-ok" class="space-y-4" novalidate>
      <div class="flex items-center gap-3 pr-12"><span class="grid h-12 w-12 shrink-0 place-items-center rounded-full bg-mint-soft"><img src="{{ asset('images/pictos/appeler.webp') }}" alt="" class="h-9 w-9"></span><div><h2 class="text-[22px] font-semibold leading-tight text-ink">{{ __('Être rappelé') }}</h2><p class="text-[13px] text-muted">{{ __('Un conseiller vous appelle') }} · {{ __('gratuit, sans engagement') }}</p></div></div>
      <div data-field><label class="lbl" for="cb-drawer-nom">{{ __('Nom et prénom') }} <span class="req" aria-hidden="true">*</span></label><div class="relative"><i class="ico pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-[18px] text-muted" data-icon="user"></i><input class="fld pl-11" id="cb-drawer-nom" name="nom" autocomplete="name" required placeholder="{{ __('Ex. : Awa Ouédraogo') }}"></div></div>
      <div data-field><label class="lbl" for="cb-drawer-tel">{{ __('Téléphone') }} <span class="req" aria-hidden="true">*</span></label><div class="relative"><span class="pointer-events-none absolute left-4 top-1/2 flex -translate-y-1/2 items-center gap-2 border-r border-trait pr-3 text-[16px] font-semibold text-ink"><i class="ico text-[18px] text-muted" data-icon="phone"></i>+226</span><input class="fld pl-[104px] text-[17px] tracking-wide" id="cb-drawer-tel" name="telephone" type="tel" inputmode="tel" autocomplete="tel" required placeholder="70 00 00 00"></div></div>
      <fieldset data-field><legend class="lbl">{{ __('Mon activité') }} <span class="req" aria-hidden="true">*</span> <span class="text-[12px] font-normal text-muted">· {{ __('touchez l’image') }}</span></legend>
        <div class="no-scrollbar -mx-5 mt-2 flex gap-2.5 overflow-x-auto px-5 pb-1 sm:mx-0 sm:grid sm:grid-cols-3 sm:overflow-visible sm:px-0">
          @foreach ($activitesTiroir as $n => [$valeur, $picto, $libelle])
          <label class="group relative flex w-[92px] shrink-0 cursor-pointer flex-col items-center gap-1.5 rounded-2xl border-2 border-transparent bg-white p-2 pt-3 text-center text-[12px] font-semibold text-ink shadow-card transition has-[:checked]:border-brand has-[:checked]:bg-mint-soft has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-mint sm:w-auto"><input type="radio" name="activite" value="{{ $valeur }}" class="sr-only" @if ($n === 0) required @endif data-msg="{{ __('Choisissez votre activité.') }}"><span class="absolute right-1.5 top-1.5 hidden h-5 w-5 place-items-center rounded-full bg-brand text-[11px] text-white group-has-[:checked]:grid"><i class="ico" data-icon="check"></i></span><span class="grid h-14 w-14 place-items-center rounded-full bg-mint-soft group-has-[:checked]:bg-white"><img src="{{ asset('images/pictos/'.$picto.'.webp') }}" alt="" class="h-10 w-10" loading="lazy"></span>{{ $libelle }}</label>
          @endforeach
        </div>
      </fieldset>
      <div data-field><label class="lbl" for="cb-drawer-ag">{{ __('Agence la plus proche') }} <span class="req" aria-hidden="true">*</span></label><div class="relative"><i class="ico pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-[18px] text-muted" data-icon="map-pin"></i><select class="fld pl-11" id="cb-drawer-ag" name="agence" required><option value="">{{ __('Choisir une agence…') }}</option>@include('partials.options-agences')</select></div></div>
      <div data-field><label class="lbl" for="cb-drawer-mail">{{ __('E-mail') }} <span class="font-normal text-muted">{{ __('(facultatif)') }}</span></label><div class="relative"><i class="ico pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-[18px] text-muted" data-icon="mail"></i><input class="fld pl-11" id="cb-drawer-mail" name="email" type="email" autocomplete="email" placeholder="{{ __('vous@exemple.com') }}"></div></div>
      @include('partials.formulaires.protection', ['id' => 'cb-drawer'])
      @include('partials.formulaires.alerte', ['id' => 'cb-drawer'])
      <button type="submit" class="flex min-h-[56px] w-full items-center justify-center gap-2.5 rounded-full bg-gradient-to-b from-brand to-brand-deep text-[17px] font-semibold text-white shadow-[0_8px_20px_rgb(30_83_71/.32)] transition hover:-translate-y-0.5"><i class="ico" data-icon="check"></i>{{ __('Envoyer ma demande') }}</button>
      <p class="flex items-center justify-center gap-1.5 text-center text-[12px] text-muted"><i class="ico" data-icon="shield-check"></i>{{ __('Vos données restent chez ACEP.') }} <a href="{{ url('/confidentialite') }}" class="underline">{{ __('Confidentialité') }}</a></p>
    </form>
    <div id="cb-drawer-ok" data-success @unless ($envoi) hidden @endunless tabindex="-1" class="text-center" role="status">
      <div class="rounded-[26px] bg-white px-4 pb-6 pt-7 shadow-card">
        <span class="mx-auto grid h-28 w-28 place-items-center rounded-full bg-mint-soft"><img src="{{ asset('images/pictos/courrier.webp') }}" alt="" class="h-20 w-20"></span>
        <h2 class="mt-5 text-[24px] font-semibold text-ink">{{ __('Demande envoyée !') }}</h2>
        <p class="mx-auto mt-2 max-w-[320px] text-[15px] leading-relaxed text-muted">{{ __('Notez votre numéro de suivi : il sert à suivre votre demande.') }}</p>
        <div class="mx-auto mt-4 flex max-w-[320px] items-center gap-3 rounded-2xl bg-[#F3F6F5] p-4 text-left"><i class="ico text-[22px] text-brand" data-icon="message-square"></i><span><span class="block text-[12px] text-muted">{{ __('ACEP') }} · <span data-when>{{ $envoi['le'] ?? '' }}</span></span><span class="block text-[16px] font-semibold text-brand-deep">{{ __('N° de suivi :') }} <span data-ref>{{ $envoi['numero'] ?? '' }}</span></span></span></div>
        <a href="{{ url('/demande') }}#suivi" class="mx-auto mt-5 inline-flex min-h-[50px] items-center justify-center gap-2.5 rounded-full bg-mint-soft px-6 text-[16px] font-semibold text-brand-deep shadow-card transition hover:-translate-y-0.5"><i class="ico" data-icon="clipboard-check"></i>{{ __('Suivre ma demande') }}</a>
        <a href="{{ url('/') }}" class="mt-4 flex items-center justify-center gap-2 text-[14px] font-semibold text-brand underline underline-offset-4">{{ __('Retour à l’accueil') }}<i class="ico" data-icon="home"></i></a>
      </div>
      <div class="mt-3 rounded-[22px] bg-white p-4 text-left shadow-card">
        <p class="text-[16px] font-semibold text-ink">{{ __('Et maintenant ?') }}</p>
        <ul class="mt-3 space-y-3 text-[14px] text-ink">
          <li class="flex items-center gap-3"><span class="grid h-10 w-10 shrink-0 place-items-center rounded-full bg-mint-soft"><img src="{{ asset('images/pictos/appeler.webp') }}" alt="" class="h-7 w-7"></span>{{ __('Un conseiller vous rappelle') }}</li>
          <li><a href="{{ url('/credit') }}#pieces" class="flex items-center gap-3 hover:text-brand"><span class="grid h-10 w-10 shrink-0 place-items-center rounded-full bg-mint-soft"><img src="{{ asset('images/pictos/contrat.webp') }}" alt="" class="h-7 w-7"></span>{{ __('Préparez vos pièces') }}</a></li>
        </ul>
      </div>
    </div>
  </div>
</div>
