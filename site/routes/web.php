<?php

use Illuminate\Support\Facades\Route;

/*
 * Site public, d'après la maquette officielle v2 (pages importées par outils/importer-maquette.mjs, puis modifiées
 * dans les vues). Parties tirées de la base ou interactives : directives @bloc ; valeurs des Paramètres : @jeton.
 *
 * Pages reprenables dans l'éditeur visuel (App\Support\PagesRemplacables) : servies par l'éditeur une fois publiées, à
 * la même adresse (sinon le gabarit Blade).
 */
Route::middleware(App\Http\Middleware\ServirPageEditeur::class)->group(function () {
    Route::view('/', 'pages.accueil')->name('accueil');
    Route::view('/credit', 'pages.credit')->name('credit');
    Route::get('/produits/{slug}', [App\Http\Controllers\ProduitController::class, 'show'])->where('slug', '[a-z0-9-]+')->name('produits.show');
    Route::view('/epargne', 'pages.epargne')->name('epargne');
    Route::view('/services', 'pages.services')->name('services');
    Route::view('/qui-sommes-nous', 'pages.qui-sommes-nous')->name('qui-sommes-nous');
    Route::view('/agences', 'pages.agences')->name('agences');
    Route::view('/actualites', 'pages.actualites')->name('actualites');
    Route::get('/actualites/{slug}', [App\Http\Controllers\ArticleController::class, 'show'])->where('slug', '[a-z0-9-]+')->name('actualites.show');
    Route::view('/demande', 'pages.demande')->name('demande');

    // Pages absentes de la maquette, dessinées avec ses éléments
    Route::view('/faq', 'pages.faq')->name('faq');
    Route::view('/contact', 'pages.contact')->name('contact');
    Route::view('/documents', 'pages.documents')->name('documents');
    Route::get('/documents/{slug}/telecharger', [App\Http\Controllers\DocumentController::class, 'telecharger'])->where('slug', '[a-z0-9-]+')->name('documents.telecharger');
    Route::view('/recrutements', 'pages.recrutements')->name('recrutements');
    Route::get('/recrutements/{slug}', [App\Http\Controllers\OffreEmploiController::class, 'show'])->where('slug', '[a-z0-9-]+')->name('recrutements.show');
    Route::view('/mentions-legales', 'pages.mentions-legales')->name('mentions-legales');
    Route::view('/confidentialite', 'pages.confidentialite')->name('confidentialite');
});

// Éditeur visuel (back office) : enregistrement en JSON, aperçu du brouillon, envoi d'images vers la médiathèque
Route::middleware('auth')->group(function () {
    Route::post('/admin/pages/{pageSite}/contenu', [App\Http\Controllers\PageSiteController::class, 'enregistrer'])->name('pages-site.enregistrer');
    Route::get('/admin/apercu/pages/{pageSite}/{langue}', [App\Http\Controllers\PageSiteController::class, 'apercu'])->name('pages-site.apercu');
    Route::post('/admin/mediatheque/envoi', [App\Http\Controllers\ImageSiteController::class, 'envoyer'])->name('mediatheque.envoi');
    Route::get('/admin/blocs-dynamiques/apercu', [App\Http\Controllers\PageSiteController::class, 'apercuBloc'])->name('pages-site.apercu-bloc');
    Route::post('/admin/sections-modeles/enregistrer', [App\Http\Controllers\SectionModeleController::class, 'enregistrer'])->name('sections-modeles.enregistrer');
    // Actualités et fiches produits écrites dans l'éditeur (étape 4d)
    Route::post('/admin/actualites/{article:id}/contenu', [App\Http\Controllers\ContenuEditeurController::class, 'article'])->name('articles.enregistrer');
    Route::get('/admin/apercu/actualites/{article:id}/{langue}', [App\Http\Controllers\ArticleController::class, 'apercu'])->name('articles.apercu');
    Route::post('/admin/produits/{produit:id}/contenu', [App\Http\Controllers\ContenuEditeurController::class, 'produit'])->name('produits.enregistrer');
    Route::get('/admin/apercu/produits/{produit:id}/{langue}', [App\Http\Controllers\ProduitController::class, 'apercu'])->name('produits.apercu');
    // Fichiers privés des dossiers (pièces jointes, CV) : droit de consulter le dossier
    Route::get('/admin/fichiers/{media}', App\Http\Controllers\TelechargementPriveController::class)->name('fichiers.prives');
});

// Formulaires du site (étape 5) : dépôt d'un dossier numéroté, suivi par numéro et téléphone ; limités par adresse IP
Route::middleware('throttle:formulaires')->prefix('formulaires')->name('formulaires.')
    ->controller(App\Http\Controllers\FormulaireController::class)->group(function () {
        Route::post('/rappel', 'rappel')->name('rappel');
        Route::post('/credit', 'credit')->name('credit');
        Route::post('/compte', 'compte')->name('compte');
        Route::post('/contact', 'contact')->name('contact');
        Route::post('/signalement', 'signalement')->name('signalement');
        Route::post('/candidature', 'candidature')->name('candidature');
    });
Route::post('/formulaires/suivi', [App\Http\Controllers\FormulaireController::class, 'suivi'])->middleware('throttle:suivi')->name('formulaires.suivi');

// Pages construites avec l'éditeur visuel : /{slug}, déclarée en dernier (les pages du code passent avant)
Route::get('/{pageSite:slug}', [App\Http\Controllers\PageSiteController::class, 'show'])
    ->where('pageSite', App\Models\PageSite::MOTIF_SLUG)->name('pages-site.show');
