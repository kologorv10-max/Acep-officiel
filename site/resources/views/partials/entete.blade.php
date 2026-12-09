{{-- En-tête et menu mobile (maquette officielle v2). $rubrique : rubrique de la page (lien actif). Menu : Apparence › Menus (emplacement « principal »). --}}
@php
  $lienMenu = fn (string $r) => $rubrique === $r
      ? 'text-brand font-semibold after:absolute after:inset-x-3 after:-bottom-[2px] after:h-[3px] after:rounded-full after:bg-mint'
      : 'text-ink hover:text-brand';
  $liensMenu = \App\Models\Menu::pour('principal')->liens();
@endphp
<a href="#main" class="skip">{{ __('Aller au contenu') }}</a>
<header id="siteHeader" class="sticky top-0 z-40 bg-white/95 backdrop-blur transition-shadow">
  <div class="wrap flex h-[72px] items-center justify-between gap-4">
    <a href="{{ url('/') }}" class="shrink-0" aria-label="{{ __('ACEP Burkina — accueil') }}"><img src="{{ asset('images/logo-acep.png') }}" alt="{{ __('ACEP — La réussite à portée de main') }}" width="146" height="55" class="h-[44px] w-auto"></a>
    <nav class="hidden lg:block" aria-label="{{ __('Navigation principale') }}">@include('partials.menus.principal-ordi', ['liens' => $liensMenu])</nav>
    <div class="flex items-center gap-2">
      <a href="{{ url('/demande') }}#suivi" class="group relative grid h-11 w-11 place-items-center rounded-full text-[20px] text-brand hover:bg-mint-soft" aria-label="{{ __('Suivre ma demande') }}"><i class="ico " data-icon="file-search"></i><span class="pointer-events-none absolute top-full mt-1 hidden whitespace-nowrap rounded-lg bg-anthracite px-2 py-1 text-[11px] text-white group-hover:block" data-i18n="act.track">{{ __('Suivre ma demande') }}</span></a>
      <div class="hidden sm:block"><div class="flex items-center rounded-full border border-black/10 p-0.5 text-[12px]" role="group" aria-label="{{ __('Langue') }}"><button type="button" data-lang="fr" class="rounded-full px-2.5 py-1.5">FR</button><button type="button" data-lang="en" class="rounded-full px-2.5 py-1.5">EN</button></div></div>
      <button type="button" data-callback class="hidden items-center gap-2 whitespace-nowrap rounded-full bg-brand px-5 py-3 text-[14px] font-semibold text-white transition hover:bg-brand-deep lg:inline-flex"><i class="ico " data-icon="phone-incoming"></i><span data-i18n="cta.callback">{{ __('Être rappelé') }}</span></button>
      <button id="menuBtn" type="button" class="grid h-11 w-11 place-items-center rounded-full bg-mint-soft text-xl text-brand lg:hidden" aria-label="{{ __('Menu') }}" aria-expanded="false" aria-controls="mobileMenu"><i class="ico " data-icon="menu"></i></button>
    </div>
  </div>
</header>
  <div id="mobileMenu" hidden class="fixed inset-x-0 bottom-0 top-[72px] z-40 overflow-y-auto bg-white lg:hidden">
    <nav class="wrap pb-28 pt-2" aria-label="{{ __('Navigation mobile') }}">@include('partials.menus.principal-mobile', ['liens' => $liensMenu])
      <div class="mt-5 flex items-center justify-between"><a href="{{ url('/demande') }}#suivi" class="flex items-center gap-2 text-[15px] font-semibold text-brand"><i class="ico " data-icon="file-search"></i><span data-i18n="act.track">{{ __('Suivre ma demande') }}</span></a><div class="flex items-center rounded-full border border-black/10 p-0.5 text-[12px]" role="group" aria-label="{{ __('Langue') }}"><button type="button" data-lang="fr" class="rounded-full px-2.5 py-1.5">FR</button><button type="button" data-lang="en" class="rounded-full px-2.5 py-1.5">EN</button></div></div>
      <p data-lang-note hidden class="mt-3 text-[12px] text-muted" data-i18n="lang.note">{{ __('La version anglaise du site arrive bientôt.') }}</p>
    </nav>
  </div>
