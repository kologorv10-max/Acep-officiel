<?php

namespace App\Support;

/**
 * Jetons des pages de l'éditeur visuel : {telephone}, {agences}… remplacés à l'affichage par la valeur à jour des
 * Réglages (Paramètres du site) et de l'écran Agences. Une page reprise du code garde ainsi les coordonnées et les
 * chiffres du réseau modifiables au back office, sans les écrire en dur dans son HTML.
 *
 * Dans les gabarits Blade des pages : @jeton('telephone') écrit la valeur, ou le jeton pendant la reprise dans
 * l'éditeur (PagesRemplacables::importer).
 */
class Jetons
{
    /** Lien vers une page du site dans un texte simple (réponses de la FAQ et des fiches) : [texte](/chemin). */
    private const LIEN = '#\[([^\]]+)\]\((/(?!/)[\w/\#-]*)\)#u';

    /** Jetons proposés : nom => libellé (aide de l'éditeur, manuel). */
    public const LIBELLES = [
        'telephone' => 'Téléphone', 'telephone_lien' => 'Lien d’appel du téléphone (tel:…)',
        'whatsapp' => 'Numéro WhatsApp', 'whatsapp_lien' => 'Lien WhatsApp (wa.me…)',
        'email' => 'E-mail de contact', 'email_reclamations' => 'E-mail des réclamations', 'email_recrutement' => 'E-mail du recrutement',
        'horaires_courts' => 'Horaires (court)', 'horaires_longs' => 'Horaires (long)',
        'horaires_phrase' => 'Horaires dans une phrase (« du lundi au vendredi de 7h30 à 16h00 et le samedi… »)',
        'lien_android' => 'Lien de l’application sur Google Play', 'lien_ios' => 'Lien de l’application sur l’App Store',
        'agences' => 'Nombre d’agences (Réglages, sinon agences publiées)', 'villes' => 'Nombre de villes des agences',
        // Taux et frais du crédit de la grille du simulateur en vigueur (Produits et services › Grilles des simulateurs), « 1,7867 % »
        'taux_credit_tpe' => 'Taux mensuel du Crédit TPE et TPE Plus (grille du simulateur)', 'taux_credit_pme' => 'Taux mensuel du Crédit PME (grille du simulateur)',
        'frais_credit_3' => 'Frais de gestion TPE, crédit sur 3 mois', 'frais_credit_6' => 'Frais de gestion TPE, crédit sur 6 mois',
        'frais_credit_12' => 'Frais de gestion TPE, crédit sur 12 mois', 'frais_credit_18' => 'Frais de gestion TPE, crédit sur 18 mois',
        'frais_credit_pme' => 'Frais de gestion du Crédit PME',
    ];

    /** @return array<string, string> nom => valeur actuelle */
    public static function valeurs(): array
    {
        $site = DonneesSite::courantes();
        $p = $site->parametres;

        return [
            'telephone' => $p->telephone, 'telephone_lien' => $p->telephoneLien(),
            'whatsapp' => $p->whatsapp, 'whatsapp_lien' => $p->whatsappLien(),
            'email' => $p->email_contact, 'email_reclamations' => $p->email_reclamations, 'email_recrutement' => $p->email_recrutement,
            'horaires_courts' => $p->horairesCourts(), 'horaires_longs' => $p->horairesLongs(),
            'horaires_phrase' => $p->horairesPhrase(),
            'lien_android' => (string) $p->application_android, 'lien_ios' => (string) $p->application_ios,
            'agences' => (string) $site->nombreAgences(), 'villes' => (string) count($site->villes()),
        ] + self::credit();
    }

    /** Taux et frais du crédit de la grille en vigueur (« 1,7867 % » ; palier absent : « — »). @return array<string, string> */
    private static function credit(): array
    {
        $g = GrillesEnVigueur::courantes();
        $p = fn (?float $taux) => $taux === null ? '—' : GrillesEnVigueur::pourcentage($taux, 4).(Langues::estAnglais() ? '%' : ' %');

        return [
            'taux_credit_tpe' => $p($g->tauxCredit()), 'taux_credit_pme' => $p($g->tauxCredit(true)),
            'frais_credit_3' => $p($g->fraisGestion(3)), 'frais_credit_6' => $p($g->fraisGestion(6)),
            'frais_credit_12' => $p($g->fraisGestion(12)), 'frais_credit_18' => $p($g->fraisGestion(18)),
            'frais_credit_pme' => $p($g->fraisGestion(12, true)),
        ];
    }

    /** Valeur d'un jeton dans un gabarit (@jeton) : échappée, ou le jeton lui-même pendant la reprise dans l'éditeur. */
    public static function directive(string $nom): string
    {
        abort_unless(array_key_exists($nom, self::LIBELLES), 500, "Jeton inconnu : {$nom}");

        return PagesRemplacables::enReprise() ? '{'.$nom.'}' : e(self::valeurs()[$nom]);
    }

    /** Valeur non échappée (paramètre d'un partiel qui l'échappe lui-même, comme l'intro du bandeau), ou le jeton pendant la reprise. */
    public static function brut(string $nom): string
    {
        abort_unless(array_key_exists($nom, self::LIBELLES), 500, "Jeton inconnu : {$nom}");

        return PagesRemplacables::enReprise() ? '{'.$nom.'}' : self::valeurs()[$nom];
    }

    /** Remplace les jetons d'un HTML de page (texte et attributs ; aussi sous la forme %7Bnom%7D d'une adresse). */
    public static function remplacer(string $html): string
    {
        if (! str_contains($html, '{') && ! str_contains($html, '%7B')) {
            return $html;
        }
        $valeurs = self::valeurs();

        return (string) preg_replace_callback('/(?:\{|%7B)([a-z0-9_]+)(?:\}|%7D)/', fn (array $m) => array_key_exists($m[1], $valeurs) ? e($valeurs[$m[1]]) : $m[0], $html);
    }

    /** Texte saisi au back office (réponse de la FAQ…) affiché dans un gabarit : échappé, jetons remplacés (gardés pendant la reprise). */
    public static function echapper(?string $texte): string
    {
        // Lien écrit [texte](/chemin) : adresse du site seulement
        $html = (string) preg_replace_callback(self::LIEN, fn (array $m) => '<a href="'.url($m[2]).'" class="font-semibold underline">'.$m[1].'</a>', e((string) $texte));

        return PagesRemplacables::enReprise() ? $html : self::remplacer($html);
    }

    /** Remplace les jetons d'un texte simple, sans échapper les valeurs (données des scripts : FAQ de l'assistant). */
    public static function texte(string $texte): string
    {
        $texte = (string) preg_replace(self::LIEN, '$1', $texte);
        if (! str_contains($texte, '{')) {
            return $texte;
        }
        $valeurs = self::valeurs();

        return (string) preg_replace_callback('/\{([a-z0-9_]+)\}/', fn (array $m) => $valeurs[$m[1]] ?? $m[0], $texte);
    }
}
