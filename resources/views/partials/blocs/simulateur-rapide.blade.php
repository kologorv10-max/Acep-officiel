{{-- Simulateur rapide de l'accueil (maquette définitive), section complète, calcul par site.js (taux d'exemple de la grille).
     Ordinateur : phrase « J’emprunte [montant] sur [durée] pour mon [activité] », grande mensualité, curseur à bulle.
     Téléphone : carte à lignes Montant / Durée / Activité, résultat sur fond vert, « Être rappelé ».
     Présentation « fenetre » (accueil) : la section est dans une fenêtre <dialog>, ouverte par les liens vers #simulateur
     de la page et fermée par ✕, Échap ou un clic à côté (site.js, initFenetreSimulateur). --}}
@php
  $fenetre = ($options['presentation'] ?? 'section') === 'fenetre';
  $activitesSim = ['commerce' => __('commerce'), 'artisanat' => __('atelier'), 'agriculture' => __('exploitation'), 'transport' => __('transport'), 'services' => __('service'), 'entreprise' => __('entreprise')];
  $dureesSim = [6, 12, 18, 24, 36];
  // Montant de départ : celui de la fiche (onglet « Simulateur et rappel »), sinon 1 500 000 F ; ajouté à la liste au besoin
  $montantDepart = isset($montantDefaut) && $montantDefaut >= 100000 && $montantDefaut <= 5000000 ? (int) $montantDefaut : 1500000;
  // Montant saisi au clavier (champ texte, chiffres séparés comme dans la langue de la page ; borné de 100 000 à 200 000 000 F par site.js)
  $montantAffiche = number_format($montantDepart, 0, '', app()->getLocale() === 'en' ? ',' : ' ');
  $creditOfficiel = \App\Support\GrillesEnVigueur::courantes()->creditOfficiel();
  $activiteDefaut = isset($activiteDefaut) && isset($activitesSim[$activiteDefaut]) ? $activiteDefaut : 'commerce';
@endphp
@if ($fenetre)
<dialog data-modale-simulateur aria-label="{{ __('Simulateur de crédit') }}" class="fenetre-simulateur m-auto max-h-[calc(100dvh-16px)] w-[min(1100px,calc(100vw-16px))] max-w-none overflow-y-auto overscroll-contain rounded-[28px] bg-white p-0 text-ink shadow-pop backdrop:bg-[#0F2A24]/60 backdrop:backdrop-blur-[2px]">
  <div class="sticky top-0 z-20 flex h-0 justify-end"><button type="button" data-fermer-modale aria-label="{{ __('Fermer') }}" class="mr-3 mt-3 grid h-11 w-11 place-items-center rounded-full bg-white text-[20px] text-ink shadow-card transition hover:bg-mint-soft md:mr-5 md:mt-5"><i class="ico" data-icon="x"></i></button></div>
