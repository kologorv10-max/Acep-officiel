{{-- Mentions légales : page absente de la maquette (simple paragraphe en bas de « Qui sommes-nous »). Textes repris du
     projet Acep-Burkina ; immatriculation, directeur de la publication et hébergeur à ajouter quand ACEP les fournit
     (Réglages du back office, étape 3) — rien n'est affiché tant qu'ils manquent. --}}
@extends('layouts.site')

@section('titre', 'Mentions légales — ACEP Burkina')
@section('description', 'Mentions légales du site d’ACEP Burkina SA : éditeur, propriété intellectuelle, simulations, liens.')
@section('rubrique', '')

@section('contenu')
@include('partials.bandeau', ['image' => 'siege_n-800.webp', 'page' => 'Mentions légales', 'surtitre' => 'Informations légales', 'titre' => 'Mentions légales', 'raccourcis' => [["/confidentialite", "securite", "Confidentialité"], ["/conditions-tarifaires", "calculatrice", "Conditions tarifaires"], ["/contact", "courrier", "Contact"]]])
<section class="py-8 md:py-16"><div class="wrap max-w-[860px] space-y-10 text-[15px] leading-relaxed text-muted">
  <div><h2 class="flex items-center gap-3 text-[22px] font-semibold leading-tight tracking-[-.02em] text-ink md:text-[26px]"><span class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-brand text-[16px] text-white">1</span>Éditeur du site</h2><p class="mt-3">ACEP Burkina SA, institution de financement membre du Groupe ACEP. Siège : avenue Yennenga, quartier Zaca, Ouagadougou, Burkina Faso. Tél. : <a href="@jeton('telephone_lien')" class="font-semibold text-brand">@jeton('telephone')</a>. Courriel : <a href="mailto:@jeton('email')" class="font-semibold text-brand">@jeton('email')</a>.</p></div>
  <div><h2 class="flex items-center gap-3 text-[22px] font-semibold leading-tight tracking-[-.02em] text-ink md:text-[26px]"><span class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-brand text-[16px] text-white">2</span>Propriété intellectuelle</h2><p class="mt-3">Les textes, logos, photographies et illustrations de ce site sont la propriété d’ACEP Burkina ou de leurs auteurs. Toute reproduction, même partielle, sans autorisation écrite préalable est interdite.</p></div>
  <div><h2 class="flex items-center gap-3 text-[22px] font-semibold leading-tight tracking-[-.02em] text-ink md:text-[26px]"><span class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-brand text-[16px] text-white">3</span>Simulations</h2><p class="mt-3">Les résultats des simulateurs sont donnés à titre indicatif. Ils ne constituent ni une offre de crédit ni un engagement d’ACEP Burkina : les conditions définitives (taux, frais, durée) dépendent de l’étude de votre dossier.</p></div>
  <div><h2 class="flex items-center gap-3 text-[22px] font-semibold leading-tight tracking-[-.02em] text-ink md:text-[26px]"><span class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-brand text-[16px] text-white">4</span>Liens</h2><p class="mt-3">Le site peut contenir des liens vers d’autres sites (applications mobiles, réseaux sociaux, cartes). ACEP Burkina n’est pas responsable de leur contenu.</p></div>
  <div><h2 class="flex items-center gap-3 text-[22px] font-semibold leading-tight tracking-[-.02em] text-ink md:text-[26px]"><span class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-brand text-[16px] text-white">5</span>Données personnelles</h2><p class="mt-3">L’utilisation de vos données est décrite dans notre <a href="{{ url('/confidentialite') }}" class="font-semibold text-brand underline">politique de confidentialité</a>.</p></div>
</div></section>
@endsection
