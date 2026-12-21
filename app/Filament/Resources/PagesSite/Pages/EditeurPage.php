<?php

namespace App\Filament\Resources\PagesSite\Pages;

use App\Filament\Concerns\ReglagesDansEditeur;
use App\Filament\Resources\PagesSite\PageSiteResource;
use App\Filament\Resources\SectionsModeles\SectionModeleResource;
use App\Models\ImageSite;
use App\Models\Menu;
use App\Models\PageSite;
use App\Models\PageSiteVersion;
use App\Models\SectionModele;
use App\Support\BlocsDynamiques;
use App\Support\CouleursSite;
use App\Support\Langues;
use App\Support\Pictogrammes;
use App\Support\TypographieSite;
use App\Support\VerificationPage;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Vite;
use Livewire\Attributes\Url;

/**
 * Éditeur visuel GrapesJS en plein écran, comme Elementor : barre du haut, panneau à onglets (Blocs, Réglages,
 * Calques) à gauche, page au centre. Enregistrement par la route JSON pages-site.enregistrer (brouillon ou
 * publication), contenu nettoyé côté serveur. Une langue à la fois (le français seul jusqu'à l'étape 6).
 */
class EditeurPage extends Page
{
    use InteractsWithRecord, ReglagesDansEditeur;

    protected static string $resource = PageSiteResource::class;

    protected string $view = 'filament.pages-site.editeur';

    protected Width|string|null $maxContentWidth = 'full';

