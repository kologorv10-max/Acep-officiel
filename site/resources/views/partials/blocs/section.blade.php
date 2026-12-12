{{-- Section partagée (« widget global » d'Elementor) : repère <div data-acep-bloc="section" data-section="id"> d'une page,
     remplacé par le contenu à jour de la section (styles, liens dans la langue, jetons, blocs de données qu'elle contient).
     Numéro inconnu, section supprimée ou plus partagée : rien (jamais une autre section). Une section qui se contient
     elle-même (directement ou non) n'est pas rendue une seconde fois. --}}
@php
  $id = ctype_digit((string) ($options['section'] ?? '')) ? (int) $options['section'] : 0;
  $section = $id ? \App\Models\SectionModele::query()->where('partage', true)->where('genre', 'section')->find($id) : null;
  $pile = app()->bound('acep.sections-en-cours') ? app('acep.sections-en-cours') : [];
  $contenu = '';
  if ($section && ! in_array($id, $pile, true) && count($pile) < 3) {
      app()->instance('acep.sections-en-cours', [...$pile, $id]);
      try {
          $contenu = \App\Support\BlocsDynamiques::remplacer(\App\Support\Jetons::remplacer(\App\Support\Langues::liensDansLaLangue((string) $section->html)));
      } finally {
          app()->instance('acep.sections-en-cours', $pile);
      }
  }
@endphp
@if ($contenu !== '')
@if (filled($section->css))<style>{!! $section->css !!}</style>@endif
{!! $contenu !!}
@endif
