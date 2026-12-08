{{-- Questions fréquentes : page absente de la maquette, dessinée avec ses éléments (bandeau, accordéons, filtres et
     recherche du script commun : data-filter-scope). Questions gérées au back office (écran FAQ, modèle QuestionFaq). --}}
@extends('layouts.site')

@section('titre', 'Questions fréquentes — ACEP Burkina')
@section('description', 'Crédit, épargne, compte, services, agences, réclamations : les réponses aux questions les plus fréquentes des clients d’ACEP Burkina.')
@section('rubrique', '')

@php
  $themes = \App\Models\QuestionFaq::THEMES;
  $questions = \App\Models\QuestionFaq::query()->publiees()->get();
@endphp

@section('contenu')
@include('partials.bandeau', ['image' => 'dedans_acep-1550x700.webp', 'page' => 'Questions fréquentes', 'surtitre' => 'FAQ', 'titre' => 'Vos questions,', 'titreMint' => 'nos réponses', 'intro' => 'Crédit, épargne, services, agences, réclamations : les réponses aux questions qu’on nous pose le plus souvent.'])

<section class="py-9"><div class="wrap grid gap-6 lg:grid-cols-[320px_1fr]" data-filter-scope>
  <div class="lg:sticky lg:top-24 lg:self-start">
    <label class="flex items-center gap-2.5 rounded-2xl border border-black/10 bg-white px-4 py-3 text-[14px] shadow-card focus-within:border-brand"><i class="ico text-muted" data-icon="search"></i><span class="sr-only">Rechercher une question</span><input type="search" data-search placeholder="Rechercher : crédit, solde, horaires…" class="w-full bg-transparent outline-none"></label>
    <div class="mt-4 flex flex-wrap gap-2" role="group" aria-label="Thèmes"><button type="button" data-filter="all" class="min-h-[40px] rounded-full px-4 text-[13px] font-medium">Toutes <span class="opacity-70">({{ count($questions) }})</span></button>@foreach ($themes as $cle => $libelle)<button type="button" data-filter="{{ $cle }}" class="min-h-[40px] rounded-full px-4 text-[13px] font-medium">{{ $libelle }}</button>@endforeach</div>
    <div class="mt-5 rounded-[24px] bg-mint-soft p-5"><p class="text-[15px] font-semibold">Encore une question ?</p><p class="mt-1 text-[13px] text-muted">{{ $parametres->horairesCourts() }}</p><div class="mt-4 flex flex-wrap gap-2"><a href="{{ $parametres->whatsappLien() }}" target="_blank" rel="noopener" class="inline-flex min-h-[44px] items-center gap-1.5 rounded-full bg-brand px-4 text-[13px] font-semibold text-white"><i class="ico " data-icon="message-circle"></i>WhatsApp</a><a href="{{ $parametres->telephoneLien() }}" class="inline-flex min-h-[44px] items-center gap-1.5 rounded-full bg-white px-4 text-[13px] font-semibold text-brand"><i class="ico " data-icon="phone"></i>{{ $parametres->telephone }}</a></div></div>
  </div>
  <div>
    <p class="mb-3 text-[13px] text-muted" aria-live="polite"><span data-count>{{ count($questions) }}</span> question(s)</p>
    <div data-acc-group class="space-y-2.5">@foreach ($questions as $n => $q)<div data-acc data-tags="{{ $q->theme }}" data-open="{{ $n === 0 ? 'true' : 'false' }}" class="rounded-2xl border border-black/[.07] bg-white"><button type="button" class="acc-btn flex w-full items-center justify-between gap-4 px-5 py-4 text-left text-[15px] font-semibold" aria-expanded="{{ $n === 0 ? 'true' : 'false' }}"><span class="flex items-center gap-3"><span class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-mint-soft text-brand"><i class="ico " data-icon="{{ $q->icone }}"></i></span>{{ $q->question }}</span><i class="ico acc-chev text-brand transition-transform" data-icon="chevron-down"></i></button><div class="acc-panel"><div><p class="px-5 pb-5 pl-[68px] text-[14px] leading-relaxed text-muted">{{ $q->reponse }}</p></div></div></div>@endforeach</div>
    <p data-empty hidden class="rounded-2xl bg-cream p-5 text-[14px]">Aucune question ne correspond. <a href="{{ url('/contact') }}" class="font-semibold text-brand underline">Posez-nous la vôtre</a>.</p>
  </div>
</div></section>
@endsection
