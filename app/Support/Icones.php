<?php

namespace App\Support;

/**
 * Icônes disponibles sur le site (jeu Lucide de resources/js/maquette/icones.js, objet P) : listes de choix des écrans
 * du back office. Une icône ajoutée au script entre ici (IconesTest compare les deux listes).
 */
class Icones
{
    public const LISTE = ['arrow-right', 'arrow-left', 'chevron-down', 'chevron-right', 'clock', 'phone', 'map-pin', 'map', 'message-circle', 'message-square', 'calculator', 'file-text', 'search', 'navigation', 'plus', 'minus', 'menu', 'x', 'quote', 'download', 'upload', 'mail', 'building', 'users', 'user', 'briefcase', 'wallet', 'landmark', 'smartphone', 'shield-check', 'graduation-cap', 'home', 'target', 'pen-line', 'check', 'check-circle', 'alert-circle', 'info', 'send', 'globe', 'facebook', 'linkedin', 'whatsapp', 'calendar', 'bot', 'list', 'trending-up', 'store', 'wrench', 'star', 'file-search', 'phone-incoming', 'bell', 'scissors', 'sprout', 'utensils', 'truck', 'id-card', 'camera', 'receipt', 'scroll-text', 'clipboard-list', 'shopping-bag', 'hourglass', 'coins', 'clipboard-check', 'route', 'banknote', 'calendar-days', 'alert-triangle', 'file-text-alt', 'play', 'link', 'share-2'];

    /** @return array<string, string> options d'un champ de choix */
    public static function options(): array
    {
        return array_combine(self::LISTE, self::LISTE);
    }
}
