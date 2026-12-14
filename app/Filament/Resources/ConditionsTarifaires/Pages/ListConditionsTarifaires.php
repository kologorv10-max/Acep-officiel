<?php

namespace App\Filament\Resources\ConditionsTarifaires\Pages;

use App\Filament\Resources\ConditionsTarifaires\ConditionTarifaireResource;
use App\Settings\ParametresSite;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\DatePicker;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use LaraZeus\SpatieTranslatable\Actions\LocaleSwitcher;
use LaraZeus\SpatieTranslatable\Resources\Pages\ListRecords\Concerns\Translatable;

class ListConditionsTarifaires extends ListRecords
{
    use Translatable;

    protected static string $resource = ConditionTarifaireResource::class;

    public function getSubheading(): ?string
    {
        return 'Saisies une fois, affichées partout : rubriques Crédit, Épargne et Services, fiches concernées, page Conditions tarifaires. Glissez les lignes pour changer leur ordre.';
    }

    protected function getHeaderActions(): array
    {
        return [
            LocaleSwitcher::make(),
            Action::make('voir')->label('Voir la page')->icon(Heroicon::OutlinedArrowTopRightOnSquare)->color('gray')
                ->url(url('/conditions-tarifaires'), shouldOpenInNewTab: true),
            // Date affichée avec chaque tableau (« Conditions en vigueur depuis le … ») ; journalisée comme les Réglages
            Action::make('date')->label('Date d’entrée en vigueur')->icon(Heroicon::OutlinedCalendarDays)->color('gray')
                ->modalHeading('Date d’entrée en vigueur des conditions')
                ->modalDescription('Affichée avec chaque tableau des tarifs. Vide : aucune date affichée.')
                ->fillForm(fn () => ['date' => app(ParametresSite::class)->tarifs_en_vigueur])
                ->schema([DatePicker::make('date')->label('En vigueur depuis le')->native(false)->displayFormat('d/m/Y')])
                ->action(function (array $data) {
                    $reglages = app(ParametresSite::class);
                    $avant = $reglages->tarifs_en_vigueur;
                    $reglages->tarifs_en_vigueur = filled($data['date'] ?? null) ? substr((string) $data['date'], 0, 10) : null;
                    $reglages->save();
                    if ($avant !== $reglages->tarifs_en_vigueur) {
                        activity('parametres')->causedBy(auth()->user())->event('updated')
                            ->withProperties(['old' => ['tarifs_en_vigueur' => $avant], 'attributes' => ['tarifs_en_vigueur' => $reglages->tarifs_en_vigueur]])
                            ->log('Paramètres du site modifiés');
                    }
                    Notification::make()->success()->title('Date enregistrée')->send();
                })
                ->visible(fn () => ConditionTarifaireResource::canCreate()),
            CreateAction::make(),
        ];
    }
}
