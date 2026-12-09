{{-- Barre d'actions mobile (maquette officielle v2) --}}
<nav id="mobile-actions" aria-label="{{ __('Accès directs') }}" class="fixed inset-x-0 bottom-0 z-30 border-t border-black/5 bg-white/95 backdrop-blur lg:hidden">
  <ul class="grid grid-cols-4">
    <li><a href="{{ $parametres->telephoneLien() }}" class="flex flex-col items-center gap-0.5 py-2 text-[11px] font-semibold text-brand"><span class="grid h-9 w-9 place-items-center rounded-full bg-mint-soft text-[19px]"><i class="ico " data-icon="phone"></i></span><span data-i18n="act.call">{{ __('Appeler') }}</span></a></li>
    <li><a href="{{ $parametres->whatsappLien() }}" target="_blank" rel="noopener" class="flex flex-col items-center gap-0.5 py-2 text-[11px] font-semibold text-brand"><span class="grid h-9 w-9 place-items-center rounded-full bg-mint-soft text-[19px]"><i class="ico " data-icon="message-circle"></i></span><span data-i18n="act.wa">{{ __('WhatsApp') }}</span></a></li>
    <li><a href="{{ url('/agences') }}" class="flex flex-col items-center gap-0.5 py-2 text-[11px] font-semibold text-brand"><span class="grid h-9 w-9 place-items-center rounded-full bg-mint-soft text-[19px]"><i class="ico " data-icon="map-pin"></i></span><span data-i18n="act.agency">{{ __('Agences') }}</span></a></li>
    <li class="p-1.5"><button type="button" data-callback class="flex h-full w-full flex-col items-center justify-center gap-0.5 rounded-2xl bg-brand py-1.5 text-[11px] font-semibold text-white"><span class="text-[19px]"><i class="ico " data-icon="phone-incoming"></i></span><span data-i18n="cta.callback">{{ __('Être rappelé') }}</span></button></li>
  </ul>
</nav>
