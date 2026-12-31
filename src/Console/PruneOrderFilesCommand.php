<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShineOrderFiles\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use SchilinskiAlexander\MoonShineOrderFiles\Models\OrderFile;

/**
 * Löscht Dateien, deren Löschtermin erreicht ist (regulärer Ablauf + delete_after_days),
 * samt Datei im Speicher. Läuft täglich über den Scheduler.
 */
final class PruneOrderFilesCommand extends Command
{
    protected $signature = 'order-files:prune {--dry-run : Nur anzeigen, nichts löschen}';

    protected $description = 'Abgelaufene Dateien nach Ende der Freischalt-Frist löschen';

    public function handle(): int
    {
        $files = OrderFile::query()->prunable()->get();

        if ($this->option('dry-run')) {
            foreach ($files as $file) {
                $this->line(sprintf('%s (Bestellung %d, hochgeladen %s)', $file->name, $file->order_id, $file->created_at->format('d.m.Y')));
            }

            $this->info($files->count().' Datei(en) würden gelöscht.');

            return self::SUCCESS;
        }

        foreach ($files as $file) {
            // Löschen des Eintrags entfernt auch die Datei im Speicher (OrderFile::deleted).
            $file->delete();
        }

        if ($files->isNotEmpty()) {
            Log::info('Dateien gelöscht (Frist abgelaufen)', ['count' => $files->count(), 'ids' => $files->modelKeys()]);
        }

        $this->info($files->count().' Datei(en) gelöscht.');

        return self::SUCCESS;
    }
}
