{{-- Pied de page (maquette officielle v2) --}}
<footer class="bg-brand-deep text-white">
  <div class="wrap pb-6 pt-10">
    <div class="grid gap-8 md:grid-cols-2 lg:grid-cols-[1.5fr_1fr_1fr_1fr_1.1fr]">
      <div>
        <img src="{{ asset('images/logo-acep-blanc.png') }}" alt="{{ __('ACEP — La réussite à portée de main') }}" width="146" height="55" class="h-[44px] w-auto">
        <ul class="mt-5 space-y-2.5 text-[14px]">
          <li><a href="{{ $parametres->telephoneLien() }}" class="flex items-center gap-3 font-semibold hover:text-mint"><span class="grid h-9 w-9 place-items-center rounded-full bg-white/10 text-mint"><i class="ico " data-icon="phone"></i></span>{{ $parametres->telephone }}</a></li>
          <li><a href="{{ $parametres->whatsappLien() }}" target="_blank" rel="noopener" class="flex items-center gap-3 font-semibold hover:text-mint"><span class="grid h-9 w-9 place-items-center rounded-full bg-white/10 text-mint"><i class="ico " data-icon="message-circle"></i></span>{{ __('WhatsApp :n', ['n' => $parametres->whatsapp]) }}</a></li>
          <li class="flex items-center gap-3"><span class="grid h-9 w-9 place-items-center rounded-full bg-white/10 text-mint"><i class="ico " data-icon="clock"></i></span><span data-i18n="top.hours">{{ $parametres->horairesCourts() }}</span></li>
          <li class="flex items-start gap-3 text-[12px] text-white/80"><span class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-white/10 text-mint"><i class="ico " data-icon="map-pin"></i></span><span class="pt-1">{{ __('Siège : :n', ['n' => $parametres->adresse_siege]) }}</span></li>
        </ul>
      </div>
      {{-- Colonnes de liens : Apparence › Menus (emplacements pied_1 à pied_3) --}}
      @foreach (['pied_1', 'pied_2', 'pied_3'] as $emplacement)
      @include('partials.menus.pied', ['menu' => \App\Models\Menu::pour($emplacement)])
      @endforeach
      <div>
        <p class="eyebrow text-mint" data-i18n="footer.app">{{ __('Suivez votre demande avec ACEPBF Mobile') }}</p>
        <div class="mt-3 grid gap-2">
          <a href="{{ $parametres->application_android }}" target="_blank" rel="noopener" class="flex items-center gap-3 rounded-2xl bg-white/10 px-4 py-2 hover:bg-white/15"><i class="ico text-[22px] text-mint" data-icon="smartphone"></i><span class="text-[11px] leading-tight text-white/80">{{ __('Télécharger sur') }}<br><strong class="text-[14px] text-white">{{ __('Google Play') }}</strong></span></a>
          <a href="{{ $parametres->application_ios }}" target="_blank" rel="noopener" class="flex items-center gap-3 rounded-2xl bg-white/10 px-4 py-2 hover:bg-white/15"><i class="ico text-[22px] text-mint" data-icon="smartphone"></i><span class="text-[11px] leading-tight text-white/80">{{ __('Télécharger sur') }}<br><strong class="text-[14px] text-white">{{ __('App Store') }}</strong></span></a>
        </div>
        <div class="mt-4 flex gap-2" aria-label="{{ __('Réseaux sociaux') }}">
          <a href="{{ $parametres->facebook }}" target="_blank" rel="noopener" aria-label="{{ __('Facebook (nouvel onglet)') }}" class="grid h-10 w-10 place-items-center rounded-full bg-white/10 hover:bg-mint hover:text-brand-deep"><i class="ico " data-icon="facebook"></i></a>
          <a href="{{ $parametres->whatsappLien() }}" target="_blank" rel="noopener" aria-label="{{ __('WhatsApp (nouvel onglet)') }}" class="grid h-10 w-10 place-items-center rounded-full bg-white/10 hover:bg-mint hover:text-brand-deep"><i class="ico " data-icon="message-circle"></i></a>
        </div>
      </div>
    </div>
    <div class="mt-8 flex flex-col gap-2 border-t border-white/15 pt-5 text-[11px] text-white/70 md:flex-row md:items-center md:justify-between">
      <p>{{ __('© 2026 ACEP Burkina SA ·') }} <a href="{{ url('/mentions-legales') }}" class="hover:text-white" data-i18n="footer.legal">{{ __('Mentions légales') }}</a> · <a href="{{ url('/confidentialite') }}" class="hover:text-white" data-i18n="footer.privacy">{{ __('Confidentialité') }}</a></p>
      <p class="flex items-center gap-1"><i class="ico " data-icon="globe"></i>@foreach (\App\Support\Langues::LANGUES as $code => $nomLangue)@if (! $loop->first)|@endif<a href="{{ \App\Support\Langues::urlPageCourante($code) }}" hreflang="{{ $code }}" lang="{{ $code }}" data-lang="{{ $code }}" title="{{ $nomLangue }}" @if ($code === \App\Support\Langues::courante()) aria-current="true" class="px-1 font-bold" @else class="px-1 opacity-60" @endif>{{ strtoupper($code) }}</a>@endforeach</p>
    </div>
  </div>
</footer>
