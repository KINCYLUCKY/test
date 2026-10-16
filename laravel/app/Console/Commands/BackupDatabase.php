<?php

namespace App\Console\Commands;

use App\Services\DatabaseBackup;
use Illuminate\Console\Command;

/**
 * Write a SQL backup of the database.
 *
 * The settings screen calls the same service behind its "Download database"
 * button; the command exists so it can also be run from a cron job or by hand.
 * Try it with:
 *
 *     php artisan balsheet:backup
 */
class BackupDatabase extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'balsheet:backup';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Write a SQL backup of the database into storage';

    /**
     * Execute the console command.
     */
    public function handle(DatabaseBackup $backup): int
    {
        $path = $backup->run();

        $this->info('Backup written to '.$path);

        return self::SUCCESS;
    }
}
