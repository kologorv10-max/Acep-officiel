{{-- Un tableau des conditions tarifaires. $tableau (clé de ConditionTarifaire::TABLEAUX), $lignes, $fond (« vert » : en-tête vert foncé, lisible sur le fond vert d'eau), $produit (fiche affichée :
     pas de lien vers elle-même), $intertitre (titre du tableau en h3, facultatif). --}}
@php
  [$titreTableau, $colonnes, $mention] = \App\Models\ConditionTarifaire::TABLEAUX[$tableau];
  // Sous 640 px : une carte par ligne, chaque valeur précédée du nom de sa colonne (app.css, .tarifs-cartes)
  $large = count($colonnes) > 3 ? 'sm:min-w-[640px]' : (count($colonnes) === 3 ? 'sm:min-w-[560px]' : '');
@endphp
@if (! empty($intertitre))
<h3 class="mt-7 text-[17px] font-semibold text-ink md:text-[19px]">{{ __($intertitre) }}</h3>
@endif
<div class="mt-3 overflow-x-auto rounded-2xl border border-black/[.07] bg-white" data-tarifs="{{ $tableau }}"><table class="tarifs-cartes w-full {{ $large }} text-left text-[14px]">
  <thead class="{{ ($fond ?? '') === 'vert' ? 'bg-brand text-white' : 'bg-mint-soft text-ink' }}"><tr>@foreach ($colonnes as $n => $colonne)<th scope="col" class="px-4 py-3 font-semibold{{ $n === count($colonnes) - 1 ? ' text-right' : '' }}">{{ __($colonne) }}@if ($n === count($colonnes) - 1 && $mention) ({{ $mention }})@endif</th>@endforeach</tr></thead>
  <tbody class="divide-y divide-black/5">@foreach ($lignes as $ligne)@php($cellules = $ligne->cellules())@php($fiche = $ligne->fiche())<tr>
    <th scope="row" class="px-4 py-3 text-left align-top font-medium text-ink">@if ($fiche && $fiche !== '/produits/'.($produit ?? ''))<a href="{{ url($fiche) }}" class="text-brand underline decoration-brand/30 underline-offset-2 hover:decoration-brand">{!! $cellules[0] !!}</a>@else{!! $cellules[0] !!}@endif</th>
    @foreach (array_slice($cellules, 1, -1) as $rang => $cellule)<td data-colonne="{{ __($colonnes[$rang + 1] ?? '') }}" class="px-4 py-3 align-top text-muted">{!! $cellule !!}</td>@endforeach
    <td data-colonne="{{ __(end($colonnes)) }}{{ $mention ? ' ('.$mention.')' : '' }}" class="px-4 py-3 text-right align-top font-semibold text-ink {{ mb_strlen(strip_tags(end($cellules))) <= 20 ? 'whitespace-nowrap' : '' }}">{!! end($cellules) !!}</td>
  </tr>@endforeach</tbody>
</table></div>
