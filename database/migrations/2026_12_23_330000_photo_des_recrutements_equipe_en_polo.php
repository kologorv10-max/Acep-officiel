<?php

use App\Models\ImageSite;
use Illuminate\Database\Migrations\Migration;

/**
 * Section Carrières (Recrutements, Qui sommes-nous) : trois collaborateurs en
 * polo ACEP dans une agence, à la place des trois collaborateurs dans leurs
 * bureaux (les mêmes personnes que la photo « 17 agences dans 8 villes » juste
 * au-dessus). Le partiel est rendu à l'affichage ; seule l'entrée de la
 * médiathèque est reprise. Rejouable ; sans effet sur une base vide.
 */
return new class extends Migration
{
    public const ANCIENNE = 'images/photos/equipe-bureaux.webp';

    public const NOUVELLE = 'images/photos/equipe-polos.webp';

    public const DESCRIPTIONS = [
        'fr' => 'Trois collaborateurs d’ACEP Burkina en polo ACEP dans une agence',
        'en' => 'Three ACEP Burkina staff members in ACEP polo shirts in a branch',
    ];

    public function up(): void
    {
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
        // Ancienne photo non rétablie.
    }
};
