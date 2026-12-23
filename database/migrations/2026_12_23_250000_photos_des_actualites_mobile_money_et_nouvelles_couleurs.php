<?php

use App\Models\Article;
use App\Models\ImageSite;
use Illuminate\Database\Migrations\Migration;

/**
 * Actualités : « Paiement via Mobile Money » montrait une carte glissée dans un
 * guichet (le contraire du texte : payer depuis son téléphone) et « Lancement des
 * nouvelles couleurs » une image de synthèse d'architecte. Elles prennent la photo
 * de la fiche Mobile Money et le mur au logo d'ACEP (séance photo d'ACEP).
 * Seulement si l'actualité a encore son image d'origine (non changée au back
 * office). Rejouable ; sans effet sur une base vide.
 */
return new class extends Migration
{
    public const PHOTOS = [
        'paiement-mobile-money' => [
            'images-7.webp',
            'photos/mobile-money.webp',
            'Un client qui sourit en regardant son téléphone',
            'A customer smiling at his phone',
        ],
        'nouvelles-couleurs' => [
            'dedans_acep-1550x700.webp',
            'photos/actualite-nouvelles-couleurs.webp',
            'Le logo d’ACEP, la main tendue, sur un mur aux nouvelles couleurs',
            'ACEP’s logo, the outstretched hand, on a wall in the new colours',
        ],
    ];

    public function up(): void
    {
        foreach (self::PHOTOS as $slug => [$ancienne, $nouvelle, $fr, $en]) {
            $article = Article::withTrashed()->where('slug', $slug)->first();

            if (! $article) {
                continue;
            }

            $origine = ImageSite::where('origine', 'images/'.$ancienne)->value('id');
            $inchangee = $article->image_id
                ? $article->image_id === $origine
                : $article->image === $ancienne;

            if (! $inchangee) {
                continue;
            }

            $image = ImageSite::firstOrNew(['origine' => 'images/'.$nouvelle]);

            if (blank($image->getTranslation('description', 'fr', false))) {
                $image->setTranslation('description', 'fr', $fr)->setTranslation('description', 'en', $en);
            }

            $image->save();

            $article->image = $nouvelle;
            $article->image_id = $image->id;
            $article->setTranslation('image_alt', 'fr', $fr)->setTranslation('image_alt', 'en', $en);
            $article->saveQuietly();
        }
    }

    public function down(): void
    {
        // Pas de retour en arrière : les anciennes images restent dans la médiathèque.
    }
};
