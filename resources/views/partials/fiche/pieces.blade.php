{{-- Pièces à fournir (fiche produit), tuiles illustrées de la maquette définitive (Refonte_Acep, 10/12/2026) --}}
@php
  $piecesFiche = [
    ['piece-identite', 'CNIB ou passeport', 'copie simple'],
    ['photo', 'Photo d’identité', 'récente'],
    ['justificatif-domicile', 'Justificatif de résidence', 'eau, électricité ou certificat'],
    ['boutique', 'RCCM + IFU', 'pour les entreprises'],
    ['contrat', 'Agrément ou autorisation', 'pour certaines professions'],
  ];
@endphp
<section class="py-8 md:py-16"><div class="wrap"><div id="pieces" class="scroll-mt-24">
  <h2 class="flex items-center gap-3 text-[22px] font-semibold tracking-[-.02em] text-ink md:gap-4 md:text-[34px]"><span class="grid h-11 w-11 shrink-0 place-items-center rounded-full bg-mint-soft md:h-[52px] md:w-[52px]"><img src="{{ asset('images/pictos/contrat.webp') }}" alt="" class="h-7 w-7 md:h-9 md:w-9" loading="lazy"></span>Pièces à fournir</h2>
  <ul class="mt-5 grid grid-cols-2 gap-2.5 md:mt-8 md:grid-cols-3 md:gap-5 lg:grid-cols-5">@foreach ($piecesFiche as [$picto, $libelle, $precision])<li class="flex flex-col items-center gap-2 rounded-[16px] bg-mint-soft px-2 py-4 text-center md:gap-3 md:rounded-[22px] md:py-6"><span class="grid h-16 w-16 place-items-center rounded-full bg-white md:h-24 md:w-24"><img src="{{ asset('images/pictos/'.$picto.'.webp') }}" alt="" class="h-11 w-11 md:h-16 md:w-16" loading="lazy"></span><span class="text-[13px] font-semibold leading-tight text-ink md:text-[15px]">{{ $libelle }}</span><span class="-mt-1 text-[12px] leading-tight text-muted">{{ $precision }}</span></li>@endforeach</ul>
  <p class="mt-5 text-[13px] text-muted">Association ou fondation : récépissé, statuts et IFU en plus. Votre conseiller vous aide.</p>
</div></div></section>