@endif
<section id="simulateur" class="relative scroll-mt-20 overflow-hidden bg-mint-soft py-9 md:bg-white md:py-[72px]">
  {{-- Main d'ACEP entière en filigrane (la maquette en montrait trois doigts coupés par le bord gauche) --}}
  @include('partials.main-acep', ['classe' => 'pointer-events-none absolute left-6 top-10 hidden w-[200px] text-[#EEF3F1]'.($fenetre ? '' : ' md:block')])
  <div class="wrap relative">
    {{-- Ordinateur --}}
    <div data-sim="credit" class="hidden text-center md:block">
      <p class="eyebrow text-brand">{{ __('Simulateur') }}</p>
      <h2 class="mx-auto mt-3 max-w-[820px] text-[36px] font-semibold leading-[1.12] tracking-[-.02em] text-ink lg:text-[48px]">{{ __('Votre mensualité, avant même de venir') }}</h2>
      <p class="mt-7 flex flex-wrap items-center justify-center gap-x-3 gap-y-3 text-[22px] text-muted lg:text-[24px]">{{ __('J’emprunte') }} <label class="inline-flex h-[52px] cursor-text items-center rounded-full bg-mint-soft px-5 font-semibold text-brand-deep focus-within:ring-2 focus-within:ring-mint"><span class="sr-only">{{ __('Montant du crédit en FCFA') }}</span><input type="text" name="amount" inputmode="numeric" autocomplete="off" data-min="100000" data-max="200000000" value="{{ $montantAffiche }}" class="w-[6.4em] min-w-0 border-b-2 border-dashed border-brand/35 bg-transparent text-center font-semibold text-brand-deep focus:border-brand focus:outline-none">&nbsp;{{ __('FCFA') }}</label> {{ __('sur') }} <label><span class="sr-only">{{ __('Durée') }}</span><select name="months" class="h-[52px] cursor-pointer appearance-none rounded-full bg-mint-soft px-5 font-semibold text-brand-deep focus:outline-none focus-visible:ring-2 focus-visible:ring-mint">@foreach ($dureesSim as $mois)<option value="{{ $mois }}" @selected($mois === 12)>{{ __(':n mois', ['n' => $mois]) }}</option>@endforeach</select></label> {{ __('pour mon') }} <label><span class="sr-only">{{ __('Activité') }}</span><select name="activite" data-activite class="h-[52px] cursor-pointer appearance-none rounded-full bg-mint-soft px-5 font-semibold text-brand-deep focus:outline-none focus-visible:ring-2 focus-visible:ring-mint">@foreach ($activitesSim as $valeur => $libelle)<option value="{{ $valeur }}" @selected($valeur === $activiteDefaut)>{{ $libelle }}</option>@endforeach</select></label></p>
      <p class="mt-6 flex flex-wrap items-end justify-center gap-x-5" aria-live="polite"><span data-out="monthly" class="text-[96px] font-semibold leading-[.95] tracking-[-.045em] text-brand lg:text-[150px]"></span><span class="pb-3 text-[28px] font-semibold text-[#2E9A86] lg:pb-5 lg:text-[34px]">{{ __('FCFA / mois') }}</span></p>
      <p class="mt-6 text-[15px] text-muted">{{ __('Total à rembourser, hors frais et taxes :') }} <span data-out="total"></span> {{ __('FCFA') }} {{ __('· Frais de gestion :') }} <span data-out="frais"></span> {{ __('FCFA') }} (<span data-out="frais_taux"></span> {{ __('hors taxes') }}) · {{ $creditOfficiel ? __('Taux appliqué :') : __('Taux indicatif :') }} <strong class="font-semibold text-ink"><span data-out="taux">{{ __(':taux %', ['taux' => \App\Support\GrillesEnVigueur::pourcentage(\App\Support\GrillesEnVigueur::courantes()->tauxCredit(), 4)]) }}</span> {{ __('par mois hors taxes') }}</strong> (<span data-out="profil"></span>) · {{ __('Exemple non contractuel.') }}</p>
      <div class="relative mx-auto mt-10 max-w-[640px]" data-bulle><span class="absolute -top-9 -translate-x-1/2 rounded-full bg-brand px-2.5 py-1 text-[12px] font-semibold text-white" style="left: calc(11px + (100% - 22px) * var(--p-bulle, .3))" data-out="short"></span><input type="range" name="amount" class="rng" min="100000" max="5000000" step="50000" value="{{ $montantDepart }}" aria-label="{{ __('Montant du crédit en FCFA') }}"></div>
      <div class="mt-9 flex flex-wrap justify-center gap-3"><button type="button" data-callback="commerce" data-callback-activite class="inline-flex min-h-[56px] items-center justify-center gap-2.5 rounded-full bg-brand px-7 text-[16px] font-semibold text-white transition hover:bg-brand-deep">{{ __('Recevoir mon offre') }}<i class="ico" data-icon="arrow-right"></i></button><a href="{{ url('/credit') }}#pieces" class="inline-flex min-h-[56px] items-center gap-2.5 rounded-full bg-mint-soft px-7 text-[16px] font-semibold text-brand-deep transition hover:bg-mint/40"><i class="ico" data-icon="file-text-alt"></i>{{ __('Voir les pièces à fournir') }}</a></div>
    </div>
    {{-- Téléphone --}}
    <div data-sim="credit" class="md:hidden">
      <p class="eyebrow flex items-center gap-2.5 text-brand"><img src="{{ asset('images/pictos/calculatrice.webp') }}" alt="" class="h-6 w-6">{{ __('Simulateur') }}</p>
      <h2 class="mt-3 text-[28px] font-semibold leading-tight tracking-[-.02em] text-ink">{{ __('Votre mensualité') }}</h2>
      <div class="mt-4 space-y-3.5 rounded-[26px] bg-white p-5 shadow-card">
        <label class="flex items-center gap-3 rounded-2xl border border-trait p-3"><span class="grid h-11 w-11 shrink-0 place-items-center rounded-full bg-mint-soft"><img src="{{ asset('images/pictos/argent.webp') }}" alt="" class="h-8 w-8"></span><span class="min-w-0 flex-1"><span class="block text-[12px] text-muted">{{ __('Montant') }}</span><span class="flex items-baseline gap-1.5"><input type="text" name="amount" inputmode="numeric" autocomplete="off" data-min="100000" data-max="200000000" value="{{ $montantAffiche }}" class="w-[6.8em] min-w-0 border-b border-dashed border-brand/35 bg-transparent text-[16px] font-semibold text-ink focus:border-brand focus:outline-none"><span class="text-[16px] font-semibold text-ink">{{ __('FCFA') }}</span></span></span></label>
        <label class="flex items-center gap-3 rounded-2xl border border-trait p-3"><span class="grid h-11 w-11 shrink-0 place-items-center rounded-full bg-mint-soft"><img src="{{ asset('images/pictos/echeancier.webp') }}" alt="" class="h-8 w-8"></span><span class="min-w-0 flex-1"><span class="block text-[12px] text-muted">{{ __('Durée') }}</span><select name="months" class="w-full cursor-pointer appearance-none bg-transparent text-[16px] font-semibold text-ink focus:outline-none">@foreach ($dureesSim as $mois)<option value="{{ $mois }}" @selected($mois === 12)>{{ __(':n mois', ['n' => $mois]) }}</option>@endforeach</select></span></label>
        <label class="flex items-center gap-3 rounded-2xl border border-trait p-3"><span class="grid h-11 w-11 shrink-0 place-items-center rounded-full bg-mint-soft"><img src="{{ asset('images/pictos/marche.webp') }}" alt="" class="h-8 w-8"></span><span class="min-w-0 flex-1"><span class="block text-[12px] text-muted">{{ __('Activité') }}</span><select name="activite" data-activite class="w-full cursor-pointer appearance-none bg-transparent text-[16px] font-semibold text-ink focus:outline-none">@foreach ($activitesSim as $valeur => $libelle)<option value="{{ $valeur }}" @selected($valeur === $activiteDefaut)>{{ \Illuminate\Support\Str::ucfirst($libelle) }}</option>@endforeach</select></span></label>
        <div class="rounded-2xl bg-brand px-4 py-3.5 text-center text-white"><p class="text-[12px] text-white/80">{{ __('Par mois · exemple') }}</p><p class="mt-0.5 text-[22px] font-semibold text-mint" aria-live="polite">≈ <span data-out="monthly"></span> {{ __('FCFA') }}</p></div>
        <button type="button" data-callback="commerce" data-callback-activite class="flex min-h-[52px] w-full items-center justify-center gap-2 rounded-full bg-gradient-to-b from-[#2B6A5C] to-brand text-[16px] font-semibold text-white shadow-[0_8px_20px_rgb(30_83_71/.3)]"><i class="ico" data-icon="phone"></i>{{ __('Être rappelé') }}</button>
        <p class="text-center text-[11px] leading-snug text-muted">{{ __('Frais de gestion :') }} <span data-out="frais"></span> {{ __('FCFA') }} (<span data-out="frais_taux"></span> {{ __('hors taxes') }}). {{ $creditOfficiel ? __('Taux appliqué :') : __('Taux indicatif :') }} <strong class="font-semibold text-ink"><span data-out="taux">{{ __(':taux %', ['taux' => \App\Support\GrillesEnVigueur::pourcentage(\App\Support\GrillesEnVigueur::courantes()->tauxCredit(), 4)]) }}</span> {{ __('par mois hors taxes') }}</strong> (<span data-out="profil"></span>). {{ __('Exemple non contractuel.') }}</p>
      </div>
    </div>
  </div>

@include('partials.simulateurs.rappel', ['typeSimulation' => 'credit', 'montantDefaut' => $montantDepart, 'activiteDefaut' => $activiteDefaut])
</section>
@if ($fenetre)
</dialog>
@endif
