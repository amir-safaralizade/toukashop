<?php

namespace App\Console\Commands;

use App\Services\LegacyCartMigration;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class MigrateLegacyCarts extends Command
{
    protected $signature = 'carts:migrate-legacy {--apply : Back up and copy eligible carts} {--panel-path= : Panel project directory sharing this database}';

    protected $description = 'Audit legacy carts; preserve all source orders, transactions and inventory';

    public function handle(LegacyCartMigration $migration): int
    {
        $apply = (bool) $this->option('apply');
        if ($apply && ! app()->isDownForMaintenance()) {
            $this->error('Put BOTH storefront and panel into maintenance mode and stop workers before applying.');

            return self::FAILURE;
        }
        $panel = $this->option('panel-path') ?: dirname(base_path()).'/touka_panel';
        if ($apply && ! is_file($panel.'/storage/framework/down')) {
            $this->error('Panel maintenance marker missing. Run php artisan down in the panel; use --panel-path if needed.');

            return self::FAILURE;
        }
        $directory = storage_path('app/private/cart-migration/'.now()->format('Ymd_His').'_'.bin2hex(random_bytes(4)));
        if (! mkdir($directory, 0700, true)) {
            throw new \RuntimeException('Cannot create backup directory.');
        }
        $mysql = DB::getDriverName() === 'mysql';
        $lockName = 'cart-migration-'.substr(hash('sha256', DB::getDatabaseName()), 0, 32);
        if ($mysql && (int) DB::scalar('SELECT GET_LOCK(?, 0)', [$lockName]) !== 1) {
            $this->error('Another cart migration is running.');

            return self::FAILURE;
        }
        try {
            if ($mysql) {
                DB::statement('SET TRANSACTION ISOLATION LEVEL SERIALIZABLE');
            }
            $report = DB::transaction(function () use ($apply, $directory, $migration) {
                if ($apply) {
                    $this->backup($directory);
                }
                $report = $migration->run($apply);
                $json = json_encode($report, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR);
                if (file_put_contents($directory.'/report.json', $json, LOCK_EX) === false) {
                    throw new \RuntimeException('Cannot save report.');
                }

                return $report;
            });
        } finally {
            if ($mysql) {
                DB::select('SELECT RELEASE_LOCK(?)', [$lockName]);
            }
        }
        $this->info(($apply ? 'Copied: ' : 'Eligible: ').count($report['copied']).'; preserved/review: '.count($report['skipped']));
        $this->line('Backup/report: '.$directory);

        return self::SUCCESS;
    }

    private function backup(string $directory): void
    {
        // A complete logical data backup, with MySQL DDL, written before any copying.
        $file = fopen($directory.'/database.jsonl', 'xb');
        if (! $file) {
            throw new \RuntimeException('Cannot create backup.');
        }
        try {
            foreach (Schema::getTables(DB::getDriverName() === 'mysql' ? DB::getDatabaseName() : null) as $table) {
                $name = $table['name'];
                $ddl = DB::getDriverName() === 'mysql'
                    ? (array) DB::selectOne('SHOW CREATE TABLE `'.str_replace('`', '``', $name).'`')
                    : (array) DB::selectOne('SELECT sql FROM sqlite_master WHERE type = ? AND name = ?', ['table', $name]);
                $this->write($file, ['table' => $name, 'ddl' => $ddl]);
                foreach (DB::table($name)->cursor() as $row) {
                    $this->write($file, ['table' => $name, 'row' => $row]);
                }
            }
            if (! fflush($file)) {
                throw new \RuntimeException('Backup flush failed.');
            }
        } finally {
            fclose($file);
        }
        if (file_put_contents($directory.'/database.sha256', hash_file('sha256', $directory.'/database.jsonl'), LOCK_EX) === false) {
            throw new \RuntimeException('Cannot save backup checksum.');
        }
    }

    private function write($file, array $value): void
    {
        $line = json_encode($value, JSON_THROW_ON_ERROR)."\n";
        if (fwrite($file, $line) !== strlen($line)) {
            throw new \RuntimeException('Incomplete backup; migration aborted.');
        }
    }
}
