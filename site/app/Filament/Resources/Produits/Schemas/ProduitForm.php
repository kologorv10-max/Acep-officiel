<?php

namespace App\Filament\Resources\Produits\Schemas;

use App\Models\ImageSite;
use App\Models\Produit;
use App\Support\Icones;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

/** Fiche produit : un onglet par partie de la page /produits/{slug}, dans l'ordre de la page. */
class ProduitForm
{
    public static function configure(Schema $schema): Schema
    {
        // Fiche dont le corps est écrit dans l'éditeur : les onglets du contenu de départ disparaissent
        $sansCorps = fn (?Produit $record) => blank($record?->getTranslation('contenu', 'fr', false));

        return $schema->components([
            Text::make(fn (?Produit $record) => $sansCorps($record)
                ? 'Remplissez l’en-tête et le contenu de départ : après « Créer », l’éditeur visuel s’ouvre sur le corps de la fiche, construit d’après ces champs, à compléter puis à publier.'
                : 'Le corps de la fiche (sous l’en-tête : pour qui, montants, pièces, questions…) se modifie avec l’éditeur visuel, bouton « Modifier la fiche avec l’éditeur ». Ici : l’en-tête, la photo, le simulateur, les menus et le référencement.')->columnSpanFull(),
            Tabs::make('Fiche')->persistTabInQueryString('onglet')->columnSpanFull()->tabs([
                Tab::make('En-tête')->schema([
                    Section::make()->columns(2)->schema([
                        TextInput::make('nom')->label('Nom du produit')->required()->maxLength(120),
                        TextInput::make('slug')->label('Adresse')->prefix('/produits/')->required()->maxLength(80)->alphaDash()
                            ->unique(Produit::class, 'slug', ignoreRecord: true)
                            ->helperText('Minuscules et tirets. À ne plus changer une fois la fiche publiée (liens, référencement).'),
                        Select::make('rubrique')->label('Rubrique')->required()->native(false)
                            ->options(array_map(fn ($r) => $r[0], Produit::RUBRIQUES))
                            ->helperText('Fil d’Ariane, sous-menu de l’en-tête, lien actif du menu.'),
                        self::icone('icone', 'Icône'),
                        TextInput::make('sous_titre')->label('Sous-titre')->required()->maxLength(120)
                            ->placeholder('Stock · Boutique · Fonds de roulement'),
                        TextInput::make('badge')->label('Pastille sur la photo')->required()->maxLength(60),
                        TextInput::make('montant_prefixe')->label('Montant : mot d’introduction')->maxLength(30)->placeholder('Dès, Jusqu’à, Taux'),
                        TextInput::make('montant')->label('Montant mis en avant')->maxLength(40)->placeholder('100 000 F')
                            ->helperText('Vide : pas d’encadré de montant.'),
                        Select::make('image_id')->label('Photo (médiathèque)')->searchable()
                            // Obligatoire sauf pour une fiche qui a encore son ancienne photo de public/images
                            ->required(fn (?Produit $record) => blank($record?->image))->options(fn () => ImageSite::options())
                            ->helperText('Photos de l’écran Médias.'),
                        TextInput::make('image_alt')->label('Description de la photo')->maxLength(160)
                            ->helperText('Lue par les lecteurs d’écran. Vide : description de la photo dans Médias.'),
                        Toggle::make('publie')->label('Publiée sur le site')->inline(false)->hiddenOn('create')
                            ->helperText('Décochée : la fiche répond « page introuvable » et sort des menus.'),
                    ]),
                ]),
                // Corps de départ d'une nouvelle fiche (ou d'une fiche pas encore passée dans l'éditeur) : ensuite, l'éditeur
                Tab::make('Pour qui, pour quoi')->visible($sansCorps)->schema([
                    self::bloc('pour_qui', 'Premier encadré', 'Pour qui ?'),
                    self::bloc('pour_quoi', 'Second encadré', 'Pour quoi ?'),
                ]),
                Tab::make('Chiffres et conditions')->visible($sansCorps)->schema([
                    Repeater::make('chiffres')->defaultItems(0)->label('Chiffres clés (bandeau vert)')->maxItems(3)->collapsible()->reorderable()
                        ->itemLabel(fn (array $state) => trim(($state['etiquette'] ?? '').' : '.($state['valeur'] ?? ''), ' :'))
                        ->addActionLabel('Ajouter un chiffre')->columns(3)
                        ->schema([
                            TextInput::make('etiquette')->label('Intitulé')->required()->maxLength(60),
                            Select::make('icone')->label('Icône')->required()->searchable()->options(self::iconesChiffres()),
                            TextInput::make('valeur')->label('Valeur')->required()->maxLength(40),
                            TextInput::make('unite')->label('Unité')->maxLength(20)->placeholder('mois, l’an'),
                            Select::make('style')->label('Couleur de la carte')->required()->native(false)->default('fonce')
                                ->options(['fonce' => 'Vert transparent', 'mint' => 'Turquoise']),
                            Toggle::make('texte')->label('Valeur en mots (taille réduite)')->inline(false),
                            TextInput::make('note')->label('Précision sous la valeur')->maxLength(200)->columnSpanFull()
                                ->helperText('Pour un lien : [texte du lien](/produits/credit-tpe).'),
                        ]),
                    Repeater::make('conditions')->defaultItems(0)->label('Conditions d’éligibilité')->maxItems(3)->collapsible()
                        ->itemLabel(fn (array $state) => $state['libelle'] ?? null)->addActionLabel('Ajouter une condition')->columns(2)
                        ->schema([self::icone('icone', 'Icône'), TextInput::make('libelle')->label('Condition')->required()->maxLength(60)]),
                    Toggle::make('pieces')->label('Afficher « Pièces à fournir »')->inline(false),
                ]),
                Tab::make('Simulateur et rappel')->schema([
                    Section::make()->columns(2)->schema([
                        Select::make('simulateur')->label('Simulateur')->native(false)->live()->placeholder('Aucun')
                            ->options(['credit' => 'Simulateur de crédit', 'epargne' => 'Simulateur d’épargne']),
                        TextInput::make('montant_simulation')->label('Montant de départ du simulateur')->suffix('F')
                            ->integer()->minValue(100000)->maxValue(100000000)->placeholder('1500000')
                            ->visible(fn (Get $get) => $get('simulateur') === 'credit'),
                        Select::make('produit_epargne')->label('Formule présélectionnée')->native(false)
                            ->options(Produit::PRODUITS_EPARGNE)->required(fn (Get $get) => $get('simulateur') === 'epargne')
                            ->visible(fn (Get $get) => $get('simulateur') === 'epargne'),
                        Select::make('activite')->label('Activité présélectionnée dans « Être rappelé »')->native(false)
                            ->options(Produit::ACTIVITES)->placeholder('Aucune'),
                    ]),
                ]),
                Tab::make('Questions')->visible($sansCorps)->schema([
                    Repeater::make('faq')->defaultItems(0)->label('Questions de la fiche')->collapsible()->reorderable()
                        ->itemLabel(fn (array $state) => $state['question'] ?? null)->addActionLabel('Ajouter une question')
                        ->schema([
                            Group::make()->columns(3)->schema([
                                TextInput::make('question')->label('Question')->required()->maxLength(200)->columnSpan(2),
                                self::icone('icone', 'Icône'),
                            ]),
                            Textarea::make('reponse')->label('Réponse')->required()->rows(3)->maxLength(1500),
                        ]),
                ]),
                Tab::make('Menus et référencement')->schema([
                    Section::make('Sous-menu de l’en-tête')->columns(2)->schema([
                        TextInput::make('nom_menu')->label('Nom court')->maxLength(60)->helperText('Vide : nom du produit.'),
                        TextInput::make('accroche_menu')->label('Ligne sous le nom')->maxLength(60)->placeholder('Dès 100 000 F'),
                    ]),
                    Section::make('Moteurs de recherche')->schema([
                        TextInput::make('titre_seo')->label('Titre de l’onglet')->maxLength(70)
                            ->helperText('Vide : « Nom du produit — ACEP Burkina ».'),
                        Textarea::make('description')->label('Description')->required()->rows(2)->maxLength(170)
                            ->helperText('Résumé affiché par Google sous le titre (160 caractères environ).'),
                    ]),
                ]),
            ]),
        ]);
    }

