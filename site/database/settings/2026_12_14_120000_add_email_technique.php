<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/** Adresse de l'équipe technique : alertes d'échec des sauvegardes et du test de restauration (provisoire). */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('site.email_technique', 'technique@genyx.bf');
    }

    public function down(): void
    {
        $this->migrator->deleteIfExists('site.email_technique');
    }
};
