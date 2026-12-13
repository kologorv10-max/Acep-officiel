{{-- Où en sont les demandes ? Une barre par étape du traitement (part du total), lien vers la liste filtrée. --}}
<x-filament-widgets::widget>
  <div class="acep-tdb">
    <div class="acep-tdb-carte" style="padding:20px 22px">
      <h2 class="acep-tdb-titre"><x-filament::icon icon="heroicon-o-arrow-path-rounded-square" />Où en sont les demandes ?</h2>
      <p class="acep-tdb-sous-titre">Toutes les demandes, par étape du traitement</p>
      <div class="acep-tdb-etapes">
        @foreach ($etapes as $e)
          <div>
            <div class="acep-tdb-etape-haut"><a href="{{ $e['url'] }}">{{ $e['libelle'] }}</a><strong>{{ $e['nombre'] }}</strong></div>
            <div class="acep-tdb-barre" role="img" aria-label="{{ $e['libelle'] }} : {{ $e['part'] }} % des demandes"><span style="width:{{ $e['part'] }}%;background:{{ $e['couleur'] }}"></span></div>
          </div>
        @endforeach
      </div>
      <div class="acep-tdb-total"><span>{{ $total }} demande{{ $total > 1 ? 's' : '' }} au total</span><a href="{{ $liste }}" class="acep-tdb-lien">Voir la liste →</a></div>
    </div>
  </div>
</x-filament-widgets::widget>
