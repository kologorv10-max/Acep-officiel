<?php

namespace App\Support;

/**
 * Pictogrammes illustrés du site (public/images/pictos, découpés des planches de la Fondation par
 * doc/outils/decouper-pictos.mjs) : noms en français pour la médiathèque et pour le choix d'un pictogramme dans
 * l'éditeur. Tout nouveau fichier du dossier entre dans cette liste (PictogrammesTest le vérifie).
 */
class Pictogrammes
{
    public const DOSSIER = 'images/pictos';

    public const LISTE = [
        'marche' => 'Marché, commerce',
        'boutique' => 'Boutique',
        'couture' => 'Couture',
        'menuiserie' => 'Menuiserie, artisanat',
        'coiffure' => 'Coiffure',
        'restauration' => 'Restauration',
        'livraison' => 'Livraison, transport',
        'agriculture' => 'Agriculture',
        'elevage' => 'Élevage',
        'argent' => 'Argent, crédit',
        'epargne' => 'Épargne',
        'echeancier' => 'Échéancier, calendrier',
        'calculatrice' => 'Calculatrice, simulateur',
        'contrat' => 'Contrat, compte',
        'securite' => 'Sécurité, garantie',
        'piece-identite' => 'Pièce d’identité',
        'photo' => 'Photo d’identité',
        'justificatif-domicile' => 'Justificatif de domicile',
        'agence' => 'Agence',
        'appeler' => 'Appeler, téléphone',
        'whatsapp' => 'WhatsApp',
        'sms' => 'SMS, message',
        'courrier' => 'Courrier, e-mail',
        'assistant' => 'Assistant, conseiller',
        'suivi' => 'Suivi d’une demande',
        'signaler' => 'Signaler un problème',
        'partenariat' => 'Partenariat',
    ];

    public static function chemin(string $cle): string
    {
        return self::DOSSIER.'/'.$cle.'.webp';
    }

    /** @return list<array{cle: string, nom: string, src: string}> pour l'éditeur (adresses relatives, comme dans les pages) */
    public static function pourEditeur(): array
    {
        return collect(self::LISTE)->map(fn (string $nom, string $cle) => ['cle' => $cle, 'nom' => $nom, 'src' => '/'.self::chemin($cle)])->values()->all();
    }
}
