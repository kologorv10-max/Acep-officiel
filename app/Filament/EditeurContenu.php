<?php

namespace App\Filament;

use App\Filament\Concerns\ReglagesDansEditeur;
use App\Filament\Resources\PagesSite\PageSiteResource;
use App\Filament\Resources\SectionsModeles\SectionModeleResource;
use App\Models\Article;
use App\Models\ImageSite;
use App\Models\Menu;
use App\Models\PageSite;
use App\Models\Produit;
use App\Models\SectionModele;
use App\Models\VersionContenu;
use App\Support\BlocsDynamiques;
use App\Support\CouleursSite;
use App\Support\Langues;
use App\Support\Pictogrammes;
use App\Support\TypographieSite;
use App\Support\VerificationPage;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Vite;
use Livewire\Attributes\Url;

/**
 * Éditeur visuel plein écran d'une actualité ou d'une fiche produit (étape 4d), comme l'éditeur des pages
 * (vue filament.pages-site.editeur, script resources/js/editeur-pages) : brouillon, « Publier », Historique des
 * versions, Aperçu. Chaque ressource en dérive (EditeurArticle, EditeurProduit) et précise les quelques différences.
 *
 * @property Article|Produit $record
 */
abstract class EditeurContenu extends Page
{
    use InteractsWithRecord, ReglagesDansEditeur;

    protected string $view = 'filament.pages-site.editeur';

    protected Width|string|null $maxContentWidth = 'full';

    /** Langue modifiée (?langue=en : version anglaise). */
    #[Url]
    public string $langue = 'fr';

    /** Nom affiché dans la barre (titre de l'actualité, nom de la fiche). */
    abstract protected function nom(): string;

    /** L'élément est-il visible sur le site ? */
    abstract protected function enLigne(): bool;

    /** Route JSON d'enregistrement et route d'aperçu du brouillon. */
    abstract protected function routesEditeur(): array;

