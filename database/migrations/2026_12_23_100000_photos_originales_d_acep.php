<?php

use App\Models\ImageSite;
use App\Models\PageSite;
use App\Models\Produit;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

/**
 * Photos originales d'ACEP (séance photo partagée le 23/12/2026).
 *
 * Les fichiers d'illustration de public/images ont été remplacés sur place (même nom, même format).
 * Trois cartes reçoivent un fichier à part, parce que leur ancienne photo sert aussi ailleurs :
 * Dépôt à terme (page Épargne), Mobile Money (page Services), intérieur d'agence (page Agences).
 * Les fiches reçoivent la photo et le texte alternatif de database/data/photos-fiches.json.
 * Rejouable ; sans effet sur une base vide.
 */
return new class extends Migration
{
    /** [page, ancienne photo, ancien cadrage, nouvelle photo, nouveau cadrage] */
    private const CARTES = [
        ['epargne', 'images/2020170433_argent.webp', 'object-[50%_60%]', 'images/photos/depot-a-terme.webp', 'object-[50%_30%]'],
        ['services', 'images/images-7.webp', 'object-[50%_50%]', 'images/photos/mobile-money.webp', 'object-[50%_25%]'],
        ['agences', 'images/dedans_acep-1550x700.webp', 'object-[60%_50%]', 'images/photos/agence-interieur.webp', 'object-[50%_40%]'],
    ];

    public function up(): void
    {
        if (Schema::hasTable('pages_site')) {
            foreach (self::CARTES as [$slug, $ancienne, $ancienCadrage, $nouvelle, $nouveauCadrage]) {
                $page = PageSite::withTrashed()->where('slug', $slug)->first();
                if (! $page) {
                    continue;
                }
                foreach (['html', 'brouillon_html'] as $champ) {
                    foreach ($page->getTranslations($champ) as $langue => $html) {
                        $nouveau = preg_replace_callback('/<img\b[^>]*>/', function ($m) use ($ancienne, $ancienCadrage, $nouvelle, $nouveauCadrage) {
                            if (! str_contains($m[0], $ancienne) || ! str_contains($m[0], $ancienCadrage)) {
                                return $m[0];
                            }

                            return str_replace([$ancienne, $ancienCadrage], [$nouvelle, $nouveauCadrage], $m[0]);
                        }, (string) $html);
                        if ($nouveau !== $html) {
                            $page->setTranslation($champ, $langue, $nouveau);
                            if ($champ === 'brouillon_html') {
                                $page->setTranslation('brouillon_projet', $langue, null);
                            }
                        }
                    }
                }
                if ($page->isDirty()) {
                    $page->saveQuietly();
                }
            }
        }

        if (! Schema::hasTable('produits') || ! Schema::hasTable('images_site')) {
            return;
        }
        // Photo d'origine remplacée dont la description de la médiathèque ne correspond plus.
        $commerce = ImageSite::where('origine', 'images/maquette/offre-commerce.webp')->first();
        if ($commerce) {
            $commerce->setTranslation('description', 'fr', 'Un commerçant dans sa boutique de vêtements et de chaussures')
                ->setTranslation('description', 'en', 'A shopkeeper in his clothing and shoe shop')->save();
        }

        $fiches = json_decode(file_get_contents(database_path('data/photos-fiches.json')), true);
        foreach ($fiches as $slug => [$fichier, $fr, $en]) {
            $produit = Produit::withTrashed()->where('slug', $slug)->first();
            if (! $produit) {
                continue;
            }
            $image = ImageSite::firstOrNew(['origine' => 'images/'.$fichier]);
            $image->setTranslation('description', 'fr', $fr)->setTranslation('description', 'en', $en);
            $image->save();
            $produit->image = $fichier;
            $produit->image_id = $image->id;
            $produit->setTranslation('image_alt', 'fr', $fr)->setTranslation('image_alt', 'en', $en);
            $produit->saveQuietly();
        }
    }

    public function down(): void
    {
        // Les anciens fichiers ont été remplacés : pas de retour en arrière.
    }
};
