<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

/**
 * Paramètres du site (Réglages › Paramètres du site) : coordonnées, horaires, réseaux sociaux, application mobile,
 * chiffres clés et taux d'exemple des simulateurs. Lus par toutes les vues (variable $parametres) et par les scripts
 * (window.ACEP_DATA.contact). Vide = élément non affiché (réseaux, liens de l'application).
 */
class ParametresSite extends Settings
{
    // Coordonnées
    public string $telephone;
    public string $whatsapp;
    public string $email_contact;
    public string $email_clients;
    // Services alertés des dossiers déposés sur le site (étape 5) : « Être rappelé », crédit, compte ; candidatures
    public string $email_demandes;
    public string $email_recrutement;
    public string $adresse_siege;

    // Horaires du réseau (HH:MM)
    public string $jours_ouverture;
    public string $heure_ouverture;
    public string $heure_fermeture;

    // Réseaux sociaux et application ACEPBF Mobile
    public ?string $facebook;
    public ?string $linkedin;
    public ?string $application_android;
    public ?string $application_ios;

    // Chiffres clés (le nombre d'agences et de villes est calculé depuis la table des agences)
    public int $annee_creation;
    public int $milliards_decaisses;
    public int $entreprises_financees;
    public int $annees_groupe;

    // Couleurs du site (App\Support\CouleursSite) : vides = charte ACEP
    public ?string $couleur_principale;
    public ?string $couleur_secondaire;

    public static function group(): string
    {
        return 'site';
    }

    /** Lien d'appel : tel:+22625414931 */
    public function telephoneLien(?string $numero = null): string
    {
        return 'tel:'.preg_replace('/[^+\d]/', '', $numero ?? $this->telephone);
    }

    /** Lien WhatsApp : https://wa.me/22666127979 */
    public function whatsappLien(): string
    {
        return 'https://wa.me/'.preg_replace('/\D/', '', $this->whatsapp);
    }

    /** « 7h30 » à partir de « 07:30 » (en anglais : « 7:30 ») */
    public static function heure(string $hhmm): string
    {
        [$h, $m] = array_map('intval', explode(':', $hhmm) + [1 => 0]);

        return $h.(\App\Support\Langues::estAnglais() ? ':' : 'h').str_pad((string) $m, 2, '0', STR_PAD_LEFT);
    }

    /** Jours d'ouverture en anglais (« Monday – Friday »), d'après le réglage en français ; null si non reconnus. */
    private function joursEnAnglais(bool $courts): ?string
    {
        $schema = $this->horairesSchema();
        if (! $schema) {
            return null;
        }
        $noms = ['Mo' => 'Monday', 'Tu' => 'Tuesday', 'We' => 'Wednesday', 'Th' => 'Thursday', 'Fr' => 'Friday', 'Sa' => 'Saturday', 'Su' => 'Sunday'];

        return collect(explode('-', strtok($schema, ' ')))->map(fn ($c) => $courts ? substr($noms[$c], 0, 3) : $noms[$c])->implode(' – ');
    }

    /** « Lun – ven · 7h30 – 16h00 » (forme courte ; « Mon – Fri · 7:30 – 16:00 » en anglais) */
    public function horairesCourts(): string
    {
        if (\App\Support\Langues::estAnglais() && ($jours = $this->joursEnAnglais(true))) {
            return $jours.' · '.self::heure($this->heure_ouverture).' – '.self::heure($this->heure_fermeture);
        }
        $jours = mb_strtolower($this->jours_ouverture);
        $court = str_replace(['lundi', 'vendredi', 'samedi'], ['Lun', 'ven', 'sam'], $jours);

        return $court.' · '.self::heure($this->heure_ouverture).' – '.self::heure($this->heure_fermeture);
    }

    /** « Lundi – vendredi, 7h30 – 16h00 » (forme longue) */
    public function horairesLongs(): string
    {
        $jours = \App\Support\Langues::estAnglais() ? ($this->joursEnAnglais(false) ?? $this->jours_ouverture) : $this->jours_ouverture;

        return $jours.', '.self::heure($this->heure_ouverture).' – '.self::heure($this->heure_fermeture);
    }

    /**
     * Horaires au format schema.org (« Mo-Fr 07:30-16:00 ») d'après « Lundi – vendredi » ; null si les jours ne sont pas
     * reconnus (données structurées alors sans horaires plutôt que fausses).
     */
    public function horairesSchema(): ?string
    {
        $jours = ['lundi' => 'Mo', 'mardi' => 'Tu', 'mercredi' => 'We', 'jeudi' => 'Th', 'vendredi' => 'Fr', 'samedi' => 'Sa', 'dimanche' => 'Su'];
        preg_match_all('/'.implode('|', array_keys($jours)).'/u', mb_strtolower($this->jours_ouverture), $trouves);
        $codes = array_map(fn ($j) => $jours[$j], $trouves[0]);
        if (! $codes || count($codes) > 2) {
            return null;
        }

        return implode('-', array_unique($codes)).' '.$this->heure_ouverture.'-'.$this->heure_fermeture;
    }
}
