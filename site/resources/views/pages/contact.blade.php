{{-- Contact : page absente de la maquette, composée de ses éléments (bandeau, bloc « Écrivez-nous » et « Signaler un
     problème » de la page Services, cartes de coordonnées). --}}
@extends('layouts.site')

@section('titre', 'Contact — ACEP Burkina')
@section('description', 'Téléphone, WhatsApp, e-mail, siège et agences d’ACEP Burkina. Écrivez-nous ou signalez un problème : nous vous répondons du lundi au vendredi.')
@section('rubrique', '')

@section('contenu')
@include('partials.bandeau', ['image' => 'siege_n-800.webp', 'page' => 'Contact', 'surtitre' => 'Contact', 'titre' => 'Parlons de', 'titreMint' => 'votre projet', 'intro' => 'Par téléphone, WhatsApp, e-mail ou en agence : nos conseillers vous répondent du lundi au vendredi, de 7h30 à 16h00.', 'boutons' => [['Écrivez-nous', '#contact', 'mail', 'mint'], ['Signaler un problème', '#signaler', 'alert-circle', 'contour']]])

<section class="py-9"><div class="wrap"><ul class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
  <li><a href="{{ $parametres->telephoneLien() }}" class="flex h-full items-center gap-4 rounded-[24px] bg-white p-4 shadow-card hover:shadow-pop"><span class="grid h-12 w-12 shrink-0 place-items-center rounded-2xl bg-brand text-[22px] text-white"><i class="ico " data-icon="phone"></i></span><span><span class="block text-[12px] text-muted">Téléphone</span><strong class="text-[15px]">{{ $parametres->telephone }}</strong></span></a></li>
  <li><a href="{{ $parametres->whatsappLien() }}" target="_blank" rel="noopener" class="flex h-full items-center gap-4 rounded-[24px] bg-white p-4 shadow-card hover:shadow-pop"><span class="grid h-12 w-12 shrink-0 place-items-center rounded-2xl bg-brand text-[22px] text-white"><i class="ico " data-icon="message-circle"></i></span><span><span class="block text-[12px] text-muted">WhatsApp</span><strong class="text-[15px]">{{ $parametres->whatsapp }}</strong></span></a></li>
  <li><a href="mailto:{{ $parametres->email_contact }}" class="flex h-full items-center gap-4 rounded-[24px] bg-white p-4 shadow-card hover:shadow-pop"><span class="grid h-12 w-12 shrink-0 place-items-center rounded-2xl bg-brand text-[22px] text-white"><i class="ico " data-icon="mail"></i></span><span class="min-w-0"><span class="block text-[12px] text-muted">E-mail</span><strong class="block truncate text-[15px]">{{ $parametres->email_contact }}</strong></span></a></li>
  <li><a href="{{ url('/agences') }}" class="flex h-full items-center gap-4 rounded-[24px] bg-white p-4 shadow-card hover:shadow-pop"><span class="grid h-12 w-12 shrink-0 place-items-center rounded-2xl bg-brand text-[22px] text-white"><i class="ico " data-icon="map-pin"></i></span><span><span class="block text-[12px] text-muted">Siège (agence de Koulouba)</span><strong class="text-[15px]">En face du Commissariat central, Ouagadougou</strong></span></a></li>
</ul>
<div class="mt-4 flex flex-col gap-3 rounded-[24px] bg-mint-soft p-5 sm:flex-row sm:items-center sm:justify-between"><p class="flex items-center gap-3 text-[14px]"><span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-white text-[20px] text-brand"><i class="ico " data-icon="clock"></i></span><span><strong>{{ $parametres->horairesLongs() }}</strong><span class="block text-[13px] text-muted">{{ $site->nombreAgences() }} agences à Ouagadougou, Bobo-Dioulasso, Koudougou, Kaya et Ouahigouya</span></span></p><a href="{{ url('/agences') }}" class="inline-flex min-h-[44px] items-center justify-center gap-2 rounded-full bg-brand px-5 text-[13px] font-semibold text-white hover:bg-brand-deep">Trouver une agence <i class="ico " data-icon="arrow-right"></i></a></div>
</div></section>

@include('partials.sections.contact')
@include('partials.sections.signaler')
@endsection
