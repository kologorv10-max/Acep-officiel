{{-- Administration › Surveillance (App\Filament\Pages\Supervision) : derniers résultats des contrôles --}}
@php
    $resultats = $this->resultats();
    $libelles = ['ok' => 'OK', 'warning' => 'Attention', 'failed' => 'Échec', 'crashed' => 'Erreur', 'skipped' => 'Ignoré'];
    $couleurs = ['ok' => 'success', 'warning' => 'warning', 'failed' => 'danger', 'crashed' => 'danger', 'skipped' => 'gray'];
    $fin = $resultats ? \Illuminate\Support\Carbon::instance($resultats->finishedAt) : null;
@endphp
<x-filament-panels::page>
    <x-filament::section>
        <x-slot name="heading">
            @if ($fin)
                Derniers contrôles : {{ $fin->format('d/m/Y à H:i') }} ({{ $fin->diffForHumans() }})
            @else
                Aucun contrôle n'a encore été lancé
            @endif
        </x-slot>
        <x-slot name="description">Contrôles lancés toutes les 5 minutes par les tâches planifiées du serveur (cron). En cas d'échec, une alerte part à l'adresse « Équipe technique » des Paramètres du site (une par heure au plus) et dans la cloche. Une sonde de disponibilité externe peut interroger {{ url('/sante') }}.</x-slot>

        @if ($resultats)
            <table class="acep-sauvegardes acep-surveillance">
                <thead><tr><th>Contrôle</th><th>État</th><th>Résumé</th><th>Détail</th></tr></thead>
                <tbody>
                    @foreach ($resultats->storedCheckResults as $resultat)
                        <tr>
                            <td class="acep-surveillance-nom">{{ $resultat->label ?: $resultat->name }}</td>
                            <td><x-filament::badge :color="$couleurs[$resultat->status] ?? 'gray'">{{ $libelles[$resultat->status] ?? $resultat->status }}</x-filament::badge></td>
                            <td>{{ \App\Support\Surveillance::francais($resultat->shortSummary) }}</td>
                            <td class="acep-surveillance-detail">{{ \App\Support\Surveillance::francais($resultat->notificationMessage) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @else
            <p>Cliquez sur « Relancer les contrôles » pour un premier résultat.</p>
        @endif
    </x-filament::section>
</x-filament-panels::page>
