<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

/**
 * Paramètres du site (Réglages › Paramètres du site) : coordonnées, horaires, réseaux sociaux, application mobile,
 * chiffres clés, nombre d'agences annoncé. Lus par toutes les vues (variable $parametres) et par les scripts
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
    // Réclamations (formulaire « Signaler un problème », FAQ) : adresse unique du service des plaintes
    public string $email_reclamations;
    // Équipe technique : alertes des sauvegardes
    public string $email_technique;
    // Tableau de bord : une demande « reçue » depuis plus de ce nombre de jours est signalée en retard
    public int $delai_retard_jours;
    public string $adresse_siege;

    // Horaires du réseau (HH:MM)
    public string $jours_ouverture;
    public string $heure_ouverture;
    public string $heure_fermeture;

    // Samedi (HH:MM) : vides = fermé le samedi
    public ?string $samedi_ouverture;
    public ?string $samedi_fermeture;

    // Nombre d'agences annoncé (vide = nombre d'agences publiées dans l'écran Agences)
    public ?int $nombre_agences;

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

    /** Date d'entrée en vigueur des conditions tarifaires (AAAA-MM-JJ ; écran Conditions tarifaires). */
    public ?string $tarifs_en_vigueur;

    // Couleurs du site (App\Support\CouleursSite) : vides = charte ACEP
    public ?string $couleur_principale;
    public ?string $couleur_secondaire;

    /** Tailles des textes en % de la charte, vide = 100 % (App\Support\TypographieSite). */
    public ?int $taille_h1;

    public ?int $taille_h2;

    public ?int $taille_titres;

    public ?int $taille_texte;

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

    /** Ouvert le samedi (heures du samedi remplies, samedi absent des jours de la semaine) */
    public function ouvertLeSamedi(): bool
    {
        return filled($this->samedi_ouverture) && filled($this->samedi_fermeture)
            && ! str_contains(mb_strtolower($this->jours_ouverture), 'samedi');
    }

    /** « Lun – ven · 7h30 – 16h00 · sam · 8h00 – 12h00 » (forme courte ; « Mon – Fri · 7:30 – 16:00 · Sat · 8:00 – 12:00 » en anglais) */
    public function horairesCourts(): string
    {
        $samedi = $this->ouvertLeSamedi()
            ? ' · '.(\App\Support\Langues::estAnglais() ? 'Sat' : 'sam').' · '.self::heure($this->samedi_ouverture).' – '.self::heure($this->samedi_fermeture)
            : '';
        if (\App\Support\Langues::estAnglais() && ($jours = $this->joursEnAnglais(true))) {
            return $jours.' · '.self::heure($this->heure_ouverture).' – '.self::heure($this->heure_fermeture).$samedi;
        }
        $jours = mb_strtolower($this->jours_ouverture);
        $court = str_replace(['lundi', 'vendredi', 'samedi'], ['Lun', 'ven', 'sam'], $jours);

        return $court.' · '.self::heure($this->heure_ouverture).' – '.self::heure($this->heure_fermeture).$samedi;
    }

    /** « Lundi – vendredi, 7h30 – 16h00 ; samedi, 8h00 – 12h00 » (forme longue) */
    public function horairesLongs(): string
    {
        $anglais = \App\Support\Langues::estAnglais();
        $jours = $anglais ? ($this->joursEnAnglais(false) ?? $this->jours_ouverture) : $this->jours_ouverture;
        $samedi = $this->ouvertLeSamedi()
            ? ($anglais ? '; Saturday, ' : ' ; samedi, ').self::heure($this->samedi_ouverture).' – '.self::heure($this->samedi_fermeture)
            : '';

        return $jours.', '.self::heure($this->heure_ouverture).' – '.self::heure($this->heure_fermeture).$samedi;
    }

    /**
     * Horaires dans une phrase (jeton {horaires_phrase}) : « du lundi au vendredi de 7h30 à 16h00 et le samedi de 8h00
     * à 12h00 » ; en anglais « Monday to Friday from 7:30 to 16:00 and Saturday from 8:00 to 12:00 ».
     */
    public function horairesPhrase(): string
    {
        $anglais = \App\Support\Langues::estAnglais();
        $noms = $anglais
            ? ['Mo' => 'Monday', 'Tu' => 'Tuesday', 'We' => 'Wednesday', 'Th' => 'Thursday', 'Fr' => 'Friday', 'Sa' => 'Saturday', 'Su' => 'Sunday']
            : ['Mo' => 'lundi', 'Tu' => 'mardi', 'We' => 'mercredi', 'Th' => 'jeudi', 'Fr' => 'vendredi', 'Sa' => 'samedi', 'Su' => 'dimanche'];
        $plage = fn (string $de, string $a) => ($anglais ? 'from ' : 'de ').self::heure($de).($anglais ? ' to ' : ' à ').self::heure($a);
        $schema = $this->horairesSchema();
        if ($schema) {
            $codes = explode('-', strtok($schema, ' '));
            $jours = count($codes) === 2
                ? ($anglais ? $noms[$codes[0]].' to '.$noms[$codes[1]] : 'du '.$noms[$codes[0]].' au '.$noms[$codes[1]])
                : ($anglais ? $noms[$codes[0]] : 'le '.$noms[$codes[0]]);
        } else {
            $jours = mb_strtolower($this->jours_ouverture).',';
        }
        $phrase = $jours.' '.$plage($this->heure_ouverture, $this->heure_fermeture);
        if ($this->ouvertLeSamedi()) {
            $phrase .= ($anglais ? ' and Saturday ' : ' et le samedi ').$plage($this->samedi_ouverture, $this->samedi_fermeture);
        }

        return $phrase;
    }

    /** Horaires schema.org de toutes les plages : [« Mo-Fr 07:30-16:00 », « Sa 08:00-12:00 »] */
    public function horairesSchemaListe(): array
    {
        return array_values(array_filter([
            $this->horairesSchema(),
            $this->ouvertLeSamedi() ? 'Sa '.$this->samedi_ouverture.'-'.$this->samedi_fermeture : null,
        ]));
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
