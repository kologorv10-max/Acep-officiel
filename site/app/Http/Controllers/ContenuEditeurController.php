<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\Produit;
use App\Support\VerificationPage;
use Illuminate\Database\Eloquent\Model;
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
            'langue' => ['required', Rule::in(['fr'])],
            'html' => ['present', 'nullable', 'string', 'max:2000000'],
            'css' => ['present', 'nullable', 'string', 'max:500000'],
            'projet' => ['required', 'json', 'max:6000000'],
            'publier' => ['boolean'],
        ]);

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
        }

        return response()->json([
            'avertissements' => $verification['avertissements'],
            'publie' => $requete->boolean('publier'),
            'message' => $requete->boolean('publier')
                ? $messagePublie
                : 'Brouillon enregistré. Il n\'est pas encore en ligne : cliquez sur « Publier » quand le texte est prêt.',
        ]);
    }
}
