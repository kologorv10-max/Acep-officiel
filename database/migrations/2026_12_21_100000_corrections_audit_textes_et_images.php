<?php

use App\Models\Article;
use App\Models\ConditionTarifaire;
use App\Models\ImageSite;
use App\Models\PageSite;
use App\Models\QuestionFaq;
use App\Support\TraductionContenus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Storage;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Corrections de l'audit du 19/12/2026 dans une base existante (rejouable ; un texte retouché au back office est gardé) :
 * réponses de la FAQ sur les taux, les cautions et les tarifs, délai « dans la journée » de l'accueil, lien mort de
 * l'actualité Mobile Money, pourcentages au format anglais, images de la médiathèque rangées par erreur sur le disque privé.
 */
return new class extends Migration
{
    /** [réponse d'avant, nouvelle réponse, anglais d'avant, nouvel anglais] */
    private const FAQ = [
        ['Le taux dépend du montant, de la durée et du type de crédit. Passez en agence ou laissez-nous vos coordonnées : un gestionnaire évaluera votre dossier et vous communiquera toutes les conditions applicables à votre situation.',
            'Crédit TPE et TPE+ : {taux_credit_tpe} par mois hors taxes, dégressif. Crédit PME : {taux_credit_pme} par mois hors taxes. Des frais de gestion s’y ajoutent selon la durée : voir nos [conditions tarifaires](/conditions-tarifaires). Un gestionnaire évalue votre dossier et vous précise les conditions applicables à votre situation.',
            'The rate depends on the amount, the term and the type of loan. Visit a branch or leave us your contact details: an account manager will review your file and tell you all the terms that apply to your situation.',
            'TPE and TPE+ loans: {taux_credit_tpe} a month excluding tax, on a declining balance. SME loan: {taux_credit_pme} a month excluding tax. Management fees are added depending on the term: see our [pricing conditions](/conditions-tarifaires). An account manager reviews your file and tells you the terms that apply to your situation.'],
        ['Oui : caution de soumission, de bonne exécution, d’avance de démarrage et de retenue de garantie, pour les entreprises qui répondent à des marchés publics ou privés. Les conditions vous sont précisées en agence.',
            'Oui : caution de soumission, de bonne exécution, d’avance de démarrage et de retenue de garantie, pour les entreprises qui répondent à des marchés publics ou privés. Les plafonds et les frais figurent dans nos [conditions tarifaires](/conditions-tarifaires).',
            'Yes: bid bonds, performance bonds, advance payment bonds and retention guarantees, for businesses bidding for public or private contracts. The conditions are explained at the branch.',
            'Yes: bid bonds, performance bonds, advance payment bonds and retention guarantees, for businesses bidding for public or private contracts. The ceilings and fees are listed in our [pricing conditions](/conditions-tarifaires).'],
        ['Nos frais de gestion de compte sont très compétitifs. Les conditions tarifaires détaillées (frais d’ouverture, frais de tenue de compte, taux, commissions) sont disponibles dans chacune de nos agences. Passez nous voir, ou laissez-nous vos coordonnées pour qu’un conseiller vous rappelle.',
            'Les taux et les conditions de nos crédits, de nos épargnes et de nos cautions figurent dans nos [conditions tarifaires](/conditions-tarifaires). Pour toute autre question sur nos services, passez dans l’une de nos agences ou laissez-nous vos coordonnées : un conseiller vous rappelle.',
            'Our account management fees are very competitive. The detailed pricing (opening fees, account maintenance fees, rates, commissions) is available at each of our branches. Come and see us, or leave us your contact details so that an advisor can call you back.',
            'The rates and terms of our loans, savings accounts and bonds are listed in our [pricing conditions](/conditions-tarifaires). For any other question about our services, visit one of our branches or leave us your contact details: an advisor will call you back.'],
    ];

    private const TEXTES = [
        'Simulez en une minute. Un conseiller ACEP vous rappelle dans la journée.' => 'Simulez en une minute, puis laissez votre numéro : un conseiller ACEP vous rappelle.',
        'Simulate in one minute. An ACEP advisor calls you back the same day.' => 'Simulate in one minute, then leave your number: an ACEP advisor will call you back.',
        '/services/mobile-money"' => '/produits/mobile-money"',
    ];

    public function up(): void
    {
        foreach (self::FAQ as [$avant, $apres, $avantEn, $apresEn]) {
            foreach (QuestionFaq::query()->get() as $question) {
                if ($question->getTranslation('reponse', 'fr', false) !== $avant) {
                    continue;
                }
                $question->setTranslation('reponse', 'fr', $apres);
                if ($question->getTranslation('reponse', 'en', false) === $avantEn) {
                    $question->setTranslation('reponse', 'en', $apresEn);
                }
                $question->saveQuietly();
            }
        }

        foreach (PageSite::withTrashed()->where('slug', 'accueil')->get() as $page) {
            $this->remplacer($page, ['html', 'brouillon_html']);
        }
        foreach (Article::withTrashed()->where('slug', 'paiement-mobile-money')->get() as $article) {
            $this->remplacer($article, ['contenu', 'brouillon_html']);
        }

        $traduction = new TraductionContenus([]);
        foreach (ConditionTarifaire::query()->get() as $ligne) {
            foreach (['valeur', 'detail_1', 'detail_2', 'detail_3'] as $champ) {
                $fr = $ligne->getTranslation($champ, 'fr', false);
                if (filled($fr) && ! TraductionContenus::aTraduire($fr) && $ligne->getTranslation($champ, 'en', false) === $fr) {
                    $ligne->setTranslation($champ, 'en', $traduction->texte($fr));
                }
            }
            if ($ligne->isDirty()) {
                $ligne->saveQuietly();
            }
        }

        // Images ajoutées par « Médias › Ajouter une image » : du disque privé vers le disque public
        foreach (Media::query()->where('model_type', (new ImageSite)->getMorphClass())->where('disk', 'local')->get() as $media) {
            foreach (Storage::disk('local')->allFiles((string) $media->id) as $fichier) {
                Storage::disk('public')->put($fichier, Storage::disk('local')->get($fichier));
            }
            if (Storage::disk('public')->exists($media->id.'/'.$media->file_name)) {
                $media->forceFill(['disk' => 'public', 'conversions_disk' => 'public'])->saveQuietly();
                Storage::disk('local')->deleteDirectory((string) $media->id);
            }
        }
    }

    /** @param  list<string>  $champs */
    private function remplacer(PageSite|Article $modele, array $champs): void
    {
        foreach ($champs as $champ) {
            foreach ($modele->getTranslations($champ) as $langue => $html) {
                $nouveau = is_string($html) ? strtr($html, self::TEXTES) : $html;
                if ($nouveau === $html) {
                    continue;
                }
                $modele->setTranslation($champ, $langue, $nouveau);
                if ($champ === 'brouillon_html') {
                    $modele->setTranslation('brouillon_projet', $langue, null);
                }
            }
        }
        if ($modele->isDirty()) {
            $modele->saveQuietly();
        }
    }

    public function down(): void {}
};
