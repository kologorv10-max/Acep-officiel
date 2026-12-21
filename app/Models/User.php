<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Filament\Auth\MultiFactor\App\Concerns\InteractsWithAppAuthentication;
use Filament\Auth\MultiFactor\App\Concerns\InteractsWithAppAuthenticationRecovery;
use Filament\Auth\MultiFactor\App\Contracts\HasAppAuthentication;
use Filament\Auth\MultiFactor\App\Contracts\HasAppAuthenticationRecovery;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Permission\Traits\HasRoles;

/**
 * Compte du back office. L'accès au panneau exige un compte actif et au moins un rôle (RoleSeeder) :
 * un compte désactivé garde son historique (auteur des contenus et du journal) sans pouvoir se connecter.
 * Double authentification (application d'authentification + codes de secours) : secret et codes chiffrés par APP_KEY,
 * jamais au journal ; obligatoire pour les rôles de DOUBLE_AUTH_ROLES (config/site.php).
 */
#[Fillable(['name', 'email', 'password', 'actif'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements FilamentUser, HasAppAuthentication, HasAppAuthenticationRecovery
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, InteractsWithAppAuthentication, InteractsWithAppAuthenticationRecovery, LogsActivity, Notifiable;

    /** Désactivation : les sessions ouvertes sont fermées et « Se souvenir de moi » est annulé. */
    protected static function booted(): void
    {
        static::updated(function (User $compte): void {
            if ($compte->wasChanged('actif') && ! $compte->actif) {
                if (config('session.driver') === 'database') {
                    DB::table(config('session.table', 'sessions'))->where('user_id', $compte->id)->delete();
                }
                $compte->forceFill(['remember_token' => null])->saveQuietly();
            }
        });
    }

    public function aLaDoubleAuthentification(): bool
    {
        return filled($this->app_authentication_secret);
    }

    /** Double authentification exigée pour ce compte (rôles de DOUBLE_AUTH_ROLES). */
    public function doitAvoirLaDoubleAuthentification(): bool
    {
        $roles = config('site.double_auth_roles');

        return $roles !== [] && $this->hasAnyRole($roles);
    }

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
