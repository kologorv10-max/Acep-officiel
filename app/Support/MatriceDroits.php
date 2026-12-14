<?php

namespace App\Support;

use App\Filament\Pages\DonneesPersonnellesPage;
use App\Filament\Pages\ParametresDuSite;
use App\Filament\Pages\SauvegardesSite;
use App\Filament\Pages\StatistiquesSite;
use App\Filament\Pages\Supervision;
use App\Filament\Pages\TextesDuSite;
use Database\Seeders\RoleSeeder;
use Filament\Facades\Filament;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;

/**
 * Matrice des droits du back office (Administration › Rôles et droits), lue dans les permissions réelles de la base
 * (écrans des ressources : ViewAny / Update) et dans les constantes ROLES des pages. Lecture seule : les droits se
 * changent dans RoleSeeder::ECRANS (code), pas à l'écran.
 */
class MatriceDroits
{
    public const CONSULTER = 'consulter';

    public const MODIFIER = 'modifier';

    /** Écrans en lecture seule pour tous, quelles que soient les permissions générées par Shield. */
    public const LECTURE_SEULE = [\App\Filament\Resources\Journal\JournalResource::class];

    /** Pages (hors ressources) et leurs rôles. */
    public const PAGES = [
        ParametresDuSite::class => 'Paramètres du site',
        TextesDuSite::class => 'Textes du site',
        SauvegardesSite::class => 'Sauvegardes',
        Supervision::class => 'Surveillance',
        StatistiquesSite::class => 'Statistiques',
        DonneesPersonnellesPage::class => 'Données personnelles',
    ];

    /** @return list<string> rôles dans l'ordre des colonnes */
    public static function roles(): array
    {
        return RoleSeeder::ROLES;
    }

    /**
     * @return list<array{groupe: string, ecran: string, droits: array<string, string|null>}>
     *                                                                                        droits[rôle] = consulter | modifier | null
     */
    public static function lignes(): array
    {
        $permissions = Permission::with('roles:id,name')->get()->mapWithKeys(fn (Permission $p) => [$p->name => $p->roles->pluck('name')->all()]);
        $lignes = [];

        foreach (Filament::getPanel('admin')->getResources() as $ressource) {
            $modele = class_basename($ressource::getModel());
            $voir = $permissions['ViewAny:'.$modele] ?? [];
            $modifier = array_merge($permissions['Update:'.$modele] ?? [], $permissions['Create:'.$modele] ?? []);
            $droits = [];
            foreach (self::roles() as $role) {
                $droits[$role] = match (true) {
                    in_array($ressource, self::LECTURE_SEULE, true) => ($role === 'super_admin' || in_array($role, $voir, true)) ? self::CONSULTER : null,
                    $role === 'super_admin', in_array($role, $modifier, true) => self::MODIFIER,
                    in_array($role, $voir, true) => self::CONSULTER,
                    default => null,
                };
            }
            $lignes[] = [
                'groupe' => (string) ($ressource::getNavigationGroup() ?? 'Autres'),
                'ecran' => (string) ($ressource::getNavigationLabel() ?: Str::ucfirst($ressource::getPluralModelLabel())),
                'droits' => $droits,
            ];
        }

        foreach (self::PAGES as $page => $libelle) {
            $lignes[] = [
                'groupe' => (string) ($page::getNavigationGroup() ?? 'Autres'),
                'ecran' => $libelle,
                'droits' => collect(self::roles())->mapWithKeys(fn (string $r) => [$r => in_array($r, $page::ROLES, true) || $r === 'super_admin' ? self::MODIFIER : null])->all(),
            ];
        }

        // Ordre des groupes du menu (AdminPanelProvider::navigationGroups)
        $ordre = array_flip(['Site web', 'Contenus', 'Apparence', 'Relation client', 'Recrutement', 'Réglages', 'Administration']);

        return collect($lignes)
            ->sortBy([fn ($a, $b) => ($ordre[$a['groupe']] ?? 99) <=> ($ordre[$b['groupe']] ?? 99), fn ($a, $b) => strcmp($a['ecran'], $b['ecran'])])
            ->values()->all();
    }

    /** @return array<string, int> nombre de comptes actifs par rôle */
    public static function comptes(): array
    {
        return collect(self::roles())->mapWithKeys(fn (string $r) => [$r => \App\Models\User::role($r)->where('actif', true)->count()])->all();
    }
}
