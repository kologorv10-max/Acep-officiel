<?php

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMText;
use DOMXPath;
use Illuminate\Database\Eloquent\Model;

/**
 * Version anglaise des contenus de la base (étape 6c-2) d'après un dictionnaire français → anglais versionné
 * (database/data/traductions/en/*.json, une entrée par texte).
 *
 * - Textes simples (titre, question de la FAQ…) : le texte entier, espaces resserrés, est la clé.
 * - Tableaux (chiffres, conditions, questions d'une fiche) : chaque texte, sauf les clés techniques (icône, style…).
 * - HTML (pages de l'éditeur, corps des fiches et des actualités) : chaque « phrase » (élément qui porte du texte et ne
 *   contient que du texte et des balises de mise en forme) est une clé où les balises sont remplacées par des repères
 *   numérotés : « <1/>Être rappelé », « Texte <1>en gras</1> ». La traduction garde les repères ; les balises
 *   d'origine (classes, liens, icônes) sont remises à leur place. Attributs alt, title, aria-label, placeholder aussi.
 *   Ni balise, ni bloc de données, ni jeton ({telephone}) n'est touché.
 *
 * Un texte sans lettre (chiffres, jetons) est gardé tel quel. Un contenu n'est écrit en anglais que si tous ses
 * textes ont une traduction (sinon il reste en français, avec le bandeau du site).
 */
class TraductionContenus
{
    /** Balises admises à l'intérieur d'une phrase (mise en forme, liens, icônes). */
    private const EN_LIGNE = ['a', 'abbr', 'b', 'br', 'code', 'em', 'i', 'img', 'mark', 'small', 'span', 'strong', 'sub', 'sup', 'u', 'time'];

    /** Balises dont le contenu n'est jamais traduit. */
    private const IGNOREES = ['script', 'style', 'svg', 'template', 'code', 'pre'];

    private const ATTRIBUTS = ['alt', 'title', 'aria-label', 'placeholder'];

    /** Clés techniques des tableaux (jamais traduites). */
    private const CLES_TECHNIQUES = ['icone', 'style', 'cle', 'picto', 'lien', 'page', 'type', 'texte'];

    /** @var array<string, string> */
    private array $dictionnaire;

    /** @var array<string, true> textes sans traduction rencontrés */
    public array $manquants = [];

    public function __construct(?array $dictionnaire = null)
    {
        $this->dictionnaire = $dictionnaire ?? self::chargerDictionnaire();
    }

    /** @return array<string, string> */
    public static function chargerDictionnaire(string $langue = 'en'): array
    {
        $dico = [];
        foreach (glob(database_path("data/traductions/$langue/*.json")) ?: [] as $fichier) {
            foreach (json_decode((string) file_get_contents($fichier), true, flags: JSON_THROW_ON_ERROR) as $fr => $en) {
                if (is_string($en) && trim($en) !== '') {
                    $dico[self::cle($fr)] = $en;
                }
            }
        }

        return $dico;
    }

