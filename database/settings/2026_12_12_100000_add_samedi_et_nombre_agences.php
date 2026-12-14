<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * Réseau annoncé par ACEP le 12/12/2026 : 17 agences (dont 8 à Ouagadougou), ouvertes aussi le samedi de 8h à 12h.
 * nombre_agences : nombre annoncé sur le site tant que toutes les agences ne sont pas saisies dans l'écran Agences
 * (vide = nombre d'agences publiées). Samedi : vide = fermé le samedi.
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('site.nombre_agences', 17);
        $this->migrator->add('site.samedi_ouverture', '08:00');
        $this->migrator->add('site.samedi_fermeture', '12:00');
    }

    public function down(): void
    {
        $this->migrator->deleteIfExists('site.nombre_agences');
        $this->migrator->deleteIfExists('site.samedi_ouverture');
        $this->migrator->deleteIfExists('site.samedi_fermeture');
    }
};
