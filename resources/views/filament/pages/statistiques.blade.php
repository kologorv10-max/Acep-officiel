{{-- Site web › Statistiques (App\Filament\Pages\StatistiquesSite) : chiffres de la période, graphique en barres
     (HTML et CSS, sans script), pages les plus vues, provenance, appareils, langues. Styles .acep-stats de styles-acep. --}}
@php

  $nombre = fn (int $n) => number_format($n, 0, ',', ' ');
  $nomsAppareils = ['telephone' => 'Téléphone', 'tablette' => 'Tablette', 'ordinateur' => 'Ordinateur'];
  $nomsLangues = ['fr' => 'Français', 'en' => 'Anglais'];
  $pas = count($serie) > 31 ? (int) ceil(count($serie) / 12) : (count($serie) > 14 ? 3 : 1);
@endphp
<x-filament-panels::page>
<div class="acep-tdb acep-stats">
  <nav class="acep-stats-periodes" aria-label="Période">
    @foreach (\App\Support\Statistiques::PERIODES as $cle => [$libelle])
      <button type="button" wire:click="choisirPeriode('{{ $cle }}')" @class(['acep-stats-periode', 'is-active' => $periode === (string) $cle]) aria-pressed="{{ $periode === (string) $cle ? 'true' : 'false' }}">{{ $libelle }}</button>
    @endforeach
  </nav>

  <div class="acep-stats-chiffres">
    @foreach ([['Visiteurs', $totaux['visiteurs'], 'Personnes différentes, comptées chaque jour'], ['Pages vues', $totaux['vues'], 'Pages ouvertes par les visiteurs'], ['Demandes reçues', $totaux['demandes'], 'Formulaires envoyés depuis le site'], ['Questions à l’assistant', $totaux['questions'], 'Posées dans la bulle du site']] as [$libelle, $valeur, $aide])
      <div class="acep-tdb-carte acep-stats-chiffre">
        <p class="acep-tdb-surtitre">{{ $libelle }}</p>
        <p class="acep-stats-valeur">{{ $nombre($valeur) }}</p>
        <p class="acep-stats-aide">{{ $aide }}</p>
      </div>
    @endforeach
  </div>

  <section class="acep-tdb-carte acep-tdb-bloc">
    <div class="acep-stats-titre"><p class="acep-tdb-surtitre">Fréquentation</p>
      <p class="acep-stats-legende"><span class="acep-stats-pastille is-vues"></span>Pages vues <span class="acep-stats-pastille is-visiteurs"></span>Visiteurs</p></div>
    @if ($totaux['vues'] === 0)
      <p class="acep-stats-vide">Aucune visite comptée sur cette période. Les statistiques commencent le jour de la mise en service de cet écran.</p>
    @else
      <div class="acep-stats-graphique" role="img" aria-label="Pages vues et visiteurs par {{ count($serie) > 90 ? 'semaine' : 'jour' }}">
        @foreach ($serie as $i => [$libelle, $visiteurs, $vues])
          <div class="acep-stats-colonne" title="{{ $libelle }} : {{ $nombre($visiteurs) }} visiteur{{ $visiteurs > 1 ? 's' : '' }}, {{ $nombre($vues) }} page{{ $vues > 1 ? 's' : '' }} vue{{ $vues > 1 ? 's' : '' }}">
            <div class="acep-stats-barres">
              <span class="acep-stats-barre is-vues" style="height: {{ round($vues * 100 / $max, 1) }}%"></span>
              <span class="acep-stats-barre is-visiteurs" style="height: {{ round($visiteurs * 100 / $max, 1) }}%"></span>
            </div>
            <span class="acep-stats-jour">{{ $i % $pas === 0 ? \Illuminate\Support\Str::after($libelle, 'Semaine du ') : '' }}</span>
          </div>
        @endforeach
      </div>
    @endif
  </section>

  <div class="acep-stats-grille">
    <section class="acep-tdb-carte acep-tdb-bloc acep-stats-large">
      <p class="acep-tdb-surtitre">Pages les plus vues</p>
      @forelse ($pages as [$chemin, $vues, $pourcent])
        <div class="acep-stats-ligne">
          <div class="acep-stats-ligne-haut"><a href="{{ url($chemin) }}" target="_blank" rel="noopener" class="acep-stats-nom">{{ \App\Support\Statistiques::nomPage($chemin) }}</a><span class="acep-stats-chemin">{{ $chemin }}</span><strong>{{ $nombre($vues) }}</strong></div>
          <div class="acep-stats-jauge"><span style="width: {{ $pourcent }}%"></span></div>
        </div>
      @empty
        <p class="acep-stats-vide">Aucune page vue sur cette période.</p>
      @endforelse
    </section>

    <div class="acep-stats-colonne-droite">
      <section class="acep-tdb-carte acep-tdb-bloc">
        <p class="acep-tdb-surtitre">D’où viennent les visiteurs</p>
        @forelse ($sources as [$source, $vues, $pourcent])
          <div class="acep-stats-ligne">
            <div class="acep-stats-ligne-haut"><span class="acep-stats-nom">{{ $source }}</span><strong>{{ $pourcent }} %</strong></div>
            <div class="acep-stats-jauge"><span style="width: {{ $pourcent }}%"></span></div>
          </div>
        @empty
          <p class="acep-stats-vide">Aucune donnée.</p>
        @endforelse
        <p class="acep-stats-aide">« Accès direct » : adresse tapée, favori, application ou lien sans origine connue. Lien d’une campagne : ajoutez <code>?utm_source=nom</code> à l’adresse.</p>
      </section>
      <section class="acep-tdb-carte acep-tdb-bloc">
        <p class="acep-tdb-surtitre">Appareils</p>
        @forelse ($appareils as [$cle, $vues, $pourcent])
          <div class="acep-stats-ligne">
            <div class="acep-stats-ligne-haut"><span class="acep-stats-nom">{{ $nomsAppareils[$cle] ?? $cle }}</span><strong>{{ $pourcent }} %</strong></div>
            <div class="acep-stats-jauge"><span style="width: {{ $pourcent }}%"></span></div>
          </div>
        @empty
          <p class="acep-stats-vide">Aucune donnée.</p>
        @endforelse
      </section>
      <section class="acep-tdb-carte acep-tdb-bloc">
        <p class="acep-tdb-surtitre">Langue du site</p>
        @forelse ($langues as [$cle, $vues, $pourcent])
          <div class="acep-stats-ligne">
            <div class="acep-stats-ligne-haut"><span class="acep-stats-nom">{{ $nomsLangues[$cle] ?? $cle }}</span><strong>{{ $pourcent }} %</strong></div>
            <div class="acep-stats-jauge"><span style="width: {{ $pourcent }}%"></span></div>
          </div>
        @empty
          <p class="acep-stats-vide">Aucune donnée.</p>
        @endforelse
      </section>
    </div>
  </div>
</div>
</x-filament-panels::page>
