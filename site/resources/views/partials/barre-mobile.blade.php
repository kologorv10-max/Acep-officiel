{{-- Barre d'actions mobile (refonte, Accueil V2 : Demander, Appeler, WhatsApp, Agences, Signaler) --}}
<nav id="mobile-actions" aria-label="{{ __('Accès directs') }}" class="fixed inset-x-0 bottom-0 z-30 border-t border-black/5 bg-white/95 pb-[env(safe-area-inset-bottom)] backdrop-blur lg:hidden">
  <ul class="grid grid-cols-5">
    <li class="p-1.5"><a href="{{ url('/demande') }}" class="flex h-full w-full flex-col items-center justify-center gap-0.5 rounded-2xl bg-brand py-1.5 text-[11px] font-semibold text-white"><span class="grid h-7 w-7 place-items-center rounded-full bg-mint text-[17px] text-brand-deep"><i class="ico " data-icon="plus"></i></span><span>{{ __('Demander') }}</span></a></li>
    <li><a href="{{ $parametres->telephoneLien() }}" class="flex flex-col items-center gap-0.5 py-2 text-[11px] font-semibold text-brand"><img src="{{ asset('images/pictos/appeler.webp') }}" alt="" class="h-8 w-8 object-contain"><span>{{ __('Appeler') }}</span></a></li>
    <li><a href="{{ $parametres->whatsappLien() }}" target="_blank" rel="noopener" class="flex flex-col items-center gap-0.5 py-2 text-[11px] font-semibold text-brand"><img src="{{ asset('images/pictos/whatsapp.webp') }}" alt="" class="h-8 w-8 object-contain"><span>{{ __('WhatsApp') }}</span></a></li>
    <li><a href="{{ url('/agences') }}" class="flex flex-col items-center gap-0.5 py-2 text-[11px] font-semibold text-brand"><img src="{{ asset('images/pictos/agence.webp') }}" alt="" class="h-8 w-8 object-contain"><span>{{ __('Agences') }}</span></a></li>
    <li><a href="{{ url('/contact') }}#signaler" class="flex flex-col items-center gap-0.5 py-2 text-[11px] font-semibold text-brand"><img src="{{ asset('images/pictos/signaler.webp') }}" alt="" class="h-8 w-8 object-contain"><span>{{ __('Signaler') }}</span></a></li>
  </ul>
</nav>
