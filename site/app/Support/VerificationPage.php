<?php

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMXPath;

/**
 * Vérification d'une page de l'éditeur visuel avant publication (repris du projet Acep-Burkina) : image sans
 * description, texte d'exemple d'un bloc laissé tel quel, lien sans adresse bloquent la publication ; un titre
 * principal (h1) absent ou en double est signalé sans bloquer. Contrôlé côté serveur à « Publier ».
 */
class VerificationPage
{
    /** Phrases d'exemple des blocs (resources/js/editeur-pages/blocs.js ; un test vérifie la correspondance). */
    public const TEXTES_EXEMPLE = [
        'Petit titre', 'Titre de la section', 'Une phrase pour présenter la section.', 'Titre de la page',
        'Une phrase pour présenter la page.', 'Texte du bouton', 'Intertitre', 'Sous-titre', 'Votre texte ici.',
        'Premier point', 'Deuxième point', 'Troisième point', 'Première colonne', 'Deuxième colonne',
        'Première carte', 'Deuxième carte', 'Troisième carte', 'Une phrase pour expliquer ce point.',
        'Une phrase qui invite à passer à l\'action.', 'Première question', 'Deuxième question', 'Troisième question',
        'La réponse, en quelques phrases.', 'Titre de la carte', 'Texte du lien',
        'Le témoignage du client, en quelques phrases.', 'Prénom Nom', 'Métier, ville', 'Première étape', 'Deuxième étape',
        'Troisième étape', 'Premier onglet', 'Deuxième onglet', 'Troisième onglet', 'Le contenu de cet onglet.',
        'Intitulé du chiffre', 'Titre de l’encadré', 'Le message à faire passer, en une ou deux phrases.',
    ];

    /** Texte alternatif provisoire des images des blocs. */
    public const DESCRIPTION_EXEMPLE = ['Description de l\'image', 'Photo de la personne'];

    /**
     * $titreDansGabarit : texte d'une actualité ou d'une fiche, dont le titre principal (h1) vient du gabarit.
     *
     * @return array{bloquants: list<string>, avertissements: list<string>}
     */
    public static function verifier(string $html, bool $titreDansGabarit = false): array
    {
        $bloquants = [];
        $avertissements = [];

        $document = new DOMDocument('1.0', 'UTF-8');
        libxml_use_internal_errors(true);
        $document->loadHTML('<?xml encoding="utf-8"?><div id="verif">'.$html.'</div>');
        libxml_clear_errors();
        $xpath = new DOMXPath($document);

        // Images : une description pour qui ne voit pas l'image (alt="" = image décorative déclarée, admise)
        $sansDescription = 0;
        foreach ($xpath->query('//img') as $image) {
            /** @var DOMElement $image */
            if ($image->getAttribute('aria-hidden') === 'true' || $image->getAttribute('role') === 'presentation') {
                continue;
            }
            if (! $image->hasAttribute('alt') || in_array(trim($image->getAttribute('alt')), self::DESCRIPTION_EXEMPLE, true)) {
                $sansDescription++;
            }
        }
        if ($sansDescription) {
            $bloquants[] = $sansDescription === 1
                ? 'Une image n\'a pas de description : sélectionnez-la et remplissez « Texte alternatif » dans Réglages.'
                : "{$sansDescription} images n'ont pas de description : sélectionnez-les et remplissez « Texte alternatif » dans Réglages.";
        }

        $textes = [];
        foreach ($xpath->query('//text()') as $noeud) {
            $texte = trim(preg_replace('/\s+/u', ' ', $noeud->nodeValue));
            if ($texte !== '' && in_array($texte, self::TEXTES_EXEMPLE, true)) {
                $textes[$texte] = true;
            }
        }
        if ($textes) {
            $bloquants[] = 'Texte d\'exemple à remplacer : « '.implode(' », « ', array_keys($textes)).' ».';
        }

        $vides = 0;
        foreach ($xpath->query('//a') as $lien) {
            /** @var DOMElement $lien */
            $adresse = trim($lien->getAttribute('href'));
            if ($adresse === '' || $adresse === '#') {
                $vides++;
            }
        }
        if ($vides) {
            $bloquants[] = $vides === 1
                ? 'Un lien ou un bouton n\'a pas d\'adresse : sélectionnez-le et choisissez sa destination dans Réglages.'
                : "{$vides} liens ou boutons n'ont pas d'adresse : sélectionnez-les et choisissez leur destination dans Réglages.";
        }

        $titres = $xpath->query('//h1')->length;
        if ($titreDansGabarit) {
            // Actualité, fiche produit : le titre principal est en haut de la page, tiré du titre de l'élément
            if ($titres > 0) {
                $avertissements[] = 'Le titre principal est déjà en haut de la page : utilisez des intertitres dans le texte.';
            }
        } elseif ($titres === 0) {
            $avertissements[] = 'La page n\'a pas de titre principal : commencez-la par un « Bandeau de page ».';
        } elseif ($titres > 1) {
            $avertissements[] = "La page a {$titres} titres principaux : n'en gardez qu'un (les autres en titres de section).";
        }

        return ['bloquants' => $bloquants, 'avertissements' => $avertissements];
    }
}
