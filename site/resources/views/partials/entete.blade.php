{{-- En-tête et menu mobile (maquette définitive, Refonte_Acep/Acep). $rubrique : rubrique de la page (lien actif). Menu : Apparence › Menus (emplacement « principal »). --}}
@php
  $lienMenu = fn (string $r) => $rubrique === $r
      ? 'text-brand font-semibold after:absolute after:inset-x-3 after:-bottom-[2px] after:h-[3px] after:rounded-full after:bg-mint'
      : 'text-ink hover:text-brand';
  $liensMenu = \App\Models\Menu::pour('principal')->liens();
@endphp
<a href="#main" class="skip">{{ __('Aller au contenu') }}</a>
<header id="siteHeader" class="sticky top-0 z-40 border-b border-trait bg-white/95 backdrop-blur transition-shadow">
  <div class="wrap flex h-[64px] items-center justify-between gap-3 lg:h-[80px]">
    <a href="{{ url('/') }}" class="shrink-0" aria-label="{{ __('ACEP Burkina — accueil') }}"><img src="{{ asset('images/logo-acep.png') }}" alt="{{ __('ACEP — La réussite à portée de main') }}" width="146" height="55" class="h-[36px] w-auto lg:h-[44px]"></a>
    <nav class="hidden lg:block" aria-label="{{ __('Navigation principale') }}">@include('partials.menus.principal-ordi', ['liens' => $liensMenu])</nav>
    <div class="flex items-center gap-2 lg:gap-3">
      <a href="{{ url('/credit') }}#simulateur" class="grid h-11 w-11 place-items-center rounded-full bg-white text-[19px] text-brand shadow-card lg:hidden" aria-label="{{ __('Simuler mon crédit') }}"><i class="ico" data-icon="calculator"></i></a>
      <a href="{{ url('/demande') }}#suivi" class="hidden h-10 items-center gap-1.5 whitespace-nowrap rounded-full bg-white px-3.5 text-[14px] font-semibold text-brand shadow-card transition hover:bg-mint-soft xl:inline-flex" title="{{ __('Suivre ma demande') }}"><i class="ico text-[17px] text-mint-hover" data-icon="clipboard-check"></i><span>{{ __('Suivi') }}</span></a>
      @include('partials.langues.selecteur')
      <button type="button" data-callback class="hidden h-12 items-center gap-2.5 whitespace-nowrap w-12 justify-center rounded-full bg-brand px-0 text-[15px] xl:w-auto xl:px-6 font-semibold text-white shadow-[0_8px_20px_rgb(30_83_71/.32)] transition hover:bg-brand-deep lg:inline-flex"><i class="ico text-[18px]" data-icon="phone"></i><span class="sr-only xl:not-sr-only" data-i18n="cta.callback">{{ __('Être rappelé') }}</span></button>
      <button id="menuBtn" type="button" class="grid h-11 w-11 place-items-center rounded-full bg-brand text-xl text-white shadow-[0_6px_16px_rgb(30_83_71/.3)] lg:hidden" aria-label="{{ __('Menu') }}" aria-expanded="false" aria-controls="mobileMenu"><i class="ico" data-icon="menu"></i></button>
    </div>
  </div>
</header>
  <div id="mobileMenu" hidden class="fixed inset-x-0 bottom-0 top-[64px] z-40 overflow-y-auto bg-white lg:hidden">
    <nav class="wrap pb-28 pt-2" aria-label="{{ __('Navigation mobile') }}">@include('partials.menus.principal-mobile', ['liens' => $liensMenu])
      <div class="mt-5 flex items-center justify-between"><a href="{{ url('/demande') }}#suivi" class="flex items-center gap-2 text-[15px] font-semibold text-brand"><i class="ico" data-icon="clipboard-check"></i><span data-i18n="act.track">{{ __('Suivre ma demande') }}</span></a><button type="button" data-callback class="inline-flex items-center gap-2 rounded-full bg-brand px-5 py-3 text-[14px] font-semibold text-white"><i class="ico" data-icon="phone"></i>{{ __('Être rappelé') }}</button></div>
    </nav>
  </div>
