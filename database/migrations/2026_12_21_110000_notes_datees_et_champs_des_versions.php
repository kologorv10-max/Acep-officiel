<?php

use App\Models\Demande;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Audit du 19/12/2026 : la note interne unique d'une demande (chaque note effaçait la précédente) devient une entrée de
 * l'historique ; les versions d'une actualité ou d'une fiche gardent aussi le titre et l'image (`champs`).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('versions_contenus', 'champs')) {
            Schema::table('versions_contenus', fn (Blueprint $table) => $table->json('champs')->nullable());
        }

        foreach (Demande::query()->whereNotNull('note_interne')->where('note_interne', '<>', '')->get() as $demande) {
            // Table directe : ni date du dernier échange modifiée, ni entrée au journal, ni e-mail
            DB::table('demandes_evenements')->insert([
                'demande_id' => $demande->id, 'statut' => null, 'visible_client' => false, 'user_id' => null,
                'commentaire' => 'Note reprise de l’ancienne « Note interne » : '.$demande->note_interne, 'created_at' => now(),
            ]);
            DB::table('demandes')->where('id', $demande->id)->update(['note_interne' => null]);
        }
    }

    public function down(): void
    {
        Schema::table('versions_contenus', fn (Blueprint $table) => $table->dropColumn('champs'));
    }
};
