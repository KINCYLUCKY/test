<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Write a SQL backup of the whole database to a file.
 *
 * The shopkeeper can keep the file somewhere safe and hand it to a developer
 * if anything ever goes wrong. Two strategies are tried in order:
 *
 *   1. mysqldump, which is the tool a MySQL host normally provides. It keeps
 *      the exact table definitions and is very fast.
 *   2. A plain PHP dump built from the live rows. This is slower, but it works
 *      on any host - including the SQLite database the tests run against and
 *      cheap shared hosts that do not expose mysqldump.
 *
 * The fallback is not a toy: it is what keeps the "Download database" button
 * honest when the host has no shell tools at all.
 */
class DatabaseBackup
{
    /**
     * Produce a fresh backup and return the absolute path to the file.
     */
    public function run(): string
    {
        Storage::disk('local')->makeDirectory('backups');

        $path = Storage::disk('local')->path($this->filename());

        if ($this->dumpWithMysqldump($path)) {
            return $path;
        }

        $this->dumpWithPhp($path);

        return $path;
    }

    /**
     * The name of the file, stamped with the date and time.
     */
    public function filename(): string
    {
        return 'backups/balsheet-'.now()->format('Y-m-d-His').'.sql';
    }

    /*
    |--------------------------------------------------------------------------
    | Strategy 1: mysqldump
    |--------------------------------------------------------------------------
    */

    /**
     * Run mysqldump, if the connection is MySQL and the binary is on the box.
     *
     * @return bool true when a usable dump was written
     */
    private function dumpWithMysqldump(string $path): bool
    {
        $connection = DB::connection();

        if ($connection->getDriverName() !== 'mysql') {
            return false;
        }

        $config = $connection->getConfig();

        $command = [
            (string) config('database.connections.mysql.dump', env('DB_DUMP_BINARY', 'mysqldump')),
            '--host='.$config['host'],
            '--port='.$config['port'],
            '--user='.$config['username'],
            '--skip-lock-tables',
            '--no-tablespaces',
            '--single-transaction',
            $config['database'],
        ];

        if (! empty($config['password'])) {
            $command[] = '--password='.$config['password'];
        }

        try {
            $result = Process::timeout(120)->run($command);
        } catch (Throwable) {
            // The binary is not installed, or cannot be started. Fall back.
            return false;
        }

        if (! $result->successful()) {
            return false;
        }

        file_put_contents($path, $result->output());

        return true;
    }

    /*
    |--------------------------------------------------------------------------
    | Strategy 2: a plain PHP dump
    |--------------------------------------------------------------------------
    */

    /**
     * Build the dump a row at a time, using only the database connection.
     */
    private function dumpWithPhp(string $path): void
    {
        $connection = DB::connection();
        $driver = $connection->getDriverName();

        $handle = fopen($path, 'w');

        if ($handle === false) {
            return;
        }

        fwrite($handle, "-- Balsheet database backup\n");
        fwrite($handle, '-- Generated '.now()->toDateTimeString()."\n\n");
        // Foreign keys are switched off so the tables can be written in any
        // order without the inserts tripping over each other.
        fwrite($handle, "SET FOREIGN_KEY_CHECKS=0;\n\n");

        foreach (Schema::getTables() as $table) {
            $name = $table['name'];

            // phpMyAdmin keeps its own bookkeeping tables on a local XAMPP
            // install. They are not ours to back up, and reading them is what
            // makes the dump trip over a table it cannot see.
            if (str_starts_with($name, 'pma_')) {
                continue;
            }

            try {
                $this->writeTable($handle, $driver, $name);
            } catch (Throwable) {
                // A view or a table we cannot read must never abort the whole
                // backup. Note it and carry on with the rest.
                fwrite($handle, "-- Skipped {$name} (could not be read)\n\n");
            }
        }

        fwrite($handle, "SET FOREIGN_KEY_CHECKS=1;\n");

        fclose($handle);
    }

    /**
     * Write the definition and every row of one table.
     *
     * @param  resource  $handle
     */
    private function writeTable($handle, string $driver, string $name): void
    {
        if ($create = $this->createStatement($driver, $name)) {
            fwrite($handle, $create.";\n\n");
        }

        foreach (DB::table($name)->get() as $row) {
            fwrite($handle, $this->insertStatement($name, (array) $row)."\n");
        }

        fwrite($handle, "\n");
    }

    /**
     * The CREATE TABLE statement, where the driver lets us read it back.
     */
    private function createStatement(string $driver, string $table): ?string
    {
        if ($driver === 'mysql' || $driver === 'mariadb') {
            $row = DB::selectOne('SHOW CREATE TABLE `'.$table.'`');

            return $row ? (string) ($row->{'Create Table'} ?? array_values((array) $row)[1]) : null;
        }

        if ($driver === 'sqlite') {
            return DB::selectOne(
                'SELECT sql FROM sqlite_master WHERE type = ? AND name = ?',
                ['table', $table],
            )?->sql;
        }

        return null;
    }

    /**
     * One INSERT statement for a table row.
     *
     * @param  array<string, mixed>  $row
     */
    private function insertStatement(string $table, array $row): string
    {
        $columns = array_keys($row);
        $values = array_map(fn (mixed $value): string => $this->quote($value), array_values($row));

        return 'INSERT INTO `'.$table.'` (`'.implode('`, `', $columns).'`) VALUES ('.implode(', ', $values).');';
    }

    /**
     * Turn one PHP value into a SQL literal.
     */
    private function quote(mixed $value): string
    {
        return match (true) {
            $value === null => 'NULL',
            is_bool($value) => $value ? '1' : '0',
            is_int($value), is_float($value) => (string) $value,
            default => DB::connection()->getPdo()->quote((string) $value),
        };
    }
}
