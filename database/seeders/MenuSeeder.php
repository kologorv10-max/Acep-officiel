<?php

namespace Database\Seeders;

use App\Enums\EmplacementMenu;
use App\Models\Menu;
use Illuminate\Database\Seeder;

/** Menus de départ (database/data/menus.json) ; rejouable : un menu déjà en base n'est pas touché. */
class MenuSeeder extends Seeder
{
    public function run(): void
    {
        foreach (EmplacementMenu::cases() as $emplacement) {
            if (Menu::query()->where('emplacement', $emplacement->value)->exists()) {
                continue;
            }
            Menu::depart($emplacement)->save();
        }
    }
}
