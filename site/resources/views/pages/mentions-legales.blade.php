{{-- Mentions légales : page absente de la maquette (simple paragraphe en bas de « Qui sommes-nous »). Textes repris du
     projet Acep-Burkina ; immatriculation, directeur de la publication et hébergeur à ajouter quand ACEP les fournit
     (Réglages du back office, étape 3) — rien n'est affiché tant qu'ils manquent. --}}
@extends('layouts.site')

@section('titre', 'Mentions légales — ACEP Burkina')
@section('description', 'Mentions légales du site d’ACEP Burkina SA : éditeur, propriété intellectuelle, simulations, liens.')
@section('rubrique', '')

@section('contenu')
@include('partials.bandeau', ['image' => 'siege_n-800.webp', 'page' => 'Mentions légales', 'surtitre' => 'Informations légales', 'titre' => 'Mentions légales'])

<section class="py-9"><div class="wrap max-w-[860px] space-y-8 text-[15px] leading-relaxed text-muted">
  <div><h2 class="text-[22px] font-semibold text-ink">Éditeur du site</h2><p class="mt-3">ACEP Burkina SA, institution de financement membre du Groupe ACEP. Siège : en face du Commissariat central de police, Koulouba, Ouagadougou, Burkina Faso. Tél. : <a href="{{ $parametres->telephoneLien() }}" class="font-semibold text-brand">{{ $parametres->telephone }}</a>. Courriel : <a href="mailto:{{ $parametres->email_contact }}" class="font-semibold text-brand">{{ $parametres->email_contact }}</a>.</p></div>
  <div><h2 class="text-[22px] font-semibold text-ink">Propriété intellectuelle</h2><p class="mt-3">Les textes, logos, photographies et illustrations de ce site sont la propriété d’ACEP Burkina ou de leurs auteurs. Toute reproduction, même partielle, sans autorisation écrite préalable est interdite.</p></div>
  <div><h2 class="text-[22px] font-semibold text-ink">Simulations</h2><p class="mt-3">Les résultats des simulateurs sont donnés à titre indicatif. Ils ne constituent ni une offre de crédit ni un engagement d’ACEP Burkina : les conditions définitives (taux, frais, durée) dépendent de l’étude de votre dossier.</p></div>
  <div><h2 class="text-[22px] font-semibold text-ink">Liens</h2><p class="mt-3">Le site peut contenir des liens vers d’autres sites (applications mobiles, réseaux sociaux, cartes). ACEP Burkina n’est pas responsable de leur contenu.</p></div>
  <div><h2 class="text-[22px] font-semibold text-ink">Données personnelles</h2><p class="mt-3">L’utilisation de vos données est décrite dans notre <a href="{{ url('/confidentialite') }}" class="font-semibold text-brand underline">politique de confidentialité</a>.</p></div>
</div></section>
@endsection
