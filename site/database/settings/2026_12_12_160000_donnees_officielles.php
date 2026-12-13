<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

/**
 * Données officielles transmises par ACEP (dossier partagé, 12/12/2026) : FAQ du site (horaires, siège, réclamations)
 * et fichier des coordonnées GPS des agences.
 * - Horaires : lundi au vendredi 7h30 – 16h30, samedi 8h00 – 11h30.
 * - Siège : agence de Zaca, avenue Yennenga.
 * - Réclamations : adresse unique plaintes@acepburkina.com (centralisation décidée en réunion).
 * - Nombre d'agences annoncé vidé : les 17 agences sont saisies dans l'écran Agences, le nombre est calculé.
 */
return new class extends SettingsMigration
{
    public function up(): void
    {
        $this->migrator->add('site.email_reclamations', 'plaintes@acepburkina.com');
        $this->migrator->update('site.heure_fermeture', fn () => '16:30');
        $this->migrator->update('site.samedi_ouverture', fn () => '08:00');
        $this->migrator->update('site.samedi_fermeture', fn () => '11:30');
        $this->migrator->update('site.nombre_agences', fn () => null);
        $this->migrator->update('site.adresse_siege', fn () => 'Avenue Yennenga, quartier Zaca, Ouagadougou (près de la station Ola Energy)');
    }

    public function down(): void
    {
        $this->migrator->deleteIfExists('site.email_reclamations');
    }
};
