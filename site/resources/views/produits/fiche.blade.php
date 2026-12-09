{{--
  Fiche produit : modèle commun à tous les produits, d'après la fiche Crédit TPE de la maquette officielle v2
  (balisage identique). $p : Produit::pourFiche() (écran Produits du back office). En-tête tiré des champs ; corps :
  $corps (écrit dans l'éditeur visuel ; jetons et blocs remplacés ici, pour que les @push des blocs suivent ; CSS dans $css), sinon le modèle produits/corps.
  Aperçu du brouillon ($apercu) : bandeau et noindex.
--}}
@extends('layouts.site')

@section('titre', $p['titre'])
@section('description', $p['description'])
@section('rubrique', $p['rubrique'])

@php
  [$rubriqueNom, $rubriqueChemin] = \App\Models\Produit::RUBRIQUES[$p['rubrique']];
  $icone = fn (string $valeur) => \App\Models\Produit::iconeHtml($valeur);
  $corps ??= null;
  $css ??= null;
  $apercu ??= false;
@endphp

@push('head')
@if ($apercu)
  <meta name="robots" content="noindex, nofollow">
@endif
@if (filled($css))
  <style>{!! $css !!}</style>
@endif
@endpush

@section('contenu')
@if ($apercu)
<p class="sticky top-0 z-40 bg-anthracite px-4 py-2 text-center text-[13px] font-semibold text-white" role="status">{{ __('Aperçu du brouillon — cette version n’est pas en ligne.') }}</p>
@endif
<section class="bg-cream"><div class="wrap grid items-center gap-7 py-6 md:py-9 lg:grid-cols-[1.1fr_.9fr]">
  <div><nav aria-label="{{ __('Fil d’Ariane') }}" class="text-[12px] text-muted"><a href="{{ url('/') }}" class="hover:underline">{{ __('Accueil') }}</a> <span aria-hidden="true">/</span> <a href="{{ url($rubriqueChemin) }}" class="hover:underline">{{ $rubriqueNom }}</a> <span aria-hidden="true">/</span> <span class="font-medium text-ink" aria-current="page">{{ $p['nom'] }}</span></nav>
    <div class="mt-5 flex items-center gap-4"><span class="grid h-16 w-16 shrink-0 place-items-center rounded-2xl bg-brand text-[30px] text-white">{!! $icone($p['icone']) !!}</span><div><h1 class="text-[34px] font-semibold leading-none tracking-[-.02em] md:text-[48px]">{{ $p['nom'] }}</h1><p class="mt-2 text-[15px] text-muted">{{ $p['sous_titre'] }}</p></div></div>
@if ($p['montant'])
    <p class="mt-5 inline-flex items-baseline gap-2 rounded-2xl bg-white px-5 py-3 shadow-card"><span class="text-[13px] font-medium text-muted">{{ $p['montant'][0] }}</span><span class="text-[32px] font-semibold leading-none tracking-tight text-brand md:text-[40px]">{{ $p['montant'][1] }}</span></p>
@endif
    <div class="mt-5 grid gap-2 sm:flex sm:flex-wrap"><button type="button" data-callback="{{ $p['activite'] }}" class="group inline-flex min-h-[48px] items-center justify-center gap-2 rounded-full px-6 text-[14px] font-semibold transition hover:-translate-y-0.5 bg-brand text-white hover:bg-brand-deep"><i class="ico " data-icon="phone-incoming"></i>{{ __('Être rappelé') }}</button><a href="{{ $parametres->telephoneLien() }}" class="inline-flex min-h-[48px] items-center justify-center gap-2 rounded-full px-6 text-[14px] font-semibold transition bg-mint-soft text-brand hover:bg-mint/40"><i class="ico " data-icon="phone"></i>{{ __('Appeler') }}</a><a href="{{ $parametres->whatsappLien() }}" target="_blank" rel="noopener" class="inline-flex min-h-[48px] items-center justify-center gap-2 rounded-full px-6 text-[14px] font-semibold transition bg-mint-soft text-brand hover:bg-mint/40"><i class="ico " data-icon="message-circle"></i>{{ __('WhatsApp') }}</a></div>
  </div>
  <div class="relative"><img src="{{ $p['image'] }}" alt="{{ $p['image_alt'] }}" class="aspect-[4/3] w-full rounded-[28px] object-cover"><span class="absolute -bottom-4 right-5 inline-flex items-center gap-2 rounded-full bg-mint px-4 py-2 text-[13px] font-semibold text-brand-deep shadow-card"><i class="ico " data-icon="check"></i>{{ $p['badge'] }}</span></div>
</div></section>

@if (filled($corps))
{!! \App\Models\Produit::htmlAffiche($corps) !!}
@else
@include('produits.corps')
@endif
@endsection
