<?php

namespace App\Filament\Pages;

use App\Support\MatriceDroits;
use App\Support\Roles;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

/**
 * Administration › Rôles et droits : ce que chaque rôle ouvre, en lecture seule (remplace l'écran « Rôles » de Shield, qui
 * permettait de modifier les permissions à la main ; ces modifications étaient effacées au prochain db:seed).
 */
class RolesEtDroits extends Page
{
    public const ROLES = ['super_admin', 'general', 'technique'];

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShieldCheck;

    protected static string|UnitEnum|null $navigationGroup = 'Administration';

    protected static ?int $navigationSort = 20;

    protected static ?string $navigationLabel = 'Rôles et droits';

    protected static ?string $title = 'Rôles et droits';

    protected static ?string $slug = 'roles-et-droits';

    protected string $view = 'filament.pages.roles-et-droits';

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->hasAnyRole(self::ROLES);
    }

    public function getSubheading(): ?string
    {
        return 'Ce que chaque rôle permet d’ouvrir. Les rôles se donnent à chaque personne dans Administration › Utilisateurs ; les droits eux-mêmes sont fixés par l’équipe technique.';
    }

    protected function getViewData(): array
    {
        return [
            'roles' => MatriceDroits::roles(),
            'libelles' => Roles::LIBELLES,
            'descriptions' => Roles::DESCRIPTIONS,
            'comptes' => MatriceDroits::comptes(),
            'lignes' => collect(MatriceDroits::lignes())->groupBy('groupe'),
        ];
    }
}
