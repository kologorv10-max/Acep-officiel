<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Permission\Traits\HasRoles;

/**
 * Compte du back office. L'accès au panneau exige un compte actif et au moins un rôle (RoleSeeder) :
 * un compte désactivé garde son historique (auteur des contenus et du journal) sans pouvoir se connecter.
 */
#[Fillable(['name', 'email', 'password', 'actif'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, LogsActivity, Notifiable;

    public function canAccessPanel(Panel $panel): bool
    {
        return $this->actif && $this->roles()->exists();
    }

    /** Journal « comptes » : nom, e-mail, activation (jamais le mot de passe ; rôles : Comptes::journaliserRoles()). */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->useLogName('comptes')->logOnly(['name', 'email', 'actif'])->logOnlyDirty()->dontSubmitEmptyLogs();
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'derniere_connexion_le' => 'datetime',
            'password' => 'hashed',
            'actif' => 'boolean',
        ];
    }
}
