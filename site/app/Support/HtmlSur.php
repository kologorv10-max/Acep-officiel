<?php

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMNode;

/**
 * Texte riche saisi au back office (articles, offres) : seules quelques balises de mise en forme sont gardées,
 * avec le seul attribut href des liens (adresse du site, https:, mailto:, tel:). Tout le reste est retiré, contenu
 * conservé (sauf script, style, iframe… supprimés entièrement).
 */
class HtmlSur
{
    private const BALISES = ['p', 'br', 'strong', 'b', 'em', 'i', 'u', 'ul', 'ol', 'li', 'h2', 'h3', 'h4', 'blockquote', 'a'];

    private const SUPPRIMEES = ['script', 'style', 'iframe', 'object', 'embed', 'form', 'input', 'button', 'textarea', 'select', 'svg', 'math', 'template'];

    public static function nettoyer(?string $html): string
    {
        if (blank($html)) {
            return '';
        }
        $doc = new DOMDocument('1.0', 'UTF-8');
        libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="UTF-8"><div id="racine">'.$html.'</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        $racine = $doc->getElementById('racine');
        self::parcourir($racine);

        $sortie = '';
        foreach ($racine->childNodes as $enfant) {
            $sortie .= $doc->saveHTML($enfant);
        }

        return trim($sortie);
    }

    private static function parcourir(DOMNode $noeud): void
    {
        foreach (iterator_to_array($noeud->childNodes) as $enfant) {
            if ($enfant->nodeType === XML_COMMENT_NODE) {
                $noeud->removeChild($enfant);

                continue;
            }
            if (! $enfant instanceof DOMElement) {
                continue;
            }
            $nom = strtolower($enfant->nodeName);
            if (in_array($nom, self::SUPPRIMEES, true)) {
                $noeud->removeChild($enfant);

                continue;
            }
            self::parcourir($enfant);
            if (! in_array($nom, self::BALISES, true)) {
                while ($enfant->firstChild) {
                    $noeud->insertBefore($enfant->firstChild, $enfant);
                }
                $noeud->removeChild($enfant);

                continue;
            }
            $href = $nom === 'a' ? trim($enfant->getAttribute('href')) : '';
            foreach (iterator_to_array($enfant->attributes) as $attribut) {
                $enfant->removeAttribute($attribut->nodeName);
            }
            if ($nom === 'a') {
                if (preg_match('#^(/(?!/)|https://|mailto:|tel:)#i', $href)) {
                    $enfant->setAttribute('href', $href);
                    if (str_starts_with(strtolower($href), 'https://')) {
                        $enfant->setAttribute('rel', 'noopener');
                    }
                }
            }
        }
    }
}
