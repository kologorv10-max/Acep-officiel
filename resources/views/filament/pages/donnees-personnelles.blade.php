{{-- Administration › Données personnelles (App\Filament\Pages\DonneesPersonnellesPage) --}}
@php
    $resultats = $this->resultats();
    $nombre = $resultats === null ? null : \App\Support\DonneesPersonnelles::nombre($resultats);
@endphp
<x-filament-panels::page>
    <x-filament::section>
        <x-slot name="heading">Rechercher une personne</x-slot>
        <x-slot name="description">Adresse électronique et/ou téléphone indiqués dans ses demandes (le téléphone est comparé sur ses 8 derniers chiffres). Vérifier l'identité du demandeur avant tout export ou effacement ; répondre dans un délai d'un mois.</x-slot>
        <form wire:submit="rechercher" class="acep-dp-form">
            <label>
                <span class="acep-dp-libelle">Adresse électronique</span>
                <x-filament::input.wrapper :valid="! $errors->has('email')">
                    <x-filament::input type="email" wire:model="email" id="dp-email" />
                </x-filament::input.wrapper>
                @error('email')<span class="acep-dp-erreur">{{ $message }}</span>@enderror
            </label>
            <label>
                <span class="acep-dp-libelle">Téléphone</span>
                <x-filament::input.wrapper :valid="! $errors->has('telephone')">
                    <x-filament::input type="tel" wire:model="telephone" id="dp-telephone" />
                </x-filament::input.wrapper>
                @error('telephone')<span class="acep-dp-erreur">{{ $message }}</span>@enderror
            </label>
            <div><x-filament::button type="submit" icon="heroicon-o-magnifying-glass">Rechercher</x-filament::button></div>
        </form>
    </x-filament::section>

    @if ($resultats !== null)
        <x-filament::section>
            <x-slot name="heading">{{ $nombre }} dossier(s) trouvé(s)</x-slot>
            @if ($nombre === 0)
                <p>Aucune donnée pour cette personne.</p>
            @else
                <table class="acep-sauvegardes acep-dp-resultats">
                    <thead><tr><th>Type</th><th>Numéro</th><th>Nom</th><th>Date</th></tr></thead>
                    <tbody>
                        @foreach ($resultats as $type => $dossiers)
                            @foreach ($dossiers as $dossier)
                                <tr>
                                    <td>{{ \App\Support\DonneesPersonnelles::LIBELLES[$type] }}</td>
                                    <td>{{ $dossier->numero }}</td>
                                    <td>{{ trim($dossier->prenom.' '.$dossier->nom) ?: '—' }}</td>
                                    <td>{{ $dossier->created_at?->format('d/m/Y') }}</td>
                                </tr>
                            @endforeach
                        @endforeach
                    </tbody>
                </table>
            @endif
        </x-filament::section>
    @endif
</x-filament-panels::page>
