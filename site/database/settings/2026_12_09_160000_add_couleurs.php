<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/** Couleurs du site (Réglages › Paramètres du site › Couleurs) : vides = charte ACEP (App\Support\CouleursSite). */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('site.couleur_principale', null);
        $this->migrator->add('site.couleur_secondaire', null);
    }
};