    private static function icone(string $nom, string $libelle): Select
    {
        return Select::make($nom)->label($libelle)->required()->searchable()->options(Icones::options());
    }

    /** Icônes des chiffres : jeu du site, plus la flèche tournée (« arrow-right|rotate-90 » = classe ajoutée à l'icône). */
    private static function iconesChiffres(): array
    {
        return ['arrow-right|rotate-90' => 'flèche vers le bas', 'arrow-right|-rotate-90' => 'flèche vers le haut'] + Icones::options();
    }

    /** Encadré « Pour qui ? » / « Pour quoi ? » : titre, icône du titre, pictogrammes. */
    private static function bloc(string $champ, string $legende, string $titre): Fieldset
    {
        return Fieldset::make($legende)->statePath($champ)->columns(2)->schema([
            TextInput::make('titre')->label('Titre')->required()->maxLength(60)->placeholder($titre),
            self::icone('icone', 'Icône du titre'),
            Repeater::make('elements')->label('Pictogrammes')->columnSpanFull()->grid(3)->minItems(1)->maxItems(6)
                ->reorderable()->addActionLabel('Ajouter un pictogramme')
                ->schema([self::icone('icone', 'Icône'), TextInput::make('libelle')->label('Libellé')->required()->maxLength(40)]),
        ]);
    }
}
