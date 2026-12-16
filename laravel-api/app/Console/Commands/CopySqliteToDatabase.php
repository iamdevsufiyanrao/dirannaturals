<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Copies every store table from a Laravel SQLite database file into the
 * default database connection (for example MySQL in production).
 * Run `php artisan migrate` on the target first.
 */
class CopySqliteToDatabase extends Command
{
    protected $signature = 'diran:copy-sqlite {source : Path to the Laravel SQLite database file} {--force : Replace existing rows in the target tables}';

    protected $description = 'Copy store data from a Laravel SQLite database into the default database connection';

    private const SKIP = ['migrations', 'sqlite_sequence', 'sessions', 'cache', 'cache_locks', 'jobs', 'job_batches', 'failed_jobs', 'password_reset_tokens'];

    public function handle(): int
    {
        $source = $this->argument('source');
        if (! is_file($source)) {
            $this->error("SQLite file not found: {$source}");

            return self::FAILURE;
        }

        Config::set('database.connections.diran_source', [
            'driver' => 'sqlite',
            'database' => $source,
            'prefix' => '',
            'foreign_key_constraints' => false,
        ]);

        $from = DB::connection('diran_source');
        $to = DB::connection();
        $tables = collect($from->select("SELECT name FROM sqlite_master WHERE type='table' ORDER BY name"))
            ->pluck('name')
            ->reject(fn ($name) => in_array($name, self::SKIP, true))
            ->values();

        $nonEmpty = $tables->filter(fn ($table) => Schema::hasTable($table) && $to->table($table)->exists());
        if ($nonEmpty->isNotEmpty() && ! $this->option('force')) {
            $this->error('Target tables already contain data: '.$nonEmpty->implode(', ').'. Use --force to replace them.');

            return self::FAILURE;
        }

        Schema::disableForeignKeyConstraints();
        try {
            foreach ($tables as $table) {
                if (! Schema::hasTable($table)) {
                    $this->warn("Skipping {$table}: not in target database.");

                    continue;
                }

                $columns = Schema::getColumnListing($table);
                $to->table($table)->delete();
                $count = 0;
                $from->table($table)->orderByRaw('rowid')->chunk(200, function ($rows) use ($to, $table, $columns, &$count) {
                    $batch = $rows->map(fn ($row) => array_intersect_key((array) $row, array_flip($columns)))->all();
                    $to->table($table)->insert($batch);
                    $count += count($batch);
                });

                if ($to->getDriverName() === 'mysql' && in_array('id', $columns, true)) {
                    $next = ((int) $to->table($table)->max('id')) + 1;
                    $to->statement("ALTER TABLE `{$table}` AUTO_INCREMENT = {$next}");
                }

                $this->line("{$table}: {$count} rows");
            }
        } finally {
            Schema::enableForeignKeyConstraints();
        }

        $this->info('Data copied successfully.');

        return self::SUCCESS;
    }
}
