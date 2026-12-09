{{-- Liste des actualités : « À la une », filtre par catégorie (?categorie=), pagination ; liens sur l'adresse de la page. --}}
@php
  [$une, $articles, $categorie] = \App\Http\Controllers\ArticleController::donneesListe(request());
  $filtres = ['' => 'Toutes'] + \App\Models\Article::CATEGORIES;
@endphp
<section class="py-9">
  <div class="wrap">
@if ($une)
    <a href="{{ $une->url() }}" class="group grid overflow-hidden rounded-[32px] bg-brand text-white lg:grid-cols-2">@if ($image = $une->adresseImage())<img src="{{ $image }}" alt="{{ $une->texteAlternatif() }}" class="h-full min-h-[280px] w-full object-cover">@endif<div class="flex flex-col justify-center p-8 md:p-12"><p class="text-[12px] text-mint-soft"><span class="rounded-full bg-mint px-2.5 py-1 font-semibold text-brand-deep">{{ __('À la une') }}</span> · <time datetime="{{ $une->publie_le->toDateString() }}">{{ $une->dateLongue() }}</time></p><h2 class="mt-4 text-[28px] font-semibold leading-tight md:text-[36px]">{{ $une->titre }}</h2>@if (filled($une->resume))<p class="mt-3 text-[15px] leading-relaxed text-white/85">{{ $une->resume }}</p>@endif<span class="mt-6 inline-flex items-center gap-2 text-[14px] font-semibold text-mint">{{ __('Lire l’article') }} <i class="ico transition group-hover:translate-x-1" data-icon="arrow-right"></i></span></div></a>
@endif
    <div id="liste" class="{{ $une ? 'mt-8' : '' }} scroll-mt-28">
      <div class="flex flex-wrap items-center justify-between gap-4"><h2 class="text-[24px] font-semibold">{{ __('Toutes les actualités') }}</h2>
        <nav class="flex flex-wrap gap-2" aria-label="{{ __('Filtrer par catégorie') }}">@foreach ($filtres as $cle => $libelle)
          @php $actif = ($categorie ?? '') === $cle; @endphp
          <a href="{{ $cle === '' ? url()->current() : url()->current().'?categorie='.$cle }}#liste" @if ($actif) aria-current="page" @endif class="inline-flex min-h-[40px] items-center rounded-full px-4 text-[13px] font-medium {{ $actif ? 'bg-brand text-white' : 'bg-mint-soft text-brand' }}">{{ $libelle }}</a>
        @endforeach</nav></div>
@if ($articles->isEmpty())
      <p class="mt-6 rounded-2xl bg-cream p-6 text-[14px]">{{ __('Aucune actualité dans cette catégorie.') }}</p>
@else
      <div class="mt-8 grid gap-6 md:grid-cols-2 lg:grid-cols-3">@foreach ($articles as $article)
@include('partials.carte-article')
      @endforeach</div>
@endif
@if ($articles->hasPages())
      <nav aria-label="{{ __('Pagination') }}" class="mt-6 flex flex-wrap justify-center gap-2 text-[13px] font-semibold">
@if (! $articles->onFirstPage())
        <a href="{{ $articles->previousPageUrl() }}#liste" class="grid h-10 place-items-center rounded-full bg-mint-soft px-4 text-brand">{{ __('Précédentes') }}</a>
@endif
@foreach (range(1, $articles->lastPage()) as $n)
@if ($n === $articles->currentPage())
        <span class="grid h-10 w-10 place-items-center rounded-full bg-brand text-white" aria-current="page">{{ $n }}</span>
@else
        <a href="{{ $articles->url($n) }}#liste" class="grid h-10 w-10 place-items-center rounded-full bg-mint-soft text-brand" aria-label="{{ __('Page :n', ['n' => $n]) }}">{{ $n }}</a>
@endif
@endforeach
@if ($articles->hasMorePages())
        <a href="{{ $articles->nextPageUrl() }}#liste" class="grid h-10 place-items-center rounded-full bg-mint-soft px-4 text-brand">{{ __('Suivantes') }}</a>
@endif
      </nav>
@endif
    </div>
  </div>
</section>
