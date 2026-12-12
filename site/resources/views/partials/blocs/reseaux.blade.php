{{-- Bloc « Réseaux sociaux » de l'éditeur : adresses de Réglages › Paramètres du site (un réseau sans adresse n'est
     pas affiché). Option style : icones (pastilles rondes) ou noms (icône et nom du réseau). --}}
@php
  $reseaux = array_filter([
      ['Facebook', 'facebook', $parametres->facebook],
      ['LinkedIn', 'linkedin', $parametres->linkedin],
      ['WhatsApp', 'message-circle', filled($parametres->whatsapp) ? $parametres->whatsappLien() : null],
  ], fn ($r) => filled($r[2]));
  $avecNoms = ($options['style'] ?? 'icones') === 'noms';
@endphp
@if ($reseaux)
<ul class="mt-6 flex flex-wrap items-center gap-3" aria-label="{{ __('Réseaux sociaux') }}">
  @foreach ($reseaux as [$nom, $icone, $adresse])
    <li>
      @if ($avecNoms)
        <a href="{{ $adresse }}" target="_blank" rel="noopener" class="inline-flex min-h-[44px] items-center gap-2 rounded-full border border-black/10 bg-white px-4 text-[14px] font-semibold text-brand transition hover:bg-brand hover:text-white"><i class="ico text-[18px]" data-icon="{{ $icone }}"></i>{{ $nom }}</a>
      @else
        <a href="{{ $adresse }}" target="_blank" rel="noopener" class="grid h-11 w-11 place-items-center rounded-full bg-brand text-[20px] text-white transition hover:bg-brand-deep" aria-label="{{ $nom }}" title="{{ $nom }}"><i class="ico" data-icon="{{ $icone }}"></i></a>
      @endif
    </li>
  @endforeach
</ul>
@endif
