<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class ExportTableSeeder extends Command
{
    protected $signature = 'db:export-seeder
        {table : Nama tabel database}
        {--class= : Nama class Seeder}
        {--namespace=Database\\Seeders : Namespace Seeder}
        {--path= : Lokasi file Seeder}
        {--key=id : Primary key tabel}';

    protected $description = 'Export data tabel database ke file Seeder';

    public function handle(): int
    {
        $table = $this->argument('table');
        $key = $this->option('key');

        // Validasi nama tabel
        if (!preg_match('/^[a-zA-Z0-9_]+$/', $table)) {
            $this->error('Nama tabel tidak valid.');
            return self::FAILURE;
        }

        if (!Schema::hasTable($table)) {
            $this->error("Tabel {$table} tidak ditemukan.");
            return self::FAILURE;
        }

        if (!Schema::hasColumn($table, $key)) {
            $this->error("Kolom primary key {$key} tidak ditemukan.");
            return self::FAILURE;
        }

        // Identitas Seeder
        $class = $this->option('class')
            ?: Str::studly($table) . 'Seeder';

        $namespace = $this->option('namespace');

        if (!preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*(\\\\[a-zA-Z_][a-zA-Z0-9_]*)*$/', $namespace)) {
            $this->error('Namespace tidak valid.');
            return self::FAILURE;
        }

        if (!preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', $class)) {
            $this->error('Nama class tidak valid.');
            return self::FAILURE;
        }

        // Lokasi file
        $path = $this->option('path')
            ?: database_path("seeders/{$class}.php");

        // Ambil seluruh data terbaru
        $rows = DB::table($table)
            ->orderBy($key)
            ->get()
            ->map(fn ($row) => (array) $row)
            ->all();

        // Generate isi file PHP
        $data = var_export($rows, true);

        $content = <<<PHP
<?php

namespace {$namespace};

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class {$class} extends Seeder
{
    public function run(): void
    {
        \$rows = {$data};

        DB::transaction(function () use (\$rows) {
            foreach (\$rows as \$row) {
                DB::table('{$table}')->updateOrInsert(
                    ['{$key}' => \$row['{$key}']],
                    \$row
                );
            }
        });
    }
}

PHP;

        // Buat folder jika belum tersedia
        File::ensureDirectoryExists(dirname($path));

        // Update atau buat file Seeder
        File::put($path, $content);

        $this->newLine();
        $this->info('Seeder berhasil di-generate!');
        $this->table(
            ['Informasi', 'Nilai'],
            [
                ['Tabel', $table],
                ['Class', $class],
                ['Namespace', $namespace],
                ['Jumlah data', count($rows)],
                ['File', $path],
            ]
        );

        return self::SUCCESS;
    }
}
