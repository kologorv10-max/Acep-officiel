<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Export des registres du back office (réclamations, demandes, candidatures…) en CSV lisible par Excel :
 * séparateur « ; » et marque UTF-8 (BOM) pour un affichage correct des accents dans Excel en français.
 */
class ExportCsv
{
    /**
     * @param  Builder|iterable<mixed>  $requete  requête (parcourue par lots) ou liste de lignes
     * @param  array<string, callable(mixed): mixed>  $colonnes  en-tête => valeur de la ligne
     */
    public static function telecharger(string $nom, Builder|iterable $requete, array $colonnes): StreamedResponse
    {
        $fichier = $nom.'-'.now()->format('Y-m-d-His').'.csv';

        return response()->streamDownload(function () use ($requete, $colonnes) {
            $sortie = fopen('php://output', 'w');
            fwrite($sortie, "\xEF\xBB\xBF");
            fputcsv($sortie, array_keys($colonnes), ';');
            foreach ($requete instanceof Builder ? $requete->lazyById(500) : $requete as $ligne) {
                fputcsv($sortie, array_map(fn (callable $valeur) => self::texte($valeur($ligne)), $colonnes), ';');
            }
            fclose($sortie);
        }, $fichier, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private static function texte(mixed $valeur): string
    {
        $texte = match (true) {
            $valeur instanceof \DateTimeInterface => $valeur->format('d/m/Y H:i'),
            $valeur instanceof \BackedEnum && method_exists($valeur, 'getLabel') => $valeur->getLabel(),
            is_bool($valeur) => $valeur ? 'oui' : 'non',
            default => (string) $valeur,
        };

        // Neutralise les formules (injection CSV : =, +, -, @ en début de cellule)
        return preg_match('/^[=+\-@]/', $texte) ? "'".$texte : $texte;
    }
}
