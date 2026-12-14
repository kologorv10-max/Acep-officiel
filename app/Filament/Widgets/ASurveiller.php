<?php

namespace App\Filament\Widgets;

use App\Enums\StatutCandidature;
use App\Enums\StatutDemande;
use App\Filament\Pages\Supervision;
use App\Filament\Resources\Articles\ArticleResource;
use App\Filament\Resources\Candidatures\CandidatureResource;
use App\Filament\Resources\Demandes\DemandeResource;
use App\Filament\Resources\QuestionsAssistant\QuestionAssistantResource;
use App\Filament\Resources\OffresEmploi\OffreEmploiResource;
use App\Filament\Resources\PagesSite\PageSiteResource;
use App\Models\Article;
use App\Models\Candidature;
use App\Models\Demande;
use App\Models\QuestionAssistant;
use App\Models\OffreEmploi;
use App\Models\PageSite;
use App\Support\SyntheseBackOffice as S;
use Filament\Widgets\Widget;

/**
 * « À surveiller » : ce qui demande une action (selon les droits), chaque ligne menant à l'écran concerné — demandes
 * en attente depuis plus de 2 jours, candidatures à étudier, offres qui ferment bientôt, pages modifiées non publiées,
 * actualités trop anciennes, contrôles de la surveillance du site en échec. « Tout est à jour » sinon.
 */
class ASurveiller extends Widget
{
    protected string $view = 'filament.widgets.a-surveiller';

    protected int|string|array $columnSpan = ['default' => 'full', 'xl' => 4];

    protected static ?int $sort = 6;

    protected static bool $isDiscovered = false;

    protected static bool $isLazy = false;

    public static function canView(): bool
    {
        $u = auth()->user();

        return $u && (Supervision::canAccess() || collect([Demande::class, QuestionAssistant::class, Candidature::class, OffreEmploi::class, PageSite::class, Article::class])
            ->contains(fn ($modele) => $u->can('viewAny', $modele)));
    }

    protected function getViewData(): array
    {
        $u = auth()->user();
        $alertes = [];
        $s = fn (int $n, string $mot) => $n.' '.$mot.($n > 1 ? 's' : '');

        // Surveillance du site : contrôles en échec (ou plus lancés depuis une heure, en production)
        if (Supervision::canAccess() && ($probleme = S::problemeSurveillance())) {
            $alertes[] = ['forte' => true, 'icone' => 'heroicon-o-heart',
                'texte' => 'Surveillance du site : <strong>'.e($probleme).'</strong>',
                'url' => Supervision::getUrl()];
        }

        if ($u->can('viewAny', Demande::class) && ($n = S::demandesEnRetard())) {
            $alertes[] = ['forte' => true, 'icone' => 'heroicon-o-clock',
                'texte' => '<strong>'.e($s($n, 'demande')).'</strong> en attente depuis plus de '.S::joursRetard().' jours',
                'url' => DemandeResource::getUrl('index', ['tableFilters' => ['statut' => ['values' => [StatutDemande::Recue->value]]]])];
        }
        if ($u->can('viewAny', Candidature::class) && ($n = S::candidaturesAEtudier())) {
            $alertes[] = ['forte' => false, 'icone' => 'heroicon-o-identification',
                'texte' => '<strong>'.e($s($n, 'candidature')).'</strong> à étudier',
                'url' => CandidatureResource::getUrl('index', ['tableFilters' => ['statut' => ['values' => [StatutCandidature::Recue->value]]]])];
        }
        if ($u->can('viewAny', QuestionAssistant::class) && ($n = S::questionsAssistantAVoir())) {
            $alertes[] = ['forte' => false, 'icone' => 'heroicon-o-chat-bubble-left-right',
                'texte' => '<strong>'.e($s($n, 'question')).'</strong> posée'.($n > 1 ? 's' : '').' à l’assistant sans réponse satisfaisante',
                'url' => QuestionAssistantResource::getUrl('index')];
        }
        if ($u->can('viewAny', OffreEmploi::class)) {
            foreach (S::offresQuiFerment()->take(2) as $offre) {
                $jours = (int) today()->diffInDays($offre->date_limite);
                $alertes[] = ['forte' => $jours <= 2, 'icone' => 'heroicon-o-briefcase',
                    'texte' => 'L’offre <strong>« '.e($offre->titre).' »</strong> ferme '.($jours === 0 ? 'aujourd’hui' : ($jours === 1 ? 'demain' : 'dans '.$jours.' jours')),
                    'url' => OffreEmploiResource::getUrl('edit', ['record' => $offre])];
            }
        }
        if ($u->can('viewAny', PageSite::class)) {
            $pages = S::pagesNonPubliees();
            foreach ($pages->take(2) as $page) {
                $alertes[] = ['forte' => false, 'icone' => 'heroicon-o-pencil-square',
                    'texte' => 'Page <strong>« '.e($page->titre).' »</strong> : modifications non publiées',
                    'url' => PageSiteResource::getUrl('editeur', ['record' => $page])];
            }
            if ($pages->count() > 2) {
                $alertes[] = ['forte' => false, 'icone' => 'heroicon-o-rectangle-stack',
                    'texte' => 'Et <strong>'.($pages->count() - 2).'</strong> autre'.($pages->count() > 3 ? 's' : '').' page'.($pages->count() > 3 ? 's' : '').' à publier',
                    'url' => PageSiteResource::getUrl('index')];
            }
        }
        if ($u->can('viewAny', Article::class)) {
            $derniere = S::derniereActualite();
            $jours = $derniere?->publie_le ? (int) $derniere->publie_le->diffInDays(now()) : null;
            if ($jours === null || $jours > S::JOURS_ACTUALITE) {
                $alertes[] = ['forte' => false, 'icone' => 'heroicon-o-newspaper',
                    'texte' => $jours === null ? 'Aucune actualité en ligne : <strong>publiez-en une</strong>'
                        : 'Dernière actualité publiée le <strong>'.e($derniere->publie_le->locale('fr')->translatedFormat('j F Y')).'</strong> : pensez à en publier une',
                    'url' => $u->can('create', Article::class) ? ArticleResource::getUrl('create') : ArticleResource::getUrl('index')];
            }
        }

        return ['alertes' => $alertes];
    }
}
