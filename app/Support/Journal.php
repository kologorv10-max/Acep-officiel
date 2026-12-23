<?php

namespace App\Support;

use App\Models\TexteSite;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Support\Str;
use Spatie\Activitylog\Models\Activity;

/**
 * Lecture du journal des opérations (écran Administration › Journal des opérations) :
 * libellés lisibles des actions, des éléments et des champs, détail des changements.
 * Le journal est écrit par spatie/laravel-activitylog (LogsActivity sur les modèles, activity() ailleurs).
 */
class Journal
{
    public const ACTIONS = [
        'created' => 'Création',
        'updated' => 'Modification',
        'deleted' => 'Suppression',
        'roles' => 'Rôles modifiés',
        'lien_mot_de_passe' => 'Lien de mot de passe envoyé',
        'double_authentification' => 'Double authentification réinitialisée',
        'parametres' => 'Paramètres modifiés',
        'export' => 'Export de données personnelles',
        'effacement' => 'Effacement de données personnelles',
    ];

    public const JOURNAUX = [
        'default' => 'Contenus et dossiers',
        'comptes' => 'Comptes du back office',
        'parametres' => 'Paramètres du site',
        'donnees-personnelles' => 'Données personnelles',
    ];

    /** Noms lisibles des champs courants (les autres : nom de la colonne, « _ » remplacé par une espace). */
    public const CHAMPS = [
        'name' => 'Nom', 'nom' => 'Nom', 'email' => 'E-mail', 'actif' => 'Actif', 'roles' => 'Rôles',
        'titre' => 'Titre', 'statut' => 'Statut', 'publie' => 'Publié', 'publie_le' => 'Date de publication',
        'contenu' => 'Contenu', 'resume' => 'Résumé', 'accroche' => 'Accroche', 'telephone' => 'Téléphone', 'image_id' => 'Photo', 'delai_retard_jours' => 'Délai avant retard (jours)',
        'adresse' => 'Adresse', 'responsable_id' => 'Responsable', 'note_interne' => 'Note interne',
        'date_limite' => 'Date limite', 'cloturee' => 'Clôturée', 'reponse' => 'Réponse', 'theme' => 'Thème',
        'taux_affiche' => 'Taux affiché', 'taux_annuel' => 'Taux annuel', 'taux_officiel' => 'Taux officiel',
        'parametres' => 'Paramètres', 'date_effet' => 'Date d\'effet', 'officielle' => 'Officielle',
        'liste' => 'Liste exportée', 'dossiers' => 'Nombre de dossiers',
        'source' => 'Ancienne adresse', 'destination' => 'Nouvelle adresse',
    ];

    /** Types d'éléments modifiés ailleurs que dans un écran de ressource (pages Filament, éditeur). */
    private const TYPES_HORS_ECRAN = [
        TexteSite::class => 'Texte du site',
    ];

    /** Champs à ne jamais afficher, même s'ils figuraient dans une entrée ancienne. */
    private const MASQUES = ['password', 'remember_token', 'turnstile_secret_key', 'app_authentication_secret', 'app_authentication_recovery_codes'];

    public static function action(Activity $a): string
    {
        return self::ACTIONS[$a->event] ?? ($a->event ? Str::ucfirst($a->event) : $a->description);
    }

    /** Libellé d'un type d'élément, d'après les écrans du back office (« réclamation », « fiche produit »…). */
    public static function type(?string $classe): string
    {
        if (! $classe) {
            return '—';
        }
        static $libelles = null;
        $libelles ??= collect(Filament::getPanel('admin')->getResources())
            ->mapWithKeys(fn (string $r) => [$r::getModel() => Str::ucfirst($r::getModelLabel())])
            ->all();

        return $libelles[$classe] ?? self::TYPES_HORS_ECRAN[$classe] ?? class_basename($classe);
    }

