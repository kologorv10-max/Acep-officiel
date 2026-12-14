<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/** Paramètres du site : valeurs de départ (acep-bf.com, maquette officielle v2 et projet Acep-Burkina). */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('site.telephone', '+226 25 41 49 31');
        $this->migrator->add('site.whatsapp', '+226 66 12 79 79');
        $this->migrator->add('site.email_contact', 'contact@acepburkina.com');
        $this->migrator->add('site.email_clients', 'contactclients@acepburkina.com');
        $this->migrator->add('site.adresse_siege', 'En face du Commissariat central de police, Ouagadougou (agence de Koulouba)');

        $this->migrator->add('site.jours_ouverture', 'Lundi – vendredi');
        $this->migrator->add('site.heure_ouverture', '07:30');
        $this->migrator->add('site.heure_fermeture', '16:00');

        $this->migrator->add('site.facebook', 'https://web.facebook.com/ACEPBurkina');
        $this->migrator->add('site.linkedin', null);
        $this->migrator->add('site.application_android', 'https://play.google.com/store/apps/details?id=com.acepmobile.acepbf&hl=fr');
        $this->migrator->add('site.application_ios', 'https://apps.apple.com/bf/app/acep-mobile-burkina/id6752607643?l=fr-FR');

        // Chiffres de la maquette (d'après le TDR) ; acep-bf.com indique 300 milliards et 30 000 entreprises : à trancher par ACEP
        $this->migrator->add('site.annee_creation', 2012);
        $this->migrator->add('site.milliards_decaisses', 100);
        $this->migrator->add('site.entreprises_financees', 20000);
        $this->migrator->add('site.annees_groupe', 25);

        $this->migrator->add('site.taux_exemple_credit', 2.0);
    }
};