    public static function cle(string $texte): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', $texte));
    }

    /** Texte à traduire ? (au moins une lettre hors jetons) */
    public static function aTraduire(string $texte): bool
    {
        return (bool) preg_match('/\p{L}/u', (string) preg_replace(['/\{[a-z0-9_]+\}/', '/<\/?\d+\/?>/'], '', $texte));
    }

    /** Texte simple traduit, ou null s'il manque au dictionnaire (relevé dans $manquants). */
    public function texte(?string $texte): ?string
    {
        if ($texte === null) {
            return null;
        }
        if (! self::aTraduire($texte)) {
            // Chiffres seuls : pourcentage au format anglais (« 3,5 % » → « 3.5% »)
            return (string) preg_replace(['/(\d),(\d+)(?=[\s\x{00A0}\x{202F}]*%)/u', '/(\d)[\s\x{00A0}\x{202F}]+%/u'], ['$1.$2', '$1%'], $texte);
        }
        $cle = self::cle($texte);
        if (isset($this->dictionnaire[$cle])) {
            return $this->dictionnaire[$cle];
        }
        $this->manquants[$cle] = true;

        return null;
    }

    /** Tableau (chiffres, faq…) traduit récursivement ; null si un texte manque. */
    public function tableau(mixed $valeur, ?string $cle = null): mixed
    {
        if (is_array($valeur)) {
            $complet = true;
            $sortie = [];
            foreach ($valeur as $k => $v) {
                $t = $this->tableau($v, is_string($k) ? $k : $cle);
                if ($t === null && $v !== null) {
                    $complet = false;
                }
                $sortie[$k] = $t;
            }

            return $complet ? $sortie : null;
        }
        if (is_string($valeur) && ! in_array($cle, self::CLES_TECHNIQUES, true)) {
            return $this->texte($valeur);
        }

        return $valeur;
    }

    /** HTML traduit ; null si une phrase manque au dictionnaire. */
    public function html(?string $html): ?string
    {
        if ($html === null || trim($html) === '') {
            return $html;
        }
        [$document, $racine] = self::charger($html);
        $avant = count($this->manquants);
        $complet = true;

        foreach ($this->phrases($racine) as $phrase) {
            if ($phrase instanceof DOMText) {
                $t = $this->texte($phrase->nodeValue);
                $t === null ? $complet = false : $phrase->nodeValue = self::espaces($phrase->nodeValue, $t);

                continue;
            }
            [$texte, $balises] = self::versRepere($phrase);
            $traduction = $this->texte($texte);
            if ($traduction === null) {
                $complet = false;

                continue;
            }
            if (! $this->remplacer($document, $phrase, $traduction, $balises)) {
                $complet = false;
                $this->manquants['[repères différents] '.self::cle($texte)] = true;
            }
        }
        foreach ((new DOMXPath($document))->query('//*[@alt or @title or @aria-label or @placeholder]', $racine) as $element) {
            /** @var DOMElement $element */
            foreach (self::ATTRIBUTS as $attribut) {
                if ($element->hasAttribute($attribut) && self::aTraduire($element->getAttribute($attribut))) {
                    $t = $this->texte($element->getAttribute($attribut));
                    $t === null ? $complet = false : $element->setAttribute($attribut, $t);
                }
            }
        }

        return $complet && count($this->manquants) === $avant ? NettoyageHtml::html(self::sortie($document, $racine)) : null;
    }

    /** Textes à traduire d'un HTML (pour le relevé). */
    public function releverHtml(?string $html): void
    {
        $this->html($html);
    }

    /** @return array{0: DOMDocument, 1: DOMElement} */
    private static function charger(string $html): array
    {
        $document = new DOMDocument('1.0', 'UTF-8');
        libxml_use_internal_errors(true);
        $document->loadHTML('<?xml encoding="utf-8"?><div id="racine-traduction">'.$html.'</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();

        return [$document, $document->getElementById('racine-traduction')];
    }

    private static function sortie(DOMDocument $document, DOMElement $racine): string
    {
        $sortie = '';
        foreach ($racine->childNodes as $enfant) {
            $sortie .= $document->saveHTML($enfant);
        }

        return $sortie;
    }

    /**
     * Phrases d'un élément : éléments « phrase » (texte direct, rien que du texte et des balises en ligne simples),
     * ou nœuds texte isolés d'un élément mêlé de blocs.
     *
     * @return list<DOMElement|DOMText>
     */
    private function phrases(DOMElement $element): array
    {
        $liste = [];
        $nom = strtolower($element->localName);
        if (in_array($nom, self::IGNOREES, true) || $element->hasAttribute('data-acep-bloc')) {
            return [];
        }
        $texteDirect = false;
        foreach ($element->childNodes as $enfant) {
            if ($enfant instanceof DOMText && trim($enfant->nodeValue) !== '') {
                $texteDirect = true;
            }
        }
        if ($texteDirect && $element->getAttribute('id') !== 'racine-traduction' && self::simple($element)) {
            return [$element];
        }
        foreach ($element->childNodes as $enfant) {
            if ($enfant instanceof DOMText && trim($enfant->nodeValue) !== '') {
                $liste[] = $enfant;
            } elseif ($enfant instanceof DOMElement) {
                array_push($liste, ...$this->phrases($enfant));
            }
        }

        return $liste;
    }

    /** Tous les descendants sont des balises en ligne sans bloc de données. */
    private static function simple(DOMElement $element): bool
    {
        foreach ($element->getElementsByTagName('*') as $d) {
            if (! in_array(strtolower($d->localName), self::EN_LIGNE, true) || $d->hasAttribute('data-acep-bloc')) {
                return false;
            }
        }

        return true;
    }

    /**
     * Texte d'une phrase avec repères : <n>…</n> pour une balise qui contient du texte, <n/> pour une balise vide
     * (icône, image, saut de ligne).
     *
     * @return array{0: string, 1: array<int, DOMElement>}
     */
    private static function versRepere(DOMElement $phrase): array
    {
        $balises = [];
        $ecrire = function (DOMNode $noeud) use (&$ecrire, &$balises): string {
            $texte = '';
            foreach ($noeud->childNodes as $enfant) {
                if ($enfant instanceof DOMText) {
                    $texte .= $enfant->nodeValue;
                } elseif ($enfant instanceof DOMElement) {
                    $n = count($balises) + 1;
                    $balises[$n] = $enfant;
                    $texte .= trim($enfant->textContent) === '' ? "<$n/>" : "<$n>".$ecrire($enfant)."</$n>";
                }
            }

            return $texte;
        };

        return [self::cle($ecrire($phrase)), $balises];
    }

    /** Remet la traduction dans la phrase en replaçant les balises d'origine ; false si les repères ne concordent pas. */
    private function remplacer(DOMDocument $document, DOMElement $phrase, string $traduction, array $balises): bool
    {
        preg_match_all('/<(\/?)(\d+)(\/?)>/', $traduction, $m);
        $attendus = [];
        foreach ($balises as $n => $b) {
            $attendus[] = trim($b->textContent) === '' ? "<$n/>" : "<$n>";
        }
        $trouves = array_values(array_filter($m[0], fn ($r) => ! str_starts_with($r, '</')));
        sort($attendus);
        sort($trouves);
        if ($attendus !== $trouves) {
            return false;
        }

        $copies = [];
        foreach ($balises as $n => $b) {
            $copie = $b->cloneNode(trim($b->textContent) === '');
            if (trim($b->textContent) !== '') {
                while ($copie->firstChild) {
                    $copie->removeChild($copie->firstChild);
                }
            }
            $copies[$n] = $copie;
        }
        $debut = preg_match('/^\s/u', $phrase->textContent) ? ' ' : '';
        $fin = preg_match('/\s$/u', $phrase->textContent) ? ' ' : '';
        while ($phrase->firstChild) {
            $phrase->removeChild($phrase->firstChild);
        }
        $pile = [$phrase];
        $morceaux = preg_split('/(<\/?\d+\/?>)/', $debut.$traduction.$fin, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY);
        foreach ($morceaux as $morceau) {
            if (preg_match('/^<(\/?)(\d+)(\/?)>$/', $morceau, $r)) {
                $copie = $copies[(int) $r[2]] ?? null;
                if (! $copie) {
                    return false;
                }
                if ($r[1] === '/') {
                    array_pop($pile);
                } else {
                    end($pile)->appendChild($copie);
                    if ($r[3] !== '/') {
                        $pile[] = $copie;
                    }
                }
            } else {
                end($pile)->appendChild($document->createTextNode($morceau));
            }
        }

        return true;
    }

    private static function espaces(string $origine, string $traduction): string
    {
        return (preg_match('/^\s/u', $origine) ? ' ' : '').$traduction.(preg_match('/\s$/u', $origine) ? ' ' : '');
    }

    /**
     * Champs traduits par modèle : [classe => [textes simples, tableaux, html (avec la feuille de style associée)]].
     */
    public const MODELES = [
        \App\Models\PageSite::class => [['titre', 'meta_description'], [], ['html' => 'css']],
        \App\Models\Produit::class => [['nom', 'nom_menu', 'accroche_menu', 'titre_seo', 'description', 'sous_titre', 'montant_prefixe', 'montant', 'image_alt', 'badge'], ['pour_qui', 'pour_quoi', 'chiffres', 'conditions', 'faq'], ['contenu' => 'css']],
        \App\Models\Article::class => [['titre', 'resume', 'chapo', 'image_alt'], [], ['contenu' => 'css']],
        \App\Models\QuestionFaq::class => [['question', 'reponse'], [], []],
        \App\Models\Agence::class => [['nom', 'quartier'], [], []],
        \App\Models\OffreEmploi::class => [['titre', 'profil', 'lieu'], [], ['description' => null]],
        \App\Models\Document::class => [['categorie', 'titre', 'description'], [], []],
        \App\Models\ConditionTarifaire::class => [['libelle', 'detail_1', 'detail_2', 'detail_3', 'valeur'], [], []],
        \App\Models\ImageSite::class => [['description'], [], []],
    ];

    /**
     * Version anglaise d'un élément : [champ => valeur] à écrire, ou null s'il manque une traduction.
     * Brouillon de l'éditeur = version en ligne (projet vidé : l'éditeur repart du HTML).
     */
    public function pourModele(Model $modele, string $langue = 'en'): ?array
    {
        [$simples, $tableaux, $htmls] = self::MODELES[$modele::class];
        $avant = count($this->manquants);
        $valeurs = [];
        foreach ($simples as $champ) {
            $fr = $modele->getTranslation($champ, 'fr', false);
            if ($fr !== null && $fr !== '') {
                $valeurs[$champ] = $this->texte($fr);
            }
        }
        foreach ($tableaux as $champ) {
            $fr = $modele->getTranslation($champ, 'fr', false);
            if (! empty($fr)) {
                $valeurs[$champ] = $this->tableau($fr);
            }
        }
        foreach ($htmls as $champ => $css) {
            $fr = $modele->getTranslation($champ, 'fr', false);
            if ($fr !== null && $fr !== '') {
                $valeurs[$champ] = $this->html($fr);
                if ($css) {
                    $valeurs[$css] = (string) $modele->getTranslation($css, 'fr', false);
                }
                if (in_array('brouillon_html', $modele->translatable, true)) {
                    $valeurs['brouillon_html'] = $valeurs[$champ];
                    $valeurs['brouillon_css'] = $css ? $valeurs[$css] : '';
                    $valeurs['brouillon_projet'] = null;
                }
            }
        }

        return count($this->manquants) === $avant ? $valeurs : null;
    }
}