    /** Nom lisible de l'élément concerné, ou « n° … (supprimé) » s'il n'existe plus. */
    public static function element(Activity $a): string
    {
        if (! $a->subject_type) {
            // Opérations sans élément (paramètres, export de données personnelles) : leur domaine
            return self::JOURNAUX[$a->log_name] ?? '—';
        }
        $sujet = $a->subject;
        if (! $sujet) {
            // Élément supprimé : son nom, s'il figure dans l'entrée (les comptes le gardent à la suppression)
            $traces = array_merge((array) ($a->properties['old'] ?? []), (array) ($a->properties['attributes'] ?? []));
            $nom = $traces['name'] ?? $traces['nom'] ?? $traces['titre'] ?? null;

            return filled($nom) ? Str::limit(self::texte($nom), 70).' (supprimé)' : "n° {$a->subject_id} (supprimé)";
        }
        // Colonnes réelles seulement : getAttribute() appellerait sinon une méthode du même nom
        // (PageAccueil::titre($chemin) → ArgumentCountError, constaté le 23/10/2026)
        $colonnes = $sujet->getAttributes();
        foreach (['numero', 'nom', 'titre', 'name', 'question', 'intitule', 'source', 'email'] as $champ) {
            if (! array_key_exists($champ, $colonnes)) {
                continue;
            }
            $valeur = $sujet->getAttribute($champ);
            if (filled($valeur)) {
                return Str::limit(self::texte($valeur), 70);
            }
        }

        return "n° {$a->subject_id}";
    }

    public static function auteur(Activity $a): string
    {
        return $a->causer?->name ?? ($a->causer_id ? "Compte n° {$a->causer_id} (supprimé)" : 'Site public ou tâche automatique');
    }

    /**
     * Changements de l'entrée : [['champ' => …, 'avant' => …, 'apres' => …], …].
     * Sans « old » (création), seule la colonne « après » est remplie.
     */
    public static function changements(Activity $a): array
    {
        $apres = (array) ($a->properties['attributes'] ?? []);
        $avant = (array) ($a->properties['old'] ?? []);
        $champs = array_unique([...array_keys($avant), ...array_keys($apres)]);

        $lignes = [];
        foreach ($champs as $champ) {
            if (in_array($champ, self::MASQUES, true)) {
                continue;
            }
            $lignes[] = [
                'champ' => self::CHAMPS[$champ] ?? Str::ucfirst(str_replace('_', ' ', $champ)),
                'avant' => array_key_exists($champ, $avant) ? self::texte(self::valeur($champ, $avant[$champ])) : null,
                'apres' => array_key_exists($champ, $apres) ? self::texte(self::valeur($champ, $apres[$champ])) : null,
            ];
        }

        // Entrées sans attributs (export, effacement…) : propriétés libres
        if (! $lignes) {
            foreach ((array) $a->properties->toArray() as $cle => $valeur) {
                $lignes[] = ['champ' => Str::ucfirst(str_replace('_', ' ', $cle)), 'avant' => null, 'apres' => self::texte($valeur)];
            }
        }

        return $lignes;
    }

    /** Valeurs codées rendues lisibles : rôles, responsable (identifiant de compte). */
    private static function valeur(string $champ, mixed $valeur): mixed
    {
        return match (true) {
            $champ === 'roles' && is_array($valeur) => Roles::libelles($valeur),
            $champ === 'responsable_id' && is_numeric($valeur) => User::find($valeur)?->name ?? "compte n° {$valeur}",
            default => $valeur,
        };
    }

    /** Valeur affichable : traductions « fr / en », booléens, HTML réduit à son texte, longueur limitée. */
    public static function texte(mixed $valeur): string
    {
        if (is_bool($valeur)) {
            return $valeur ? 'oui' : 'non';
        }
        if ($valeur === null || $valeur === '' || $valeur === []) {
            return '(vide)';
        }
        if (is_array($valeur)) {
            if (array_intersect_key($valeur, Langues::LANGUES) && ! array_diff_key($valeur, Langues::LANGUES)) {
                return collect($valeur)->filter(fn ($v) => filled($v))->map(fn ($v, $langue) => strtoupper($langue).' : '.self::texte($v))->join(' · ') ?: '(vide)';
            }
            if (array_is_list($valeur)) {
                return implode(', ', array_map(fn ($v) => is_scalar($v) ? (string) $v : json_encode($v, JSON_UNESCAPED_UNICODE), $valeur));
            }

            return Str::limit(json_encode($valeur, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 300);
        }

        $texte = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags((string) $valeur))));

        return Str::limit($texte, 300);
    }
}
