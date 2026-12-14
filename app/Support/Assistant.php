<?php

namespace App\Support;

use App\Models\QuestionAssistant;
use App\Models\QuestionFaq;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Assistant du site branché sur la FAQ (14/12/2026) : la question du visiteur est comparée aux questions publiées de
 * Contenus › FAQ (aucune intelligence artificielle, aucun service extérieur : seules les réponses validées par ACEP
 * sont données). Chaque question est enregistrée sans donnée personnelle pour l'écran Relation client › Questions de
 * l'assistant (questions sans réponse → « Ajouter à la FAQ »).
 *
 * Comparaison : mots de plus de 2 lettres, sans accents ni mots vides, pluriels ramenés au singulier ; un mot trouvé
 * dans la question de la FAQ compte 2, dans sa réponse 1 (les longues réponses ne l'emportent pas à tort) ; réponse
 * proposée à partir de SEUIL.
 */
class Assistant
{
    public const SEUIL = 2;

    public const LONGUEUR_MAX = 300;

    /** Mots trop courants pour départager deux questions (français et anglais). */
    private const MOTS_VIDES = [
        'les', 'des', 'une', 'pour', 'est', 'que', 'qui', 'quoi', 'quel', 'quelle', 'quels', 'quelles', 'comment', 'avec',
        'dans', 'sur', 'par', 'vos', 'votre', 'notre', 'nos', 'mon', 'mes', 'mais', 'ou', 'aux', 'ces', 'cet', 'cette',
        'faire', 'faut', 'peut', 'peux', 'puis', 'pas', 'plus', 'tres', 'bien', 'avoir', 'etre', 'suis', 'sont', 'ont',
        'elle', 'ils', 'nous', 'vous', 'leur', 'leurs', 'son', 'ses', 'tout', 'tous', 'toute', 'toutes', 'aussi', 'donc',
        'alors', 'quand', 'combien', 'bonjour', 'svp', 'merci', 'acep', 'burkina', 'est-ce', 'estce',
        'the', 'and', 'what', 'how', 'can', 'for', 'you', 'your', 'are', 'does', 'with', 'which', 'when', 'have', 'there',
    ];

    /** Mots courants des visiteurs ramenés aux mots de la FAQ (sans accents, au singulier). */
    private const SYNONYMES = [
        'pret' => 'credit', 'emprunt' => 'credit', 'emprunter' => 'credit', 'financement' => 'credit', 'loan' => 'credit',
        'papier' => 'piece', 'document' => 'piece', 'dossier' => 'piece',
        'heure' => 'horaire', 'ouvert' => 'horaire', 'ferme' => 'horaire', 'samedi' => 'horaire', 'hour' => 'horaire', 'opening' => 'horaire',
        'plainte' => 'reclamation', 'probleme' => 'reclamation', 'complaint' => 'reclamation',
        'interet' => 'taux', 'pourcentage' => 'taux', 'rate' => 'taux',
        'succursale' => 'agence', 'bureau' => 'agence', 'branch' => 'agence',
        'economie' => 'epargne', 'epargner' => 'epargne', 'saving' => 'epargne',
        'account' => 'compte', 'job' => 'emploi', 'travail' => 'emploi', 'recrutement' => 'emploi',
    ];

    /** Question du visiteur sans e-mail ni numéro (téléphone, compte…), espaces réduits, 300 caractères au plus. */
    public static function anonymiser(string $texte): string
    {
        $texte = strip_tags($texte);
        $texte = (string) preg_replace('/[^\s@]+@[^\s@]+/u', '[e-mail retiré]', $texte);
        $texte = (string) preg_replace('/(?:\+?\d[\s.\-]?){6,}/u', '[numéro retiré] ', $texte);

        return Str::limit(trim((string) preg_replace('/\s+/u', ' ', $texte)), self::LONGUEUR_MAX, '…');
    }

    /** Mots significatifs d'un texte, sans accents, au singulier. */
    public static function mots(string $texte): array
    {
        $texte = Str::lower(Str::ascii($texte));
        $mots = preg_split('/[^a-z0-9]+/', $texte, -1, PREG_SPLIT_NO_EMPTY) ?: [];

        return collect($mots)
            ->filter(fn (string $m) => strlen($m) > 2 && ! in_array($m, self::MOTS_VIDES, true))
            ->map(fn (string $m) => strlen($m) > 4 ? (string) preg_replace('/(s|x)$/', '', $m) : $m)
            ->unique()->values()->all();
    }

    /** Un mot de la question trouvé parmi des mots (même mot, ou même début pour les mots longs : épargne / épargner). */
    private static function trouve(string $mot, array $parmi): bool
    {
        foreach ($parmi as $m) {
            if ($m === $mot || (strlen($mot) >= 5 && strlen($m) >= 5 && (str_starts_with($m, $mot) || str_starts_with($mot, $m)))) {
                return true;
            }
        }

        return false;
    }

    /**
     * Questions publiées de la FAQ classées pour cette question : [[QuestionFaq, score], …], meilleures d'abord,
     * score au moins SEUIL.
     *
     * @return Collection<int, array{0: QuestionFaq, 1: int}>
     */
    public static function classer(string $question, string $langue): Collection
    {
        $mots = collect(self::mots($question))->map(fn (string $m) => self::SYNONYMES[$m] ?? $m)->unique()->values()->all();
        if (! $mots) {
            return collect();
        }

        return QuestionFaq::query()->publiees()->get()
            ->map(function (QuestionFaq $q) use ($mots, $langue) {
                $motsQuestion = self::mots((string) $q->getTranslation('question', $langue));
                $motsReponse = self::mots((string) $q->getTranslation('reponse', $langue));
                $score = 0;
                foreach ($mots as $mot) {
                    $score += self::trouve($mot, $motsQuestion) ? 2 : (self::trouve($mot, $motsReponse) ? 1 : 0);
                }

                return [$q, $score];
            })
            ->filter(fn (array $r) => $r[1] >= self::SEUIL)
            ->sortByDesc(fn (array $r) => $r[1])
            ->values();
    }

    /**
     * Réponse à une question du visiteur, enregistrée. Renvoie les données lues par l'assistant (site.js) : jeton (pour
     * l'avis), trouve, question et réponse de la FAQ (texte simple, jetons remplacés), autres questions proches.
     */
    public static function repondre(string $question, string $langue, ?string $page = null): array
    {
        $classement = self::classer($question, $langue);
        $meilleure = $classement->first();

        $enregistree = QuestionAssistant::create([
            'jeton' => (string) Str::uuid(),
            'question' => self::anonymiser($question),
            'langue' => $langue,
            'faq_question_id' => $meilleure ? $meilleure[0]->id : null,
            'score' => $meilleure[1] ?? 0,
            'page' => $page ? Str::limit($page, 250, '') : null,
        ]);

        return [
            'jeton' => $enregistree->jeton,
            'trouve' => (bool) $meilleure,
            'question' => $meilleure ? (string) $meilleure[0]->getTranslation('question', $langue) : null,
            'reponse' => $meilleure ? Jetons::texte((string) $meilleure[0]->getTranslation('reponse', $langue)) : null,
            'proches' => $classement->slice(1, 3)->map(fn (array $r) => (string) $r[0]->getTranslation('question', $langue))->values()->all(),
        ];
    }

    /** Avis du visiteur sur la réponse (« Cette réponse vous aide ? »), accepté pendant une heure. */
    public static function noterAvis(string $jeton, bool $utile): bool
    {
        return (bool) QuestionAssistant::where('jeton', $jeton)->where('created_at', '>=', now()->subHour())
            ->update(['utile' => $utile]);
    }
}
