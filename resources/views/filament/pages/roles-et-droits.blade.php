{{-- Administration › Rôles et droits (App\Filament\Pages\RolesEtDroits) : lecture seule --}}
<x-filament-panels::page>
    <x-filament::section>
        <x-slot name="heading">Les rôles</x-slot>
        <table class="acep-sauvegardes acep-roles">
            <thead><tr><th>Rôle</th><th>Ce qu’il ouvre</th><th>Comptes actifs</th></tr></thead>
            <tbody>
                @foreach ($roles as $role)
                    <tr><td><strong>{{ $libelles[$role] ?? $role }}</strong></td><td>{{ \Illuminate\Support\Str::ucfirst($descriptions[$role] ?? '') }}</td><td>{{ $comptes[$role] }}</td></tr>
                @endforeach
            </tbody>
        </table>
    </x-filament::section>

    <x-filament::section>
        <x-slot name="heading">Écran par écran</x-slot>
        <x-slot name="description">« Modifier » : ouvrir et modifier · « Consulter » : lecture seule · — : pas d’accès. Le tableau de bord et « Mon profil » sont ouverts à tous.</x-slot>
        <div class="acep-matrice">
            <table>
                <thead>
                    <tr><th scope="col">Écran</th>
                        @foreach ($roles as $role)<th scope="col">{{ $libelles[$role] ?? $role }}</th>@endforeach
                    </tr>
                </thead>
                @foreach ($lignes as $groupe => $ecrans)
                    <tbody>
                        <tr class="acep-matrice-groupe"><th scope="rowgroup" colspan="{{ count($roles) + 1 }}">{{ $groupe }}</th></tr>
                        @foreach ($ecrans as $ligne)
                            <tr>
                                <th scope="row">{{ $ligne['ecran'] }}</th>
                                @foreach ($roles as $role)
                                    @php $d = $ligne['droits'][$role]; @endphp
                                    <td class="acep-droit-{{ $d ?? 'aucun' }}">
                                        @if ($d === 'modifier')Modifier
                                        @elseif ($d === 'consulter')Consulter
                                        @else<span aria-hidden="true">—</span><span class="acep-sr">pas d’accès</span>@endif
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                @endforeach
            </table>
        </div>
    </x-filament::section>
</x-filament-panels::page>
