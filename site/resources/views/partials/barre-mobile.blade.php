{{-- Barre d'actions mobile (maquette définitive : Demander, Appeler, WhatsApp, Agences, Signaler ; icônes au trait
     dans des ronds, « Demander » en vert foncé, WhatsApp en vert d'eau) --}}
<nav id="mobile-actions" aria-label="{{ __('Accès directs') }}" class="fixed inset-x-0 bottom-0 z-30 border-t border-black/5 bg-white pb-[env(safe-area-inset-bottom)] shadow-[0_-6px_20px_rgb(16_35_30/.06)] lg:hidden">
  <ul class="grid grid-cols-5 py-1.5">
    <li><a href="{{ url('/demande') }}" class="flex flex-col items-center gap-1 py-1 text-[12px] font-medium text-brand"><span class="grid h-10 w-10 place-items-center rounded-full bg-brand text-[20px] text-white shadow-[0_4px_12px_rgb(30_83_71/.35)]"><i class="ico" data-icon="plus"></i></span><span>{{ __('Demander') }}</span></a></li>
    <li><a href="{{ $parametres->telephoneLien() }}" class="flex flex-col items-center gap-1 py-1 text-[12px] font-medium text-ink"><span class="grid h-10 w-10 place-items-center rounded-full bg-[#F1F4F3] text-[19px] text-brand"><i class="ico" data-icon="phone"></i></span><span>{{ __('Appeler') }}</span></a></li>
    <li><a href="{{ $parametres->whatsappLien() }}" target="_blank" rel="noopener" class="flex flex-col items-center gap-1 py-1 text-[12px] font-medium text-ink"><span class="grid h-10 w-10 place-items-center rounded-full bg-mint text-[19px] text-brand-deep"><i class="ico" data-icon="message-circle"></i></span><span>{{ __('WhatsApp') }}</span></a></li>
    <li><a href="{{ url('/agences') }}" class="flex flex-col items-center gap-1 py-1 text-[12px] font-medium text-ink"><span class="grid h-10 w-10 place-items-center rounded-full bg-[#F1F4F3] text-[19px] text-brand"><i class="ico" data-icon="map-pin"></i></span><span>{{ __('Agences') }}</span></a></li>
    <li><a href="{{ url('/contact') }}#signaler" class="flex flex-col items-center gap-1 py-1 text-[12px] font-medium text-ink"><span class="grid h-10 w-10 place-items-center rounded-full bg-[#F1F4F3] text-[19px] text-brand"><i class="ico" data-icon="alert-triangle"></i></span><span>{{ __('Signaler') }}</span></a></li>
  </ul>
</nav>
