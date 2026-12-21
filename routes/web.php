<?php

use App\Http\Controllers\ArticleController;
use App\Http\Controllers\ContenuEditeurController;
use App\Http\Controllers\ImageSiteController;
use App\Http\Controllers\PageSiteController;
use App\Http\Controllers\ProduitController;
use App\Http\Controllers\ReferencementController;
use App\Http\Controllers\SanteController;
use App\Http\Controllers\SectionModeleController;
use App\Http\Controllers\TelechargementPriveController;
use Illuminate\Support\Facades\Route;

// Back office : éditeur visuel (enregistrement en JSON, aperçus, médiathèque), fichiers privés. En français, hors /en.
// « back-office » : compte actif, avec un rôle et la double authentification si elle est exigée (comme le panneau)
Route::middleware(['auth', 'auth.session', 'back-office'])->group(function () {
    Route::post('/admin/pages/{pageSite}/contenu', [PageSiteController::class, 'enregistrer'])->name('pages-site.enregistrer');
    Route::get('/admin/apercu/pages/{pageSite}/{langue}', [PageSiteController::class, 'apercu'])->name('pages-site.apercu');
    Route::post('/admin/mediatheque/envoi', [ImageSiteController::class, 'envoyer'])->name('mediatheque.envoi');
    Route::get('/admin/blocs-dynamiques/apercu', [PageSiteController::class, 'apercuBloc'])->name('pages-site.apercu-bloc');
    Route::post('/admin/blocs-dynamiques/texte', [PageSiteController::class, 'modifierTexteBloc'])->name('pages-site.texte-bloc');
    Route::post('/admin/sections-modeles/enregistrer', [SectionModeleController::class, 'enregistrer'])->name('sections-modeles.enregistrer');
    Route::post('/admin/sections-modeles/{section}/contenu', [SectionModeleController::class, 'contenu'])->name('sections-modeles.contenu');
    // Actualités et fiches produits écrites dans l'éditeur (étape 4d)
    Route::post('/admin/actualites/{article:id}/contenu', [ContenuEditeurController::class, 'article'])->name('articles.enregistrer');
    Route::get('/admin/apercu/actualites/{article:id}/{langue}', [ArticleController::class, 'apercu'])->name('articles.apercu');
    Route::post('/admin/produits/{produit:id}/contenu', [ContenuEditeurController::class, 'produit'])->name('produits.enregistrer');
    Route::get('/admin/apercu/produits/{produit:id}/{langue}', [ProduitController::class, 'apercu'])->name('produits.apercu');
    // Fichiers privés des dossiers (pièces jointes, CV) : droit de consulter le dossier
    Route::get('/admin/fichiers/{media}', TelechargementPriveController::class)->name('fichiers.prives');
});

// Surveillance (EX 4.13.1) : état du site pour une sonde de disponibilité externe, 200 « ok » ou 503, sans détail
Route::get('/sante', SanteController::class)->name('sante');

// Référencement : plan du site et robots, générés (hors langue)
Route::get('/sitemap.xml', [ReferencementController::class, 'planDuSite'])->name('plan-du-site');
Route::get('/robots.txt', [ReferencementController::class, 'robots'])->name('robots');

// Nouveau jeton de formulaire : page restée ouverte plus longtemps que la session (site.js renvoie alors le formulaire)
Route::get('/formulaires/jeton', fn () => response()->json(['jeton' => csrf_token()])->header('Cache-Control', 'no-store'))->middleware('throttle:60,1')->name('formulaires.jeton');

// Site public (routes/site.php) : en anglais sous /en (déclaré d'abord : /en ne doit pas être pris pour une page de
// l'éditeur, MOTIF_SLUG l'exclut déjà), puis en français à la racine
Route::prefix('en')->name('en.')->middleware(['langue:en', 'compter', 'images', 'saisie'])->group(base_path('routes/site.php'));
Route::middleware(['langue:fr', 'compter', 'images', 'saisie'])->group(base_path('routes/site.php'));