    #[Url]
    public string $langue = 'fr';

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
        abort_unless(PageSiteResource::canEdit($this->record), 403);
        // Page à la corbeille : l'adresse d'enregistrement l'ignore, elle ne pourrait pas être enregistrée
        if ($this->record->trashed()) {
            Notification::make()->warning()->title('Cette page est dans la corbeille')
                ->body('Restaurez-la (onglet Corbeille, « Restaurer ») pour pouvoir la modifier.')->send();
            $this->redirect(PageSiteResource::getUrl('index', ['tab' => 'corbeille']));

            return;
        }
        $this->langue = array_key_exists($this->langue, PageSite::LANGUES) ? $this->langue : 'fr';
    }

    public function getTitle(): string|Htmlable
    {
        return (string) $this->record->getTranslation('titre', $this->langue);
    }

    public function getBreadcrumbs(): array
    {
        return [PageSiteResource::getUrl() => 'Pages', 'Éditeur'];
    }

    /** Barre du haut (vue filament.pages-site.editeur) : retour, nom, état, appareils, Historique, Aperçu, Réglages, Enregistrer, Publier. */
    public function barreEditeur(): array
    {
        /** @var PageSite $page */
        $page = $this->record;
        [$etat, $couleur] = match (true) {
            $page->estProgrammee() => [$page->etat(), 'turquoise'],
            ! $page->publie => ['Brouillon', 'gris'],
            blank($page->getTranslation('html', $this->langue, false)) => [$this->langue === 'fr' ? 'Brouillon' : 'Pas encore en anglais', 'gris'],
            $page->brouillonEnAttente($this->langue) => ['Modifications non publiées', 'orange'],
            default => ['Publiée', 'vert'],
        };

        return [
            'titre' => $page->titre,
            'etat' => $etat,
            'couleur' => $couleur,
            'retour' => PageSiteResource::getUrl(),
            'langue' => $this->langue,
            'langues' => count(PageSite::LANGUES) > 1
                ? collect(PageSite::LANGUES)->mapWithKeys(fn ($nom, $l) => [$l => PageSiteResource::getUrl('editeur', ['record' => $page, 'langue' => $l])])->all()
                : [],
            'apercu' => route('pages-site.apercu', [$page, $this->langue]),
            'reglages' => PageSiteResource::getUrl('edit', ['record' => $page]),
            'reglages_action' => true,
            'voir' => $page->estEnLigne() ? Langues::dans($this->langue, fn () => $page->url()) : null,
        ];
    }

    /** « Historique » de la barre (mountAction) : reprendre une version publiée dans le brouillon. */
    protected function getHeaderActions(): array
    {
        return [
            // ⚙ de la barre : réglages (titre, adresse, description…) dans une fenêtre, sans quitter l'éditeur
            $this->actionReglages(),
            Action::make('versions')->label('Historique')->icon(Heroicon::OutlinedClock)->color('gray')
                ->modalHeading('Historique : revenir à une version')
                ->modalDescription('La version choisie remplace le brouillon. Rien ne change en ligne tant que vous ne cliquez pas sur « Publier ».')
                ->modalSubmitActionLabel('Reprendre cette version')
                ->schema([
                    Select::make('version')->label('Version')->required()
                        ->options(fn () => $this->record->versions()->where('langue', $this->langue)->with('auteur')->latest('id')->get()
                            ->mapWithKeys(fn (PageSiteVersion $v) => [$v->id => $v->libelle()]))
                        ->placeholder('Aucune version gardée')
                        ->helperText('« Publiée » : version mise en ligne. « Brouillon enregistré » : point gardé à chaque clic sur « Enregistrer ».'),
                ])
                ->action(function (array $data) {
                    $version = $this->record->versions()->whereKey($data['version'])->firstOrFail();
                    $this->record->restaurer($version);
                    Notification::make()->success()->title('Version reprise dans le brouillon')
                        ->body('Vérifiez-la, puis cliquez sur « Publier » pour la remettre en ligne.')->send();

                    return redirect(PageSiteResource::getUrl('editeur', ['record' => $this->record, 'langue' => $this->langue]));
                }),
        ];
    }

    /** Données passées au script de l'éditeur (resources/js/editeur-pages/index.js). */
    public function configurationEditeur(): array
    {
        /** @var PageSite $page */
        $page = $this->record;
        $projet = $page->projet($this->langue);
        $html = $projet ? null : $page->getTranslation('brouillon_html', $this->langue, false);

        return [
            'langue' => $this->langue,
            'projet' => $projet,
            'html' => filled($html) ? $html : null,
            'identifiant' => $page->identifiantHtml(),
            'styles' => [Vite::asset('resources/css/app.css')],
            'images' => ImageSite::bibliothequeEditeur($this->langue),
            'pictos' => Pictogrammes::pourEditeur(),
            'envoi' => auth()->user()->can('create', ImageSite::class) ? route('mediatheque.envoi') : null,
            'enregistrement' => route('pages-site.enregistrer', $page),
            'jeton' => csrf_token(),
            // Blocs reliés aux données (App\Support\BlocsDynamiques) : définitions et aperçu demandé au serveur
            'blocsDynamiques' => BlocsDynamiques::pourEditeur(),
            'apercuBloc' => route('pages-site.apercu-bloc'),
            'texteBloc' => route('pages-site.texte-bloc'),
            // Sections modèles : blocs « Mes sections modèles », icône signet des sections
            'sectionsModeles' => SectionModele::latest()->get()->map(fn (SectionModele $s) => $s->pourEditeur())->all(),
            'enregistrementModele' => auth()->user()->can('create', SectionModele::class) ? route('sections-modeles.enregistrer') : null,
            // Section partagée sélectionnée : « Modifier la section partagée » ouvre son éditeur (__ID__ remplacé)
            'editeurSection' => SectionModeleResource::getUrl('editeur', ['record' => '__ID__']),
            // Couleurs du site : celles des Réglages dans le cadre, palette des réglages Couleur du texte / du fond
            'couleursSite' => CouleursSite::css(),
            'typographieSite' => TypographieSite::css(null, 'body'),
            'palette' => CouleursSite::PALETTE,
            'textesExemple' => VerificationPage::TEXTES_EXEMPLE,
            'descriptionsExemple' => VerificationPage::DESCRIPTION_EXEMPLE,
            // Brouillon enregistré chaque minute s'il a changé (jamais publié automatiquement)
            'autoEnregistrement' => true,
            // Liens : liste des pages du site proposée dans le réglage Destination (chemin => nom)
            'pagesSite' => Menu::pagesProposees(),
            // Recherche rapide (Ctrl+E) : pages de l'éditeur à ouvrir
            'pagesEditeur' => PageSite::orderBy('slug')->limit(300)->get()
                ->map(fn (PageSite $p) => [(string) $p->titre, PageSiteResource::getUrl('editeur', ['record' => $p])])->all(),
            // Page entière : fenêtre Modèles avec l'onglet Pages, bouton « + » entre les sections
            'pageEntiere' => true,
        ];
    }
}
