{{--
  En-tête d'une fiche produit, d'après la fiche Crédit TPE de la maquette définitive (Refonte_Acep, 10/12/2026) :
  bandeau vert d'eau, fil d'Ariane, pictogramme et nom, boutons Être rappelé / Appeler / WhatsApp, accroche, trois
  chiffres clés (champ « Chiffres » de la fiche), image et pastille.
  Sur le site : $edition = false. Dans l'éditeur visuel ($edition = true) : éléments reliés aux champs de la fiche
  marqués data-champ (textes modifiables sur place) et data-champ-image (image de la médiathèque) —
  resources/js/editeur-pages/entete.js, enregistrés par ContenuEditeurController.
--}}
@php
  $edition ??= false;
  [$rubriqueNom, $rubriqueChemin] = \App\Models\Produit::RUBRIQUES[$p['rubrique']];
  $picto = fn (string $valeur, string $classe) => \App\Models\Produit::pictoHtml($valeur, $classe);
  $champ = fn (string $nom, bool $image = false) => $edition ? ' data-champ'.($image ? '-image' : '').'="'.$nom.'"' : '';
  $chiffresEntete = array_slice($p['chiffres'] ?? [], 0, 3);
@endphp
<section class="bg-mint-soft"><div class="wrap grid items-center gap-6 pb-8 pt-5 md:gap-10 md:py-9 lg:grid-cols-[1.15fr_1fr]">
  <div class="relative order-1 lg:order-2"><img{!! $champ('image', true) !!} src="{{ $p['image'] }}" alt="{{ $p['image_alt'] }}" class="aspect-[16/9] w-full rounded-[22px] object-cover md:aspect-square md:rounded-[28px] lg:aspect-[1/1]">
    <span class="absolute bottom-3 left-3 inline-flex items-center gap-2.5 rounded-2xl bg-white py-2 pl-2 pr-4 shadow-card md:-left-8 md:bottom-10"><span class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-mint-soft">{!! $picto($p['icone'], 'h-7 w-7') !!}</span><span class="text-[13px] font-semibold leading-tight text-ink md:text-[15px]">@if ($edition)<span data-champ="badge">{{ $p['badge'] }}</span>@else{{ $p['badge'] }}@endif</span></span>
  </div>
  <div class="order-2 lg:order-1">
    <nav aria-label="{{ __('Fil d’Ariane') }}" class="hidden text-[13px] text-muted md:block md:text-[15px]"><a href="{{ url('/') }}" class="hover:text-brand hover:underline">{{ __('Accueil') }}</a> <span aria-hidden="true" class="mx-1">›</span> <a href="{{ url($rubriqueChemin) }}" class="hover:text-brand hover:underline">{{ __($rubriqueNom) }}</a> <span aria-hidden="true" class="mx-1">›</span> <span aria-current="page">{{ $p['nom'] }}</span></nav>
    <div class="flex items-center gap-3 md:mt-6 md:gap-4"><span class="grid h-12 w-12 shrink-0 place-items-center rounded-full bg-white shadow-card md:h-20 md:w-20">{!! $picto($p['icone'], 'h-8 w-8 md:h-14 md:w-14') !!}</span><h1{!! $champ('nom') !!} class="text-[28px] font-semibold leading-tight tracking-[-.02em] text-ink md:text-[56px] md:leading-none">{{ $p['nom'] }}</h1></div>
    <div class="mt-5 grid grid-cols-2 gap-2.5 sm:flex sm:flex-wrap md:mt-7 md:gap-3"><button type="button" data-callback="{{ $p['activite'] }}" class="col-span-2 inline-flex min-h-[52px] items-center justify-center gap-2.5 rounded-full bg-brand px-6 text-[16px] font-semibold text-white shadow-[0_8px_20px_rgb(30_83_71/.32)] transition hover:-translate-y-0.5 hover:bg-brand-deep"><i class="ico" data-icon="phone"></i>{{ __('Être rappelé') }}</button><a href="{{ $parametres->telephoneLien() }}" class="inline-flex min-h-[48px] items-center justify-center gap-2.5 rounded-full bg-white px-5 text-[15px] font-semibold text-brand shadow-card transition hover:-translate-y-0.5 md:min-h-[52px] md:px-6 md:text-[16px]"><i class="ico" data-icon="phone"></i>{{ __('Appeler') }}</a><a href="{{ $parametres->whatsappLien() }}" target="_blank" rel="noopener" class="inline-flex min-h-[48px] items-center justify-center gap-2.5 rounded-full bg-gradient-to-b from-[#7AD3C3] to-mint px-5 text-[15px] font-semibold text-brand-deep shadow-[0_8px_20px_rgb(100_202_184/.35)] transition hover:-translate-y-0.5 md:min-h-[52px] md:px-6 md:text-[16px]"><i class="ico" data-icon="message-circle"></i>{{ __('WhatsApp') }}</a></div>
    <p{!! $champ('sous_titre') !!} class="mt-5 max-w-[520px] text-[15px] leading-relaxed text-muted md:mt-7 md:text-[19px]">{{ $p['sous_titre'] }}</p>
@if ($chiffresEntete)
    <ul class="mt-6 hidden gap-3 md:grid md:grid-cols-3">@foreach ($chiffresEntete as $c)@php([$etiquette, $ico, $valeur, $unite] = array_pad($c, 4, null))<li class="rounded-[20px] bg-white p-4 shadow-card"><span class="grid h-10 w-10 place-items-center rounded-full bg-mint-soft text-[18px] text-brand">{!! $picto($ico, 'h-7 w-7') !!}</span><span class="mt-3 block text-[20px] font-semibold leading-tight text-brand-deep">{{ $valeur }}@if ($unite) {{ $unite }}@endif</span><span class="mt-1 block text-[13px] text-muted">{{ $etiquette }}</span></li>@endforeach</ul>
@endif
@if ((! $chiffresEntete && $p['montant']) || $edition)
    <p class="mt-6 inline-flex items-baseline gap-2 rounded-[20px] bg-white px-5 py-3 shadow-card"><span{!! $champ('montant_prefixe') !!} class="text-[13px] font-medium text-muted">{{ $p['montant'][0] ?? '' }}</span><span class="text-[28px] font-semibold leading-none tracking-tight text-brand-deep md:text-[34px]"{!! $champ('montant') !!}>{{ $p['montant'][1] ?? '' }}</span></p>
@endif
  </div>
</div></section>
