{{-- Administration › Sauvegardes (App\Filament\Pages\SauvegardesSite) --}}
@php
    $archives = $this->archives();
    $test = $this->dernierTest();
@endphp
<x-filament-panels::page>
    <x-filament::section>
        <x-slot name="heading">Dernier test de restauration</x-slot>
        <x-slot name="description">Chaque dimanche à 4 h, la dernière sauvegarde est restaurée dans une base temporaire et contrôlée (tables, fichiers déposés). Le site n'est pas touché.</x-slot>
        @if ($test)
            <p class="acep-sauvegarde-test">
                <x-filament::badge :color="$test['ok'] ? 'success' : 'danger'">{{ $test['ok'] ? 'Réussi' : 'Échec' }}</x-filament::badge>
                <span>le {{ $test['le']->format('d/m/Y à H:i') }} — {{ $test['detail'] }}</span>
            </p>
        @else
            <p>Aucun test n'a encore été lancé.</p>
        @endif
    </x-filament::section>

    <x-filament::section>
        <x-slot name="heading">Archives disponibles</x-slot>
        <x-slot name="description">Chaque nuit à 1 h 30 : base de données et fichiers déposés (documents, pièces jointes, CV, images de la médiathèque), dans une archive chiffrée. Conservation : toutes 7 jours, une par jour 30 jours, une par semaine 8 semaines, une par mois 6 mois. Les archives ne se téléchargent pas d'ici : elles contiennent toutes les données personnelles.</x-slot>
        @if ($archives === null)
            <p>Le disque de sauvegarde est inaccessible : vérifier BACKUP_CHEMIN / BACKUP_DISQUES.</p>
        @elseif ($archives->isEmpty())
            <p>Aucune sauvegarde pour l'instant.</p>
        @else
            <table class="acep-sauvegardes">
                <thead><tr><th>Date</th><th>Taille</th></tr></thead>
                <tbody>
                    @foreach ($archives as $archive)
                        <tr><td>{{ $archive['date']->format('d/m/Y H:i') }} ({{ $archive['date']->diffForHumans() }})</td><td>{{ $archive['taille'] }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </x-filament::section>
</x-filament-panels::page>
