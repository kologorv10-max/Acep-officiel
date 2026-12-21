{{-- Pied de page (maquette définitive, Refonte_Acep 10/12/2026) : logo et signature, trois coordonnées illustrées,
     quatre colonnes de liens (Apparence › Menus, accordéons sur téléphone), badges de l’application, ligne du bas
     (siège, pages légales, réseaux, langues) ; main du logo ACEP en filigrane en bas à droite. --}}
<footer class="relative isolate overflow-hidden bg-[#1B4B40] text-white">
  @include('partials.main-acep', ['tourner' => true, 'classe' => 'pointer-events-none absolute bottom-8 right-6 -z-10 hidden w-[340px] text-white/[.05] lg:block'])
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

    <div class="mt-8 grid border-t border-white/15 md:mt-10 md:grid-cols-4 md:gap-8 md:pt-10 lg:grid-cols-[repeat(4,minmax(0,1fr))_auto] lg:gap-x-10">
      {{-- Colonnes de liens : Apparence › Menus (emplacements pied_1 à pied_4) --}}
      @foreach (['pied_1', 'pied_2', 'pied_3', 'pied_4'] as $emplacement)
      @include('partials.menus.pied', ['menu' => \App\Models\Menu::pour($emplacement)])
      @endforeach
      {{-- Application ACEPBF Mobile (liens des stores : Réglages › Paramètres du site) --}}
      <div class="pt-6 md:col-span-4 md:pt-0 lg:col-span-1">
        <p class="text-[12px] font-medium uppercase tracking-[.04em] text-mint">{{ __('ACEPBF Mobile') }}</p>
        <p class="mt-4 max-w-[260px] text-[15px] text-white/85">{{ __('Votre compte dans votre téléphone.') }}</p>
        <div class="mt-4 flex flex-wrap gap-3 lg:flex-col">@include('partials.badges-stores', ['classe' => 'lg:w-[190px]'])</div>
      </div>
    </div>

    <div class="mt-8 flex flex-col gap-2 text-[12px] text-white/75 md:mt-12 md:flex-row md:items-center md:justify-between md:text-[13px]">
      <p class="md:mr-6">{{ __('© 2026 ACEP Burkina SA ·') }} <span class="hidden md:inline">{{ __('Siège : :n', ['n' => $parametres->adresse_siege]) }} ·</span> <a href="{{ url('/conditions-tarifaires') }}" class="lien-pied hover:text-white">{{ __('Conditions tarifaires') }}</a> · <a href="{{ url('/mentions-legales') }}" class="lien-pied hover:text-white" data-i18n="footer.legal">{{ __('Mentions légales') }}</a> · <a href="{{ url('/confidentialite') }}" class="lien-pied hover:text-white" data-i18n="footer.privacy">{{ __('Confidentialité') }}</a></p>
      <p class="flex shrink-0 flex-wrap items-center gap-x-1.5">
        <a href="{{ url('/faq') }}" class="lien-pied hover:text-white">{{ __('FAQ') }}</a> ·
        <a href="{{ url('/contact') }}" class="lien-pied hover:text-white">{{ __('Contact') }}</a> ·
        <a href="{{ url('/documents') }}" class="lien-pied hover:text-white">{{ __('Documents') }}</a> ·
        @if (filled($parametres->facebook))<a href="{{ $parametres->facebook }}" target="_blank" rel="noopener" class="lien-pied hover:text-white">{{ __('Facebook') }}</a> ·@endif
        @if (filled($parametres->linkedin))<a href="{{ $parametres->linkedin }}" target="_blank" rel="noopener" class="lien-pied hover:text-white">{{ __('LinkedIn') }}</a> ·@endif
        <a href="{{ $parametres->whatsappLien() }}" target="_blank" rel="noopener" class="lien-pied hover:text-white">{{ __('WhatsApp') }}</a> ·
        @foreach (\App\Support\Langues::LANGUES as $code => $nomLangue)@if (! $loop->first)/@endif<a href="{{ \App\Support\Langues::urlPageCourante($code) }}" hreflang="{{ $code }}" lang="{{ $code }}" data-lang="{{ $code }}" title="{{ $nomLangue }}" @if ($code === \App\Support\Langues::courante()) aria-current="true" class="lien-pied px-0.5 font-semibold text-white" @else class="lien-pied px-0.5 hover:text-white" @endif>{{ strtoupper($code) }}</a>@endforeach
      </p>
    </div>
  </div>
</footer>
