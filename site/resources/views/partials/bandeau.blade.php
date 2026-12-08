{{--
  Bandeau de haut de page (balisage des pages Crédit, Épargne, Services de la maquette officielle v2).
  $image (fichier de public/images), $page (libellé du fil d'Ariane), $surtitre, $titre (texte), $titreMint (fin du titre
  en turquoise, facultatif), $intro (facultatif), $boutons (facultatif : [[libellé, adresse, icône, style : mint|contour]]).
--}}
<section class="relative isolate overflow-hidden bg-brand text-white">
  <img src="{{ asset('images/'.$image) }}" alt="" class="absolute inset-0 -z-10 h-full w-full object-cover opacity-35">
  <div class="absolute inset-0 -z-10 bg-gradient-to-r from-brand via-brand/90 to-brand/40"></div>
  <div class="wrap py-8 md:py-12"><nav aria-label="Fil d’Ariane" class="text-[12px] text-white/75"><a href="{{ url('/') }}" class="hover:underline">Accueil</a> <span aria-hidden="true">/</span> <span class="font-medium text-white" aria-current="page">{{ $page }}</span></nav>
    <p class="eyebrow mt-5 text-mint">{{ $surtitre }}</p>
    <h1 class="mt-2 max-w-[760px] text-[32px] font-semibold leading-[1.08] tracking-[-.02em] md:text-[46px]">{{ $titre }}@isset($titreMint) <span class='text-mint'>{{ $titreMint }}</span>@endisset</h1>
@isset($intro)
    <p class="mt-3 max-w-[620px] text-[15px] leading-relaxed text-white/85 md:text-[17px]">{{ $intro }}</p>
@endisset
@if (! empty($boutons))
    <div class="mt-6 flex flex-wrap gap-3">@foreach ($boutons as [$libelle, $adresse, $ico, $style])<a href="{{ $adresse }}" class="group inline-flex min-h-[48px] items-center justify-center gap-2 rounded-full px-6 text-[14px] font-semibold transition hover:-translate-y-0.5 {{ $style === 'mint' ? 'bg-mint text-brand-deep hover:bg-mint-hover' : 'border border-white/40 text-white hover:bg-white hover:text-brand' }} ">{{ $libelle }}<i class="ico transition-transform group-hover:translate-x-0.5" data-icon="{{ $ico }}"></i></a>@endforeach</div>
@endif
  </div>
</section>
