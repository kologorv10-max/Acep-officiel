<?php

use App\Models\PageSite;
use Illuminate\Database\Migrations\Migration;

/**
 * Accueil : photos de la séance d'ACEP qui correspondent au texte voisin.
 * « Pourquoi ACEP — des conseillers qui vous ressemblent » : une conseillère
 * d'ACEP ; témoignages : trois commerçants de la séance (pagnes, matériaux de
 * construction, ustensiles), citations adaptées à leur métier (à faire valider
 * par ACEP). Page de l'éditeur, toutes langues ; rejouable, sans effet sur une
 * base vide. Le gabarit a reçu les mêmes changements.
 */
return new class extends Migration
{
    /** [chemin actuel, classe propre à l'image, nouveau chemin, texte alternatif fr, en] */
    public const IMAGES = [
        ['images/maquette/visage-elhadj.webp', 'h-full w-full', 'images/photos/conseillere.webp', 'Une conseillère d’ACEP Burkina', 'An ACEP Burkina advisor'],
        ['images/maquette/temoignage-salon.webp', 'aspect-[3/2]', 'images/photos/temoignage-pagnes-large.webp', null, null],
        ['images/maquette/visage-fatou.webp', 'h-[300px]', 'images/photos/temoignage-pagnes.webp', null, null],
        ['images/maquette/visage-ousmane.webp', 'aspect-[3/2]', 'images/photos/temoignage-materiaux.webp', null, null],
        ['images/maquette/visage-karim.webp', 'aspect-[3/2]', 'images/photos/temoignage-ustensiles.webp', null, null],
    ];

    /** [ancien, nouveau] par langue */
    public const TEXTES = [
        'fr' => [
            ['Mon salon a trois fauteuils de plus et deux apprenties.', 'Avec mon crédit ACEP, j’ai doublé mon stock de pagnes.'],
            ['Le crédit ACEP a été remboursé avant la date prévue.', 'Mes clientes trouvent maintenant tous les motifs chez moi.'],
            ['200 tables-bancs livrées à l’école du quartier grâce à mon crédit atelier.', 'Grâce à mon crédit, j’achète le ciment et les tôles en gros, à meilleur prix.'],
            ['La caution ACEP m’a permis de répondre à mon premier marché public.', 'J’épargne chaque semaine chez ACEP : c’est ce qui m’a permis d’agrandir ma boutique.'],
        ],
        'en' => [
            ['My salon has three more chairs and two apprentices.', 'With my ACEP loan, I doubled my stock of wax prints.'],
            ['The ACEP loan was repaid ahead of schedule.', 'My customers now find every pattern at my shop.'],
            ['200 school desks delivered to the neighbourhood school thanks to my workshop loan.', 'Thanks to my loan, I buy cement and roofing sheets in bulk, at a better price.'],
            ['The ACEP bond allowed me to bid for my first public contract.', 'I save every week with ACEP: that is what allowed me to expand my shop.'],
        ],
    ];

    public static function appliquer(string $html, string $langue): string
    {
        $html = preg_replace_callback('#<img\b[^>]*>#', function ($m) use ($langue) {
            $balise = $m[0];
            foreach (self::IMAGES as [$ancien, $classe, $nouveau, $altFr, $altEn]) {
                if (str_contains($balise, $ancien) && str_contains($balise, $classe)) {
                    $balise = str_replace($ancien, $nouveau, $balise);
                    $alt = $langue === 'en' ? $altEn : $altFr;
                    if ($alt !== null) {
                        $balise = preg_replace('#\balt="[^"]*"#', 'alt="'.$alt.'"', $balise, 1);
                    }
                }
            }

            return $balise;
        }, $html);

        foreach (self::TEXTES[$langue] ?? [] as [$ancien, $nouveau]) {
            $html = str_replace($ancien, $nouveau, $html);
        }

        return $html;
    }

    public function up(): void
    {
        $page = PageSite::withTrashed()->where('slug', 'accueil')->first();

        if (! $page) {
            return;
        }

        $modifie = false;

        foreach (['html', 'brouillon_html'] as $champ) {
            foreach ($page->getTranslations($champ) as $langue => $html) {
                $nouveau = self::appliquer((string) $html, $langue);

                if ($nouveau !== $html) {
                    $page->setTranslation($champ, $langue, $nouveau);
                    $modifie = true;

                    if ($champ === 'brouillon_html') {
                        $page->setTranslation('brouillon_projet', $langue, '');
                    }
                }
            }
        }

        if ($modifie) {
            $page->saveQuietly();
        }
    }

    public function down(): void
    {
        // Anciennes photos et citations non rétablies.
    }
};
