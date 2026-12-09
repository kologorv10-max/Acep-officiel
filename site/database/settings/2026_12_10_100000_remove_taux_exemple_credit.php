<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/** Le taux du simulateur de crédit passe dans les grilles versionnées (Réglages › Grilles des simulateurs, étape 6a). */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->deleteIfExists('site.taux_exemple_credit');
    }

    public function down(): void
    {
        $this->migrator->add('site.taux_exemple_credit', 2.0);
    }
};
