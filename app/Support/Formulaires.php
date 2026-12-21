<?php

namespace App\Support;

use App\Rules\Turnstile;

/**
 * Formulaires du site (étape 5) dans les gabarits : attributs d'envoi, protections, et retour sans JavaScript (numéro
 * de dossier ou erreurs du formulaire envoyé, retrouvé par son identifiant dans la page, champ caché « _formulaire »).
 */
class Formulaires
{
    /** Identifiant du formulaire => route d'envoi */
    public const ROUTES = [
        'cb-drawer' => 'formulaires.rappel',
        'cb-inline' => 'formulaires.rappel',
        'dca' => 'formulaires.credit',
        'doa' => 'formulaires.compte',
        'ct' => 'formulaires.contact',
        'rec' => 'formulaires.signalement',
        'cand' => 'formulaires.candidature',
    ];

    /** Encadrés « Être rappelé » des simulateurs : un identifiant par simulateur de la page (srs-a, srs-b…). */
    public const PREFIXE_RAPPEL_SIMULATION = 'srs-';

    /** Identifiant suivant d'un encadré « Être rappelé » de simulateur, dans l'ordre de la page (retour sans JavaScript). */
    public static function idRappelSimulation(): string
    {
        // Compteur propre à la requête (attributs de la requête : remis à zéro à chaque page)
        $n = (int) request()->attributes->get('acep_rappels_simulation', 0) + 1;
        request()->attributes->set('acep_rappels_simulation', $n);

        // Lettres seulement : l'identifiant revient dans le champ _formulaire (lettres et tirets, FormulairePublicRequest)
        return self::PREFIXE_RAPPEL_SIMULATION.chr(96 + min($n, 26));
    }

    /** Route d'envoi d'un formulaire d'après son identifiant. */
    public static function route(string $id): string
    {
        return str_starts_with($id, self::PREFIXE_RAPPEL_SIMULATION) ? 'formulaires.rappel-simulation' : self::ROUTES[$id];
    }

    /** method, action, enctype ; « hidden » une fois envoyé (encadré de confirmation affiché à sa place). */
    public static function attributs(string $id): string
    {
        return 'method="post" action="'.e(route(self::route($id))).'" enctype="multipart/form-data"'.(self::envoi($id) ? ' hidden' : '');
    }

    /** Dépôt réussi sans JavaScript : ['numero' => …, 'le' => …] pour ce formulaire, sinon null. */
    public static function envoi(string $id): ?array
    {
        $envoi = session('formulaire_envoye');

        return is_array($envoi) && ($envoi['formulaire'] ?? null) === $id ? $envoi : null;
    }

    /** Erreurs de validation de ce formulaire (retour sans JavaScript). */
    public static function erreurs(string $id): array
    {
        $erreurs = session('errors');
        if (! $erreurs || old('_formulaire') !== $id) {
            return [];
        }

        return $erreurs->getBag('default')->all();
    }

