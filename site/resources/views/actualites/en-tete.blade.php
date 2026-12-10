{{--
  En-tête d'une actualité (bandeau crème : fil d'Ariane, catégorie et date, titre, chapô). Sur le site : $edition = false
  (rendu inchangé). Dans l'éditeur visuel ($edition = true) : titre et chapô modifiables sur place (data-champ) et image mise
  en avant (data-champ-image, médiathèque) — resources/js/editeur-pages/entete.js.
--}}
@php
  $edition ??= false;
  $champ = fn (string $nom, bool $image = false) => $edition ? ' data-champ'.($image ? '-image' : '').'="'.$nom.'"' : '';
@endphp
<section class="bg-cream"><div class="wrap max-w-[920px] py-7 md:py-10">
  <nav aria-label="{{ __('Fil d’Ariane') }}" class="text-[12px] text-muted"><a href="{{ url('/') }}" class="hover:underline">{{ __('Accueil') }}</a> <span aria-hidden="true">/</span> <a href="{{ url('/actualites') }}" class="hover:underline">{{ __('Actualités') }}</a> <span aria-hidden="true">/</span> <span class="font-medium text-ink" aria-current="page">{{ $article->titre }}</span></nav>
  <p class="mt-6 flex flex-wrap items-center gap-2 text-[12px] text-muted"><a href="{{ url('/actualites?categorie='.$article->categorie) }}#liste" class="rounded-full bg-mint-soft px-2.5 py-1 font-medium text-brand hover:bg-mint/40">{{ $article->libelleCategorie() }}</a>@if ($article->publie_le)<time datetime="{{ $article->publie_le->toDateString() }}">{{ $article->dateLongue() }}</time>@endif</p>
  <h1{!! $champ('titre') !!} class="mt-3 text-[30px] font-semibold leading-[1.1] tracking-[-.02em] md:text-[42px]">{{ $article->titre }}</h1>
@if (filled($article->chapo) || $edition)
  <p{!! $champ('chapo') !!} class="mt-4 text-[17px] leading-relaxed text-muted md:text-[19px]">{{ $article->chapo }}</p>
@endif
</div></section>
@if ($edition)
<div class="wrap max-w-[920px] pt-8">
@if ($image = $article->adresseImage())
  <img data-champ-image="image" src="{{ $image }}" alt="{{ $article->texteAlternatif() }}" class="aspect-[16/9] w-full rounded-[28px] object-cover">
@else
  <img data-champ-image="image" src="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 9'%3E%3Crect width='16' height='9' fill='%23e8f6f4'/%3E%3C/svg%3E" alt="" class="aspect-[16/9] w-full rounded-[28px] object-cover">
@endif
</div>
@endif
