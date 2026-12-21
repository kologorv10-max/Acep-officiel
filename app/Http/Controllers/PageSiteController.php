<?php

namespace App\Http\Controllers;

use App\Models\PageSite;
use App\Support\BlocsDynamiques;
use App\Support\EditionBlocs;
use App\Support\Langues;
use App\Support\PagesRemplacables;
use App\Support\VerificationPage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Pages construites avec l'éditeur visuel (écran « Pages ») : version en ligne, aperçu du brouillon, enregistrement. */
class PageSiteController extends Controller
{
    public function show(PageSite $pageSite): View|RedirectResponse
    {
        // Page reprise du code : servie à son adresse d'origine (/accueil → /) par ServirPageEditeur
        if (PagesRemplacables::existe($pageSite->slug)) {
            return redirect(url(PagesRemplacables::chemin($pageSite->slug)), 301);
        }
        abort_unless($pageSite->estEnLigne() && filled($pageSite->getTranslation('html', 'fr', false)), 404);

        return $this->servir($pageSite);
    }

    /** Version en ligne d'une page (aussi appelée par ServirPageEditeur pour une page reprise). */
    public function servir(PageSite $pageSite): View
    {
        return $this->afficher($pageSite, 'html', 'css', Langues::langueDuContenu($pageSite, 'html'));
    }

    /** Aperçu du brouillon (comptes autorisés à modifier la page ; jamais indexé). */
    public function apercu(PageSite $pageSite, string $langue): View
    {
        abort_unless(auth()->user()?->can('update', $pageSite), 403);
        abort_unless(array_key_exists($langue, PageSite::LANGUES), 404);

        return $this->afficher($pageSite, 'brouillon_html', 'brouillon_css', $langue, apercu: true);
    }

    /**
     * Enregistrement depuis l'éditeur (brouillon, et mise en ligne si « publier »). Route JSON plutôt qu'appel
     * Livewire : un projet de page dépasse vite les limites de taille et de profondeur des données Livewire.
     */
    public function enregistrer(Request $requete, PageSite $pageSite): JsonResponse
    {
        abort_unless($requete->user()?->can('update', $pageSite), 403);
        $donnees = $requete->validate([
            'langue' => ['required', Rule::in(array_keys(PageSite::LANGUES))],
            'html' => ['present', 'nullable', 'string', 'max:2000000'],
            'css' => ['present', 'nullable', 'string', 'max:500000'],
            'projet' => ['required', 'json', 'max:6000000'],
            'publier' => ['boolean'],
            // Enregistrement automatique (chaque minute) : pas de point de brouillon dans l'historique
            'auto' => ['boolean'],
        ]);

        $pageSite->enregistrerBrouillon($donnees['langue'], (string) $donnees['html'], (string) $donnees['css'], json_decode($donnees['projet'], true));

        $verification = ['bloquants' => [], 'avertissements' => []];
        if ($requete->boolean('publier')) {
            $verification = VerificationPage::verifier((string) $pageSite->getTranslation('brouillon_html', $donnees['langue'], false));
            if ($verification['bloquants']) {
                return response()->json([
                    'publie' => false,
                    'message' => 'Page non publiée (le brouillon est enregistré). À corriger avant de publier :',
                    'problemes' => $verification['bloquants'],
                    'avertissements' => $verification['avertissements'],
                ], 422);
            }
            $pageSite->publier($donnees['langue'], $requete->user()->id);
            if ($donnees['langue'] !== 'fr' && blank($pageSite->getTranslation('titre', $donnees['langue'], false))) {
                $verification['avertissements'][] = 'Le titre de la page (onglet du navigateur, Google) n’est pas traduit : écrivez-le en anglais dans ⚙ Réglages.';
            }
        } elseif (! $requete->boolean('auto')) {
            $pageSite->garderPointBrouillon($donnees['langue'], $requete->user()->id);
        }

        return response()->json([
            'avertissements' => $verification['avertissements'],
            'publie' => $requete->boolean('publier'),
            'message' => $requete->boolean('publier')
                ? 'Page publiée : les modifications sont en ligne.'
                : 'Brouillon enregistré. Il n\'est pas encore en ligne : cliquez sur « Publier » quand la page est prête.',
        ]);
    }

    /** Aperçu d'un bloc relié aux données dans l'éditeur (HTML seul, sans gabarit). */
    public function apercuBloc(Request $requete): Response
    {
        abort_unless($requete->user()?->can('viewAny', PageSite::class), 403);
        $type = (string) $requete->query('type');
        abort_unless(array_key_exists($type, BlocsDynamiques::definitions()), 404);
        $options = array_map('strval', array_filter((array) $requete->query('options', []), 'is_scalar'));

        return response(EditionBlocs::apercuAvecSources($type, $options))->header('X-Robots-Tag', 'noindex');
    }

    /** Texte fixe d'un bloc modifié sur place dans l'éditeur (EditionBlocs ; comme Apparence › Textes du site). */
    public function modifierTexteBloc(Request $requete): JsonResponse
    {
        $donnees = $requete->validate(['cle' => ['required', 'string', 'max:600'], 'langue' => ['required', Rule::in(['fr', 'en'])], 'valeur' => ['required', 'string', 'max:500']]);
        EditionBlocs::modifierTexte($donnees['cle'], $donnees['langue'], $donnees['valeur']);

        return response()->json(['ok' => true]);
    }

    private function afficher(PageSite $page, string $champHtml, string $champCss, string $langue = 'fr', bool $apercu = false): View
    {
        return view('pages-site.show', [
            'page' => $page,
            'html' => (string) $page->getTranslation($champHtml, $langue, false),
            'css' => (string) $page->getTranslation($champCss, $langue, false),
            'apercu' => $apercu,
        ]);
    }
}
