<?php

namespace App\Support;

use Illuminate\Support\Collection;

/** Libellés français des rôles du back office (RoleSeeder::ROLES), dans l'ordre de l'écran Utilisateurs. */
class Roles
{
    public const LIBELLES = [
        'super_admin' => 'Super administrateur',
        'general' => 'Direction générale',
        'communication' => 'Communication',
        'reclamations' => 'Relation client (demandes)',
        'rh' => 'Ressources humaines',
        'technique' => 'Équipe technique',
    ];

    /** Ce que chaque rôle ouvre, en une phrase (aide de l'écran Utilisateurs). */
    public const DESCRIPTIONS = [
        'super_admin' => 'tout, y compris les comptes des super administrateurs',
        'general' => 'tous les contenus, les demandes et le recrutement',
        'communication' => 'pages, actualités, médias, menus, produits, agences, FAQ, documents',
        'reclamations' => 'demandes de rappel, de crédit, de compte, contacts et signalements',
        'rh' => 'offres d’emploi et candidatures',
        'technique' => 'paramètres du site, grilles des simulateurs, comptes (sauf les rôles qui ouvrent des données personnelles)',
    ];

    /** @param  iterable<string>  $noms */
    public static function libelles(iterable $noms): array
    {
        return Collection::make($noms)->map(fn (string $nom) => self::LIBELLES[$nom] ?? $nom)->values()->all();
    }
}
