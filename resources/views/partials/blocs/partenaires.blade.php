{{-- Bloc « Partenaires » : logos de Contenus › Partenaires (publiés, dans l'ordre de l'écran). Options : presentation
     (bandeau = ligne de logos de l'accueil | cartes = cartes blanches de Qui sommes-nous), selection (accueil = seulement
     les partenaires « Affiché sur l'accueil » | tous). Lien du partenaire : nouvel onglet. --}}
@php
  $requete = \App\Models\Partenaire::publies();
  if (($options['selection'] ?? 'tous') === 'accueil') {
      $requete->where('accueil', true);
  }
  $partenaires = $requete->get()->filter(fn ($p) => $p->adresseLogo());
  $cartes = ($options['presentation'] ?? 'bandeau') === 'cartes';
@endphp
@if ($partenaires->isNotEmpty())
@if ($cartes)
<ul class="mt-4 flex flex-wrap justify-center gap-3 md:gap-4">@foreach ($partenaires as $p)<li class="grid h-24 w-[calc(50%-6px)] place-items-center rounded-2xl sm:w-[calc(33.333%-8px)] md:w-[calc(33.333%-11px)] lg:w-[calc(20%-13px)] bg-white px-4 shadow-card transition duration-300 hover:-translate-y-1 hover:shadow-pop">@if ($p->adresseLien())<a href="{{ $p->adresseLien() }}" target="_blank" rel="noopener" class="grid h-full w-full place-items-center">@endif<img src="{{ $p->adresseLogo() }}" alt="{{ $p->nom }}" class="h-12 w-auto max-w-[85%] object-contain transition duration-300 ease-out hover:scale-110" loading="lazy">@if ($p->adresseLien())</a>@endif</li>@endforeach</ul>
@else
<ul class="grid w-full grid-cols-3 items-center gap-4 sm:grid-cols-5 lg:flex lg:justify-between">@foreach ($partenaires as $p)<li class="grid h-12 place-items-center">@if ($p->adresseLien())<a href="{{ $p->adresseLien() }}" target="_blank" rel="noopener" class="grid h-full place-items-center">@endif<img src="{{ $p->adresseLogo() }}" alt="{{ $p->nom }}" class="h-9 w-auto max-w-full object-contain transition duration-300 ease-out hover:-translate-y-1 hover:scale-110 hover:drop-shadow-md">@if ($p->adresseLien())</a>@endif</li>@endforeach</ul>
@endif
@endif
