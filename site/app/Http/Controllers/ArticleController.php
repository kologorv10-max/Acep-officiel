<?php

namespace App\Http\Controllers;

use App\Models\Article;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Actualités : liste /actualites (filtre ?categorie=, pagination) et article /actualites/{slug}. */
class ArticleController extends Controller
{
    public function index(Request $request): View
    {
        $categorie = $request->query('categorie');
        if (! is_string($categorie) || ! array_key_exists($categorie, Article::CATEGORIES)) {
            $categorie = null;
        }

        // « À la une » (sans filtre) : l'actualité marquée la plus récente, sinon la plus récente. Elle est retirée de
        // la grille sur toutes les pages, et affichée en grand seulement sur la première.
        $une = $categorie === null
            ? (Article::visibles()->where('a_la_une', true)->first() ?? Article::visibles()->first())
            : null;

        $articles = Article::visibles()
            ->when($categorie, fn ($q) => $q->where('categorie', $categorie))
            ->when($une, fn ($q) => $q->whereKeyNot($une->id))
            ->paginate(Article::PAR_PAGE)
            ->withQueryString();

        if ($articles->currentPage() > 1) {
            $une = null;
        }

        return view('pages.actualites', compact('articles', 'une', 'categorie'));
    }

    public function show(string $slug): View
    {
        $article = Article::where('slug', $slug)->firstOrFail();
        abort_unless($article->estVisible(), 404);

        $autres = Article::visibles()->whereKeyNot($article->id)->limit(3)->get();

        return view('actualites.article', compact('article', 'autres'));
    }
}
