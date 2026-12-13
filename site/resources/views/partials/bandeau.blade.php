{{--
  Bandeau de haut de page des pages ajoutées (FAQ, Contact, Documents, Conditions tarifaires, Mentions légales,
  Confidentialité), au style des pages Crédit, Épargne, Services et Recrutements de la maquette définitive : fond vert
  d'eau, fil d'Ariane, titre souligné d'une vague, boutons à droite, pastilles « Aller à ».
  $page (libellé du fil d'Ariane), $titre, $titreMint (suite du titre, facultatif), $intro (facultatif),
  $boutons (facultatif : [[libellé, adresse, icône, style : mint = bouton plein | contour = bouton blanc]]),
  $raccourcis (facultatif : [[adresse « #ancre » ou « /chemin », pictogramme de public/images/pictos, libellé]]).
  $image et $surtitre (ancien bandeau photo) sont acceptés et ignorés.
--}}
@php
  $boutons = $boutons ?? [];
  $raccourcis = $raccourcis ?? [];
@endphp
<section class="bg-mint-soft pb-7 pt-6 md:pb-12 md:pt-10">
  <div class="wrap">
    <nav aria-label="Fil d’Ariane" class="text-[13px] text-muted md:text-[15px]"><a href="{{ url('/') }}" class="hover:text-brand hover:underline">Accueil</a> <span aria-hidden="true" class="mx-1">›</span> <span aria-current="page">{{ $page }}</span></nav>
    <div class="mt-4 flex flex-col gap-6 md:mt-7 lg:flex-row lg:items-end lg:justify-between">
      <div>
        <h1 class="max-w-[680px] text-[30px] font-semibold leading-[1.15] tracking-[-.02em] text-ink md:text-[44px]">{{ $titre }}@isset($titreMint) {{ $titreMint }}@endisset</h1>
        <span class="vague-titre mt-4 hidden h-3 w-[180px] md:block" aria-hidden="true"></span>
@isset($intro)
        <p class="mt-4 max-w-[620px] text-[15px] leading-relaxed text-muted md:text-[16px]">{{ $intro }}</p>
@endisset
      </div>
@if ($boutons)
      <div class="{{ $raccourcis ? 'hidden md:flex' : 'flex' }} shrink-0 flex-wrap gap-3 lg:mb-3">@foreach ($boutons as [$libelle, $adresse, $ico, $style])<a href="{{ $adresse }}" class="inline-flex min-h-[52px] items-center justify-center gap-2.5 rounded-full px-6 text-[16px] font-semibold transition hover:-translate-y-0.5 {{ $style === 'mint' ? 'bg-brand text-white shadow-[0_8px_20px_rgb(30_83_71/.32)] hover:bg-brand-deep' : 'bg-white text-brand shadow-card' }}"><i class="ico" data-icon="{{ $ico }}"></i>{{ $libelle }}</a>@endforeach</div>
@endif
    </div>
@if ($raccourcis)
    <div class="mt-5 flex items-center gap-3 md:mt-7">
      <p class="hidden shrink-0 text-[15px] font-semibold text-ink md:block">Aller à :</p>
      <ul class="no-scrollbar -mr-5 flex gap-2.5 overflow-x-auto pr-5 md:mr-0 md:flex-wrap md:gap-2 md:overflow-visible md:pr-0" aria-label="Dans cette page">
@foreach ($raccourcis as [$lien, $picto, $libelle])
        <li class="shrink-0"><a href="{{ str_starts_with($lien, '#') ? $lien : url($lien) }}" class="inline-flex min-h-[38px] items-center gap-2 rounded-full bg-white py-1 pl-1 pr-3.5 text-[14px] font-semibold text-ink shadow-card transition hover:-translate-y-0.5 hover:bg-brand hover:text-white md:pr-3"><img src="{{ asset('images/pictos/'.$picto.'.webp') }}" alt="" class="h-[30px] w-[30px] rounded-full bg-white object-contain p-0.5" loading="lazy">{{ $libelle }}</a></li>
@endforeach
      </ul>
    </div>
@endif
  </div>
</section>
