{{-- Pied de page (maquette définitive, Refonte_Acep 10/12/2026) : logo et signature, trois coordonnées illustrées,
     colonnes de liens (Apparence › Menus, accordéons sur téléphone), carte « Besoin d'aide ? », ligne du bas
     (siège, pages légales, réseaux, langues) ; motif de la main ACEP en filigrane. --}}
<footer class="relative isolate overflow-hidden bg-[#1B4B40] text-white">
  <svg aria-hidden="true" class="pointer-events-none absolute -right-10 bottom-0 -z-10 hidden h-[460px] w-[340px] text-white/[.07] lg:block" viewBox="0 0 340 460" fill="currentColor"><rect x="30" y="0" width="62" height="380" rx="31"/><rect x="118" y="0" width="62" height="330" rx="31"/><rect x="206" y="0" width="62" height="360" rx="31"/><path d="M290 70a50 50 0 0 1 50 50v340H210l-60-80 70-40 20 30V120a50 50 0 0 1 50-50z" opacity=".8"/></svg>
  <div class="wrap pb-24 pt-9 md:pb-8 md:pt-16">
    <div class="flex flex-col gap-6 md:flex-row md:items-start md:justify-between">
      <div>
        <img src="{{ asset('images/logo-acep-blanc.png') }}" alt="{{ __('ACEP — La réussite à portée de main') }}" width="146" height="55" class="h-[40px] w-auto md:h-[48px]">
        <p class="mt-3 hidden text-[16px] text-white/80 md:block">{{ __('La réussite à portée de main') }}</p>
      </div>
      <ul class="grid gap-4 md:flex md:gap-10">
        <li><a href="{{ $parametres->telephoneLien() }}" class="flex items-center gap-3 hover:text-mint"><span class="grid h-11 w-11 shrink-0 place-items-center rounded-full bg-white"><img src="{{ asset('images/pictos/appeler.webp') }}" alt="" class="h-8 w-8" loading="lazy"></span><span><span class="block text-[16px] font-semibold leading-tight md:text-[17px]">{{ $parametres->telephone }}</span><span class="block text-[13px] text-white/75 md:text-[15px]">{{ __('Appel au siège') }}</span></span></a></li>
        <li><a href="{{ $parametres->whatsappLien() }}" target="_blank" rel="noopener" class="flex items-center gap-3 hover:text-mint"><span class="grid h-11 w-11 shrink-0 place-items-center rounded-full bg-white"><img src="{{ asset('images/pictos/whatsapp.webp') }}" alt="" class="h-8 w-8" loading="lazy"></span><span><span class="block text-[16px] font-semibold leading-tight md:text-[17px]">{{ $parametres->whatsapp }}</span><span class="block text-[13px] text-white/75 md:text-[15px]">{{ __('WhatsApp') }}</span></span></a></li>
        <li class="flex items-center gap-3"><span class="grid h-11 w-11 shrink-0 place-items-center rounded-full bg-white"><img src="{{ asset('images/pictos/echeancier.webp') }}" alt="" class="h-8 w-8" loading="lazy"></span><span><span class="block text-[16px] font-semibold leading-tight md:text-[17px]" data-i18n="top.hours">{{ $parametres->horairesCourts() }}</span><span class="block text-[13px] text-white/75 md:text-[15px]">{{ __('Horaires des agences') }}</span></span></li>
      </ul>
    </div>

    <div class="mt-8 grid border-t border-white/15 md:mt-10 md:grid-cols-3 md:gap-8 md:pt-10 lg:grid-cols-[1fr_1fr_1fr_320px]">
      {{-- Colonnes de liens : Apparence › Menus (emplacements pied_1 à pied_3) --}}
      @foreach (['pied_1', 'pied_2', 'pied_3'] as $emplacement)
      @include('partials.menus.pied', ['menu' => \App\Models\Menu::pour($emplacement)])
      @endforeach
      {{-- « Besoin d'aide ? » : les trois démarches les plus demandées, en pictogrammes --}}
      <div class="mt-6 md:col-span-3 md:mt-0 lg:col-span-1">
        <p class="text-[15px] font-semibold md:hidden">{{ __('Besoin d’aide ?') }}</p>
        <div class="mt-3 grid grid-cols-3 gap-2.5 md:mt-0 md:block md:rounded-[24px] md:border md:border-white/15 md:bg-white/[.06] md:p-6 md:backdrop-blur-sm">
          <p class="hidden text-[12px] font-medium uppercase tracking-[.04em] text-mint md:block">{{ __('Besoin d’aide ?') }}</p>
          <a href="{{ url('/contact') }}#signaler" class="flex flex-col items-center gap-2 rounded-2xl bg-white/[.08] p-3 text-center text-[12px] font-semibold transition hover:text-mint md:mt-4 md:flex-row md:bg-transparent md:p-0 md:text-left md:text-[17px]"><span class="grid h-10 w-10 shrink-0 place-items-center rounded-full bg-white"><img src="{{ asset('images/pictos/signaler.webp') }}" alt="" class="h-7 w-7" loading="lazy"></span>{{ __('Signaler un problème') }}</a>
          <a href="{{ url('/demande') }}#suivi" class="flex flex-col items-center gap-2 rounded-2xl bg-white/[.08] p-3 text-center text-[12px] font-semibold transition hover:text-mint md:mt-3 md:flex-row md:bg-transparent md:p-0 md:text-left md:text-[17px]"><span class="grid h-10 w-10 shrink-0 place-items-center rounded-full bg-white"><img src="{{ asset('images/pictos/suivi.webp') }}" alt="" class="h-7 w-7" loading="lazy"></span>{{ __('Suivre ma demande') }}</a>
          <a href="{{ url('/agences') }}" class="flex flex-col items-center gap-2 rounded-2xl bg-white/[.08] p-3 text-center text-[12px] font-semibold transition hover:text-mint md:mt-3 md:flex-row md:bg-transparent md:p-0 md:text-left md:text-[17px]"><span class="grid h-10 w-10 shrink-0 place-items-center rounded-full bg-white"><img src="{{ asset('images/pictos/agence.webp') }}" alt="" class="h-7 w-7" loading="lazy"></span>{{ __('Trouver une agence') }}</a>
        </div>
      </div>
    </div>

    <div class="mt-8 flex flex-col gap-2 text-[12px] text-white/75 md:mt-12 md:flex-row md:items-center md:justify-between md:text-[13px]">
      <p>{{ __('© 2026 ACEP Burkina SA ·') }} <span class="hidden md:inline">{{ __('Siège : :n', ['n' => $parametres->adresse_siege]) }} ·</span> <a href="{{ url('/mentions-legales') }}" class="hover:text-white" data-i18n="footer.legal">{{ __('Mentions légales') }}</a> · <a href="{{ url('/confidentialite') }}" class="hover:text-white" data-i18n="footer.privacy">{{ __('Confidentialité') }}</a></p>
      <p class="flex flex-wrap items-center gap-x-1.5" aria-label="{{ __('Réseaux sociaux') }}">
        @if (filled($parametres->facebook))<a href="{{ $parametres->facebook }}" target="_blank" rel="noopener" class="hover:text-white">{{ __('Facebook') }}</a> ·@endif
        @if (filled($parametres->linkedin))<a href="{{ $parametres->linkedin }}" target="_blank" rel="noopener" class="hover:text-white">{{ __('LinkedIn') }}</a> ·@endif
        <a href="{{ $parametres->whatsappLien() }}" target="_blank" rel="noopener" class="hover:text-white">{{ __('WhatsApp') }}</a> ·
        @foreach (\App\Support\Langues::LANGUES as $code => $nomLangue)@if (! $loop->first)/@endif<a href="{{ \App\Support\Langues::urlPageCourante($code) }}" hreflang="{{ $code }}" lang="{{ $code }}" data-lang="{{ $code }}" title="{{ $nomLangue }}" @if ($code === \App\Support\Langues::courante()) aria-current="true" class="px-0.5 font-semibold text-white" @else class="px-0.5 hover:text-white" @endif>{{ strtoupper($code) }}</a>@endforeach
      </p>
    </div>
  </div>
</footer>
