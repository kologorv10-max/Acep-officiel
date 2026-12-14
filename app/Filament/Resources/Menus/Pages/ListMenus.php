<?php

namespace App\Filament\Resources\Menus\Pages;

use App\Filament\Resources\Menus\MenuResource;
use Filament\Resources\Pages\ListRecords;

class ListMenus extends ListRecords
{
    protected static string $resource = MenuResource::class;

    public function getTitle(): string
    {
        return 'Menus';
    }

    public function getSubheading(): ?string
    {
        return 'Les menus du site, comme dans WordPress : ajoutez des pages ou des liens, glissez-les pour les ordonner, rangez-les dans un sous-menu. La mise en page de l’en-tête et du pied de page ne change pas.';
    }
}
