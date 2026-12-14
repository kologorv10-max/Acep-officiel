<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * Adresses des services qui reçoivent l'alerte d'un nouveau dossier déposé sur le site (étape 5) : demandes
 * (« Être rappelé », crédit, compte) et recrutement. Contacts et signalements : e-mail du service clients.
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('site.email_demandes', 'contact@acepburkina.com');
        $this->migrator->add('site.email_recrutement', 'recrutement@acepburkina.com');
    }
};
