<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Étape 4d : actualités et fiches produits modifiées dans l'éditeur visuel, comme les articles de WordPress.
 * - contenu en ligne (articles.contenu, produits.contenu) et brouillon de l'éditeur (HTML, CSS, projet GrapesJS),
 *   traduits ; CSS de la version en ligne ;
 * - historique des versions publiées, commun aux deux (versions_contenus, polymorphe) ;
 * - image de la médiathèque (image_id ; l'ancienne colonne image reste en secours) ;
 * - auteur et corbeille (30 jours).
 * Le passage des contenus existants dans l'éditeur est fait par la commande contenus:editeur (App\Support\ContenusEditeur).
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['articles', 'produits'] as $table) {
            Schema::table($table, function (Blueprint $t) use ($table) {
                if ($table === 'produits') {
                    $t->json('contenu')->nullable()->after('faq');   // corps de la fiche (sous l'en-tête), vide = modèle commun
                }
                $t->json('css')->nullable();
                $t->json('brouillon_html')->nullable();
                $t->json('brouillon_css')->nullable();
                $t->json('brouillon_projet')->nullable();
                $t->foreignId('image_id')->nullable()->constrained('images_site')->nullOnDelete();
                $t->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $t->softDeletes();
            });
        }
        Schema::table('produits', fn (Blueprint $t) => $t->string('image')->nullable()->change());

        Schema::create('versions_contenus', function (Blueprint $table) {
            $table->id();
            $table->morphs('contenu');
            $table->string('langue', 5);
            $table->longText('html')->nullable();
            $table->longText('css')->nullable();
            $table->json('projet')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('versions_contenus');
        foreach (['articles', 'produits'] as $table) {
            Schema::table($table, function (Blueprint $t) use ($table) {
                $t->dropConstrainedForeignId('image_id');
                $t->dropConstrainedForeignId('user_id');
                $t->dropSoftDeletes();
                $t->dropColumn(['css', 'brouillon_html', 'brouillon_css', 'brouillon_projet']);
                if ($table === 'produits') {
                    $t->dropColumn('contenu');
                }
            });
        }
    }
};