    /** Réglages propres : familles de blocs (null = toutes), classe et styles du cadre, identifiant, libellés. */
    abstract protected function cadre(): array;

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
        abort_unless(static::getResource()::canEdit($this->record), 403);
        if ($this->record->trashed()) {
            Notification::make()->warning()->title('Cet élément est dans la corbeille')
                ->body('Restaurez-le (onglet Corbeille, « Restaurer ») pour pouvoir le modifier.')->send();
            $this->redirect(static::getResource()::getUrl('index', ['tab' => 'corbeille']));
        }
        $this->langue = array_key_exists($this->langue, PageSite::LANGUES) ? $this->langue : 'fr';
    }

    /** Corbeille comprise : mount() redirige au lieu d'une page introuvable. */
    protected function resolveRecord(int|string $key): Model
    {
        return static::getResource()::getEloquentQuery()->withTrashed()
            ->where($this->recordRouteKeyName(), $key)->firstOrFail();
    }

    protected function recordRouteKeyName(): string
    {
        return (new (static::getResource()::getModel()))->getRouteKeyName();
    }

    public function getTitle(): string|Htmlable
    {
        return $this->nom();
    }

    public function getBreadcrumbs(): array
    {
        return [static::getResource()::getUrl() => static::getResource()::getPluralModelLabel(), 'Éditeur'];
    }

    public function barreEditeur(): array
    {
        $element = $this->record;
        [$etat, $couleur] = match (true) {
            $element instanceof Article && $element->estProgrammee() => ['Programmée le '.$element->publie_le->locale('fr')->translatedFormat('j F à H:i'), 'turquoise'],
            ! $element->publie => ['Brouillon', 'gris'],
            // Autre langue sans contenu en ligne : la page y affiche le français
            $this->langue !== 'fr' && blank($element->getTranslation('contenu', $this->langue, false)) => ['Pas encore en anglais', 'gris'],
            $element->brouillonEnAttente($this->langue) => ['Modifications non publiées', 'orange'],
            default => [$element instanceof Article ? 'Publiée' : 'En ligne', 'vert'],
        };
        [, $apercu] = $this->routesEditeur();

        return [
            'titre' => $this->nom(),
            'etat' => $etat,
            'couleur' => $couleur,
            'retour' => static::getResource()::getUrl(),
            'retour_libelle' => $this->cadre()['retour'],
            'langue' => $this->langue,
            'langues' => collect(PageSite::LANGUES)->mapWithKeys(fn ($nom, $l) => [$l => static::getResource()::getUrl('editeur', ['record' => $element, 'langue' => $l])])->all(),
            'apercu' => route($apercu, [$element->id, $this->langue]),
            'reglages' => static::getResource()::getUrl('edit', ['record' => $element]),
            'reglages_action' => true,
            'reglages_libelle' => $this->cadre()['reglages'],
            'voir' => $this->enLigne() ? Langues::dans($this->langue, fn () => $element->url()) : null,
        ];
    }

    /** « Historique » : reprendre une version publiée dans le brouillon. */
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
                        ->options(fn () => $this->record->versions()->where('langue', $this->langue)->with('auteur')->get()
                            ->mapWithKeys(fn (VersionContenu $v) => [$v->id => $v->libelle()]))
                        ->placeholder('Aucune version gardée')
                        ->helperText('« Publiée » : version mise en ligne. « Brouillon enregistré » : point gardé à chaque clic sur « Enregistrer ».'),
                    Toggle::make('champs')->label('Reprendre aussi le titre et l’image de cette version')
                        ->helperText('Attention : le haut de la page (titre, accroche, image) change tout de suite sur le site, sans attendre « Publier ». Sans effet sur les versions d’avant le 21/12/2026, qui ne les gardaient pas.'),
                ])
                ->action(function (array $data) {
                    $version = $this->record->versions()->whereKey($data['version'])->firstOrFail();
                    $avecChamps = ($data['champs'] ?? false) && filled($version->champs);
                    $this->record->restaurer($version, $avecChamps);
                    Notification::make()->success()->title('Version reprise dans le brouillon')
                        ->body(($avecChamps ? 'Titre et image repris (visibles sur le site).' : 'Le titre et l’image n’ont pas changé.').' Vérifiez le texte, puis cliquez sur « Publier » pour le remettre en ligne.')->send();

                    return redirect(static::getResource()::getUrl('editeur', ['record' => $this->record, 'langue' => $this->langue]));
                }),
        ];
    }

    /** Données passées au script de l'éditeur (resources/js/editeur-pages/index.js). */
    public function configurationEditeur(): array
    {
        $element = $this->record;
        $projet = $element->projet($this->langue);
        $html = $projet ? null : $element->getTranslation('brouillon_html', $this->langue, false);
        [$enregistrement] = $this->routesEditeur();
        $cadre = $this->cadre();

        return [
            'langue' => $this->langue,
            'projet' => $projet,
            'html' => filled($html) ? $html : null,
            'identifiant' => $cadre['identifiant'],
            'classeCadre' => $cadre['classe'] ?? 'page-editeur',
            'stylesCadre' => $cadre['styles'] ?? '',
            'familles' => $cadre['familles'] ?? null,
            'styles' => [Vite::asset('resources/css/app.css')],
            'images' => ImageSite::bibliothequeEditeur($this->langue),
            'pictos' => Pictogrammes::pourEditeur(),
            'envoi' => auth()->user()->can('create', ImageSite::class) ? route('mediatheque.envoi') : null,
            'enregistrement' => route($enregistrement, $element->id),
            'jeton' => csrf_token(),
            'blocsDynamiques' => BlocsDynamiques::pourEditeur(),
            'apercuBloc' => route('pages-site.apercu-bloc'),
            'texteBloc' => route('pages-site.texte-bloc'),
            'sectionsModeles' => in_array('modeles', $cadre['familles'] ?? ['modeles'], true)
                ? SectionModele::latest()->get()->map(fn (SectionModele $s) => $s->pourEditeur())->all() : [],
            'enregistrementModele' => auth()->user()->can('create', SectionModele::class) ? route('sections-modeles.enregistrer') : null,
            // Section partagée sélectionnée : « Modifier la section partagée » ouvre son éditeur (__ID__ remplacé)
            'editeurSection' => SectionModeleResource::getUrl('editeur', ['record' => '__ID__']),
            // Couleurs du site : celles des Réglages dans le cadre, palette des réglages Couleur du texte / du fond
            'couleursSite' => CouleursSite::css(),
            'typographieSite' => TypographieSite::css(null, 'body'),
            'palette' => CouleursSite::PALETTE,
            'textesExemple' => VerificationPage::TEXTES_EXEMPLE,
            'descriptionsExemple' => VerificationPage::DESCRIPTION_EXEMPLE,
            'autoEnregistrement' => true,
            // Liens : liste des pages du site proposée dans le réglage Destination (chemin => nom)
            'pagesSite' => Menu::pagesProposees(),
            // Recherche rapide (Ctrl+E) : pages de l'éditeur à ouvrir
            'pagesEditeur' => PageSite::orderBy('slug')->limit(300)->get()
                ->map(fn (PageSite $p) => [(string) $p->titre, PageSiteResource::getUrl('editeur', ['record' => $p])])->all(),
            // En-tête de la page (titre, accroche, image…) affiché au-dessus du contenu, champs modifiables sur place (entete.js)
            'enTete' => $this->enTete(),
        ];
    }

    /** En-tête du gabarit de l'élément, en mode édition (data-champ, data-champ-image). */
    protected function enTete(): ?string
    {
        $element = $this->record;
        $avant = Langues::activer($this->langue);
        try {
            return match (true) {
                $element instanceof Produit => view('produits.en-tete', ['p' => $element->pourFiche(), 'edition' => true])->render(),
                $element instanceof Article => view('actualites.en-tete', ['article' => $element, 'edition' => true])->render(),
                default => null,
            };
        } finally {
            Langues::activer($avant);
        }
    }
}
