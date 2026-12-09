@extends('layouts.site')

@section('titre', 'Demande et suivi — ACEP Burkina')
@section('description', 'Demande de crédit, ouverture de compte et suivi de votre dossier.')
@section('rubrique', '')

@section('contenu')
<section class="relative isolate overflow-hidden bg-brand text-white">
  <img src="{{ asset('images/images.webp') }}" alt="" class="absolute inset-0 -z-10 h-full w-full object-cover opacity-35">
  <div class="absolute inset-0 -z-10 bg-gradient-to-r from-brand via-brand/90 to-brand/40"></div>
  <div class="wrap py-8 md:py-12"><nav aria-label="Fil d’Ariane" class="text-[12px] text-white/75"><a href="{{ url('/') }}" class="hover:underline">Accueil</a> <span aria-hidden="true">/</span> <span class="font-medium text-white" aria-current="page">Demande en ligne</span></nav>
    <p class="eyebrow mt-5 text-mint">Entrer en relation</p>
    <h1 class="mt-2 max-w-[760px] text-[32px] font-semibold leading-[1.08] tracking-[-.02em] md:text-[46px]">Votre demande <span class="text-mint">en quelques minutes</span></h1>
    <p class="mt-3 max-w-[620px] text-[15px] leading-relaxed text-white/85 md:text-[17px]">Demande de crédit ou ouverture de compte : vous recevez immédiatement un accusé de réception et un conseiller vous recontacte.</p>
    
  </div>
</section>
@bloc('demande')
@endsection
