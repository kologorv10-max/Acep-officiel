<?php

namespace App\Filament\Resources\SectionsModeles\Pages;

use App\Filament\Resources\SectionsModeles\SectionModeleResource;
use App\Models\SectionModele;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use InvalidArgumentException;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

/** Pas de bouton de création : une section modèle s'enregistre depuis l'éditeur d'une page, ou s'importe. */
class ListSectionsModeles extends ListRecords
{
    protected static string $resource = SectionModeleResource::class;

    public function getSubheading(): ?string
    {
        return 'Pour en créer une : dans l’éditeur d’une page, sélectionnez une section, puis cliquez sur l’icône signet de sa barre d’outils. « Exporter » et « Importer » passent des modèles d’un site à l’autre (fichier .json).';
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('importer')->label('Importer des modèles')->icon(Heroicon::OutlinedArrowUpTray)->color('gray')
                ->visible(fn () => SectionModeleResource::canCreate())
                ->modalHeading('Importer des modèles')
                ->modalDescription('Fichier .json obtenu par « Exporter » (ici ou sur un autre site). Les modèles sont ajoutés, nettoyés comme à l’enregistrement ; un modèle de même nom est suivi de « (importé) ».')
                ->modalSubmitActionLabel('Importer')
                ->schema([
                    FileUpload::make('fichier')->label('Fichier de modèles (.json)')->required()
                        ->acceptedFileTypes(['application/json', 'text/plain', 'text/json'])->maxSize(5120)->storeFiles(false),
                ])
                ->action(function (array $data) {
                    $fichier = $data['fichier'];
                    $fichier = is_array($fichier) ? reset($fichier) : $fichier;
                    $json = $fichier instanceof TemporaryUploadedFile ? (string) file_get_contents($fichier->getRealPath()) : '';
                    try {
                        $n = SectionModele::importer($json, auth()->id());
                    } catch (InvalidArgumentException $e) {
                        Notification::make()->danger()->title('Import impossible')->body($e->getMessage())->send();

                        return;
                    }
                    Notification::make()->success()->title($n > 1 ? $n.' modèles importés' : 'Modèle importé')
                        ->body('Ils sont dans les blocs de l’éditeur (« Mes sections modèles ») ou, pour une page entière, dans « Modèles › Mes modèles ».')->send();
                }),
        ];
    }
}
