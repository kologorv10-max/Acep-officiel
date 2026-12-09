<?php

namespace App\Http\Controllers;

use App\Models\Article;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Actualités : article /actualites/{slug}. La liste /actualites (filtre ?categorie=, pagination) est le bloc
 * « actualites-liste » (partials/blocs/actualites-liste), servi par la page Actualités, du code ou de l'éditeur.
 */
class ArticleController extends Controller
{
    /**
     * Données de la liste : [« à la une » ou null, paginateur, catégorie choisie ou null]. « À la une » (sans filtre) :
     * l'actualité marquée la plus récente, sinon la plus récente ; retirée de la grille sur toutes les pages, affichée
     * en grand seulement sur la première.
     *
     * @return array{0: ?Article, 1: \Illuminate\Pagination\LengthAwarePaginator, 2: ?string}
     */
    public static function donneesListe(Request $request): array
    {
        $categorie = $request->query('categorie');
        if (! is_string($categorie) || ! array_key_exists($categorie, Article::CATEGORIES)) {
            $categorie = null;
        }

        $une = $categorie === null
            ? (Article::visibles()->where('a_la_une', true)->first() ?? Article::visibles()->first())
            : null;

        $articles = Article::visibles()
            ->when($categorie, fn ($q) => $q->where('categorie', $categorie))
            ->when($une, fn ($q) => $q->whereKeyNot($une->id))
            ->paginate(Article::PAR_PAGE)
            ->withPath(url()->current())
            ->appends($categorie ? ['categorie' => $categorie] : []);

        if ($articles->currentPage() > 1) {
            $une = null;
        }

        return [$une, $articles, $categorie];
    }

    public function show(string $slug): View
    {
        $article = Article::where('slug', $slug)->firstOrFail();
        abort_unless($article->estVisible(), 404);

        $autres = Article::visibles()->whereKeyNot($article->id)->limit(3)->get();

        return view('actualites.article', compact('article', 'autres'));
    }
}