    /**
     * Page rendue après un refus sans JavaScript : la saisie revient dans le formulaire (sauf les fichiers, que le navigateur
     * ne permet pas de remettre), chaque champ en erreur porte son message et l'alerte les nomme.
     *
     * @param  array<string, mixed>  $saisie
     * @param  array<string, list<string>>  $erreurs
     */
    public static function restituer(string $html, string $id, array $saisie, array $erreurs): string
    {
        if (! preg_match('/^[a-z][a-z-]{0,30}$/', $id)) {
            return $html;
        }

        return preg_replace_callback('~<form\b[^>]*\bid="'.$id.'"[^>]*>.*?</form>~s', function (array $m) use ($saisie, $erreurs): string {
            $formulaire = $m[0];
            $attribut = fn (string $balise, string $nom) => preg_match('/\s'.$nom.'="([^"]*)"/', $balise, $a) ? html_entity_decode($a[1]) : null;
            $marque = function (string $nom, string $identifiant) use ($erreurs): array {
                $message = $erreurs[$nom][0] ?? null;

                return $message === null ? ['', ''] : [' aria-invalid="true" aria-describedby="'.e($identifiant).'-err"', '<p class="err-msg" id="'.e($identifiant).'-err">'.e($message).'</p>'];
            };

            $formulaire = preg_replace_callback('~<input\b[^>]*>|<select\b([^>]*)>(.*?)</select>|<textarea\b([^>]*)>.*?</textarea>~s', function (array $c) use ($saisie, $attribut, $marque): string {
                $balise = $c[0];
                $ouverture = substr($balise, 0, strpos($balise, '>') + 1);
                $nom = $attribut($ouverture, 'name');
                $type = $attribut($ouverture, 'type') ?? 'text';
                if (! $nom || $nom === 'site_web' || in_array($type, ['hidden', 'password'], true)) {
                    return $balise;
                }
                $valeur = is_scalar($saisie[$nom] ?? null) ? (string) $saisie[$nom] : null;
                [$attributs, $message] = $marque($nom, $attribut($ouverture, 'id') ?? $nom);

                if ($type === 'checkbox' || $type === 'radio') {
                    $coche = $valeur !== null && ($type === 'checkbox' || $valeur === $attribut($ouverture, 'value'));

                    return preg_replace(['/\schecked(="[^"]*")?(?=[\s>])/', '/\s*>$/'], ['', ($coche ? ' checked' : '').($type === 'checkbox' && $attributs ? ' aria-invalid="true"' : '').'>'], $balise);
                }
                if (str_starts_with($balise, '<select')) {
                    $options = $valeur === null ? $c[2] : preg_replace_callback('~<option\b[^>]*>~', fn (array $o) => preg_replace('/\sselected(="[^"]*")?(?=[\s>])/', '', $attribut($o[0], 'value') === $valeur ? '<option selected'.substr(preg_replace('/\sselected(="[^"]*")?(?=[\s>])/', '', $o[0]), 7) : $o[0], $attribut($o[0], 'value') === $valeur ? 0 : 1), $c[2]);

                    return '<select'.$c[1].$attributs.'>'.$options.'</select>'.$message;
                }
                if (str_starts_with($balise, '<textarea')) {
                    return '<textarea'.$c[3].$attributs.'>'.e((string) $valeur).'</textarea>'.$message;
                }
                $balise = $valeur === null || $type === 'file' ? $balise : preg_replace('/\svalue="[^"]*"/', '', $balise);

                return preg_replace_callback('/\s*>$/', fn () => ($valeur === null || $type === 'file' ? '' : ' value="'.e($valeur).'"').$attributs.'>', $balise).$message;
            }, $formulaire) ?? $formulaire;

            // Alerte : chaque message précédé du nom de son champ
            $lignes = collect($erreurs)->map(function (array $messages, string $nom) use ($formulaire): string {
                $libelle = preg_match('~<label\b[^>]*\bfor="[a-z-]+-'.preg_quote($nom, '~').'"[^>]*>(.*?)</label>~s', $formulaire, $l)
                    ? trim(preg_replace('/\s+/', ' ', str_replace('*', '', strip_tags(preg_replace('~<span class="text-muted.*?</span>~s', '', $l[1]))))) : '';

                return ($libelle !== '' && mb_strlen($libelle) < 80 ? $libelle.' : ' : '').e($messages[0]);
            })->unique()->implode(' ');

            return preg_replace_callback('~(<p data-form-alert)[^>]*?( role="alert"[^>]*>).*?</p>~s', fn (array $a) => $a[1].$a[2].e(__('Certains champs sont à corriger :')).' '.$lignes.'</p>', $formulaire) ?? $formulaire;
        }, $html, 1) ?? $html;
    }

    public static function turnstileActif(): bool
    {
        return filled(config('services.turnstile.site'));
    }

    public static function turnstileObligatoire(): bool
    {
        return Turnstile::active();
    }
}
