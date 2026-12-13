<?php

use App\Models\Agence;
use App\Models\QuestionFaq;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

/**
 * Données officielles transmises par ACEP (dossier partagé, 12/12/2026), appliquées à une base existante :
 * - agences : fichier « Coordonnées GPS agences ACEP » (16 liens Google Maps) + Koupéla citée par la FAQ = 17 agences,
 *   dont 8 à Ouagadougou ; siège à Zaca ; Koulouba, absente des documents officiels, dépubliée (pas supprimée) ;
 * - FAQ : « FAQ ACEP Site Web » (42 questions), questions existantes renommées ou complétées ; les anciennes réponses
 *   contredites par la FAQ officielle (montants minimums d'épargne, délais) sont dépubliées, pas supprimées.
 * Mêmes données que database/data/agences.json et faq.json (installation neuve : ContenusSeeder).
 */
return new class extends Migration
{
    /** Ancienne question => question officielle qui la remplace (même fiche, renommée). */
    private const RENOMMEES = [
        'Qui peut obtenir un crédit ACEP ?' => 'Quelles sont les conditions pour obtenir un crédit ?',
        'Quels montants puis-je emprunter ?' => 'Quel est le montant minimum et maximum d’un crédit ?',
        'Quelles garanties sont demandées ?' => 'Quelle garantie dois-je fournir ?',
        'Quelles pièces faut-il pour ouvrir un compte ?' => 'Quelles pièces fournir pour ouvrir un compte courant (personne physique) ?',
        'Comment fonctionne le dépôt à terme ?' => 'Proposez-vous un dépôt à terme (DAT) ?',
        'Quels sont vos horaires ?' => 'Quels sont vos horaires d’ouverture ?',
        'Où se trouvent vos agences ?' => 'Où se trouvent vos agences à Ouagadougou ?',
    ];

    /** Anciennes questions sans équivalent officiel, ou contredites par la FAQ officielle : dépubliées. */
    private const DEPUBLIEES = [
        'Faut-il épargner avant d’emprunter ?',
        'Combien de temps prend l’étude de mon dossier ?',
        'Puis-je rembourser mes échéances par Mobile Money ?',
    ];

    public function up(): void
    {
        if (! Schema::hasTable('agences') || ! Schema::hasTable('faq_questions')) {
            return;
        }
        // Base vide (installation neuve, tests) : ContenusSeeder s'en charge
        if (Agence::count() === 0 && QuestionFaq::count() === 0) {
            return;
        }

        foreach ($this->donnees('agences') as $a) {
            $agence = Agence::firstOrNew(['slug' => $a['slug']]);
            $agence->setTranslation('nom', 'fr', $a['nom']);
            $agence->setTranslation('quartier', 'fr', $a['quartier']);
            $agence->fill([
                'ville' => $a['ville'], 'telephone' => $a['telephone'], 'lat' => $a['lat'], 'lng' => $a['lng'],
                'gps_verifie' => $a['gps_verifie'], 'est_siege' => $a['est_siege'], 'ordre' => $a['ordre'], 'publie' => true,
            ])->save();
        }
        Agence::where('slug', 'koulouba')->get()->each(fn (Agence $a) => $a->update(['publie' => false, 'est_siege' => false, 'ordre' => 99]));

        foreach (self::RENOMMEES as $ancienne => $nouvelle) {
            if (QuestionFaq::where('question->fr', $nouvelle)->exists()) {
                continue;
            }
            QuestionFaq::where('question->fr', $ancienne)->get()
                ->each(fn (QuestionFaq $q) => $q->setTranslation('question', 'fr', $nouvelle)->save());
        }
        QuestionFaq::whereIn('question->fr', self::DEPUBLIEES)->get()->each(fn (QuestionFaq $q) => $q->update(['publie' => false]));

        foreach ($this->donnees('faq') as $d) {
            $q = QuestionFaq::where('question->fr', $d['question'])->first() ?? new QuestionFaq(['publie' => true]);
            $q->setTranslation('question', 'fr', $d['question']);
            $q->setTranslation('reponse', 'fr', $d['reponse']);
            $q->fill(['theme' => $d['theme'], 'icone' => $d['icone'], 'accueil' => $d['accueil'], 'ordre' => $d['ordre']])->save();
        }
    }

    public function down(): void
    {
        // Données : pas de retour automatique (le journal des opérations garde les valeurs précédentes)
    }

    private function donnees(string $nom): array
    {
        return json_decode(file_get_contents(database_path("data/$nom.json")), true, flags: JSON_THROW_ON_ERROR);
    }
};
