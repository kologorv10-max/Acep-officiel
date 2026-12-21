<?php

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMXPath;

/**
 * Nettoyage du HTML et du CSS produits par l'éditeur visuel (GrapesJS) avant enregistrement (repris du projet
 * Acep-Burkina). Retire tout ce qui peut exécuter du code ou envoyer des données : script, iframe, object, embed, form
 * et champs, style, animations SVG, attributs on*, liens javascript: et data: hors images. Les boutons restent
 * (accordéons de la maquette, data-acc) mais seulement en type="button". Le CSS perd @import, expression() et
 * url(javascript:). Les attributs data-* de la maquette (icônes data-icon, accordéons, filtres) sont gardés.
 */
class NettoyageHtml
{
    private const BALISES_INTERDITES = [
        'script', 'noscript', 'template', 'iframe', 'frame', 'frameset', 'object', 'embed', 'applet', 'portal',
        'form', 'input', 'textarea', 'select', 'option', 'style', 'link', 'meta', 'base',
        'animate', 'set', 'animatemotion', 'animatetransform', 'foreignobject',
    ];

    private const ATTRIBUTS_LIEN = ['href', 'src', 'srcset', 'xlink:href', 'action', 'formaction', 'poster', 'background'];

    public static function html(?string $html): string
    {
        if (trim((string) $html) === '') {
            return '';
        }

        $document = new DOMDocument('1.0', 'UTF-8');
        libxml_use_internal_errors(true);
        $document->loadHTML('<?xml encoding="utf-8"?><div id="racine-nettoyage">'.$html.'</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        $xpath = new DOMXPath($document);

        foreach (iterator_to_array($xpath->query('//*')) as $element) {
            /** @var DOMElement $element */
            if (in_array(strtolower($element->localName), self::BALISES_INTERDITES, true)) {
                $element->parentNode?->removeChild($element);
            }
        }

        $racineSite = rtrim((string) config('app.url'), '/');
        foreach (iterator_to_array($xpath->query('//*')) as $element) {
            /** @var DOMElement $element */
            foreach (iterator_to_array($element->attributes) as $attribut) {
                $nom = strtolower($attribut->nodeName);
                $valeur = strtolower((string) preg_replace('/[\x00-\x20]+/', '', $attribut->value));
                $lienDangereux = in_array($nom, self::ATTRIBUTS_LIEN, true)
                    && (str_contains($valeur, 'javascript:') || str_contains($valeur, 'vbscript:')
                        || (str_starts_with($valeur, 'data:') && ! str_starts_with($valeur, 'data:image/')));
                if (str_starts_with($nom, 'on') || $lienDangereux || in_array($nom, ['srcdoc', 'formaction', 'form'], true)) {
                    $element->removeAttribute($attribut->nodeName);
                }
            }
            // Lien ou image du site écrit en entier (http://acep.bf/contact, …/images/x.webp) : rendu relatif (il suit
            // le domaine du site : préproduction, puis acep.bf)
            foreach (['href', 'src'] as $nomAdresse) {
                if ($element->hasAttribute($nomAdresse) && $racineSite !== '') {
                    $adresse = $element->getAttribute($nomAdresse);
                    if ($adresse === $racineSite || str_starts_with($adresse, $racineSite.'/')) {
                        $element->setAttribute($nomAdresse, substr($adresse, strlen($racineSite)) ?: '/');
                    }
                }
            }
            // Restes d'un collage de Word : classes « Mso… » et styles « mso-… »
            if (str_contains($element->getAttribute('class'), 'Mso')) {
                $classes = trim((string) preg_replace('/\s*\bMso\w*/', '', $element->getAttribute('class')));
                $classes === '' ? $element->removeAttribute('class') : $element->setAttribute('class', $classes);
            }
            if (str_contains($element->getAttribute('style'), 'mso-')) {
                $style = trim((string) preg_replace('/(^|;)\s*mso-[^;]*/i', '$1', $element->getAttribute('style')), "; \n\t");
                $style === '' ? $element->removeAttribute('style') : $element->setAttribute('style', $style);
            }
            if (strtolower($element->localName) === 'button') {
                $element->setAttribute('type', 'button');
            }
        }

        // Accordéons (data-acc de la maquette, animés par site.js) : bouton accordé à l'état ouvert / fermé
        foreach (iterator_to_array($xpath->query('//*[@data-acc]')) as $element) {
            /** @var DOMElement $element */
            $ouvert = $element->getAttribute('data-open') === 'true' ? 'true' : 'false';
            $element->setAttribute('data-open', $ouvert);
            foreach ($xpath->query('./*[contains(concat(" ", normalize-space(@class), " "), " acc-btn ")] | ./*/*[contains(concat(" ", normalize-space(@class), " "), " acc-btn ")]', $element) as $bouton) {
                /** @var DOMElement $bouton */
                $bouton->setAttribute('aria-expanded', $ouvert);
            }
        }

        $racine = $document->getElementById('racine-nettoyage');
        $sortie = '';
        foreach ($racine?->childNodes ?? [] as $enfant) {
            $sortie .= $document->saveHTML($enfant);
        }

        // Jetons dans une adresse (href="{telephone_lien}") : libxml les écrit %7Btelephone_lien%7D
        return (string) preg_replace('/%7B([a-z0-9_]+)%7D/', '{$1}', $sortie);
    }

    public static function css(?string $css): string
    {
        $css = (string) $css;
        $css = preg_replace('/@import[^;]*;?/i', '', $css);
        $css = preg_replace('/expression\s*\(/i', '(', $css);
        $css = preg_replace('/-moz-binding\s*:[^;}]*/i', '', $css);
        $css = preg_replace('/url\s*\(\s*[\'"]?\s*(javascript|vbscript):[^;}]*/i', 'none', $css);
        // Images du site écrites en entier dans les styles : adresses relatives, comme dans le HTML
        $racineSite = rtrim((string) config('app.url'), '/');
        if ($racineSite !== '') {
            $css = str_replace($racineSite.'/', '/', (string) $css);
        }

        // Pas de fermeture de balise style possible depuis le CSS
        return str_ireplace(['</style', '<style', '<script', '<!--', '-->'], '', (string) $css);
    }
}
