<?php

use App\Models\ImageSite;
use App\Models\PageSite;
use Illuminate\Database\Migrations\Migration;

/**
 * Accueil, troisième témoignage : photo d'une famille (le père assis, la mère et
 * leur grand fils debout) et citation sur l'Épargne Éducation (inventée, à faire
 * valider par ACEP), à la place de la cliente au pouce levé. Page de l'éditeur,
 * toutes langues, et image de la médiathèque ; rejouable, sans effet sur une base
 * vide. Le gabarit a reçu les mêmes changements.
 */
return new class extends Migration
{
    public const ANCIENNE = 'images/photos/temoignage-epargnante.webp';

    public const NOUVELLE = 'images/photos/temoignage-famille.webp';

    /** Sur téléphone (cadre 3/2), les trois visages restent visibles. */
    public const CADRAGE = [
        'temoignage-famille.webp" alt="" loading="lazy" class="aspect-[3/2] w-full object-cover object-top ' => 'temoignage-famille.webp" alt="" loading="lazy" class="aspect-[3/2] w-full object-cover object-[50%_25%] ',
    ];

    public const TEXTES = [
        'fr' => [
            'Avec mon épargne ACEP, j’ai payé la rentrée scolaire de mes enfants sans avoir à emprunter.' => 'Grâce à l’Épargne Éducation ACEP, les frais de scolarité de nos enfants sont prêts avant chaque rentrée.',
        ],
        'en' => [
            'With my ACEP savings, I paid for my children’s school year without having to borrow.' => 'Thanks to ACEP Education savings, our children’s school fees are ready before every new school year.',
        ],
    ];

    public const DESCRIPTIONS = [
        'fr' => 'Une famille : le père assis, la mère et leur grand fils debout',
        'en' => 'A family: the father seated, the mother and their grown son standing',
    ];

    public static function appliquer(string $html, string $langue): string
    {
        $html = strtr(str_replace(self::ANCIENNE, self::NOUVELLE, $html), self::CADRAGE);

        return strtr($html, self::TEXTES[$langue] ?? []);
    }

    public function up(): void
    {
        $page = PageSite::withTrashed()->where('slug', 'accueil')->first();

        if ($page) {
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

        // L'ancienne photo n'existe plus : son entrée de la médiathèque devient la nouvelle.
        foreach (ImageSite::where('origine', self::ANCIENNE)->get() as $image) {
            if (ImageSite::where('origine', self::NOUVELLE)->exists()) {
                $image->delete();

                continue;
            }

            $image->origine = self::NOUVELLE;

            foreach (self::DESCRIPTIONS as $langue => $description) {
                $image->setTranslation('description', $langue, $description);
            }

            $image->saveQuietly();
        }
    }

    public function down(): void
    {
        // Ancienne photo et ancienne citation non rétablies.
    }
};
