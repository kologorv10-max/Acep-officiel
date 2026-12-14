<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/** Délai (en jours) au-delà duquel une demande encore « reçue » est signalée en retard au tableau de bord. */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('site.delai_retard_jours', 2);
    }

    public function down(): void
    {
        $this->migrator->deleteIfExists('site.delai_retard_jours');
    }
};
