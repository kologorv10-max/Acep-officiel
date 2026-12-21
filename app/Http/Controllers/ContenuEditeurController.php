<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\ImageSite;
use App\Models\PageSite;
use App\Models\Produit;
use App\Support\VerificationPage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Enregistrement depuis l'éditeur visuel d'une actualité ou d'une fiche produit (ContenuEditeur) : brouillon, et mise
 * en ligne si « publier » après vérification (images décrites, textes d'exemple remplacés, liens renseignés). Même
 * échange JSON que les pages (resources/js/editeur-pages/index.js).
 */
class ContenuEditeurController extends Controller
{
    public function article(Request $requete, Article $article): JsonResponse
    {
        return $this->enregistrer($requete, $article, 'Actualité publiée : elle est en ligne.');
    }

    public function produit(Request $requete, Produit $produit): JsonResponse
    {
        return $this->enregistrer($requete, $produit, 'Fiche publiée : les modifications sont en ligne.');
    }

    private function enregistrer(Request $requete, Article|Produit $element, string $messagePublie): JsonResponse
    {
        abort_unless($requete->user()?->can('update', $element), 403);
        abort_if($element->trashed(), 404);
        $donnees = $requete->validate([
            'langue' => ['required', Rule::in(array_keys(PageSite::LANGUES))],
            'html' => ['present', 'nullable', 'string', 'max:2000000'],
            'css' => ['present', 'nullable', 'string', 'max:500000'],
            'projet' => ['required', 'json', 'max:6000000'],
            'publier' => ['boolean'],
            // Enregistrement automatique (chaque minute) : pas de point de brouillon dans l'historique
            'auto' => ['boolean'],
            // En-tête modifié dans l'éditeur (entete.js) : champs de la fiche ou de l'actualité
            'champs' => ['sometimes', 'array'],
            'champs.*' => ['nullable', 'string', 'max:300'],
        ]);
        $this->enregistrerChamps($element, $donnees['langue'], $donnees['champs'] ?? []);

        $element->enregistrerBrouillon($donnees['langue'], (string) $donnees['html'], (string) $donnees['css'], json_decode($donnees['projet'], true));

        $verification = ['bloquants' => [], 'avertissements' => []];
        if ($requete->boolean('publier')) {
            $verification = VerificationPage::verifier((string) $element->getTranslation('brouillon_html', $donnees['langue'], false), titreDansGabarit: true);
            if ($verification['bloquants']) {
                return response()->json([
                    'publie' => false,
                    'message' => 'Non publié (le brouillon est enregistré, la version en ligne ne change pas). À corriger avant de publier :',
                    'problemes' => $verification['bloquants'],
                    'avertissements' => $verification['avertissements'],
                ], 422);
            }
            $element->publier($donnees['langue'], $requete->user()->id);
            $nom = $element instanceof Produit ? 'nom' : 'titre';
            if ($donnees['langue'] !== 'fr' && blank($element->getTranslation($nom, $donnees['langue'], false))) {
                $verification['avertissements'][] = 'Le '.$nom.' n’est pas traduit : la page anglaise l’affiche en français. Cliquez dessus en haut de la page pour l’écrire en anglais.';
            }
        } elseif (! $requete->boolean('auto')) {
            $element->garderPointBrouillon($donnees['langue'], $requete->user()->id);
        }

        return response()->json([
            'avertissements' => $verification['avertissements'],
            'publie' => $requete->boolean('publier'),
            'message' => $requete->boolean('publier')
                ? $messagePublie
                : 'Brouillon enregistré. Il n\'est pas encore en ligne : cliquez sur « Publier » quand le texte est prêt.',
        ]);
    }

    /** Champs de l'en-tête modifiables dans l'éditeur : textes (traduits) et image de la médiathèque. */
    public const CHAMPS = [
        Produit::class => ['nom', 'sous_titre', 'montant_prefixe', 'montant', 'badge'],
        Article::class => ['titre', 'chapo'],
    ];

    private function enregistrerChamps(Article|Produit $element, string $langue, array $champs): void
    {
        if (! $champs) {
            return;
        }
        foreach (self::CHAMPS[$element::class] as $nom) {
            if (! array_key_exists($nom, $champs)) {
                continue;
            }
            $valeur = trim(strip_tags((string) $champs[$nom]));
            if (in_array($nom, ['nom', 'titre'], true) && $valeur === '') {
                abort(422, $nom === 'nom' ? 'Le nom de la fiche ne peut pas être vide.' : 'Le titre de l’actualité ne peut pas être vide.');
            }
            $element->setTranslation($nom, $langue, $valeur);
        }
        if (array_key_exists('image', $champs) && filled($champs['image'])) {
            $image = ImageSite::find((int) $champs['image']);
            abort_unless($image, 422, 'Image introuvable dans la médiathèque.');
            if ((int) $element->image_id !== $image->id) {
                $element->image_id = $image->id;
                // Le texte alternatif saisi pour l'ancienne image ne convient plus : celui de la médiathèque prend le relais
                $element->replaceTranslations('image_alt', []);
            }
        }
        $element->save();
    }
}
