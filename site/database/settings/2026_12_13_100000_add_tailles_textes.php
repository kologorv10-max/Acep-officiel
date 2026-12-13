<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * Tailles des textes du site (Réglages › Paramètres du site › Tailles des textes), en % de la charte :
 * vide = 100 % (App\Support\TypographieSite).
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        foreach (['taille_h1', 'taille_h2', 'taille_titres', 'taille_texte'] as $reglage) {
            $this->migrator->add('site.'.$reglage, null);
        }
    }

    public function down(): void
    {
        foreach (['taille_h1', 'taille_h2', 'taille_titres', 'taille_texte'] as $reglage) {
            $this->migrator->deleteIfExists('site.'.$reglage);
        }
    }
};
