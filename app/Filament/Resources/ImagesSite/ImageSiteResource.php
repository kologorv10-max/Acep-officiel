<?php

namespace App\Filament\Resources\ImagesSite;

use App\Filament\Concerns\LibellesFrancais;
use App\Filament\Resources\ImagesSite\Pages\CreateImageSite;
use App\Filament\Resources\ImagesSite\Pages\EditImageSite;
use App\Filament\Resources\ImagesSite\Pages\ListImagesSite;
use App\Filament\SuppressionProtegee;
use App\Models\ImageSite;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\Layout\Stack;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\HtmlString;
use UnitEnum;

/**
 * Médiathèque (« Médias » de WordPress) : images proposées dans l'éditeur visuel. Images déposées (versions WebP) et
 * photos d'origine du site (public/images, sans copie). Grille d'images ; un clic ouvre la fiche (texte alternatif,
 * pages qui l'utilisent, suppression).
 */
class ImageSiteResource extends Resource
{
    use LibellesFrancais;

    protected static ?string $model = ImageSite::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPhoto;

    protected static string|UnitEnum|null $navigationGroup = 'Site web';

    protected static ?int $navigationSort = 50;

    protected static ?string $navigationLabel = 'Médias';

    protected static ?string $modelLabel = 'image';

    protected static ?string $pluralModelLabel = 'médiathèque';

    protected static ?string $slug = 'mediatheque';

    public static function getRecordTitle(?Model $record): string
    {
        return $record?->nomFichier() ?: 'Image';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(3)->components([
            Section::make('Image')->columnSpan(2)->schema([
                SpatieMediaLibraryFileUpload::make('image')->label('Fichier')->collection('image')->image()
                    ->disk('public')->visibility('public')->preserveFilenames()
                    ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])->maxSize(6144)->required()
                    ->helperText('JPEG, PNG ou WebP, 6 Mo au plus. Des versions allégées (WebP) sont créées pour le site.')
                    ->visible(fn (?ImageSite $record) => ! $record?->origine),
                Text::make(fn (?ImageSite $record) => new HtmlString('<img src="'.e($record?->adresse('moyenne')).'" alt="" style="max-width:100%;max-height:22rem;border-radius:12px">'))
                    ->visible(fn (?ImageSite $record) => (bool) $record?->origine),
                TextInput::make('description')->label('Texte alternatif (ce que montre l’image)')->maxLength(200)
                    ->helperText('Repris quand l’image est placée dans une page. Exemple : « Une cliente reçoit son carnet d’épargne ». Vide pour une image décorative.'),
            ]),
            Section::make('Informations')->columnSpan(1)->visibleOn('edit')->schema([
                Text::make(fn (?ImageSite $record) => 'Fichier : '.$record?->nomFichier()),
                Text::make(fn (?ImageSite $record) => $record?->origine ? 'Photo d’origine du site (fichier conservé dans le site).' : 'Image déposée dans la médiathèque.'),
                Text::make(fn (?ImageSite $record) => ($pages = $record?->pagesUtilisatrices() ?? []) === []
                    ? 'Utilisée dans aucune page.'
                    : 'Utilisée dans : '.implode(', ', $pages).'.'),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->contentGrid(['default' => 2, 'md' => 3, 'xl' => 5])
            ->defaultSort('created_at', 'desc')
            ->paginated([24, 48, 96])
            ->defaultPaginationPageOption(48)
            ->emptyStateHeading('Aucune image')
            // Grille de cartes : colonnes dans un Stack (sinon Filament garde le tableau)
            ->columns([Stack::make([
                ImageColumn::make('apercu_grille')->label('Image')->state(fn (ImageSite $record) => $record->adresse('moyenne'))
                    ->imageWidth('100%')->imageHeight(150)->extraAttributes(['style' => 'width:100%'])->extraImgAttributes(fn (ImageSite $record) => [
                        'alt' => $record->getTranslation('description', 'fr', false) ?: $record->nomFichier(),
                        'style' => 'width:100%;height:150px;object-fit:cover;border-radius:10px',
                        'loading' => 'lazy',
                    ]),
                TextColumn::make('nom_fichier')->label('Fichier')->state(fn (ImageSite $record) => $record->nomFichier())
                    ->size('xs')->color('gray')->limit(24)->extraAttributes(['style' => 'overflow-wrap:anywhere'])
                    ->searchable(query: fn ($query, string $search) => $query->where(fn ($q) => $q->whereContient('origine', $search)->orWhereContient('description', $search)
                        ->orWhereHas('media', fn ($m) => $m->whereContient('file_name', $search)))),
            ])->space(2)])
            ->recordActions([
                DeleteAction::make()->label('Supprimer')->iconButton()
                    ->modalDescription(fn (ImageSite $record) => self::avertissementSuppression($record)),
            ])
            ->toolbarActions([SuppressionProtegee::groupee()->label('Supprimer')]);
    }

    /** Message de confirmation : une image utilisée disparaîtrait des pages. */
    public static function avertissementSuppression(ImageSite $image): string
    {
        $pages = $image->pagesUtilisatrices();
        $base = $image->origine
            ? 'La photo est retirée de la médiathèque (le fichier reste dans le site).'
            : 'L’image et ses versions sont supprimées définitivement.';

        return $pages === [] ? $base : $base.' Attention, elle est utilisée dans : '.implode(', ', $pages).'. Elle n’y apparaîtra plus.';
    }

    public static function getPages(): array
    {
        return [
            'index' => ListImagesSite::route('/'),
            'create' => CreateImageSite::route('/create'),
            'edit' => EditImageSite::route('/{record}/edit'),
        ];
    }
}
