{{-- Détail d'une entrée du journal des opérations (App\Filament\Resources\Journal\JournalResource) --}}
@if ($lignes === [])
    <p>Aucun détail enregistré pour cette opération.</p>
@else
    <div class="acep-journal-detail">
        <table>
            <thead>
                <tr><th scope="col">Champ</th><th scope="col">Avant</th><th scope="col">Après</th></tr>
            </thead>
            <tbody>
                @foreach ($lignes as $ligne)
                    <tr>
                        <th scope="row">{{ $ligne['champ'] }}</th>
                        <td class="acep-journal-avant">{{ $ligne['avant'] ?? '—' }}</td>
                        <td>{{ $ligne['apres'] ?? '—' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif
