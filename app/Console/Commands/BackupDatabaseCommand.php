<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use PDO;
use RuntimeException;

/** A compressed SQL copy of the database, made without mysqldump because shared hosting may not have it. */
class BackupDatabaseCommand extends Command
{
    protected $signature = 'pms:backup {--keep=14 : Days to keep old copies}';

    protected $description = 'Save a compressed copy of the database and remove copies that are too old';

    public function handle(): int
    {
        if (! in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            $this->error('Only MySQL and MariaDB can be backed up.');

            return self::FAILURE;
        }

        $folder = config('pms.backup_path');
        File::ensureDirectoryExists($folder, 0700);
        $file = $folder.'/pms_'.now()->format('Y_m_d_His').'.sql.gz';
        $part = $file.'.part';

        try {
            $tables = $this->dump($part);
            File::move($part, $file); // a file without ".part" is always complete
        } catch (\Throwable $e) {
            File::delete($part);
            report($e);
            $this->error('Backup failed: '.$e->getMessage());

            return self::FAILURE;
        }
        @chmod($file, 0600);

        foreach (File::glob($folder.'/pms_*.sql.gz') as $old) {
            if ($old !== $file && File::lastModified($old) < now()->subDays((int) $this->option('keep'))->getTimestamp()) {
                File::delete($old);
            }
        }
        $this->info("Saved {$tables} tables to {$file} (".round(File::size($file) / 1024).' KB).');

        return self::SUCCESS;
    }

    private function dump(string $path): int
    {
        $out = gzopen($path, 'wb6') ?: throw new RuntimeException("Cannot write to {$path}.");
        $write = function (string $text) use ($out): void {
            if (gzwrite($out, $text) !== strlen($text)) {
                throw new RuntimeException('The disk is full or not writable.');
            }
        };
        // Its own connection: the snapshot and unbuffered reads do not touch the application's one.
        config(['database.connections.backup' => config('database.connections.'.DB::getDefaultConnection())]);
        $pdo = DB::connection('backup')->getPdo();

        try {
            $pdo->exec('SET SESSION TRANSACTION ISOLATION LEVEL REPEATABLE READ');
            $pdo->exec('START TRANSACTION WITH CONSISTENT SNAPSHOT');
            $zone = $pdo->query('SELECT @@session.time_zone')->fetchColumn();
            $write("-- Prime PMS backup, ".now()->toIso8601String()."\nSET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\nSET SQL_MODE='NO_AUTO_VALUE_ON_ZERO';\nSET time_zone='{$zone}';\n");

            $tables = $pdo->query("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'")->fetchAll(PDO::FETCH_COLUMN);
            foreach ($tables as $table) {
                $name = '`'.str_replace('`', '``', $table).'`';
                $write("\nDROP TABLE IF EXISTS {$name};\n".$pdo->query("SHOW CREATE TABLE {$name}")->fetch(PDO::FETCH_NUM)[1].";\n");

                $pdo->setAttribute(PDO::MYSQL_ATTR_USE_BUFFERED_QUERY, false);
                $rows = $pdo->query("SELECT * FROM {$name}");
                $batch = [];
                while ($row = $rows->fetch(PDO::FETCH_NUM)) {
                    $batch[] = '('.implode(',', array_map(fn ($v) => $v === null ? 'NULL' : $pdo->quote((string) $v), $row)).')';
                    if (count($batch) === 200) {
                        $write("INSERT INTO {$name} VALUES\n".implode(",\n", $batch).";\n");
                        $batch = [];
                    }
                }
                $rows->closeCursor();
                $pdo->setAttribute(PDO::MYSQL_ATTR_USE_BUFFERED_QUERY, true);
                if ($batch !== []) {
                    $write("INSERT INTO {$name} VALUES\n".implode(",\n", $batch).";\n");
                }
            }
            $write("\nSET FOREIGN_KEY_CHECKS=1;\n-- End of backup\n");

            return count($tables);
        } finally {
            gzclose($out);
            DB::purge('backup');
        }
    }
}
