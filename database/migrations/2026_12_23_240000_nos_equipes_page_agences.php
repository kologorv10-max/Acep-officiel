<?php

use App\Models\PageSite;
use Illuminate\Database\Migrations\Migration;

/**
 * Page Agences, « Nos agences en images » : la carte « Bobo-Dioulasso » montrait
 * une image de synthèse d'architecte (faux numéro sur le panneau) ; elle devient
 * « Nos équipes », avec la photo de trois employés d'ACEP en polo ACEP dans une
 * agence. Page de l'éditeur, toutes langues ; rejouable, sans effet sur une base
 * vide. Le gabarit a reçu le même changement.
 */
return new class extends Migration
{
    public const TEXTES = [
        'fr' => [
            'images/acepbobo3-1550x700-800.webp' => 'images/photos/equipe-agence-interieur.webp',
            'Bobo-Dioulasso — Une de nos agences' => 'Nos équipes — Dans chacune de nos agences',
            '>Bobo-Dioulasso<' => '>Nos équipes<',
            'Une de nos agences' => 'Dans chacune de nos agences',
        ],
        'en' => [
            'images/acepbobo3-1550x700-800.webp' => 'images/photos/equipe-agence-interieur.webp',
            'Bobo-Dioulasso — One of our branches' => 'Our teams — In each of our branches',
            '>Bobo-Dioulasso<' => '>Our teams<',
            'One of our branches' => 'In each of our branches',
        ],
    ];

    public static function appliquer(string $html, string $langue): string
    {
        return strtr($html, self::TEXTES[$langue] ?? self::TEXTES['fr']);
    }

    public function up(): void
    {
        $page = PageSite::withTrashed()->where('slug', 'agences')->first();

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
        // Ancienne carte non rétablie.
    }
};
