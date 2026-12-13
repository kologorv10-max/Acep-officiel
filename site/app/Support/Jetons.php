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
    /** Jetons proposés : nom => libellé (aide de l'éditeur, manuel). */
    public const LIBELLES = [
        'telephone' => 'Téléphone', 'telephone_lien' => 'Lien d’appel du téléphone (tel:…)',
        'whatsapp' => 'Numéro WhatsApp', 'whatsapp_lien' => 'Lien WhatsApp (wa.me…)',
        'email' => 'E-mail de contact', 'email_reclamations' => 'E-mail des réclamations', 'email_recrutement' => 'E-mail du recrutement',
        'horaires_courts' => 'Horaires (court)', 'horaires_longs' => 'Horaires (long)',
        'horaires_phrase' => 'Horaires dans une phrase (« du lundi au vendredi de 7h30 à 16h00 et le samedi… »)',
        'lien_android' => 'Lien de l’application sur Google Play', 'lien_ios' => 'Lien de l’application sur l’App Store',
        'agences' => 'Nombre d’agences (Réglages, sinon agences publiées)', 'villes' => 'Nombre de villes des agences',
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

        return (string) preg_replace_callback('/(?:\{|%7B)([a-z_]+)(?:\}|%7D)/', fn (array $m) => array_key_exists($m[1], $valeurs) ? e($valeurs[$m[1]]) : $m[0], $html);
    }

    /** Texte saisi au back office (réponse de la FAQ…) affiché dans un gabarit : échappé, jetons remplacés (gardés pendant la reprise). */
    public static function echapper(?string $texte): string
    {
        $html = e((string) $texte);

        return PagesRemplacables::enReprise() ? $html : self::remplacer($html);
    }

    /** Remplace les jetons d'un texte simple, sans échapper les valeurs (données des scripts : FAQ de l'assistant). */
    public static function texte(string $texte): string
    {
        if (! str_contains($texte, '{')) {
            return $texte;
        }
        $valeurs = self::valeurs();

        return (string) preg_replace_callback('/\{([a-z_]+)\}/', fn (array $m) => $valeurs[$m[1]] ?? $m[0], $texte);
    }
}
