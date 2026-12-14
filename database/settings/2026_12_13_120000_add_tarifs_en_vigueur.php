<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/** Date d'entrée en vigueur des conditions tarifaires (AAAA-MM-JJ), affichée avec chaque tableau des tarifs. */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('site.tarifs_en_vigueur', '2025-01-06');
    }

    public function down(): void
    {
        $this->migrator->deleteIfExists('site.tarifs_en_vigueur');
    }
};
