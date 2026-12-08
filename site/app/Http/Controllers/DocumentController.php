<?php

namespace App\Http\Controllers;

use App\Models\Document;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** /documents/{slug}/telecharger : compte le téléchargement puis sert le PDF depuis le disque privé. */
class DocumentController extends Controller
{
    /** Robots d'indexation et aperçus de liens : servis sans être comptés. */
    private const ROBOTS = '/bot|crawl|spider|slurp|preview|facebookexternalhit|whatsapp|curl|wget/i';

    public function telecharger(Request $request, string $slug): StreamedResponse
    {
        $document = Document::where('slug', $slug)->where('publie', true)->firstOrFail();
        abort_unless($document->fichierPresent(), 404);

        // Ni les robots ni le personnel connecté (bouton « Ouvrir » du back office) ne sont comptés
        if (! $request->user() && ! preg_match(self::ROBOTS, (string) $request->userAgent())) {
            // Incrément atomique, sans toucher updated_at ni le journal d'activité
            Document::whereKey($document->getKey())->toBase()->increment('telechargements');
        }

        $nom = $document->nom_fichier ?: $document->slug.'.pdf';

        return Storage::disk(Document::DISQUE)->response($document->fichier, $nom, [
            'Content-Type' => 'application/pdf',
            'X-Robots-Tag' => 'noindex',
        ], 'inline');
    }
}
