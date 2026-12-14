<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Rôles du back office et matrice d'accès (mêmes rôles que le projet Acep-Burkina, §6 du plan d'implémentation).
 * Les permissions suivent le format de Filament Shield : « Methode:Modele » (ex. ViewAny:Agence).
 * Ajouter ici chaque nouveau modèle géré dans Filament, au fil des étapes.
 */
class RoleSeeder extends Seeder
{
    public const ROLES = [
        'super_admin',   // Accès complet (Shield, via Gate)
        'general',       // Direction générale : tous les écrans
        'communication', // Pages, actualités, médias, menus, produits, agences, FAQ, documents
        'reclamations',  // Demandes de rappel, demandes, signalements de problème
        'rh',            // Offres d'emploi et candidatures
        'technique',     // Paramètres, redirections, utilisateurs, journal, sauvegardes
    ];

    /** Modèles accessibles par rôle (super_admin passe par la Gate et n'est pas listé). */
    public const ECRANS = [
        'general' => ['PageSite', 'ImageSite', 'SectionModele', 'Agence', 'Produit', 'ConditionTarifaire', 'QuestionFaq', 'Partenaire', 'Article', 'Document', 'OffreEmploi', 'Menu', 'Demande', 'QuestionAssistant', 'Candidature', 'GrilleSimulateur', 'Redirection', 'Activity'],
        'communication' => ['PageSite', 'ImageSite', 'SectionModele', 'Agence', 'Produit', 'ConditionTarifaire', 'QuestionFaq', 'Partenaire', 'Article', 'Document', 'Menu', 'QuestionAssistant'],
        'reclamations' => ['Demande', 'QuestionAssistant'],
        'rh' => ['OffreEmploi', 'Candidature'],
        'technique' => ['GrilleSimulateur', 'User', 'Redirection'],
    ];

    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $methodes = config('filament-shield.policies.methods');

        foreach (self::ROLES as $nom) {
            $role = Role::firstOrCreate(['name' => $nom, 'guard_name' => 'web']);

            $permissions = collect(self::ECRANS[$nom] ?? [])
                ->crossJoin($methodes)
                ->map(fn (array $paire) => Permission::firstOrCreate([
                    'name' => Str::studly($paire[1]).':'.$paire[0],
                    'guard_name' => 'web',
                ]));

            if ($nom !== 'super_admin') {
                $role->syncPermissions($permissions);
            }
        }
    }
}
