{{-- Où en sont les demandes ? Une barre par étape du traitement (part du total), lien vers la liste filtrée.
     En-tête à pictogramme, comme l'encadré « Pièces à fournir » de la page Crédit. --}}
<x-filament-widgets::widget>
  <div class="acep-tdb" style="height:100%">
    <section class="acep-tdb-carte acep-tdb-bloc" style="height:100%">
      <div class="acep-tdb-entete">
        <span class="acep-tdb-picto petit"><img src="{{ asset('images/pictos/suivi.webp') }}" alt="" width="34" height="34"></span>
        <div><p class="acep-tdb-surtitre">Demandes</p><h2 class="acep-tdb-titre">Où en sont les demandes&nbsp;?</h2></div>
      </div>
      <div class="acep-tdb-etapes">
        @foreach ($etapes as $e)
          <div>
            <div class="acep-tdb-etape-haut"><a href="{{ $e['url'] }}"><span class="acep-tdb-point" style="background:{{ $e['couleur'] }}"></span>{{ $e['libelle'] }}</a><strong>{{ $e['nombre'] }}</strong></div>
            <div class="acep-tdb-barre" role="img" aria-label="{{ $e['libelle'] }} : {{ $e['part'] }} % des demandes"><span style="width:{{ $e['part'] }}%;background:{{ $e['couleur'] }}"></span></div>
          </div>
        @endforeach
      </div>
      <div class="acep-tdb-total"><span>{{ $total }} demande{{ $total > 1 ? 's' : '' }} au total</span><a href="{{ $liste }}" class="acep-tdb-lien">Voir la liste <span aria-hidden="true">→</span></a></div>
    </section>
  </div>
</x-filament-widgets::widget>
