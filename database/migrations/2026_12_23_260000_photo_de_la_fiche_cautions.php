<?php

use App\Models\ImageSite;
use App\Models\Produit;
use Illuminate\Database\Migrations\Migration;

/**
 * Fiche Cautions et garanties : la photo d'une cliente qui signe (la même que la
 * carte « Compte » de l'accueil) est remplacée par l'équipe d'entreprise autour
 * d'une table, déjà sur la carte Cautions de la page Crédit (les cautions servent
 * surtout aux entreprises). Seulement si la fiche a encore son image d'origine
 * (non changée au back office). Rejouable ; sans effet sur une base vide.
 */
return new class extends Migration
{
    public const ANCIENNE = 'signature.webp';

    public const NOUVELLE = 'maquette/credit-cautions.webp';

    public const FR = 'Une équipe d’entreprise réunie autour d’une table';

    public const EN = 'A business team gathered around a table';

    public function up(): void
    {
        $produit = Produit::withTrashed()->where('slug', 'cautions')->first();

        if (! $produit) {
            return;
        }

        $origine = ImageSite::where('origine', 'images/'.self::ANCIENNE)->value('id');
        $inchangee = $produit->image_id
            ? $produit->image_id === $origine
            : $produit->image === self::ANCIENNE;

        if (! $inchangee) {
            return;
        }

        $image = ImageSite::firstOrNew(['origine' => 'images/'.self::NOUVELLE]);

        if (blank($image->getTranslation('description', 'fr', false))) {
            $image->setTranslation('description', 'fr', self::FR)->setTranslation('description', 'en', self::EN);
        }

        $image->save();

        $produit->image = self::NOUVELLE;
        $produit->image_id = $image->id;
        $produit->setTranslation('image_alt', 'fr', self::FR)->setTranslation('image_alt', 'en', self::EN);
        $produit->saveQuietly();
    }

    public function down(): void
    {
        // Pas de retour en arrière : l'ancienne image reste dans la médiathèque.
    }
};
