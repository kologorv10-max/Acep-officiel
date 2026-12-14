<?php

use Illuminate\Support\Facades\Route;

/*
 * Site public, enregistré deux fois par routes/web.php (étape 6c) : en français à la racine (noms « accueil »…) et en
 * anglais sous /en (noms « en.accueil »…), avec le middleware « langue ». Toujours écrire les liens avec url('/x') ou
 * route('nom français') : en anglais, App\Support\Langues::formaterChemin() ajoute /en.
 *
 * Pages d'après la maquette officielle v2 (importées par outils/importer-maquette.mjs, puis modifiées dans les vues).
 * Parties tirées de la base ou interactives : directives @bloc ; valeurs des Paramètres : @jeton. Pages reprenables dans
 * l'éditeur visuel (App\Support\PagesRemplacables) : servies par l'éditeur une fois publiées, à la même adresse.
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
    Route::view('/conditions-tarifaires', 'pages.conditions-tarifaires')->name('conditions-tarifaires');
    Route::view('/mentions-legales', 'pages.mentions-legales')->name('mentions-legales');
    Route::view('/confidentialite', 'pages.confidentialite')->name('confidentialite');
});

// Formulaires du site (étape 5) : dépôt d'un dossier numéroté, suivi par numéro et téléphone ; limités par adresse IP.
// Dans les deux langues : messages de validation et réponses dans la langue du visiteur.
Route::middleware('throttle:formulaires')->prefix('formulaires')->name('formulaires.')
    ->controller(App\Http\Controllers\FormulaireController::class)->group(function () {
        Route::post('/rappel', 'rappel')->name('rappel');
        Route::post('/rappel-simulation', 'rappelSimulation')->name('rappel-simulation');
        Route::post('/credit', 'credit')->name('credit');
        Route::post('/compte', 'compte')->name('compte');
        Route::post('/contact', 'contact')->name('contact');
        Route::post('/signalement', 'signalement')->name('signalement');
        Route::post('/candidature', 'candidature')->name('candidature');
    });
Route::post('/formulaires/suivi', [App\Http\Controllers\FormulaireController::class, 'suivi'])->middleware('throttle:suivi')->name('formulaires.suivi');

// Assistant du site (14/12/2026) : réponses tirées de la FAQ, questions enregistrées sans donnée personnelle
Route::middleware('throttle:assistant')->prefix('assistant')->name('assistant.')
    ->controller(App\Http\Controllers\AssistantController::class)->group(function () {
        Route::post('/question', 'question')->name('question');
        Route::post('/avis', 'avis')->name('avis');
    });

// Pages construites avec l'éditeur visuel : /{slug}, déclarée en dernier (les pages du code passent avant)
Route::get('/{pageSite:slug}', [App\Http\Controllers\PageSiteController::class, 'show'])
    ->where('pageSite', App\Models\PageSite::MOTIF_SLUG)->name('pages-site.show');
