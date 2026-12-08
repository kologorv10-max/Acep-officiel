{{-- Offres d'emploi : pages Qui sommes-nous et Recrutements. L'offre d'exemple de la maquette (fiche de poste, ville,
     contrat et date « à fournir ») est remplacée par les derniers recrutements réels, clôturés (acep-bf.com) ; les
     offres seront publiées par les ressources humaines depuis le back office à l'étape 3. --}}
@php
  $recrutements = [
      ['5 postes', 'Gestionnaires de portefeuille', 'Affectations dans différentes agences'],
      ['1 poste', 'Responsable sécurité des systèmes d’information', 'Bac+4/5 en sécurité des systèmes d’information · 3 ans d’expérience'],
      ['1 poste', 'Chargé(e) de recouvrement', 'Licence en droit, économie, gestion, commerce ou marketing · 2 ans d’expérience'],
  ];
@endphp
<section id="carrieres" class="scroll-mt-28 bg-cream py-10"><div class="wrap grid gap-10 lg:grid-cols-[1fr_1.4fr]">
  <div><div class=" max-w-[760px]"><p class="eyebrow text-brand">Offres d’emploi</p><h2 class="mt-2 text-[26px] font-semibold leading-[1.12] tracking-[-.02em] md:text-[36px] text-ink">Nos recrutements</h2><p class="mt-3 max-w-[640px] text-[15px] leading-relaxed text-muted ">Aucune offre n’est ouverte pour le moment. Voici nos derniers recrutements ; vous pouvez nous adresser une candidature spontanée.</p></div><img src="{{ asset('images/2.acep-burkina-recrute-800.webp') }}" alt="Affiche d’un recrutement d’ACEP Burkina" class="mt-8 w-full rounded-3xl" loading="lazy"></div>
  <ul class="space-y-4 self-start">@foreach ($recrutements as [$postes, $intitule, $profil])<li class="flex flex-col gap-3 rounded-3xl bg-white p-6 shadow-card sm:flex-row sm:items-center sm:justify-between"><span><span class="text-[11px] font-semibold uppercase tracking-[.14em] text-brand">{{ $postes }}</span><span class="mt-1 block text-[18px] font-semibold">{{ $intitule }}</span><span class="mt-1 block text-[13px] text-muted">{{ $profil }}</span></span><span class="w-max shrink-0 rounded-full bg-cream px-3 py-1 text-[12px] font-semibold text-muted">Clôturé</span></li>@endforeach<li class="rounded-3xl border border-dashed border-brand/30 p-6 text-[14px] text-muted"><strong class="text-ink">Aucune offre ne correspond à votre profil ?</strong> Envoyez une candidature spontanée ci-dessous.</li></ul>
</div></section>
