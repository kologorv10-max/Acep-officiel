<?php

namespace App\Console\Commands;

use App\Support\Sauvegardes;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Symfony\Component\Process\Process;
use Throwable;
use ZipArchive;

/**
 * Test de restauration (§5.9) : la dernière sauvegarde est ouverte avec son mot de passe, la base est
 * importée dans une base temporaire et comparée à la base du site, les fichiers de la médiathèque sont
 * recherchés dans l'archive. Rien n'est modifié sur le site. Planifié chaque dimanche (routes/console.php).
 */
class TesterSauvegarde extends Command
{
    protected $signature = 'sauvegarde:tester {--base= : base temporaire à utiliser (créée et supprimée sinon)}';

    protected $description = 'Teste la restauration de la dernière sauvegarde, sans toucher au site';

    /** Tables dont la sauvegarde ne peut pas être vide. */
    private const TABLES_ESSENTIELLES = ['users', 'agences', 'produits', 'roles', 'settings'];

    public function handle(): int
    {
        $dossier = storage_path('app/restauration-test-'.Str::random(8));
        $base = $this->option('base') ?: DB::getDatabaseName().'_test_restauration';
        $baseCreee = ! $this->option('base');
        $constats = [];
        $ok = false;

        try {
            $sauvegarde = Sauvegardes::destination()->newestBackup();
            if (! $sauvegarde) {
                throw new \RuntimeException('Aucune sauvegarde trouvée.');
            }
            $this->info('Sauvegarde du '.$sauvegarde->date()->format('d/m/Y H:i').' ('.round($sauvegarde->sizeInBytes() / 1048576, 1).' Mo)');

            // 1. Ouverture de l'archive (mot de passe)
            File::ensureDirectoryExists($dossier);
            $archive = $dossier.'/sauvegarde.zip';
            File::put($archive, $sauvegarde->disk()->get($sauvegarde->path()));
            $zip = new ZipArchive;
            if ($zip->open($archive) !== true) {
                throw new \RuntimeException('Archive illisible.');
            }
            if ($motDePasse = config('backup.backup.password')) {
                $zip->setPassword($motDePasse);
            }
            if (! $zip->extractTo($dossier.'/contenu')) {
                throw new \RuntimeException('Extraction impossible (mot de passe BACKUP_ARCHIVE_PASSWORD différent de celui de la sauvegarde ?).');
            }
            $zip->close();
            $constats[] = 'archive ouverte';

            // 2. Import de la base dans une base temporaire
            $dump = collect(File::allFiles($dossier.'/contenu'))->first(fn ($f) => str_contains(str_replace('\\', '/', $f->getPathname()), 'db-dumps/') && preg_match('/\.sql(\.gz)?$/', $f->getFilename()));
            if (! $dump) {
                throw new \RuntimeException('Copie de la base absente de l\'archive.');
            }
            $sql = $dump->getPathname();
            if (str_ends_with($sql, '.gz')) {
                $sql = $dossier.'/base.sql';
                $entree = gzopen($dump->getPathname(), 'rb');
                $sortie = fopen($sql, 'wb');
                while (! gzeof($entree)) {
                    fwrite($sortie, gzread($entree, 1048576));
                }
                gzclose($entree);
                fclose($sortie);
            }

            if ($baseCreee) {
                DB::statement("DROP DATABASE IF EXISTS `{$base}`");
                DB::statement("CREATE DATABASE `{$base}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
            }
            $this->importer($sql, $base);
            $constats[] = 'base importée dans '.$base;

            // 3. Comparaison des tables
            $tablesSite = collect(DB::select('SELECT table_name AS t, table_rows AS n FROM information_schema.tables WHERE table_schema = ?', [DB::getDatabaseName()]))->pluck('t');
            $tablesRestaurees = collect(DB::select('SELECT table_name AS t FROM information_schema.tables WHERE table_schema = ?', [$base]))->pluck('t');
            $manquantes = $tablesSite->diff($tablesRestaurees)->values();
            if ($manquantes->isNotEmpty()) {
                throw new \RuntimeException('Tables absentes de la sauvegarde : '.$manquantes->implode(', '));
            }
            $lignes = [];
            foreach ($tablesSite as $table) {
                $lignes[] = [$table, DB::table($table)->count(), DB::table(DB::raw("`{$base}`.`{$table}`"))->count()];
            }
            $this->table(['Table', 'Site', 'Sauvegarde'], $lignes);
            $vides = collect($lignes)->filter(fn ($l) => in_array($l[0], self::TABLES_ESSENTIELLES, true) && $l[2] === 0)->pluck(0);
            if ($vides->isNotEmpty()) {
                throw new \RuntimeException('Tables essentielles vides dans la sauvegarde : '.$vides->implode(', '));
            }
            $constats[] = $tablesSite->count().' tables';

            // 4. Fichiers de la médiathèque présents dans l'archive
            $absents = [];
            foreach (DB::table(DB::raw("`{$base}`.`media`"))->get(['id', 'disk', 'file_name']) as $media) {
                $racine = $media->disk === 'public' ? 'public' : 'private';
                if (! File::exists("{$dossier}/contenu/{$racine}/{$media->id}/{$media->file_name}")) {
                    $absents[] = "{$racine}/{$media->id}/{$media->file_name}";
                }
            }
            if ($absents) {
                throw new \RuntimeException(count($absents).' fichier(s) de la médiathèque absent(s) : '.implode(', ', array_slice($absents, 0, 5)));
            }
            $constats[] = DB::table(DB::raw("`{$base}`.`media`"))->count().' fichiers de la médiathèque';

            // 5. PDF de la page Documents (disque privé, hors médiathèque)
            $documents = DB::table(DB::raw("`{$base}`.`documents`"))->whereNotNull('fichier')->where('fichier', '!=', '')->pluck('fichier');
            $absents = $documents->reject(fn ($f) => File::exists("{$dossier}/contenu/private/{$f}"))->values();
            if ($absents->isNotEmpty()) {
                throw new \RuntimeException($absents->count().' document(s) absent(s) : '.$absents->take(5)->implode(', '));
            }
            $constats[] = $documents->count().' documents';

            $ok = true;
            $this->info('Restauration réussie : '.implode(', ', $constats).'.');
        } catch (Throwable $e) {
            $constats[] = 'ÉCHEC : '.$e->getMessage();
            $this->error('Échec du test de restauration : '.$e->getMessage());
        } finally {
            if ($baseCreee) {
                try {
                    DB::statement("DROP DATABASE IF EXISTS `{$base}`");
                } catch (Throwable) {
                }
            }
            File::deleteDirectory($dossier);
            Sauvegardes::enregistrerTest($ok, implode(' ; ', $constats));
            if (! $ok) {
                $this->alerter(end($constats) ?: 'Échec');
            }
        }

        return $ok ? self::SUCCESS : self::FAILURE;
    }

    /** Échec : cloche du back office (technique, super administrateur) et e-mail à l'équipe technique. */
    private function alerter(string $detail): void
    {
        try {
            $url = \App\Filament\Pages\SauvegardesSite::getUrl(panel: 'admin');
            \App\Support\Alertes::incident('Échec du test de restauration', \Illuminate\Support\Str::limit($detail, 160), $url);
            $destinataire = app(\App\Settings\ParametresSite::class)->email_technique;
            if (filled($destinataire)) {
                \Illuminate\Support\Facades\Mail::raw(
                    "Le test de restauration de la dernière sauvegarde du site ACEP Burkina a échoué.\n\n{$detail}\n\nDétail : {$url}",
                    fn ($m) => $m->to($destinataire)->subject('Échec du test de restauration — site ACEP Burkina'),
                );
            }
        } catch (Throwable $e) {
            report($e);
        }
    }

    /** Import du fichier SQL avec le client mysql (même dossier que mysqldump). */
    private function importer(string $sql, string $base): void
    {
        $connexion = config('database.connections.'.config('database.default'));
        $binaire = rtrim((string) ($connexion['dump']['dump_binary_path'] ?? ''), '/\\');
        $mysql = $binaire !== '' ? $binaire.DIRECTORY_SEPARATOR.'mysql' : 'mysql';

        $processus = new Process(
            [$mysql, '--host='.$connexion['host'], '--port='.$connexion['port'], '--user='.$connexion['username'], '--default-character-set=utf8mb4', $base],
            null,
            ['MYSQL_PWD' => (string) $connexion['password']],
            fopen($sql, 'rb'),
            600,
        );
        $processus->mustRun();
    }
}
